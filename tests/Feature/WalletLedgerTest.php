<?php

namespace Tests\Feature;

use App\Models\Deposit;
use App\Models\CryptoDeposit;
use App\Models\AdminSetting;
use App\Models\Wallet;
use App\Models\WalletLedgerEntry;
use App\Services\BalanceSettlementService;
use App\Services\CryptoDepositNotificationService;
use App\Services\CryptoWalletService;
use App\Services\PartialCryptoDepositService;
use App\Services\NowPaymentsService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class WalletLedgerTest extends TestCase
{
    protected int $userId;
    protected string $originalConnection;

    protected function setUp(): void
    {
        parent::setUp();
        $this->originalConnection = (string) config('database.default');
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Schema::dropIfExists('wallet_ledger_entries');
        Schema::dropIfExists('deposits');
        Schema::dropIfExists('wallets');
        Schema::dropIfExists('users');
        Schema::create('users', function (Blueprint $table) {
            $table->id(); $table->string('name')->nullable(); $table->string('email')->nullable();
            $table->string('password')->nullable(); $table->decimal('balance', 18, 2)->default(0); $table->timestamps();
        });
        Schema::create('wallets', function (Blueprint $table) {
            $table->id(); $table->unsignedBigInteger('user_id'); $table->decimal('balance', 24, 8)->default(0);
            $table->string('currency')->default('NGN'); $table->string('address')->nullable(); $table->string('network')->nullable();
            $table->boolean('is_active')->default(true); $table->timestamps();
        });
        Schema::create('wallet_ledger_entries', function (Blueprint $table) {
            $table->id(); $table->unsignedBigInteger('user_id'); $table->unsignedBigInteger('wallet_id')->nullable();
            $table->string('currency', 12); $table->string('entry_type', 24); $table->decimal('amount', 24, 8);
            $table->decimal('balance_after', 24, 8); $table->string('reference', 100)->nullable(); $table->string('source', 64);
            $table->json('metadata')->nullable(); $table->timestamps();
        });
        Schema::create('deposits', function (Blueprint $table) {
            $table->id(); $table->unsignedBigInteger('user_id'); $table->decimal('amount', 18, 2); $table->decimal('fee_amount', 18, 2)->default(0);
            $table->string('currency')->nullable(); $table->string('status')->default('pending'); $table->string('transaction_ref')->nullable();
            $table->text('admin_note')->nullable(); $table->text('gateway_response')->nullable(); $table->timestamps();
        });
        $this->userId = DB::table('users')->insertGetId(['name' => 'Ledger Test', 'email' => 'ledger@example.test', 'balance' => 0, 'created_at' => now(), 'updated_at' => now()]);
    }

    protected function tearDown(): void
    {
        DB::disconnect('sqlite');
        config(['database.default' => $this->originalConnection]);
        parent::tearDown();
    }

    public function test_wallet_credit_and_debit_write_balanced_ledger_rows(): void
    {
        $wallet = Wallet::create(['user_id' => $this->userId, 'currency' => 'BTC', 'balance' => 0]);
        $this->assertTrue($wallet->credit(0.25, 'test.credit', 'unit-1'));
        $this->assertTrue($wallet->debit(0.1, 'test.debit', 'unit-2'));
        $this->assertFalse($wallet->debit(1.0, 'test.debit', 'unit-3'));

        $this->assertEquals('0.15000000', $wallet->fresh()->balance);
        $this->assertSame(2, WalletLedgerEntry::count());
        $this->assertSame('credit', WalletLedgerEntry::oldest()->first()->entry_type);
        $this->assertEquals('0.15000000', WalletLedgerEntry::orderByDesc('id')->first()->balance_after);
    }

    public function test_replayed_deposit_approval_does_not_credit_twice(): void
    {
        $deposit = Deposit::create(['user_id' => $this->userId, 'amount' => 1250, 'fee_amount' => 0, 'currency' => 'NGN', 'status' => 'pending', 'transaction_ref' => 'DEP-LEDGER-1']);
        $settlement = app(BalanceSettlementService::class);

        $this->assertTrue($settlement->approveDeposit($deposit->id));
        $this->assertFalse($settlement->approveDeposit($deposit->id));
        $this->assertEquals('1250.00', DB::table('users')->where('id', $this->userId)->value('balance'));
        $this->assertEquals(1, WalletLedgerEntry::where('reference', 'DEP-LEDGER-1')->count());
    }

    public function test_partial_credit_audits_overrides_and_ignores_final_webhook_replay(): void
    {
        Schema::create('crypto_deposits', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('currency');
            $table->string('status');
            $table->decimal('received_amount', 24, 8)->nullable();
            $table->decimal('ngn_credited_amount', 18, 2)->nullable();
            $table->decimal('ngn_rate_used', 18, 8)->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->json('payment_data');
            $table->timestamps();
        });
        Schema::create('admin_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('admin_id')->nullable();
            $table->string('action');
            $table->string('subject_type');
            $table->string('subject_id');
            $table->json('before');
            $table->json('after');
            $table->timestamps();
        });
        Schema::create('admin_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->string('value');
            $table->boolean('is_encrypted')->default(false);
            $table->timestamps();
        });
        $this->mock(CryptoDepositNotificationService::class)->shouldReceive('credited')->times(3);
        $deposit = CryptoDeposit::create([
            'user_id' => $this->userId,
            'currency' => 'BTC',
            'status' => 'pending',
            'payment_data' => [
                'provider' => 'nowpayments', 'provider_payment_id' => '123', 'provider_pay_currency' => 'btc',
                'expected_crypto_amount' => '0.00426859',
                'deposit_input' => ['settlement_preference' => 'ngn', 'invoice_crypto_usd_rate' => 50000, 'quoted_ngn_per_usd' => 1390],
            ],
        ]);
        $payment = [
            'order_id' => 'dep_' . $deposit->id, '_provider' => 'nowpayments', 'payment_id' => '123',
            'payment_status' => 'partially_paid', 'pay_currency' => 'btc', 'actually_paid' => '0.00425566',
        ];
        $service = app(PartialCryptoDepositService::class);
        $service->credit($deposit, $payment, [
            'received_amount' => '0.0042', 'credit_amount' => '290000', 'reason' => 'Reconciliation',
        ], $this->userId);
        app(CryptoWalletService::class)->processDepositSuccess(array_replace($payment, [
            'payment_status' => 'finished', 'actually_paid' => '0.00426859',
        ]));

        $this->assertSame('completed', $deposit->fresh()->status);
        $this->assertSame('0.00425566', $deposit->fresh()->received_amount);
        $this->assertEquals(290000, DB::table('users')->where('id', $this->userId)->value('balance'));
        $this->assertSame(1, WalletLedgerEntry::where('reference', 'crypto-deposit:' . $deposit->id)->count());
        $this->assertDatabaseHas('admin_audit_logs', ['action' => 'crypto_deposit.partial_credited', 'admin_id' => $this->userId]);

        $automatic = CryptoDeposit::create([
            'user_id' => $this->userId, 'currency' => 'BTC', 'status' => 'pending',
            'payment_data' => array_replace($deposit->payment_data, ['provider_payment_id' => '456']),
        ]);
        $this->mock(NowPaymentsService::class)->shouldReceive('paymentStatus')->once()->with('456')->andReturn(array_replace($payment, [
            'order_id' => 'dep_' . $automatic->id, 'payment_id' => '456',
        ]));
        $automaticService = app(PartialCryptoDepositService::class);
        $automaticService->autoCredit($automatic);
        $this->assertSame('pending', $automatic->fresh()->status);
        AdminSetting::withoutEvents(fn () => AdminSetting::set(PartialCryptoDepositService::AUTO_SETTING, '1'));
        $automaticService->autoCredit($automatic);
        $this->assertSame('completed', $automatic->fresh()->status);
        $this->assertEquals(295768.37, $automatic->fresh()->ngn_credited_amount);
        $this->assertDatabaseHas('admin_audit_logs', ['action' => 'crypto_deposit.partial_credited', 'admin_id' => null, 'subject_id' => (string) $automatic->id]);

        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $service->credit($deposit, $payment, ['reason' => 'Retry'], $this->userId);
    }
}

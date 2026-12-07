<?php

namespace App\Services;

use App\Models\AdminAuditLog;
use App\Models\AdminSetting;
use App\Models\CryptoDeposit;
use App\Models\WalletLedgerEntry;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class PartialCryptoDepositService
{
    public const AUTO_SETTING = 'nowpayments_partial_deposit_auto_credit';

    public function __construct(private NowPaymentsService $provider) {}

    public function snapshot(CryptoDeposit $deposit): array
    {
        $id = (string) data_get($deposit->payment_data, 'provider_payment_id');
        $currency = strtolower((string) data_get($deposit->payment_data, 'provider_pay_currency'));
        if (data_get($deposit->payment_data, 'provider') !== 'nowpayments' || $id === '' || $currency === '') {
            throw ValidationException::withMessages(['deposit' => 'No matching NOWPayments invoice is configured.']);
        }

        $payment = $this->provider->paymentStatus($id);
        $order = 'dep_' . $deposit->id;
        if ((string) ($payment['payment_id'] ?? '') !== $id
            || strtolower((string) ($payment['pay_currency'] ?? '')) !== $currency
            || ($payment['order_id'] ?? $order) !== $order
            || empty($payment['payment_status'])) {
            throw ValidationException::withMessages(['deposit' => 'The provider response did not match this invoice.']);
        }

        return array_merge($payment, [
            'order_id' => $order,
            '_provider' => 'nowpayments',
            'payment_status' => strtolower((string) $payment['payment_status']),
        ]);
    }

    public function autoCredit(CryptoDeposit $deposit): void
    {
        if (AdminSetting::getSetting(self::AUTO_SETTING, '0') !== '1' || $deposit->status !== 'pending' || $deposit->isExpired()) {
            return;
        }

        try {
            $this->credit($deposit, $this->snapshot($deposit));
        } catch (\Throwable $exception) {
            Log::warning('Automatic partial deposit credit deferred to review.', [
                'deposit_id' => $deposit->id, 'error' => $exception->getMessage(),
            ]);
        }
    }

    public function credit(CryptoDeposit $deposit, array $payment, array $override = [], ?int $adminId = null): void
    {
        DB::transaction(function () use ($deposit, $payment, $override, $adminId): void {
            $locked = CryptoDeposit::query()->lockForUpdate()->findOrFail($deposit->id);
            $data = $locked->payment_data ?? [];
            $reference = 'crypto-deposit:' . $locked->id;
            if (!in_array($locked->status, ['pending', 'awaiting_admin_review'], true)
                || $locked->completed_at
                || WalletLedgerEntry::where('user_id', $locked->user_id)->where('reference', $reference)->where('entry_type', 'credit')->exists()) {
                throw ValidationException::withMessages(['deposit' => 'This deposit is no longer eligible for credit.']);
            }
            if ($adminId === null && (AdminSetting::getSetting(self::AUTO_SETTING, '0') !== '1'
                || $locked->status !== 'pending' || $locked->isExpired() || !empty($data['late_payment_after_window']))) {
                return;
            }

            $actual = (float) ($payment['actually_paid'] ?? 0);
            if (($payment['payment_status'] ?? '') !== 'partially_paid'
                || $actual >= ($locked->expectedCryptoAmount() ?? 0)
                || in_array(data_get($data, 'provider_status'), ['finished', 'paid', 'paid_over', 'refunded', 'failed'], true)
                || !is_finite($actual) || $actual <= 0
                || (string) ($payment['payment_id'] ?? '') !== (string) ($data['provider_payment_id'] ?? '')
                || strtolower((string) ($payment['pay_currency'] ?? '')) !== strtolower((string) ($data['provider_pay_currency'] ?? ''))) {
                throw ValidationException::withMessages(['deposit' => 'A matching partially paid invoice with a confirmed amount is required. Refresh the status.']);
            }

            $received = (float) ($override['received_amount'] ?? $actual);
            $ngn = data_get($data, 'deposit_input.settlement_preference') === 'ngn';
            $rate = (float) data_get($data, 'deposit_input.quoted_ngn_per_usd', 0);
            $price = (float) data_get($data, 'deposit_input.invoice_crypto_usd_rate', 0);
            if ($ngn && ($price <= 0 || $rate <= 0)) {
                throw ValidationException::withMessages(['deposit' => 'The saved invoice quote is missing. Reconcile this deposit before crediting.']);
            }
            $maximum = $ngn ? round($received * $price * $rate, 2) : round($received, 8, PHP_ROUND_HALF_DOWN);
            if (!$ngn && $maximum > $received) $maximum -= 0.00000001;
            $amount = (float) ($override['credit_amount'] ?? $maximum);
            if ($received <= 0 || $received > $actual || $amount <= 0 || $amount > $maximum
                || $amount !== round($amount, $ngn ? 2 : 8)) {
                throw ValidationException::withMessages(['credit_amount' => 'Use a positive credit within the verified amount and the wallet currency precision.']);
            }

            if ($ngn) {
                app(BalanceSettlementService::class)->creditNgnBalance((int) $locked->user_id, $amount, 'crypto_deposit.completed', $reference);
            } else {
                $wallet = $locked->wallet()->where('user_id', $locked->user_id)->where('currency', $locked->currency)->lockForUpdate()->firstOrFail();
                $wallet->credit($amount, 'crypto_deposit.completed', $reference);
            }

            $settlement = [
                'mode' => $adminId === null ? 'automatic' : 'manual',
                'provider_amount' => (string) $payment['actually_paid'],
                'approved_received_amount' => $received,
                'credited_amount' => $amount,
                'credited_currency' => $ngn ? 'NGN' : $locked->currency,
                'reason' => $override['reason'] ?? null,
                'approved_by' => $adminId,
                'credited_at' => now()->toIso8601String(),
            ];
            AdminAuditLog::create([
                'admin_id' => $adminId,
                'action' => 'crypto_deposit.partial_credited',
                'subject_type' => CryptoDeposit::class,
                'subject_id' => $locked->id,
                'before' => ['status' => $locked->status, 'provider_payment_id' => $data['provider_payment_id']],
                'after' => $settlement,
            ]);
            $locked->update([
                'status' => 'completed',
                'completed_at' => now(),
                'received_amount' => $actual,
                'ngn_credited_amount' => $ngn ? $amount : null,
                'ngn_rate_used' => $ngn ? $rate : null,
                'payment_data' => array_merge($data, [
                    'provider_status' => 'partially_paid',
                    'latest_webhook' => $payment,
                    'partial_settlement' => $settlement,
                    'partial_remaining_crypto' => null,
                    'partial_remaining_usd' => null,
                ]),
            ]);
            DB::afterCommit(function () use ($locked): void {
                try {
                    app(CryptoDepositNotificationService::class)->credited($locked->fresh());
                } catch (\Throwable $exception) {
                    Log::warning('Partial deposit credit notification failed.', ['deposit_id' => $locked->id]);
                }
            });
        });
    }
}

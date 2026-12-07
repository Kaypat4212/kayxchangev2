<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CryptoDeposit;
use App\Models\AdminAuditLog;
use App\Models\AdminSetting;
use App\Services\CryptoWalletService;
use App\Services\PartialCryptoDepositService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminManualCryptoDepositController extends Controller
{
    public function index()
    {
        $deposits = CryptoDeposit::with('user')->latest()->paginate(25);
        $reviewCount = CryptoDeposit::where('status', 'awaiting_admin_review')->count()
            + CryptoDeposit::where('status', 'pending')->where(function ($query): void {
                $query->where('payment_data->provider', 'manual')->orWhere(function ($partial): void {
                    $partial->where('payment_data->provider', 'nowpayments')->where('payment_data->provider_status', 'partially_paid');
                });
            })->count();
        $autoPartialCredit = AdminSetting::getSetting(PartialCryptoDepositService::AUTO_SETTING, '0') === '1';
        return view('admin.manual-crypto-deposits', compact('deposits', 'reviewCount', 'autoPartialCredit'));
    }

    public function refresh(int $deposit, PartialCryptoDepositService $partial, CryptoWalletService $wallets)
    {
        $record = CryptoDeposit::findOrFail($deposit);
        try {
            $payment = $partial->snapshot($record);
            $wallets->processDepositSuccess($payment);
        } catch (\RuntimeException $exception) {
            report($exception);
            return back()->with('error', 'Could not refresh the provider status. Retry shortly.');
        }

        return back()->with('success', 'NOWPayments reports: ' . str_replace('_', ' ', $payment['payment_status']) . '.');
    }

    public function approvePartial(Request $request, int $deposit, PartialCryptoDepositService $partial)
    {
        $override = $request->validate([
            'received_amount' => ['nullable', 'numeric', 'gt:0', 'decimal:0,8'],
            'credit_amount' => ['nullable', 'numeric', 'gt:0', 'decimal:0,8'],
            'reason' => ['required', 'string', 'max:500'],
        ]);
        $record = CryptoDeposit::findOrFail($deposit);
        try {
            $partial->credit($record, $partial->snapshot($record), $override, (int) $request->user()->id);
        } catch (\RuntimeException $exception) {
            report($exception);
            return back()->with('error', 'The partial deposit could not be credited. Check the provider status and try again.');
        }

        return back()->with('success', 'Partial deposit credited and recorded in the audit log.');
    }

    public function updateAutoCredit(Request $request)
    {
        $request->validate(['enabled' => ['required', 'boolean']]);
        $enabled = $request->boolean('enabled') ? '1' : '0';
        DB::transaction(function () use ($request, $enabled): void {
            $key = PartialCryptoDepositService::AUTO_SETTING;
            $now = now();
            AdminSetting::query()->insertOrIgnore([
                'key' => $key, 'value' => '0', 'group' => 'crypto_deposits', 'is_encrypted' => false,
                'created_at' => $now, 'updated_at' => $now,
            ]);
            $setting = AdminSetting::where('key', $key)->lockForUpdate()->firstOrFail();
            $before = $setting->value;
            if ($before === $enabled) return;
            $setting->update(['value' => $enabled]);
            AdminAuditLog::create([
                'admin_id' => $request->user()->id,
                'action' => 'crypto_deposit.partial_auto_credit_changed',
                'subject_type' => AdminSetting::class,
                'subject_id' => $setting->id,
                'before' => ['enabled' => $before === '1'],
                'after' => ['enabled' => $enabled === '1'],
                'ip_address' => $request->ip(),
            ]);
        });

        return back()->with('success', $enabled === '1' ? 'Automatic partial deposit credit enabled.' : 'Automatic partial deposit credit disabled.');
    }

    public function approve(Request $request, int $deposit, CryptoWalletService $wallets)
    {
        $data = $request->validate([
            'received_amount'=>'nullable|numeric|gt:0|max:1000000000',
            'transaction_hash'=>'nullable|string|min:20|max:150|regex:/^[A-Za-z0-9_-]+$/',
        ]);
        $record = CryptoDeposit::findOrFail($deposit);
        $isManual = data_get($record->payment_data, 'provider') === 'manual';
        if (!$isManual && data_get($record->payment_data, 'provider') === 'nowpayments') {
            try {
                $record = $wallets->refreshDepositStatus($record, true);
            } catch (\Throwable $exception) {
                \Illuminate\Support\Facades\Log::warning('Admin could not refresh NOWPayments deposit before approval.', [
                    'deposit_id' => $record->id,
                    'error' => $exception->getMessage(),
                ]);
                return back()->with('error', 'NOWPayments could not be reached to verify the latest status. No balance was credited. Retry shortly.');
            }
        }
        if (($isManual && $record->status !== 'pending') || (!$isManual && $record->status !== 'awaiting_admin_review')) {
            return back()->with('error', 'This deposit is no longer awaiting admin review. Refresh the queue to see its latest status.');
        }
        if (!$isManual) {
            $paymentData = $record->payment_data ?? [];
            $providerStatus = strtolower((string)($paymentData['provider_status'] ?? ''));
            $receivedCrypto = (float)($record->received_amount ?? 0);
            if (data_get($paymentData, 'provider') === 'nowpayments'
                && ($providerStatus !== 'finished' || $receivedCrypto <= 0)) {
                return back()->with('error', 'NOWPayments has not confirmed a completed payment with a received amount yet. No balance was credited.');
            }
            $paymentData['admin_review_approved'] = true;
            $paymentData['admin_reviewed_by'] = auth()->id();
            $paymentData['admin_reviewed_at'] = now()->toIso8601String();
            $record->payment_data = $paymentData;
            $record->save();
            $wallets->processDepositSuccess((array)data_get($paymentData, 'latest_webhook', []));
            $settledToNgn = strtolower((string)data_get($paymentData, 'deposit_input.settlement_preference', 'usd')) === 'ngn';
            return $record->fresh()->status === 'completed'
                ? back()->with('success', $settledToNgn ? 'Confirmed crypto deposit approved and the user’s Naira wallet was credited.' : 'Confirmed crypto deposit approved and the user’s crypto wallet was credited.')
                : back()->with('error', 'Deposit could not be credited. Check the provider record and try again.');
        }
        if (empty($data['received_amount']) || empty($data['transaction_hash'])) {
            return back()->withErrors(['received_amount'=>'Verified amount and transaction hash are required for a manual deposit.']);
        }
        $wallets->processDepositSuccess([
            'order_id'=>'dep_' . $record->id,
            '_provider'=>'manual',
            'payment_status'=>'paid',
            'actually_paid'=>(float)$data['received_amount'],
            'pay_currency'=>(string)data_get($record->payment_data, 'provider_pay_currency', strtolower($record->currency)),
            'price_amount'=>(float)$record->expected_amount,
            'txid'=>$data['transaction_hash'],
            'manual_review'=>true,
        ]);
        if ($record->fresh()->status !== 'completed') return back()->with('error', 'The deposit could not be settled. Confirm it is still pending and retry.');
        return back()->with('success', 'Manual crypto deposit verified and wallet balance credited.');
    }

    public function reject(Request $request, int $deposit)
    {
        $data = $request->validate(['admin_note'=>'nullable|string|max:500']);
        $changed = DB::transaction(function () use ($deposit, $data): bool {
            $record = CryptoDeposit::query()->lockForUpdate()->findOrFail($deposit);
            $isManual = data_get($record->payment_data, 'provider') === 'manual';
            if (($isManual && $record->status !== 'pending') || (!$isManual && $record->status !== 'awaiting_admin_review')) return false;
            $paymentData = $record->payment_data ?? [];
            $paymentData['provider_status'] = 'rejected_by_admin';
            $paymentData['manual_review_note'] = trim((string)($data['admin_note'] ?? ''));
            $paymentData['admin_reviewed_by'] = auth()->id();
            $paymentData['admin_reviewed_at'] = now()->toIso8601String();
            $paymentData['manual_reviewed_by'] = auth()->id();
            $paymentData['manual_reviewed_at'] = now()->toIso8601String();
            $record->payment_data = $paymentData;
            $record->status = 'failed';
            $record->save();
            return true;
        });
        return back()->with($changed ? 'success' : 'error', $changed ? 'Fallback deposit rejected; no balance was credited.' : 'This fallback deposit is no longer awaiting review.');
    }
}

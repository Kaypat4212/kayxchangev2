<?php

namespace App\Observers;

use App\Models\CryptoDeposit;
use App\Models\Deposit;
use App\Services\AdminDepositAlertService;
use Illuminate\Support\Facades\DB;

class AdminDepositObserver
{
    public function created(Deposit|CryptoDeposit $deposit): void
    {
        $notify = static function () use ($deposit): void {
            app()->terminating(static function () use ($deposit): void {
                app(AdminDepositAlertService::class)->created($deposit);
            });
        };

        if (DB::transactionLevel() > 0) DB::afterCommit($notify);
        else $notify();
    }

    public function updated(Deposit|CryptoDeposit $deposit): void
    {
        if (!$deposit instanceof CryptoDeposit) return;

        $oldStatus = (string) $deposit->getOriginal('status');
        $newStatus = (string) $deposit->status;
        $oldReceived = (float) $deposit->getOriginal('received_amount');
        $newReceived = (float) $deposit->received_amount;
        $oldPaymentData = json_decode((string) $deposit->getRawOriginal('payment_data'), true) ?: [];
        $oldProviderStatus = (string) data_get($oldPaymentData, 'provider_status', '');
        $newProviderStatus = (string) data_get($deposit->payment_data, 'provider_status', '');

        if ($oldStatus === $newStatus && abs($oldReceived - $newReceived) < 0.00000001 && $oldProviderStatus === $newProviderStatus) {
            return;
        }

        $notify = static function () use ($deposit, $oldStatus, $newStatus, $oldReceived, $newReceived, $oldProviderStatus, $newProviderStatus): void {
            app()->terminating(static function () use ($deposit, $oldStatus, $newStatus, $oldReceived, $newReceived, $oldProviderStatus, $newProviderStatus): void {
                app(AdminDepositAlertService::class)->cryptoStatusChanged(
                    $deposit->fresh(), $oldStatus, $newStatus, $oldReceived, $newReceived, $oldProviderStatus, $newProviderStatus
                );
            });
        };

        if (DB::transactionLevel() > 0) DB::afterCommit($notify);
        else $notify();
    }
}

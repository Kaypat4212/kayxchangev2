<?php

namespace App\Console\Commands;

use App\Models\SellTrade;
use App\Services\NowPaymentsService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ReconcileNowPaymentsSellReceipts extends Command
{
    protected $signature = 'payments:reconcile-sell-receipts {--limit=50 : Maximum open provider sell receipts to refresh}';
    protected $description = 'Refresh open NOWPayments sell receipts when an IPN is delayed';

    public function handle(NowPaymentsService $provider): int
    {
        $trades = SellTrade::query()
            ->whereNotNull('provider_payment_id')
            ->whereIn('status', ['pending', 'awaiting_payment', 'processing'])
            ->whereNotIn('provider_payment_status', ['finished', 'failed', 'expired', 'refunded'])
            ->oldest('updated_at')
            ->limit(max(1, min(200, (int) $this->option('limit'))))
            ->get();

        $errors = 0;
        foreach ($trades as $trade) {
            try {
                $status = $provider->paymentStatus((string) $trade->provider_payment_id);
                if ((string) ($status['payment_id'] ?? '') !== (string) $trade->provider_payment_id
                    || strtolower((string) ($status['pay_currency'] ?? '')) !== strtolower((string) $trade->provider_pay_currency)
                    || (string) ($status['order_id'] ?? '') !== (string) $trade->provider_order_id) {
                    Log::warning('NOWPayments sell receipt reconciliation returned mismatched payment details', ['sell_trade_id' => $trade->id]);
                    $errors++;
                    continue;
                }
                if (isset($status['price_amount']) && abs((float) $status['price_amount'] - (float) $trade->usd_amount) > 0.02) {
                    Log::warning('NOWPayments sell receipt reconciliation returned a mismatched invoice amount', ['sell_trade_id' => $trade->id]);
                    $errors++;
                    continue;
                }
                $trade->provider_payment_status = strtolower((string) ($status['payment_status'] ?? $trade->provider_payment_status ?? 'waiting'));
                $trade->provider_payment_data = $status;
                $trade->save();
            } catch (\Throwable $exception) {
                $errors++;
                Log::warning('NOWPayments sell receipt refresh failed', ['sell_trade_id' => $trade->id, 'error' => $exception->getMessage()]);
            }
        }

        $this->info(sprintf('NOWPayments sell receipts checked: %d; refresh errors: %d.', $trades->count(), $errors));
        return $errors > 0 ? self::FAILURE : self::SUCCESS;
    }
}

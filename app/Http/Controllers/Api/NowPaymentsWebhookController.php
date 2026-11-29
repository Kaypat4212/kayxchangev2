<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CryptoDeposit;
use App\Models\SellTrade;
use App\Services\CryptoWalletService;
use App\Services\NowPaymentsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class NowPaymentsWebhookController extends Controller
{
    public function health()
    {
        return response()->json([
            'ok' => true,
            'service' => 'nowpayments-ipn',
            'message' => 'NOWPayments IPN endpoint is reachable. Signed POST notifications are required for deposit updates.',
        ])->header('Cache-Control', 'no-store, max-age=0');
    }

    public function __invoke(Request $request, NowPaymentsService $provider, CryptoWalletService $wallets)
    {
        $payload = $request->json()->all();
        $signature = $request->header('x-nowpayments-sig');
        if (!$provider->verifyIpn($payload, $signature)) {
            Log::warning('Rejected invalid NOWPayments IPN signature');
            return response()->json(['error'=>'Invalid signature'], 400);
        }

        $orderId = (string)($payload['order_id'] ?? '');
        if (preg_match('/^sell_[A-Za-z0-9_-]{12,80}$/', $orderId)) {
            $trade = SellTrade::where('provider_order_id', $orderId)->first();
            // The user creates the provider invoice before completing payout details.
            // A subsequent status lookup at finalization reconciles an early IPN.
            if (!$trade) return response()->json(['status'=>'sell trade not finalized']);
            if ((string) $trade->provider_payment_id !== (string) ($payload['payment_id'] ?? '')
                || strtolower((string) $trade->provider_pay_currency) !== strtolower((string) ($payload['pay_currency'] ?? ''))) {
                Log::warning('NOWPayments IPN did not match local sell trade', ['sell_trade_id'=>$trade->id, 'payment_id'=>$payload['payment_id'] ?? null]);
                return response()->json(['error'=>'Payment does not match this sell trade'], 400);
            }
            if (isset($payload['price_amount']) && abs((float)$payload['price_amount'] - (float)$trade->usd_amount) > 0.02) {
                Log::warning('NOWPayments IPN sell invoice amount mismatch', ['sell_trade_id'=>$trade->id]);
                return response()->json(['error'=>'Payment amount mismatch'], 400);
            }
            $trade->provider_payment_status = strtolower((string) ($payload['payment_status'] ?? $trade->provider_payment_status ?? 'waiting'));
            $trade->provider_payment_data = $payload;
            $trade->save();
            return response()->json(['status'=>'sell payment recorded; admin review required']);
        }
        if (!preg_match('/^dep_(\d+)$/', $orderId, $match)) return response()->json(['status'=>'ignored']);

        $deposit = CryptoDeposit::find((int)$match[1]);
        if (!$deposit) return response()->json(['error'=>'Deposit not found'], 404);
        $metadata = $deposit->payment_data ?? [];
        if (($metadata['provider'] ?? null) !== 'nowpayments'
            || (string)($metadata['provider_payment_id'] ?? '') !== (string)($payload['payment_id'] ?? '')
            || strtolower((string)($metadata['provider_pay_currency'] ?? '')) !== strtolower((string)($payload['pay_currency'] ?? ''))) {
            Log::warning('NOWPayments IPN did not match local deposit', ['deposit_id'=>$deposit->id, 'payment_id'=>$payload['payment_id'] ?? null]);
            return response()->json(['error'=>'Payment does not match this deposit'], 400);
        }

        if (isset($payload['price_amount']) && abs((float)$payload['price_amount'] - (float)$deposit->expected_amount) > 0.02) {
            Log::warning('NOWPayments IPN price amount mismatch', ['deposit_id'=>$deposit->id]);
            return response()->json(['error'=>'Payment amount mismatch'], 400);
        }

        $expectedCrypto = (float)($metadata['expected_crypto_amount'] ?? 0);
        $isUnderpaid = $expectedCrypto > 0 && isset($payload['actually_paid'])
            && (float)$payload['actually_paid'] + 0.00000001 < $expectedCrypto;
        if ($isUnderpaid) Log::info('NOWPayments IPN reports an underpayment; recording partial deposit progress', ['deposit_id'=>$deposit->id]);

        $payload['_provider'] = 'nowpayments';
        $wallets->processDepositSuccess($payload);
        return response()->json(['status' => $isUnderpaid ? 'partial' : 'ok']);
    }
}

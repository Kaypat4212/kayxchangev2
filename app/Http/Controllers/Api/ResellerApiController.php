<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CryptoRate;
use App\Models\ResellerOrder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ResellerApiController extends Controller
{
    public function rates(Request $request)
    {
        $profile = $request->attributes->get('resellerProfile');
        $markup = (float) $profile->markup_percent / 100;
        $rates = CryptoRate::query()->orderBy('coin')->get(['coin', 'buy_rate', 'sell_rate'])->map(function ($rate) use ($markup) {
            $buy = (float) $rate->buy_rate;
            $sell = (float) $rate->sell_rate;
            return [
                'asset' => strtoupper((string) $rate->coin),
                'platform_buy_rate_ngn' => $buy,
                'platform_sell_rate_ngn' => $sell,
                'reseller_indicative_buy_rate_ngn' => round($buy * (1 + $markup), 2),
                'reseller_indicative_sell_rate_ngn' => round($sell * (1 - $markup), 2),
            ];
        })->values();

        return response()->json([
            'data' => $rates,
            'meta' => [
                'currency' => 'NGN',
                'markup_percent' => round($markup * 100, 2),
                'updated_at' => now()->toIso8601String(),
                'notice' => 'Indicative rates only. This API currently creates admin-reviewed order requests; it does not debit funds or execute trades.',
            ],
        ]);
    }

    public function createOrder(Request $request)
    {
        $profile = $request->attributes->get('resellerProfile');
        $data = $request->validate([
            'external_reference' => ['required', 'string', 'max:80', 'regex:/^[A-Za-z0-9._:-]+$/'],
            'side' => ['required', 'in:buy,sell'],
            'asset' => ['required', 'string', 'regex:/^[A-Za-z0-9]{2,20}$/'],
            'network' => ['nullable', 'string', 'max:40'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:1000000000000', 'decimal:0,12'],
            'customer_reference' => ['nullable', 'string', 'max:100'],
        ]);
        $asset = strtoupper($data['asset']);
        if (!CryptoRate::whereRaw('UPPER(coin) = ?', [$asset])->exists()) {
            return response()->json(['message' => 'This asset has no active platform rate and cannot be requested.'], 422);
        }

        $result = DB::transaction(function () use ($profile, $data, $asset) {
            // Serialize per-reseller submissions so concurrent calls cannot
            // exceed the monthly allowance or create duplicate references.
            $lockedProfile = $profile->newQuery()->whereKey($profile->id)->lockForUpdate()->firstOrFail();
            $existing = $lockedProfile->orders()->where('external_reference', $data['external_reference'])->first();
            if ($existing) {
                return ['order' => $existing, 'replay' => true, 'limit_reached' => false];
            }

            $monthRequests = $lockedProfile->orders()
                ->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])->count();
            if ($monthRequests >= $lockedProfile->monthly_request_limit) {
                return ['order' => null, 'replay' => false, 'limit_reached' => true];
            }

            $order = ResellerOrder::create([
                'reseller_profile_id' => $lockedProfile->id,
                'external_reference' => $data['external_reference'],
                'side' => $data['side'],
                'asset' => $asset,
                'network' => $data['network'] ?? null,
                'amount' => $data['amount'],
                'customer_reference' => $data['customer_reference'] ?? null,
                'status' => 'pending_review',
            ]);
            return ['order' => $order, 'replay' => false, 'limit_reached' => false];
        });

        if ($result['limit_reached']) {
            return response()->json(['message' => 'Monthly reseller order request allowance reached.'], 429);
        }

        return response()->json([
            'data' => $this->serializeOrder($result['order']),
            'idempotent_replay' => $result['replay'],
        ], $result['replay'] ? 200 : 202);
    }

    public function showOrder(Request $request, int $order)
    {
        $profile = $request->attributes->get('resellerProfile');
        $record = $profile->orders()->findOrFail($order);
        return response()->json(['data' => $this->serializeOrder($record)]);
    }

    private function serializeOrder(ResellerOrder $order): array
    {
        return [
            'id' => $order->id,
            'external_reference' => $order->external_reference,
            'side' => $order->side,
            'asset' => $order->asset,
            'network' => $order->network,
            'amount' => $order->amount,
            'customer_reference' => $order->customer_reference,
            'status' => $order->status,
            'quoted_ngn' => $order->quoted_ngn,
            'admin_note' => $order->admin_note,
            'created_at' => $order->created_at?->toIso8601String(),
            'updated_at' => $order->updated_at?->toIso8601String(),
        ];
    }
}

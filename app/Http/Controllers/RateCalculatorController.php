<?php

namespace App\Http\Controllers;

class RateCalculatorController extends Controller
{
    /**
     * Show the rate calculator page.
     */
    public function index()
    {
        $rates = app(\App\Services\CryptoTradeRateService::class)->configuredRates();
        return view('rates.calculator', compact('rates'));
    }

    /**
     * AJAX: return the current rates as JSON (for live refresh).
     */
    public function apiRates()
    {
        $rates = app(\App\Services\CryptoTradeRateService::class)->configuredRates();
        return response()->json($rates)->header('Cache-Control', 'private, no-store, max-age=0');
    }

    /** Return fresh CoinGecko USD spot prices for assets enabled in admin rates. */
    public function marketPrices(): \Illuminate\Http\JsonResponse
    {
        $configuredCoins = app(\App\Services\CryptoTradeRateService::class)->configuredCoins();
        $supported = array_intersect_key(\App\Services\ExchangeRateService::SUPPORTED_COINS, array_flip($configuredCoins));
        if (!$supported) {
            return response()->json(['coins' => [], 'source' => 'CoinGecko', 'updated_at' => now()->toIso8601String(), 'stale' => false])
                ->header('Cache-Control', 'private, no-store, max-age=0');
        }

        $coinIds = array_values(array_unique(array_column($supported, 'coingecko')));
        $cacheKey = 'rate_calculator_coingecko_market_' . sha1(implode(',', $coinIds));
        try {
            $payload = \Illuminate\Support\Facades\Cache::remember($cacheKey, now()->addSeconds(20), function () use ($supported, $coinIds): array {
                $apiKey = (string) config('services.coingecko.api_key', '');
                $baseUrl = $apiKey !== '' ? 'https://pro-api.coingecko.com/api/v3' : 'https://api.coingecko.com/api/v3';
                $request = \Illuminate\Support\Facades\Http::acceptJson()->timeout(8);
                if ($apiKey !== '') $request = $request->withHeaders(['x-cg-pro-api-key' => $apiKey]);
                $response = $request->get($baseUrl . '/simple/price', [
                    'ids' => implode(',', $coinIds),
                    'vs_currencies' => 'usd',
                    'include_24hr_change' => 'true',
                    'include_last_updated_at' => 'true',
                ]);
                if (!$response->successful()) {
                    throw new \RuntimeException('CoinGecko returned HTTP ' . $response->status() . '.');
                }

                $raw = $response->json();
                $coins = [];
                $latestUpdatedAt = null;
                foreach ($supported as $symbol => $meta) {
                    $item = $raw[$meta['coingecko']] ?? [];
                    $price = $item['usd'] ?? null;
                    if (!is_numeric($price) || (float) $price <= 0) continue;
                    $coinUpdatedAt = isset($item['last_updated_at']) ? (int) $item['last_updated_at'] : null;
                    if ($coinUpdatedAt && ($latestUpdatedAt === null || $coinUpdatedAt < $latestUpdatedAt)) $latestUpdatedAt = $coinUpdatedAt;
                    $coins[] = [
                        'symbol' => $symbol,
                        'name' => $meta['name'],
                        'price_usd' => (float) $price,
                        'change_24h' => is_numeric($item['usd_24h_change'] ?? null) ? (float) $item['usd_24h_change'] : null,
                        'is_live' => true,
                    ];
                }
                if (!$coins) throw new \RuntimeException('CoinGecko returned no prices for configured platform assets.');

                return [
                    'coins' => $coins,
                    'source' => 'CoinGecko',
                    'updated_at' => $latestUpdatedAt ? gmdate(DATE_ATOM, $latestUpdatedAt) : now()->toIso8601String(),
                    'stale' => false,
                ];
            });
        } catch (\Throwable $exception) {
            \Illuminate\Support\Facades\Log::warning('Rate calculator CoinGecko market refresh failed.', ['error' => $exception->getMessage()]);
            return response()->json(['message' => 'Live CoinGecko prices are temporarily unavailable.'], 503)
                ->header('Cache-Control', 'private, no-store, max-age=0');
        }

        return response()->json($payload)->header('Cache-Control', 'private, no-store, max-age=0');
    }

    /** CoinGecko-only prices for homepage crypto conversion, limited to configured platform assets. */
    public function converterPrices(): \Illuminate\Http\JsonResponse
    {
        $configuredCoins = app(\App\Services\CryptoTradeRateService::class)->configuredCoins();
        $supported = array_intersect_key(\App\Services\ExchangeRateService::SUPPORTED_COINS, array_flip($configuredCoins));
        if (!$supported) {
            return response()->json(['coins' => [], 'source' => 'coingecko', 'updated_at' => null]);
        }

        $coinIds = array_values(array_unique(array_column($supported, 'coingecko')));
        $cacheKey = 'homepage_coingecko_converter_' . sha1(implode(',', $coinIds));
        $payload = \Illuminate\Support\Facades\Cache::get($cacheKey);
        if (!is_array($payload)) {
            try {
                $apiKey = (string) config('services.coingecko.api_key', '');
                $baseUrl = $apiKey !== '' ? 'https://pro-api.coingecko.com/api/v3' : 'https://api.coingecko.com/api/v3';
                $request = \Illuminate\Support\Facades\Http::acceptJson()->timeout(8);
                if ($apiKey !== '') $request = $request->withHeaders(['x-cg-pro-api-key' => $apiKey]);

                $response = $request->get($baseUrl . '/simple/price', [
                    'ids' => implode(',', $coinIds),
                    'vs_currencies' => 'usd,ngn',
                    'include_last_updated_at' => 'true',
                ]);
                if (!$response->successful()) {
                    return response()->json(['message' => 'CoinGecko prices are temporarily unavailable.'], 503);
                }

                $raw = $response->json();
                $coins = [];
                $updatedAt = null;
                foreach ($supported as $symbol => $meta) {
                    $price = $raw[$meta['coingecko']] ?? [];
                    if (!is_numeric($price['usd'] ?? null) || (float) $price['usd'] <= 0) continue;
                    $coinUpdated = isset($price['last_updated_at']) ? (int) $price['last_updated_at'] : null;
                    if ($coinUpdated && ($updatedAt === null || $coinUpdated < $updatedAt)) $updatedAt = $coinUpdated;
                    $coins[] = [
                        'symbol' => $symbol,
                        'name' => $meta['name'],
                        'price_usd' => (float) $price['usd'],
                        'price_ngn' => is_numeric($price['ngn'] ?? null) ? (float) $price['ngn'] : null,
                        'coingecko_id' => $meta['coingecko'],
                    ];
                }
                if (!$coins) return response()->json(['message' => 'CoinGecko returned no prices for the configured assets.'], 503);

                $payload = [
                    'coins' => $coins,
                    'source' => 'CoinGecko',
                    'updated_at' => $updatedAt ? gmdate(DATE_ATOM, $updatedAt) : now()->toIso8601String(),
                ];
                \Illuminate\Support\Facades\Cache::put($cacheKey, $payload, now()->addSeconds(60));
            } catch (\Throwable $exception) {
                \Illuminate\Support\Facades\Log::warning('Homepage CoinGecko converter request failed.', ['error' => $exception->getMessage()]);
                return response()->json(['message' => 'CoinGecko prices are temporarily unavailable.'], 503);
            }
        }

        return response()->json($payload)->header('Cache-Control', 'public, max-age=30');
    }
}

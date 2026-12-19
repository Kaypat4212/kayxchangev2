<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\CryptoTradeRateService;

class AdminWalletRateController extends Controller
{
    public function index(CryptoTradeRateService $tradeRates)
    {
        return view('admin.wallet-rates', [
            'buyRate' => $tradeRates->usdNgnRate('buy'),
            'sellRate' => $tradeRates->usdNgnRate('sell'),
        ]);
    }

    public function syncFromUsdt()
    {
        return back()->with('success', 'USD wallet conversions already follow the current platform USDT rates automatically.');
    }

    public function update()
    {
        return back()->with('success', 'USD wallet rates are linked to the platform USDT rates. Update USDT under Admin → Crypto Rates.');
    }
}

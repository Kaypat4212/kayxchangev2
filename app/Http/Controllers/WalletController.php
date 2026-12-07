<?php

namespace App\Http\Controllers;

use App\Exceptions\DepositMinimumException;
use App\Models\Wallet;
use App\Models\CryptoDeposit;
use App\Models\AdminSetting;
use App\Models\SiteContent;
use App\Services\CryptoWalletService;
use App\Services\ExchangeRateService;
use App\Services\AdminTradeAlertService;
use App\Services\CryptoTradeRateService;
use App\Services\BalanceSettlementService;
use App\Services\WalletLedgerService;
use App\Models\PortfolioWithdrawal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Carbon\Carbon;

class WalletController extends Controller
{
    protected $cryptoWalletService;

    public function __construct(CryptoWalletService $cryptoWalletService)
    {
        $this->cryptoWalletService = $cryptoWalletService;
    }

    /**
     * Display user's wallet dashboard
     */
    public function index()
    {
        $user = Auth::user();
        $wallets = $this->cryptoWalletService->getUserWallets($user);
        $market = app(ExchangeRateService::class)->getUsdRates();
        $ngnPerUsd = $this->ngnPerUsdRate();
        $liveCoins = $market['_live_coins'] ?? [];
        $prices = [];
        foreach ($liveCoins as $coin) {
            if (is_numeric($market[$coin] ?? null)) {
                $prices[$coin] = ['price_usd' => (float) $market[$coin], 'change_24h' => $market['_change_24h'][$coin] ?? null];
            }
        }
        $portfolioUsd = 0.0;
        $valuationComplete = true;
        foreach ($wallets as $wallet) {
            $currency = strtoupper($wallet->currency);
            if (in_array($currency, ['NGN', 'USD', 'EUR'], true)) continue;
            if (isset($prices[$currency])) $portfolioUsd += (float) $wallet->balance * $prices[$currency]['price_usd'];
            elseif ((float) $wallet->balance > 0) $valuationComplete = false;
        }
        if (!$valuationComplete) $portfolioUsd = null;
        $portfolioNgn = $portfolioUsd !== null && $ngnPerUsd > 0 ? $portfolioUsd * $ngnPerUsd : null;
        $marketMeta = [
            'source' => $market['_source'] ?? 'unavailable',
            'updated_at' => $market['_updated_at'] ?? null,
            'stale' => (bool) ($market['_stale'] ?? false),
            'is_live' => !empty($prices) && !($market['_stale'] ?? false) && ($market['_source'] ?? 'fallback') !== 'fallback',
        ];

        // Get recent transactions (deposits, withdrawals, transfers)
        $recentDeposits = CryptoDeposit::where('user_id', $user->id)
            ->latest()
            ->limit(5)
            ->get();

        return view('wallet.index', compact('wallets', 'recentDeposits', 'prices', 'marketMeta', 'ngnPerUsd', 'portfolioUsd', 'portfolioNgn'));
    }

    public function marketPrices(ExchangeRateService $marketService)
    {
        $market = $marketService->getUsdRates();
        $liveCoins = $market['_live_coins'] ?? [];
        $prices = [];
        foreach ($liveCoins as $coin) {
            if (is_numeric($market[$coin] ?? null)) {
                $prices[$coin] = ['price_usd' => (float) $market[$coin], 'change_24h' => $market['_change_24h'][$coin] ?? null];
            }
        }
        return response()->json([
            'prices' => $prices,
            'source' => $market['_source'] ?? 'unavailable',
            'updated_at' => $market['_updated_at'] ?? null,
            'stale' => (bool) ($market['_stale'] ?? false),
            'ngn_per_usd' => $this->ngnPerUsdRate(),
            'ngn_balance' => (float) Auth::user()->balance,
            'wallets' => Auth::user()->wallets()->where('is_active', true)
                ->whereIn('currency', array_keys($this->cryptoWalletService->getSupportedCryptos()))
                ->get(['currency', 'balance'])->mapWithKeys(fn ($wallet) => [strtoupper($wallet->currency) => (float) $wallet->balance]),
        ])->header('Cache-Control', 'private, no-store');
    }

    private function ngnPerUsdRate(): float
    {
        $configured = (float) AdminSetting::getSetting('usd_wallet_sell_rate_ngn', 0);
        return $configured > 0 ? $configured : (float) (app(CryptoTradeRateService::class)->rate('USDT', 'sell') ?? 0);
    }

    public function usd(CryptoTradeRateService $tradeRates)
    {
        $user = Auth::user();
        $this->cryptoWalletService->getUserWallets($user);
        $wallets = $user->wallets()->where('is_active', true)
            ->whereIn('currency', array_keys($this->cryptoWalletService->getSupportedCryptos()))
            ->whereNotIn('currency', ['NGN', 'USD', 'EUR'])->orderBy('currency')->get();
        $market = app(ExchangeRateService::class)->getUsdRates();
        $marketPrices = [];
        $portfolioValueUsd = 0.0;
        $valuationComplete = true;
        foreach ($wallets as $assetWallet) {
            $coin = strtoupper((string) $assetWallet->currency);
            $price = is_numeric($market[$coin] ?? null) ? (float) $market[$coin] : 0.0;
            $marketPrices[$coin] = $price;
            if ($price > 0) $portfolioValueUsd += (float) $assetWallet->balance * $price;
            elseif ((float) $assetWallet->balance > 0) $valuationComplete = false;
        }
        $usdtRates = $tradeRates->rates(['USDT'])['USDT'] ?? ['buy_rate' => null, 'sell_rate' => null];
        $configuredSellRate = (float) AdminSetting::getSetting('usd_wallet_sell_rate_ngn', 0);
        $sellRate = $configuredSellRate > 0 ? $configuredSellRate : (float) ($usdtRates['sell_rate'] ?? 0);
        $marketStale = (bool) ($market['_stale'] ?? false);
        $marketChanges = (array) ($market['_change_24h'] ?? []);
        $minimumWithdrawalNgn = (float) config('withdrawal.minimum', 10);
        return view('wallet.usd', compact('wallets', 'marketPrices', 'marketChanges', 'portfolioValueUsd', 'valuationComplete', 'marketStale', 'sellRate', 'minimumWithdrawalNgn'));
    }

    public function withdrawUsdToNaira(Request $request, CryptoTradeRateService $tradeRates)
    {
        $request->validate(['pin' => 'required|digits:4']);
        $assetAmounts = collect((array) $request->input('asset_amounts', []))
            ->mapWithKeys(fn ($amount, $asset) => [strtoupper((string) $asset) => is_numeric($amount) ? round((float) $amount, 8) : 0.0])
            ->filter(fn ($amount) => $amount > 0);
        if ($assetAmounts->keys()->contains(fn ($coin) => in_array($coin, ['NGN', 'USD', 'EUR'], true))) {
            return back()->withErrors(['asset_amounts' => 'Choose a crypto wallet to convert. The USD portfolio figure itself is read-only.'])->withInput();
        }
        if ($assetAmounts->isEmpty()) {
            return back()->withErrors(['asset_amounts' => 'Enter an amount for at least one wallet to withdraw.'])->withInput();
        }
        if ($assetAmounts->count() > 12 || $assetAmounts->contains(fn ($amount) => $amount < 0.00000001 || $amount > 1000000000)) {
            return back()->withErrors(['asset_amounts' => 'One or more asset amounts are outside the supported range.'])->withInput();
        }

        $market = app(ExchangeRateService::class)->getUsdRates();
        if (($market['_stale'] ?? false) === true) {
            return back()->withErrors(['asset_amounts' => 'A fresh crypto price is required for this withdrawal. Please try again shortly.'])->withInput();
        }
        $snapshot = [];
        $usdValue = 0.0;
        foreach ($assetAmounts as $coin => $amount) {
            $price = (float) ($market[$coin] ?? 0);
            if ($price <= 0) {
                return back()->withErrors(['asset_amounts' => "A live USD price is unavailable for {$coin}. Remove it or try again later."])->withInput();
            }
            $lineUsd = round($amount * $price, 8);
            $usdValue += $lineUsd;
            $snapshot[$coin] = ['amount' => $amount, 'price_usd' => $price, 'value_usd' => $lineUsd];
        }
        $configuredRate = (float) AdminSetting::getSetting('usd_wallet_sell_rate_ngn', 0);
        $rate = $configuredRate > 0 ? $configuredRate : (float) ($tradeRates->rate('USDT', 'sell') ?? 0);
        if ($rate <= 0) {
            return back()->withErrors(['amount' => 'USD conversion is temporarily unavailable because the platform rate has not been configured.'])->withInput();
        }

        $amountNgn = round($usdValue * $rate, 2);
        $minimumWithdrawalNgn = max(1.0, (float) config('withdrawal.minimum', 10));
        if ($amountNgn < $minimumWithdrawalNgn) return back()->withErrors(['asset_amounts' => 'The selected amount must convert to at least ₦' . number_format($minimumWithdrawalNgn, 2) . '.'])->withInput();
        $reference = 'USD-NGN-' . Str::upper(Str::random(12));
        $result = DB::transaction(function () use ($request, $assetAmounts, $usdValue, $amountNgn, $rate, $reference, $snapshot) {
            $user = \App\Models\User::query()->lockForUpdate()->findOrFail(Auth::id());
            if ($user->pin_locked_until && Carbon::now()->lt($user->pin_locked_until)) {
                $minutes = max(1, (int) ceil(Carbon::now()->diffInSeconds($user->pin_locked_until) / 60));
                return ['error' => "PIN locked. Try again in {$minutes} minute(s)."];
            }
            if (!$user->transaction_pin || !Hash::check($request->input('pin'), $user->transaction_pin)) {
                $user->pin_attempts = (int) ($user->pin_attempts ?? 0) + 1;
                if ($user->pin_attempts >= 5) $user->pin_locked_until = Carbon::now()->addMinutes(15);
                $user->save();
                $remaining = max(0, 5 - $user->pin_attempts);
                return ['error' => "Incorrect transaction PIN. {$remaining} attempt(s) remaining."];
            }

            $user->pin_attempts = 0;
            $user->pin_locked_until = null;
            $user->save();
            $lockedWallets = Wallet::query()->where('user_id', $user->id)->whereIn('currency', $assetAmounts->keys())->orderBy('currency')->lockForUpdate()->get()->keyBy(fn ($wallet) => strtoupper((string) $wallet->currency));
            foreach ($assetAmounts as $coin => $amount) {
                $wallet = $lockedWallets->get($coin);
                if (!$wallet || (float) $wallet->balance + 0.00000001 < $amount) {
                    return ['error' => "Insufficient {$coin} wallet balance. Refresh the page and try again."];
                }
            }
            foreach ($assetAmounts as $coin => $amount) {
                $wallet = $lockedWallets->get($coin);
                $wallet->balance = round((float) $wallet->balance - $amount, 8);
                $wallet->save();
                app(WalletLedgerService::class)->record($wallet, -$amount, 'crypto_portfolio.withdraw_to_ngn', $reference, [
                    'asset' => $coin,
                    'usd_value' => $snapshot[$coin]['value_usd'],
                    'market_price_usd' => $snapshot[$coin]['price_usd'],
                    'ngn_rate_used' => $rate,
                    'ngn_credit' => $amountNgn,
                ]);
            }
            app(BalanceSettlementService::class)->adjustNgnBalance((int) $user->id, $amountNgn, 'usd_wallet.withdraw_to_ngn', $reference);
            PortfolioWithdrawal::create([
                'user_id' => $user->id,
                'reference' => $reference,
                'asset_amounts' => $assetAmounts->all(),
                'usd_value' => $usdValue,
                'ngn_rate' => $rate,
                'naira_amount' => $amountNgn,
                'status' => 'completed',
                'rate_snapshot' => $snapshot,
            ]);
            return ['success' => true];
        });

        if (!empty($result['error'])) return back()->withErrors(['pin' => $result['error']])->withInput();
        return redirect()->route('wallet.usd', ['withdraw' => 1])->with('success', '₦' . number_format($amountNgn, 2) . ' has been added to your Naira wallet. The selected crypto was converted at your confirmed portfolio rates.');
    }

    public function crypto(\App\Services\CryptoTradeRateService $tradeRates)
    {
        $this->cryptoWalletService->getUserWallets(Auth::user());
        $wallets = Auth::user()->wallets()->where('is_active', true)
            ->whereIn('currency', array_keys($this->cryptoWalletService->getSupportedCryptos()))
            ->whereNotIn('currency', ['NGN', 'USD', 'EUR'])->orderBy('currency')->get();
        $rates = $tradeRates->rates($wallets->pluck('currency')->map(fn ($coin) => strtoupper($coin))->all());
        $market = app(ExchangeRateService::class)->getUsdRates();
        $marketPrices = [];
        foreach ($wallets as $wallet) {
            $currency = strtoupper((string) $wallet->currency);
            if (is_numeric($market[$currency] ?? null) && (float) $market[$currency] > 0) {
                $marketPrices[$currency] = [
                    'usd' => (float) $market[$currency],
                    'change_24h' => $market['_change_24h'][$currency] ?? null,
                    'live' => in_array($currency, $market['_live_coins'] ?? [], true),
                ];
            }
        }
        $portfolioUsd = 0.0;
        $valuationComplete = true;
        foreach ($wallets as $wallet) {
            $currency = strtoupper((string) $wallet->currency);
            if (isset($marketPrices[$currency])) {
                $portfolioUsd += (float) $wallet->balance * $marketPrices[$currency]['usd'];
            } elseif ((float) $wallet->balance > 0) {
                $valuationComplete = false;
            }
        }
        if (!$valuationComplete) $portfolioUsd = null;
        $ngnPerUsd = $this->ngnPerUsdRate();
        $portfolioNgn = $portfolioUsd !== null && $ngnPerUsd > 0 ? $portfolioUsd * $ngnPerUsd : null;
        $completedDeposits = CryptoDeposit::where('user_id', Auth::id())->where('status', 'completed')->get(['currency', 'received_amount', 'payment_data']);
        $depositedTotals = $completedDeposits->groupBy(fn ($deposit) => strtoupper((string) $deposit->currency))
            ->map(fn ($items) => (float) $items->sum(fn ($deposit) => (float) ($deposit->received_amount ?? 0)))->all();
        $depositedValueUsd = (float) $completedDeposits->sum(fn ($deposit) => (float) data_get($deposit->payment_data, 'deposit_valuation.market_value_usd', 0));
        $marketUpdatedAt = $market['_updated_at'] ?? null;
        $marketSource = $market['_source'] ?? 'unavailable';
        $marketStale = (bool) ($market['_stale'] ?? false) || $marketSource === 'fallback';
        $logoFiles = ['BTC' => 'btc.svg', 'ETH' => 'eth.svg', 'LTC' => 'ltc.svg'];
        $logoGlyphs = ['BTC' => '₿', 'ETH' => 'Ξ', 'USDT' => '₮', 'USDC' => '$', 'BNB' => '◆', 'SOL' => '◎', 'XRP' => 'X', 'DOGE' => 'Ð', 'LTC' => 'Ł', 'TRX' => 'T', 'ADA' => '₳', 'TON' => 'TON'];
        return view('wallet.crypto', compact('wallets', 'rates', 'depositedTotals', 'depositedValueUsd', 'completedDeposits', 'marketPrices', 'portfolioUsd', 'portfolioNgn', 'marketUpdatedAt', 'marketSource', 'marketStale', 'logoFiles', 'logoGlyphs'));
    }

    /** Download the signed-in user's crypto wallet ledger as a CSV statement. */
    public function cryptoStatement(Request $request)
    {
        $filters = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        abort_unless(\Illuminate\Support\Facades\Schema::hasTable('wallet_ledger_entries'), 503, 'Wallet statements are temporarily unavailable.');

        $query = \App\Models\WalletLedgerEntry::query()
            ->where('user_id', Auth::id())
            ->whereNotIn(\Illuminate\Support\Facades\DB::raw('UPPER(currency)'), ['NGN', 'USD', 'EUR'])
            ->orderBy('created_at');
        if (!empty($filters['from'])) $query->where('created_at', '>=', Carbon::parse($filters['from'])->startOfDay());
        if (!empty($filters['to'])) $query->where('created_at', '<=', Carbon::parse($filters['to'])->endOfDay());

        $filename = 'crypto-wallet-statement-' . now()->format('Y-m-d') . '.csv';
        return response()->streamDownload(function () use ($query) {
            $output = fopen('php://output', 'w');
            fputcsv($output, ['Date (UTC)', 'Asset', 'Entry type', 'Amount', 'Balance after', 'Source', 'Reference']);
            $query->chunk(500, function ($entries) use ($output) {
                foreach ($entries as $entry) {
                    fputcsv($output, [
                        optional($entry->created_at)->utc()->toIso8601String(),
                        strtoupper((string) $entry->currency),
                        (string) $entry->entry_type,
                        (string) $entry->amount,
                        (string) $entry->balance_after,
                        (string) $entry->source,
                        (string) $entry->reference,
                    ]);
                }
            });
            fclose($output);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function cryptoSellForm(\App\Services\NowPaymentsConversionService $selling): \Illuminate\Http\Response|\Illuminate\Contracts\View\View
    {
        abort_unless(AdminSetting::getSetting('nowpayments_wallet_sell_enabled', '0') === '1', 404);
        $user = Auth::user();
        $this->cryptoWalletService->getUserWallets($user);
        $supported = $selling->supportedCoins();
        $wallets = $user->wallets()->where('is_active', true)->whereIn('currency', $supported)->orderBy('currency')->get();
        $market = app(ExchangeRateService::class)->getUsdRates();
        $marketPrices = [];
        foreach ($wallets as $wallet) {
            $coin = strtoupper((string) $wallet->currency);
            if (is_numeric($market[$coin] ?? null) && (float) $market[$coin] > 0) $marketPrices[$coin] = (float) $market[$coin];
        }
        $ngnRate = $this->ngnPerUsdRate();
        $feePercent = $selling->totalFeePercent();
        $minimumUsd = max(0.01, (float) AdminSetting::getSetting('convert_min_usd', '1'));
        $maximumUsd = max($minimumUsd, (float) AdminSetting::getSetting('convert_max_usd', '1000'));
        $marketFresh = !($market['_stale'] ?? true) && ($market['_source'] ?? 'fallback') !== 'fallback';
        $providerReady = app(\App\Services\NowPaymentsService::class)->isWalletSellReady();
        return view('wallet.crypto-sell', compact('wallets', 'marketPrices', 'ngnRate', 'feePercent', 'minimumUsd', 'maximumUsd', 'marketFresh', 'providerReady'));
    }

    public function submitCryptoSell(Request $request, \App\Services\NowPaymentsConversionService $selling)
    {
        abort_unless(AdminSetting::getSetting('nowpayments_wallet_sell_enabled', '0') === '1', 404);
        $data = $request->validate([
            'wallet_id' => ['required', 'integer'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:1000000000'],
            'pin' => ['required', 'digits:4'],
            'request_key' => ['required', 'uuid'],
        ]);
        $user = Auth::user();
        $wallet = $user->wallets()->whereKey($data['wallet_id'])->where('is_active', true)->firstOrFail();
        $coin = strtoupper((string) $wallet->currency);
        if (!in_array($coin, $selling->supportedCoins(), true)) return back()->withErrors(['wallet_id' => 'That asset is not currently enabled for automated wallet sales.'])->withInput();

        $pinResult = DB::transaction(function () use ($user, $data): ?string {
            $lockedUser = \App\Models\User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
            if ($lockedUser->pin_locked_until && Carbon::now()->lt($lockedUser->pin_locked_until)) {
                $minutes = max(1, (int) ceil(Carbon::now()->diffInSeconds($lockedUser->pin_locked_until) / 60));
                return "PIN locked. Try again in {$minutes} minute(s).";
            }
            if (!$lockedUser->transaction_pin || !Hash::check($data['pin'], $lockedUser->transaction_pin)) {
                $lockedUser->pin_attempts = (int) ($lockedUser->pin_attempts ?? 0) + 1;
                if ($lockedUser->pin_attempts >= 5) $lockedUser->pin_locked_until = Carbon::now()->addMinutes(15);
                $lockedUser->save();
                return 'Incorrect transaction PIN.';
            }
            $lockedUser->pin_attempts = 0;
            $lockedUser->pin_locked_until = null;
            $lockedUser->save();
            return null;
        });
        if ($pinResult) return back()->withErrors(['pin' => $pinResult])->withInput($request->except('pin'));

        $market = app(ExchangeRateService::class)->getUsdRates();
        $liveCoins = $market['_live_coins'] ?? [];
        $marketPrice = (float) ($market[$coin] ?? 0);
        if (($market['_stale'] ?? true) || !in_array($coin, $liveCoins, true) || $marketPrice <= 0) {
            return back()->withErrors(['amount' => 'A fresh market price for ' . $coin . ' is unavailable. Your wallet has not been changed; try again shortly.'])->withInput($request->except('pin'));
        }
        $amount = round((float) $data['amount'], 8);
        $usdValue = round($amount * $marketPrice, 8);
        $minimumUsd = max(0.01, (float) AdminSetting::getSetting('convert_min_usd', '1'));
        $maximumUsd = max($minimumUsd, (float) AdminSetting::getSetting('convert_max_usd', '1000'));
        if ($usdValue < $minimumUsd || $usdValue > $maximumUsd) {
            return back()->withErrors(['amount' => 'This sell must be between $' . number_format($minimumUsd, 2) . ' and $' . number_format($maximumUsd, 2) . ' at the current market price.'])->withInput($request->except('pin'));
        }
        $nairaRate = $this->ngnPerUsdRate();
        if ($nairaRate <= 0) return back()->withErrors(['amount' => 'The current Naira conversion rate is unavailable.'])->withInput($request->except('pin'));
        $estimatedNaira = round($usdValue * $nairaRate * (1 - $selling->totalFeePercent() / 100), 2);
        if (!$user->kyc_verified && $estimatedNaira > 500000) {
            return back()->withErrors(['amount' => 'Unverified users can sell up to ₦500,000 per transaction. Complete KYC to increase your limit.'])->withInput($request->except('pin'));
        }

        try {
            $conversion = $selling->submitWalletSell($user, $wallet, $amount, [
                'usd_value' => $usdValue,
                'market_price_usd' => $marketPrice,
                'ngn_rate' => $nairaRate,
                'estimated_naira' => $estimatedNaira,
            ], $data['request_key']);
            return redirect()->route('wallet.crypto.sell.show', $conversion)->with('success', $conversion->status === 'completed'
                ? 'Crypto sale completed and your Naira wallet was credited.'
                : 'Crypto sale submitted. Your crypto is reserved while the conversion is confirmed.');
        } catch (\Throwable $exception) {
            Log::warning('NOWPayments crypto wallet sell submission failed.', [
                'user_id' => $user->id, 'coin' => $coin, 'exception_class' => $exception::class,
                'message' => mb_substr($exception->getMessage(), 0, 240),
            ]);
            $customerMessage = str_ireplace(['NOWPayments Custody', 'NOWPayments', 'Custody'], 'automated payment service', $exception->getMessage());
            return back()->withErrors(['amount' => $customerMessage])->withInput($request->except('pin'));
        }
    }

    public function cryptoSellShow(int $conversionId, \App\Services\NowPaymentsConversionService $selling)
    {
        $conversion = \App\Models\Conversion::query()->whereKey($conversionId)->where('user_id', Auth::id())
            ->where('mode', 'nowpayments')->firstOrFail();
        abort_unless((bool) data_get($conversion->cryptomus_response, 'wallet_sell_to_ngn'), 404);
        if (in_array($conversion->status, ['pending', 'processing'], true) && $conversion->provider_conversion_id) {
            try { $conversion = $selling->refresh($conversion); }
            catch (\Throwable $exception) { Log::info('User crypto sale status refresh was unavailable.', ['conversion_id' => $conversion->id, 'exception_class' => $exception::class]); }
        }
        return view('wallet.crypto-sell-status', compact('conversion'));
    }

    /**
     * Show crypto deposit page
     */
    public function deposit(Request $request)
    {
        $user = Auth::user();
        $wallets = $this->cryptoWalletService->getUserWallets($user);
        $supportedCryptos = $this->cryptoWalletService->getSupportedCryptos();

        $selectedCurrency = strtoupper((string) old('currency', $request->query('currency', '')));
        if (!array_key_exists($selectedCurrency, $supportedCryptos)) $selectedCurrency = '';
        $selectedNetwork = strtoupper((string) old('network', $request->query('network', '')));
        if (!in_array($selectedNetwork, $supportedCryptos[$selectedCurrency]['networks'] ?? [], true)) {
            $selectedNetwork = $supportedCryptos[$selectedCurrency]['networks'][0] ?? '';
        }

        $depositProvider = $this->cryptoWalletService->depositProviderLabel();
        $ngnSettlementAvailable = $depositProvider === 'NOWPayments';
        $settlementPreference = old('settlement_preference', Auth::user()->crypto_deposit_settlement_preference === 'ngn' ? 'ngn' : 'usd');
        if (!$ngnSettlementAvailable) $settlementPreference = 'usd';
        $sellRates = app(CryptoTradeRateService::class)->rates(array_keys($supportedCryptos));
        return view('wallet.deposit', compact('wallets', 'supportedCryptos', 'depositProvider', 'selectedCurrency', 'selectedNetwork', 'settlementPreference', 'sellRates', 'ngnSettlementAvailable'));
    }

    public function depositMinimum(Request $request, \App\Services\CryptoDepositConfiguration $configuration, \App\Services\NowPaymentsService $nowPayments)
    {
        $currency = strtoupper((string) $request->query('currency', ''));
        $network = strtoupper((string) $request->query('network', ''));
        $supported = $this->cryptoWalletService->getSupportedCryptos();
        abort_unless(in_array($network, $supported[$currency]['networks'] ?? [], true), 422, 'Choose a supported asset and network.');

        $adminFloor = $configuration->minimumUsd($currency, $network);
        $providerMinimum = null;
        $providerStatus = 'not_active';
        if ($this->cryptoWalletService->depositProviderLabel() === 'NOWPayments') {
            try {
                $code = $this->cryptoWalletService->nowPaymentsCurrencyCode($currency, $network);
                $minimum = $nowPayments->minimumUsd($code);
                if ($minimum > 0) {
                    $providerMinimum = round($minimum, 2);
                    $providerStatus = 'live';
                } else {
                    $providerStatus = 'unavailable';
                }
            } catch (\Throwable $exception) {
                \Illuminate\Support\Facades\Log::warning('Unable to load live NOWPayments deposit minimum for customer quote.', [
                    'currency' => $currency,
                    'network' => $network,
                    'error' => $exception->getMessage(),
                ]);
                $providerStatus = 'unavailable';
            }
        }

        return response()->json([
            'currency' => $currency,
            'network' => $network,
            'admin_minimum_usd' => round($adminFloor, 2),
            'provider_minimum_usd' => $providerMinimum,
            'minimum_usd' => max($adminFloor, $providerMinimum ?? 0),
            'provider_status' => $providerStatus,
        ])->header('Cache-Control', 'private, no-store, max-age=0');
    }

    /**
     * Create a crypto deposit invoice
     */
    public function createDeposit(Request $request)
    {
        $request->validate([
            'currency' => 'required|string|in:' . implode(',', array_keys($this->cryptoWalletService->getSupportedCryptos())),
            'amount' => 'required|numeric|min:0.00000001',
            'input_type' => 'required|in:usd,crypto',
            'network' => 'required|string|max:20',
            'settlement_preference' => 'required|in:ngn,usd',
        ]);

        try {
            $user = Auth::user();
            $settlementPreference = $request->input('settlement_preference');
            if ($settlementPreference === 'ngn' && $this->cryptoWalletService->depositProviderLabel() !== 'NOWPayments') {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'settlement_preference' => 'Naira settlement is temporarily unavailable. Choose a crypto wallet destination or try again later.',
                ]);
            }
            $currency = strtoupper($request->input('currency'));
            $network = strtoupper($request->input('network'));
            $supported = $this->cryptoWalletService->getSupportedCryptos();
            if (!in_array($network, $supported[$currency]['networks'] ?? [], true)) {
                throw \Illuminate\Validation\ValidationException::withMessages(['network' => 'Choose a supported network for the selected asset.']);
            }
            $inputAmount = (float) $request->input('amount');
            $market = app(ExchangeRateService::class)->getUsdRates();
            $liveCoins = $market['_live_coins'] ?? [];
            $marketPrice = in_array($currency, $liveCoins, true) ? (float) ($market[$currency] ?? 0) : 0.0;
            if ($request->input('input_type') === 'crypto' && ($marketPrice <= 0 || ($market['_stale'] ?? false))) {
                throw \Illuminate\Validation\ValidationException::withMessages(['amount' => 'A live market price is unavailable for this asset. Select USD input or try again shortly.']);
            }
            $platformSellRate = (float) (app(CryptoTradeRateService::class)->rate($currency, 'sell') ?? 0);
            if ($settlementPreference === 'ngn' && $platformSellRate <= 0) {
                throw \Illuminate\Validation\ValidationException::withMessages(['settlement_preference' => 'A platform sell rate is not configured for this asset. Choose another coin or a crypto wallet destination.']);
            }
            $usdAmount = $request->input('input_type') === 'crypto' ? $inputAmount * $marketPrice : $inputAmount;
            if ($usdAmount < 0.01) {
                throw \Illuminate\Validation\ValidationException::withMessages(['amount' => 'The USD value must be at least $0.01.']);
            }
            $inputDetails = [
                'input_type' => $request->input('input_type'),
                'network' => $network,
                'input_amount' => $inputAmount,
                'input_currency' => $request->input('input_type') === 'crypto' ? $currency : 'USD',
                'input_usd_amount' => round($usdAmount, 8),
                'quoted_market_price_usd' => $marketPrice > 0 ? $marketPrice : null,
                'market_source' => $market['_source'] ?? null,
                'quoted_at' => $market['_updated_at'] ?? null,
                'settlement_preference' => $settlementPreference,
                'quoted_ngn_per_usd' => $platformSellRate > 0 ? $platformSellRate : null,
            ];
            $result = $this->cryptoWalletService->createCryptoDeposit(
                $user,
                $currency,
                $usdAmount,
                $inputDetails
            );

            // Keep NOWPayments customers on our live status page so partial
            // payment instructions and provider status polling stay visible.
            if (($result['provider'] ?? null) === 'nowpayments') {
                return redirect()->route('wallet.deposit.success', $result['deposit']->id);
            }

            if ($result['payment_url']) {
                return redirect($result['payment_url']);
            }

            return redirect()->route('wallet.deposit.success', $result['deposit']->id);

        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
        } catch (DepositMinimumException $e) {
            return back()->with('deposit_error', [
                'title'=>'Deposit amount is below the minimum',
                'message'=>'The minimum for this asset and network is $' . number_format($e->minimumUsd, 2) . ' USD. Increase the amount and try again. No balance was deducted.',
            ]);
        } catch (\Exception $e) {
            $mode = SiteContent::get('site_mode', 'production');
            $rawMessage = $e->getMessage();
            $normalized = strtoupper($rawMessage);
            if (str_contains($normalized, 'AMOUNT_MINIMAL_ERROR') || str_contains($normalized, 'LESS THAN MINIMAL')) {
                $title = 'Deposit amount is below the minimum';
                $message = 'This amount is below the minimum for the selected asset and network. Increase the amount or choose another network, then try again. No balance was deducted.';
            } elseif (str_contains($normalized, 'INVALID_API_KEY') || str_contains($normalized, 'REJECTED THE API KEY') || str_contains($normalized, 'UNAUTHORIZED')) {
                $title = 'Crypto deposits are temporarily unavailable';
                $message = 'We could not verify the secure payment service configuration. Please try again later or contact support. No balance was deducted.';
            } elseif (str_contains($normalized, 'TEMPORARILY UNAVAILABLE') || str_contains($normalized, 'TEMPORARILY UNREACHABLE')) {
                $title = 'Payment service is temporarily unavailable';
                $message = 'The payment service did not respond in time. Please try again shortly or contact support. No balance was deducted.';
            } elseif (str_contains($normalized, 'NETWORK') || str_contains($normalized, 'CURRENCY')) {
                $title = 'This deposit option is unavailable';
                $message = 'The selected asset or network could not be used right now. Choose another available network or try again later. No balance was deducted.';
            } else {
                $title = 'We could not create your deposit';
                $message = 'Please check your amount and network, then try again in a few minutes. If the problem continues, contact support. No balance was deducted.';
            }

            Log::error('Crypto deposit invoice creation failed', [
                'user_id' => Auth::id(),
                'currency' => strtoupper((string)$request->input('currency')),
                'network' => strtoupper((string)$request->input('network')),
                'site_mode' => $mode,
                'exception' => $rawMessage,
            ]);
            if (str_contains($normalized, 'INVALID_API_KEY') || str_contains($normalized, 'REJECTED THE API KEY') || str_contains($normalized, 'UNAUTHORIZED')) {
                Cache::put('provider_health.nowpayments.last_error', [
                    'at' => now()->toIso8601String(),
                    'message' => 'Invoice authorization failed. Verify the saved API key and Sandbox/Live environment in payment settings.',
                    'environment' => AdminSetting::getSetting('nowpayments_sandbox', '0') === '1' ? 'sandbox' : 'live',
                ], now()->addDays(7));
            }

            $depositError = ['title'=>$title, 'message'=>$message];
            if ($mode === 'developer' && Auth::user()?->is_admin) {
                $depositError['diagnostic'] = $rawMessage;
            }
            return back()->with('deposit_error', $depositError);
        }
    }

    /**
     * Deposit success page
     */
    public function depositSuccess($id)
    {
        $deposit = CryptoDeposit::where('id', $id)
            ->where('user_id', Auth::id())
            ->firstOrFail();
        $deposit = $this->cryptoWalletService->refreshDepositStatus($deposit);
        $paymentData = $deposit->payment_data ?? [];
        $depositInput = $paymentData['deposit_input'] ?? [];

        return response()->view('wallet.deposit-success', compact('deposit', 'depositInput'))
            ->header('Cache-Control', 'private, no-store, no-cache, must-revalidate, max-age=0')
            ->header('Pragma', 'no-cache')
            ->header('Expires', '0');
    }

    /**
     * Deposit failed page
     */
    public function depositFailed($id)
    {
        $deposit = CryptoDeposit::where('id', $id)
            ->where('user_id', Auth::id())
            ->firstOrFail();

        return view('wallet.deposit-failed', compact('deposit'));
    }

    public function submitManualDepositHash(Request $request, int $id)
    {
        $data = $request->validate([
            'transaction_hash'=>['required','string','min:20','max:150','regex:/^[A-Za-z0-9_-]+$/'],
        ]);
        $deposit = CryptoDeposit::query()->where('user_id', Auth::id())->findOrFail($id);
        if (data_get($deposit->payment_data, 'provider') !== 'manual' || $deposit->status !== 'pending') {
            return back()->with('error', 'This deposit cannot accept a transaction reference.');
        }
        if ($deposit->transaction_hash) return back()->with('info', 'A transaction reference has already been submitted for this deposit.');

        $paymentData = $deposit->payment_data ?? [];
        $paymentData['provider_status'] = 'submitted_for_review';
        $paymentData['user_submitted_tx_at'] = now()->toIso8601String();
        $deposit->transaction_hash = $data['transaction_hash'];
        $deposit->payment_data = $paymentData;
        $deposit->save();

        try {
            app(AdminTradeAlertService::class)->sendTriggeredAlert('crypto_deposit', [
                'reference' => 'DEP-' . $deposit->id, 'user_name' => Auth::user()->name,
                'user_email' => Auth::user()->email, 'coin' => $deposit->currency,
                'usd_amount' => $deposit->expected_amount, 'status' => 'transaction hash submitted for review',
                'wallet_address' => $deposit->payment_address,
            ]);
        } catch (\Throwable $e) { Log::warning('Manual crypto deposit admin alert failed', ['deposit_id'=>$deposit->id,'error'=>$e->getMessage()]); }

        return redirect()->route('wallet.deposit.success', $deposit->id)->with('success', 'Transaction reference submitted. An admin will verify it before crediting your wallet.');
    }

    /** Return current provider state and on-chain BTC confirmation progress. */
    public function depositStatus($id)
    {
        $deposit = CryptoDeposit::where('user_id', Auth::id())->findOrFail($id);
        $deposit = $this->cryptoWalletService->refreshDepositStatus($deposit);
        $paymentData = $deposit->payment_data ?? [];
        $required = 3;
        $providerStatus = strtolower((string) data_get($paymentData, 'provider_status', 'waiting'));
        $providerConfirmed = in_array($providerStatus, ['confirmed', 'sending', 'finished', 'paid', 'paid_over'], true);
        $paymentConfirmed = $providerConfirmed || in_array($deposit->status, ['awaiting_admin_review', 'completed'], true);
        $networkConfirmations = strtoupper((string) $deposit->currency) === 'BTC'
            ? min($required, max(0, (int) data_get($paymentData, 'bitcoin_confirmations', 0)))
            : 0;
        $confirmations = $paymentConfirmed ? $required : $networkConfirmations;
        $ngnEstimate = null;
        if (strtolower((string) data_get($paymentData, 'deposit_input.settlement_preference', 'usd')) === 'ngn') {
            $rate = (float) ($deposit->ngn_rate_used ?: data_get($paymentData, 'deposit_input.quoted_ngn_per_usd', 0));
            $usdPerCrypto = (float) data_get($paymentData, 'deposit_valuation.market_price_usd', data_get($paymentData, 'deposit_input.invoice_crypto_usd_rate', data_get($paymentData, 'deposit_input.quoted_market_price_usd', 0)));
            $cryptoAmount = (float) ($deposit->received_amount ?: data_get($paymentData, 'expected_crypto_amount', 0));
            if ($deposit->ngn_credited_amount !== null) $ngnEstimate = (float) $deposit->ngn_credited_amount;
            elseif ($rate > 0 && $usdPerCrypto > 0 && $cryptoAmount > 0) $ngnEstimate = round($cryptoAmount * $usdPerCrypto * $rate, 2);
        }

        return response()->json([
            'status' => $deposit->status,
            'wallet_credited' => $deposit->status === 'completed',
            'expires_at' => optional($deposit->expires_at)->toIso8601String(),
            'local_window_expired' => (bool)data_get($paymentData, 'local_window_expired', false),
            'provider_status' => $providerStatus,
            'partial_payment' => $deposit->status !== 'completed' && ($paymentData['provider_status'] ?? '') === 'partially_paid',
            'ngn_estimated_amount' => $ngnEstimate,
            'remaining_crypto_amount' => data_get($paymentData, 'partial_remaining_crypto'),
            'transaction_hash' => $deposit->transaction_hash,
            'explorer_url' => $deposit->transaction_hash && strtoupper($deposit->currency) === 'BTC'
                ? 'https://blockstream.info/tx/' . rawurlencode($deposit->transaction_hash)
                : null,
            'confirmations' => $confirmations,
            'required_confirmations' => $required,
            'remaining_confirmations' => $deposit->status === 'completed' ? 0 : max(0, $required - $confirmations),
            'ngn_credited_amount' => $deposit->ngn_credited_amount,
            'received_amount' => $deposit->received_amount,
            'credited_crypto_amount' => $deposit->status === 'completed' && !$deposit->ngn_credited_amount ? $deposit->creditedCryptoAmount() : null,
            'currency' => $deposit->currency,
        ])->header('Cache-Control', 'private, no-store, no-cache, must-revalidate, max-age=0')
            ->header('Pragma', 'no-cache')
            ->header('Expires', '0');
    }

    /**
     * Show withdrawal page
     */
    public function withdraw(Request $request)
    {
        if (AdminSetting::getSetting('nowpayments_crypto_withdrawals_enabled', '0') !== '1') {
            return response()->view('wallet.withdraw-unavailable');
        }
        $user = Auth::user();
        $wallets = $this->cryptoWalletService->getUserWallets($user)->where('currency', '!=', 'NGN')->where('currency', '!=', 'USD')->where('currency', '!=', 'EUR')->values();
        foreach ($wallets as $wallet) {
            $reserved = (float) \App\Models\CryptoWithdrawal::where('wallet_id', $wallet->id)->whereIn('status', ['pending', 'processing'])->sum(DB::raw('amount + fee'));
            $wallet->setAttribute('available_balance', max(0, (float) $wallet->balance - $reserved));
        }
        $selectedWalletId = old('wallet_id', $request->query('wallet_id'));
        $selectedNetwork = strtoupper((string) old('network', $request->query('network', '')));
        $configured = array_flip(app(\App\Services\CryptoTradeRateService::class)->configuredCoins());
        $supportedNetworkOptions = array_intersect_key(app(\App\Services\CryptoDepositConfiguration::class)->assets(), $configured);
        $supportedNetworkOptions = array_map(fn ($asset) => array_combine($asset['networks'], $asset['networks']), $supportedNetworkOptions);
        $recentWithdrawals = \App\Models\CryptoWithdrawal::with('wallet')->where('user_id', $user->id)->latest()->limit(4)->get();
        $withdrawalRequestKey = (string) Str::uuid();
        $withdrawalEnabled = true;
        return view('wallet.withdraw', compact('wallets', 'selectedWalletId', 'selectedNetwork', 'recentWithdrawals', 'withdrawalEnabled', 'withdrawalRequestKey', 'supportedNetworkOptions'));
    }

    /**
     * Create a withdrawal request
     */
    public function createWithdrawal(Request $request)
    {
        if (AdminSetting::getSetting('nowpayments_crypto_withdrawals_enabled', '0') !== '1') {
            return redirect()->route('wallet.withdraw')->with('error', 'External crypto withdrawals are temporarily disabled. Your balance was not changed.');
        }
        $data = $request->validate([
            'wallet_id' => ['required', 'integer', 'exists:wallets,id'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:1000000000000'],
            'network' => ['required', 'string', 'max:30'],
            'address' => ['required', 'string', 'min:10', 'max:255'],
            'request_key' => ['required', 'uuid'],
        ]);
        $user = Auth::user();
        $existing = \App\Models\CryptoWithdrawal::where('user_id', $user->id)->where('request_key', $data['request_key'])->first();
        if ($existing) return redirect()->route('wallet.withdraw')->with('success', 'Withdrawal request CW-' . $existing->id . ' was already submitted.');
        $wallet = Wallet::whereKey($data['wallet_id'])->where('user_id', $user->id)->where('is_active', true)->firstOrFail();
        $currency = strtoupper((string) $wallet->currency);
        $configured = app(\App\Services\CryptoTradeRateService::class)->configuredCoins();
        abort_unless(in_array($currency, $configured, true), 422, 'This asset is no longer enabled for withdrawals.');
        $networkMap = app(\App\Services\CryptoDepositConfiguration::class)->assets();
        $network = strtoupper($data['network']);
        if (!in_array($network, $networkMap[$currency]['networks'] ?? [], true)) {
            return back()->withInput()->withErrors(['network' => 'Select a supported network for ' . $currency . '.']);
        }
        $amount = round((float) $data['amount'], 8);
        if (abs($amount - round($amount, 6)) > 0.00000001) {
            return back()->withInput()->withErrors(['amount' => 'Crypto withdrawals support up to 6 decimal places for this request.']);
        }
        try {
            [$withdrawal, $created] = DB::transaction(function () use ($user, $wallet, $amount, $network, $data, $currency) {
                \App\Models\User::whereKey($user->id)->lockForUpdate()->firstOrFail();
                $existingRequest = \App\Models\CryptoWithdrawal::where('user_id', $user->id)->where('request_key', $data['request_key'])->first();
                if ($existingRequest) return [$existingRequest, false];
                $locked = Wallet::whereKey($wallet->id)->lockForUpdate()->firstOrFail();
                $reserved = (float) \App\Models\CryptoWithdrawal::where('wallet_id', $wallet->id)->whereIn('status', ['pending', 'processing'])->sum(DB::raw('amount + fee'));
                if ($amount <= 0 || $amount + $reserved > (float) $locked->balance + 0.000000001) {
                    throw \Illuminate\Validation\ValidationException::withMessages(['amount' => 'The amount exceeds your available wallet balance.']);
                }
                $usdRates = app(ExchangeRateService::class)->getUsdRates();
                $spot = (float) ($usdRates[$currency] ?? 0);
                $createdWithdrawal = \App\Models\CryptoWithdrawal::create([
                    'user_id' => $user->id, 'wallet_id' => $wallet->id, 'amount' => $amount,
                    'fee' => 0, 'address' => trim($data['address']), 'network' => $network,
                    'status' => 'pending', 'request_key' => $data['request_key'], 'usd_value_at_request' => $spot > 0 ? round($amount * $spot, 2) : null,
                ]);
                return [$createdWithdrawal, true];
            });
        } catch (\Illuminate\Validation\ValidationException $e) { throw $e; }
        if (!$created) return redirect()->route('wallet.withdraw')->with('success', 'Withdrawal request CW-' . $withdrawal->id . ' was already submitted.');
        try {
            foreach (\App\Models\User::where('is_admin', true)->pluck('id') as $adminId) {
                \App\Models\Notification::create(['admin_id' => $adminId, 'type' => 'warning', 'title' => 'Crypto withdrawal needs review', 'message' => 'CW-' . $withdrawal->id . ' · ' . $currency . ' ' . number_format($amount, 8) . ' · ' . $network, 'data' => ['type' => 'crypto_withdrawal', 'withdrawal_id' => $withdrawal->id], 'is_read' => false]);
            }
            app(AdminTradeAlertService::class)->sendNewTradeAlert('crypto withdrawal', ['reference' => 'CW-' . $withdrawal->id, 'user_name' => $user->name, 'coin' => $currency, 'amount' => number_format($amount, 8), 'network' => $network, 'wallet' => $data['address'], 'status' => 'pending']);
        } catch (\Throwable $e) { Log::warning('Crypto withdrawal admin alert failed', ['withdrawal_id' => $withdrawal->id, 'error' => $e->getMessage()]); }
        return redirect()->route('wallet.withdraw')->with('success', 'Withdrawal request CW-' . $withdrawal->id . ' was submitted. It will be reviewed before any crypto is sent.');
    }

    /**
     * Show transaction history
     */
    public function history()
    {
        $user = Auth::user();

        $deposits = CryptoDeposit::where('user_id', $user->id)
            ->latest()
            ->paginate(10, ['*'], 'deposits_page');

        $withdrawals = \App\Models\CryptoWithdrawal::where('user_id', $user->id)
            ->latest()
            ->paginate(10, ['*'], 'withdrawals_page');

        $ledgerReady = \Illuminate\Support\Facades\Schema::hasTable('wallet_ledger_entries');
        $ledgerEntries = $ledgerReady
            ? \App\Models\WalletLedgerEntry::where('user_id', $user->id)->latest()->paginate(20, ['*'], 'ledger_page')
            : new \Illuminate\Pagination\LengthAwarePaginator([], 0, 20, \Illuminate\Pagination\Paginator::resolveCurrentPage('ledger_page'), [
                'path' => \Illuminate\Pagination\Paginator::resolveCurrentPath(), 'pageName' => 'ledger_page',
            ]);

        $awaitingCount = CryptoDeposit::where('user_id', $user->id)->whereIn('status', ['pending', 'awaiting_admin_review'])->count()
            + \App\Models\CryptoWithdrawal::where('user_id', $user->id)->whereIn('status', ['pending', 'processing'])->count();

        return view('wallet.history', compact('deposits', 'withdrawals', 'awaitingCount', 'ledgerEntries', 'ledgerReady'));
    }

    public function nairaActivity(Request $request)
    {
        $user = $request->user();
        $ledgerReady = \Illuminate\Support\Facades\Schema::hasTable('wallet_ledger_entries');
        $filters = $request->validate([
            'direction' => ['nullable', 'in:credit,debit'],
            'source' => ['nullable', 'string', 'max:64'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);
        $entries = $ledgerReady
            ? \App\Models\WalletLedgerEntry::query()->where('user_id', $user->id)->where('currency', 'NGN')
            : null;

        if ($entries && !empty($filters['direction'])) $entries->where('entry_type', $filters['direction']);
        if ($entries && !empty($filters['source'])) $entries->where('source', $filters['source']);
        if ($entries && !empty($filters['from'])) $entries->whereDate('created_at', '>=', $filters['from']);
        if ($entries && !empty($filters['to'])) $entries->whereDate('created_at', '<=', $filters['to']);
        if ($entries && !empty($filters['q'])) {
            $needle = trim($filters['q']);
            $entries->where(function ($query) use ($needle) {
                $query->where('reference', 'like', "%{$needle}%")
                    ->orWhere('source', 'like', "%{$needle}%")
                    ->orWhere('metadata', 'like', "%{$needle}%");
            });
        }
        $sourceOptions = $ledgerReady
            ? \App\Models\WalletLedgerEntry::query()->where('user_id', $user->id)->where('currency', 'NGN')->whereNotNull('source')->distinct()->orderBy('source')->pluck('source')
            : collect();
        $activity = $entries
            ? $entries->latest()->paginate(20)->withQueryString()
            : new \Illuminate\Pagination\LengthAwarePaginator([], 0, 20, \Illuminate\Pagination\Paginator::resolveCurrentPage(), [
                'path' => \Illuminate\Pagination\Paginator::resolveCurrentPath(),
            ]);

        return view('wallet.naira-activity', compact('activity', 'ledgerReady', 'sourceOptions', 'filters'));
    }
}

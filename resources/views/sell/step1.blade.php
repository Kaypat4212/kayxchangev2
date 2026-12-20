@extends('selllayout')
@php
    $balance     = auth()->user()?->balance ?? 0;
    $selectedCoin = session('sell.coin', '');
    $inputType   = session('sell.input_type', 'usd');
    $amount      = $inputType === 'usd' ? session('sell.usd_amount', '') : session('sell.naira_amount', '');
    $canWalletSell = $walletSellEnabled && $walletSellProviderReady && $walletSellMarketFresh && $walletSellNgnRate > 0
        && $walletSellWallets->contains(fn ($wallet) => (float) $wallet->balance > 0 && (float) ($walletSellPrices[strtoupper((string) $wallet->currency)] ?? 0) > 0);
@endphp

@push('styles')
<style>
:root {
    --kx-green:  #00cc00;
    --kx-dark:   #0d1117;
    --kx-card:   #161b27;
    --kx-card2:  #1e2535;
    --kx-border: rgba(255,255,255,0.07);
    --kx-text:   #e4e8f0;
    --kx-muted:  #7a8599;
}

/* ── Page hero ── */
.sell-hero {
    background: linear-gradient(135deg, rgba(0,204,0,0.08) 0%, rgba(0,80,0,0.04) 100%);
    border: 1px solid rgba(0,204,0,0.14);
    border-radius: 20px;
    padding: 2rem 1.75rem;
    text-align: center;
    margin-bottom: 1.75rem;
    position: relative; overflow: hidden;
}
.sell-hero::before {
    content:''; position:absolute; top:-50px; left:-50px;
    width:180px; height:180px;
    background:radial-gradient(circle,rgba(0,204,0,0.07) 0%,transparent 70%);
    pointer-events:none;
}
.sell-hero-icon {
    width:64px; height:64px; border-radius:50%;
    background:linear-gradient(135deg,#00cc00,#007a0c);
    display:flex; align-items:center; justify-content:center;
    margin:0 auto 1rem; font-size:1.75rem; color:#fff;
    box-shadow:0 6px 28px rgba(0,204,0,0.28);
}
.sell-hero h1 { font-size:1.6rem; font-weight:700; color:#fff; margin-bottom:.4rem; }
.sell-hero p  { color:var(--kx-muted); font-size:.9rem; margin:0; }

/* ── Steps bar ── */
.kx-steps { display:flex; margin-bottom:1.75rem; }
.kx-step  { flex:1; display:flex; flex-direction:column; align-items:center; position:relative; padding:0 .5rem; }
.kx-step:not(:last-child)::after {
    content:''; position:absolute; top:19px;
    left:calc(50% + 22px); right:calc(-50% + 22px);
    height:2px; background:var(--kx-border); z-index:0;
}
.kx-step.active:not(:last-child)::after { background:rgba(0,204,0,0.3); }
.kx-step-num {
    width:38px; height:38px; border-radius:50%;
    display:flex; align-items:center; justify-content:center;
    font-size:.82rem; font-weight:700;
    background:var(--kx-card2); border:2px solid var(--kx-border);
    color:var(--kx-muted); position:relative; z-index:1; transition:all .3s;
}
.kx-step.active .kx-step-num {
    background:linear-gradient(135deg,#00cc00,#007a0c);
    border-color:#00cc00; color:#fff;
    box-shadow:0 3px 14px rgba(0,204,0,0.35);
}
.kx-step-lbl { font-size:.68rem; color:var(--kx-muted); margin-top:.45rem; text-align:center; }
.kx-step.active .kx-step-lbl { color:var(--kx-green); font-weight:600; }

/* ── Cards ── */
.kx-card {
    background:var(--kx-card); border:1px solid var(--kx-border);
    border-radius:16px; overflow:hidden; margin-bottom:1.25rem;
}
.kx-card-hd {
    padding:1.1rem 1.4rem; border-bottom:1px solid var(--kx-border);
    display:flex; align-items:center; gap:.7rem;
}
.kx-card-hd .hico {
    width:36px; height:36px; border-radius:9px;
    background:rgba(0,204,0,0.1);
    display:flex; align-items:center; justify-content:center;
    color:var(--kx-green); font-size:1rem; flex-shrink:0;
}
.kx-card-hd h5 { font-size:.95rem; font-weight:600; color:#fff; margin:0; }
.kx-card-hd p  { font-size:.76rem; color:var(--kx-muted); margin:0; }
.kx-card-bd { padding:1.4rem; }

/* ── Balance chip ── */
.kx-balance-chip {
    display:inline-flex; align-items:center; gap:.5rem;
    background:rgba(0,204,0,0.08); border:1px solid rgba(0,204,0,0.18);
    border-radius:30px; padding:.4rem 1rem;
    font-size:.82rem; font-weight:600; color:#00cc00;
}
.wallet-sell-card{position:relative;display:flex;align-items:center;justify-content:space-between;gap:1rem;margin-bottom:1.5rem;padding:1rem 1.1rem;border:1px solid rgba(48,211,125,.28);border-radius:18px;background:linear-gradient(110deg,rgba(21,115,69,.18),rgba(17,28,24,.92));box-shadow:0 12px 32px rgba(0,0,0,.14);overflow:hidden}
.wallet-sell-card:before{content:"";position:absolute;inset:0 auto 0 0;width:3px;background:linear-gradient(#78f0a5,#18b65b)}
.wallet-sell-copy{display:flex;align-items:flex-start;gap:.8rem;min-width:0;color:#e9f7ed}
.wallet-sell-icon{width:42px;height:42px;display:grid;place-items:center;flex:0 0 42px;border:1px solid rgba(68,220,132,.24);border-radius:14px;background:rgba(50,204,108,.13);color:#5fe38e;font-size:1.12rem}
.wallet-sell-copy strong{display:block;margin-bottom:.18rem;font-size:.91rem;font-weight:750;letter-spacing:-.01em}
.wallet-sell-copy small{display:block;color:#a8bdb0;font-size:.78rem;line-height:1.45}
.wallet-sell-action{display:inline-flex;align-items:center;justify-content:center;gap:.55rem;min-height:44px;padding:.65rem .9rem;flex:0 0 auto;border:1px solid rgba(125,246,166,.4);border-radius:12px;background:linear-gradient(120deg,#66e994,#29c865);color:#07150b!important;text-decoration:none;font-size:.83rem;font-weight:800;box-shadow:0 6px 20px rgba(37,197,99,.17);transition:transform .18s,box-shadow .18s,filter .18s}
.wallet-sell-action:hover{transform:translateY(-2px);filter:brightness(1.04);box-shadow:0 10px 26px rgba(37,197,99,.25)}
.wallet-sell-action:focus-visible{outline:3px solid rgba(121,240,164,.55);outline-offset:3px}
.wallet-sell-details{flex:1 1 100%;min-width:0;border-top:1px solid rgba(125,246,166,.12);padding-top:.75rem}
.wallet-sell-details summary{display:flex;align-items:center;justify-content:space-between;gap:12px;cursor:pointer;list-style:none;color:#8cf0aa;font-size:.84rem;font-weight:800}
.wallet-sell-details summary::-webkit-details-marker{display:none}
.wallet-sell-details summary:after{content:"+";display:grid;place-items:center;width:30px;height:30px;flex:none;border:1px solid rgba(125,246,166,.24);border-radius:50%;font-size:1.1rem}
.wallet-sell-details[open] summary:after{content:"−"}
.wallet-sell-form{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:.8rem;margin-top:1rem}
.wallet-sell-field{min-width:0}.wallet-sell-field label{display:block;margin-bottom:.35rem;color:#cfe2d4;font-size:.73rem;font-weight:750}
.wallet-sell-field input,.wallet-sell-field select{width:100%;min-height:44px;padding:.65rem .75rem;border:1px solid rgba(255,255,255,.14);border-radius:11px;background:#0b1410;color:#eff8f1}
.wallet-sell-field input:focus,.wallet-sell-field select:focus{outline:2px solid rgba(95,227,142,.38);border-color:#5fe38e}
.wallet-sell-full{grid-column:1/-1}
.wallet-sell-estimate{padding:.8rem;border:1px solid rgba(91,225,138,.18);border-radius:12px;background:rgba(39,197,99,.07);color:#9bb8a4;font-size:.76rem}
.wallet-sell-estimate strong{display:block;margin-top:.2rem;color:#8cf0aa;font-size:1.1rem}
.wallet-sell-submit{width:100%;min-height:45px;border:0;border-radius:11px;background:linear-gradient(120deg,#66e994,#29c865);color:#07150b;font-size:.82rem;font-weight:850}
.wallet-sell-submit:disabled{opacity:.5;cursor:not-allowed}
.wallet-sell-note{grid-column:1/-1;color:#9cb0a1;font-size:.72rem;line-height:1.5}
.sell-method-overlay{position:fixed;inset:0;z-index:10050;display:grid;place-items:center;padding:20px;background:rgba(3,8,5,.76);backdrop-filter:blur(12px);-webkit-backdrop-filter:blur(12px);animation:sellOverlayIn .22s ease-out}
.sell-method-overlay[hidden]{display:none!important}
.sell-method-overlay.is-closing{opacity:0;transition:opacity .16s ease}
.sell-method-dialog{width:min(100%,530px);max-height:calc(100svh - 32px);overflow-y:auto;padding:clamp(22px,5vw,32px);border:1px solid rgba(132,226,159,.2);border-radius:24px;background:linear-gradient(150deg,#18251c,#0d1510 68%);box-shadow:0 28px 100px rgba(0,0,0,.55),inset 0 1px rgba(255,255,255,.04);animation:sellDialogIn .36s cubic-bezier(.2,.8,.2,1)}
.sell-method-overlay.is-closing .sell-method-dialog{transform:translateY(10px) scale(.985);transition:transform .16s ease}
.sell-method-brand{display:flex;align-items:center;gap:10px;margin-bottom:22px;color:#f1f8f2;font-size:.87rem;font-weight:800}
.sell-method-brand img{width:35px;height:35px;object-fit:contain;padding:4px;border:1px solid rgba(102,226,143,.25);border-radius:12px;background:rgba(58,185,98,.1)}
.sell-method-kicker{color:#78e99b;font-size:.68rem;font-weight:850;letter-spacing:.14em;text-transform:uppercase}
.sell-method-dialog h2{margin:7px 0 8px;color:#f6faf6;font-size:clamp(1.45rem,5vw,1.85rem);font-weight:800;letter-spacing:-.045em}
.sell-method-intro{max-width:43ch;margin:0 0 20px;color:#a9b8ad;font-size:.86rem;line-height:1.6}
.sell-method-options{display:grid;gap:10px}
.sell-method-option{width:100%;display:flex;align-items:center;gap:14px;padding:15px;text-align:left;border:1px solid rgba(222,239,225,.12);border-radius:16px;background:rgba(255,255,255,.035);color:#edf6ef;cursor:pointer;transition:border-color .18s ease,background .18s ease,transform .18s ease,box-shadow .18s ease}
.sell-method-option:not(:disabled):hover{transform:translateY(-2px);border-color:rgba(111,229,151,.42);background:rgba(70,191,111,.09);box-shadow:0 10px 25px rgba(0,0,0,.18)}
.sell-method-option:focus-visible{outline:3px solid rgba(126,237,161,.65);outline-offset:3px}
.sell-method-option:disabled{cursor:not-allowed;opacity:.55}
.sell-method-option-icon{width:45px;height:45px;display:grid;place-items:center;flex:0 0 45px;border:1px solid rgba(102,226,143,.24);border-radius:14px;background:rgba(58,185,98,.11);color:#7ce99d;font-size:1.15rem}
.sell-method-option-copy{min-width:0;flex:1}
.sell-method-option-copy strong{display:block;margin-bottom:3px;font-size:.9rem;font-weight:800}
.sell-method-option-copy small{display:block;color:#a0b0a4;font-size:.75rem;line-height:1.45}
.sell-method-arrow{color:#83dfa0;font-size:1rem}
.sell-method-foot{display:flex;align-items:flex-start;gap:8px;margin:15px 2px 0;color:#89998d;font-size:.7rem;line-height:1.5}
.sell-method-foot i{margin-top:1px;color:#83dfa0}
body.sell-method-open{overflow:hidden}
@keyframes sellOverlayIn{from{opacity:0}to{opacity:1}}
@keyframes sellDialogIn{from{opacity:0;transform:translateY(18px) scale(.975)}to{opacity:1;transform:translateY(0) scale(1)}}

/* ── Coin selector ── */
.kx-coin-grid { display:grid; grid-template-columns:repeat(3,1fr); gap:.65rem; }
.kx-coin-btn {
    background:var(--kx-card2); border:2px solid var(--kx-border);
    border-radius:12px; padding:.75rem .5rem;
    text-align:center; cursor:pointer;
    transition:all .2s ease; user-select:none;
}
.kx-coin-btn:hover { border-color:rgba(0,204,0,0.35); background:rgba(0,204,0,0.05); }
.kx-coin-btn.selected {
    border-color:#00cc00; background:rgba(0,204,0,0.08);
    box-shadow:0 0 0 3px rgba(0,204,0,0.12);
}
.kx-coin-btn .coin-icon {
    width:36px; height:36px; border-radius:50%;
    display:flex; align-items:center; justify-content:center;
    margin:0 auto .45rem; font-size:1.1rem; font-weight:700;
}
.coin-icon.btc  { background:rgba(247,147,26,0.15);  color:#f7931a; }
.coin-icon.eth  { background:rgba(98,126,234,0.15);  color:#627eea; }
.coin-icon.sol  { background:rgba(153,69,255,0.15); color:#9945ff; }
.coin-icon.generic { background:rgba(0,204,0,0.12); color:#00cc00; }
.kx-network-card {
    display:none;
    background:var(--kx-card2); border:1px solid var(--kx-border);
    border-radius:14px; padding:1.1rem 1.25rem; margin-top:1rem;
}
.kx-network-card.visible { display:block; }
.kx-network-label { font-size:.75rem; font-weight:600; color:var(--kx-muted); margin-bottom:.7rem; text-transform:uppercase; letter-spacing:.5px; }
.kx-net-grid { display:grid; grid-template-columns:repeat(3,1fr); gap:.6rem; }
.kx-net-btn {
    background:var(--kx-card); border:2px solid var(--kx-border);
    border-radius:10px; padding:.65rem .4rem; text-align:center;
    cursor:pointer; transition:all .2s;
    font-size:.75rem; font-weight:700; color:var(--kx-muted);
}
.kx-net-btn:hover { border-color:rgba(0,204,0,.3); color:#fff; }
.kx-net-btn.selected { border-color:#00cc00; color:#fff; background:rgba(0,204,0,.07); box-shadow:0 0 0 2px rgba(0,204,0,.1); }
.kx-net-dot { width:8px;height:8px;border-radius:50%;display:inline-block;margin-right:4px;vertical-align:middle; }
.kx-coin-btn .coin-name  { font-size:.82rem; font-weight:600; color:#fff; }
.kx-coin-btn .coin-rate  { font-size:.7rem; color:var(--kx-muted); margin-top:.15rem; }
.kx-coin-btn.selected .coin-rate { color:#00cc00; }

/* ── Amount toggle ── */
.kx-toggle-row {
    display:flex; background:var(--kx-card2); border-radius:10px;
    border:1px solid var(--kx-border); overflow:hidden; margin-bottom:1rem;
}
.kx-toggle-opt {
    flex:1; padding:.55rem; text-align:center;
    font-size:.82rem; font-weight:600; color:var(--kx-muted);
    cursor:pointer; transition:all .2s; border:none; background:none;
}
.kx-toggle-opt.active {
    background:rgba(0,204,0,0.1); color:#00cc00;
    border-bottom:2px solid #00cc00;
}

/* ── Input ── */
.kx-input-group { position:relative; }
.kx-input-prefix {
    position:absolute; left:14px; top:50%; transform:translateY(-50%);
    font-size:1rem; font-weight:700; color:var(--kx-green); pointer-events:none;
}
.kx-input {
    width:100%; background:var(--kx-card2);
    border:1.5px solid var(--kx-border); border-radius:12px;
    color:#fff; font-size:1.25rem; font-weight:600;
    padding:.8rem 1rem .8rem 2.2rem;
    transition:border-color .2s, box-shadow .2s;
    outline:none;
}
.kx-input:focus { border-color:#00cc00; box-shadow:0 0 0 3px rgba(0,204,0,0.12); }
.kx-input::placeholder { color:var(--kx-muted); font-weight:400; font-size:1rem; }

/* ── Conversion display ── */
.kx-conversion-box {
    background:rgba(0,204,0,0.04); border:1px solid rgba(0,204,0,0.12);
    border-radius:12px; padding:1rem 1.25rem;
    display:flex; align-items:center; justify-content:space-between; gap:.75rem;
    margin-top:.85rem;
}
.kx-conv-side { text-align:center; }
.kx-conv-label { font-size:.7rem; color:var(--kx-muted); margin-bottom:.25rem; }
.kx-conv-value { font-size:1.05rem; font-weight:700; color:#fff; }
.kx-conv-value.green { color:#00cc00; }
.kx-conv-arrow { font-size:1.1rem; color:var(--kx-muted); }
.kx-rate-pill {
    display:inline-flex; align-items:center; gap:.4rem;
    font-size:.73rem; color:var(--kx-muted);
    background:var(--kx-card2); border:1px solid var(--kx-border);
    border-radius:20px; padding:.25rem .75rem; margin-top:.85rem;
}
.kx-rate-pill span { color:#00cc00; font-weight:600; }

/* ── Submit button ── */
.kx-sell-btn {
    width:100%; background:linear-gradient(135deg,#00cc00,#007a0c);
    border:none; border-radius:12px; color:#fff;
    font-size:1rem; font-weight:600; padding:.9rem;
    cursor:pointer; transition:all .22s ease;
    display:flex; align-items:center; justify-content:center; gap:.6rem;
    box-shadow:0 4px 20px rgba(0,204,0,0.22);
}
.kx-sell-btn:hover:not(:disabled) {
    transform:translateY(-2px); box-shadow:0 8px 28px rgba(0,204,0,0.35);
}
.kx-sell-btn:disabled { opacity:.5; cursor:not-allowed; }

/* ── Alerts ── */
.kx-alert {
    display:flex; align-items:flex-start; gap:.7rem;
    padding:.9rem 1.1rem; border-radius:10px;
    font-size:.85rem; margin-bottom:1.25rem;
}
.kx-alert-err { background:rgba(220,53,69,0.1); border:1px solid rgba(220,53,69,0.25); color:#ffb3b3; }
.kx-alert-info { background:rgba(56,189,248,0.08); border:1px solid rgba(56,189,248,0.25); color:#b8e9ff; }

/* ── Toast ── */
#kxToast {
    position:fixed; bottom:84px; left:50%; transform:translateX(-50%) translateY(20px);
    background:var(--kx-card); border:1px solid var(--kx-border); color:var(--kx-text);
    border-radius:12px; padding:.7rem 1.4rem;
    font-size:.82rem; font-weight:500; z-index:9999;
    opacity:0; pointer-events:none; transition:all .3s ease;
    white-space:nowrap; box-shadow:0 8px 28px rgba(0,0,0,0.4);
}
#kxToast.show { opacity:1; transform:translateX(-50%) translateY(0); }
#kxToast.err  { border-color:rgba(220,53,69,0.4); color:#ffb3b3; }
#kxToast.ok   { border-color:rgba(0,204,0,0.4);    color:#b3ffb3; }

@media(max-width:576px) {
    .sell-hero h1 { font-size:1.3rem; }
    .kx-conv-value { font-size:.9rem; }
    .wallet-sell-card{align-items:stretch;flex-direction:column;padding:.95rem;gap:.8rem}
    .wallet-sell-action{width:100%;min-height:46px}
    .wallet-sell-form{grid-template-columns:1fr}
    .wallet-sell-full,.wallet-sell-note{grid-column:auto}
}
@media(max-width:420px){.sell-method-overlay{padding:12px}.sell-method-dialog{border-radius:20px}.sell-method-option{padding:13px;gap:11px}.sell-method-option-icon{width:40px;height:40px;flex-basis:40px}}
@media(prefers-reduced-motion:reduce){.wallet-sell-action,.sell-method-overlay,.sell-method-dialog,.sell-method-option{transition:none!important;animation:none!important}}
</style>
@endpush

@section('content')
@if($errors->isEmpty() && empty(session('sell')))
<div class="sell-method-overlay" id="sellMethodOverlay" hidden>
    <section class="sell-method-dialog" role="dialog" aria-modal="true" aria-labelledby="sellMethodTitle" aria-describedby="sellMethodIntro">
        <div class="sell-method-brand"><img src="{{ $siteFaviconUrl ?? asset('Assests/favicon.png') }}" alt="">KayXchange</div>
        <div class="sell-method-kicker">Choose your sell method</div>
        <h2 id="sellMethodTitle">Where is your crypto?</h2>
        <p class="sell-method-intro" id="sellMethodIntro">Choose the option that matches where you’re holding it. We’ll guide you through the right steps.</p>
        <div class="sell-method-options">
            <button type="button" class="sell-method-option" id="choosePlatformWallet" {{ $canWalletSell ? '' : 'disabled' }}>
                <span class="sell-method-option-icon"><i class="bi bi-wallet2" aria-hidden="true"></i></span>
                <span class="sell-method-option-copy"><strong>My KayXchange crypto wallet</strong><small>Sell crypto already in your account. Naira proceeds go to your KayXchange Naira wallet.</small></span>
                <i class="bi bi-arrow-right sell-method-arrow" aria-hidden="true"></i>
            </button>
            <button type="button" class="sell-method-option" id="chooseExternalWallet">
                <span class="sell-method-option-icon"><i class="bi bi-send" aria-hidden="true"></i></span>
                <span class="sell-method-option-copy"><strong>A wallet outside KayXchange</strong><small>Create a sell request, then send crypto from your own wallet using the address and network shown.</small></span>
                <i class="bi bi-arrow-right sell-method-arrow" aria-hidden="true"></i>
            </button>
        </div>
        @if(!$canWalletSell)
            <p class="sell-method-foot"><i class="bi bi-info-circle" aria-hidden="true"></i><span>This option uses crypto already in your KayXchange wallet; no outside wallet transfer is needed. Wallet-balance selling is temporarily paused, so your balance will not be changed. You can use the external-wallet option or try again later.</span></p>
        @else
            <p class="sell-method-foot"><i class="bi bi-shield-check" aria-hidden="true"></i><span>Review the rate, fees and payout details before confirming any sale.</span></p>
        @endif
    </section>
</div>
@endif
<div class="row justify-content-center">
<div class="col-xl-6 col-lg-7">

    {{-- Hero --}}
    <div class="sell-hero">
        <div class="sell-hero-icon"><i class="bi bi-arrow-up-circle-fill"></i></div>
        <h1>Sell Crypto</h1>
        <p>Get a clear naira payout quote for your crypto before you submit your trade.</p>
    </div>

    @if($walletSellEnabled)
    <section class="wallet-sell-card" aria-label="Sell crypto from your wallet">
        <div class="wallet-sell-copy"><span class="wallet-sell-icon" aria-hidden="true"><i class="bi bi-wallet2"></i></span><span><strong>Sell from your KayXchange wallet</strong><small>Use crypto already in your balance. Check the estimate, then confirm with your transaction PIN.</small></span></div>
        <details class="wallet-sell-details" id="walletSellDetails" @if($errors->any()) open @endif>
            <summary><span>Choose a wallet balance</span><span class="small fw-normal">NGN payout to your wallet</span></summary>
            @if($errors->any())<div class="kx-alert kx-alert-err mt-3"><i class="bi bi-exclamation-circle-fill"></i><div>@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div></div>@endif
            @if(!$walletSellProviderReady)
                <p class="wallet-sell-note mt-3 mb-0">Wallet selling is temporarily unavailable. Your crypto balance has not changed.</p>
            @elseif(!$walletSellMarketFresh || $walletSellNgnRate <= 0)
                <p class="wallet-sell-note mt-3 mb-0">A fresh market quote is not available right now. Try again when live rates return.</p>
            @elseif($walletSellWallets->isEmpty())
                <p class="wallet-sell-note mt-3 mb-0">No supported crypto wallet balances are available to sell yet.</p>
            @else
            <form method="POST" action="{{ route('wallet.crypto.sell.submit') }}" class="wallet-sell-form" id="sellWalletBalanceForm">
                @csrf
                <input type="hidden" name="request_key" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
                <div class="wallet-sell-field wallet-sell-full"><label for="sellWalletId">Crypto wallet</label><select name="wallet_id" id="sellWalletId" required>
                    @foreach($walletSellWallets as $wallet)
                        @php
                            $walletCoin = strtoupper((string) $wallet->currency);
                            $walletPrice = (float) ($walletSellPrices[$walletCoin] ?? 0);
                            $walletIsSelected = (string) old('wallet_id', $walletSellWallets->firstWhere('balance', '>', 0)?->id ?? $wallet->id) === (string) $wallet->id;
                            $walletIsDisabled = (float) $wallet->balance <= 0 || $walletPrice <= 0;
                        @endphp
                        <option value="{{ $wallet->id }}" data-coin="{{ $walletCoin }}" data-balance="{{ (float) $wallet->balance }}" data-price="{{ $walletPrice }}" {{ $walletIsSelected ? 'selected' : '' }} {{ $walletIsDisabled ? 'disabled' : '' }}>
                            {{ $walletCoin }} · Available {{ number_format((float) $wallet->balance, 8) }} {{ $walletCoin }}
                        </option>
                    @endforeach
                </select></div>
                <div class="wallet-sell-field"><label for="sellWalletAmount">Amount to sell</label><input type="number" name="amount" id="sellWalletAmount" min="0.00000001" max="1000000000" step="0.00000001" inputmode="decimal" value="{{ old('amount') }}" placeholder="0.00000000" required></div>
                <div class="wallet-sell-field"><label for="sellWalletPin">Transaction PIN</label><input type="password" name="pin" id="sellWalletPin" inputmode="numeric" autocomplete="current-password" pattern="[0-9]{4}" maxlength="4" placeholder="4-digit PIN" required></div>
                <div class="wallet-sell-estimate wallet-sell-full" aria-live="polite"><span id="sellWalletQuoteText">Enter an amount to see your estimate.</span><strong id="sellWalletQuoteNgn">₦0.00</strong><span>Indicative quote · final amount is confirmed before settlement</span></div>
                <p class="wallet-sell-note">Your crypto is reserved while the sale processes. Naira is credited after confirmation; a failed sale restores your crypto. Estimated fee: {{ number_format($walletSellFeePercent, 2) }}% · limits: &#36;{{ number_format($walletSellMinimumUsd, 2) }}–&#36;{{ number_format($walletSellMaximumUsd, 2) }} USD equivalent.</p>
                <button class="wallet-sell-submit wallet-sell-full" type="submit" id="sellWalletSubmit"><i class="bi bi-arrow-left-right me-1"></i>Review and sell crypto</button>
            </form>
            @endif
        </details>
    </section>
    @endif

    {{-- Progress --}}
    <div class="kx-steps">
        <div class="kx-step active">
            <div class="kx-step-num">1</div>
            <span class="kx-step-lbl">Amount</span>
        </div>
        <div class="kx-step">
            <div class="kx-step-num">2</div>
            <span class="kx-step-lbl">Bank Details</span>
        </div>
        <div class="kx-step">
            <div class="kx-step-num">3</div>
            <span class="kx-step-lbl">Confirm</span>
        </div>
    </div>

    {{-- Validation errors --}}
    @if($errors->any())
    <div class="kx-alert kx-alert-err">
        <i class="bi bi-exclamation-circle-fill" style="flex-shrink:0;margin-top:2px"></i>
        <div>@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
    </div>
    @endif
    @if(session('error'))
    <div class="kx-alert kx-alert-err" id="sessionErrBox">
        <i class="bi bi-exclamation-circle-fill" style="flex-shrink:0;margin-top:2px"></i>
        <span>{{ session('error') }}</span>
    </div>
    @endif
    @if(!(auth()->user()?->kyc_verified))
    <div class="kx-alert kx-alert-info">
        <i class="bi bi-info-circle-fill" style="flex-shrink:0;margin-top:2px"></i>
        <span>Unverified users can sell up to <strong>₦500,000</strong> per trade. Complete KYC to unlock higher limits.</span>
    </div>
    @endif

    <form method="POST" action="{{ route('sell.postStep1') }}" id="sellForm" tabindex="-1">
        @csrf
        <input type="hidden" name="input_type"   id="inputTypeHidden" value="{{ $inputType }}">
        <input type="hidden" name="usd_amount"   id="usdAmountHidden"   value="{{ session('sell.usd_amount','') }}">
        <input type="hidden" name="naira_amount" id="nairaAmountHidden" value="{{ session('sell.naira_amount','') }}">

        {{-- Select coin --}}
        <div class="kx-card">
            <div class="kx-card-hd">
                <div class="hico"><i class="bi bi-currency-bitcoin"></i></div>
                <div>
                    <h5>Select Coin</h5>
                    <p>Choose the cryptocurrency you want to sell</p>
                </div>
            </div>
            <div class="kx-card-bd">
                {{-- Hidden native select for form submission --}}
                <select name="coin" id="coinSelect" style="display:none" required>
                    <option value="">Choose a coin</option>
                    @foreach(($coins ?? []) as $symbol => $name)
                    <option value="{{ $symbol }}" {{ $selectedCoin === $symbol ? 'selected' : '' }}>{{ $name }} ({{ $symbol }})</option>
                    @endforeach
                </select>

                <div class="kx-coin-grid">
                    @php
                        $coinGlyphs = ['BTC'=>'₿', 'ETH'=>'Ξ', 'USDT'=>'₮', 'USDC'=>'$', 'SOL'=>'◎', 'BNB'=>'◆', 'LTC'=>'Ł', 'DOGE'=>'Ð', 'XRP'=>'✕'];
                        $coinClasses = ['BTC'=>'btc', 'ETH'=>'eth', 'SOL'=>'sol'];
                    @endphp
                    @foreach(($coins ?? []) as $sym => $name)
                    @php $glyph = $coinGlyphs[$sym] ?? mb_substr($sym, 0, 1); $iconClass = $coinClasses[$sym] ?? 'generic'; @endphp
                    <div class="kx-coin-btn {{ $selectedCoin === $sym ? 'selected' : '' }}"
                         data-coin="{{ $sym }}"
                         onclick="selectCoin('{{ $sym }}')">
                        <div class="coin-icon {{ $iconClass }}">{{ $glyph }}</div>
                        <div class="coin-name">{{ $sym }}</div>
                        <div class="coin-rate" id="rate_{{ $sym }}">
                            @if(isset($rates[$sym]) && is_numeric($rates[$sym]) && $rates[$sym] > 0)
                                ₦{{ number_format($rates[$sym],0) }}/USD
                            @else
                                —
                            @endif
                        </div>
                    </div>
                    @endforeach
                </div>

                {{-- Network choices follow the admin-configured asset/network catalog. --}}
                <div class="kx-network-card" id="networkPicker">
                    <div class="kx-network-label"><i class="bi bi-diagram-3-fill me-1"></i><span id="networkTitle">Select network</span></div>
                    <input type="hidden" name="network" id="networkInput" value="{{ session('sell.network','') }}">
                    <div class="kx-net-grid" id="networkChoices"></div>
                </div>
            </div>
        </div>

        {{-- Enter amount --}}
        <div class="kx-card">
            <div class="kx-card-hd">
                <div class="hico"><i class="bi bi-calculator-fill"></i></div>
                <div>
                    <h5>Enter Amount</h5>
                    <p>Wallet balance: <span class="kx-balance-chip"><i class="bi bi-wallet2"></i> ₦{{ number_format($balance,2) }}</span></p>
                </div>
            </div>
            <div class="kx-card-bd">
                {{-- Currency toggle --}}
                <div class="kx-toggle-row mb-3">
                    <button type="button" id="btnUSD"   class="kx-toggle-opt {{ $inputType==='usd'   ? 'active' : '' }}" onclick="setMode('usd')">
                        <i class="bi bi-currency-dollar me-1"></i>USD
                    </button>
                    <button type="button" id="btnNaira" class="kx-toggle-opt {{ $inputType==='naira' ? 'active' : '' }}" onclick="setMode('naira')">
                        <i class="bi bi-currency-exchange me-1"></i>Naira (₦)
                    </button>
                </div>

                {{-- Amount input --}}
                <div class="kx-input-group">
                    <span class="kx-input-prefix" id="inputPrefix">{{ $inputType==='usd' ? '$' : '₦' }}</span>
                    <input type="number" name="amount" id="amountInput"
                           class="kx-input" step="0.01" min="0.01"
                           placeholder="0.00" value="{{ $amount }}" required
                           oninput="calculateConversion()">
                </div>

                {{-- Rate pill --}}
                <div class="text-center mt-2">
                    <span class="kx-rate-pill" id="ratePill" style="display:none">
                        <i class="bi bi-graph-up-arrow"></i>
                        1 USD = <span id="rateDisplay">—</span>
                    </span>
                </div>

                {{-- Conversion output --}}
                <div class="kx-conversion-box" id="conversionBox" style="opacity:.4">
                    <div class="kx-conv-side">
                        <div class="kx-conv-label">You send (USD)</div>
                        <div class="kx-conv-value" id="usdDisplay">$0.00</div>
                    </div>
                    <div class="kx-conv-arrow"><i class="bi bi-arrow-right"></i></div>
                    <div class="kx-conv-side">
                        <div class="kx-conv-label">You receive (₦)</div>
                        <div class="kx-conv-value green" id="nairaDisplay">₦0.00</div>
                    </div>
                </div>

                {{-- Crypto equivalent --}}
                <div id="cryptoEquivRow" style="display:none;margin-top:.65rem;text-align:center;">
                    <span style="font-size:.78rem;color:var(--kx-muted)">≈&nbsp;</span>
                    <span id="cryptoEquivDisplay" style="font-size:1rem;font-weight:700;color:var(--kx-green)"></span>
                    <span id="cryptoEquivLabel" style="font-size:.72rem;color:var(--kx-muted);margin-left:3px">at live price</span>
                </div>
            </div>
        </div>

        {{-- Submit --}}
        <button type="submit" class="kx-sell-btn" id="submitBtn">
            <i class="bi bi-arrow-up-circle-fill"></i>
            <span>Continue to Bank Details</span>
        </button>
    </form>

</div>
</div>

@include('components.flow-resources', ['flow' => 'sell'])

{{-- Toast --}}
<div id="kxToast"></div>
@endsection

@push('scripts')
<script>
(() => {
    const overlay = document.getElementById('sellMethodOverlay');
    if (!overlay) return;

    let previouslyChosen = false;
    try { previouslyChosen = sessionStorage.getItem('kxSellMethodChoice') !== null; } catch (_) {}
    if (previouslyChosen) {
        overlay.remove();
        return;
    }

    const choices = [...overlay.querySelectorAll('.sell-method-option:not(:disabled)')];

    const closePrompt = (choice, target) => {
        try { sessionStorage.setItem('kxSellMethodChoice', choice); } catch (_) {}
        overlay.classList.add('is-closing');
        window.setTimeout(() => {
            overlay.remove();
            document.body.classList.remove('sell-method-open');
            if (target) {
                target.scrollIntoView({ behavior: 'smooth', block: 'center' });
                const focusTarget = target.matches?.('details') ? target.querySelector('summary') : target;
                focusTarget?.focus?.({ preventScroll: true });
            }
        }, 170);
    };

    document.getElementById('choosePlatformWallet')?.addEventListener('click', () => {
        const details = document.getElementById('walletSellDetails');
        if (details) details.open = true;
        closePrompt('platform-wallet', details || document.getElementById('sellWalletBalanceForm'));
    });
    document.getElementById('chooseExternalWallet')?.addEventListener('click', () => {
        closePrompt('external-wallet', document.getElementById('sellForm'));
    });

    overlay.addEventListener('keydown', event => {
        if (event.key === 'Escape') {
            event.preventDefault();
            return;
        }
        if (event.key !== 'Tab' || choices.length < 1) return;
        const first = choices[0], last = choices[choices.length - 1];
        if (event.shiftKey && document.activeElement === first) {
            event.preventDefault();
            last.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault();
            first.focus();
        }
    });
    overlay.hidden = false;
    document.body.classList.add('sell-method-open');
    choices[0]?.focus({ preventScroll: true });
})();

const rates    = {!! json_encode($rates ?? []) !!};
const coinNetworks = {!! json_encode($coinNetworks ?? []) !!};
let isUSD      = {{ $inputType === 'usd' ? 'true' : 'false' }};
let activeCoin = '{{ $selectedCoin }}';

/* ── Live coin USD prices (from CoinGecko) ── */
const cgCoinIds = { BTC:'bitcoin', ETH:'ethereum', USDT:'tether', SOL:'solana' };
const cgDecimals = { BTC:8, ETH:6, USDT:2, SOL:4 };
let coinUsdPrices = {};

function fetchCoinPrices() {
    fetch('https://api.coingecko.com/api/v3/simple/price?ids=bitcoin,ethereum,tether,solana&vs_currencies=usd', {
        cache: 'no-cache'
    })
    .then(r => r.ok ? r.json() : null)
    .then(data => {
        if (!data) return;
        coinUsdPrices = {
            BTC:  data.bitcoin?.usd  || 0,
            ETH:  data.ethereum?.usd || 0,
            USDT: data.tether?.usd   || 0,
            SOL:  data.solana?.usd   || 0,
        };
        calculateConversion();
    })
    .catch(() => {});
}

/* ── Coin selection ── */
function selectCoin(sym) {
    activeCoin = sym;
    document.getElementById('coinSelect').value = sym;
    document.querySelectorAll('.kx-coin-btn').forEach(b => b.classList.remove('selected'));
    document.querySelector(`.kx-coin-btn[data-coin="${sym}"]`)?.classList.add('selected');

    const picker = document.getElementById('networkPicker');
    const options = coinNetworks[sym] || [];
    const choiceBox = document.getElementById('networkChoices');
    const currentNetwork = document.getElementById('networkInput').value;
    choiceBox.replaceChildren();
    document.getElementById('networkTitle').textContent = 'Select ' + sym + ' network';
    options.forEach((net, index) => {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'kx-net-btn' + (currentNetwork === net ? ' selected' : '');
        button.dataset.net = net;
        button.innerHTML = '<span class="kx-net-dot"></span>';
        button.append(document.createTextNode(net));
        button.addEventListener('click', () => selectNetwork(net));
        choiceBox.append(button);
    });
    picker?.classList.toggle('visible', options.length > 0);
    if (options.length === 1) selectNetwork(options[0]);
    else if (currentNetwork && !options.includes(currentNetwork)) document.getElementById('networkInput').value = '';

    updateRatePill();
    calculateConversion();
}

/* ── Network selection ── */
function selectNetwork(net) {
    document.getElementById('networkInput').value = net;
    document.querySelectorAll('.kx-net-btn').forEach(b => b.classList.toggle('selected', b.dataset.net === net));
}

function updateRatePill() {
    const pill = document.getElementById('ratePill');
    const rateEl = document.getElementById('rateDisplay');
    if (activeCoin && rates[activeCoin]) {
        rateEl.textContent = '₦' + parseFloat(rates[activeCoin]).toLocaleString('en-NG');
        pill.style.display = 'inline-flex';
    } else {
        pill.style.display = 'none';
    }
}

/* ── Currency mode toggle ── */
function setMode(mode) {
    const prev = isUSD ? 'usd' : 'naira';
    if (prev === mode) return;

    const amt = parseFloat(document.getElementById('amountInput').value) || 0;
    isUSD = mode === 'usd';
    document.getElementById('inputTypeHidden').value = mode;
    document.getElementById('inputPrefix').textContent = isUSD ? '$' : '₦';
    document.getElementById('btnUSD').classList.toggle('active', isUSD);
    document.getElementById('btnNaira').classList.toggle('active', !isUSD);

    // Convert existing value
    if (amt > 0 && activeCoin && rates[activeCoin]) {
        const rate = rates[activeCoin];
        document.getElementById('amountInput').value = isUSD
            ? (amt / rate).toFixed(2)
            : (amt * rate).toFixed(2);
    }
    calculateConversion();
}

/* ── Conversion calculation ── */
function calculateConversion() {
    const raw = parseFloat(document.getElementById('amountInput').value) || 0;
    const box = document.getElementById('conversionBox');

    if (!activeCoin || !rates[activeCoin] || raw <= 0) {
        document.getElementById('usdDisplay').textContent   = '$0.00';
        document.getElementById('nairaDisplay').textContent = '₦0.00';
        document.getElementById('usdAmountHidden').value    = '';
        document.getElementById('nairaAmountHidden').value  = '';
        document.getElementById('cryptoEquivRow').style.display = 'none';
        box.style.opacity = '0.4';
        return;
    }

    const rate = rates[activeCoin];
    let usd, naira;
    if (isUSD) {
        usd   = raw;
        naira = raw * rate;
    } else {
        naira = raw;
        usd   = raw / rate;
    }

    document.getElementById('usdAmountHidden').value    = usd.toFixed(2);
    document.getElementById('nairaAmountHidden').value  = naira.toFixed(2);
    document.getElementById('usdDisplay').textContent   = '$' + usd.toLocaleString('en-US', {minimumFractionDigits:2, maximumFractionDigits:2});
    document.getElementById('nairaDisplay').textContent = '₦' + naira.toLocaleString('en-NG', {minimumFractionDigits:2, maximumFractionDigits:2});
    box.style.opacity = '1';

    // Crypto equivalent
    const cryptoRow  = document.getElementById('cryptoEquivRow');
    const cryptoDisp = document.getElementById('cryptoEquivDisplay');
    const cryptoLbl  = document.getElementById('cryptoEquivLabel');
    const price = coinUsdPrices[activeCoin];
    if (price && price > 0 && usd > 0) {
        const dec = cgDecimals[activeCoin] || 6;
        const cryptoAmt = usd / price;
        cryptoDisp.textContent = cryptoAmt.toFixed(dec) + ' ' + activeCoin;
        cryptoLbl.textContent  = 'at live price ($' + price.toLocaleString('en-US') + '/' + activeCoin + ')';
        cryptoRow.style.display = 'block';
    } else {
        cryptoRow.style.display = 'none';
    }
}

/* ── Toast ── */
function showToast(msg, type='err') {
    const t = document.getElementById('kxToast');
    t.textContent = msg;
    t.className   = `show ${type}`;
    clearTimeout(t._timer);
    t._timer = setTimeout(() => t.classList.remove('show'), 3500);
}

/* ── Form validation ── */
document.getElementById('sellForm').addEventListener('submit', function(e) {
    const coin = document.getElementById('coinSelect').value;
    const amt  = parseFloat(document.getElementById('amountInput').value);
    const usd  = document.getElementById('usdAmountHidden').value;
    if (!coin) {
        e.preventDefault(); showToast('Please select a coin first.'); return;
    }
    if (!rates[coin]) {
        e.preventDefault(); showToast('Rate unavailable for ' + coin + '.'); return;
    }
    if (!amt || amt <= 0) {
        e.preventDefault(); showToast('Please enter a valid amount.'); return;
    }
    if (!usd) {
        e.preventDefault(); showToast('Conversion error — please try again.'); return;
    }
    const btn = document.getElementById('submitBtn');
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span> Processing...';
    // Reset after 30 s if server never responds
    setTimeout(() => {
        if (btn.disabled) {
            btn.disabled = false;
            btn.innerHTML = '<i class="bi bi-arrow-up-circle-fill"></i><span>Continue to Bank Details</span>';
            showToast('Request timed out. Please try again.', 'err');
        }
    }, 30000);;
});

/* ── Sell crypto already held in the KayXchange wallet ── */
(() => {
    const select = document.getElementById('sellWalletId');
    const amount = document.getElementById('sellWalletAmount');
    const quoteText = document.getElementById('sellWalletQuoteText');
    const quoteNgn = document.getElementById('sellWalletQuoteNgn');
    const form = document.getElementById('sellWalletBalanceForm');
    if (!select || !amount || !form) return;
    const ngnRate = {{ json_encode((float) $walletSellNgnRate) }};
    const feePercent = {{ json_encode((float) $walletSellFeePercent) }};
    const money = new Intl.NumberFormat('en-NG', {minimumFractionDigits:2, maximumFractionDigits:2});
    function updateWalletSellQuote() {
        const option = select.selectedOptions[0];
        const balance = Number(option?.dataset.balance || 0);
        const price = Number(option?.dataset.price || 0);
        const coin = option?.dataset.coin || '';
        const value = Number(amount.value || 0);
        amount.max = String(balance);
        const usd = value * price;
        const naira = usd * ngnRate * Math.max(0, 1 - feePercent / 100);
        quoteText.textContent = value > 0 && price > 0
            ? value.toFixed(8) + ' ' + coin + ' · approximately $' + usd.toFixed(2) + ' USD'
            : 'Enter an amount to see your estimate.';
        quoteNgn.textContent = '₦' + money.format(naira || 0);
    }
    select.addEventListener('change', updateWalletSellQuote);
    amount.addEventListener('input', updateWalletSellQuote);
    form.addEventListener('submit', event => {
        const option = select.selectedOptions[0];
        const value = Number(amount.value || 0);
        if (!option || value <= 0 || value > Number(option.dataset.balance || 0)) {
            event.preventDefault();
            amount.setCustomValidity('Enter an amount within your available wallet balance.');
            amount.reportValidity();
            return;
        }
        amount.setCustomValidity('');
        const button = document.getElementById('sellWalletSubmit');
        button.disabled = true;
        button.innerHTML = '<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>Submitting sale…';
    });
    updateWalletSellQuote();
})();

/* ── Init ── */
document.addEventListener('DOMContentLoaded', () => {
    // ── Pre-fill from calculator query params ──
    const urlParams = new URLSearchParams(window.location.search);
    const qCoin      = (urlParams.get('coin') || '').toUpperCase();
    const qAmount    = parseFloat(urlParams.get('amount')) || 0;
    const qInputType = urlParams.get('input_type') || 'usd';

    if (qCoin && Object.prototype.hasOwnProperty.call(rates, qCoin)) {
        selectCoin(qCoin);
    }
    if (qInputType === 'naira') {
        setMode('naira');
    }
    if (qAmount > 0) {
        document.getElementById('amountInput').value = qAmount;
        calculateConversion();
    }

    if (activeCoin && Object.prototype.hasOwnProperty.call(rates, activeCoin)) selectCoin(activeCoin);
    else updateRatePill();
    calculateConversion();
    fetchCoinPrices();
    const errs = @json($errors->all());
    if (errs.length) errs.forEach(e => showToast(e));
});

// Reset spinner if user presses Back
window.addEventListener('pageshow', function(event) {
    if (event.persisted) {
        const btn = document.getElementById('submitBtn');
        if (btn && btn.disabled) {
            btn.disabled = false;
            btn.innerHTML = '<i class="bi bi-arrow-up-circle-fill"></i><span>Continue to Bank Details</span>';
        }
    }
});
</script>
@endpush


@extends('layout')

@push('styles')
<style>
:root {
    --kx-green: #00cc00;
    --kx-dark: #0d1117;
    --kx-card: #161b27;
    --kx-card2: #1e2535;
    --kx-border: rgba(255,255,255,0.07);
    --kx-text: #e4e8f0;
    --kx-muted: #7a8599;
}
body { background: var(--kx-dark); color: var(--kx-text); }

.calc-wrap { padding: 40px 0 80px; }
.calc-hero {
    text-align: center;
    padding: 40px 0 32px;
}
.calc-hero-icon {
    width: 68px; height: 68px; border-radius: 20px;
    background: rgba(0,204,0,0.1); border: 1px solid rgba(0,204,0,0.2);
    display: flex; align-items: center; justify-content: center;
    font-size: 1.8rem; color: var(--kx-green);
    margin: 0 auto 18px;
}
.calc-hero h1 { font-size: clamp(1.5rem,4vw,2.2rem); font-weight: 800; color: #fff; margin-bottom: 8px; }
.calc-hero p  { color: var(--kx-muted); font-size: .9rem; }

/* Mode tabs */
.calc-tabs {
    display: flex; background: var(--kx-card); border: 1px solid var(--kx-border);
    border-radius: 14px; padding: 5px; margin-bottom: 24px;
}
.calc-tab {
    flex: 1; padding: .65rem 1rem; text-align: center;
    font-size: .88rem; font-weight: 700; border-radius: 10px;
    cursor: pointer; transition: all .2s; color: var(--kx-muted); border: none; background: none;
}
.calc-tab.active { background: var(--kx-card2); color: #fff; box-shadow: 0 2px 8px rgba(0,0,0,.3); }
.calc-tab.buy.active  { color: #60a5fa; }
.calc-tab.sell.active { color: var(--kx-green); }

/* Card */
.calc-card {
    background: var(--kx-card); border: 1px solid var(--kx-border);
    border-radius: 20px; padding: 28px; margin-bottom: 20px;
    position: relative; overflow: hidden;
}
.calc-card::before {
    content: ''; position: absolute; top: 0; left: 0; right: 0; height: 3px;
}
.calc-card.buy-mode::before  { background: #3b82f6; }
.calc-card.sell-mode::before { background: var(--kx-green); }

/* Coin selector */
.kx-coin-grid { display: grid; grid-template-columns: repeat(3,1fr); gap: .75rem; margin-bottom: 24px; }
.kx-coin-btn {
    background: var(--kx-card2); border: 2px solid var(--kx-border);
    border-radius: 14px; padding: .9rem .5rem;
    text-align: center; cursor: pointer; transition: all .2s; user-select: none;
}
.kx-coin-btn:hover { border-color: rgba(0,204,0,.3); background: rgba(0,204,0,.04); }
.kx-coin-btn.active {
    border-color: var(--kx-green); background: rgba(0,204,0,.08);
    box-shadow: 0 0 0 3px rgba(0,204,0,.12);
}
.buy-mode .kx-coin-btn.active { border-color: #3b82f6; background: rgba(59,130,246,.08); box-shadow: 0 0 0 3px rgba(59,130,246,.12); }
.coin-icon-w { width: 40px; height: 40px; border-radius: 50%; margin: 0 auto .45rem; display: flex; align-items: center; justify-content: center; font-size: 1.1rem; font-weight: 800; }
.icon-btc  { background: rgba(247,147,26,.15); color: #f7931a; }
.icon-eth  { background: rgba(98,126,234,.15); color: #627eea; }
.icon-usdt { background: rgba(38,161,123,.15); color: #26a17b; }
.coin-name-lbl { font-size: .82rem; font-weight: 700; color: #fff; }
.coin-rate-lbl { font-size: .7rem; color: var(--kx-muted); margin-top: .15rem; transition: color .2s; }
.kx-coin-btn.active .coin-rate-lbl { color: var(--kx-green); }
.buy-mode .kx-coin-btn.active .coin-rate-lbl { color: #60a5fa; }

/* Amount type toggle */
.amt-toggle {
    display: flex; background: var(--kx-card2); border: 1px solid var(--kx-border);
    border-radius: 10px; overflow: hidden; margin-bottom: 14px;
}
.amt-opt {
    flex: 1; padding: .55rem; text-align: center; font-size: .82rem; font-weight: 600;
    color: var(--kx-muted); cursor: pointer; transition: all .2s; border: none; background: none;
}
.amt-opt.active { background: rgba(0,204,0,.1); color: #00cc00; border-bottom: 2px solid #00cc00; }
.buy-mode .amt-opt.active { background: rgba(59,130,246,.1); color: #60a5fa; border-bottom-color: #3b82f6; }

/* Input */
.calc-input-wrap { position: relative; margin-bottom: 6px; }
.calc-prefix {
    position: absolute; left: 16px; top: 50%; transform: translateY(-50%);
    font-size: 1.1rem; font-weight: 700; color: var(--kx-green); pointer-events: none;
}
.buy-mode .calc-prefix { color: #60a5fa; }
.calc-input {
    width: 100%; background: var(--kx-card2); border: 1.5px solid var(--kx-border);
    border-radius: 14px; color: #fff; font-size: 1.4rem; font-weight: 700;
    padding: .85rem 1rem .85rem 2.4rem;
    transition: border-color .2s, box-shadow .2s; outline: none;
}
.calc-input:focus { border-color: var(--kx-green); box-shadow: 0 0 0 3px rgba(0,204,0,.12); }
.buy-mode .calc-input:focus { border-color: #3b82f6; box-shadow: 0 0 0 3px rgba(59,130,246,.12); }
.calc-input::placeholder { color: var(--kx-muted); font-weight: 400; font-size: 1rem; }

/* Result box */
.calc-result {
    background: rgba(0,204,0,.04); border: 1px solid rgba(0,204,0,.12);
    border-radius: 14px; padding: 1.1rem 1.4rem; margin-top: 16px;
    display: flex; align-items: center; justify-content: space-between; gap: 1rem;
    flex-wrap: wrap;
}
.buy-mode .calc-result { background: rgba(59,130,246,.04); border-color: rgba(59,130,246,.12); }
.calc-res-row { display: flex; flex-direction: column; gap: 3px; }
.calc-res-lbl { font-size: .7rem; font-weight: 600; color: var(--kx-muted); text-transform: uppercase; letter-spacing: .5px; }
.calc-res-val { font-size: 1.15rem; font-weight: 800; color: #fff; font-family: monospace; }
.calc-res-val.green { color: var(--kx-green); }
.calc-res-val.blue  { color: #60a5fa; }
.calc-arrow { font-size: 1.3rem; color: var(--kx-muted); }

.calc-rate-pill {
    display: inline-flex; align-items: center; gap: .4rem;
    background: var(--kx-card2); border: 1px solid var(--kx-border);
    border-radius: 20px; padding: .3rem .9rem; font-size: .75rem;
    color: var(--kx-muted); margin-top: 14px;
}
.calc-rate-pill strong { color: #fff; }

/* CTA buttons */
.calc-cta-row { display: flex; gap: .75rem; margin-top: 22px; flex-wrap: wrap; }
.calc-cta {
    flex: 1; border: none; border-radius: 12px; padding: .9rem 1rem;
    font-size: .9rem; font-weight: 700; cursor: pointer;
    transition: all .22s; display: flex; align-items: center; justify-content: center; gap: .5rem;
    min-width: 130px; text-decoration: none;
}
.calc-cta.sell-cta {
    background: linear-gradient(135deg,#00cc00,#007a0c); color: #fff;
    box-shadow: 0 4px 18px rgba(0,204,0,.3);
}
.calc-cta.sell-cta:hover { transform: translateY(-2px); box-shadow: 0 8px 26px rgba(0,204,0,.42); color: #fff; }
.calc-cta.buy-cta {
    background: linear-gradient(135deg,#3b82f6,#1d4ed8); color: #fff;
    box-shadow: 0 4px 18px rgba(59,130,246,.3);
}
.calc-cta.buy-cta:hover { transform: translateY(-2px); box-shadow: 0 8px 26px rgba(59,130,246,.4); color: #fff; }

/* Rates table card */
.rates-card {
    background: var(--kx-card); border: 1px solid var(--kx-border);
    border-radius: 20px; overflow: hidden; margin-top: 8px;
}
.rates-card-hd {
    padding: 16px 22px; border-bottom: 1px solid var(--kx-border);
    display: flex; align-items: center; gap: 8px;
    font-size: .8rem; font-weight: 700; text-transform: uppercase; letter-spacing: .5px;
    color: var(--kx-muted);
}
.market-panel { background:var(--kx-card); border:1px solid var(--kx-border); border-radius:20px; overflow:hidden; margin:0 0 20px; }
.market-panel-head { padding:16px 22px; border-bottom:1px solid var(--kx-border); display:flex; align-items:center; gap:10px; flex-wrap:wrap; }
.market-panel-title { color:#fff; font-size:.9rem; font-weight:750; margin:0; }
.market-panel-meta { margin-left:auto; color:var(--kx-muted); font-size:.72rem; }
.market-grid { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:10px; padding:16px; }
.market-coin { min-width:0; border:1px solid var(--kx-border); background:var(--kx-card2); border-radius:13px; padding:13px; }
.market-coin-top { display:flex; justify-content:space-between; align-items:center; gap:8px; }
.market-coin-name { color:#fff; font-size:.78rem; font-weight:700; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
.market-coin-symbol { color:var(--kx-muted); font-size:.65rem; font-weight:700; }
.market-price { color:#fff; font:700 .95rem ui-monospace,SFMono-Regular,Menlo,monospace; margin-top:10px; overflow-wrap:anywhere; }
.market-change { font-size:.69rem; font-weight:700; margin-top:4px; }
.market-change.up { color:#38d990; }.market-change.down { color:#ff7777; }.market-change.flat { color:var(--kx-muted); }
.market-state { padding:0 16px 14px; color:var(--kx-muted); font-size:.7rem; }
.icon-generic { background:rgba(148,163,184,.14); color:#dce6f2; }
.rates-table { width: 100%; border-collapse: collapse; }
.rates-table th {
    padding: 10px 22px; font-size: .7rem; font-weight: 700; text-transform: uppercase;
    letter-spacing: .5px; color: var(--kx-muted); border-bottom: 1px solid var(--kx-border);
    text-align: left;
}
.rates-table td { padding: 14px 22px; border-bottom: 1px solid rgba(255,255,255,.04); }
.rates-table tbody tr:last-child td { border-bottom: none; }
.rates-table tbody tr:hover td { background: rgba(255,255,255,.02); }
.coin-cell { display: flex; align-items: center; gap: .75rem; }
.coin-cell-icon { width: 36px; height: 36px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: .9rem; font-weight: 800; }
.buy-rate-val  { color: #60a5fa; font-weight: 700; font-family: monospace; }
.sell-rate-val { color: var(--kx-green); font-weight: 700; font-family: monospace; }
.spread-val { color: var(--kx-muted); font-size: .82rem; font-family: monospace; }

/* live dot */
.live-dot {
    width: 8px; height: 8px; border-radius: 50%; background: var(--kx-green);
    animation: pulse 1.5s infinite;
}
@keyframes pulse { 0%,100%{opacity:1;} 50%{opacity:.4;} }

@media (max-width: 576px) {
    .kx-coin-grid { grid-template-columns: repeat(3,1fr); }
    .market-grid { grid-template-columns:repeat(2,minmax(0,1fr)); padding:12px; gap:8px; }
    .market-coin { padding:11px; }
    .market-panel-head { padding:14px 16px; }
    .market-panel-meta { width:100%; margin-left:0; }
    .calc-hero h1 { font-size: 1.4rem; }
    .calc-input { font-size: 1.1rem; }
    .calc-res-val { font-size: 1rem; }
}
</style>
@endpush

@section('content')
<div class="calc-wrap">
<div class="container">
<div class="row justify-content-center">
<div class="col-xl-8 col-lg-9">

    {{-- Hero --}}
    <div class="calc-hero">
        <div class="calc-hero-icon"><i class="bi bi-calculator-fill"></i></div>
        <h1>Rate Calculator</h1>
        <p>Instantly calculate how much you'll get — before you trade.</p>
    </div>

    <section class="market-panel" aria-labelledby="marketPanelTitle">
        <div class="market-panel-head">
            <span class="live-dot" aria-hidden="true"></span>
            <h2 class="market-panel-title" id="marketPanelTitle">Live crypto market</h2>
            <span class="market-panel-meta" id="marketUpdated">Loading current USD prices…</span>
        </div>
        <div class="market-grid" id="marketGrid" aria-live="polite">
            <div class="market-coin"><span class="market-coin-symbol">BTC</span><div class="market-price">Loading…</div></div>
            <div class="market-coin"><span class="market-coin-symbol">ETH</span><div class="market-price">Loading…</div></div>
            <div class="market-coin"><span class="market-coin-symbol">USDT</span><div class="market-price">Loading…</div></div>
            <div class="market-coin"><span class="market-coin-symbol">SOL</span><div class="market-price">Loading…</div></div>
        </div>
        <div class="market-state" id="marketState">Market prices are informational. Buy and sell quotes below use KayXchange platform rates.</div>
    </section>

    {{-- Mode tabs --}}
    <div class="calc-tabs" id="calcTabs">
        <button class="calc-tab sell active" data-mode="sell" onclick="setMode('sell')">
            <i class="bi bi-arrow-up-circle-fill me-1"></i>Sell Crypto
        </button>
        <button class="calc-tab buy" data-mode="buy" onclick="setMode('buy')">
            <i class="bi bi-arrow-down-circle-fill me-1"></i>Buy Crypto
        </button>
    </div>

    {{-- Main calculator card --}}
    <div class="calc-card sell-mode" id="calcCard">

        {{-- Coin selector --}}
        <div class="kx-coin-grid" id="coinGrid">
            @foreach($rates as $symbol => $r)
            @php
                $coinMeta = [
                    'BTC' => ['Bitcoin','icon-btc','₿'], 'ETH' => ['Ethereum','icon-eth','Ξ'],
                    'USDT' => ['Tether','icon-usdt','₮'], 'USDC' => ['USD Coin','icon-usdt','$'],
                    'BNB' => ['BNB','icon-generic','BNB'], 'SOL' => ['Solana','icon-generic','◎'],
                    'XRP' => ['XRP','icon-generic','X'], 'DOGE' => ['Dogecoin','icon-generic','Ð'],
                    'LTC' => ['Litecoin','icon-generic','Ł'], 'TRX' => ['TRON','icon-generic','T'],
                    'ADA' => ['Cardano','icon-generic','₳'], 'TON' => ['Toncoin','icon-generic','TON'],
                ];
                [$name, $iconCls, $symIcon] = $coinMeta[$symbol] ?? [ucfirst(strtolower($symbol)), 'icon-generic', substr($symbol, 0, 3)];
            @endphp
            <div class="kx-coin-btn {{ $loop->first ? 'active' : '' }}"
                 id="coin-btn-{{ $symbol }}"
                 onclick="selectCoin('{{ $symbol }}')"
                 data-coin="{{ $symbol }}">
                <div class="coin-icon-w {{ $iconCls }}">{{ $symIcon }}</div>
                <div class="coin-name-lbl">{{ $symbol }}</div>
                <div class="coin-rate-lbl" id="coin-rate-{{ $symbol }}">
                    ₦{{ number_format((float) data_get($r, 'sell_rate', 0), 0) }} / USD
                </div>
            </div>
            @endforeach
        </div>

        {{-- Amount type toggle --}}
        <div class="amt-toggle" id="amtToggle">
            <button class="amt-opt active" onclick="setAmtType('usd')" id="opt-usd">USD Amount</button>
            <button class="amt-opt" onclick="setAmtType('ngn')" id="opt-ngn">NGN Amount</button>
        </div>

        {{-- Input --}}
        <div class="calc-input-wrap">
            <span class="calc-prefix" id="calcPrefix">$</span>
            <input type="number"
                   id="calcAmt"
                   class="calc-input"
                   placeholder="0.00"
                   min="0"
                   step="0.01"
                   oninput="calculate()">
        </div>
        <div style="font-size:.72rem;color:var(--kx-muted);margin-bottom:4px;" id="calcHint">Enter amount in USD</div>

        {{-- Result --}}
        <div class="calc-result" id="calcResult">
            <div class="calc-res-row">
                <div class="calc-res-lbl">You Send</div>
                <div class="calc-res-val" id="resSend">—</div>
            </div>
            <div class="calc-arrow"><i class="bi bi-arrow-right"></i></div>
            <div class="calc-res-row">
                <div class="calc-res-lbl" id="resRecLabel">You Receive (₦)</div>
                <div class="calc-res-val green" id="resReceive">—</div>
            </div>
        </div>

        <div class="calc-rate-pill" id="ratePill">
            <span class="live-dot"></span>
            Rate: <strong id="ratePillVal">—</strong>
        </div>

        {{-- CTA --}}
        <div class="calc-cta-row" id="ctaRow">
            <a href="{{ url('/sell') }}" class="calc-cta sell-cta" id="ctaBtn">
                <i class="bi bi-arrow-up-circle-fill"></i>Start Selling
            </a>
        </div>
        <p style="font-size:.72rem;color:var(--kx-muted);text-align:center;margin-top:.65rem;" id="calcCarryHint" style="display:none">
            <i class="bi bi-lightning-charge-fill" style="color:var(--kx-green)"></i>
            Your figures will be pre-filled on the trade form
        </p>

    </div>

    {{-- All rates table --}}
    <div class="rates-card">
        <div class="rates-card-hd">
            <div class="live-dot"></div>
            Current Exchange Rates
            <span style="margin-left:auto;font-size:.72rem;color:var(--kx-muted);" id="lastRefreshed">—</span>
        </div>
        <div class="table-responsive">
            <table class="rates-table">
                <thead>
                    <tr>
                        <th>Coin</th>
                        <th><i class="bi bi-arrow-down-circle me-1" style="color:#60a5fa"></i>Buy Rate</th>
                        <th><i class="bi bi-arrow-up-circle me-1" style="color:#00cc00"></i>Sell Rate</th>
                        <th>Spread</th>
                    </tr>
                </thead>
                <tbody id="ratesTableBody">
                    @foreach($rates as $symbol => $r)
                    @php
                        $icons = [
                            'BTC'=>['icon-btc','₿','Bitcoin'], 'ETH'=>['icon-eth','Ξ','Ethereum'],
                            'USDT'=>['icon-usdt','₮','Tether'], 'USDC'=>['icon-usdt','$','USD Coin'],
                            'BNB'=>['icon-generic','BNB','BNB'], 'SOL'=>['icon-generic','◎','Solana'],
                            'XRP'=>['icon-generic','X','XRP'], 'DOGE'=>['icon-generic','Ð','Dogecoin'],
                            'LTC'=>['icon-generic','Ł','Litecoin'], 'TRX'=>['icon-generic','T','TRON'],
                            'ADA'=>['icon-generic','₳','Cardano'], 'TON'=>['icon-generic','TON','Toncoin'],
                        ];
                        [$ic, $sym, $coinName] = $icons[$symbol] ?? ['icon-generic', substr($symbol, 0, 3), ucfirst(strtolower($symbol))];
                    @endphp
                    <tr data-platform-rate-row="{{ $symbol }}">
                        <td>
                            <div class="coin-cell">
                                <div class="coin-cell-icon {{ $ic }}" style="font-size:.8rem;">{{ $sym }}</div>
                                <div>
                                    <div style="font-weight:700;color:#fff;font-size:.88rem;">{{ $symbol }}</div>
                                    <div style="font-size:.7rem;color:var(--kx-muted);">{{ $coinName }}</div>
                                </div>
                            </div>
                        </td>
                        <td><span class="buy-rate-val">₦{{ number_format((float) data_get($r, 'buy_rate', 0), 2) }}</span></td>
                        <td><span class="sell-rate-val">₦{{ number_format((float) data_get($r, 'sell_rate', 0), 2) }}</span></td>
                        <td><span class="spread-val">₦{{ number_format(abs((float) data_get($r, 'buy_rate', 0) - (float) data_get($r, 'sell_rate', 0)), 2) }}</span></td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

</div>
</div>
</div>
</div>
@endsection

@push('scripts')
<script>
(function(){
    // ── State ──
    let currentMode = 'sell';  // sell | buy
    let rates = @json($rates);
    let currentCoin = Object.keys(rates)[0] || 'BTC';
    let amtType = 'usd';       // usd | ngn

    // ── Set mode ──
    window.setMode = function(mode) {
        currentMode = mode;
        document.getElementById('calcCard').className = 'calc-card ' + mode + '-mode';
        document.querySelectorAll('.calc-tab').forEach(t => t.classList.toggle('active', t.dataset.mode === mode));

        // Update CTA
        updateCta();
        updateCoinRateLabels();
        calculate();
    };

    // ── Build CTA URL with calculator values ──
    function updateCta() {
        const cta = document.getElementById('ctaBtn');
        const hint = document.getElementById('calcCarryHint');
        const amt = parseFloat(document.getElementById('calcAmt').value) || 0;

        let baseUrl, icon, label, cls;
        if (currentMode === 'sell') {
            baseUrl = '{{ url("/sell") }}';
            icon  = '<i class="bi bi-arrow-up-circle-fill"></i>';
            label = 'Start Selling';
            cls   = 'calc-cta sell-cta';
        } else {
            baseUrl = '{{ url("/buy") }}';
            icon  = '<i class="bi bi-arrow-down-circle-fill"></i>';
            label = 'Start Buying';
            cls   = 'calc-cta buy-cta';
        }

        let url = baseUrl;
        if (amt > 0) {
            url += '?coin=' + encodeURIComponent(currentCoin)
                +  '&amount=' + encodeURIComponent(amt)
                +  '&input_type=' + encodeURIComponent(amtType);
            hint.style.display = 'block';
        } else {
            hint.style.display = 'none';
        }

        cta.href      = url;
        cta.innerHTML = icon + ' ' + label;
        cta.className = cls;
    }

    // ── Select coin ──
    window.selectCoin = function(coin) {
        currentCoin = coin;
        document.querySelectorAll('.kx-coin-btn').forEach(b => b.classList.toggle('active', b.dataset.coin === coin));
        calculate();
        updateCta();
    };

    // ── Amount type ──
    window.setAmtType = function(type) {
        amtType = type;
        document.getElementById('opt-usd').classList.toggle('active', type === 'usd');
        document.getElementById('opt-ngn').classList.toggle('active', type === 'ngn');
        document.getElementById('calcPrefix').textContent = type === 'usd' ? '$' : '₦';
        document.getElementById('calcHint').textContent   = type === 'usd' ? 'Enter amount in USD' : 'Enter amount in Naira (₦)';
        calculate();
        updateCta();
    };

    // ── Core calculation ──
    window.calculate = function() {
        const raw     = parseFloat(document.getElementById('calcAmt').value) || 0;
        const rateRow = rates[currentCoin];
        if (!rateRow) { clear(); return; }

        const rate = currentMode === 'sell' ? rateRow.sell_rate : rateRow.buy_rate;
        if (!rate) { clear(); return; }

        let sendAmt, recvAmt, sendLabel, recvLabel;

        if (amtType === 'usd') {
            sendAmt  = raw;
            recvAmt  = raw * rate;
            sendLabel = '$' + fmt(sendAmt, 2) + ' USD';
            recvLabel = '₦' + fmt(recvAmt, 0);
        } else {
            sendAmt  = raw;
            recvAmt  = raw / rate;   // NGN → USD
            sendLabel = '₦' + fmt(sendAmt, 0);
            recvLabel = '$' + fmt(recvAmt, 2) + ' USD';
        }

        const colorCls = currentMode === 'sell' ? 'green' : 'blue';
        document.getElementById('resSend').textContent    = raw > 0 ? sendLabel : '—';
        document.getElementById('resReceive').textContent = raw > 0 ? recvLabel : '—';
        document.getElementById('resReceive').className   = 'calc-res-val ' + colorCls;
        document.getElementById('resRecLabel').textContent = amtType === 'usd' ? 'You Receive (₦)' : 'Equivalent (USD)';
        document.getElementById('ratePillVal').textContent = '₦' + fmt(rate, 0) + ' / USD  ·  ' + currentCoin;
        updateCta();
    };

    function clear() {
        document.getElementById('resSend').textContent    = '—';
        document.getElementById('resReceive').textContent = '—';
        document.getElementById('ratePillVal').textContent = '—';
    }

    function fmt(n, dec) {
        return Number(n).toLocaleString('en-NG', { minimumFractionDigits: dec, maximumFractionDigits: dec });
    }

    function updateCoinRateLabels() {
        Object.keys(rates).forEach(function(coin) {
            const el = document.getElementById('coin-rate-' + coin);
            if(!el) return;
            const r = rates[coin];
            const v = currentMode === 'sell' ? Number(r.sell_rate || 0) : Number(r.buy_rate || 0);
            el.textContent = v > 0 ? '₦' + fmt(v, 0) + ' / USD' : 'Rate unavailable';
        });
    }

    function ensureConfiguredCoinElements() {
        const grid = document.getElementById('coinGrid');
        const tableBody = document.getElementById('ratesTableBody');
        const glyphs = {BTC:'₿', ETH:'Ξ', USDT:'₮', USDC:'$', SOL:'◎', LTC:'Ł', DOGE:'Ð', ADA:'₳'};
        Object.keys(rates).forEach(function(coin) {
            if (!document.getElementById('coin-btn-' + coin)) {
                const button = document.createElement('div');
                button.className = 'kx-coin-btn';
                button.id = 'coin-btn-' + coin;
                button.dataset.coin = coin;
                button.addEventListener('click', function() { window.selectCoin(coin); });
                const icon = document.createElement('div');
                icon.className = 'coin-icon-w icon-generic';
                icon.textContent = glyphs[coin] || coin.slice(0, 3);
                const label = document.createElement('div');
                label.className = 'coin-name-lbl';
                label.textContent = coin;
                const rateLabel = document.createElement('div');
                rateLabel.className = 'coin-rate-lbl';
                rateLabel.id = 'coin-rate-' + coin;
                button.append(icon, label, rateLabel);
                grid.appendChild(button);
            }
            if (!tableBody.querySelector('[data-platform-rate-row="' + coin + '"]')) {
                const row = document.createElement('tr');
                row.dataset.platformRateRow = coin;
                const nameCell = document.createElement('td');
                const coinCell = document.createElement('div');
                coinCell.className = 'coin-cell';
                const coinIcon = document.createElement('div');
                coinIcon.className = 'coin-cell-icon icon-generic';
                coinIcon.textContent = glyphs[coin] || coin.slice(0, 3);
                const name = document.createElement('div');
                const symbol = document.createElement('div');
                symbol.style.cssText = 'font-weight:700;color:#fff;font-size:.88rem;';
                symbol.textContent = coin;
                const sub = document.createElement('div');
                sub.style.cssText = 'font-size:.7rem;color:var(--kx-muted);';
                sub.textContent = coin;
                name.append(symbol, sub);
                coinCell.append(coinIcon, name);
                nameCell.appendChild(coinCell);
                row.appendChild(nameCell);
                ['buy-rate-val', 'sell-rate-val', 'spread-val'].forEach(function(className) {
                    const cell = document.createElement('td');
                    const value = document.createElement('span');
                    value.className = className;
                    cell.appendChild(value);
                    row.appendChild(cell);
                });
                tableBody.appendChild(row);
            }
        });
    }

    function updatePlatformTable() {
        document.querySelectorAll('[data-platform-rate-row]').forEach(function(row) {
            const rate = rates[row.dataset.platformRateRow];
            if (!rate) return;
            const values = row.querySelectorAll('.buy-rate-val, .sell-rate-val, .spread-val');
            const buy = Number(rate.buy_rate || 0);
            const sell = Number(rate.sell_rate || 0);
            if (values[0]) values[0].textContent = '₦' + fmt(buy, 2);
            if (values[1]) values[1].textContent = '₦' + fmt(sell, 2);
            if (values[2]) values[2].textContent = '₦' + fmt(Math.abs(buy - sell), 2);
        });
    }

    function marketPrice(value) {
        const n = Number(value);
        const digits = n >= 1000 ? 2 : (n >= 1 ? 4 : 8);
        return '$' + n.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: digits});
    }

    function escapeHtml(value) {
        return String(value).replace(/[&<>"']/g, function(char) {
            return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[char];
        });
    }

    function refreshMarketPrices() {
        fetch('{{ route("calc.market-prices") }}', {headers: {'Accept': 'application/json'}, cache: 'no-store'})
            .then(function(response) {
                if (!response.ok) throw new Error('Market feed unavailable');
                return response.json();
            })
            .then(function(data) {
                if (!Array.isArray(data.coins) || !data.coins.length) throw new Error('No market prices');
                document.getElementById('marketGrid').innerHTML = data.coins.map(function(coin) {
                    const hasChange = coin.change_24h !== null && coin.change_24h !== '' && Number.isFinite(Number(coin.change_24h));
                    const change = hasChange ? Number(coin.change_24h) : 0;
                    const changeClass = hasChange ? (change > 0 ? 'up' : (change < 0 ? 'down' : 'flat')) : 'flat';
                    const changeText = hasChange ? ((change > 0 ? '+' : '') + change.toFixed(2) + '% · 24h') : '24h change unavailable';
                    const liveLabel = coin.is_live ? '' : ' · reference';
                    return '<article class="market-coin"><div class="market-coin-top"><span class="market-coin-name">' + escapeHtml(coin.name) + '</span><span class="market-coin-symbol">' + escapeHtml(coin.symbol) + '</span></div><div class="market-price">' + marketPrice(coin.price_usd) + '</div><div class="market-change ' + changeClass + '">' + changeText + escapeHtml(liveLabel) + '</div></article>';
                }).join('');
                const updated = data.updated_at ? new Date(data.updated_at).toLocaleTimeString() : 'just now';
                document.getElementById('marketUpdated').textContent = 'Updated ' + updated + ' · ' + String(data.source || 'market feed').toUpperCase();
                document.getElementById('marketState').textContent = data.stale
                    ? 'Showing the last saved market snapshot. Prices are informational; trade quotes use KayXchange platform rates.'
                    : 'Market prices are informational. Buy and sell quotes below use KayXchange platform rates.';
            })
            .catch(function() {
                document.getElementById('marketUpdated').textContent = 'Live market feed temporarily unavailable';
                document.getElementById('marketState').textContent = 'Your calculator and platform rates remain available. Live USD market prices will retry automatically.';
            });
    }

    // ── Live rate refresh every 60s ──
    function refreshRates() {
        fetch('{{ route("calc.rates") }}', {headers: {'Accept': 'application/json'}, cache: 'no-store'})
            .then(r => { if (!r.ok) throw new Error('Platform rates unavailable'); return r.json(); })
            .then(data => {
                rates = data || {};
                ensureConfiguredCoinElements();
                if (!rates[currentCoin]) currentCoin = Object.keys(rates)[0] || '';
                document.querySelectorAll('.kx-coin-btn').forEach(button => {
                    button.style.display = rates[button.dataset.coin] ? '' : 'none';
                    button.classList.toggle('active', button.dataset.coin === currentCoin);
                });
                document.querySelectorAll('[data-platform-rate-row]').forEach(row => {
                    row.style.display = rates[row.dataset.platformRateRow] ? '' : 'none';
                });
                updateCoinRateLabels();
                updatePlatformTable();
                calculate();
                // Update table
                document.getElementById('lastRefreshed').textContent = 'Updated ' + new Date().toLocaleTimeString();
            })
            .catch(() => {});
    }
    refreshRates();
    setInterval(refreshRates, 30000);
    refreshMarketPrices();
    setInterval(refreshMarketPrices, 60000);
    document.getElementById('lastRefreshed').textContent = 'Updated ' + new Date().toLocaleTimeString();

    // ── Also update CTA on direct amount typing ──
    document.getElementById('calcAmt').addEventListener('input', updateCta);

    // Init
    calculate();
    updateCta();
})();
</script>
@endpush

<style>
.kx-navbar {
    background: rgba(8, 14, 8, 0.97);
    backdrop-filter: blur(20px);
    -webkit-backdrop-filter: blur(20px);
    border-bottom: 1px solid rgba(0, 204, 0, 0.12);
    padding: 10px 0;
    transition: all 0.3s ease;
    position: sticky;
    top: 0;
    z-index: 1040;
}
.kx-navbar.kx-scrolled {
    padding: 6px 0;
    box-shadow: 0 4px 30px rgba(0, 0, 0, 0.6);
    border-bottom-color: rgba(0, 204, 0, 0.2);
}
.kx-brand {
    display: flex;
    align-items: center;
    gap: 10px;
    text-decoration: none !important;
    color: #ffffff;
    font-size: 1.2rem;
    font-weight: 700;
    letter-spacing: -0.3px;
}
.kx-brand img {
    width: auto; height: var(--kx-navbar-logo-height, 52px); max-width: 84px;
    object-fit: contain;
    border-radius: 8px;
    box-shadow: 0 0 14px rgba(0, 204, 0, 0.45);
}
.kx-brand-green { color: #00cc00; }
.kx-account-avatar{width:25px;height:25px;object-fit:cover;border:1px solid rgba(93,229,122,.5);border-radius:50%}
.kx-nav-link {
    color: rgba(255, 255, 255, 0.75) !important;
    font-weight: 500;
    font-size: 0.875rem;
    padding: 7px 12px !important;
    border-radius: 8px;
    transition: all 0.22s ease;
    text-decoration: none !important;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    position: relative;
}
.kx-nav-link:hover { color: #00cc00 !important; background: rgba(0, 204, 0, 0.08); }
.kx-nav-link.kx-active { color: #00cc00 !important; background: rgba(0, 204, 0, 0.1); }
.kx-nav-link.kx-active::after {
    content: '';
    position: absolute;
    bottom: 1px; left: 50%;
    transform: translateX(-50%);
    width: 16px; height: 2px;
    background: #00cc00;
    border-radius: 2px;
}
.kx-btn-login {
    color: #00cc00 !important;
    border: 1.5px solid rgba(0, 204, 0, 0.5);
    border-radius: 25px;
    padding: 9px 22px;
    font-weight: 600;
    font-size: 0.875rem;
    text-decoration: none !important;
    transition: all 0.25s ease;
    display: inline-flex;
    align-items: center;
    gap: 7px;
    background: rgba(0,204,0,0.06);
    backdrop-filter: blur(8px);
    position: relative;
    overflow: hidden;
}
.kx-btn-login::before { content:''; position:absolute; inset:0; background: linear-gradient(135deg,rgba(0,204,0,0.12),transparent); opacity:0; transition:opacity 0.25s ease; border-radius:25px; pointer-events:none; }
.kx-btn-login:hover { background: rgba(0, 204, 0, 0.12); border-color: #00cc00; box-shadow: 0 0 20px rgba(0,204,0,0.22), inset 0 1px 0 rgba(255,255,255,0.08); }
.kx-btn-login:hover::before { opacity:1; }
.kx-btn-register {
    background: linear-gradient(135deg, #00cc00 0%, #009e0f 50%, #007a0c 100%);
    color: #ffffff !important;
    border: none;
    border-radius: 25px;
    padding: 10px 24px;
    font-weight: 700;
    font-size: 0.875rem;
    text-decoration: none !important;
    transition: all 0.25s ease;
    display: inline-flex;
    align-items: center;
    gap: 7px;
    box-shadow: 0 4px 20px rgba(0, 204, 0, 0.38), inset 0 1px 0 rgba(255,255,255,0.2);
    position: relative;
    overflow: hidden;
}
.kx-btn-register::after { content:''; position:absolute; inset:0; background: linear-gradient(135deg,rgba(255,255,255,0.18) 0%,transparent 55%); border-radius:25px; pointer-events:none; }
.kx-btn-register:hover { transform: translateY(-2px); box-shadow: 0 8px 30px rgba(0, 204, 0, 0.52); color: #fff !important; }
.kx-btn-register:active { transform: translateY(0); box-shadow: 0 3px 12px rgba(0, 204, 0, 0.35); }
.kx-btn-logout {
    color: rgba(255, 110, 110, 0.9);
    border: 1.5px solid rgba(255, 80, 80, 0.35);
    background: transparent;
    border-radius: 25px;
    padding: 7px 16px;
    font-weight: 500;
    font-size: 0.85rem;
    cursor: pointer;
    transition: all 0.22s ease;
    display: inline-flex;
    align-items: center;
    gap: 6px;
}
.kx-btn-logout:hover { background: rgba(255, 80, 80, 0.1); border-color: rgba(255,80,80,0.7); color: #ff5555; }
.kx-theme-btn {
    background: rgba(255, 255, 255, 0.07);
    border: 1px solid rgba(255, 255, 255, 0.12);
    color: rgba(255, 255, 255, 0.6);
    border-radius: 50%;
    width: 36px; height: 36px;
    display: flex; align-items: center; justify-content: center;
    cursor: pointer;
    transition: all 0.22s ease;
    flex-shrink: 0;
}
.kx-theme-btn:hover { background: rgba(0, 204, 0, 0.15); border-color: rgba(0,204,0,0.35); color: #00cc00; }
.kx-navbar .navbar-toggler { border: 1.5px solid rgba(0, 204, 0, 0.45); border-radius: 8px; padding: 5px 10px; }
.kx-navbar .navbar-toggler-icon {
    background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 30 30'%3e%3cpath stroke='rgba(0, 204, 0, 0.85)' stroke-linecap='round' stroke-miterlimit='10' stroke-width='2' d='M4 7h22M4 15h22M4 23h22'/%3e%3c/svg%3e");
}
[data-bs-theme="light"] .kx-navbar { background: rgba(255, 255, 255, 0.97); border-bottom-color: rgba(0,153,0,0.15); }
[data-bs-theme="light"] .kx-brand { color: #111; }
[data-bs-theme="light"] .kx-nav-link { color: rgba(20,20,20,0.75) !important; }
[data-bs-theme="light"] .kx-nav-link:hover,[data-bs-theme="light"] .kx-nav-link.kx-active { color: #007a0f !important; background: rgba(0,130,17,0.07); }
[data-bs-theme="light"] .kx-theme-btn { background: rgba(0,0,0,0.05); border-color: rgba(0,0,0,0.1); color: #555; }
.kx-wallet-menu { min-width: 286px; padding: 10px; border: 1px solid rgba(84,211,126,.22); border-radius: 16px; background: rgba(13,23,19,.98); box-shadow: 0 18px 48px rgba(0,0,0,.38); }
.kx-wallet-menu .kx-wallet-menu-head { padding: 9px 11px 12px; color: #93a79a; font-size: .68rem; font-weight: 800; letter-spacing: .12em; text-transform: uppercase; }
.kx-wallet-menu .dropdown-item { display:flex; align-items:center; gap:10px; padding:10px 11px; border-radius:10px; color:#eaf3ed; font-size:.87rem; transition:background .18s,color .18s,transform .18s; }
.kx-wallet-menu .dropdown-item i { width:20px; color:#62dc8b; font-size:1rem; }
.kx-wallet-menu .dropdown-item:hover,.kx-wallet-menu .dropdown-item:focus { color:#fff; background:rgba(53,188,103,.15); transform:translateX(2px); }
.kx-wallet-menu .dropdown-divider { border-color:rgba(255,255,255,.1); margin:7px 4px; }
.kx-nav-category-menu { min-width:225px; padding:9px; border:1px solid rgba(84,211,126,.22); border-radius:15px; background:rgba(13,23,19,.98); box-shadow:0 18px 44px rgba(0,0,0,.35); }
.kx-nav-category-menu .kx-wallet-menu-head { padding:8px 10px 9px; color:#93a79a; font-size:.67rem; font-weight:800; letter-spacing:.12em; text-transform:uppercase; }
.kx-nav-category-menu .dropdown-item { display:flex; align-items:center; gap:9px; padding:9px 10px; border-radius:9px; color:#eaf3ed; font-size:.85rem; }
.kx-nav-category-menu .dropdown-item i { width:19px; color:#62dc8b; }
.kx-nav-category-menu .dropdown-item:hover,.kx-nav-category-menu .dropdown-item:focus { color:#fff; background:rgba(53,188,103,.15); }
[data-bs-theme="light"] .kx-wallet-menu { background:rgba(255,255,255,.99); border-color:rgba(0,140,50,.18); box-shadow:0 18px 48px rgba(22,47,30,.16); }
[data-bs-theme="light"] .kx-wallet-menu .kx-wallet-menu-head { color:#6b7d70; }
[data-bs-theme="light"] .kx-wallet-menu .dropdown-item { color:#23352a; }
[data-bs-theme="light"] .kx-wallet-menu .dropdown-item:hover { color:#075f2a; background:rgba(0,160,58,.09); }
[data-bs-theme="light"] .kx-nav-category-menu { background:rgba(255,255,255,.99); border-color:rgba(0,140,50,.18); box-shadow:0 18px 44px rgba(22,47,30,.16); }
[data-bs-theme="light"] .kx-nav-category-menu .kx-wallet-menu-head { color:#6b7d70; }
[data-bs-theme="light"] .kx-nav-category-menu .dropdown-item { color:#23352a; }
[data-bs-theme="light"] .kx-nav-category-menu .dropdown-item:hover { color:#075f2a; background:rgba(0,160,58,.09); }
@media (max-width: 991.98px) {
    .kx-navbar .navbar-collapse {
        background: rgba(8, 14, 8, 0.98);
        border: 1px solid rgba(0, 204, 0, 0.14);
        border-radius: 14px;
        margin-top: 10px;
        padding: 16px;
        max-height: calc(100vh - 84px);
        max-height: calc(100dvh - 84px);
        overflow-y: auto;
        overscroll-behavior: contain;
        scrollbar-width: thin;
        scrollbar-color: rgba(0,204,0,.45) transparent;
    }
    .kx-navbar .navbar-collapse::-webkit-scrollbar { width: 6px; }
    .kx-navbar .navbar-collapse::-webkit-scrollbar-thumb { background: rgba(0,204,0,.42); border-radius: 8px; }
    [data-bs-theme="light"] .kx-navbar .navbar-collapse { background: rgba(255,255,255,0.99); border-color: rgba(0,153,0,0.15); }
    .kx-nav-link.kx-active::after { display: none; }
    .kx-nav-actions { flex-wrap: wrap; gap: 8px; margin-top: 14px; padding-top: 14px; border-top: 1px solid rgba(0,204,0,0.13); }
}
/* ── Notification Bell ── */
.kx-notif-wrap { position: relative; }
.kx-notif-btn {
    background: rgba(255,255,255,0.05);
    border: 1.5px solid rgba(255,255,255,0.1);
    color: rgba(255,255,255,0.75);
    border-radius: 10px;
    width: 38px; height: 38px;
    display: flex; align-items: center; justify-content: center;
    cursor: pointer; font-size: 1rem; position: relative;
    transition: all .2s;
}
.kx-notif-btn:hover { border-color: #00cc00; color: #00cc00; background: rgba(0,204,0,0.08); }
.kx-notif-badge {
    position: absolute; top: -5px; right: -5px;
    background: #ef4444; color: #fff;
    font-size: .6rem; font-weight: 700;
    min-width: 16px; height: 16px; border-radius: 99px;
    display: flex; align-items: center; justify-content: center;
    padding: 0 3px; line-height: 1;
}
.kx-notif-dropdown {
    display: none; position: absolute; right: 0; top: calc(100% + 8px);
    width: 320px; max-height: 380px;
    background: #131d1a; border: 1px solid rgba(0,204,0,0.2);
    border-radius: 14px; box-shadow: 0 12px 40px rgba(0,0,0,0.5);
    z-index: 2000; overflow: hidden;
}
.kx-notif-dropdown.open { display: flex; flex-direction: column; }
.kx-notif-header {
    display: flex; align-items: center; justify-content: space-between;
    padding: .7rem 1rem; border-bottom: 1px solid rgba(255,255,255,0.07);
    font-size: .8rem; font-weight: 600; color: #e4e8f0;
}
.kx-notif-markall {
    background: none; border: none; color: #00cc00; font-size: .72rem; cursor: pointer; padding: 0;
}
.kx-notif-list { overflow-y: auto; flex: 1; }
.kx-notif-footer { flex: 0 0 auto; padding: .65rem .9rem; border-top: 1px solid rgba(255,255,255,.08); }
.kx-notif-footer a { display:flex; align-items:center; justify-content:center; gap:.4rem; min-height:38px; border-radius:9px; color:#76e58f; font-size:.76rem; font-weight:700; text-decoration:none; }
.kx-notif-footer a:hover { background:rgba(0,204,0,.09); color:#a2f5b2; }
[data-bs-theme="light"] .kx-notif-footer a, body.kx-theme-campaign .kx-notif-footer a { color:#176b32; }
.kx-notif-item {
    display: flex; gap: .7rem; padding: .8rem 1rem;
    border-bottom: 1px solid rgba(255,255,255,0.04);
    cursor: pointer; transition: background .15s;
    text-decoration: none; color: inherit;
}
.kx-notif-item:hover { background: rgba(255,255,255,0.04); }
.kx-notif-item.unread { background: rgba(0,204,0,0.05); }
.kx-notif-icon { font-size: 1.1rem; flex-shrink:0; margin-top:.1rem; }
.kx-notif-body { flex: 1; min-width: 0; }
.kx-notif-title { font-size: .8rem; font-weight: 600; color: #e4e8f0; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.kx-notif-msg { font-size: .72rem; color: #90a099; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.kx-notif-time { font-size: .65rem; color: #90a099; margin-top: .2rem; }
.kx-notif-dot { width: 7px; height: 7px; border-radius: 50%; background: #00cc00; flex-shrink:0; margin-top:.35rem; }
.kx-notif-empty { padding: 2rem 1rem; text-align: center; font-size: .8rem; color: #90a099; line-height: 1.9; }
@media (max-width: 480px) {
    .kx-notif-dropdown {
        position: fixed;
        top: calc(72px + env(safe-area-inset-top));
        left: 12px;
        right: 12px;
        width: auto;
        max-width: none;
        max-height: calc(100dvh - 100px - env(safe-area-inset-top));
    }
}
@media (min-width: 481px) and (max-width: 991.98px) {
    .kx-notif-dropdown { position: fixed; top: calc(72px + env(safe-area-inset-top)); right: 16px; max-height: calc(100dvh - 100px); }
}

/* ── Layout: brand | links (priority+) | actions — one row, never overlapping ── */
#kxMainNav .container { max-width: 1600px; }
#kxMainNav .kx-brand { flex-shrink: 0; }
#kxMainNav .kx-brand span { white-space: nowrap; }
#kxMainNav .kx-nav-link { white-space: nowrap; }
#kxMainNav .kx-more { display: none; position: relative; }
#kxMainNav .kx-more-btn { background: none; border: none; cursor: pointer; }
#kxMainNav .kx-more-caret { font-size: .65rem; transition: transform .2s; }
#kxMainNav .kx-more.open .kx-more-caret { transform: rotate(180deg); }
#kxMainNav .kx-more-menu {
    display: none; position: absolute; right: 0; top: calc(100% + 10px);
    min-width: 210px; margin: 0; padding: 6px; list-style: none;
    background: #131d1a; border: 1px solid rgba(0,204,0,.2); border-radius: 12px;
    box-shadow: 0 12px 40px rgba(0,0,0,.5); z-index: 2000; flex-direction: column; gap: 2px;
}
#kxMainNav .kx-more.open .kx-more-menu { display: flex; }
#kxMainNav .kx-more-menu .nav-item { width: 100%; }
#kxMainNav .kx-more-menu .kx-nav-link { width: 100%; padding: 9px 12px !important; }
#kxMainNav .kx-more-menu .kx-nav-link.kx-active::after { display: none; }
body.light-mode #kxMainNav .kx-more-menu { background: #fff; border-color: rgba(0,153,0,.2); box-shadow: 0 12px 40px rgba(0,0,0,.15); }
body.light-mode #kxMainNav .kx-more-menu .kx-nav-link { color: rgba(20,20,20,.8) !important; }

@media (min-width: 992px) {
    #kxMainNav .container { display: flex; flex-wrap: nowrap; align-items: center; gap: 16px; }
    #kxMainNav .navbar-collapse { display: flex !important; flex: 1 1 0; min-width: 0; align-items: center; gap: 12px; }
    #kxMainNav .kx-links { flex: 1 1 0; min-width: 0; flex-wrap: nowrap; margin: 0 !important; align-items: center; }
    #kxMainNav .kx-links > .nav-item { flex-shrink: 0; }
    #kxMainNav .kx-nav-actions { flex: 0 0 auto; flex-wrap: nowrap; margin-left: auto; }
    #kxMainNav .kx-nav-link { padding: 6px 10px !important; font-size: .84rem; }
    #kxMainNav .kx-more.has-items { display: block; }
}
/* Mobile / collapsed: stack inside the hamburger menu */
@media (max-width: 991.98px) {
    #kxMainNav .kx-nav-link { font-size: .9rem; padding: 9px 12px !important; }
    #kxMainNav .kx-nav-actions { flex-wrap: wrap; }
}
</style>

<nav class="kx-navbar navbar navbar-expand-lg" id="kxMainNav" style="--kx-navbar-logo-height: {{ (int) ($navbarLogoHeight ?? 52) }}px">
  <div class="container">
    <a class="kx-brand" href="@auth {{ url('/dashboard') }} @else {{ url('/') }} @endauth">
      <img src="{{ $siteFaviconUrl ?? asset('Assests/favicon.png') }}" alt="KayXchange">
      <span>Kay<span class="kx-brand-green">Xchange</span></span>
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#kxNav" aria-controls="kxNav" aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="kxNav">
      <ul class="navbar-nav kx-links me-auto mb-2 mb-lg-0 gap-1">
        @auth
        @php
        try {
            $billsNavEnabled = filter_var(\App\Models\AdminSetting::getSetting('bill_payments_enabled', '1'), FILTER_VALIDATE_BOOLEAN);
            $giftPurchaseNavEnabled = filter_var(\App\Models\AdminSetting::getSetting('gift_cards_enabled', '0'), FILTER_VALIDATE_BOOLEAN);
            $giftSaleNavEnabled = filter_var(\App\Models\AdminSetting::getSetting('gift_card_sales_enabled', '0'), FILTER_VALIDATE_BOOLEAN);
        } catch (\Throwable $e) { $billsNavEnabled = false; $giftPurchaseNavEnabled = false; $giftSaleNavEnabled = false; }
        @endphp
        <li class="nav-item">
          <a class="kx-nav-link @if(request()->is('dashboard')) kx-active @endif" href="{{ url('/dashboard') }}" title="Dashboard">
            <i class="bi bi-grid-1x2-fill"></i>Dashboard
          </a>
        </li>
        <li class="nav-item kx-blog-link">
          <a class="kx-nav-link @if(request()->is('blog*')) kx-active @endif" href="{{ url('/blog') }}" title="Blog">
            <i class="bi bi-newspaper"></i>Blog
          </a>
        </li>
        <li class="nav-item dropdown">
          <a class="kx-nav-link dropdown-toggle @if(request()->is('wallet*')) kx-active @endif" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false" title="Wallets">
            <i class="bi bi-wallet2"></i>Wallets
          </a>
          <ul class="dropdown-menu dropdown-menu-dark kx-wallet-menu">
            <li class="kx-wallet-menu-head">Your wallets</li>
            <li><a class="dropdown-item" href="{{ route('wallet.index') }}"><i class="bi bi-wallet-fill me-2"></i>Wallet overview</a></li>
            <li><a class="dropdown-item" href="{{ route('wallet.usd') }}"><i class="bi bi-currency-dollar me-2"></i>USD wallet</a></li>
            <li><a class="dropdown-item" href="{{ route('wallet.crypto') }}"><i class="bi bi-currency-bitcoin me-2"></i>Crypto wallets</a></li>
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item" href="{{ route('wallet.deposit') }}"><i class="bi bi-box-arrow-in-down me-2"></i>Deposit crypto</a></li>
            <li><a class="dropdown-item" href="{{ route('wallet.withdraw') }}"><i class="bi bi-shield-lock me-2"></i>External crypto send · soon</a></li>
            <li><a class="dropdown-item" href="{{ route('wallet.send') }}"><i class="bi bi-send-fill me-2"></i>Send money</a></li>
            <li><a class="dropdown-item" href="{{ route('wallet.history') }}"><i class="bi bi-clock-history me-2"></i>Wallet history</a></li>
            <li><a class="dropdown-item" href="{{ route('transactions.history') }}"><i class="bi bi-receipt me-2"></i>Transaction history</a></li>
          </ul>
        </li>
        @php
        try {
            $kaybotVisible = \App\Models\AdminSetting::getSetting('ai_chatbot_enabled','1') == '1' &&
                           (\App\Models\AdminSetting::getSetting('openai_api_key') ?: env('OPENAI_API_KEY') ?: \App\Models\AdminSetting::getSetting('groq_api_key') ?: env('GROQ_API_KEY'));
            $swapVisible = \App\Models\AdminSetting::getSetting('cryptomus_convert_enabled','1') == '1';
        } catch (\Exception $e) {
            $kaybotVisible = env('OPENAI_API_KEY') ?: env('GROQ_API_KEY');
            $swapVisible = true;
        }
        @endphp
        <li class="nav-item dropdown">
          <a class="kx-nav-link dropdown-toggle @if(request()->is('buy*') || request()->is('sell*') || request()->is('swap*')) kx-active @endif" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false" title="Trading">
            <i class="bi bi-arrow-left-right"></i>Trade
          </a>
          <ul class="dropdown-menu dropdown-menu-dark kx-nav-category-menu">
            <li class="kx-wallet-menu-head">Crypto trading</li>
            <li><a class="dropdown-item" href="{{ url('/buy') }}"><i class="bi bi-arrow-down-circle-fill"></i>Buy crypto</a></li>
            <li><a class="dropdown-item" href="{{ url('/sell') }}"><i class="bi bi-arrow-up-circle-fill"></i>Sell crypto</a></li>
            @if($swapVisible)<li><a class="dropdown-item" href="{{ url('/swap') }}"><i class="bi bi-arrow-left-right"></i>Swap crypto</a></li>@endif
          </ul>
        </li>
        <li class="nav-item dropdown">
          <a class="kx-nav-link dropdown-toggle @if(request()->is('deposits*') || request()->is('bills*') || request()->is('gift-cards*')) kx-active @endif" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false" title="Services">
            <i class="bi bi-grid-fill"></i>Services
          </a>
          <ul class="dropdown-menu dropdown-menu-dark kx-nav-category-menu">
            <li class="kx-wallet-menu-head">Platform services</li>
            <li><a class="dropdown-item" href="{{ url('/deposits/create') }}"><i class="bi bi-plus-circle-fill"></i>Deposit</a></li>
            @if($billsNavEnabled)<li><a class="dropdown-item" href="{{ route('bills.index') }}"><i class="bi bi-lightning-charge-fill"></i>Pay bills</a></li>@endif
            @if($giftPurchaseNavEnabled || $giftSaleNavEnabled)<li><a class="dropdown-item" href="{{ route('gift-cards.index') }}"><i class="bi bi-gift"></i>Gift cards</a></li>@endif
            @if((string) (\App\Models\AdminSetting::getSetting('virtual_cards_enabled') ?? '0') === '1')<li><a class="dropdown-item" href="{{ route('virtual-cards.index') }}"><i class="bi bi-credit-card-2-front"></i>Virtual cards</a></li>@endif
          </ul>
        </li>
        <li class="nav-item dropdown">
          <a class="kx-nav-link dropdown-toggle @if(request()->is('rate*') || request()->is('forum*')) kx-active @endif" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false" title="Explore">
            <i class="bi bi-compass"></i>Explore
          </a>
          <ul class="dropdown-menu dropdown-menu-dark kx-nav-category-menu">
            <li class="kx-wallet-menu-head">Rates, guides & community</li>
            <li><a class="dropdown-item" href="{{ route('resources.index') }}"><i class="bi bi-journal-richtext"></i>Guides & resources</a></li>
            @if((string) (\App\Models\AdminSetting::getSetting('tools_page_enabled') ?? '1') === '1')
              <li><a class="dropdown-item" href="{{ route('tools.index') }}"><i class="bi bi-tools"></i>Tools</a></li>
            @endif
            <li><a class="dropdown-item" href="{{ url('/rate') }}"><i class="bi bi-graph-up-arrow"></i>Rates</a></li>
            <li><a class="dropdown-item" href="{{ url('/rate-calculator') }}"><i class="bi bi-calculator-fill"></i>Rate calculator</a></li>
            <li><a class="dropdown-item" href="{{ route('forum.index') }}"><i class="bi bi-chat-square-heart"></i>Community</a></li>
          </ul>
        </li>
        <li class="nav-item dropdown">
          <a class="kx-nav-link dropdown-toggle @if(request()->is('settings*') || request()->is('support*') || request()->is('referrals')) kx-active @endif" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false" title="Account">
            @if(auth()->user()?->profilePhotoUrl())<img class="kx-account-avatar" src="{{ auth()->user()->profilePhotoUrl() }}" alt="">@else<i class="bi bi-person-circle"></i>@endif Account
          </a>
          <ul class="dropdown-menu dropdown-menu-dark kx-nav-category-menu">
            <li class="kx-wallet-menu-head">Account & help</li>
            <li><a class="dropdown-item" href="{{ route('profile.edit') }}"><i class="bi bi-person-badge"></i>Profile & photo</a></li>
            <li><a class="dropdown-item" href="{{ url('/settings') }}"><i class="bi bi-gear-fill"></i>Settings</a></li>
            <li><a class="dropdown-item" href="{{ route('support.chat') }}"><i class="bi bi-headset"></i>Support</a></li>
            <li><a class="dropdown-item" href="{{ route('service.status') }}"><i class="bi bi-activity"></i>Service status</a></li>
            <li><a class="dropdown-item" href="{{ url('/referrals') }}"><i class="bi bi-people-fill"></i>Referrals</a></li>
            @if(\App\Models\AdminSetting::getSetting('reseller_enabled', '0') === '1')
                <li><a class="dropdown-item" href="{{ route('reseller.index') }}"><i class="bi bi-diagram-3"></i>Reseller portal</a></li>
            @endif
        @if($kaybotVisible)
            <li><hr class="dropdown-divider"></li>
            <li class="kx-wallet-menu-head">KayBot launcher</li>
            <li><button type="button" class="dropdown-item kx-kaybot-menu-launch" onclick="kaybotToggle()" title="Chat with KayBot AI"><i class="bi bi-robot"></i>Open KayBot</button></li>
            <li><button type="button" class="dropdown-item" data-kaybot-launcher-choice="bottom" aria-pressed="false" onclick="kaybotSetLauncher('bottom')"><i class="bi bi-layout-bottom"></i>Bottom navigation</button></li>
            <li><button type="button" class="dropdown-item" data-kaybot-launcher-choice="side" aria-pressed="false" onclick="kaybotSetLauncher('side')"><i class="bi bi-chat-dots"></i>Floating side button</button></li>
            <li><button type="button" class="dropdown-item" data-kaybot-launcher-choice="hidden" aria-pressed="false" onclick="kaybotSetLauncher('hidden')"><i class="bi bi-eye-slash"></i>Hide KayBot launcher</button></li>
        @endif
        @if(session('admin_id'))
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item" href="{{ route('admin.revert') }}"><i class="bi bi-arrow-return-left"></i>Back to Admin</a></li>
        @endif
          </ul>
        </li>
        @else
        <li class="nav-item">
          <a class="kx-nav-link @if(request()->is('/')) kx-active @endif" href="{{ url('/') }}" title="Home">
            <i class="bi bi-house-fill"></i>Home
          </a>
        </li>
        <li class="nav-item">
          <a class="kx-nav-link @if(request()->is('rate')) kx-active @endif" href="{{ url('/rate') }}" title="Rates">
            <i class="bi bi-graph-up-arrow"></i>Rates
          </a>
        </li>
        <li class="nav-item">
          <a class="kx-nav-link @if(request()->is('rate-calculator')) kx-active @endif" href="{{ url('/rate-calculator') }}" title="Calculator">
            <i class="bi bi-calculator-fill"></i>Calculator
          </a>
        </li>
        <li class="nav-item">
          <a class="kx-nav-link @if(request()->is('blog*')) kx-active @endif" href="{{ url('/blog') }}" title="Blog">
            <i class="bi bi-newspaper"></i>Blog
          </a>
        </li>
        <li class="nav-item">
          <a class="kx-nav-link @if(request()->is('resources*')) kx-active @endif" href="{{ route('resources.index') }}" title="Guides & resources">
            <i class="bi bi-journal-richtext"></i>Resources
          </a>
        </li>
        <li class="nav-item">
          <a class="kx-nav-link @if(request()->is('faqs*')) kx-active @endif" href="{{ url('/faqs') }}" title="FAQs">
            <i class="bi bi-question-circle-fill"></i>FAQs
          </a>
        </li>
        <li class="nav-item">
          <a class="kx-nav-link @if(request()->is('about*')) kx-active @endif" href="{{ url('/about') }}" title="About">
            <i class="bi bi-info-circle-fill"></i>About
          </a>
        </li>
        @endauth
        @foreach(($platformNavLinks ?? collect()) as $platformNavLink)
          @if($platformNavLink->audience === 'all' || ($platformNavLink->audience === 'user' && auth()->check()) || ($platformNavLink->audience === 'guest' && !auth()->check()))
            @php($navLinkIsExternal = preg_match('/^https?:\/\//i', $platformNavLink->url) === 1)
            <li class="nav-item">
              <a class="kx-nav-link {{ !$navLinkIsExternal && request()->is(ltrim(parse_url($platformNavLink->url, PHP_URL_PATH) ?: '/', '/')) ? 'kx-active' : '' }}" href="{{ $platformNavLink->url }}" title="{{ $platformNavLink->label }}" @if($navLinkIsExternal) target="_blank" rel="noopener noreferrer" @endif>
                <i class="{{ $platformNavLink->icon }}" aria-hidden="true"></i>{{ $platformNavLink->label }}
              </a>
            </li>
          @endif
        @endforeach
        <li class="nav-item kx-more" id="kxMore">
          <button type="button" class="kx-nav-link kx-more-btn" aria-haspopup="true" aria-expanded="false" title="More">
            <i class="bi bi-three-dots"></i>More<i class="bi bi-chevron-down kx-more-caret"></i>
          </button>
          <ul class="kx-more-menu"></ul>
        </li>
      </ul>

      <div class="d-flex align-items-center kx-nav-actions gap-2">
        @auth
        {{-- Notification Bell --}}
        <div class="kx-notif-wrap" id="kxNotifWrap">
          <button class="kx-notif-btn" id="kxNotifBtn" title="Notifications" aria-label="Notifications">
            <i class="bi bi-bell-fill"></i>
            <span class="kx-notif-badge" id="kxNotifBadge" style="display:none">0</span>
          </button>
          <div class="kx-notif-dropdown" id="kxNotifDropdown">
            <div class="kx-notif-header">
              <span><i class="bi bi-bell me-1"></i>Notifications</span>
              <button class="kx-notif-markall" id="kxMarkAll" onclick="kxMarkAllRead()">Mark all read</button>
            </div>
            <div id="kxNotifStatus" class="visually-hidden" role="status" aria-live="polite"></div>
            <div class="kx-notif-list" id="kxNotifList">
              <div class="kx-notif-empty" id="kxNotifEmpty"><i class="bi bi-bell-slash"></i><br>No new notifications</div>
            </div>
            <div class="kx-notif-footer"><a href="{{ route('notifications.index') }}"><i class="bi bi-inbox"></i>View all notifications</a></div>
          </div>
        </div>
        <form method="POST" action="{{ route('logout') }}" class="d-inline m-0">
          @csrf
          <button type="submit" class="kx-btn-logout">
            <i class="bi bi-box-arrow-right"></i>Logout
          </button>
        </form>
        @else
        <a class="kx-btn-login" href="{{ route('login') }}">
          <i class="bi bi-box-arrow-in-right"></i>Login
        </a>
        <a class="kx-btn-register" href="{{ route('register') }}">
          <i class="bi bi-rocket-takeoff-fill"></i>Get Started
        </a>
        @endauth
        <script>window.KXThemeLabels = @json($siteThemeLabels ?? ['dark' => 'Dark', 'light' => 'Light', 'campaign' => 'KayXchange Flyer']); window.KXThemePalettes = @json($siteThemePalettes ?? []);</script>
        <button id="toggle-mode" class="kx-theme-btn" title="Change appearance theme" aria-label="Change appearance theme">
          <i class="bi bi-moon-stars-fill" id="mode-icon"></i>
        </button>
      </div>
    </div>
  </div>
</nav>

<script>
(function () {
    var nav = document.getElementById('kxMainNav');
    if (!nav) return;
    window.addEventListener('scroll', function () {
        nav.classList.toggle('kx-scrolled', window.scrollY > 20);
    }, { passive: true });

    // Priority+ navigation: links that don't fit move into the "More" menu.
    var ul   = nav.querySelector('.kx-links');
    var more = document.getElementById('kxMore');
    if (!ul || !more) return;
    var menu  = more.querySelector('.kx-more-menu');
    var btn   = more.querySelector('.kx-more-btn');
    var items = Array.prototype.filter.call(ul.children, function (li) { return li !== more; });
    var desktop = window.matchMedia('(min-width: 992px)');

    function overflowing() { return ul.scrollWidth > ul.clientWidth + 1; }

    function layout() {
        items.forEach(function (li) { ul.insertBefore(li, more); });
        more.classList.remove('has-items', 'open', 'kx-active');
        btn.setAttribute('aria-expanded', 'false');
        if (!desktop.matches || !overflowing()) return;

        more.classList.add('has-items');
        var i = items.length - 1;
        while (i >= 0 && overflowing()) {
            menu.insertBefore(items[i], menu.firstChild);
            i--;
        }
        if (menu.querySelector('.kx-active')) more.classList.add('kx-active');
    }

    function schedule() { layout(); }

    btn.addEventListener('click', function (e) {
        e.stopPropagation();
        var open = more.classList.toggle('open');
        btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
    document.addEventListener('click', function (e) {
        if (!more.contains(e.target)) { more.classList.remove('open'); btn.setAttribute('aria-expanded', 'false'); }
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') { more.classList.remove('open'); btn.setAttribute('aria-expanded', 'false'); }
    });

    layout();
    window.addEventListener('resize', schedule);
    window.addEventListener('load', schedule);
    if (desktop.addEventListener) desktop.addEventListener('change', schedule);
    if (document.fonts && document.fonts.ready) document.fonts.ready.then(schedule);
    if (window.ResizeObserver) new ResizeObserver(schedule).observe(nav.querySelector('.container'));
})();
</script>

@auth
<script>
(function() {
    const btn    = document.getElementById('kxNotifBtn');
    const drop   = document.getElementById('kxNotifDropdown');
    const badge  = document.getElementById('kxNotifBadge');
    const list   = document.getElementById('kxNotifList');
    const empty  = document.getElementById('kxNotifEmpty');
    const notificationDetailBase = @json(url('/notifications'));
    if (!btn) return;

    function timeAgo(dateStr) {
        const diff = Math.floor((Date.now() - new Date(dateStr)) / 1000);
        if (diff < 60) return diff + 's ago';
        if (diff < 3600) return Math.floor(diff/60) + 'm ago';
        if (diff < 86400) return Math.floor(diff/3600) + 'h ago';
        return Math.floor(diff/86400) + 'd ago';
    }
    function iconForType(type) {
        const map = {
            trade_approved:'bi-check-circle-fill', trade_rejected:'bi-x-circle-fill',
            trade_pending:'bi-clock-fill', kyc_approved:'bi-shield-check',
            kyc_rejected:'bi-shield-x', deposit:'bi-wallet2', withdrawal:'bi-cash-stack',
        };
        return map[type] || 'bi-bell-fill';
    }
    function colorForType(type) {
        if (type && type.includes('rejected')) return '#ef4444';
        if (type && type.includes('approved')) return '#00cc00';
        return '#60a5fa';
    }
    function safeInternalUrl(value) {
        if (!value || value === '#') return '#';
        try {
            const url = new URL(value, window.location.origin);
            return url.origin === window.location.origin ? url.pathname + url.search + url.hash : '#';
        } catch (_) { return '#'; }
    }
    function escapeNotificationText(value) {
        return String(value ?? '').replace(/[&<>"']/g, character => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[character]));
    }

    function renderNotifs(items) {
        if (!items.length) {
            list.innerHTML = '<div class="kx-notif-empty" id="kxNotifEmpty"><i class="bi bi-bell-slash"></i><br>No notifications yet</div>';
            return;
        }
        list.innerHTML = items.map(n => `
            <a href="${safeInternalUrl(n.data && n.data.url) !== '#' ? safeInternalUrl(n.data && n.data.url) : notificationDetailBase + '/' + encodeURIComponent(n.id)}" class="kx-notif-item ${n.is_read ? '' : 'unread'}" onclick="kxReadNotif(event,${n.id})">
                <i class="bi ${iconForType(n.type)} kx-notif-icon" style="color:${colorForType(n.type)}"></i>
                <div class="kx-notif-body">
                    <div class="kx-notif-title">${escapeNotificationText(n.title)}</div>
                    <div class="kx-notif-msg">${escapeNotificationText(n.message)}</div>
                    <div class="kx-notif-time">${timeAgo(n.created_at)}</div>
                </div>
                ${n.is_read ? '' : '<div class="kx-notif-dot"></div>'}
            </a>
        `).join('');
    }

    function fetchNotifs() {
        fetch('/notifications/api', { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(r => r.ok ? r.json() : null)
            .then(data => {
                if (!data) return;
                const unread = data.unread_count || 0;
                badge.textContent = unread > 99 ? '99+' : unread;
                badge.style.display = unread > 0 ? 'flex' : 'none';
                renderNotifs(data.notifications || []);
            })
            .catch(() => {});
    }

    window.kxReadNotif = function(e, id) {
        e.preventDefault();
        const target = safeInternalUrl(e.currentTarget?.getAttribute('href'));
        fetch('/notifications/'+id+'/mark-read', {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || '' }
        }).catch(() => {}).finally(() => {
            if (target !== '#') window.location.assign(target);
            else fetchNotifs();
        });
    };

    window.kxMarkAllRead = async function() {
        const button = document.getElementById('kxMarkAll');
        const status = document.getElementById('kxNotifStatus');
        if (!button || button.disabled) return;
        button.disabled = true;
        status.classList.remove('visually-hidden');
        status.textContent = 'Updating notifications…';
        try {
            const response = await fetch('/notifications/mark-all-read', {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || '' }
            });
            const result = await response.json();
            if (!response.ok || !result.success) throw new Error(result.message || 'Could not mark notifications as read. Try again.');
            status.textContent = result.updated_count ? 'All notifications marked as read.' : 'You are all caught up.';
            await fetchNotifs();
        } catch (error) {
            status.textContent = error.message || 'Could not mark notifications as read. Try again.';
            status.classList.add('text-danger');
        } finally {
            button.disabled = false;
        }
    };

    btn.addEventListener('click', function(e) {
        e.stopPropagation();
        const open = drop.classList.toggle('open');
        if (open) fetchNotifs();
    });
    document.addEventListener('click', function(e) {
        if (!document.getElementById('kxNotifWrap')?.contains(e.target)) {
            drop.classList.remove('open');
        }
    });

    fetchNotifs();
    setInterval(fetchNotifs, 30000);
})();
</script>
@endauth

@auth
<script>
window.kaybotSetLauncher = window.kaybotSetLauncher || function(mode){
    if(!['bottom','side','hidden'].includes(mode)) return;
    try{localStorage.setItem('kxKaybotLauncher',mode)}catch(_){ }
    document.body.setAttribute('data-kaybot-launcher',mode);
    var hasBottom=!!(document.getElementById('bnav-kaybot-wrap')||document.getElementById('kxMobileMoreKaybotAction'));
    document.body.classList.toggle('kx-kaybot-has-bottom-nav',hasBottom);
    document.body.classList.toggle('kx-kaybot-no-bottom-nav',!hasBottom);
    document.querySelectorAll('[data-kaybot-launcher-choice]').forEach(function(button){
        var selected=button.getAttribute('data-kaybot-launcher-choice')===mode;
        button.setAttribute('aria-pressed',selected?'true':'false');
        button.classList.toggle('active',selected);
    });
};
var savedLauncher='bottom';
try{savedLauncher=localStorage.getItem('kxKaybotLauncher')||'bottom'}catch(_){ }
window.kaybotSetLauncher(savedLauncher);
</script>
@endauth

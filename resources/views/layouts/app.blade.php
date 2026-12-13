<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <meta name="theme-color" content="#00cc00">
    <title>@if(!empty($managedPageCopy?->seo_title)){{ $managedPageCopy->seo_title }}@else @yield('title', config('app.name', 'KayXchange')) @endif</title>
    @if(!empty($managedPageCopy?->seo_description))<meta name="description" content="{{ $managedPageCopy->seo_description }}">@endif
    <link rel="icon" type="{{ $siteFaviconMime ?? 'image/png' }}" href="{{ $siteFaviconUrl ?? asset('Assests/favicon.png') }}">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="{{ asset('assets/vendor/bootstrap-icons/bootstrap-icons.css') }}" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
    *, *::before, *::after { box-sizing: border-box; }
    body { font-family: 'Poppins', sans-serif; background: #070d07; color: #e8f5e8; margin: 0; padding: 0; padding-bottom: 70px; }
    body.light-mode { background: #f4faf4; color: #0a1a0a; }
    .kx-navbar .navbar-nav { padding:0!important; margin:0!important; display:flex!important; list-style:none!important; flex-direction:column!important; align-items:flex-start!important; }
    @media(min-width:992px){ .kx-navbar .navbar-nav { flex-direction:row!important; align-items:center!important; } }
    .kx-navbar .nav-item { margin:0!important; }
    .kx-navbar a { text-decoration:none!important; }
    .kx-bottom-nav { display:none; position:fixed; bottom:0; left:0; right:0; height:calc(64px + env(safe-area-inset-bottom)); background:rgba(8,14,8,0.97); backdrop-filter:blur(20px); border-top:1px solid rgba(0,204,0,0.15); z-index:1050; padding:0 4px env(safe-area-inset-bottom); align-items:stretch; justify-content:space-around; }
    @media(max-width:991.98px){ .kx-bottom-nav{display:flex;} body{padding-bottom:calc(76px + env(safe-area-inset-bottom));} }
    .kx-bnav-item { flex:1; display:flex; flex-direction:column; align-items:center; justify-content:center; gap:3px; text-decoration:none!important; color:rgba(255,255,255,0.45); font-size:0.62rem; font-weight:500; padding:8px 4px; border-top:2px solid transparent; transition:all 0.2s ease; }
    .kx-bnav-item i { font-size:1.25rem; line-height:1; }
    .kx-bnav-item:hover,.kx-bnav-item.kx-bnav-active { color:#00cc00; }
    .kx-bnav-item.kx-bnav-active { border-top-color:#00cc00; }
    .kx-bnav-center { flex:1.2; position:relative; }
    .kx-bnav-center-btn { position:absolute; top:-18px; left:50%; transform:translateX(-50%); width:52px; height:52px; border-radius:50%; background:linear-gradient(135deg,#00cc00,#007a0c); box-shadow:0 4px 18px rgba(0,204,0,0.45); display:flex; align-items:center; justify-content:center; font-size:1.5rem; color:#fff; text-decoration:none!important; transition:all 0.22s ease; }
    .kx-bnav-center-btn:hover { transform:translateX(-50%) scale(1.08); color:#fff; }
    .kx-bnav-center-lbl { position:absolute; bottom:6px; left:50%; transform:translateX(-50%); font-size:0.6rem; color:rgba(255,255,255,0.4); white-space:nowrap; }
    </style>
    <link rel="stylesheet" href="{{ asset('css/mobile-app.css') }}?v=mobile-nav-more-20261213-v3">
    <link rel="stylesheet" href="{{ asset('css/kx-campaign-theme.css') }}?v=20261129-theme-tokens-v4">
    @include('components.loading-overlay-styles')
    @stack('styles')
</head>
<body>
    @include('components.navbar')
    @include('components.loading-overlay')
    @include('components.managed-page-copy')

    @auth
    <nav class="kx-bottom-nav" aria-label="Mobile navigation">
        <a href="{{ url('/dashboard') }}" class="kx-bnav-item @if(request()->is('dashboard')) kx-bnav-active @endif"><i class="bi bi-grid-1x2-fill"></i><span>Home</span></a>
        <a href="{{ url('/swap') }}" class="kx-bnav-item @if(request()->is('swap*')) kx-bnav-active @endif"><i class="bi bi-arrow-left-right"></i><span>Swap</span></a>
        <div class="kx-bnav-item kx-bnav-center">
            <a href="{{ Auth::user()->kyc_verified ? url('/buy') : url('/kyc') }}" class="kx-bnav-center-btn" title="Buy Crypto"><i class="bi bi-arrow-down-circle-fill"></i></a>
            <span class="kx-bnav-center-lbl">Buy</span>
        </div>
        <a href="{{ url('/sell') }}" class="kx-bnav-item @if(request()->is('sell*')) kx-bnav-active @endif" aria-label="Sell crypto"><span class="kx-bnav-sell-icon" aria-hidden="true"><i class="bi bi-currency-bitcoin"></i><i class="bi bi-arrow-up-right"></i></span><span>Sell</span></a>
        <div class="kx-bnav-more-wrap">
            <button id="kxMobileMoreButton" type="button" class="kx-bnav-item kx-bnav-more @if(request()->is('wallet*','settings*','support*','notifications*','deposits*','withdraw*','profile*')) kx-bnav-active @endif" aria-expanded="false" aria-controls="kxMobileMoreMenu"><i class="bi bi-three-dots"></i><span>More</span></button>
            <div id="kxMobileMoreMenu" class="kx-bnav-more-menu" role="menu" hidden>
                <a role="menuitem" href="{{ route('notifications.index') }}"><i class="bi bi-bell"></i><span>Notifications</span></a>
                @if(\App\Models\AdminSetting::getSetting('ai_chatbot_enabled', '1') !== '0')
                <button id="kxMobileMoreKaybotAction" type="button" class="kx-kaybot-bottom-menu-launch" role="menuitem" onclick="kaybotToggle()"><i class="bi bi-robot"></i><span>Open KayBot</span></button>
                @endif
                <a role="menuitem" href="{{ route('wallet.send') }}"><i class="bi bi-send"></i><span>Send crypto</span></a>
                <a role="menuitem" href="{{ route('wallet.index') }}"><i class="bi bi-wallet2"></i><span>Wallet overview</span></a>
                <a role="menuitem" href="{{ route('wallet.deposit') }}"><i class="bi bi-download"></i><span>Deposit</span></a>
                <a role="menuitem" href="{{ route('wallet.naira-activity') }}"><i class="bi bi-clock-history"></i><span>Naira activity</span></a>
                <a role="menuitem" href="{{ route('wallet.history') }}"><i class="bi bi-list-ul"></i><span>Full wallet history</span></a>
                <a role="menuitem" href="{{ route('settings.index') }}"><i class="bi bi-person-gear"></i><span>Account settings</span></a>
                <a role="menuitem" href="{{ route('support.cases.index') }}"><i class="bi bi-life-preserver"></i><span>Support</span></a>
            </div>
        </div>
    </nav>
    @endauth

    <div class="container-xl py-4">
        @yield('content')
    </div>

    @include('components.kx-footer')

    {{-- PWA install banner / widget --}}
    @include('components.pwa-install-banner')
    @include('components.android-app-prompt')

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    {{-- Service Worker registration --}}
    <script>
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', function () {
            navigator.serviceWorker.register('/sw.js', { scope: '/' })
                .catch(function (err) { console.warn('SW registration failed:', err); });
        });
    }
    </script>

    @stack('scripts')
    <script>
    (function(){
        function applyTheme(theme){theme=['dark','light','campaign'].indexOf(theme)>=0?theme:'dark';document.body.classList.toggle('light-mode',theme==='light');document.body.classList.toggle('kx-theme-campaign',theme==='campaign');document.body.setAttribute('data-bs-theme',theme==='dark'?'dark':'light');var icon=document.getElementById('mode-icon');if(icon)icon.className=theme==='light'?'bi bi-sun-fill':(theme==='campaign'?'bi bi-stars':'bi bi-moon-stars-fill');}
        applyTheme(localStorage.getItem('theme')||'dark');var button=document.getElementById('toggle-mode');if(button&&!button.dataset.themeBound){button.dataset.themeBound='1';button.addEventListener('click',function(){var current=localStorage.getItem('theme')||'dark';var next={dark:'light',light:'campaign',campaign:'dark'}[current]||'light';localStorage.setItem('theme',next);applyTheme(next);});}
    })();
    </script>
    <script>
    (function(){
        var button=document.getElementById('kxMobileMoreButton'),menu=document.getElementById('kxMobileMoreMenu');
        if(!button||!menu)return;
        function close(){button.setAttribute('aria-expanded','false');menu.hidden=true;}
        button.addEventListener('click',function(){var open=button.getAttribute('aria-expanded')==='true';button.setAttribute('aria-expanded',String(!open));menu.hidden=open;});
        document.addEventListener('click',function(event){if(!menu.hidden&&!menu.contains(event.target)&&!button.contains(event.target))close();});
        document.addEventListener('keydown',function(event){if(event.key==='Escape'&&!menu.hidden){close();button.focus();}});
        menu.addEventListener('click',function(event){if(event.target.closest('a,button'))close();});
    })();
    </script>
    @include('components.ai-chatbot-widget')
    <script src="{{ asset('js/kx-theme.js') }}?v=20261129-theme-tokens-v4"></script>
    @include('components.sound-effects')
</body>
</html>

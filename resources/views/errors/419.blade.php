<!doctype html>
<html lang="en" data-bs-theme="dark">
<head>
    <link rel="icon" type="{{ $siteFaviconMime ?? 'image/png' }}" href="{{ $siteFaviconUrl ?? asset('Assests/favicon.png') }}">
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>Session expired · KayXchange</title>
    <style>
        :root{color-scheme:dark;--bg:#07100b;--panel:#101b16;--line:rgba(255,255,255,.1);--text:#f3f8f4;--muted:#9aaca0;--green:#36d879}
        *{box-sizing:border-box}body{margin:0;min-height:100vh;display:grid;place-items:center;padding:22px;background:radial-gradient(ellipse at 50% 0,rgba(31,184,88,.13),transparent 42%),var(--bg);font-family:Inter,ui-sans-serif,system-ui,-apple-system,"Segoe UI",sans-serif;color:var(--text)}
        .card{width:min(100%,520px);padding:clamp(24px,6vw,42px);border:1px solid var(--line);border-radius:24px;background:linear-gradient(145deg,rgba(19,32,25,.98),rgba(13,22,18,.98));box-shadow:0 26px 80px rgba(0,0,0,.35);text-align:center}
        .brand{display:inline-flex;align-items:center;gap:10px;margin-bottom:32px;color:var(--text);text-decoration:none;font-weight:850;letter-spacing:-.03em}.brand img{width:38px;height:38px;object-fit:contain;border-radius:11px}.brand span span{color:var(--green)}
        .icon{width:68px;height:68px;margin:0 auto 20px;display:grid;place-items:center;border:1px solid rgba(54,216,121,.25);border-radius:22px;background:rgba(54,216,121,.09);color:#79eba3;font-size:1.65rem}
        h1{margin:0;font-size:clamp(1.65rem,6vw,2.15rem);letter-spacing:-.04em}p{margin:12px auto 0;max-width:390px;color:var(--muted);font-size:.96rem;line-height:1.65}
        .actions{display:flex;justify-content:center;gap:10px;flex-wrap:wrap;margin-top:28px}.button{min-height:46px;display:inline-flex;align-items:center;justify-content:center;padding:11px 18px;border-radius:12px;border:1px solid var(--line);background:rgba(255,255,255,.04);color:var(--text);text-decoration:none;font-weight:750;cursor:pointer}.button.primary{border-color:transparent;background:linear-gradient(120deg,#54e98a,#1abd5c);color:#06130a}.button:hover{filter:brightness(1.08)}.hint{margin-top:22px;font-size:.76rem;color:#7f9185}
        @media(max-width:480px){body{padding:14px}.card{border-radius:20px}.actions>*{width:100%}}
    </style>
<link rel="stylesheet" href="{{ asset('css/kx-campaign-theme.css') }}?v=20261129-theme-tokens-v4">
</head>
<body>
    <main class="card">
        <a class="brand" href="{{ url('/') }}" aria-label="KayXchange home">
            <img src="{{ asset('Assests/favicon.png') }}" alt="">
            <span>Kay<span>X</span>change</span>
        </a>
        <div class="icon" aria-hidden="true">↻</div>
        <h1>This page needs a refresh</h1>
        <p>Your session expired or the page was open for too long. Refresh the page, then submit your action again. Your action was not accepted.</p>
        <div class="actions">
            <button class="button primary" type="button" onclick="window.location.reload()">Refresh this page</button>
            <a class="button" href="{{ url('/') }}">Go to homepage</a>
        </div>
        <div class="hint">For your security, please review the form before resubmitting.</div>
    </main>
<script>window.KXThemePalettes = @json($siteThemePalettes ?? []);</script>
<script src="{{ asset('js/kx-theme.js') }}?v=20261129-theme-tokens-v4"></script>
</body>
</html>

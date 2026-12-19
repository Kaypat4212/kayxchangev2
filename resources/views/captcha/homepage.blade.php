<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>KayXchange · Continue</title>
    <link rel="icon" href="{{ $siteFaviconUrl ?? asset('Assests/favicon.png') }}" type="{{ $siteFaviconMime ?? 'image/png' }}">
    <style>
        *{box-sizing:border-box}body{margin:0;min-height:100vh;display:grid;place-items:center;padding:20px;background:radial-gradient(ellipse at 12% 0,rgba(0,204,0,.14),transparent 38%),#08110d;color:#eef7f0;font:15px/1.5 Inter,system-ui,-apple-system,Segoe UI,sans-serif}.verify{width:min(100%,420px);padding:clamp(23px,6vw,34px);border:1px solid rgba(255,255,255,.1);border-radius:24px;background:linear-gradient(145deg,#142019,#0b130e);box-shadow:0 24px 80px rgba(0,0,0,.4)}.brand{display:flex;align-items:center;gap:10px;margin-bottom:27px;font-weight:800}.brand-mark{display:grid;place-items:center;width:39px;height:39px;border:1px solid rgba(103,237,145,.24);border-radius:13px;background:rgba(60,214,111,.11)}.brand-mark img{width:28px;height:28px;object-fit:contain}.eyebrow{font-size:.68rem;color:#76e997;font-weight:800;letter-spacing:.14em;text-transform:uppercase}h1{margin:7px 0 8px;font-size:clamp(1.55rem,6vw,1.9rem);letter-spacing:-.04em;line-height:1.2}.intro{margin:0;color:#a9b9af;font-size:.9rem}.captcha-box{margin-top:23px;padding:16px;border:1px solid rgba(255,255,255,.09);border-radius:17px;background:rgba(255,255,255,.025)}.check-label{display:flex;align-items:center;gap:13px;min-height:56px;padding:12px 13px;border:1px solid rgba(255,255,255,.1);border-radius:13px;background:rgba(255,255,255,.035);cursor:pointer;color:#e8f2eb;font-weight:700}.check-label input{appearance:none;-webkit-appearance:none;width:24px;height:24px;flex:0 0 24px;margin:0;border:2px solid #91a99a;border-radius:50%;background:#0b140e;display:grid;place-items:center;cursor:pointer}.check-label input:checked{border-color:#5fe28b;background:#41cf70;box-shadow:0 0 0 4px rgba(65,207,112,.14)}.check-label input:checked:after{content:"✓";color:#07140b;font-size:15px;font-weight:950}.check-label input:focus-visible{outline:3px solid rgba(121,240,164,.55);outline-offset:3px}.submit{display:flex;align-items:center;justify-content:center;gap:9px;width:100%;min-height:50px;margin-top:16px;border:0;border-radius:13px;background:linear-gradient(110deg,#72ee98,#2dc466);color:#07140b;font-weight:850;cursor:pointer;box-shadow:0 9px 24px rgba(33,177,81,.15);transition:transform .16s,filter .16s}.submit:hover{transform:translateY(-1px);filter:brightness(1.04)}.submit:disabled{opacity:.5;cursor:not-allowed}.quiet-note{margin:12px 0 0;color:#9aaba0;font-size:.78rem}.error{margin:13px 0 0;padding:10px 12px;border-radius:9px;background:rgba(248,113,113,.1);color:#ffaaaa;font-size:.82rem}.captcha-foot{display:flex;justify-content:center;align-items:center;gap:7px;margin-top:17px;color:#788a7e;font-size:.68rem}.trap{position:fixed!important;left:-10000px!important;top:0!important;width:1px!important;height:1px!important;overflow:hidden!important;opacity:0!important;pointer-events:none!important}@media(prefers-reduced-motion:reduce){*,*:before,*:after{scroll-behavior:auto!important;transition:none!important}}
    </style>
</head>
<body>
<main class="verify">
    <div class="brand"><span class="brand-mark"><img src="{{ $siteFaviconUrl ?? asset('Assests/favicon.png') }}" alt=""></span><span>KayXchange</span></div>
    <div class="eyebrow">KayXchange</div>
    <h1>One quick check.</h1>
    @if(!empty($ipChanged))<p class="error" role="status">Your connection changed. Please continue once more.</p>@endif

    <form method="POST" action="{{ route('home.captcha.verify') }}" class="captcha-box">
        @csrf
        <input type="hidden" name="captcha_nonce" value="{{ $captchaNonce }}">
        <label class="trap" aria-hidden="true">Leave this field empty<input type="text" name="website" tabindex="-1" autocomplete="off"></label>
        <label class="check-label" for="humanCheck">
            <input id="humanCheck" type="checkbox" name="human_check" value="1" required>
            <span>I’m not a robot</span>
        </label>
        <button class="submit" type="submit" id="verifySubmit">Continue <span aria-hidden="true">→</span></button>
        <p class="quiet-note">A quick KayXchange security check.</p>
    </form>
    @error('captcha')<p class="error">We couldn’t verify that check. Please refresh and try again.</p>@enderror
    <div class="captcha-foot"><span aria-hidden="true">◆</span> Secure connection</div>
</main>
</body>
</html>

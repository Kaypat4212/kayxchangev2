<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <meta name="color-scheme" content="dark">
    <title>Security check · KayXchange</title>
    <link rel="icon" href="{{ $siteFaviconUrl ?? asset('Assests/favicon.png') }}" type="{{ $siteFaviconMime ?? 'image/png' }}">
    <style>
        :root {
            color-scheme: dark;
            font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            background: #07100c;
            color: #f3f7f3;
            font-synthesis: none;
            text-rendering: optimizeLegibility;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }
        * { box-sizing: border-box; }
        body {
            min-width: 320px;
            min-height: 100svh;
            margin: 0;
            display: grid;
            place-items: center;
            padding: 24px 16px;
            background:
                radial-gradient(ellipse at 50% -18%, rgba(71, 201, 113, .14), transparent 48%),
                linear-gradient(180deg, #0a1510 0%, #07100c 62%, #060c09 100%);
        }
        .shell { width: min(100%, 430px); }
        .card {
            position: relative;
            overflow: hidden;
            padding: clamp(25px, 7vw, 38px);
            border: 1px solid rgba(210, 236, 218, .12);
            border-radius: 26px;
            background: linear-gradient(155deg, rgba(20, 34, 25, .98), rgba(11, 20, 14, .98) 62%);
            box-shadow: 0 28px 90px rgba(0, 0, 0, .48), inset 0 1px rgba(255, 255, 255, .035);
        }
        .card::before {
            position: absolute;
            inset: 0 22% auto;
            height: 1px;
            background: linear-gradient(90deg, transparent, rgba(119, 234, 153, .45), transparent);
            content: "";
        }
        .brand { display: flex; align-items: center; gap: 11px; margin-bottom: 34px; }
        .brand-mark {
            width: 42px;
            height: 42px;
            display: grid;
            place-items: center;
            border: 1px solid rgba(105, 226, 143, .3);
            border-radius: 14px;
            background: rgba(53, 179, 94, .1);
            box-shadow: 0 5px 18px rgba(31, 132, 67, .1);
        }
        .brand-mark img { width: 29px; height: 29px; object-fit: contain; }
        .brand-name { font-size: .96rem; font-weight: 760; letter-spacing: -.025em; }
        .brand-caption { display: block; margin-top: 4px; color: #91a297; font-size: .72rem; letter-spacing: .01em; }
        .eyebrow { color: #78df99; font-size: .69rem; font-weight: 780; letter-spacing: .14em; text-transform: uppercase; }
        h1 { margin: 8px 0 9px; font-size: clamp(1.7rem, 7vw, 2.1rem); font-weight: 760; letter-spacing: -.055em; line-height: 1.12; }
        .intro { max-width: 34ch; margin: 0; color: #aab8ae; font-size: .93rem; line-height: 1.65; }
        .form-card { margin-top: 25px; padding: 12px; border: 1px solid rgba(234, 245, 236, .085); border-radius: 18px; background: rgba(3, 9, 5, .3); }
        .check-label {
            min-height: 76px;
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 13px 15px;
            border: 1px solid rgba(221, 240, 225, .12);
            border-radius: 13px;
            background: rgba(255, 255, 255, .025);
            color: #eef5ef;
            cursor: pointer;
            transition: border-color .18s ease, background .18s ease, transform .18s ease;
        }
        .check-label:hover { border-color: rgba(116, 225, 151, .35); background: rgba(89, 201, 122, .045); }
        .check-label:active { transform: scale(.992); }
        .captcha-control { position: relative; width: 44px; height: 44px; flex: 0 0 44px; }
        .captcha-control input { position: absolute; inset: 0; z-index: 2; width: 100%; height: 100%; margin: 0; opacity: 0; cursor: pointer; }
        .captcha-circle {
            position: absolute;
            inset: 0;
            display: grid;
            place-items: center;
            border: 1.5px solid #799083;
            border-radius: 50%;
            background: #0b1510;
            transition: border-color .2s ease, box-shadow .2s ease, transform .2s ease;
        }
        .captcha-circle img { width: 26px; height: 26px; object-fit: contain; transition: transform .24s ease, opacity .2s ease; }
        .captcha-circle::after {
            position: absolute;
            right: -3px;
            bottom: -3px;
            width: 19px;
            height: 19px;
            display: grid;
            place-items: center;
            border: 2px solid #101a13;
            border-radius: 50%;
            background: #63dd8c;
            color: #07110b;
            content: "✓";
            font-size: 12px;
            font-weight: 900;
            opacity: 0;
            transform: scale(.55);
            transition: opacity .18s ease, transform .18s ease;
        }
        .captcha-control input:checked + .captcha-circle { border-color: #65df8e; box-shadow: 0 0 0 4px rgba(74, 199, 112, .13), 0 0 22px rgba(64, 194, 106, .2); animation: confirm-pop .32s ease-out; }
        .captcha-control input:checked + .captcha-circle img { transform: scale(.88); opacity: .84; }
        .captcha-control input:checked + .captcha-circle::after { opacity: 1; transform: scale(1); }
        .captcha-control input:focus-visible + .captcha-circle { outline: 3px solid rgba(135, 235, 164, .72); outline-offset: 4px; }
        .check-copy { display: grid; gap: 3px; }
        .check-title { font-size: .91rem; font-weight: 700; }
        .check-detail { color: #91a197; font-size: .76rem; }
        .submit {
            width: 100%;
            min-height: 50px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            margin-top: 11px;
            border: 1px solid rgba(132, 240, 164, .26);
            border-radius: 13px;
            background: linear-gradient(110deg, #75e89a, #45ca73);
            color: #07120b;
            font: inherit;
            font-size: .9rem;
            font-weight: 780;
            cursor: pointer;
            box-shadow: 0 8px 22px rgba(34, 157, 76, .16);
            transition: transform .16s ease, filter .16s ease, box-shadow .16s ease;
        }
        .submit:hover { transform: translateY(-1px); filter: brightness(1.04); box-shadow: 0 11px 26px rgba(34, 157, 76, .22); }
        .submit:focus-visible { outline: 3px solid rgba(135, 235, 164, .72); outline-offset: 3px; }
        .submit:active { transform: translateY(0); }
        .error { margin: 13px 0 0; padding: 11px 13px; border: 1px solid rgba(255, 139, 139, .17); border-radius: 11px; background: rgba(177, 49, 49, .12); color: #ffc0b8; font-size: .82rem; }
        .footnote { display: flex; align-items: center; justify-content: center; gap: 8px; margin: 19px 0 0; color: #849489; font-size: .73rem; }
        .footnote svg { width: 14px; height: 14px; color: #7bdc99; }
        .trap { position: fixed !important; top: 0 !important; left: -10000px !important; width: 1px !important; height: 1px !important; overflow: hidden !important; opacity: 0 !important; pointer-events: none !important; }
        .visually-hidden { position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px; overflow: hidden; clip: rect(0, 0, 0, 0); white-space: nowrap; border: 0; }
        @keyframes confirm-pop { 50% { transform: scale(1.07); } }
        @media (max-width: 380px) { body { padding-inline: 12px; } .card { border-radius: 21px; } .brand { margin-bottom: 28px; } }
        @media (prefers-reduced-motion: reduce) { *, *::before, *::after { scroll-behavior: auto !important; animation-duration: .01ms !important; animation-iteration-count: 1 !important; transition-duration: .01ms !important; } }
    </style>
</head>
<body>
<main class="shell">
    <section class="card" aria-labelledby="captcha-title">
        <div class="brand">
            <span class="brand-mark"><img src="{{ $siteFaviconUrl ?? asset('Assests/favicon.png') }}" alt=""></span>
            <span><span class="brand-name">KayXchange</span><span class="brand-caption">Digital assets, made simple</span></span>
        </div>

        <div class="eyebrow">Secure access</div>
        <h1 id="captcha-title">Quick security check</h1>
        <p class="intro">Confirm you’re here to continue to KayXchange.</p>

        @if(!empty($ipChanged))
            <p class="error" role="status">Your connection changed. Please complete the check again.</p>
        @endif

        <form method="POST" action="{{ route('home.captcha.verify', [], false) }}" class="form-card">
            @csrf
            <input type="hidden" name="captcha_nonce" value="{{ $captchaNonce }}">
            <input type="hidden" name="interaction_proof" id="interactionProof" value="">
            <label class="trap" aria-hidden="true">Leave this field empty<input type="text" name="website" tabindex="-1" autocomplete="off"></label>

            <label class="check-label" for="humanCheck">
                <span class="captcha-control">
                    <input id="humanCheck" type="checkbox" name="human_check" value="1" required aria-describedby="check-detail">
                    <span class="captcha-circle"><img src="{{ $siteFaviconUrl ?? asset('Assests/favicon.png') }}" alt=""><span class="visually-hidden">KayXchange security check</span></span>
                </span>
                <span class="check-copy">
                    <span class="check-title">I’m not a robot</span>
                    <span class="check-detail" id="check-detail">Tap the circle to confirm</span>
                </span>
            </label>

            <button class="submit" type="submit">Continue <span aria-hidden="true">→</span></button>
        </form>

        @error('captcha')
            <p class="error" role="alert">We couldn’t verify that check. Please refresh and try again.</p>
        @enderror

        <p class="footnote">
            <svg viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="M5.5 8V6a4.5 4.5 0 0 1 9 0v2m-9 0h9.2c.72 0 1.3.58 1.3 1.3v6.4c0 .72-.58 1.3-1.3 1.3H5.3c-.72 0-1.3-.58-1.3-1.3V9.3C4 8.58 4.58 8 5.3 8h.2Z" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/><circle cx="10" cy="12" r="1" fill="currentColor"/></svg>
            Private check · no external CAPTCHA service
        </p>
    </section>
</main>
<script>
(() => {
    const checkbox = document.getElementById('humanCheck');
    const proof = document.getElementById('interactionProof');
    const nonce = @json($captchaNonce);
    checkbox?.addEventListener('change', () => {
        proof.value = checkbox.checked ? nonce : '';
    });
})();
</script>
</body>
</html>

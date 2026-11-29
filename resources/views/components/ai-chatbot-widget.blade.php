{{-- AI Trading Chatbot Widget --}}
{{-- Always rendered so kaybotToggle() is always defined for the mobile FAB --}}
@php
    // Use !== '0' so null (DB key missing / APP_KEY mismatch) still defaults to enabled
    $kaybotEnabled = \App\Models\AdminSetting::getSetting('ai_chatbot_enabled', '1') !== '0';
    // Don't gate on key at widget level — the controller returns a friendly message if key is missing
    $kaybotReady   = $kaybotEnabled;
@endphp
@php
try { $kaybotChatUrl = route('ai.chat'); } catch (\Throwable $e) { $kaybotChatUrl = url('/ai-chat'); }
@endphp
<style>
#kaybot-wrap{position:fixed;bottom:24px;right:24px;z-index:9999;font-family:'Inter',sans-serif;}
#kaybot-toggle{width:54px;height:54px;border-radius:50%;background:linear-gradient(135deg,#00cc00,#009900);border:none;cursor:pointer;display:flex;align-items:center;justify-content:center;box-shadow:0 4px 20px rgba(0,204,0,.45);transition:transform .2s;}
#kaybot-toggle:hover{transform:scale(1.08);}
#kaybot-toggle svg{width:26px;height:26px;fill:#fff;}
#kaybot-box{display:none;flex-direction:column;width:340px;height:480px;background:#0d1117;border:1px solid rgba(0,204,0,.2);border-radius:16px;overflow:hidden;box-shadow:0 8px 40px rgba(0,0,0,.7);margin-bottom:12px;}
#kaybot-box.open{display:flex;}
#kaybot-header{background:linear-gradient(135deg,#0a1f0a,#0a1628);padding:.75rem 1rem;display:flex;align-items:center;gap:.65rem;border-bottom:1px solid rgba(255,255,255,.07);}
#kaybot-header .avatar{width:34px;height:34px;border-radius:50%;background:linear-gradient(135deg,#00cc00,#009900);display:flex;align-items:center;justify-content:center;font-size:1.1rem;flex-shrink:0;}
#kaybot-header .meta h6{margin:0;font-size:.875rem;color:#fff;font-weight:700;}
#kaybot-header .meta p{margin:0;font-size:.7rem;color:#4ade80;}
#kaybot-close{margin-left:auto;background:none;border:none;color:#7a8599;cursor:pointer;font-size:1.1rem;padding:.2rem;}
#kaybot-close:hover{color:#fff;}
#kaybot-msgs{flex:1;overflow-y:auto;padding:.75rem 1rem;display:flex;flex-direction:column;gap:.6rem;scroll-behavior:smooth;}
#kaybot-msgs::-webkit-scrollbar{width:4px;}
#kaybot-msgs::-webkit-scrollbar-thumb{background:rgba(0,204,0,.25);border-radius:4px;}
.kb-msg{max-width:82%;padding:.55rem .8rem;border-radius:14px;font-size:.82rem;line-height:1.5;white-space:pre-wrap;}
.kb-msg.user{align-self:flex-end;background:linear-gradient(135deg,#00aa00,#007700);color:#fff;border-bottom-right-radius:4px;}
.kb-msg.bot{align-self:flex-start;background:#1e2535;color:#e4e8f0;border-bottom-left-radius:4px;}
.kb-msg.typing{color:#7a8599;font-style:italic;}
.kb-quick{display:flex;flex-wrap:wrap;gap:.35rem;padding:.5rem 1rem;border-top:1px solid rgba(255,255,255,.06);}
.kb-quick button{font-size:.72rem;padding:.25rem .65rem;border-radius:12px;background:rgba(0,204,0,.1);border:1px solid rgba(0,204,0,.2);color:#4ade80;cursor:pointer;}
.kb-quick button:hover{background:rgba(0,204,0,.2);}
.kb-inline-qr{display:flex;flex-wrap:wrap;gap:.3rem;margin-top:.6rem;}
.kb-inline-qr button{font-size:.72rem;padding:.28rem .7rem;border-radius:12px;background:rgba(0,204,0,.12);border:1px solid rgba(0,204,0,.25);color:#4ade80;cursor:pointer;transition:background .15s;}
.kb-inline-qr button:hover{background:rgba(0,204,0,.25);}
.kb-msg.bot a{color:#4ade80;text-decoration:underline;}
.kb-msg.bot code{background:rgba(255,255,255,.08);padding:.1rem .35rem;border-radius:4px;font-size:.78rem;}
#kaybot-input-area{display:flex;padding:.65rem .75rem;gap:.5rem;border-top:1px solid rgba(255,255,255,.07);background:#0a0e17;}
#kaybot-input{flex:1;background:rgba(255,255,255,.06);border:1px solid rgba(255,255,255,.1);border-radius:10px;color:#e4e8f0;padding:.5rem .75rem;font-size:.82rem;resize:none;outline:none;height:38px;}
#kaybot-input:focus{border-color:rgba(0,204,0,.4);}
#kaybot-send{width:38px;height:38px;background:var(--kx-green,#00cc00);border:none;border-radius:10px;cursor:pointer;display:flex;align-items:center;justify-content:center;flex-shrink:0;}
#kaybot-send:hover{background:#009900;}
#kaybot-send svg{width:16px;height:16px;fill:#081108;}
.kb-badge{position:absolute;top:-4px;right:-4px;width:18px;height:18px;background:#ef4444;border-radius:50%;font-size:.62rem;color:#fff;display:flex;align-items:center;justify-content:center;display:none;}
.kb-proof-btn{display:block;margin-top:.6rem;padding:.45rem .9rem;background:linear-gradient(135deg,#00cc00,#009900);color:#fff !important;font-size:.78rem;font-weight:700;border-radius:10px;text-align:center;text-decoration:none !important;transition:opacity .15s;}
.kb-proof-btn:hover{opacity:.88;}
.kb-payment-card{width:min(100%,245px);margin-top:.65rem;padding:.65rem;background:rgba(0,0,0,.18);border:1px solid rgba(74,222,128,.2);border-radius:12px;}
.kb-payment-card .kb-payment-label{font-size:.68rem;color:#9ca3af;margin-bottom:.3rem;}
.kb-payment-qr{display:grid;place-items:center;width:150px;height:150px;margin:.4rem auto;background:#fff;border-radius:9px;padding:6px;}
.kb-payment-qr img{width:138px;height:138px;object-fit:contain;}
.kb-payment-address{font-family:monospace;font-size:.68rem;line-height:1.4;word-break:break-all;color:#e4e8f0;margin:.45rem 0;}
.kb-copy-address{width:100%;border:1px solid rgba(74,222,128,.3);border-radius:8px;padding:.4rem;background:rgba(0,204,0,.1);color:#4ade80;font-size:.72rem;cursor:pointer;}
body.light-mode .kb-proof-btn{background:linear-gradient(135deg,#009900,#007700);}

/* ── Light mode overrides ─────────────────────────────────────────── */
body.light-mode #kaybot-box{background:#ffffff;border-color:rgba(0,150,0,.25);box-shadow:0 8px 40px rgba(0,0,0,.18);}
body.light-mode #kaybot-header{background:linear-gradient(135deg,#f0fff0,#e8f4f8);border-bottom-color:rgba(0,0,0,.08);}
body.light-mode #kaybot-header .meta h6{color:#111;}
body.light-mode #kaybot-header .meta p{color:#007a0c;}
body.light-mode #kaybot-close{color:#555;}
body.light-mode #kaybot-close:hover{color:#000;}
body.light-mode #kaybot-msgs{background:#f8f9fa;color:#111111;}
body.light-mode #kaybot-msgs::-webkit-scrollbar-thumb{background:rgba(0,150,0,.2);}
body.light-mode .kb-msg.bot{background:#e8e8e8;color:#111111 !important;}
body.light-mode .kb-msg.bot *{color:#111111 !important;}
body.light-mode .kb-msg.typing{color:#555 !important;}
body.light-mode .kb-quick{border-top-color:rgba(0,0,0,.08);}
body.light-mode .kb-quick button{background:rgba(0,150,0,.08);border-color:rgba(0,150,0,.25);color:#007a0c;}
body.light-mode .kb-quick button:hover{background:rgba(0,150,0,.18);}
body.light-mode .kb-inline-qr button{background:rgba(0,150,0,.08);border-color:rgba(0,150,0,.25);color:#007a0c;}
body.light-mode .kb-inline-qr button:hover{background:rgba(0,150,0,.18);}
body.light-mode .kb-msg.bot a{color:#007a0c;}
body.light-mode .kb-msg.bot code{background:rgba(0,0,0,.07);}
body.light-mode #kaybot-input-area{background:#f0f0f0;border-top-color:rgba(0,0,0,.08);}
body.light-mode #kaybot-input{background:#ffffff;border-color:rgba(0,0,0,.15);color:#111111;}
body.light-mode #kaybot-input::placeholder{color:#888;}
body.light-mode #kaybot-input:focus{border-color:rgba(0,150,0,.45);}

/* KayXchange flyer theme: render KayBot as a bright, high-contrast panel. */
body.kx-theme-campaign #kaybot-box{background:#f8fcf8!important;border-color:#b9d8c1!important;color:#203328!important;box-shadow:0 16px 50px rgba(20,55,30,.24)!important}
body.kx-theme-campaign #kaybot-header{background:linear-gradient(135deg,#e8f6fa,#eaf5e6)!important;border-bottom-color:#d5e5d8!important}
body.kx-theme-campaign #kaybot-header .meta h6{color:#173421!important}
body.kx-theme-campaign #kaybot-header .meta p{color:#176b32!important}
body.kx-theme-campaign #kaybot-close{color:#52645a!important}
body.kx-theme-campaign #kaybot-close:hover{color:#102319!important}
body.kx-theme-campaign #kaybot-msgs{background:#f7fbf8!important;color:#203328!important}
body.kx-theme-campaign .kb-msg.bot{background:#e8f2ea!important;color:#203328!important}
body.kx-theme-campaign .kb-msg.bot :where(strong,em,code){color:#203328!important}
body.kx-theme-campaign .kb-msg.typing{color:#53645a!important}
body.kx-theme-campaign .kb-msg.user{background:linear-gradient(135deg,#178c3c,#126d30)!important;color:#fff!important}
body.kx-theme-campaign .kb-quick,body.kx-theme-campaign #kaybot-input-area{background:#f0f7f1!important;border-color:#d5e5d8!important}
body.kx-theme-campaign .kb-quick button,body.kx-theme-campaign .kb-inline-qr button{background:#e4f4e7!important;border-color:#b9d8c1!important;color:#176b32!important}
body.kx-theme-campaign .kb-quick button:hover,body.kx-theme-campaign .kb-inline-qr button:hover{background:#d4edd9!important}
body.kx-theme-campaign .kb-msg.bot a{color:#176b32!important}
body.kx-theme-campaign .kb-msg.bot code{background:rgba(32,51,40,.09)!important}
body.kx-theme-campaign #kaybot-input{background:#fff!important;border-color:#c5d8c9!important;color:#203328!important}
body.kx-theme-campaign #kaybot-input::placeholder{color:#66776b!important}
body.kx-theme-campaign .kb-payment-card{background:#eef7f0!important;border-color:#c5ddca!important}
body.kx-theme-campaign .kb-payment-card .kb-payment-label{color:#53645a!important}
body.kx-theme-campaign .kb-payment-address{color:#203328!important}
body.kx-theme-campaign .kb-copy-address{background:#e4f4e7!important;color:#176b32!important;border-color:#b9d8c1!important}
body.kx-theme-campaign .kb-proof-btn{background:linear-gradient(135deg,#16833a,#11652d)!important;color:#fff!important}

/* One saved launcher preference controls the dashboard FAB and the floating chat button. */
body[data-kaybot-launcher="bottom"].kx-kaybot-has-bottom-nav #kaybot-toggle{display:none!important}
body[data-kaybot-launcher="side"] #bnav-kaybot-wrap,
body[data-kaybot-launcher="side"] .kx-kaybot-bottom-menu-launch{display:none!important}
body[data-kaybot-launcher="side"] .kx-kaybot-menu-launch{display:none!important}
body[data-kaybot-launcher="hidden"] #bnav-kaybot-wrap,
body[data-kaybot-launcher="hidden"] .kx-kaybot-bottom-menu-launch,
body[data-kaybot-launcher="hidden"] #kaybot-toggle,
body[data-kaybot-launcher="hidden"] .kx-kaybot-menu-launch{display:none!important}
@media(max-width:991.98px){body[data-kaybot-launcher="bottom"] .kx-kaybot-menu-launch{display:none!important}}
body.kx-kaybot-no-bottom-nav[data-kaybot-launcher="bottom"] #kaybot-toggle{display:flex!important}
@media(max-width:991.98px){body[data-kaybot-launcher="side"] #kaybot-wrap{right:16px;bottom:calc(78px + env(safe-area-inset-bottom))}}
@media(max-width:991.98px){body[data-kaybot-launcher="bottom"] #kaybot-wrap{bottom:calc(76px + env(safe-area-inset-bottom))}}
@media(max-width:380px){body[data-kaybot-launcher="side"] #kaybot-wrap{right:12px;bottom:calc(74px + env(safe-area-inset-bottom))}#kaybot-box{width:min(340px,calc(100vw - 24px));height:min(480px,calc(100svh - 170px))}}
</style>

<div id="kaybot-wrap">
    <div id="kaybot-box">
        <div id="kaybot-header">
            <div class="avatar">🤖</div>
            <div class="meta">
                <h6>KayBot</h6>
                <p>● Online — Trading Assistant</p>
            </div>
            <button id="kaybot-close" onclick="kaybotToggle()" title="Close">✕</button>
        </div>

        <div id="kaybot-msgs">
            <div class="kb-msg bot">👋 Hi{{ auth()->check() ? ' ' . auth()->user()->name : '' }}! I'm <strong>KayBot</strong>, your KayXchange trading assistant.<br><br>What would you like to do today?</div>
        </div>

        @if($kaybotReady)
        <div class="kb-quick" id="kaybot-static-qr">
            <button onclick="kaybotAsk('Buy crypto')">🛒 Buy crypto</button>
            <button onclick="kaybotAsk('Sell crypto')">💰 Sell crypto</button>
            <button onclick="kaybotAsk('Buy a gift card')">🎁 Buy gift card</button>
            <button onclick="kaybotAsk('Sell a gift card')">💳 Sell gift card</button>
            <button onclick="kaybotAsk('What are the current rates?')">📊 Rates</button>
            <button onclick="kaybotAsk('How long does a trade take?')">⏱ Trade time</button>
            <button onclick="kaybotAsk('Contact support')">🎧 Support</button>
        </div>
        @endif

        <div id="kaybot-input-area">
            <textarea id="kaybot-input" placeholder="{{ $kaybotReady ? 'Ask anything about trading…' : 'Coming soon…' }}" rows="1" {{ $kaybotReady ? '' : 'disabled' }} onkeydown="if(event.key==='Enter'&&!event.shiftKey){event.preventDefault();kaybotSend();}"></textarea>
            <button id="kaybot-send" onclick="kaybotSend()" {{ $kaybotReady ? '' : 'disabled' }}>
                <svg viewBox="0 0 24 24"><path d="M2 21l21-9L2 3v7l15 2-15 2z"/></svg>
            </button>
        </div>
    </div>

    <div style="position:relative;display:inline-block;">
        <button id="kaybot-toggle" onclick="kaybotToggle()" title="Chat with KayBot">
            <svg viewBox="0 0 24 24"><path d="M20 2H4c-1.1 0-2 .9-2 2v18l4-4h14c1.1 0 2-.9 2-2V4c0-1.1-.9-2-2-2z"/></svg>
        </button>
        <span class="kb-badge" id="kb-badge">1</span>
    </div>
</div>

<script>
let kaybotOpen = false;
let kaybotBusy = false;
let kaybotSensitiveNext = false;

function kaybotApplyLauncher(mode) {
    mode = ['bottom', 'side', 'hidden'].includes(mode) ? mode : 'bottom';
    const body = document.body;
    body.setAttribute('data-kaybot-launcher', mode);
    const hasBottomLauncher = !!(document.getElementById('bnav-kaybot-wrap') || document.getElementById('kxMobileMoreKaybotAction'));
    body.classList.toggle('kx-kaybot-has-bottom-nav', hasBottomLauncher);
    body.classList.toggle('kx-kaybot-no-bottom-nav', !hasBottomLauncher);
    document.querySelectorAll('[data-kaybot-launcher-choice]').forEach(button => {
        const selected = button.dataset.kaybotLauncherChoice === mode;
        button.setAttribute('aria-pressed', selected ? 'true' : 'false');
        button.classList.toggle('active', selected);
    });
}

function kaybotSetLauncher(mode) {
    if (!['bottom', 'side', 'hidden'].includes(mode)) return;
    try { localStorage.setItem('kxKaybotLauncher', mode); } catch (_) {}
    kaybotApplyLauncher(mode);
}

try { kaybotApplyLauncher(localStorage.getItem('kxKaybotLauncher') || 'bottom'); }
catch (_) { kaybotApplyLauncher('bottom'); }

function kaybotToggle() {
    kaybotOpen = !kaybotOpen;
    const box = document.getElementById('kaybot-box');
    if (kaybotOpen) {
        box.classList.add('open');
        document.getElementById('kb-badge').style.display = 'none';
        document.getElementById('kaybot-input').focus();
    } else {
        box.classList.remove('open');
    }
}

function kaybotAsk(text) {
    document.getElementById('kaybot-input').value = text;
    kaybotSend();
}

function kaybotRenderText(text) {
    // 1. Escape HTML to prevent XSS (bot text only)
    let s = text
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;');
    // 2. Bold: **text**
    s = s.replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>');
    // 3. Inline code: `text`
    s = s.replace(/`([^`\n]+)`/g, '<code>$1</code>');
    // 4. Markdown link: [label](url)  — unescape &amp; inside URLs so they stay valid
    s = s.replace(/\[([^\]]+)\]\(([^)]+)\)/g, (_, label, url) => {
        const cleanUrl = url.replace(/&amp;/g, '&');
        return `<a href="${cleanUrl}" target="_blank" rel="noopener noreferrer">${label}</a>`;
    });
    // 5. Italic: _text_ (not preceded/followed by a word char)
    s = s.replace(/(^|[^a-zA-Z0-9])_([^_\n]+)_([^a-zA-Z0-9]|$)/g, '$1<em>$2</em>$3');
    // 6. Newlines → <br>
    s = s.replace(/\n/g, '<br>');
    return s;
}

async function kaybotSend() {
    if (kaybotBusy) return;
    const input = document.getElementById('kaybot-input');
    const msg   = input.value.trim();
    if (!msg) return;

    @if(!$kaybotReady)
    return;
    @endif

    // Hide static quick buttons on first user message
    const staticQr = document.getElementById('kaybot-static-qr');
    if (staticQr) staticQr.style.display = 'none';

    input.value = '';
    kaybotBusy  = true;
    const hideThisInput = kaybotSensitiveNext;
    kaybotSensitiveNext = false;
    const userBubble = kaybotAppend('user', hideThisInput ? '••••••••••' : msg);
    const typing = kaybotAppend('bot', '…', true);

    try {
        const r = await fetch('{{ $kaybotChatUrl }}', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
            body: JSON.stringify({ message: msg })
        });
        if (r.status === 419) { typing.remove(); kaybotAppend('bot', '⚠️ Session expired. Please refresh the page.'); kaybotBusy = false; return; }
        if (r.status === 401 || r.status === 403) { typing.remove(); kaybotAppend('bot', '⚠️ Please log in to use KayBot.'); kaybotBusy = false; return; }
        const text = await r.text();
        let data;
        try { data = JSON.parse(text); } catch { typing.remove(); kaybotAppend('bot', 'Sorry, something went wrong. Please try again.'); kaybotBusy = false; return; }
        typing.remove();
        if (data.sensitive_input === true) userBubble.remove();
        kaybotSensitiveNext = data.sensitive_input_next === true;
        kaybotAppend('bot', data.reply ?? 'Sorry, something went wrong.', false, data.quick_replies ?? [], data.payment_url ?? null, data.payment_action ?? null, data.payment_details ?? null);
    } catch (e) {
        typing.remove();
        kaybotAppend('bot', '⚠️ Could not reach KayBot. Check your connection and try again.');
    }
    kaybotBusy = false;
}

function kaybotAppend(role, text, isTyping = false, quickReplies = [], paymentUrl = null, paymentAction = null, paymentDetails = null) {
    const msgs = document.getElementById('kaybot-msgs');
    const el   = document.createElement('div');
    el.className = 'kb-msg ' + role + (isTyping ? ' typing' : '');
    if (role === 'bot' && !isTyping) {
        el.innerHTML = kaybotRenderText(text);
        // Prominent proof upload button (shown above quick replies)
        if (paymentUrl) {
            const proofBtn = document.createElement('a');
            proofBtn.href      = paymentUrl;
            proofBtn.target    = '_blank';
            proofBtn.rel       = 'noopener noreferrer';
            proofBtn.className = 'kb-proof-btn';
            proofBtn.textContent = paymentAction || '📤 Continue payment & upload proof';
            el.appendChild(proofBtn);
        }
        if (paymentDetails && paymentDetails.address) {
            const card = document.createElement('div');
            card.className = 'kb-payment-card';
            const label = document.createElement('div');
            label.className = 'kb-payment-label';
            label.textContent = `Scan to copy ${paymentDetails.asset || 'crypto'} address · ${paymentDetails.network || 'network'}`;
            const qrWrap = document.createElement('div');
            qrWrap.className = 'kb-payment-qr';
            const qr = document.createElement('img');
            qr.alt = `QR code for ${paymentDetails.asset || 'crypto'} receiving address`;
            qr.loading = 'lazy';
            qr.referrerPolicy = 'no-referrer';
            qr.src = `https://api.qrserver.com/v1/create-qr-code/?size=240x240&margin=4&data=${encodeURIComponent(paymentDetails.address)}`;
            qr.onerror = () => { qrWrap.textContent = 'QR unavailable — use Copy address below.'; qrWrap.style.cssText = 'width:auto;height:auto;min-height:70px;padding:10px;text-align:center;color:#725b1c;background:#fff8dc;font-size:.7rem'; };
            qrWrap.appendChild(qr);
            const address = document.createElement('div');
            address.className = 'kb-payment-address';
            address.textContent = paymentDetails.address;
            const copy = document.createElement('button');
            copy.type = 'button';
            copy.className = 'kb-copy-address';
            copy.textContent = 'Copy wallet address';
            copy.onclick = async () => {
                try {
                    await navigator.clipboard.writeText(paymentDetails.address);
                    copy.textContent = 'Copied';
                    setTimeout(() => copy.textContent = 'Copy wallet address', 1800);
                } catch (_) {
                    copy.textContent = 'Select and copy the address above';
                }
            };
            card.append(label, qrWrap, address, copy);
            el.appendChild(card);
        }
        if (quickReplies && quickReplies.length) {
            const qrDiv = document.createElement('div');
            qrDiv.className = 'kb-inline-qr';
            quickReplies.forEach(qr => {
                const btn = document.createElement('button');
                btn.textContent = qr;
                btn.onclick = () => { qrDiv.remove(); kaybotAsk(qr); };
                qrDiv.appendChild(btn);
            });
            el.appendChild(qrDiv);
        }
    } else {
        el.textContent = text;
    }
    msgs.appendChild(el);
    msgs.scrollTop = msgs.scrollHeight;
    return el;
}

// Show badge when widget is closed after 3s
setTimeout(() => {
    if (!kaybotOpen) document.getElementById('kb-badge').style.display = 'flex';
}, 3000);
</script>

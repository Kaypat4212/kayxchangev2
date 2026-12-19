@extends('layout')

@section('title', 'Settings')

@push('styles')
<style>
:root{
    --kx-green:#00cc00;--kx-green-dim:rgba(0,204,0,0.10);--kx-green-glow:rgba(0,204,0,0.22);
    --kx-dark:#0d1117;--kx-card:#161b27;--kx-card2:#1e2535;
    --kx-border:rgba(255,255,255,0.07);--kx-text:#e4e8f0;--kx-muted:#7a8599;
}
body{ background:var(--kx-dark); color:var(--kx-text); }

/* Hero */
.st-hero{
    background:linear-gradient(135deg,#0a1628 0%,#10211a 100%);
    border-bottom:1px solid var(--kx-border);
    padding:2rem 1rem 1.5rem; text-align:center; margin-bottom:2rem;
    position:relative; overflow:hidden;
}
.st-hero::before{
    content:''; position:absolute; top:-60px; right:-60px;
    width:200px; height:200px;
    background:radial-gradient(circle,var(--kx-green-glow),transparent 70%);
    pointer-events:none;
}
.st-hero-icon{
    width:56px; height:56px; border-radius:50%;
    background:var(--kx-green-dim); border:1px solid rgba(0,204,0,0.22);
    display:flex; align-items:center; justify-content:center;
    font-size:1.5rem; color:var(--kx-green); margin:0 auto .9rem;
}
.st-hero h1{ font-size:1.4rem; font-weight:700; color:#fff; margin:0 0 .3rem; }
.st-hero p{ color:var(--kx-muted); font-size:.84rem; margin:0; }

/* Layout */
.st-wrap{ max-width:760px; margin:0 auto; padding:0 1rem 3rem; }

/* Section label */
.st-section-label{
    font-size:.72rem; font-weight:700; color:var(--kx-muted);
    text-transform:uppercase; letter-spacing:.08em;
    margin-bottom:.75rem; padding-left:.25rem;
}

/* Setting row card */
.st-row{
    display:flex; align-items:center; gap:1rem;
    background:var(--kx-card); border:1px solid var(--kx-border);
    border-radius:14px; padding:1.1rem 1.25rem; margin-bottom:.75rem;
    text-decoration:none; color:var(--kx-text);
    transition:border-color .2s, box-shadow .2s, transform .2s;
}
.st-row:hover{
    border-color:rgba(0,204,0,.25); color:var(--kx-text);
    box-shadow:0 4px 20px rgba(0,0,0,.3); transform:translateY(-1px);
}
.st-row-icon{
    width:46px; height:46px; border-radius:12px;
    display:flex; align-items:center; justify-content:center;
    font-size:1.25rem; flex-shrink:0;
}
.st-row-icon.green  { background:rgba(0,204,0,.10); color:var(--kx-green); }
.st-row-icon.blue   { background:rgba(56,189,248,.10); color:#38bdf8; }
.st-row-icon.purple { background:rgba(168,85,247,.10); color:#a855f7; }
.st-row-icon.amber  { background:rgba(251,191,36,.10); color:#fbbf24; }
.st-row-icon.red    { background:rgba(239,68,68,.10); color:#ef4444; }
.st-row-body{ flex:1; min-width:0; }
.st-row-title{ font-size:.92rem; font-weight:600; color:#fff; margin-bottom:.15rem; }
.st-row-sub{ font-size:.78rem; color:var(--kx-muted); }
.st-row-arrow{ color:var(--kx-muted); font-size:1rem; flex-shrink:0; transition:transform .2s; }
.st-row:hover .st-row-arrow{ transform:translateX(3px); color:var(--kx-green); }

/* Profile info card */
.st-profile{
    background:var(--kx-card); border:1px solid var(--kx-border);
    border-radius:16px; padding:1.5rem; margin-bottom:1.75rem;
    display:flex; align-items:center; gap:1.25rem;
}
.st-avatar{
    width:60px; height:60px; border-radius:50%;
    background:var(--kx-green-dim); border:2px solid rgba(0,204,0,.2);
    display:flex; align-items:center; justify-content:center;
    font-size:1.5rem; font-weight:700; color:var(--kx-green); flex-shrink:0;
    text-transform:uppercase;
}
.st-profile-name{ font-size:1.05rem; font-weight:700; color:#fff; margin-bottom:.15rem; }
.st-profile-email{ font-size:.82rem; color:var(--kx-muted); }
.st-badge{
    display:inline-flex; align-items:center; gap:.35rem;
    padding:.2rem .65rem; border-radius:99px; font-size:.72rem; font-weight:600;
    margin-top:.4rem;
}
.st-badge.verified { background:rgba(0,204,0,.1); color:var(--kx-green); border:1px solid rgba(0,204,0,.2); }
.st-badge.unverified { background:rgba(245,158,11,.1); color:#fbbf24; border:1px solid rgba(245,158,11,.2); }

/* Danger zone */
.st-danger-zone{
    background:rgba(239,68,68,.04); border:1px solid rgba(239,68,68,.12);
    border-radius:14px; padding:1rem 1.25rem; margin-bottom:.75rem;
    display:flex; align-items:center; gap:1rem;
    text-decoration:none; color:var(--kx-text);
    transition:background .2s, border-color .2s;
}
.st-danger-zone:hover{ background:rgba(239,68,68,.08); border-color:rgba(239,68,68,.25); color:var(--kx-text); }

/* Divider */
.st-divider{ height:1px; background:var(--kx-border); margin:1.5rem 0; }
</style>
@endpush

@section('content')

{{-- Hero --}}
<div class="st-hero">
    <div class="st-hero-icon"><i class="bi bi-gear-fill"></i></div>
    <h1>Account Settings</h1>
    <p>Manage your profile, security &amp; notification preferences</p>
</div>

<div class="st-wrap">

    @if(session('success'))
    <div class="alert d-flex align-items-center gap-2 mb-3"
         style="background:rgba(0,204,0,.08);border:1px solid rgba(0,204,0,.2);color:var(--kx-green);border-radius:12px;font-size:.85rem;">
        <i class="bi bi-check-circle-fill"></i> {{ session('success') }}
    </div>
    @endif
    @if($errors->any())<div class="alert alert-danger py-2">{{ $errors->first() }}</div>@endif

    {{-- Profile card --}}
    <div class="st-profile">
        <div class="st-avatar">{{ substr(auth()->user()->name ?? 'U', 0, 1) }}</div>
        <div>
            <div class="st-profile-name">{{ auth()->user()->name }}</div>
            <div class="st-profile-email">{{ auth()->user()->email }}</div>
            @if(auth()->user()->kyc_verified)
                <span class="st-badge verified"><i class="bi bi-patch-check-fill"></i> KYC Verified</span>
            @else
                <span class="st-badge unverified"><i class="bi bi-clock-history"></i> KYC Pending</span>
            @endif
        </div>
    </div>

    {{-- Account --}}
    <div class="st-section-label">Account</div>

    <a href="{{ route('edit-bank') }}" class="st-row">
        <div class="st-row-icon green"><i class="bi bi-bank2"></i></div>
        <div class="st-row-body">
            <div class="st-row-title">Bank Account</div>
            <div class="st-row-sub">
                @if(auth()->user()->account_number)
                    {{ auth()->user()->account_name }} &mdash; {{ auth()->user()->account_number }}
                @else
                    Add or update your withdrawal bank account
                @endif
            </div>
        </div>
        <i class="bi bi-chevron-right st-row-arrow"></i>
    </a>

    <a href="{{ route('profile.edit') }}" class="st-row">
        <div class="st-row-icon blue"><i class="bi bi-person-fill"></i></div>
        <div class="st-row-body">
            <div class="st-row-title">Profile Information</div>
            <div class="st-row-sub">Update your name and email address</div>
        </div>
        <i class="bi bi-chevron-right st-row-arrow"></i>
    </a>

    @if(!auth()->user()->kyc_verified)
    <a href="{{ route('kyc.form') }}" class="st-row">
        <div class="st-row-icon amber"><i class="bi bi-shield-check"></i></div>
        <div class="st-row-body">
            <div class="st-row-title">Complete KYC Verification</div>
            <div class="st-row-sub">Submit your verification details to unlock full account features</div>
        </div>
        <i class="bi bi-chevron-right st-row-arrow"></i>
    </a>
    @endif

    <div class="st-section-label mt-3">Wallet preferences</div>
    <section class="st-row" style="display:block;padding:18px 20px">
        <div class="d-flex align-items-start gap-3 flex-wrap">
            <div class="st-row-icon green"><i class="bi bi-arrow-left-right"></i></div>
            <div class="flex-grow-1" style="min-width:220px">
                <div class="st-row-title">Default crypto deposit settlement</div>
                <div class="st-row-sub mb-3">Choose what happens after a crypto deposit is confirmed. This applies to new deposits; existing invoices keep the choice saved when they were created.</div>
                <form method="POST" action="{{ route('settings.crypto-settlement') }}" class="d-flex flex-wrap align-items-center gap-2">
                    @csrf @method('PUT')
                    <select name="preference" class="form-select" style="max-width:310px;background:#101713;color:#e8f2ea;border-color:rgba(255,255,255,.14)" aria-label="Default crypto deposit settlement">
                        <option value="usd" @selected(auth()->user()->crypto_deposit_settlement_preference !== 'ngn')>Keep crypto in its wallet · show in USD portfolio</option>
                        <option value="ngn" @selected(auth()->user()->crypto_deposit_settlement_preference === 'ngn')>Convert deposit value to Naira wallet</option>
                    </select>
                    <button type="submit" class="btn btn-success btn-sm fw-bold"><i class="bi bi-check2 me-1"></i>Save preference</button>
                </form>
            </div>
        </div>
    </section>

    <div class="st-section-label mt-3">Platform experience</div>
    <section class="st-row" style="display:block;padding:18px 20px">
        <div class="d-flex align-items-start gap-3 flex-wrap">
            <div class="st-row-icon green"><i class="bi bi-soundwave"></i></div>
            <div class="flex-grow-1" style="min-width:220px">
                <div class="st-row-title">Interface sounds</div>
                <div class="st-row-sub mb-3">Play subtle sounds for button actions, successful updates, errors and new notifications. This preference is saved in this browser.</div>
                <div class="d-flex flex-wrap align-items-center gap-3">
                    <label class="d-inline-flex align-items-center gap-2 mb-0" for="kxSoundEnabled">
                        <input class="form-check-input mt-0" type="checkbox" id="kxSoundEnabled" data-kx-sound-control>
                        <span class="st-row-sub">Enable sounds</span>
                    </label>
                    <button type="button" class="btn btn-outline-success btn-sm" id="kxSoundPreview" data-kx-sound-control><i class="bi bi-play-fill me-1"></i>Preview sound</button>
                </div>
            </div>
        </div>
    </section>

    <section class="st-row" style="display:block;padding:18px 20px">
        <div class="d-flex align-items-start gap-3 flex-wrap">
            <div class="st-row-icon blue"><i class="bi bi-compass"></i></div>
            <div class="flex-grow-1" style="min-width:220px">
                <div class="st-row-title">Dashboard guide</div>
                <div class="st-row-sub mb-3">Choose whether the getting-started guide may appear automatically on your dashboard. You can still open it manually when enabled.</div>
                <label class="d-inline-flex align-items-center gap-2 mb-0" for="kxShowDashboardGuide">
                    <input class="form-check-input mt-0" type="checkbox" id="kxShowDashboardGuide">
                    <span class="st-row-sub">Allow the guide to appear</span>
                </label>
            </div>
        </div>
    </section>

    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const sounds = window.KXSoundEffects;
        const soundToggle = document.getElementById('kxSoundEnabled');
        const preview = document.getElementById('kxSoundPreview');
        const guideToggle = document.getElementById('kxShowDashboardGuide');
        const guideKey = @json('kayxchange_dashboard_tour_v1_' . auth()->id());

        if (sounds && soundToggle) {
            soundToggle.checked = sounds.isEnabled();
            soundToggle.addEventListener('change', () => sounds.setEnabled(soundToggle.checked));
            preview?.addEventListener('click', () => sounds.play('success'));
        }
        if (guideToggle) {
            try { guideToggle.checked = localStorage.getItem(guideKey) !== 'never'; } catch (_) { guideToggle.checked = true; }
            guideToggle.addEventListener('change', () => {
                try {
                    if (guideToggle.checked) localStorage.removeItem(guideKey);
                    else localStorage.setItem(guideKey, 'never');
                } catch (_) {}
            });
        }
    });
    </script>

    {{-- Security --}}
    <div class="st-section-label mt-3">Security</div>

    <a href="{{ route('change.password.form') }}" class="st-row">
        <div class="st-row-icon purple"><i class="bi bi-shield-lock-fill"></i></div>
        <div class="st-row-body">
            <div class="st-row-title">Change Password</div>
            <div class="st-row-sub">Update your account password</div>
        </div>
        <i class="bi bi-chevron-right st-row-arrow"></i>
    </a>

    <a href="{{ route('profile.two-factor') }}" class="st-row">
        <div class="st-row-icon green"><i class="bi bi-fingerprint"></i></div>
        <div class="st-row-body">
            <div class="st-row-title">Passkeys &amp; Two-factor security</div>
            <div class="st-row-sub">Review your passkeys and sign-in verification options</div>
        </div>
        <i class="bi bi-chevron-right st-row-arrow"></i>
    </a>

    <a href="{{ route('account.activity.index') }}" class="st-row">
        <div class="st-row-icon green"><i class="bi bi-clock-history"></i></div>
        <div class="st-row-body">
            <div class="st-row-title">Login &amp; security activity</div>
            <div class="st-row-sub">Review successful and failed sign-in attempts, devices, and account events</div>
        </div>
        <i class="bi bi-chevron-right st-row-arrow"></i>
    </a>

    <a href="{{ route('pin.change') }}" class="st-row">
        <div class="st-row-icon" style="background:rgba(0,204,0,.1);color:#00cc00;"><i class="bi bi-grid-3x3-gap-fill"></i></div>
        <div class="st-row-body">
            <div class="st-row-title">{{ auth()->user()->transaction_pin ? 'Change PIN' : 'Set Up PIN' }}</div>
            <div class="st-row-sub">{{ auth()->user()->transaction_pin ? '4-digit transaction security PIN' : 'Protect withdrawals with a PIN' }}</div>
        </div>
        <i class="bi bi-chevron-right st-row-arrow"></i>
    </a>

    {{-- Notifications --}}
    <div class="st-section-label mt-3">Notifications</div>

    <a href="{{ route('settings.telegram') }}" class="st-row">
        <div class="st-row-icon blue" style="background:rgba(0,136,204,.12);color:#29b6f6;">
            <i class="bi bi-telegram"></i>
        </div>
        <div class="st-row-body">
            <div class="st-row-title">Telegram Notifications</div>
            <div class="st-row-sub">
                @if(auth()->user()->telegram_verified)
                    Connected as <span style="color:#29b6f6;">{{ '@' . auth()->user()->telegram_username }}</span>
                @else
                    Connect Telegram to receive trade alerts
                @endif
            </div>
        </div>
        <i class="bi bi-chevron-right st-row-arrow"></i>
    </a>

    <a href="{{ route('support.chat') }}" class="st-row">
        <div class="st-row-icon green"><i class="bi bi-headset"></i></div>
        <div class="st-row-body">
            <div class="st-row-title">Support Chat</div>
            <div class="st-row-sub">Talk to admin support about trades, KYC, deposits and withdrawals</div>
        </div>
        <i class="bi bi-chevron-right st-row-arrow"></i>
    </a>

    <a href="{{ route('install.app.public') }}" class="st-row">
        <div class="st-row-icon" style="background:rgba(0,204,0,0.12);color:#00cc00;"><i class="bi bi-phone-fill"></i></div>
        <div class="st-row-body">
            <div class="st-row-title">Install App</div>
            <div class="st-row-sub">Add KayXchange to your home screen for faster access</div>
        </div>
        <i class="bi bi-chevron-right st-row-arrow"></i>
    </a>

    {{-- Danger zone --}}
    <div class="st-divider"></div>
    <div class="st-section-label">Danger Zone</div>

    <a href="{{ route('profile.edit') }}#delete-account" class="st-danger-zone">
        <div class="st-row-icon red" style="background:rgba(239,68,68,.1);color:#ef4444;width:46px;height:46px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:1.2rem;flex-shrink:0;">
            <i class="bi bi-trash3-fill"></i>
        </div>
        <div class="st-row-body">
            <div class="st-row-title" style="color:#ef4444;">Delete Account</div>
            <div class="st-row-sub">Permanently remove your account and all data</div>
        </div>
        <i class="bi bi-chevron-right" style="color:#ef4444;flex-shrink:0;"></i>
    </a>

</div>
@endsection

@extends('layouts.app')
@section('title','Account security')
@section('content')
<div class="container py-5" style="max-width:760px"><a href="{{ route('profile.edit') }}" class="small">← Profile</a><h1 class="h3 fw-bold mt-3">Account security</h1><p class="text-muted">Use an authenticator app to add a second check when signing in.</p>@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<div class="card shadow-sm border-0"><div class="card-body p-4"><div class="d-flex justify-content-between align-items-center"><div><h2 class="h5 mb-1">Authenticator verification</h2><div class="text-muted">{{ $user->two_factor_enabled ? 'Enabled' : 'Disabled' }}</div></div><span class="badge {{ $user->two_factor_enabled ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $user->two_factor_enabled ? 'Protected' : 'Off' }}</span></div>
@if(!$user->two_factor_enabled)
 @if(!$secret)<form method="post" action="{{ route('profile.two-factor.setup') }}">@csrf<button class="btn btn-primary mt-4">Set up authenticator</button></form>@else
  @php
    $otpUri = 'otpauth://totp/' . rawurlencode(config('app.name', 'KayXchange') . ':' . $user->email)
        . '?secret=' . $secret . '&issuer=' . rawurlencode(config('app.name', 'KayXchange'));
  @endphp
  <div class="alert alert-info mt-4">Add this account in Google Authenticator, Microsoft Authenticator, or another TOTP app. Enter the secret manually if you cannot scan an authenticator QR code.</div><p class="small text-muted mb-1">Setup key</p><code class="user-select-all fs-5">{{ $secret }}</code><p class="small mt-2"><a href="{{ $otpUri }}">Open authenticator app</a></p><form method="post" action="{{ route('profile.two-factor.confirm') }}" class="mt-4">@csrf<label class="form-label">Six-digit authenticator code</label><input name="code" class="form-control" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required><button class="btn btn-success mt-3">Confirm and enable</button></form>
 @endif
@else<form method="post" action="{{ route('profile.two-factor.disable') }}" class="mt-4">@csrf<label class="form-label">Current password</label><input class="form-control" type="password" name="current_password" required><label class="form-label mt-3">Authenticator code</label><input name="code" class="form-control" inputmode="numeric" maxlength="6" required><button class="btn btn-outline-danger mt-3">Disable 2FA</button></form>@endif
</div></div></div>
<div class="alert alert-light border mt-3" style="max-width:760px;margin-inline:auto"><strong>Other account safeguards</strong><ul class="mb-0 mt-2"><li>KayXchange records successful sign-ins and alerts you when a new browser or device is detected.</li><li>Naira withdrawals pause for {{ (int) \App\Models\AdminSetting::getSetting('withdrawal_security_cooldown_hours', '24') }} hours after payout bank details change.</li><li>Your transaction PIN continues to protect sensitive wallet actions.</li></ul></div>
@if(!$user->is_admin && $user->role !== 'admin')
    @php
        $googleEnabled = config('services.google.client_id') && config('services.google.client_secret');
        $passkeysEnabled = config('passkeys.enabled');
        $recentPassword = \App\Services\CustomerSignIn::recentlyConfirmed(request());
    @endphp
    @if($googleEnabled || $passkeysEnabled)
        <section class="container py-3" style="max-width:760px">
            <h2 class="h5">Sign-in methods</h2>
            @unless($recentPassword)
                <a href="{{ route('profile.security.confirm') }}" class="btn btn-outline-primary btn-sm mb-3">Confirm password to manage sign-in methods</a>
            @endunless
            @if($googleEnabled)
                <div class="d-flex align-items-center gap-3 mb-3">
                    <span><i class="bi bi-google me-2" aria-hidden="true"></i>Google</span>
                    @if($user->google_subject)
                        <span class="badge text-bg-success">Linked</span>
                        @if($recentPassword)
                            <form method="POST" action="{{ route('profile.google.unlink') }}">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-outline-danger btn-sm">Unlink Google</button>
                            </form>
                        @endif
                    @elseif($recentPassword)
                        <a class="btn btn-outline-primary btn-sm" href="{{ route('auth.google.start', 'link') }}">Link Google account</a>
                    @endif
                </div>
            @endif
            @if($passkeysEnabled)
                <h3 class="h6">Passkeys</h3>
                @forelse($passkeys as $passkey)
                    <div class="d-flex justify-content-between gap-3 py-2 border-bottom">
                        <div class="text-break">{{ $passkey->name }}<div class="small text-muted">Last used {{ $passkey->last_used_at?->diffForHumans() ?? 'never' }}</div></div>
                        @if($recentPassword)
                            <form method="POST" action="{{ route('profile.passkeys.destroy', $passkey->id) }}">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-outline-danger btn-sm">Remove</button>
                            </form>
                        @endif
                    </div>
                @empty
                    <p class="text-muted small">No passkeys added.</p>
                @endforelse
                @if($recentPassword)
                    <label for="customer-passkey-name" class="form-label mt-3">Passkey name</label>
                    <input id="customer-passkey-name" class="form-control" type="text" maxlength="80" placeholder="My phone">
                    <button type="button" class="btn btn-outline-primary mt-2" hidden data-passkey="create"
                        data-options="{{ route('profile.passkeys.options') }}" data-submit="{{ route('profile.passkeys.store') }}" data-csrf="{{ csrf_token() }}">
                        <i class="bi bi-fingerprint me-2" aria-hidden="true"></i>Add passkey
                    </button>
                    <p class="small text-danger mt-2" data-passkey-status role="status" hidden></p>
                    <script src="{{ asset('js/customer-passkeys.js') }}" defer></script>
                @endif
            @endif
        </section>
    @endif
@endif
@endsection

@extends('layout')

@section('content')
<style>
.kx-profile-page{max-width:1050px;margin:0 auto;padding:clamp(.25rem,2vw,1.25rem);color:#e8f5e8}
.kx-profile-hero{padding:clamp(1.2rem,3vw,2rem);border-radius:22px;background:linear-gradient(135deg,#102a1b,#10202a);border:1px solid rgba(65,205,109,.24);margin-bottom:1.2rem}
.kx-profile-hero h1{font-size:clamp(1.45rem,4vw,2rem);font-weight:850;margin:.2rem 0}.kx-profile-hero p{margin:0;color:#adc2b2}
.kx-profile-card{height:100%;padding:clamp(1rem,2.5vw,1.5rem);border:1px solid rgba(130,170,145,.18);border-radius:18px;background:rgba(14,25,19,.92)}
.kx-profile-card h2{font-size:1.05rem;font-weight:800;margin:0 0 .35rem}.kx-profile-muted{color:#a6b4aa;font-size:.88rem}
.kx-profile-page .form-label{color:#d5e2d7;font-weight:650}.kx-profile-page .form-control{min-height:44px;background:#0a120d;border-color:#34473a;color:#f5fff6}.kx-profile-page .form-control::placeholder{color:#829187}
.kx-profile-avatar{width:76px;height:76px;border-radius:50%;object-fit:cover;border:2px solid #42d879}.kx-profile-error{color:#ffb4aa;font-size:.82rem;margin-top:.3rem}.kx-profile-page .alert-success{color:#124a23}
body.kx-theme-campaign .kx-profile-page{color:#203328}body.kx-theme-campaign .kx-profile-hero{background:linear-gradient(135deg,#e5f5e9,#e8f5fb);border-color:#c5dfcb}body.kx-theme-campaign .kx-profile-hero h1,body.kx-theme-campaign .kx-profile-card h2{color:#173421!important}body.kx-theme-campaign .kx-profile-hero p,body.kx-theme-campaign .kx-profile-muted{color:#53645a!important}body.kx-theme-campaign .kx-profile-card{background:#fff;border-color:#c9ddcd}body.kx-theme-campaign .kx-profile-page .form-label{color:#263b2d}body.kx-theme-campaign .kx-profile-page .form-control{background:#fff;color:#17301e;border-color:#c7d9cb}
@media(max-width:575.98px){.kx-profile-page{padding:.25rem}.kx-profile-hero{border-radius:17px}.kx-profile-page .btn{width:100%}}
</style>

<main class="kx-profile-page">
    <div class="kx-profile-hero d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3">
        <div><span class="small text-uppercase fw-bold" style="letter-spacing:.12em;color:#42d879">Account settings</span><h1>Profile</h1><p>Manage your name, username, contact details, and account security.</p></div>
        <a href="{{ route('dashboard') }}" class="btn btn-success fw-bold"><i class="bi bi-arrow-left me-1"></i>Back to dashboard</a>
    </div>

    @if($errors->any())<div class="alert alert-danger" role="alert"><strong>Please check the highlighted fields.</strong><ul class="mb-0 mt-1">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    @if(session('status') === 'profile-updated')<div class="alert alert-success">Profile information saved.</div>@elseif(session('status') === 'tag-updated')<div class="alert alert-success">Username saved successfully.</div>@elseif(session('status') === 'profile-photo-updated')<div class="alert alert-success">Profile photo updated.</div>@elseif(session('status') === 'password-updated')<div class="alert alert-success">Password updated successfully.</div>@elseif(session('status') === 'verification-link-sent')<div class="alert alert-success">A new verification link has been sent.</div>@endif

    <div class="row g-3">
        <div class="col-12"><section class="kx-profile-card"><div class="d-flex flex-column flex-sm-row align-items-sm-center gap-3">
            @if($user->profile_picture && str_starts_with($user->profile_picture, 'user-profile/'))<img src="{{ route('profile.photo', $user) }}" class="kx-profile-avatar" alt="Profile photo">@else<div class="kx-profile-avatar d-flex align-items-center justify-content-center bg-success text-dark fw-bold fs-2" aria-hidden="true">{{ strtoupper(substr($user->name, 0, 1)) }}</div>@endif
            <div class="flex-grow-1"><h2>Profile photo</h2><p class="kx-profile-muted mb-2">Choose a JPG, PNG, or WebP image up to 3 MB. Uploads are re-encoded before storage.</p><form method="post" action="{{ route('profile.photo.update') }}" enctype="multipart/form-data" class="d-flex flex-column flex-sm-row gap-2">@csrf<input class="form-control" type="file" name="profile_photo" accept="image/jpeg,image/png,image/webp" required><button class="btn btn-outline-success fw-bold" type="submit">Save photo</button></form>@error('profile_photo')<div class="kx-profile-error">{{ $message }}</div>@enderror</div>
        </div></section></div>

        <div class="col-12 col-lg-6"><section class="kx-profile-card"><h2>Personal information</h2><p class="kx-profile-muted">Keep your account contact information current.</p>
            <form method="post" action="{{ route('profile.update') }}" class="mt-3">@csrf @method('patch')
                <div class="mb-3"><label class="form-label" for="name">Full name</label><input class="form-control" id="name" name="name" value="{{ old('name', $user->name) }}" required maxlength="255" autocomplete="name">@error('name')<div class="kx-profile-error">{{ $message }}</div>@enderror</div>
                <div class="mb-3"><label class="form-label" for="email">Email address</label><input class="form-control" id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required maxlength="255" autocomplete="email">@error('email')<div class="kx-profile-error">{{ $message }}</div>@enderror
                </div>
                <button class="btn btn-success fw-bold" type="submit">Save information</button>
            </form>
            @if(!$user->hasVerifiedEmail())<div class="small mt-3 text-warning">Email not verified. <form method="post" action="{{ route('verification.send') }}" class="d-inline">@csrf<button class="btn btn-link p-0 align-baseline">Resend verification link</button></form></div>@endif
        </section></div>

        <div class="col-12 col-lg-6"><section class="kx-profile-card"><h2>Your username</h2><p class="kx-profile-muted">Other KayXchange users can find you by this unique username when sending funds.</p>
            <div class="rounded-3 p-3 my-3" style="background:rgba(54,195,96,.1);border:1px solid rgba(54,195,96,.22)"><span class="small text-secondary">Current username</span><div class="fw-bold fs-5" style="color:#37d572">{{ '@' . ltrim((string) $user->kx_tag, '@') }}</div></div>
            <form method="post" action="{{ route('profile.kx-tag') }}">@csrf @method('patch')
                <div class="mb-3"><label class="form-label" for="kx_tag">Change username</label><div class="input-group"><span class="input-group-text">@</span><input class="form-control" id="kx_tag" name="kx_tag" value="{{ old('kx_tag', $user->kx_tag) }}" minlength="3" maxlength="20" pattern="[A-Za-z0-9_]+" autocomplete="off" required></div><div class="kx-profile-muted small mt-1">3–20 letters, numbers, or underscores. Names are unique.</div>@error('kx_tag')<div class="kx-profile-error">{{ $message }}</div>@enderror</div>
                <button class="btn btn-outline-success fw-bold" type="submit">Save username</button>
            </form>
        </section></div>

        <div class="col-12 col-lg-6"><section class="kx-profile-card"><h2>Sign-in security</h2><p class="kx-profile-muted">Add an authenticator code to protect account sign-ins.</p><a href="{{ route('profile.two-factor') }}" class="btn btn-outline-success fw-bold mt-2"><i class="bi bi-shield-lock me-1"></i>Manage two-factor authentication</a>
            <hr class="border-secondary my-4"><h2>Change password</h2><form method="post" action="{{ route('password.update') }}" class="mt-3">@csrf @method('put')
                <div class="mb-3"><label class="form-label" for="current_password">Current password</label><input class="form-control" id="current_password" name="current_password" type="password" autocomplete="current-password" required>@error('current_password', 'updatePassword')<div class="kx-profile-error">{{ $message }}</div>@enderror</div>
                <div class="mb-3"><label class="form-label" for="new_password">New password</label><input class="form-control" id="new_password" name="password" type="password" autocomplete="new-password" required>@error('password', 'updatePassword')<div class="kx-profile-error">{{ $message }}</div>@enderror</div>
                <div class="mb-3"><label class="form-label" for="password_confirmation">Confirm new password</label><input class="form-control" id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>@error('password_confirmation', 'updatePassword')<div class="kx-profile-error">{{ $message }}</div>@enderror</div>
                <button class="btn btn-success fw-bold" type="submit">Update password</button>
            </form>
        </section></div>

        <div class="col-12 col-lg-6"><section class="kx-profile-card"><h2 class="text-danger">Delete account</h2><p class="kx-profile-muted">Account deletion is permanent. Enter your password to confirm.</p><form method="post" action="{{ route('profile.destroy') }}" class="mt-3">@csrf @method('delete')<label class="form-label" for="delete_password">Password</label><input class="form-control mb-3" id="delete_password" name="password" type="password" autocomplete="current-password" required>@error('password', 'userDeletion')<div class="kx-profile-error mb-2">{{ $message }}</div>@enderror<button class="btn btn-outline-danger fw-bold" type="submit" onclick="return confirm('Delete your account permanently? This cannot be undone.')">Delete account permanently</button></form></section></div>
    </div>
</main>
@endsection

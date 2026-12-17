<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\CustomerPasskeyController;
use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\Auth\ConfirmablePasswordController;
use App\Http\Controllers\Auth\EmailVerificationNotificationController;
use App\Http\Controllers\Auth\EmailVerificationPromptController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Auth\VerifyEmailController;
use App\Http\Middleware\EnsurePasskeysAvailable;
use App\Http\Controllers\UserTwoFactorController;
use Illuminate\Support\Facades\Route;

Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])->middleware('throttle:12,1')->block()->name('auth.google.callback');
Route::get('/auth/google/{intent}', [GoogleAuthController::class, 'start'])->whereIn('intent', ['login', 'register', 'link'])->middleware('throttle:12,1')->block()->name('auth.google.start');

Route::middleware('guest')->group(function () {
    Route::get('register', [RegisteredUserController::class, 'create'])
                ->name('register');

    // Limit registrations: max 3 per IP per 60 minutes to prevent bulk fake-account creation
    Route::post('register', [RegisteredUserController::class, 'store'])
                ->middleware('throttle:3,60');

    Route::get('login', [AuthenticatedSessionController::class, 'create'])
                ->name('login');

    Route::post('login', [AuthenticatedSessionController::class, 'store']);

    Route::post('auth/passkeys/options', [CustomerPasskeyController::class, 'loginOptions'])->middleware(['throttle:10,1', EnsurePasskeysAvailable::class])->block()->name('auth.passkeys.options');
    Route::post('auth/passkeys/login', [CustomerPasskeyController::class, 'login'])->middleware(['throttle:10,1', EnsurePasskeysAvailable::class])->block()->name('auth.passkeys.login');

    Route::get('forgot-password', [PasswordResetLinkController::class, 'create'])
                ->name('password.request');

    Route::post('forgot-password', [PasswordResetLinkController::class, 'store'])
                ->middleware('throttle:5,1')
                ->name('password.email');

    Route::get('reset-password/{token}', [NewPasswordController::class, 'create'])
                ->name('password.reset');

    Route::post('reset-password', [NewPasswordController::class, 'store'])
                ->name('password.store');
});

Route::middleware('auth')->group(function () {
    Route::delete('profile/security/google', [GoogleAuthController::class, 'unlink'])->middleware('throttle:10,1')->name('profile.google.unlink');
    Route::get('profile/security/confirm', function () {
        session()->put('url.intended', route('profile.two-factor'));
        return redirect()->route('password.confirm');
    })->name('profile.security.confirm');
    Route::post('profile/security/passkeys/options', [CustomerPasskeyController::class, 'registrationOptions'])->middleware(['throttle:10,1', EnsurePasskeysAvailable::class])->block()->name('profile.passkeys.options');
    Route::post('profile/security/passkeys', [CustomerPasskeyController::class, 'store'])->middleware(['throttle:10,1', EnsurePasskeysAvailable::class])->block()->name('profile.passkeys.store');
    Route::delete('profile/security/passkeys/{passkey}', [CustomerPasskeyController::class, 'destroy'])->whereNumber('passkey')->middleware(['throttle:10,1', EnsurePasskeysAvailable::class])->name('profile.passkeys.destroy');
    Route::get('profile/security/two-factor', [UserTwoFactorController::class, 'index'])->name('profile.two-factor');
    Route::post('profile/security/two-factor/setup', [UserTwoFactorController::class, 'setup'])->middleware('throttle:5,1')->name('profile.two-factor.setup');
    Route::post('profile/security/two-factor/confirm', [UserTwoFactorController::class, 'confirm'])->middleware('throttle:5,1')->name('profile.two-factor.confirm');
    Route::post('profile/security/two-factor/disable', [UserTwoFactorController::class, 'disable'])->middleware('throttle:5,1')->name('profile.two-factor.disable');
    Route::get('verify-email', EmailVerificationPromptController::class)
                ->name('verification.notice');

    Route::get('verify-email/{id}/{hash}', VerifyEmailController::class)
                ->middleware(['signed', 'throttle:6,1'])
                ->name('verification.verify');

    Route::post('email/verification-notification', [EmailVerificationNotificationController::class, 'store'])
                ->middleware('throttle:6,1')
                ->name('verification.send');

    Route::get('confirm-password', [ConfirmablePasswordController::class, 'show'])
                ->name('password.confirm');

    Route::post('confirm-password', [ConfirmablePasswordController::class, 'store']);

    Route::put('password', [PasswordController::class, 'update'])->name('password.update');

    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])
                ->name('logout');
});

Route::middleware('guest')->group(function () {
    Route::get('two-factor-challenge', [UserTwoFactorController::class, 'challenge'])->name('two-factor.challenge');
    Route::post('two-factor-challenge', [UserTwoFactorController::class, 'verifyChallenge'])->middleware('throttle:6,1')->name('two-factor.challenge.verify');
});

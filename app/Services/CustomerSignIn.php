<?php

namespace App\Services;

use App\Models\Blacklist;
use App\Models\User;
use App\Providers\RouteServiceProvider;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class CustomerSignIn
{
    public static function recentlyConfirmed(Request $request): bool
    {
        return now()->timestamp - (int) $request->session()->get('auth.password_confirmed_at', 0) < 300;
    }

    public static function eligible(User $user): bool
    {
        return !$user->is_admin && $user->role !== 'admin' && !Blacklist::isUserBlocked($user->id);
    }

    public function login(Request $request, User $user): RedirectResponse
    {
        if (!self::eligible($user)) {
            throw ValidationException::withMessages(['credentials' => 'This sign-in method is unavailable for this account.']);
        }

        $request->session()->regenerate();
        $request->session()->forget(['auth.password_confirmed_at', 'user_2fa_challenge_id', 'user_2fa_remember', 'customer_2fa_expires_at']);
        if ($user->two_factor_enabled) {
            abort_unless($user->two_factor_secret, 403);
            $request->session()->put([
                'user_2fa_challenge_id' => $user->id,
                'customer_2fa_expires_at' => now()->addMinutes(5)->timestamp,
            ]);
            return redirect()->route('two-factor.challenge');
        }

        Auth::login($user);
        return redirect()->intended(RouteServiceProvider::HOME);
    }
}

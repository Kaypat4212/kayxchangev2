<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\CustomerSignIn;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Laravel\Socialite\Facades\Socialite;

class GoogleAuthController extends Controller
{
    public function start(Request $request, string $intent)
    {
        abort_unless(config('services.google.client_id') && config('services.google.client_secret'), 404);
        abort_unless(in_array($intent, ['login', 'register', 'link'], true), 404);
        if ($intent === 'link') {
            abort_unless($request->user() && CustomerSignIn::eligible($request->user()), 403);
            if (!CustomerSignIn::recentlyConfirmed($request)) return redirect()->guest(route('password.confirm'));
        } else {
            abort_if($request->user(), 403);
        }

        $request->session()->forget('google_registration');
        $request->session()->put('google_intent', [
            'type' => $intent, 'user_id' => $request->user()?->id, 'expires' => now()->addMinutes(10)->timestamp,
        ]);

        return Socialite::driver('google')->enablePKCE()->redirect();
    }

    public function callback(Request $request, CustomerSignIn $signIn)
    {
        $intent = $request->session()->pull('google_intent');
        abort_unless($intent && $intent['expires'] >= now()->timestamp && $intent['user_id'] === $request->user()?->id, 403);
        $returnTo = match ($intent['type']) {
            'register' => 'register',
            'link' => 'profile.two-factor',
            default => 'login',
        };

        try {
            $google = Socialite::driver('google')->enablePKCE()->user();
        } catch (\Exception) {
            return redirect()->route($returnTo)->withErrors(['google' => 'Google sign-in could not be completed. Please try again.']);
        }

        $subject = (string) $google->getId();
        $email = RegisteredUserController::normaliseEmail((string) $google->getEmail());
        if (!preg_match('/^[0-9]{1,64}$/D', $subject) || !filter_var($email, FILTER_VALIDATE_EMAIL)
            || ($google->user['email_verified'] ?? $google->user['verified_email'] ?? false) !== true) {
            return redirect()->route($returnTo)->withErrors(['google' => 'Choose a Google account with a verified email address.']);
        }

        $linked = User::where('google_subject', $subject)->first();
        if ($intent['type'] === 'link') {
            $user = $request->user();
            abort_unless(CustomerSignIn::eligible($user) && CustomerSignIn::recentlyConfirmed($request), 403);
            if (RegisteredUserController::normaliseEmail($user->email) !== $email || ($linked && $linked->id !== $user->id)) {
                return redirect()->route($returnTo)->withErrors(['google' => 'This Google account cannot be linked. Use your account email.']);
            }
            try {
                $user->forceFill(['google_subject' => $subject])->save();
            } catch (UniqueConstraintViolationException) {
                return redirect()->route($returnTo)->withErrors(['google' => 'This Google account is already linked.']);
            }
            return redirect()->route($returnTo)->with('success', 'Google is linked to your account.');
        }

        if ($linked) return $signIn->login($request, $linked);
        if ($intent['type'] !== 'register' || User::where('email', $email)->exists()) {
            return redirect()->route('login')->withErrors(['google' => 'Google is not linked. Sign in with your password and link it in Account Security, or start registration for a new account.']);
        }

        $request->session()->regenerate();
        $request->session()->put('google_registration', [
            'subject' => $subject, 'email' => $email,
            'authoritative_email' => str_ends_with($email, '@gmail.com') || !empty($google->user['hd']),
            'expires' => now()->addMinutes(15)->timestamp,
        ]);
        return redirect()->route('register');
    }

    public function unlink(Request $request)
    {
        abort_unless(CustomerSignIn::eligible($request->user()) && CustomerSignIn::recentlyConfirmed($request), 403);
        $request->user()->forceFill(['google_subject' => null])->save();

        return back()->with('success', 'Google was unlinked.');
    }
}

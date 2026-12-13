<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\SpecialReferralCode;
use App\Services\TelegramService;
use App\Models\User;
use App\Providers\RouteServiceProvider;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Hash;
use App\Mail\WelcomeEmail;
use App\Services\BadgeService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        // ── Normalise email before validation to block alias tricks ───────────
        // Gmail ignores dots and allows +tags — normalise so duplicates are caught.
        $google = $request->session()->get('google_registration');
        if ($google && $google['expires'] < now()->timestamp) {
            $request->session()->forget('google_registration');
            return redirect()->route('register')->withErrors(['google' => 'Google registration expired. Start again.']);
        }
        $rawEmail = $google['email'] ?? strtolower(trim((string) $request->input('email', '')));
        $normalised = self::normaliseEmail($rawEmail);
        // Merge normalised value back so the unique-DB check uses it
        $request->merge(['email' => $normalised]);
        $request->merge(['username' => strtolower(ltrim(trim((string) $request->input('username', '')), '@'))]);

        $request->validate([
            'name' => ['required', 'string', 'max:255', 'regex:/^[\pL\s\-\']+$/u'],
            'username' => [
                'required', 'string', 'min:3', 'max:20', 'regex:/^[a-z0-9_]+$/',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (User::whereRaw('LOWER(kx_tag) = ?', [strtolower((string) $value)])->exists()) {
                        $fail('That username is already taken. Choose another username.');
                    }
                },
            ],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'phone' => [
                'required',
                'string',
                'regex:/^(\+?234|0)[7-9][01]\d{8}$/',
                'unique:'.User::class.',phone',
            ],
            'date_of_birth' => [
                'required',
                'date',
                'before:' . now()->subYears(18)->format('Y-m-d'),
                'after:'  . now()->subYears(100)->format('Y-m-d'),
            ],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'referral_code' => [
                'nullable',
                'string',
                'max:50',
                function (string $attribute, mixed $value, \Closure $fail) {
                    if ($value === null || trim((string) $value) === '') {
                        return;
                    }

                    $code = strtoupper(trim((string) $value));
                    $isUserReferralCode = User::whereRaw('UPPER(referral_code) = ?', [$code])->exists();
                    $isSpecialCode = false;
                    if (Schema::hasTable('special_referral_codes')) {
                        $isSpecialCode = SpecialReferralCode::where('code', $code)
                            ->where('is_active', true)
                            ->exists();
                    }

                    if (!$isUserReferralCode && !$isSpecialCode) {
                        $fail('The referral code is invalid or inactive.');
                    }
                },
            ],
        ], [
            'name.regex'   => 'Please enter your real legal name (letters only — no numbers or special characters).',
            'phone.required' => 'A phone number is required to create an account.',
            'phone.regex'    => 'Please enter a valid Nigerian phone number (e.g. 08012345678 or +2348012345678).',
            'phone.unique'   => 'This phone number is already linked to an account. Each phone number can only be used once.',
            'date_of_birth.required' => 'Your date of birth is required.',
            'date_of_birth.before'   => 'You must be at least 18 years old to create an account.',
            'date_of_birth.after'    => 'Please enter a valid date of birth.',
        ]);

        $referralCode = strtoupper(trim((string) $request->input('referral_code', '')));

        $user = new User([
            'name'            => $request->name,
            'email'           => $request->email,
            'kx_tag'          => $request->username,
            'phone'           => preg_replace('/\D/', '', $request->phone), // store digits only
            'date_of_birth'   => $request->date_of_birth,
            'password'        => Hash::make($request->password),
            'referred_by'     => $referralCode !== '' ? $referralCode : null,
            'registration_ip' => $request->ip(),
        ]);
        if ($google) {
            $user->forceFill([
                'google_subject' => $google['subject'],
                'email_verified_at' => $google['authoritative_email'] ? now() : null,
            ]);
        }
        try {
            $user->save();
        } catch (UniqueConstraintViolationException $exception) {
            if (!$google) throw $exception;
            $request->session()->forget('google_registration');
            return redirect()->route('login')->withErrors(['google' => 'That account is already registered. Sign in to continue.']);
        }
        $request->session()->forget('google_registration');

        // Create Referral record if a valid referrer exists
        // NOTE: UserObserver also handles this via firstOrCreate — this is a safety net
        // for cases where the observer may not fire (e.g. User::create bypasses some events).
        if ($referralCode !== '') {
            $referrer = User::whereRaw('UPPER(referral_code) = ?', [$referralCode])->first();
            if ($referrer) {
                \App\Models\Referral::firstOrCreate(
                    ['referrer_id' => $referrer->id, 'referred_id' => $user->id],
                    [
                        'reward_amount'   => (float) \App\Models\SiteContent::get('referral_reward_amount', '500'),
                        'reward_currency' => 'NGN',
                        'status'          => 'pending',
                    ]
                );
            }
        }

        try {
            $message = "🆕 *New User Registration*\n\n"
                . "👤 Name: {$user->name}\n"
                . "📧 Email: {$user->email}\n"
                . "🆔 User ID: {$user->id}\n"
                . "🕒 Time: " . now()->format('Y-m-d H:i:s');

            $keyboard = [
                'inline_keyboard' => [
                    [
                        ['text' => '👁 View User', 'url' => route('admin.users.show', $user)],
                        ['text' => '🧾 View KYC Queue', 'url' => route('admin.kyc')],
                    ],
                ],
            ];

            app(TelegramService::class)->sendToAdminChats($message, $keyboard);
        } catch (\Throwable $e) {
            Log::warning('Failed to send admin Telegram registration alert: ' . $e->getMessage());
        }

        event(new Registered($user));

        Auth::login($user);
        $request->session()->regenerate();

        // Send welcome email
        try {
            Mail::to($user->email)->send(new WelcomeEmail($user));
        } catch (\Throwable $e) {
            Log::warning('Failed to send welcome email to ' . $user->email . ': ' . $e->getMessage());
        }

        // Award Genesis Block badge
        try { app(BadgeService::class)->checkAndAward($user, 'genesis'); } catch (\Throwable) {}

        // New users go through the onboarding wizard
        return redirect()->route('onboard');
    }

    /**
     * Normalise an email address to prevent alias/dot tricks.
     * - Gmail: strip dots from local part, remove +tags
     * - All providers: lowercase, trim
     */
    public static function normaliseEmail(string $email): string
    {
        $email = strtolower(trim($email));
        [$local, $domain] = array_pad(explode('@', $email, 2), 2, '');

        if (!$domain) return $email;

        // Gmail-specific normalisation (also covers googlemail.com)
        if (in_array($domain, ['gmail.com', 'googlemail.com'], true)) {
            // Remove everything after + (alias)
            $local = explode('+', $local)[0];
            // Remove dots (Gmail ignores them)
            $local = str_replace('.', '', $local);
            // Canonical domain
            $domain = 'gmail.com';
        }

        return $local . '@' . $domain;
    }
}

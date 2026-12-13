<?php

namespace App\Http\Requests\Auth;

use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use App\Services\PasswordResetLinkService;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\Rule|array|string>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ];
    }

    /**
     * Attempt to authenticate the request's credentials.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        if (! Auth::attempt($this->only('email', 'password'), $this->boolean('remember'))) {
            $key = $this->throttleKey();
            // Five failed credential checks lock this account/IP pair for 15 minutes.
            RateLimiter::hit($key, 15 * 60);

            if (RateLimiter::attempts($key) === 5) {
                app(PasswordResetLinkService::class)->send($this->string('email')->toString());
                session()->flash('status', __('If an account exists for this email, we have sent a secure password reset link. Check your inbox and spam folder before trying again.'));
                event(new Lockout($this));

                throw ValidationException::withMessages([
                    'email' => trans('auth.throttle', [
                        'seconds' => RateLimiter::availableIn($key),
                        'minutes' => ceil(RateLimiter::availableIn($key) / 60),
                    ]),
                ]);
            }

            throw ValidationException::withMessages([
                'credentials' => 'These sign-in details do not match. Re-check the email spelling and password. If you forgot your password, use “Forgot password?” to reset it.',
            ]);
        }

        RateLimiter::clear($this->throttleKey());
    }

    /**
     * Ensure the login request is not rate limited.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function ensureIsNotRateLimited(): void
    {
        $ipKey = 'customer-login-ip:' . hash('sha256', (string) $this->ip());
        if (RateLimiter::tooManyAttempts($ipKey, 20)) {
            $seconds = RateLimiter::availableIn($ipKey);
            throw ValidationException::withMessages([
                'email' => trans('auth.throttle', [
                    'seconds' => $seconds,
                    'minutes' => ceil($seconds / 60),
                ]),
            ]);
        }
        RateLimiter::hit($ipKey, 60);

        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        event(new Lockout($this));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'email' => trans('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    /**
     * Get the rate limiting throttle key for the request.
     */
    public function throttleKey(): string
    {
        $email = Str::lower(trim($this->string('email')->toString()));
        return 'customer-login:' . hash('sha256', $email . '|' . (string) $this->ip());
    }
}

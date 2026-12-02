<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Throwable;

class PasswordResetLinkService
{
    /**
     * Send a reset link when the broker recognizes the address, with a shared
     * cooldown so repeated login failures cannot flood an account's inbox.
     */
    public function send(string $email): void
    {
        $email = mb_strtolower(trim($email));
        $cooldownKey = 'password-reset-email:' . hash('sha256', $email);

        if (! Cache::add($cooldownKey, true, 900)) {
            return;
        }

        try {
            // Keep the same cooldown for unknown and registered addresses.
            Password::sendResetLink(['email' => $email]);
        } catch (Throwable $exception) {
            // Keep a short cooldown after delivery errors and never log the email.
            Cache::put($cooldownKey, true, 120);
            Log::error('Password reset email dispatch failed.', [
                'exception_type' => get_class($exception),
            ]);
        }
    }
}

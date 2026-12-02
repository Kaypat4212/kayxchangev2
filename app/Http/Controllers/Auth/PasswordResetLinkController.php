<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\PasswordResetLinkService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PasswordResetLinkController extends Controller
{
    /**
     * Display the password reset link request view.
     */
    public function create(): View
    {
        return view('auth.forgot-password');
    }

    /**
     * Handle an incoming password reset link request.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function store(Request $request, PasswordResetLinkService $passwordResetLinkService): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        $passwordResetLinkService->send($request->string('email')->toString());

        // Do not reveal whether an account exists or whether a reset is cooling down.
        return back()->with('status', __('If an account exists for this email, we will send a password reset link. Check your inbox and spam folder. To protect your account, reset emails are limited to one every 15 minutes.'));
    }
}

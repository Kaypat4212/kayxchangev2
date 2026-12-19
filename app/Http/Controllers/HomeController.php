<?php

namespace App\Http\Controllers;

use App\Models\AdminSetting;
use App\Services\HomepageCaptchaVerification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class HomeController extends Controller
{
    public function index(Request $request)
    {
        return $this->showLanding($request, 'index');
    }

    public function secondary(Request $request)
    {
        return $this->showLanding($request, 'home');
    }

    private function showLanding(Request $request, string $view)
    {
        $mode = $this->captchaMode();
        if ($mode !== 'off' && !app(HomepageCaptchaVerification::class)->isVerified($request, $mode)) {
            $request->session()->put('homepage_captcha_redirect', $view === 'home' ? '/home' : '/');
            $challenge = $request->session()->get('homepage_captcha', []);
            if ($mode === 'honeypot' && (!is_array($challenge) || empty($challenge['token']) || empty($challenge['trap_name']) || now()->timestamp - (int) ($challenge['started_at'] ?? 0) > 7200)) {
                $challenge = [
                    'token' => bin2hex(random_bytes(24)),
                    'trap_name' => 'f_' . bin2hex(random_bytes(8)),
                    'started_at' => now()->timestamp,
                ];
                $request->session()->put('homepage_captcha', $challenge);
            }

            $siteKey = (string) AdminSetting::getSetting('turnstile_site_key', '');
            $secret = (string) AdminSetting::getSetting('turnstile_secret_key', '');
            $ipChanged = (bool) $request->session()->pull('homepage_captcha_ip_changed', false);
            return response()->view('captcha.homepage', [
                'mode' => $mode,
                'challenge' => $challenge ?? [],
                'siteKey' => $siteKey,
                'ipChanged' => $ipChanged,
                'providerConfigured' => $mode !== 'turnstile' || ($siteKey !== '' && $secret !== ''),
            ], 200)->header('Cache-Control', 'private, no-store, max-age=0');
        }

        $data = $view === 'home' ? [
            'blogPosts' => \App\Models\BlogPost::published()->limit(8)->get(),
            'promotedFeatures' => app(\App\Services\PlatformFeatureSyncService::class)->promoted(),
        ] : [];
        return response()->view($view, $data)->header('Cache-Control', 'private, no-store, max-age=0');
    }

    public function verifyCaptcha(Request $request)
    {
        $mode = $this->captchaMode();
        if (!in_array($mode, ['honeypot', 'turnstile'], true)) return redirect()->route('home');

        if ($mode === 'honeypot') {
            $request->validate([
                'captcha_token' => ['required', 'string', 'size:48'],
            ]);
            $challenge = $request->session()->get('homepage_captcha', []);
            $expected = (string) ($challenge['token'] ?? '');
            $provided = (string) $request->input('captcha_token', '');
            $startedAt = (int) ($challenge['started_at'] ?? 0);
            $elapsed = now()->timestamp - $startedAt;
            $trapName = (string) ($challenge['trap_name'] ?? '');
            $trapValue = $trapName !== '' ? $request->input($trapName, '') : '';
            $trapFilled = $trapName !== '' && (!is_string($trapValue) || trim($trapValue) !== '');
            if ($expected === '' || !hash_equals($expected, $provided) || $startedAt <= 0 || $elapsed < 2 || $elapsed > 7200 || $trapFilled) {
                $request->session()->forget('homepage_captcha');
                return redirect()->route('home')->withErrors(['captcha' => 'Please try again.']);
            }
        } else {
            $secret = (string) AdminSetting::getSetting('turnstile_secret_key', '');
            $siteKey = (string) AdminSetting::getSetting('turnstile_site_key', '');
            $token = (string) $request->input('cf-turnstile-response', '');
            if ($secret === '' || $siteKey === '' || $token === '') {
                return redirect()->route('home')->withErrors(['captcha' => 'Human verification is temporarily unavailable. Please contact support.']);
            }
            try {
                $response = Http::asForm()->timeout(8)->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                    'secret' => $secret,
                    'response' => $token,
                    'remoteip' => $request->ip(),
                ]);
                $verifiedHost = strtolower((string) $response->json('hostname', ''));
                $expectedHost = strtolower($request->getHost());
                if (!$response->successful() || !$response->json('success') || $verifiedHost === '' || !hash_equals($expectedHost, $verifiedHost)) {
                    return redirect()->route('home')->withErrors(['captcha' => 'Cloudflare could not verify this request. Please try again.']);
                }
            } catch (\Throwable $e) {
                Log::warning('Homepage Turnstile verification request failed.', ['error' => $e->getMessage()]);
                return redirect()->route('home')->withErrors(['captcha' => 'Human verification is temporarily unavailable. Please try again shortly.']);
            }
        }

        $request->session()->forget('homepage_captcha');
        app(HomepageCaptchaVerification::class)->markVerified($request, $mode);
        $target = $request->session()->pull('homepage_captcha_redirect', '/');
        return redirect(in_array($target, ['/', '/home'], true) ? $target : '/');
    }

    private function captchaMode(): string
    {
        $mode = (string) AdminSetting::getSetting('homepage_captcha_mode', 'custom');
        if ($mode === 'custom') return 'honeypot'; // Backward-compatible migration from the retired visible puzzle.
        return in_array($mode, ['off', 'honeypot', 'turnstile'], true) ? $mode : 'honeypot';
    }

}

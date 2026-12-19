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
            $siteKey = (string) AdminSetting::getSetting('turnstile_site_key', '');
            $secret = (string) AdminSetting::getSetting('turnstile_secret_key', '');
            $ipChanged = (bool) $request->session()->pull('homepage_captcha_ip_changed', false);
            return response()->view('captcha.homepage', [
                'mode' => $mode,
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
        if ($mode !== 'turnstile') return redirect()->route('home');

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
                return redirect()->route('home')->withErrors(['captcha' => 'Cloudflare could not verify this request. Please refresh and try again.']);
            }
        } catch (\Throwable $e) {
            Log::warning('Homepage Turnstile verification request failed.', ['error' => $e->getMessage()]);
            return redirect()->route('home')->withErrors(['captcha' => 'Human verification is temporarily unavailable. Please try again shortly.']);
        }

        app(HomepageCaptchaVerification::class)->markVerified($request, $mode);
        $target = $request->session()->pull('homepage_captcha_redirect', '/');
        return redirect(in_array($target, ['/', '/home'], true) ? $target : '/');
    }

    private function captchaMode(): string
    {
        $mode = (string) AdminSetting::getSetting('homepage_captcha_mode', 'custom');
        // Old puzzle and honeypot settings are migrated to the verified widget.
        if (in_array($mode, ['custom', 'honeypot'], true)) return 'turnstile';
        return in_array($mode, ['off', 'turnstile'], true) ? $mode : 'turnstile';
    }

}

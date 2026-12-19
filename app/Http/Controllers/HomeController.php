<?php

namespace App\Http\Controllers;

use App\Models\AdminSetting;
use App\Services\HomepageCaptchaVerification;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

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
            $nonce = Str::random(64);
            $request->session()->put([
                'homepage_captcha_nonce' => $nonce,
                'homepage_captcha_issued_at' => now()->timestamp,
                'homepage_captcha_nonce_ip' => hash('sha256', (string) $request->ip()),
            ]);
            $ipChanged = (bool) $request->session()->pull('homepage_captcha_ip_changed', false);
            return response()->view('captcha.homepage', [
                'mode' => $mode,
                'captchaNonce' => $nonce,
                'ipChanged' => $ipChanged,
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
        if ($mode === 'off') return redirect()->route('home');

        $expectedNonce = (string) $request->session()->pull('homepage_captcha_nonce', '');
        $issuedAt = (int) $request->session()->pull('homepage_captcha_issued_at', 0);
        $nonceIp = (string) $request->session()->pull('homepage_captcha_nonce_ip', '');
        $postedNonce = $request->input('captcha_nonce');
        $postedNonce = is_string($postedNonce) ? $postedNonce : '';
        $validNonce = $expectedNonce !== '' && $postedNonce !== '' && hash_equals($expectedNonce, $postedNonce);
        $sameIp = $nonceIp !== '' && hash_equals($nonceIp, hash('sha256', (string) $request->ip()));
        $humanChecked = $request->input('human_check') === '1';
        $website = $request->input('website');
        $honeypotEmpty = is_string($website) && trim($website) === '';
        $elapsed = now()->timestamp - $issuedAt;

        if (!$validNonce || !$sameIp || !$humanChecked || !$honeypotEmpty || $elapsed < 1 || $elapsed > 1800) {
            return redirect()->route('home')->withErrors(['captcha' => 'Please complete the check and try again.']);
        }

        app(HomepageCaptchaVerification::class)->markVerified($request, $mode);
        $target = $request->session()->pull('homepage_captcha_redirect', '/');
        return redirect(in_array($target, ['/', '/home'], true) ? $target : '/');
    }

    private function captchaMode(): string
    {
        $mode = (string) AdminSetting::getSetting('homepage_captcha_mode', 'custom');
        // Legacy Turnstile values now use the first-party KayXchange check.
        return $mode === 'off' ? 'off' : 'custom';
    }

}

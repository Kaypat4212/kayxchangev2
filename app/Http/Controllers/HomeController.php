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
                'homepage_captcha_issued_at' => microtime(true),
            ]);
            $ipChanged = (bool) $request->session()->pull('homepage_captcha_ip_changed', false);
            return response()->view('captcha.homepage', [
                'mode' => $mode,
                'captchaNonce' => $nonce,
                'ipChanged' => $ipChanged,
            ], 200)->header('Cache-Control', 'private, no-store, max-age=0');
        }

        $data = [
            'platformUsdtSellRate' => app(\App\Services\CryptoTradeRateService::class)->usdNgnRate('sell'),
        ];
        if ($view === 'home') {
            $data['blogPosts'] = \App\Models\BlogPost::published()->limit(8)->get();
            $data['promotedFeatures'] = app(\App\Services\PlatformFeatureSyncService::class)->promoted();
        }
        return response()->view($view, $data)->header('Cache-Control', 'private, no-store, max-age=0');
    }

    public function verifyCaptcha(Request $request)
    {
        $mode = $this->captchaMode();
        if ($mode === 'off') return redirect('/');

        $expectedNonce = (string) $request->session()->pull('homepage_captcha_nonce', '');
        $issuedAt = (float) $request->session()->pull('homepage_captcha_issued_at', 0);
        $postedNonce = $request->input('captcha_nonce');
        $postedNonce = is_string($postedNonce) ? $postedNonce : '';
        $interactionProof = $request->input('interaction_proof');
        $interactionProof = is_string($interactionProof) ? $interactionProof : '';
        $validNonce = $expectedNonce !== '' && $postedNonce !== '' && hash_equals($expectedNonce, $postedNonce);
        $validInteraction = $expectedNonce !== '' && $interactionProof !== '' && hash_equals($expectedNonce, $interactionProof);
        $humanChecked = $request->input('human_check') === '1';
        $website = $request->input('website');
        // ConvertEmptyStringsToNull may normalize an untouched honeypot field to null.
        // Treat null as empty, while still rejecting any bot-filled value.
        $honeypotEmpty = $website === null || (is_string($website) && trim($website) === '');
        $elapsed = microtime(true) - $issuedAt;

        if (!$validNonce || !$validInteraction || !$humanChecked || !$honeypotEmpty || $elapsed < 0.25 || $elapsed > 1800) {
            $target = (string) $request->session()->get('homepage_captcha_redirect', '/');
            if (!in_array($target, ['/', '/home'], true)) $target = '/';
            return redirect($target)->withErrors(['captcha' => 'Please complete the check and try again.']);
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

<?php

namespace App\Providers;
use App\Observers\UserObserver;
use App\Observers\AdminSettingObserver;
use App\Observers\AdminAuditedModelObserver;
use App\Observers\AdminDepositObserver;
use App\Models\User;
use App\Models\AdminSetting;
use App\Models\PlatformNavLink;
use App\Models\CryptoRate;
use App\Models\GiftCardRate;
use App\Models\GiftCardOrder;
use App\Models\BillProviderSetting;
use App\Models\CompanyAccount;
use App\Models\CryptoDeposit;
use App\Models\CryptoWithdrawal;
use App\Models\Deposit;
use App\Models\Withdrawal;
use App\Models\Conversion;
use App\Models\SellTrade;
use App\Models\BuyTrade;
use App\Models\BillPayment;
use App\Models\Wallet;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View;
use App\View\Composers\SiteContentComposer;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        if (!interface_exists(\Spatie\LaravelPasskeys\Models\Concerns\HasPasskeys::class)
            || !trait_exists(\Spatie\LaravelPasskeys\Models\Concerns\InteractsWithPasskeys::class)) {
            config(['passkeys.enabled' => false]);
        }

        Paginator::useBootstrapFour();
        User::observe(UserObserver::class);
        AdminSetting::observe(AdminSettingObserver::class);
        foreach ([CryptoRate::class, GiftCardRate::class, GiftCardOrder::class, BillProviderSetting::class, CompanyAccount::class, CryptoDeposit::class, CryptoWithdrawal::class, Deposit::class, Withdrawal::class, Conversion::class, SellTrade::class, BuyTrade::class, BillPayment::class, Wallet::class, User::class] as $model) {
            $model::observe(AdminAuditedModelObserver::class);
        }
        Deposit::observe(AdminDepositObserver::class);
        CryptoDeposit::observe(AdminDepositObserver::class);

        // Keep the selected brand mark consistent across customer and admin
        // layouts, with a safe fallback during first install/database outages.
        try {
            $faviconPath = AdminSetting::getSetting('site_favicon_path', 'Assests/favicon.png');
            $faviconPath = ltrim((string) ($faviconPath ?: 'Assests/favicon.png'), '/');
            $faviconExtension = strtolower(pathinfo($faviconPath, PATHINFO_EXTENSION));
            $faviconMime = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'webp' => 'image/webp'][$faviconExtension] ?? 'image/png';
            View::share('siteFaviconUrl', asset($faviconPath));
            View::share('siteFaviconMime', $faviconMime);
            $navbarLogoHeight = (int) AdminSetting::getSetting('navbar_logo_height', 52);
            View::share('navbarLogoHeight', max(36, min(80, $navbarLogoHeight)));
            $loaderTheme = AdminSetting::getSetting('loader_theme', 'classic');
            View::share('siteLoaderTheme', in_array($loaderTheme, ['classic', 'festive', 'christmas', 'aurora', 'orbit', 'gold', 'ocean', 'cosmic', 'matrix', 'neon'], true) ? $loaderTheme : 'classic');
            $siteSettings = AdminSetting::whereIn('key', [
                'theme_name_dark', 'theme_name_light', 'theme_name_campaign',
                'social_telegram_url', 'social_whatsapp_url', 'social_instagram_url',
                'social_facebook_url', 'social_x_url', 'social_tiktok_url', 'social_snapchat_url',
                'social_telegram_enabled', 'social_whatsapp_enabled', 'social_instagram_enabled',
                'social_facebook_enabled', 'social_x_enabled', 'social_tiktok_enabled', 'social_snapchat_enabled',
            ])->pluck('value', 'key');
            View::share('siteThemeLabels', [
                'dark' => trim((string) $siteSettings->get('theme_name_dark')) ?: 'Dark',
                'light' => trim((string) $siteSettings->get('theme_name_light')) ?: 'Light',
                'campaign' => trim((string) $siteSettings->get('theme_name_campaign')) ?: 'KayXchange Flyer',
            ]);
            $themeDefaults = [
                'dark' => ['page' => '#07110b', 'surface' => '#101c14', 'text' => '#e8f5e9', 'muted' => '#a0b0a2', 'primary' => '#00cc00', 'accent' => '#60a5fa', 'border' => '#293a2d'],
                'light' => ['page' => '#f4f8f5', 'surface' => '#ffffff', 'text' => '#18251d', 'muted' => '#59685f', 'primary' => '#176b33', 'accent' => '#2ebd59', 'border' => '#dce5de'],
                'campaign' => ['page' => '#c4edff', 'surface' => '#f8fcf8', 'text' => '#203328', 'muted' => '#53645a', 'primary' => '#176b32', 'accent' => '#86f044', 'border' => '#c9ddcd'],
            ];
            $themePalettes = $themeDefaults;
            foreach (array_keys($themeDefaults) as $themeKey) {
                $savedPalette = json_decode((string) AdminSetting::getSetting('theme_palette_' . $themeKey, ''), true);
                if (!is_array($savedPalette)) continue;
                foreach (array_keys($themeDefaults[$themeKey]) as $token) {
                    $value = $savedPalette[$token] ?? null;
                    if (is_string($value) && preg_match('/^#[0-9a-fA-F]{6}$/', $value)) {
                        $themePalettes[$themeKey][$token] = strtoupper($value);
                    }
                }
            }
            View::share('siteThemePalettes', $themePalettes);
            $socialUrlFor = static function (string $network, string $fallback = '') use ($siteSettings): string {
                $enabled = $siteSettings->get('social_'.$network.'_enabled');
                $value = $siteSettings->get('social_'.$network.'_url');
                return ($enabled === null || (string) $enabled === '1')
                    ? \App\Support\FooterSocialLinks::url($network, trim((string) $value) === '' ? $fallback : $value)
                    : '';
            };
            View::share('siteSocialLinks', [
                'telegram' => $socialUrlFor('telegram', 'https://t.me/TradewithkayxchangeBOT'),
                'whatsapp' => $socialUrlFor('whatsapp', 'https://wa.me/2349016740523'),
                'instagram' => $socialUrlFor('instagram', 'https://www.instagram.com/kay__xchange'),
                'facebook' => $socialUrlFor('facebook'),
                'x' => $socialUrlFor('x', 'https://www.twitter.com/kay__xchange'),
                'tiktok' => $socialUrlFor('tiktok'),
                'snapchat' => $socialUrlFor('snapchat', 'https://t.snapchat.com/nIuJb4u1'),
            ]);
            View::share('homepageScrollFxEnabled', AdminSetting::getSetting('homepage_scroll_fx_enabled', '0') === '1');
        } catch (\Throwable $e) {
            View::share('siteFaviconUrl', asset('Assests/favicon.png'));
            View::share('siteFaviconMime', 'image/png');
            View::share('navbarLogoHeight', 52);
            View::share('siteLoaderTheme', 'classic');
            View::share('siteThemeLabels', ['dark' => 'Dark', 'light' => 'Light', 'campaign' => 'KayXchange Flyer']);
            View::share('siteThemePalettes', [
                'dark' => ['page' => '#07110b', 'surface' => '#101c14', 'text' => '#e8f5e9', 'muted' => '#a0b0a2', 'primary' => '#00cc00', 'accent' => '#60a5fa', 'border' => '#293a2d'],
                'light' => ['page' => '#f4f8f5', 'surface' => '#ffffff', 'text' => '#18251d', 'muted' => '#59685f', 'primary' => '#176b33', 'accent' => '#2ebd59', 'border' => '#dce5de'],
                'campaign' => ['page' => '#c4edff', 'surface' => '#f8fcf8', 'text' => '#203328', 'muted' => '#53645a', 'primary' => '#176b32', 'accent' => '#86f044', 'border' => '#c9ddcd'],
            ]);
            View::share('siteSocialLinks', ['telegram' => 'https://t.me/TradewithkayxchangeBOT', 'whatsapp' => 'https://wa.me/2349016740523', 'instagram' => 'https://www.instagram.com/kay__xchange', 'facebook' => '', 'x' => 'https://www.twitter.com/kay__xchange', 'tiktok' => '', 'snapchat' => 'https://t.snapchat.com/nIuJb4u1']);
            View::share('homepageScrollFxEnabled', false);
        }

        // The public footer is included across layouts; make its editable
        // content available everywhere as well as on the homepage.
        View::composer('*', SiteContentComposer::class);
        View::composer('components.navbar', function ($view): void {
            try {
                $links = PlatformNavLink::query()->where('is_active', true)->orderBy('sort_order')->orderBy('id')->get();
            } catch (\Throwable $exception) {
                $links = collect();
            }
            $view->with('platformNavLinks', $links);
        });
        View::composer([
            'layout', 'layouts.app', 'buylayout', 'selllayout', 'usertransactionlayout',
            'kyclayout', 'buytradenavlayout', 'layouts.header', 'layouts.guest',
        ], function ($view): void {
            try {
                $pageKey = request()->route()?->getName();
                $copy = $pageKey ? \App\Models\SitePageCopy::where('page_key', $pageKey)->first() : null;
                $view->with('managedPageCopy', $copy);
            } catch (\Throwable $e) {
                $view->with('managedPageCopy', null);
            }
        });
    }
}

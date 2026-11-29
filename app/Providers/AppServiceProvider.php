<?php

namespace App\Providers;
use App\Observers\UserObserver;
use App\Observers\AdminSettingObserver;
use App\Observers\AdminAuditedModelObserver;
use App\Observers\AdminDepositObserver;
use App\Models\User;
use App\Models\AdminSetting;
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
            $loaderTheme = AdminSetting::getSetting('loader_theme', 'classic');
            View::share('siteLoaderTheme', in_array($loaderTheme, ['classic', 'festive', 'christmas', 'aurora', 'orbit', 'gold', 'ocean', 'cosmic', 'matrix', 'neon'], true) ? $loaderTheme : 'classic');
            $siteSettings = AdminSetting::whereIn('key', [
                'theme_name_dark', 'theme_name_light', 'theme_name_campaign',
                'social_telegram_url', 'social_whatsapp_url', 'social_instagram_url',
                'social_facebook_url', 'social_x_url', 'social_tiktok_url', 'social_snapchat_url',
            ])->pluck('value', 'key');
            View::share('siteThemeLabels', [
                'dark' => trim((string) $siteSettings->get('theme_name_dark')) ?: 'Dark',
                'light' => trim((string) $siteSettings->get('theme_name_light')) ?: 'Light',
                'campaign' => trim((string) $siteSettings->get('theme_name_campaign')) ?: 'KayXchange Flyer',
            ]);
            $socialUrl = static function (mixed $url, string $fallback = ''): string {
                $url = is_string($url) && trim($url) !== '' ? trim($url) : $fallback;
                $parts = parse_url($url);
                return filter_var($url, FILTER_VALIDATE_URL) && strtolower((string) ($parts['scheme'] ?? '')) === 'https' ? $url : '';
            };
            View::share('siteSocialLinks', [
                'telegram' => $socialUrl($siteSettings->get('social_telegram_url'), 'https://t.me/TradewithkayxchangeBOT'),
                'whatsapp' => $socialUrl($siteSettings->get('social_whatsapp_url'), 'https://wa.me/2349016740523'),
                'instagram' => $socialUrl($siteSettings->get('social_instagram_url'), 'https://www.instagram.com/kay__xchange'),
                'facebook' => $socialUrl($siteSettings->get('social_facebook_url')),
                'x' => $socialUrl($siteSettings->get('social_x_url'), 'https://www.twitter.com/kay__xchange'),
                'tiktok' => $socialUrl($siteSettings->get('social_tiktok_url')),
                'snapchat' => $socialUrl($siteSettings->get('social_snapchat_url'), 'https://t.snapchat.com/nIuJb4u1'),
            ]);
            View::share('homepageScrollFxEnabled', AdminSetting::getSetting('homepage_scroll_fx_enabled', '0') === '1');
        } catch (\Throwable $e) {
            View::share('siteFaviconUrl', asset('Assests/favicon.png'));
            View::share('siteFaviconMime', 'image/png');
            View::share('siteLoaderTheme', 'classic');
            View::share('siteThemeLabels', ['dark' => 'Dark', 'light' => 'Light', 'campaign' => 'KayXchange Flyer']);
            View::share('siteSocialLinks', ['telegram' => 'https://t.me/TradewithkayxchangeBOT', 'whatsapp' => 'https://wa.me/2349016740523', 'instagram' => 'https://www.instagram.com/kay__xchange', 'facebook' => '', 'x' => 'https://www.twitter.com/kay__xchange', 'tiktok' => '', 'snapchat' => 'https://t.snapchat.com/nIuJb4u1']);
            View::share('homepageScrollFxEnabled', false);
        }

        // Share homepage editable content with home/index views
        View::composer(['home', 'index'], SiteContentComposer::class);
    }
}

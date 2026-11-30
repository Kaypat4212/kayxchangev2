<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $items = [
            ['footer_brand_name', 'Brand name', 'KayXchange'],
            ['footer_tagline', 'Footer tagline', 'Your trusted platform for seamless cryptocurrency trading. Fast, secure, and competitive NGN rates.'],
            ['footer_quick_heading', 'Quick links heading', 'Quick Links'],
            ['footer_account_heading', 'Account links heading', 'Account'],
            ['footer_contact_heading', 'Contact heading', 'Contact Us'],
            ['footer_copyright', 'Copyright text', 'All rights reserved.'],
            ['footer_trust_badge', 'Trust badge text', 'Secured & Trusted'],

            ['footer_quick_dashboard_label', 'Quick link: Dashboard label', 'Dashboard'],
            ['footer_quick_dashboard_url', 'Quick link: Dashboard URL', '/dashboard'],
            ['footer_quick_dashboard_enabled', 'Show Dashboard link (1 = yes)', '1'],
            ['footer_quick_home_label', 'Quick link: Home label', 'Home'],
            ['footer_quick_home_url', 'Quick link: Home URL', '/'],
            ['footer_quick_home_enabled', 'Show Home link (1 = yes)', '1'],
            ['footer_quick_rates_label', 'Quick link: Rates label', 'Rates'],
            ['footer_quick_rates_url', 'Quick link: Rates URL', '/rate'],
            ['footer_quick_rates_enabled', 'Show Rates link (1 = yes)', '1'],
            ['footer_quick_buy_label', 'Quick link: Buy label', 'Buy Crypto'],
            ['footer_quick_buy_url', 'Quick link: Buy URL', '/buy'],
            ['footer_quick_buy_enabled', 'Show Buy Crypto link (1 = yes)', '1'],
            ['footer_quick_sell_label', 'Quick link: Sell label', 'Sell Crypto'],
            ['footer_quick_sell_url', 'Quick link: Sell URL', '/sell'],
            ['footer_quick_sell_enabled', 'Show Sell Crypto link (1 = yes)', '1'],
            ['footer_quick_transactions_label', 'Quick link: Transactions label', 'Transactions'],
            ['footer_quick_transactions_url', 'Quick link: Transactions URL', '/transactions/history'],
            ['footer_quick_transactions_enabled', 'Show Transactions link (1 = yes)', '1'],
            ['footer_quick_login_label', 'Quick link: Login label', 'Login'],
            ['footer_quick_login_url', 'Quick link: Login URL', '/login'],
            ['footer_quick_login_enabled', 'Show Login link (1 = yes)', '1'],
            ['footer_quick_register_label', 'Quick link: Register label', 'Register'],
            ['footer_quick_register_url', 'Quick link: Register URL', '/register'],
            ['footer_quick_register_enabled', 'Show Register link (1 = yes)', '1'],
            ['footer_quick_android_label', 'Quick link: Android app label', 'Android App'],
            ['footer_quick_android_url', 'Quick link: Android app URL', '/app/android.apk'],
            ['footer_quick_android_enabled', 'Show Android app link (1 = yes)', '1'],

            ['footer_company_heading', 'Company links heading', 'Company'],
            ['footer_company_about_label', 'Company link: About label', 'About Us'],
            ['footer_company_about_url', 'Company link: About URL', '/about'],
            ['footer_company_about_enabled', 'Show About link (1 = yes)', '1'],
            ['footer_company_faqs_label', 'Company link: FAQs label', 'FAQs'],
            ['footer_company_faqs_url', 'Company link: FAQs URL', '/faqs'],
            ['footer_company_faqs_enabled', 'Show FAQs link (1 = yes)', '1'],
            ['footer_company_blog_label', 'Company link: Blog label', 'Blog'],
            ['footer_company_blog_url', 'Company link: Blog URL', '/blog'],
            ['footer_company_blog_enabled', 'Show Blog link (1 = yes)', '1'],
            ['footer_company_privacy_label', 'Company link: Privacy label', 'Privacy Policy'],
            ['footer_company_privacy_url', 'Company link: Privacy URL', '/privacy'],
            ['footer_company_privacy_enabled', 'Show Privacy link (1 = yes)', '1'],
            ['footer_company_terms_label', 'Company link: Terms label', 'Terms of Service'],
            ['footer_company_terms_url', 'Company link: Terms URL', '/terms'],
            ['footer_company_terms_enabled', 'Show Terms link (1 = yes)', '1'],
            ['footer_company_status_label', 'Company link: Service status label', 'Service Status'],
            ['footer_company_status_url', 'Company link: Service status URL', '/status'],
            ['footer_company_status_enabled', 'Show Service Status link (1 = yes)', '1'],

            ['footer_account_settings_label', 'Account link: Settings label', 'Settings'],
            ['footer_account_settings_url', 'Account link: Settings URL', '/settings'],
            ['footer_account_settings_enabled', 'Show Settings link (1 = yes)', '1'],
            ['footer_account_referrals_label', 'Account link: Referrals label', 'Referrals'],
            ['footer_account_referrals_url', 'Account link: Referrals URL', '/referrals'],
            ['footer_account_referrals_enabled', 'Show Referrals link (1 = yes)', '1'],
            ['footer_account_deposit_label', 'Account link: Deposit label', 'Deposit'],
            ['footer_account_deposit_url', 'Account link: Deposit URL', '/deposits/create'],
            ['footer_account_deposit_enabled', 'Show Deposit link (1 = yes)', '1'],
            ['footer_account_withdraw_label', 'Account link: Withdraw label', 'Withdraw'],
            ['footer_account_withdraw_url', 'Account link: Withdraw URL', '/withdraw'],
            ['footer_account_withdraw_enabled', 'Show Withdraw link (1 = yes)', '1'],
            ['footer_account_guest_label', 'Guest account link label', 'My Account'],
            ['footer_account_guest_url', 'Guest account link URL', '/login'],
            ['footer_account_guest_enabled', 'Show guest account link (1 = yes)', '1'],

            ['contact_phone_url', 'Footer phone link', 'tel:+2349016740523'],
            ['contact_telegram_label', 'Footer Telegram label', 'Telegram Support'],
            ['contact_telegram_url', 'Footer Telegram link', 'https://t.me/TradewithkayxchangeBOT'],
            ['contact_telegram_enabled', 'Show Telegram contact (1 = yes)', '1'],
        ];

        foreach ($items as [$key, $label, $value]) {
            DB::table('site_contents')->insertOrIgnore([
                'key' => $key,
                'group' => 'footer',
                'label' => $label,
                'value' => $value,
                'updated_at' => now(),
                'created_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        $keys = [
            'footer_brand_name', 'footer_quick_heading', 'footer_account_heading', 'footer_contact_heading',
            'footer_copyright', 'footer_trust_badge',
            'footer_quick_dashboard_label', 'footer_quick_dashboard_url', 'footer_quick_dashboard_enabled',
            'footer_quick_home_label', 'footer_quick_home_url', 'footer_quick_home_enabled',
            'footer_quick_rates_label', 'footer_quick_rates_url', 'footer_quick_rates_enabled',
            'footer_quick_buy_label', 'footer_quick_buy_url', 'footer_quick_buy_enabled',
            'footer_quick_sell_label', 'footer_quick_sell_url', 'footer_quick_sell_enabled',
            'footer_quick_transactions_label', 'footer_quick_transactions_url', 'footer_quick_transactions_enabled',
            'footer_quick_login_label', 'footer_quick_login_url', 'footer_quick_login_enabled',
            'footer_quick_register_label', 'footer_quick_register_url', 'footer_quick_register_enabled',
            'footer_quick_android_label', 'footer_quick_android_url', 'footer_quick_android_enabled',
            'footer_company_heading',
            'footer_company_about_label', 'footer_company_about_url', 'footer_company_about_enabled',
            'footer_company_faqs_label', 'footer_company_faqs_url', 'footer_company_faqs_enabled',
            'footer_company_blog_label', 'footer_company_blog_url', 'footer_company_blog_enabled',
            'footer_company_privacy_label', 'footer_company_privacy_url', 'footer_company_privacy_enabled',
            'footer_company_terms_label', 'footer_company_terms_url', 'footer_company_terms_enabled',
            'footer_company_status_label', 'footer_company_status_url', 'footer_company_status_enabled',
            'footer_account_settings_label', 'footer_account_settings_url', 'footer_account_settings_enabled',
            'footer_account_referrals_label', 'footer_account_referrals_url', 'footer_account_referrals_enabled',
            'footer_account_deposit_label', 'footer_account_deposit_url', 'footer_account_deposit_enabled',
            'footer_account_withdraw_label', 'footer_account_withdraw_url', 'footer_account_withdraw_enabled',
            'footer_account_guest_label', 'footer_account_guest_url', 'footer_account_guest_enabled',
            'contact_phone_url',
            'contact_telegram_label', 'contact_telegram_url', 'contact_telegram_enabled',
        ];

        DB::table('site_contents')->whereIn('key', $keys)->delete();
    }
};

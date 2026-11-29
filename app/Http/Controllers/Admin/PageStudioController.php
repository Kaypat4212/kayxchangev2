<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SitePageCopy;
use Illuminate\Http\Request;

class PageStudioController extends Controller
{
    private const PAGES = [
        'home' => ['Homepage', '/'], 'about' => ['About', '/about'], 'faqs' => ['FAQs', '/faqs'],
        'privacy' => ['Privacy policy', '/privacy'], 'terms' => ['Terms', '/terms'],
        'resources.index' => ['Resources and guides', '/resources'], 'rates.crypto' => ['Crypto rates', '/crypto-rates'],
        'calc.index' => ['Rate calculator', '/rate-calculator'], 'giftcard.rates' => ['Gift card rates', '/gift-card-rates'],
        'install.app.public' => ['Install app', '/install-app'], 'dashboard' => ['User dashboard', '/dashboard'],
        'buy' => ['Buy crypto', '/buy'], 'sell.form' => ['Sell crypto', '/sell'], 'swap' => ['Swap crypto', '/swap'],
        'deposits.index' => ['Naira deposits', '/deposits'], 'withdraw' => ['Naira withdrawal', '/withdraw/form'],
        'wallet.index' => ['Wallet overview', '/wallet'], 'wallet.usd' => ['USD wallet', '/wallet/usd'],
        'wallet.crypto' => ['Crypto wallet', '/wallet/crypto'], 'wallet.deposit' => ['Crypto deposit', '/wallet/deposit'],
        'wallet.withdraw' => ['Crypto withdrawal', '/wallet/withdraw'], 'wallet.history' => ['Wallet history', '/wallet/history'],
        'wallet.naira-activity' => ['Naira wallet activity', '/wallet/naira-activity'],
        'transactions.history' => ['Transaction history', '/transactions/history'], 'profile.edit' => ['Profile', '/profile'],
        'tools.index' => ['Tools', '/tools'], 'bills.index' => ['Bills and utilities', '/bills'],
        'gift-cards.index' => ['Gift cards', '/gift-cards'], 'virtual-cards.index' => ['Virtual cards', '/virtual-cards'],
        'forum.index' => ['Community', '/forum'], 'settings.index' => ['Account settings', '/settings'],
        'settings.telegram' => ['Telegram settings', '/settings/telegram'], 'service.status' => ['Platform status', '/status'],
        'login' => ['Sign in', '/login'], 'register' => ['Create account', '/register'],
        'verification.notice' => ['Verify email', '/verify-email'], 'password.request' => ['Reset password', '/forgot-password'],
    ];

    public function index()
    {
        $copies = SitePageCopy::whereIn('page_key', array_keys(self::PAGES))->get()->keyBy('page_key');
        return view('admin.page-studio.index', ['pages' => self::PAGES, 'copies' => $copies]);
    }

    public function update(Request $request, string $pageKey)
    {
        abort_unless(array_key_exists($pageKey, self::PAGES), 404);
        $data = $request->validate([
            'headline' => ['nullable', 'string', 'max:160'],
            'intro' => ['nullable', 'string', 'max:300'],
            'body' => ['nullable', 'string', 'max:10000'],
            'seo_title' => ['nullable', 'string', 'max:100'],
            'seo_description' => ['nullable', 'string', 'max:180'],
        ]);
        SitePageCopy::updateOrCreate(['page_key' => $pageKey], [...$data, 'updated_by' => $request->user()->id]);
        return back()->with('success', self::PAGES[$pageKey][0] . ' page copy saved.');
    }
}

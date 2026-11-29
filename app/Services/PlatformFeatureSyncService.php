<?php

namespace App\Services;

use App\Models\AdminSetting;
use App\Models\CryptoRate;

/**
 * Single current source for customer-facing feature menus and promotion cards.
 * Feature visibility is derived from the service's actual admin controls.
 */
class PlatformFeatureSyncService
{
    public function catalog(): array
    {
        $billsAvailable = false;
        try {
            $billProviders = app(BillPaymentProviderService::class);
            $billsAvailable = $billProviders->billPaymentsEnabled() && $billProviders->providers() !== [];
        } catch (\Throwable) {
            // A missing provider configuration should hide the service, not break the bot.
        }

        $hasRates = CryptoRate::query()->exists();
        $giftPurchase = filter_var(AdminSetting::getSetting('gift_cards_enabled', '0'), FILTER_VALIDATE_BOOLEAN);
        $giftSale = filter_var(AdminSetting::getSetting('gift_card_sales_enabled', '0'), FILTER_VALIDATE_BOOLEAN);

        return [
            'buy' => ['title' => 'Buy crypto', 'description' => 'Buy a supported coin using the current KayXchange quote and follow your order status.', 'icon' => 'bi-cart-check', 'emoji' => '🛒', 'url' => '/buy', 'enabled' => $hasRates],
            'sell' => ['title' => 'Sell crypto', 'description' => 'Sell supported crypto through the guided order flow. Review, payment and settlement depend on the order status.', 'icon' => 'bi-arrow-down-left-circle', 'emoji' => '💱', 'url' => '/sell', 'enabled' => $hasRates],
            'wallet' => ['title' => 'NGN wallet', 'description' => 'View your Naira balance, deposits, withdrawals and account activity.', 'icon' => 'bi-wallet2', 'emoji' => '👛', 'url' => '/wallet', 'enabled' => true],
            'crypto_deposit' => ['title' => 'Crypto deposits', 'description' => 'Create a supported crypto deposit and track its payment status.', 'icon' => 'bi-box-arrow-in-down', 'emoji' => '₿', 'url' => '/wallet/deposit', 'enabled' => AdminSetting::getSetting('nowpayments_enabled', '0') === '1'],
            'crypto_withdrawal' => ['title' => 'Crypto withdrawals', 'description' => 'Submit a crypto withdrawal request when the service is enabled; requests may require review.', 'icon' => 'bi-send', 'emoji' => '📤', 'url' => '/wallet/withdraw', 'enabled' => AdminSetting::getSetting('nowpayments_crypto_withdrawals_enabled', '0') === '1'],
            'swap' => ['title' => 'Crypto swaps', 'description' => 'Convert supported crypto assets when swap service and liquidity are available.', 'icon' => 'bi-arrow-left-right', 'emoji' => '🔁', 'url' => '/swap', 'enabled' => AdminSetting::getSetting('cryptomus_convert_enabled', '1') === '1' || AdminSetting::getSetting('nowpayments_conversion_enabled', '0') === '1'],
            'gift_cards' => ['title' => 'Gift cards', 'description' => 'Buy supported gift cards at current admin-set rates and track order fulfillment.', 'icon' => 'bi-gift', 'emoji' => '🎁', 'url' => '/gift-cards', 'enabled' => $giftPurchase],
            'gift_card_sales' => ['title' => 'Sell gift cards', 'description' => 'Submit an eligible gift card for review and track the decision.', 'icon' => 'bi-credit-card-2-front', 'emoji' => '💳', 'url' => '/gift-cards', 'enabled' => $giftSale],
            'bills' => ['title' => 'Bills and airtime', 'description' => 'Pay supported airtime and data services when an active provider is configured.', 'icon' => 'bi-lightning-charge', 'emoji' => '⚡', 'url' => '/bills', 'enabled' => $billsAvailable],
            'tools' => ['title' => 'Digital tools', 'description' => 'Use the available utility and developer tools in the platform workspace.', 'icon' => 'bi-tools', 'emoji' => '🧰', 'url' => '/tools', 'enabled' => (string) (AdminSetting::getSetting('tools_page_enabled') ?? '1') === '1'],
            'virtual_cards' => ['title' => 'Virtual cards', 'description' => 'Request and manage virtual card services when enabled by the platform.', 'icon' => 'bi-credit-card', 'emoji' => '💳', 'url' => '/virtual-cards', 'enabled' => AdminSetting::getSetting('virtual_cards_enabled', '0') === '1'],
            'portfolio' => ['title' => 'Crypto portfolio', 'description' => 'See supported crypto holdings and their estimated market value.', 'icon' => 'bi-pie-chart', 'emoji' => '📈', 'url' => '/portfolio', 'enabled' => true],
            'rates' => ['title' => 'Live rates and calculator', 'description' => 'Check current platform rates and estimate a trade before placing an order.', 'icon' => 'bi-graph-up-arrow', 'emoji' => '📊', 'url' => '/rate-calculator', 'enabled' => true],
            'history' => ['title' => 'Transactions and activity', 'description' => 'Review your transaction history and wallet activity.', 'icon' => 'bi-clock-history', 'emoji' => '📜', 'url' => '/transactions/history', 'enabled' => true],
            'reseller' => ['title' => 'Reseller API and panel', 'description' => 'Apply for a partner account to access indicative rates and admin-reviewed order requests.', 'icon' => 'bi-diagram-3', 'emoji' => '🤝', 'url' => '/reseller', 'enabled' => AdminSetting::getSetting('reseller_enabled', '0') === '1'],
            'resources' => ['title' => 'Guides and resources', 'description' => 'Read guides for deposits, trades, withdrawals and account features.', 'icon' => 'bi-journal-text', 'emoji' => '📚', 'url' => '/resources', 'enabled' => true],
        ];
    }

    public function enabled(): array
    {
        return array_filter($this->catalog(), fn (array $feature) => $feature['enabled']);
    }

    public function promoted(): array
    {
        $keys = json_decode((string) AdminSetting::getSetting('platform_feature_showcase_keys', '[]'), true);
        if (!is_array($keys)) return [];
        $enabled = $this->enabled();
        return array_intersect_key($enabled, array_flip(array_map('strval', $keys)));
    }

    public function syncPromotions(array $selectedKeys): array
    {
        $catalog = $this->catalog();
        $keys = array_values(array_unique(array_filter(array_map('strval', $selectedKeys), fn ($key) => isset($catalog[$key]) && $catalog[$key]['enabled'])));
        AdminSetting::set('platform_feature_showcase_keys', json_encode($keys, JSON_UNESCAPED_SLASHES));
        AdminSetting::set('platform_feature_sync_at', now()->toIso8601String());
        return $keys;
    }

    public function syncedAt(): ?string
    {
        $value = AdminSetting::getSetting('platform_feature_sync_at');
        return is_string($value) && $value !== '' ? $value : null;
    }
}

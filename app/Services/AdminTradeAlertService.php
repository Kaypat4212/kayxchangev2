<?php

namespace App\Services;

use App\Models\BuyTrade;
use App\Models\Notification;
use App\Models\SellTrade;
use App\Models\User;
use App\Mail\PendingTradeEscalationMail;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class AdminTradeAlertService
{
    protected ?string $token;
    protected ?string $chatId;

    public function __construct()
    {
        $this->token = config('services.telegram.token')
            ?: env('TELEGRAM_BOT_TOKEN')
            ?: env('KAYXCHANGE_TELEGRAM_BOT_TOKEN');

        $this->chatId = config('services.telegram.chat_id')
            ?: env('TELEGRAM_CHAT_ID')
            ?: env('KAYXCHANGE_TELEGRAM_CHAT_ID');
    }

    public function sendTriggeredAlert(string $tradeType, array $data = []): void
    {
        if (!config('trade_alerts.enabled', true)) {
            return;
        }

        if (!$this->shouldNotifyTradeType($tradeType)) {
            return;
        }

        $risk = $this->buildRiskSignals($tradeType, $data);
        $nairaAmount = $this->toFloat($data['naira_amount'] ?? null);
        $highValueThreshold = (float) config('trade_alerts.high_value_ngn_threshold', 500000);
        $isHighValue = $nairaAmount >= $highValueThreshold;

        $badgeParts = ['TRIGGERED'];
        if ($isHighValue) {
            $badgeParts[] = 'HIGH_VALUE';
        }
        if ($risk['is_high_risk']) {
            $badgeParts[] = 'HIGH_RISK';
        }
        if ($risk['duplicate_wallet']) {
            $badgeParts[] = 'DUPLICATE_WALLET';
        }

        $badgeText = implode(', ', $badgeParts);
        $title = 'New ' . strtoupper($tradeType) . ' Trade Triggered';

        $lines = [
            'Badge: ' . $badgeText,
            'Trade Type: ' . strtoupper($tradeType),
            'Reference: ' . ($data['reference'] ?? 'N/A'),
            'User: ' . ($data['user_name'] ?? 'N/A') . ' (' . ($data['user_email'] ?? 'N/A') . ')',
            'Coin: ' . ($data['coin'] ?? 'N/A'),
            'Amount (USD): ' . ($data['usd_amount'] ?? 'N/A'),
            'Amount (NGN): ' . ($data['naira_amount'] ?? 'N/A'),
            (strtolower($tradeType) === 'buy' ? 'Buyer receiving wallet (send purchased crypto here): ' : 'Platform receiving wallet: ')
                . ($data['wallet_address'] ?? 'N/A'),
            'User sending wallet: ' . ($data['sender_wallet_address'] ?? 'Not provided'),
            'Network: ' . ($data['network'] ?? 'N/A'),
            'Payout choice: ' . ($data['payout_method'] ?? 'N/A'),
            'Payout destination: ' . ($data['payout_destination'] ?? 'N/A'),
            'Status: ' . ($data['status'] ?? 'pending'),
            'Fraud Score: ' . $risk['score'] . '/100 (' . strtoupper($risk['level']) . ')',
            'Risk Signals: ' . (!empty($risk['signals']) ? implode(', ', $risk['signals']) : 'None'),
            'Time: ' . now()->format('Y-m-d H:i:s'),
        ];

        $message = "🚨 *{$title}*\n\n" . implode("\n", array_map(fn ($line) => $this->escapeMarkdown($line), $lines));

        $tradeUrl = rtrim((string) config('app.url'), '/') . '/admin/trades?ref=' . urlencode((string) ($data['reference'] ?? ''));
        $tradeId  = $data['trade_id'] ?? null;

        $actionButtons = [
            [
                ['text' => '🌐 Open Trade', 'url' => $tradeUrl],
                ['text' => '🔔 Notifications', 'url' => rtrim((string) config('app.url'), '/') . '/admin/notifications?status=unread'],
            ],
        ];

        // Add approve/reject quick-action buttons for sell, buy, and withdrawal trades (when trade_id is provided)
        if ($tradeId) {
            $type = strtolower($tradeType);
            if (in_array($type, ['sell', 'buy', 'withdrawal'])) {
                $actionButtons[] = [
                    ['text' => '✅ Approve',  'callback_data' => "approve_{$type}:{$tradeId}"],
                    ['text' => '❌ Reject',   'callback_data' => "reject_{$type}:{$tradeId}"],
                ];
            }
        }

        $this->sendTelegram($message, $this->chatId, $actionButtons);

        if ($isHighValue) {
            $vipChatId = (string) config('trade_alerts.vip_chat_id', '');
            if (!empty($vipChatId)) {
                $this->sendTelegram("💎 *VIP ROUTED ALERT*\n\n" . $message, $vipChatId, $actionButtons);
            }
        }

        // Dedicated high-risk escalation alert (separate channel, more prominent)
        if ($risk['is_high_risk']) {
            try {
                $this->sendHighRiskEscalationAlert($tradeType, $data, $risk);
            } catch (\Throwable $e) {
                Log::warning('AdminTradeAlertService: high-risk escalation failed', ['error' => $e->getMessage()]);
            }
        }

        Notification::createBroadcast(
            'trade_update',
            $title,
            'Ref: ' . ($data['reference'] ?? 'N/A')
                . ' | ' . ($data['coin'] ?? 'N/A')
                . ' | User: ' . ($data['user_name'] ?? 'N/A')
                . ' | Badge: ' . $badgeText,
            [
                'badge' => $badgeText,
                'trade_type' => strtoupper($tradeType),
                'reference' => $data['reference'] ?? null,
                'user_name' => $data['user_name'] ?? null,
                'user_email' => $data['user_email'] ?? null,
                'coin' => $data['coin'] ?? null,
                'usd_amount' => $data['usd_amount'] ?? null,
                'naira_amount' => $data['naira_amount'] ?? null,
                'wallet_address' => $data['wallet_address'] ?? null,
                'sender_wallet_address' => $data['sender_wallet_address'] ?? null,
                'network' => $data['network'] ?? null,
                'status' => $data['status'] ?? 'pending',
                'fraud_score' => $risk['score'],
                'fraud_level' => $risk['level'],
                'risk_signals' => $risk['signals'],
                'is_high_value' => $isHighValue,
            ]
        );
    }

    public function sendStatusChangeAlert(string $tradeType, array $data = []): void
    {
        if (!config('trade_alerts.enabled', true) || !config('trade_alerts.notify_status_changes', true)) {
            return;
        }

        $title = strtoupper($tradeType) . ' Status Updated';
        $message = "🔔 *" . $this->escapeMarkdown($title) . "*\n\n"
            . $this->escapeMarkdown('Reference: ' . ($data['reference'] ?? 'N/A')) . "\n"
            . $this->escapeMarkdown('User: ' . ($data['user_name'] ?? 'N/A')) . "\n"
            . $this->escapeMarkdown('Old Status: ' . ($data['old_status'] ?? 'N/A')) . "\n"
            . $this->escapeMarkdown('New Status: ' . ($data['new_status'] ?? 'N/A'));

        if (strtolower($tradeType) === 'sell' && strtolower((string) ($data['new_status'] ?? '')) === 'completed') {
            $message .= "\n" . $this->escapeMarkdown('Payout choice: ' . ($data['payout_method'] ?? 'N/A'))
                . "\n" . $this->escapeMarkdown('Payout destination: ' . ($data['payout_destination'] ?? 'N/A'))
                . "\n" . $this->escapeMarkdown('Payout amount (NGN): ₦' . ($data['naira_amount'] ?? 'N/A'));
        }

        $this->sendTelegram($message);
        Notification::createBroadcast('trade_update', $title, 'Ref: ' . ($data['reference'] ?? 'N/A') . ' status changed.', [
            'badge' => 'STATUS_CHANGE',
            'trade_type' => strtoupper($tradeType),
            'reference' => $data['reference'] ?? null,
            'old_status' => $data['old_status'] ?? null,
            'new_status' => $data['new_status'] ?? null,
        ]);
    }

    public function sendEscalationAlert(string $tradeType, array $data = []): void
    {
        if (!config('trade_alerts.enabled', true)) {
            return;
        }

        $title    = 'PENDING TRADE ESCALATION';
        $ref      = $data['reference'] ?? 'N/A';
        $tradeId  = $data['trade_id'] ?? null;
        $baseUrl  = rtrim((string) config('app.url'), '/');

        // Build direct admin link: prefer specific trade page, fall back to filtered list
        $tradeUrl = $tradeId
            ? $baseUrl . '/admin/trades/' . $tradeId
            : $baseUrl . '/admin/trades?ref=' . urlencode((string) $ref);

        $message = "⏰ *" . $this->escapeMarkdown($title) . "*\n\n"
            . $this->escapeMarkdown('Trade Type: ' . strtoupper($tradeType)) . "\n"
            . $this->escapeMarkdown('Reference: ' . $ref) . "\n"
            . $this->escapeMarkdown('User: ' . ($data['user_name'] ?? 'N/A')) . "\n"
            . $this->escapeMarkdown('Pending Minutes: ' . ($data['pending_minutes'] ?? 'N/A')) . "\n"
            . $this->escapeMarkdown('Amount (NGN): ₦' . ($data['naira_amount'] ?? 'N/A')) . "\n"
            . $this->escapeMarkdown('🔗 Trade Link: ' . $tradeUrl);

        $buttons = [
            [
                ['text' => '🔍 Review Trade', 'url' => $tradeUrl],
                ['text' => '🔔 Notifications', 'url' => $baseUrl . '/admin/notifications?status=unread'],
            ],
        ];

        // Approve/reject quick actions when trade_id is available
        if ($tradeId && in_array(strtolower($tradeType), ['sell', 'buy'])) {
            $type = strtolower($tradeType);
            $buttons[] = [
                ['text' => '✅ Approve', 'callback_data' => "approve_{$type}:{$tradeId}"],
                ['text' => '❌ Reject',  'callback_data' => "reject_{$type}:{$tradeId}"],
            ];
        }

        $this->sendTelegram($message, $this->chatId, $buttons);

        $escChatId = (string) config('trade_alerts.escalation_chat_id', '');
        if (!empty($escChatId) && $escChatId !== $this->chatId) {
            $this->sendTelegram("🚨 *ESCALATION CHANNEL*\n\n" . $message, $escChatId, $buttons);
        }

        // ── Send escalation email ─────────────────────────────────────────────
        $emailList = (string) config('trade_alerts.escalation_email', '');
        if (!empty($emailList)) {
            $addresses = array_filter(array_map('trim', explode(',', $emailList)));
            foreach ($addresses as $address) {
                try {
                    Mail::to($address)->send(new PendingTradeEscalationMail($tradeType, $data, $tradeUrl));
                } catch (\Throwable $e) {
                    Log::warning('AdminTradeAlertService: escalation email failed', [
                        'to'    => $address,
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }

        Notification::createBroadcast('warning', $title, 'Ref: ' . $ref . ' pending too long.', [
            'badge'           => 'SLA_ESCALATED',
            'trade_type'      => strtoupper($tradeType),
            'reference'       => $ref,
            'pending_minutes' => $data['pending_minutes'] ?? null,
            'trade_url'       => $tradeUrl,
        ]);
    }

    protected function sendTelegram(string $message, ?string $chatId = null, ?array $inlineKeyboard = null): void
    {
        $targetChatId = $chatId ?: $this->chatId;

        if (empty($this->token) || empty($targetChatId)) {
            Log::warning('AdminTradeAlertService: Telegram credentials missing.');
            return;
        }

        try {
            $payload = [
                'chat_id' => $targetChatId,
                'text' => $message,
                'parse_mode' => 'MarkdownV2',
                'disable_web_page_preview' => true,
            ];

            if (!empty($inlineKeyboard)) {
                $payload['reply_markup'] = ['inline_keyboard' => $inlineKeyboard];
            }

            $response = Http::timeout(4)->post("https://api.telegram.org/bot{$this->token}/sendMessage", $payload);

            if (! $response->successful()) {
                Log::warning('AdminTradeAlertService: Telegram send failed', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);
            }
        } catch (\Throwable $e) {
            Log::error('AdminTradeAlertService: Telegram exception', [
                'error' => $e->getMessage(),
            ]);
        }
    }

    protected function escapeMarkdown(string $text): string
    {
        return preg_replace('/([_\*\[\]\(\)~`>#+\-=|{}.!\\\\])/', '\\\\$1', $text) ?? $text;
    }

    protected function shouldNotifyTradeType(string $tradeType): bool
    {
        return match (strtolower($tradeType)) {
            'buy' => (bool) config('trade_alerts.notify_new_buy', true),
            'sell' => (bool) config('trade_alerts.notify_new_sell', true),
            'withdrawal' => (bool) config('trade_alerts.notify_new_withdrawal', true),
            default => true,
        };
    }

    protected function buildRiskSignals(string $tradeType, array $data): array
    {
        $score = 0;
        $signals = [];

        $naira = $this->toFloat($data['naira_amount'] ?? null);
        $highValueThreshold = (float) config('trade_alerts.high_value_ngn_threshold', 500000);
        if ($naira >= $highValueThreshold) {
            $score += 25;
            $signals[] = 'high_value_amount';
        }

        $userId = isset($data['user_id']) ? (int) $data['user_id'] : 0;
        if ($userId > 0) {
            $user = User::find($userId);
            if ($user && $user->created_at && $user->created_at->gt(now()->subDays(7))) {
                $score += 20;
                $signals[] = 'new_account_under_7_days';
            }

            if ($user) {
                $tradeCount = BuyTrade::where('user_id', $userId)->count() + SellTrade::where('user_id', $userId)->count();
                if ($tradeCount <= 1) {
                    $score += 10;
                    $signals[] = 'first_or_second_trade';
                }
            }
        }

        $duplicateWallet = false;
        $walletAddress = trim((string) ($data['wallet_address'] ?? ''));
        if ($walletAddress !== '' && strtoupper($walletAddress) !== 'N/A') {
            $buyDup = BuyTrade::where('wallet_address', $walletAddress)
                ->where('user_id', '!=', $userId)
                ->where('created_at', '>=', now()->subDays(30))
                ->exists();
            $sellDup = SellTrade::where('wallet_address', $walletAddress)
                ->where('user_id', '!=', $userId)
                ->where('created_at', '>=', now()->subDays(30))
                ->exists();
            $duplicateWallet = $buyDup || $sellDup;
            if ($duplicateWallet) {
                $score += 30;
                $signals[] = 'wallet_seen_on_other_account';
            }
        }

        $reference = trim((string) ($data['reference'] ?? ''));
        if ($reference !== '') {
            $dupRefBuy = BuyTrade::where('transaction_ref', $reference)->where('created_at', '>=', now()->subDays(30))->count();
            $dupRefSell = SellTrade::where('transaction_ref', $reference)->where('created_at', '>=', now()->subDays(30))->count();
            if (($dupRefBuy + $dupRefSell) > 1) {
                $score += 40;
                $signals[] = 'duplicate_reference';
            }
        }

        $score = min($score, 100);
        $highRiskThreshold = (int) config('trade_alerts.high_risk_score_threshold', 60);
        $level = $score >= $highRiskThreshold ? 'high' : ($score >= 35 ? 'medium' : 'low');

        return [
            'score' => $score,
            'signals' => $signals,
            'level' => $level,
            'is_high_risk' => $score >= $highRiskThreshold,
            'duplicate_wallet' => $duplicateWallet,
        ];
    }

    protected function toFloat($value): float
    {
        if (is_numeric($value)) {
            return (float) $value;
        }
        if (is_string($value)) {
            $clean = str_replace([',', '₦', '$', ' '], '', $value);
            return is_numeric($clean) ? (float) $clean : 0.0;
        }
        return 0.0;
    }

    public function shouldEscalate(string $cacheKey): bool
    {
        if (Cache::has($cacheKey)) {
            return false;
        }
        Cache::put($cacheKey, true, now()->addHours(12));
        return true;
    }

    /**
     * Send a Telegram escalation alert for high-risk trades to the escalation channel.
     * Called automatically from sendTriggeredAlert() when fraud score >= threshold.
     */
    public function sendHighRiskEscalationAlert(string $tradeType, array $data, array $risk): void
    {
        if (!config('trade_alerts.enabled', true)) {
            return;
        }

        $escChatId = (string) config('trade_alerts.escalation_chat_id', '');
        if (empty($escChatId)) {
            $escChatId = $this->chatId;
        }
        if (empty($escChatId)) {
            return;
        }

        $signals = !empty($risk['signals']) ? implode(', ', $risk['signals']) : 'None';
        $tradeId = $data['trade_id'] ?? null;

        $lines = [
            '🔴 FRAUD SCORE: ' . $risk['score'] . '/100 (' . strtoupper($risk['level']) . ')',
            'Trade Type: ' . strtoupper($tradeType),
            'Ref: ' . ($data['reference'] ?? 'N/A'),
            'User: ' . ($data['user_name'] ?? 'N/A') . ' (' . ($data['user_email'] ?? 'N/A') . ')',
            'Amount (NGN): ' . ($data['naira_amount'] ?? 'N/A'),
            'Risk Signals: ' . $signals,
            'Time: ' . now()->format('Y-m-d H:i:s'),
        ];

        $message = "🚨🚨 *HIGH\\-RISK TRADE ESCALATION*\n\n"
            . implode("\n", array_map(fn($l) => $this->escapeMarkdown($l), $lines));

        $buttons = [
            [
                ['text' => '🌐 View Trade', 'url' => rtrim((string) config('app.url'), '/') . '/admin/trades?ref=' . urlencode((string) ($data['reference'] ?? ''))],
                ['text' => '🔔 Notifications', 'url' => rtrim((string) config('app.url'), '/') . '/admin/notifications?status=unread'],
            ],
        ];

        if ($tradeId && in_array(strtolower($tradeType), ['sell', 'buy', 'withdrawal'])) {
            $type = strtolower($tradeType);
            $buttons[] = [
                ['text' => '✅ Approve', 'callback_data' => "approve_{$type}:{$tradeId}"],
                ['text' => '❌ Reject',  'callback_data' => "reject_{$type}:{$tradeId}"],
            ];
        }

        $this->sendTelegram($message, $escChatId, $buttons);
    }

    /**
     * Send a Telegram alert to admins when a user opens/escalates a support chat.
     * Should be called from ChatController when a new user message arrives.
     *
     * @param  \App\Models\User  $user          The user who sent the support message
     * @param  string            $preview       First 200 chars of the message
     * @param  int               $unreadCount   Total unread messages from this user
     */
    public function sendSupportChatAlert(User $user, string $preview, int $unreadCount = 1): void
    {
        if (!config('trade_alerts.enabled', true)) {
            return;
        }

        if (empty($this->token) || empty($this->chatId)) {
            return;
        }

        $lines = [
            'User: ' . $user->name . ' (' . $user->email . ')',
            'Unread messages: ' . $unreadCount,
            'Message: ' . substr($preview, 0, 200),
            'Time: ' . now()->format('Y-m-d H:i:s'),
        ];

        $message = "💬 *New Support Message*\n\n"
            . implode("\n", array_map(fn($l) => $this->escapeMarkdown($l), $lines));

        $baseUrl = rtrim((string) config('app.url'), '/');
        // Strip trailing /public if APP_URL was set to the public sub-path
        $baseUrl = preg_replace('#/public$#', '', $baseUrl);
        $adminChatUrl = $baseUrl . '/admin/chat/' . $user->id;

        $buttons = [
            [
                ['text' => '💬 Open Chat',     'url' => $adminChatUrl],
                ['text' => '👤 User Profile',  'url' => rtrim((string) config('app.url'), '/') . '/admin/users/' . $user->id],
            ],
        ];

        $this->sendTelegram($message, $this->chatId, $buttons);
    }
}

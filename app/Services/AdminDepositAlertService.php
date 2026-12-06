<?php

namespace App\Services;

use App\Listeners\TrackOutboundMail;
use App\Models\AdminSetting;
use App\Models\CryptoDeposit;
use App\Models\Deposit;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class AdminDepositAlertService
{
    public function cryptoStatusChanged(?CryptoDeposit $deposit, string $oldStatus, string $newStatus, float $oldReceived, float $newReceived, string $oldProviderStatus, string $newProviderStatus): void
    {
        if (!$deposit) return;

        try {
            $deposit->loadMissing('user');
            $receivedChanged = abs($newReceived - $oldReceived) >= 0.00000001;
            $statusChanged = $newStatus !== $oldStatus;
            $providerChanged = $newProviderStatus !== $oldProviderStatus;
            $title = match ($newStatus) {
                'awaiting_admin_review' => 'Crypto deposit received — review required',
                'completed' => 'Crypto deposit credited',
                default => ($statusChanged ? 'Crypto deposit status changed' : 'Crypto transfer update received'),
            };
            $parts = [
                'Deposit #' . $deposit->id . ' · ' . strtoupper((string) $deposit->currency),
                'User: ' . ($deposit->user?->name ?: 'Unknown user') . ' (' . ($deposit->user?->email ?: 'no email') . ')',
            ];
            if ($statusChanged) $parts[] = 'Status: ' . ($oldStatus ?: 'unknown') . ' → ' . ($newStatus ?: 'unknown');
            if ($providerChanged) $parts[] = 'Transfer status: ' . ($newProviderStatus ?: 'unknown');
            if ($receivedChanged || in_array($newStatus, ['awaiting_admin_review', 'completed'], true)) {
                $parts[] = 'Received: ' . number_format($newReceived, 8, '.', '') . ' ' . strtoupper((string) $deposit->currency);
            }
            if ($deposit->transaction_hash) $parts[] = 'Transaction hash: ' . $deposit->transaction_hash;
            $parts[] = 'Reference: CRYPTO-DEP-' . $deposit->id;
            $parts[] = $newStatus === 'completed'
                ? 'The deposit has been credited. Open the record to review settlement details.'
                : 'Review and take action on the crypto deposit queue.';
            if ($newStatus === 'completed') {
                $ngnCredited = (float) ($deposit->ngn_credited_amount ?? 0);
                $parts[] = $ngnCredited > 0
                    ? 'Credited to user: ₦' . number_format($ngnCredited, 2)
                    : 'Credited to user: ' . number_format((float) $deposit->received_amount, 8, '.', '') . ' ' . strtoupper((string) $deposit->currency);
            }
            $url = url('/admin/manual-crypto-deposits#crypto-deposit-' . $deposit->id);
            $message = implode("\n", $parts);

            foreach (User::query()->where('is_admin', true)->pluck('id') as $adminId) {
                Notification::create([
                    'type' => $newStatus === 'awaiting_admin_review' ? 'warning' : 'info',
                    'title' => $title,
                    'message' => $message,
                    'data' => [
                        'type' => 'crypto_deposit_status_changed',
                        'deposit_id' => $deposit->id,
                        'old_status' => $oldStatus,
                        'status' => $newStatus,
                        'received_amount' => $newReceived,
                        'currency' => strtoupper((string) $deposit->currency),
                        'url' => $url,
                    ],
                    'admin_id' => (int) $adminId,
                    'is_broadcast' => false,
                    'is_read' => false,
                ]);
            }

            if (in_array($newStatus, ['awaiting_admin_review', 'completed'], true)) {
                $milestone = $newStatus === 'completed' ? 'credited' : 'received';
                $paymentData = $deposit->payment_data ?? [];
                $sent = data_get($paymentData, 'admin_status_email_sent.' . $milestone, []);
                $sent = is_array($sent) ? $sent : [];
                $recipients = User::query()->where('is_admin', true)->whereNotNull('email')->pluck('email')->filter()->unique()->values()->all();
                $fallbackEmail = config('mail.admin_email', env('ADMIN_EMAIL'));
                if (!$recipients && filter_var($fallbackEmail, FILTER_VALIDATE_EMAIL)) $recipients = [$fallbackEmail];

                foreach ($recipients as $recipient) {
                    $emailKey = sha1(strtolower((string) $recipient));
                    if (!empty($sent[$emailKey])) continue;
                    try {
                        if (!in_array((string) config('mail.default'), ['log', 'array'], true)) {
                            Mail::raw($message . "\n\nOpen deposit: " . $url, static function ($mail) use ($recipient, $title, $deposit, $milestone): void {
                                $mail->to($recipient)->subject('[KayXchange] ' . $title . ' · CRYPTO-DEP-' . $deposit->id . ' · ' . $milestone);
                            });
                        }
                        $sent[$emailKey] = now()->toIso8601String();
                        $paymentData['admin_status_email_sent'][$milestone] = $sent;
                        $deposit->payment_data = $paymentData;
                        $deposit->save();
                    } catch (\Throwable $mailException) {
                        TrackOutboundMail::markLatestFailure((string) $recipient, '[KayXchange] ' . $title . ' · CRYPTO-DEP-' . $deposit->id . ' · ' . $milestone, $mailException->getMessage());
                        Log::warning('Admin crypto deposit milestone email failed.', [
                            'deposit_id' => $deposit->id, 'to' => $recipient, 'milestone' => $milestone,
                            'error' => $mailException->getMessage(),
                        ]);
                    }
                }

                try {
                    $telegramMessage = $newStatus === 'completed'
                        ? "✅ Crypto deposit credited\n" . $message . "\nOpen record: " . $url
                        : "🔔 Crypto transfer received — admin review required\n" . $message . "\nReview: " . $url;
                    app(TelegramService::class)->sendToAdminChats(
                        $telegramMessage,
                        ['inline_keyboard' => [[['text' => $newStatus === 'completed' ? 'View credited deposit' : 'Review deposit', 'url' => $url]]]],
                        null
                    );
                } catch (\Throwable $telegramException) {
                    Log::warning('Admin crypto deposit Telegram alert failed.', [
                        'deposit_id' => $deposit->id, 'milestone' => $milestone, 'error' => $telegramException->getMessage(),
                    ]);
                }
            }
        } catch (\Throwable $exception) {
            Log::error('Admin crypto deposit status alert failed.', ['deposit_id' => $deposit->id, 'error' => $exception->getMessage()]);
        }
    }

    public function created(Deposit|CryptoDeposit $deposit): void
    {
        try {
            $deposit->loadMissing('user');
            $user = $deposit->user;
            $isCrypto = $deposit instanceof CryptoDeposit;
            $reference = $isCrypto ? ('CRYPTO-DEP-' . $deposit->id) : ($deposit->transaction_ref ?: ('DEP-' . $deposit->id));
            $amount = $isCrypto
                ? (strtolower((string) data_get($deposit->payment_data, 'provider')) === 'manual'
                    ? number_format((float) ($deposit->expectedCryptoAmount() ?? 0), 8) . ' ' . strtoupper((string) $deposit->currency) . ' expected'
                    : ('$' . number_format($deposit->invoiceUsdAmount(), 2) . ' USD invoice'
                        . ($deposit->expectedCryptoAmount() !== null
                            ? ' · expected ' . number_format((float) $deposit->expectedCryptoAmount(), 8) . ' ' . strtoupper((string) $deposit->currency)
                            : ' · crypto amount pending provider quote')))
                : '₦' . number_format((float) $deposit->amount, 2);
            $method = $isCrypto
                ? strtoupper((string) data_get($deposit->payment_data, 'provider', 'crypto')) . ' crypto deposit'
                : strtoupper((string) ($deposit->payment_method ?: $deposit->gateway ?: 'deposit'));
            $statusUrl = url($isCrypto ? '/admin/manual-crypto-deposits' : '/admin/deposits');
            $title = $isCrypto ? 'New crypto deposit started' : 'New deposit received';
            $detail = implode("\n", [
                'Reference: ' . $reference,
                'User: ' . ($user?->name ?: 'Unknown') . ' (' . ($user?->email ?: 'no email') . ')',
                'Type: ' . $method,
                'Amount: ' . $amount,
                'Status: ' . (string) $deposit->status,
                'Time: ' . optional($deposit->created_at)->format('Y-m-d H:i:s') . ' UTC',
                ...(!$isCrypto && $deposit->proof_of_payment ? ['Payment proof: ' . \Illuminate\Support\Facades\Storage::disk('public')->url($deposit->proof_of_payment)] : []),
            ]);

            // Admin notifications are private records (no customer broadcast).
            $adminIds = User::query()->where('is_admin', true)->pluck('id');
            foreach ($adminIds as $adminId) {
                Notification::create([
                    'type' => 'warning',
                    'title' => $title,
                    'message' => $detail,
                    'data' => ['type' => 'deposit_created', 'deposit_id' => $deposit->id, 'deposit_kind' => $isCrypto ? 'crypto' : 'ngn', 'url' => $statusUrl],
                    'admin_id' => (int) $adminId,
                    'is_broadcast' => false,
                    'is_read' => false,
                ]);
            }

            $emailRecipients = User::query()->where('is_admin', true)->whereNotNull('email')->pluck('email')->filter()->unique()->values()->all();
            $fallbackEmail = config('mail.admin_email', env('ADMIN_EMAIL'));
            if (!$emailRecipients && filter_var($fallbackEmail, FILTER_VALIDATE_EMAIL)) $emailRecipients = [$fallbackEmail];
            foreach ($emailRecipients as $recipient) {
                try {
                    Mail::raw($detail . "\nReview: " . $statusUrl, static function ($message) use ($recipient, $title): void {
                        $message->to($recipient)->subject('[KayXchange] ' . $title);
                    });
                } catch (\Throwable $exception) {
                    Log::warning('Admin deposit alert email failed.', ['deposit_id' => $deposit->id, 'to' => $recipient, 'error' => $exception->getMessage()]);
                }
            }

            $token = (string) (AdminSetting::getSetting('telegram_token', '') ?: config('services.telegram.token') ?: env('KAYXCHANGE_TELEGRAM_BOT_TOKEN', ''));
            $chatIds = array_merge(
                User::query()->where('is_admin', true)->whereNotNull('telegram_chat_id')->pluck('telegram_chat_id')->all(),
                array_filter([env('TELEGRAM_CHAT_ID'), env('KAYXCHANGE_TELEGRAM_CHAT_ID'), env('TELEGRAM_OWNER_CHAT_ID')])
            );
            $chatIds = array_values(array_unique(array_filter(array_map('strval', $chatIds))));
            if ($token !== '') {
                $text = '<b>' . e($title) . "</b>\n" . e($detail);
                foreach ($chatIds as $chatId) {
                    try {
                        $response = Http::timeout(7)->post("https://api.telegram.org/bot{$token}/sendMessage", [
                            'chat_id' => $chatId,
                            'text' => $text,
                            'parse_mode' => 'HTML',
                            'disable_web_page_preview' => true,
                            'reply_markup' => ['inline_keyboard' => [[['text' => 'Review deposit', 'url' => $statusUrl]]]],
                        ]);
                        if (!$response->successful() || !$response->json('ok')) {
                            Log::warning('Admin deposit alert Telegram delivery failed.', ['deposit_id' => $deposit->id, 'chat_id' => $chatId, 'response' => $response->json('description')]);
                        }
                    } catch (\Throwable $exception) {
                        Log::warning('Admin deposit alert Telegram delivery failed.', ['deposit_id' => $deposit->id, 'chat_id' => $chatId, 'error' => $exception->getMessage()]);
                    }
                }
            } else {
                Log::warning('Admin deposit Telegram alert skipped: bot token is not configured.', ['deposit_id' => $deposit->id]);
            }
        } catch (\Throwable $exception) {
            Log::error('Admin deposit alert failed.', ['deposit_id' => $deposit->id ?? null, 'error' => $exception->getMessage()]);
        }
    }
}

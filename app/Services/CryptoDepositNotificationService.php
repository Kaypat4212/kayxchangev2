<?php

namespace App\Services;

use App\Listeners\TrackOutboundMail;
use App\Models\CryptoDeposit;
use App\Models\Notification;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class CryptoDepositNotificationService
{
    public function confirmedForReview(CryptoDeposit $deposit, float $receivedAmount, bool $createInApp = true): void
    {
        $coin = strtoupper((string) $deposit->currency);
        $received = number_format($receivedAmount, 8, '.', '') . ' ' . $coin;
        $reference = 'CRYPTO-DEP-' . $deposit->id;
        $message = 'We confirmed receipt of ' . $received . ' for deposit ' . $reference
            . '. Your wallet will be updated after an admin reviews the deposit.';

        if ($createInApp) {
            try {
                Notification::createForUser((int) $deposit->user_id, 'success', 'Crypto deposit confirmed', $message, [
                    'type' => 'crypto_deposit_review', 'deposit_id' => $deposit->id,
                    'received_amount' => $receivedAmount, 'currency' => $coin,
                ]);
            } catch (\Throwable $exception) {
                Log::warning('Could not create user crypto deposit confirmation notification.', [
                    'deposit_id' => $deposit->id, 'user_id' => $deposit->user_id, 'error' => $exception->getMessage(),
                ]);
            }
        }

        $this->sendUserEmailOnce(
            $deposit,
            'user_confirmation_email_sent_at',
            'Crypto deposit received · ' . $reference,
            "Hi " . ($deposit->user?->name ?: 'there') . ",\n\n"
                . "We confirmed receipt of {$received} for your crypto deposit.\n"
                . "Reference: {$reference}\n"
                . "Status: Awaiting admin review\n\n"
                . "Your wallet will be credited after the deposit has been reviewed. You can check its status in your KayXchange dashboard."
        );
    }

    public function credited(CryptoDeposit $deposit): void
    {
        $deposit->loadMissing('user');
        $coin = strtoupper((string) $deposit->currency);
        $reference = 'CRYPTO-DEP-' . $deposit->id;
        $received = number_format((float) $deposit->received_amount, 8, '.', '') . ' ' . $coin;
        $ngnCredited = (float) ($deposit->ngn_credited_amount ?? 0);
        $cryptoCredited = number_format((float) data_get($deposit->payment_data, 'partial_settlement.credited_amount', $deposit->received_amount), 8, '.', '') . ' ' . $coin;
        $destination = $ngnCredited > 0
            ? '₦' . number_format($ngnCredited, 2) . ' has been credited to your Naira wallet.'
            : $cryptoCredited . ' has been credited to your crypto wallet.';
        $message = 'Your crypto deposit ' . $reference . ' is complete. ' . $destination;

        $paymentData = $deposit->payment_data ?? [];
        if (empty($paymentData['user_settlement_notification_sent_at'])) {
            try {
                Notification::createForUser((int) $deposit->user_id, 'success', 'Crypto deposit credited', $message, [
                    'type' => 'crypto_deposit_completed', 'deposit_id' => $deposit->id,
                    'received_amount' => (float) $deposit->received_amount, 'currency' => $coin,
                    'ngn_credited_amount' => $ngnCredited ?: null, 'url' => route('dashboard'),
                ]);
                $paymentData['user_settlement_notification_sent_at'] = now()->toIso8601String();
                $deposit->payment_data = $paymentData;
                $deposit->save();
            } catch (\Throwable $exception) {
                Log::warning('Could not create user crypto deposit settlement notification.', [
                    'deposit_id' => $deposit->id, 'user_id' => $deposit->user_id, 'error' => $exception->getMessage(),
                ]);
            }
        }

        $this->sendUserEmailOnce(
            $deposit,
            'user_settlement_email_sent_at',
            'Crypto deposit credited · ' . $reference,
            "Hi " . ($deposit->user?->name ?: 'there') . ",\n\n"
                . "Your crypto deposit has been confirmed and credited.\n"
                . "Reference: {$reference}\n"
                . "Received: {$received}\n"
                . $destination . "\n\n"
                . "Sign in to your KayXchange dashboard to view your updated balance."
        );
    }

    private function sendUserEmailOnce(CryptoDeposit $deposit, string $flag, string $subject, string $body): void
    {
        $deposit->refresh();
        $paymentData = $deposit->payment_data ?? [];
        if (!empty($paymentData[$flag])) return;

        $email = (string) ($deposit->user?->email ?? '');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Log::warning('Crypto deposit user email skipped: account has no valid email.', ['deposit_id' => $deposit->id, 'user_id' => $deposit->user_id]);
            return;
        }

        try {
            if (!in_array((string) config('mail.default'), ['log', 'array'], true)) {
                Mail::raw($body, static function ($mail) use ($email, $subject): void {
                    $mail->to($email)->subject('[KayXchange] ' . $subject);
                });
            }
            $paymentData[$flag] = now()->toIso8601String();
            $deposit->payment_data = $paymentData;
            $deposit->save();
        } catch (\Throwable $exception) {
            TrackOutboundMail::markLatestFailure($email, '[KayXchange] ' . $subject, $exception->getMessage());
            Log::error('Crypto deposit user email delivery failed.', [
                'deposit_id' => $deposit->id, 'user_id' => $deposit->user_id, 'to' => $email,
                'subject' => $subject, 'error' => $exception->getMessage(),
            ]);
        }
    }
}

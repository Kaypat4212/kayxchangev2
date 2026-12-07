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

        $this->sendUserEmailOnce($deposit, 'user_confirmation_email_sent_at', 'Crypto deposit received · ' . $reference, [
            'userName' => $deposit->user?->name ?: 'there',
            'reference' => $reference,
            'coin' => $coin,
            'receivedAmount' => $receivedAmount,
            'status' => 'Awaiting admin review',
            'creditedNgn' => null,
            'creditedCrypto' => null,
            'headline' => 'Transfer received',
            'intro' => 'We have confirmed receipt of your crypto transfer. Your wallet will be credited after the deposit review is complete.',
        ]);
    }

    public function credited(CryptoDeposit $deposit): void
    {
        $deposit->loadMissing('user');
        $coin = strtoupper((string) $deposit->currency);
        $reference = 'CRYPTO-DEP-' . $deposit->id;
        $ngnCredited = (float) ($deposit->ngn_credited_amount ?? 0);
        $cryptoCredited = number_format((float) data_get($deposit->payment_data, 'partial_settlement.credited_amount', $deposit->received_amount), 8, '.', '') . ' ' . $coin;
        $message = 'Your crypto deposit ' . $reference . ' is complete. ' . ($ngnCredited > 0
            ? '₦' . number_format($ngnCredited, 2) . ' has been credited to your Naira wallet.'
            : $cryptoCredited . ' has been credited to your crypto wallet.');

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

        $this->sendUserEmailOnce($deposit, 'user_settlement_email_sent_at', 'Crypto deposit credited · ' . $reference, [
            'userName' => $deposit->user?->name ?: 'there',
            'reference' => $reference,
            'coin' => $coin,
            'receivedAmount' => (float) $deposit->received_amount,
            'status' => 'Credited',
            'creditedNgn' => $ngnCredited > 0 ? $ngnCredited : null,
            'creditedCrypto' => $ngnCredited > 0 ? null : (float) data_get($paymentData, 'partial_settlement.credited_amount', $deposit->received_amount),
            'headline' => 'Deposit confirmed and credited',
            'intro' => 'Your crypto deposit has been confirmed and the funds have been added to your wallet.',
        ]);
    }

    private function sendUserEmailOnce(CryptoDeposit $deposit, string $flag, string $subject, array $details): void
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
                Mail::send('emails.crypto-deposit-notification', $details + [
                    'dashboardUrl' => route('dashboard'),
                ], static function ($mail) use ($email, $subject): void {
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

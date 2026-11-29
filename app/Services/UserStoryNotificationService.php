<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\User;
use App\Models\UserStory;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class UserStoryNotificationService
{
    public function submitted(UserStory $story): void
    {
        $story->loadMissing('user');
        $url = route('admin.user-stories.index', ['status' => 'pending']);
        $message = 'A new story from ' . ($story->user?->name ?? 'a user') . ' is waiting for review.'
            . ($story->caption ? "\nCaption: {$story->caption}" : '')
            . "\nStory #{$story->id}";

        try {
            foreach (User::query()->where('is_admin', true)->pluck('id') as $adminId) {
                Notification::create([
                    'type' => 'warning',
                    'title' => 'Story awaiting review',
                    'message' => $message,
                    'data' => ['type' => 'user_story_review', 'story_id' => $story->id, 'url' => $url],
                    'admin_id' => (int) $adminId,
                    'is_broadcast' => false,
                    'is_read' => false,
                ]);
            }
        } catch (\Throwable $exception) {
            Log::error('Could not create admin story review notifications', ['story_id' => $story->id, 'error' => $exception->getMessage()]);
        }

        try {
            $recipients = User::query()->where('is_admin', true)->whereNotNull('email')->pluck('email')->filter()->unique();
            $fallback = config('mail.admin_email', env('ADMIN_EMAIL'));
            if ($recipients->isEmpty() && filter_var($fallback, FILTER_VALIDATE_EMAIL)) $recipients = collect([$fallback]);
            if (!in_array((string) config('mail.default'), ['log', 'array'], true)) {
                foreach ($recipients as $email) {
                    Mail::raw($message . "\nReview: {$url}", static function ($mail) use ($email): void {
                        $mail->to($email)->subject('[KayXchange] Story awaiting review');
                    });
                }
            }
        } catch (\Throwable $exception) {
            Log::warning('Admin story review email failed', ['story_id' => $story->id, 'error' => $exception->getMessage()]);
        }

        try {
            app(TelegramService::class)->sendToAdminChats(
                "📝 Story awaiting review\n" . $message . "\nReview: {$url}",
                ['inline_keyboard' => [[['text' => 'Review story', 'url' => $url]]]],
                null
            );
        } catch (\Throwable $exception) {
            Log::warning('Admin story review Telegram alert failed', ['story_id' => $story->id, 'error' => $exception->getMessage()]);
        }
    }

    public function reviewed(UserStory $story): void
    {
        $story->loadMissing('user');
        $user = $story->user;
        if (!$user) return;

        $approved = $story->status === 'approved';
        $title = $approved ? 'Your story is live' : 'Story review update';
        $message = $approved
            ? 'Your story has been approved and is now visible to the community for 24 hours.'
            : 'Your story was not approved.' . ($story->review_note ? ' Review note: ' . $story->review_note : ' You can contact support if you need clarification.');
        $data = ['type' => 'user_story_review', 'story_id' => $story->id, 'status' => $story->status];

        try {
            Notification::createForUser($user->id, $approved ? 'success' : 'warning', $title, $message, $data);
        } catch (\Throwable $exception) {
            Log::error('Could not create user story status notification', ['story_id' => $story->id, 'user_id' => $user->id, 'error' => $exception->getMessage()]);
        }

        if (!in_array((string) config('mail.default'), ['log', 'array'], true) && filter_var($user->email, FILTER_VALIDATE_EMAIL)) {
            try {
                Mail::raw($message . "\n\nView your dashboard: " . route('dashboard'), static function ($mail) use ($user, $title): void {
                    $mail->to($user->email)->subject('[KayXchange] ' . $title);
                });
            } catch (\Throwable $exception) {
                Log::warning('User story status email failed', ['story_id' => $story->id, 'user_id' => $user->id, 'error' => $exception->getMessage()]);
            }
        }

        if ($user->telegram_chat_id && $user->telegram_verified && $user->telegram_notifications) {
            try {
                app(TelegramService::class)->sendMessageToUser($user, $message . "\n\nDashboard: " . route('dashboard'));
            } catch (\Throwable $exception) {
                Log::warning('User story status Telegram notification failed', ['story_id' => $story->id, 'user_id' => $user->id, 'error' => $exception->getMessage()]);
            }
        }
    }
}

<?php

namespace App\Services;

use App\Models\BlogPost;
use App\Models\NewsletterSubscriber;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class BlogPublicationNotificationService
{
    /**
     * Deliver a new-post announcement after the admin response has been sent.
     * Email goes only to active newsletter subscribers; Telegram goes only to
     * linked users who explicitly enabled Telegram notifications.
     */
    public function published(BlogPost $post): void
    {
        if (!$post->is_published) {
            return;
        }

        $postId = $post->id;
        app()->terminating(function () use ($postId): void {
            $post = BlogPost::query()->find($postId);
            if (!$post || !$post->is_published) {
                return;
            }

            $url = route('blog.show', $post->slug);
            $title = trim($post->title);
            $excerpt = trim(strip_tags((string) ($post->excerpt ?: $post->content)));
            $excerpt = Str::limit(preg_replace('/\s+/', ' ', $excerpt), 360);

            $this->emailNewsletterSubscribers($post, $title, $excerpt, $url);
            $this->notifyTelegramUsers($post, $title, $excerpt, $url);
        });
    }

    private function emailNewsletterSubscribers(BlogPost $post, string $title, string $excerpt, string $url): void
    {
        NewsletterSubscriber::query()
            ->where('is_active', true)
            ->whereNotNull('email')
            ->orderBy('id')
            ->chunkById(100, function ($subscribers) use ($post, $title, $excerpt, $url): void {
                foreach ($subscribers as $subscriber) {
                    if (!filter_var($subscriber->email, FILTER_VALIDATE_EMAIL)) {
                        continue;
                    }

                    try {
                        $unsubscribeUrl = rtrim(config('app.url'), '/') . '/newsletter/unsubscribe?email=' . urlencode($subscriber->email);
                        $html = view('emails.blog-published', [
                            'title' => $title,
                            'excerpt' => $excerpt,
                            'url' => $url,
                            'coverUrl' => $this->coverUrl($post),
                            'unsubscribeUrl' => $unsubscribeUrl,
                            'subscriberName' => $subscriber->name,
                        ])->render();

                        Mail::send([], [], function ($mail) use ($subscriber, $title, $html): void {
                            $mail->to($subscriber->email, $subscriber->name ?? '')
                                ->subject('[KayXchange] New article: ' . Str::limit($title, 120))
                                ->html($html);
                        });
                    } catch (\Throwable $exception) {
                        Log::warning('Blog publication email failed', [
                            'blog_post_id' => $post->id,
                            'subscriber_id' => $subscriber->id,
                            'error' => $exception->getMessage(),
                        ]);
                    }
                }
            });
    }

    private function notifyTelegramUsers(BlogPost $post, string $title, string $excerpt, string $url): void
    {
        User::query()
            ->where('is_admin', false)
            ->whereNotNull('telegram_chat_id')
            ->where('telegram_verified', true)
            ->where('telegram_notifications', true)
            ->orderBy('id')
            ->chunkById(100, function ($users) use ($post, $title, $excerpt, $url): void {
                foreach ($users as $user) {
                    try {
                        Notification::createForUser(
                            $user->id,
                            'info',
                            'New KayXchange article',
                            $title . ' — ' . $excerpt,
                            ['type' => 'blog_post', 'blog_post_id' => $post->id, 'url' => $url],
                            now()->addDays(30)
                        );

                        $telegramTitle = str_replace(['\\', '_', '*', '`', '['], ['\\\\', '\\_', '\\*', '\\`', '\\['], $title);
                        $telegramExcerpt = str_replace(['\\', '_', '*', '`', '['], ['\\\\', '\\_', '\\*', '\\`', '\\['], $excerpt);
                        app(TelegramService::class)->sendMessageToUser(
                            $user,
                            "📰 New on KayXchange\n\n{$telegramTitle}\n\n{$telegramExcerpt}\n\nRead the article: {$url}"
                        );
                    } catch (\Throwable $exception) {
                        Log::warning('Blog publication Telegram notification failed', [
                            'blog_post_id' => $post->id,
                            'user_id' => $user->id,
                            'error' => $exception->getMessage(),
                        ]);
                    }
                }
            });
    }

    private function coverUrl(BlogPost $post): ?string
    {
        if (!$post->cover_image) {
            return null;
        }

        if (Str::startsWith($post->cover_image, ['http://', 'https://'])) {
            return $post->cover_image;
        }

        return asset('storage/' . ltrim($post->cover_image, '/'));
    }
}

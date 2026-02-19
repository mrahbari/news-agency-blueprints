<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\Services\NotificationServiceInterface;
use App\Models\Article;
use App\Models\User;
use App\Notifications\ArticlePublishedNotification;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

/**
 * Notification Service
 * Handles all notification operations
 */
class NotificationService implements NotificationServiceInterface
{
    /**
     * Notify subscribers about a published article.
     *
     * @param Article $article
     * @return int Number of notifications sent
     */
    public function notifyArticlePublished(Article $article): int
    {
        $subscribers = $this->getSubscribers($article);

        if ($subscribers->isEmpty()) {
            Log::info('No subscribers found for article', [
                'article_id' => $article->id,
                'tenant_id' => $article->tenant_id,
            ]);

            return 0;
        }

        Notification::send($subscribers, new ArticlePublishedNotification($article));

        return $subscribers->count();
    }

    /**
     * Send email notification.
     *
     * @param array $recipients
     * @param string $subject
     * @param array $data
     * @param string|null $view
     * @return int Number of emails sent
     */
    public function sendEmail(
        array $recipients,
        string $subject,
        array $data = [],
        ?string $view = null
    ): int {
        // Implementation depends on email service provider
        // This is a placeholder for actual implementation
        Log::info('Email notification', [
            'recipients' => count($recipients),
            'subject' => $subject,
        ]);

        return count($recipients);
    }

    /**
     * Send push notification.
     *
     * @param array $userIds
     * @param string $title
     * @param string $message
     * @param array $data
     * @return int Number of notifications sent
     */
    public function sendPushNotification(
        array $userIds,
        string $title,
        string $message,
        array $data = []
    ): int {
        // Implementation depends on push notification service
        // This is a placeholder for actual implementation
        Log::info('Push notification', [
            'recipients' => count($userIds),
            'title' => $title,
        ]);

        return count($userIds);
    }

    /**
     * Get subscribers for an article.
     *
     * @param Article $article
     * @return \Illuminate\Database\Eloquent\Collection
     */
    private function getSubscribers(Article $article)
    {
        $categoryIds = $article->categories->pluck('id');

        return User::where('tenant_id', $article->tenant_id)
            ->where('notifications_enabled', true)
            ->whereHas('subscribedCategories', function ($query) use ($categoryIds) {
                $query->whereIn('category_id', $categoryIds);
            })
            ->get();
    }
}

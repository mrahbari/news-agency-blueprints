<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Contracts\Services\NotificationServiceInterface;
use App\Events\ArticlePublished;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * Send Article Published Notification
 * Notifies subscribers when an article is published
 */
class SendArticlePublishedNotification implements ShouldQueue
{
    use InteractsWithQueue, SerializesModels;

    /**
     * Create a new event listener.
     *
     * @param NotificationServiceInterface $notificationService
     */
    public function __construct(
        private readonly NotificationServiceInterface $notificationService
    ) {
    }

    /**
     * Handle the event.
     *
     * @param ArticlePublished $event
     * @return void
     */
    public function handle(ArticlePublished $event): void
    {
        $article = $event->article;

        try {
            $sentCount = $this->notificationService->notifyArticlePublished($article);

            Log::info('Article published notifications sent', [
                'article_id' => $article->id,
                'subscriber_count' => $sentCount,
                'tenant_id' => $article->tenant_id,
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to send article published notifications', [
                'article_id' => $article->id,
                'exception' => $e,
            ]);
        }
    }
}

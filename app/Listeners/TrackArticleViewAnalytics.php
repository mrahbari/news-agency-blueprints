<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Contracts\Services\AnalyticsServiceInterface;
use App\Events\ArticleViewed;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;

/**
 * Track Article View Analytics
 * Records view analytics when an article is viewed
 */
class TrackArticleViewAnalytics implements ShouldQueue
{
    use InteractsWithQueue;

    /**
     * Create a new event listener.
     *
     * @param AnalyticsServiceInterface $analyticsService
     */
    public function __construct(
        private readonly AnalyticsServiceInterface $analyticsService
    ) {
    }

    /**
     * Handle the event.
     *
     * @param ArticleViewed $event
     * @return void
     */
    public function handle(ArticleViewed $event): void
    {
        $article = $event->article;

        try {
            $this->analyticsService->trackArticleView(
                articleId: $article->id,
                tenantId: $article->tenant_id,
                userId: auth()->id(),
                ipAddress: request()->ip(),
                userAgent: request()->userAgent(),
                referrerUrl: request()->headers->get('referer'),
                sessionId: session()->getId()
            );

            Log::debug('Article view tracked', [
                'article_id' => $article->id,
                'tenant_id' => $article->tenant_id,
                'user_id' => auth()->id(),
            ]);
        } catch (\Exception $e) {
            // Don't fail the request if analytics tracking fails
            Log::error('Failed to track article view', [
                'article_id' => $article->id,
                'exception' => $e,
            ]);
        }
    }
}

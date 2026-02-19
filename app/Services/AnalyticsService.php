<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\Services\AnalyticsServiceInterface;
use App\Models\Analytics;
use App\Models\Article;
use Illuminate\Support\Facades\Log;

/**
 * Analytics Service
 * Handles analytics tracking and reporting
 */
class AnalyticsService implements AnalyticsServiceInterface
{
    /**
     * Track an article view.
     *
     * @param int $articleId
     * @param int $tenantId
     * @param int|null $userId
     * @param string $ipAddress
     * @param string|null $userAgent
     * @param string|null $referrerUrl
     * @param string|null $sessionId
     * @return Analytics|null
     */
    public function trackArticleView(
        int $articleId,
        int $tenantId,
        ?int $userId,
        string $ipAddress,
        ?string $userAgent = null,
        ?string $referrerUrl = null,
        ?string $sessionId = null
    ): ?Analytics {
        try {
            return Analytics::create([
                'tenant_id' => $tenantId,
                'article_id' => $articleId,
                'user_id' => $userId,
                'event_type' => Analytics::EVENT_VIEW,
                'ip_address' => $ipAddress,
                'user_agent' => $userAgent,
                'referrer_url' => $referrerUrl,
                'session_id' => $sessionId,
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to track article view', [
                'article_id' => $articleId,
                'exception' => $e,
            ]);

            return null;
        }
    }

    /**
     * Track article engagement (like, share, bookmark, etc.).
     *
     * @param int $articleId
     * @param int $tenantId
     * @param string $eventType
     * @param int|null $userId
     * @param array $metadata
     * @return Analytics|null
     */
    public function trackEngagement(
        int $articleId,
        int $tenantId,
        string $eventType,
        ?int $userId = null,
        array $metadata = []
    ): ?Analytics {
        try {
            return Analytics::create([
                'tenant_id' => $tenantId,
                'article_id' => $articleId,
                'user_id' => $userId,
                'event_type' => $eventType,
                'metadata' => $metadata,
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to track engagement', [
                'article_id' => $articleId,
                'event_type' => $eventType,
                'exception' => $e,
            ]);

            return null;
        }
    }

    /**
     * Get article analytics summary.
     *
     * @param int $articleId
     * @param int $tenantId
     * @param int $days
     * @return array
     */
    public function getArticleSummary(int $articleId, int $tenantId, int $days = 30): array
    {
        $startDate = now()->subDays($days);

        $views = Analytics::where('article_id', $articleId)
            ->where('tenant_id', $tenantId)
            ->where('event_type', Analytics::EVENT_VIEW)
            ->where('created_at', '>=', $startDate)
            ->count();

        $uniqueViews = Analytics::where('article_id', $articleId)
            ->where('tenant_id', $tenantId)
            ->where('event_type', Analytics::EVENT_VIEW)
            ->where('created_at', '>=', $startDate)
            ->distinct('session_id')
            ->count('session_id');

        $engagement = Analytics::where('article_id', $articleId)
            ->where('tenant_id', $tenantId)
            ->whereIn('event_type', [Analytics::EVENT_LIKE, Analytics::EVENT_SHARE, Analytics::EVENT_BOOKMARK])
            ->where('created_at', '>=', $startDate)
            ->selectRaw('event_type, COUNT(*) as count')
            ->groupBy('event_type')
            ->pluck('count', 'event_type');

        return [
            'article_id' => $articleId,
            'period_days' => $days,
            'total_views' => $views,
            'unique_views' => $uniqueViews,
            'engagement' => [
                'likes' => $engagement[Analytics::EVENT_LIKE] ?? 0,
                'shares' => $engagement[Analytics::EVENT_SHARE] ?? 0,
                'bookmarks' => $engagement[Analytics::EVENT_BOOKMARK] ?? 0,
            ],
            'engagement_rate' => $views > 0
                ? round((($engagement[Analytics::EVENT_LIKE] ?? 0) + ($engagement[Analytics::EVENT_SHARE] ?? 0) + ($engagement[Analytics::EVENT_BOOKMARK] ?? 0)) / $views * 100, 2)
                : 0,
        ];
    }

    /**
     * Get tenant analytics summary.
     *
     * @param int $tenantId
     * @param int $days
     * @return array
     */
    public function getTenantSummary(int $tenantId, int $days = 30): array
    {
        $startDate = now()->subDays($days);

        $totalViews = Analytics::where('tenant_id', $tenantId)
            ->where('event_type', Analytics::EVENT_VIEW)
            ->where('created_at', '>=', $startDate)
            ->count();

        $totalArticles = Article::where('tenant_id', $tenantId)
            ->where('created_at', '>=', $startDate)
            ->count();

        $topArticles = Analytics::where('tenant_id', $tenantId)
            ->where('event_type', Analytics::EVENT_VIEW)
            ->where('created_at', '>=', $startDate)
            ->selectRaw('article_id, COUNT(*) as views')
            ->groupBy('article_id')
            ->orderByDesc('views')
            ->limit(5)
            ->get();

        return [
            'tenant_id' => $tenantId,
            'period_days' => $days,
            'total_views' => $totalViews,
            'total_articles' => $totalArticles,
            'average_views_per_article' => $totalArticles > 0 ? round($totalViews / $totalArticles, 2) : 0,
            'top_articles' => $topArticles->map(fn($article) => [
                'article_id' => $article->article_id,
                'views' => $article->views,
            ]),
        ];
    }
}

<?php

declare(strict_types=1);

namespace App\Contracts\Services;

use App\Models\Analytics;

/**
 * Analytics Service Interface
 * Contract for analytics operations
 */
interface AnalyticsServiceInterface
{
    /**
     * Track an article view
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
    ): ?Analytics;

    /**
     * Track article engagement (like, share, bookmark, etc.)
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
    ): ?Analytics;

    /**
     * Get article analytics summary
     *
     * @param int $articleId
     * @param int $tenantId
     * @param int $days
     * @return array
     */
    public function getArticleSummary(int $articleId, int $tenantId, int $days = 30): array;

    /**
     * Get tenant analytics summary
     *
     * @param int $tenantId
     * @param int $days
     * @return array
     */
    public function getTenantSummary(int $tenantId, int $days = 30): array;
}

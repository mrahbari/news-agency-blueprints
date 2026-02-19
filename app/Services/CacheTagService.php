<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Cache Tag Service
 * Provides centralized cache tag management for the application
 */
class CacheTagService
{
    /**
     * Cache tag prefixes
     */
    const TAG_ARTICLES = 'articles';
    const TAG_USERS = 'users';
    const TAG_CATEGORIES = 'categories';
    const TAG_TAGS = 'tags';
    const TAG_MEDIA = 'media';
    const TAG_ANALYTICS = 'analytics';

    /**
     * Flush cache tags for a specific tenant
     *
     * @param int $tenantId
     * @param array $tags
     * @return void
     */
    public function flushTenantTags(int $tenantId, array $tags = []): void
    {
        $tags = $tags ?: [
            self::TAG_ARTICLES,
            self::TAG_USERS,
            self::TAG_CATEGORIES,
            self::TAG_TAGS,
            self::TAG_MEDIA,
        ];

        foreach ($tags as $tag) {
            $this->flushTag($this->getTenantTag($tag, $tenantId));
        }

        Log::debug('Tenant cache tags flushed', [
            'tenant_id' => $tenantId,
            'tags' => $tags,
        ]);
    }

    /**
     * Flush cache tags for a specific user
     *
     * @param int $userId
     * @return void
     */
    public function flushUserTags(int $userId): void
    {
        $this->flushTag($this->getUserTag($userId));

        Log::debug('User cache tags flushed', [
            'user_id' => $userId,
        ]);
    }

    /**
     * Flush cache tags for a specific article
     *
     * @param int $articleId
     * @param int|null $tenantId
     * @return void
     */
    public function flushArticleTags(int $articleId, ?int $tenantId = null): void
    {
        // Flush specific article cache
        $this->flushTag("article_{$articleId}");

        // Flush article slug cache
        $this->flushTag("article_slug_{$articleId}");

        // Flush tenant's article list cache if tenant ID provided
        if ($tenantId) {
            $this->flushTag($this->getTenantTag(self::TAG_ARTICLES, $tenantId));
        }

        Log::debug('Article cache tags flushed', [
            'article_id' => $articleId,
            'tenant_id' => $tenantId,
        ]);
    }

    /**
     * Get cache tags for articles by tenant
     *
     * @param int $tenantId
     * @return array
     */
    public function getArticleTags(int $tenantId): array
    {
        return [
            $this->getTenantTag(self::TAG_ARTICLES, $tenantId),
        ];
    }

    /**
     * Get cache tags for articles by author
     *
     * @param int $authorId
     * @return array
     */
    public function getAuthorTags(int $authorId): array
    {
        return [
            $this->getAuthorTag(self::TAG_ARTICLES, $authorId),
        ];
    }

    /**
     * Get cache tags for categories by tenant
     *
     * @param int $tenantId
     * @return array
     */
    public function getCategoryTags(int $tenantId): array
    {
        return [
            $this->getTenantTag(self::TAG_CATEGORIES, $tenantId),
        ];
    }

    /**
     * Get cache tags for tags by tenant
     *
     * @param int $tenantId
     * @return array
     */
    public function getTagTags(int $tenantId): array
    {
        return [
            $this->getTenantTag(self::TAG_TAGS, $tenantId),
        ];
    }

    /**
     * Get cache tags for media by tenant
     *
     * @param int $tenantId
     * @return array
     */
    public function getMediaTags(int $tenantId): array
    {
        return [
            $this->getTenantTag(self::TAG_MEDIA, $tenantId),
        ];
    }

    /**
     * Get tenant-specific tag
     *
     * @param string $tag
     * @param int $tenantId
     * @return string
     */
    public function getTenantTag(string $tag, int $tenantId): string
    {
        return "{$tag}_tenant_{$tenantId}";
    }

    /**
     * Get author-specific tag
     *
     * @param string $tag
     * @param int $authorId
     * @return string
     */
    public function getAuthorTag(string $tag, int $authorId): string
    {
        return "{$tag}_author_{$authorId}";
    }

    /**
     * Get user-specific tag
     *
     * @param int $userId
     * @return string
     */
    public function getUserTag(int $userId): string
    {
        return "user_{$userId}";
    }

    /**
     * Flush a specific tag
     *
     * @param string $tag
     * @return void
     */
    protected function flushTag(string $tag): void
    {
        if (config('cache.default') === 'redis') {
            // Redis supports tags natively
            Cache::tags([$tag])->flush();
        } else {
            // For other drivers, we need to track keys manually
            // This is a simplified implementation
            Cache::forget("tag:{$tag}");
        }
    }

    /**
     * Remember with tags
     *
     * @param string $key
     * @param \DateTimeInterface|\DateInterval|int $ttl
     * @param \Closure $callback
     * @param array $tags
     * @return mixed
     */
    public function remember(string $key, $ttl, \Closure $callback, array $tags = []): mixed
    {
        if (config('cache.default') === 'redis' && !empty($tags)) {
            return Cache::tags($tags)->remember($key, $ttl, $callback);
        }

        return Cache::remember($key, $ttl, $callback);
    }

    /**
     * Clear all application cache
     *
     * @return void
     */
    public function clearAll(): void
    {
        Cache::flush();

        Log::info('Application cache cleared');
    }
}

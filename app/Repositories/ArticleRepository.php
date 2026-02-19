<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Base\BaseRepository;
use App\Models\Article;
use Illuminate\Database\Eloquent\Collection;

/**
 * Article Repository
 * Handles all database operations for Article model
 *
 * @extends BaseRepository<Article>
 */
class ArticleRepository extends BaseRepository
{
    /**
     * {@inheritdoc}
     */
    protected function resolveModel(): Article
    {
        return new Article();
    }

    /**
     * Get published articles
     */
    public function getPublished(int $limit = 10): Collection
    {
        $cacheKey = $this->getCacheKey("published_{$limit}");

        return Cache::remember($cacheKey, $this->cacheExpiry, function () use ($limit): Collection {
            return $this->model
                ->where('status', 'published')
                ->orderBy('published_at', 'desc')
                ->limit($limit)
                ->get();
        });
    }

    /**
     * Get articles by author
     */
    public function getByAuthor(int $authorId, int $limit = 10): Collection
    {
        $cacheKey = $this->getCacheKey("by_author_{$authorId}_{$limit}");

        return Cache::remember($cacheKey, $this->cacheExpiry, function () use ($authorId, $limit): Collection {
            return $this->model
                ->where('author_id', $authorId)
                ->orderBy('created_at', 'desc')
                ->limit($limit)
                ->get();
        });
    }

    /**
     * Get articles by category
     */
    public function getByCategory(int $categoryId, int $limit = 10): Collection
    {
        $cacheKey = $this->getCacheKey("by_category_{$categoryId}_{$limit}");

        return Cache::remember($cacheKey, $this->cacheExpiry, function () use ($categoryId, $limit): Collection {
            return $this->model
                ->whereHas('categories', function ($query) use ($categoryId): void {
                    $query->where('category_id', $categoryId);
                })
                ->where('status', 'published')
                ->orderBy('published_at', 'desc')
                ->limit($limit)
                ->get();
        });
    }

    /**
     * Increment article view count
     */
    public function incrementViewCount(int $articleId): bool
    {
        $article = $this->findById($articleId);

        if (!$article) {
            return false;
        }

        $article->increment('views_count');

        // Clear cache for this specific article
        $this->clearCache("find_by_id_{$articleId}");

        return true;
    }

    /**
     * Search articles by title or content
     */
    public function search(string $query, int $limit = 10): Collection
    {
        $cacheKey = $this->getCacheKey("search_" . md5($query) . "_{$limit}");

        return Cache::remember($cacheKey, $this->cacheExpiry, function () use ($query, $limit): Collection {
            return $this->model
                ->where(function ($q) use ($query): void {
                    $q->where('title', 'LIKE', "%{$query}%")
                      ->orWhere('content', 'LIKE', "%{$query}%");
                })
                ->where('status', 'published')
                ->orderBy('published_at', 'desc')
                ->limit($limit)
                ->get();
        });
    }

    /**
     * Check if a slug exists for a tenant
     */
    public function slugExists(string $slug, int $tenantId): bool
    {
        return $this->model
            ->where('tenant_id', $tenantId)
            ->where('slug', $slug)
            ->exists();
    }

    /**
     * Get published articles with pagination
     */
    public function getPublishedPaginated(int $tenantId, int $perPage = 15): \Illuminate\Contracts\Pagination\LengthAwarePaginator
    {
        return $this->model
            ->byTenant($tenantId)
            ->published()
            ->orderBy('published_at', 'desc')
            ->paginate($perPage);
    }

    /**
     * Get articles by author with pagination
     */
    public function getByAuthorPaginated(int $authorId, int $perPage = 15): \Illuminate\Contracts\Pagination\LengthAwarePaginator
    {
        return $this->model
            ->byAuthor($authorId)
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);
    }
}

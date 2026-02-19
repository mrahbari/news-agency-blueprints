<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\ArticleDeleted;
use App\Events\ArticleUpdated;
use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;

/**
 * Clear Article Cache on Update/Delete
 * Invalidates cached article data when an article is updated or deleted
 */
class ClearArticleCacheOnUpdate implements ShouldQueue
{
    use InteractsWithQueue;

    /**
     * Create a new event listener.
     *
     * @param CacheRepository $cache
     */
    public function __construct(
        private readonly CacheRepository $cache
    ) {
    }

    /**
     * Handle the article updated event.
     *
     * @param ArticleUpdated $event
     * @return void
     */
    public function handle(ArticleUpdated $event): void
    {
        $this->clearCache($event->article, 'updated');
    }

    /**
     * Handle the article deleted event.
     *
     * @param ArticleDeleted $event
     * @return void
     */
    public function deleted(ArticleDeleted $event): void
    {
        $this->clearCache($event->article, 'deleted');
    }

    /**
     * Clear cache for an article.
     *
     * @param \App\Models\Article $article
     * @param string $action
     * @return void
     */
    private function clearCache($article, string $action): void
    {
        // Clear specific article cache
        $this->cache->forget("repo_article_find_by_id_{$article->id}");

        // Clear tenant's article cache tags
        $this->cache->tags(["articles_tenant_{$article->tenant_id}"])->flush();

        // Clear author's article cache tags
        $this->cache->tags(["articles_author_{$article->author_id}"])->flush();

        // Clear slug-based cache
        $this->cache->forget("repo_article_slug_{$article->slug}");

        Log::debug('Article cache cleared', [
            'article_id' => $article->id,
            'tenant_id' => $article->tenant_id,
            'action' => $action,
        ]);
    }
}

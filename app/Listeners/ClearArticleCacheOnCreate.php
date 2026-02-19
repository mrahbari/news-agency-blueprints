<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\ArticleCreated;
use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;

/**
 * Clear Article Cache on Create
 * Invalidates cached article lists when a new article is created
 */
class ClearArticleCacheOnCreate implements ShouldQueue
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
     * Handle the event.
     *
     * @param ArticleCreated $event
     * @return void
     */
    public function handle(ArticleCreated $event): void
    {
        $article = $event->article;

        // Clear tenant's article cache tags
        $this->cache->tags(["articles_tenant_{$article->tenant_id}"])->flush();

        // Clear author's article cache tags
        $this->cache->tags(["articles_author_{$article->author_id}"])->flush();

        Log::debug('Article cache cleared on create', [
            'article_id' => $article->id,
            'tenant_id' => $article->tenant_id,
            'author_id' => $article->author_id,
        ]);
    }
}

<?php

namespace App\Events;

use App\Models\Article;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Article Published Event
 * Fired when an article is published
 */
class ArticlePublished
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * The article instance
     *
     * @var \App\Models\Article
     */
    public $article;

    /**
     * Create a new event instance
     *
     * @param \App\Models\Article $article
     */
    public function __construct(Article $article)
    {
        $this->article = $article;
    }
}

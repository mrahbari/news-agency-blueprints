<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use App\Repositories\ArticleRepository;

/**
 * Increment Article View Job
 * Handles incrementing article view counts asynchronously
 */
class IncrementArticleViewJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
    
    /**
     * The article ID
     *
     * @var int
     */
    public $articleId;
    
    /**
     * Number of attempts
     *
     * @var int
     */
    public $tries = 3;
    
    /**
     * Delay between retries (in seconds)
     *
     * @var int
     */
    public $backoff = 5;
    
    /**
     * Create a new job instance
     *
     * @param int $articleId
     */
    public function __construct(int $articleId)
    {
        $this->articleId = $articleId;
    }
    
    /**
     * Execute the job
     *
     * @return void
     */
    public function handle(): void
    {
        $article = $this->articleRepository->findById($this->articleId);
        
        if ($article) {
            // Use model's incrementViews method which triggers ArticleViewed event
            $article->incrementViews();
        }
    }
    
    /**
     * Handle a job failure
     *
     * @param \Throwable $exception
     * @return void
     */
    public function failed(\Throwable $exception): void
    {
        // Log the failure
        \Log::error('IncrementArticleViewJob failed: ' . $exception->getMessage(), [
            'article_id' => $this->articleId,
            'exception' => $exception,
        ]);
    }
}
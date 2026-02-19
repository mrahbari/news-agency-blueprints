<?php

declare(strict_types=1);

namespace App\Actions;

use App\Services\ArticleService;
use App\DTOs\CreateArticleDto;
use App\Models\Article;

/**
 * Create Article Action
 * Encapsulates the logic for creating a new article
 */
class CreateArticleAction
{
    /**
     * Constructor
     */
    public function __construct(
        private readonly ArticleService $articleService
    ) {
    }

    /**
     * Execute the action to create an article
     */
    public function execute(array $data): ?Article
    {
        // Create the DTO from the input data
        $dto = new CreateArticleDto($data);

        // Pass the DTO to the service layer
        return $this->articleService->create($dto);
    }
}

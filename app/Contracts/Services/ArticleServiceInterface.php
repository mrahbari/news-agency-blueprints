<?php

declare(strict_types=1);

namespace App\Contracts\Services;

use App\Models\Article;

/**
 * Article Service Interface
 * Contract for article operations
 */
interface ArticleServiceInterface
{
    /**
     * Create a new article
     *
     * @param array $data
     * @return Article|null
     */
    public function create(array $data): ?Article;

    /**
     * Update an existing article
     *
     * @param int $id
     * @param array $data
     * @return Article|null
     */
    public function update(int $id, array $data): ?Article;

    /**
     * Find an article by ID
     *
     * @param int $id
     * @return Article|null
     */
    public function findById(int $id): ?Article;

    /**
     * Find an article by slug
     *
     * @param string $slug
     * @param int $tenantId
     * @return Article|null
     */
    public function findBySlug(string $slug, int $tenantId): ?Article;

    /**
     * Get published articles with pagination
     *
     * @param int $tenantId
     * @param int $perPage
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
     */
    public function getPublishedArticles(int $tenantId, int $perPage = 15);

    /**
     * Get articles by author with pagination
     *
     * @param int $authorId
     * @param int $perPage
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
     */
    public function getArticlesByAuthor(int $authorId, int $perPage = 15);

    /**
     * Delete an article
     *
     * @param int $id
     * @return bool
     */
    public function delete(int $id): bool;

    /**
     * Publish an article
     *
     * @param int $id
     * @return bool
     */
    public function publish(int $id): bool;

    /**
     * Unpublish an article
     *
     * @param int $id
     * @return bool
     */
    public function unpublish(int $id): bool;
}

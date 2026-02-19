<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\Services\ArticleServiceInterface;
use App\Models\Article;
use App\Repositories\ArticleRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Article Service
 * Handles business logic for article operations
 */
class ArticleService implements ArticleServiceInterface
{
    /**
     * Create a new article service instance.
     *
     * @param ArticleRepository $articleRepository
     */
    public function __construct(
        private readonly ArticleRepository $articleRepository
    ) {
    }

    /**
     * Create a new article.
     *
     * @param array $data
     * @return Article|null
     */
    public function create(array $data): ?Article
    {
        try {
            DB::beginTransaction();

            // Prepare the data for creation
            $articleData = [
                'tenant_id' => $data['tenant_id'],
                'author_id' => $data['author_id'],
                'title' => $data['title'],
                'slug' => $this->generateUniqueSlug($data['title'], (int) $data['tenant_id']),
                'excerpt' => $data['excerpt'] ?? null,
                'content' => $data['content'],
                'featured_image' => $data['featured_image'] ?? null,
                'status' => $data['status'],
                'published_at' => $data['published_at'] ?? null,
            ];

            $article = $this->articleRepository->create($articleData);

            // Attach categories if provided
            if (isset($data['category_ids']) && is_array($data['category_ids'])) {
                $article->categories()->sync($data['category_ids']);
            }

            // Attach tags if provided
            if (isset($data['tag_ids']) && is_array($data['tag_ids'])) {
                $article->tags()->sync($data['tag_ids']);
            }

            DB::commit();

            return $article;
        } catch (\Exception $e) {
            DB::rollBack();

            Log::error('Failed to create article', [
                'exception' => $e,
                'data' => $data,
            ]);

            return null;
        }
    }

    /**
     * Update an existing article.
     *
     * @param int $id
     * @param array $data
     * @return Article|null
     */
    public function update(int $id, array $data): ?Article
    {
        try {
            DB::beginTransaction();

            $article = $this->articleRepository->findById($id);

            if (!$article) {
                DB::rollBack();
                return null;
            }

            // Handle slug generation if title is being updated
            if (isset($data['title']) && $article->title !== $data['title']) {
                $data['slug'] = $this->generateUniqueSlug($data['title'], $article->tenant_id);
            }

            // Remove fields that shouldn't be updated directly
            unset($data['tenant_id'], $data['author_id']);

            $article = $this->articleRepository->update($id, $data);

            // Update categories if provided
            if (isset($data['category_ids']) && is_array($data['category_ids'])) {
                $article->categories()->sync($data['category_ids']);
            }

            // Update tags if provided
            if (isset($data['tag_ids']) && is_array($data['tag_ids'])) {
                $article->tags()->sync($data['tag_ids']);
            }

            DB::commit();

            return $article;
        } catch (\Exception $e) {
            DB::rollBack();

            Log::error('Failed to update article', [
                'id' => $id,
                'exception' => $e,
                'data' => $data,
            ]);

            return null;
        }
    }

    /**
     * Find an article by ID.
     *
     * @param int $id
     * @return Article|null
     */
    public function findById(int $id): ?Article
    {
        return $this->articleRepository->findById($id);
    }

    /**
     * Find an article by slug.
     *
     * @param string $slug
     * @param int $tenantId
     * @return Article|null
     */
    public function findBySlug(string $slug, int $tenantId): ?Article
    {
        return Article::byTenant($tenantId)
            ->where('slug', $slug)
            ->first();
    }

    /**
     * Get published articles with pagination.
     *
     * @param int $tenantId
     * @param int $perPage
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
     */
    public function getPublishedArticles(int $tenantId, int $perPage = 15)
    {
        return $this->articleRepository->getPublishedPaginated($tenantId, $perPage);
    }

    /**
     * Get articles by author with pagination.
     *
     * @param int $authorId
     * @param int $perPage
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
     */
    public function getArticlesByAuthor(int $authorId, int $perPage = 15)
    {
        return $this->articleRepository->getByAuthorPaginated($authorId, $perPage);
    }

    /**
     * Delete an article.
     *
     * @param int $id
     * @return bool
     */
    public function delete(int $id): bool
    {
        return $this->articleRepository->delete($id);
    }

    /**
     * Publish an article.
     *
     * @param int $id
     * @return bool
     */
    public function publish(int $id): bool
    {
        $article = $this->articleRepository->findById($id);

        if (!$article) {
            return false;
        }

        return $article->publish();
    }

    /**
     * Unpublish an article.
     *
     * @param int $id
     * @return bool
     */
    public function unpublish(int $id): bool
    {
        $article = $this->articleRepository->findById($id);

        if (!$article) {
            return false;
        }

        return $article->unpublish();
    }

    /**
     * Generate a unique slug for the article.
     *
     * @param string $title
     * @param int $tenantId
     * @return string
     */
    private function generateUniqueSlug(string $title, int $tenantId): string
    {
        $originalSlug = Str::slug($title);
        $slug = $originalSlug;
        $counter = 1;

        while ($this->articleRepository->slugExists($slug, $tenantId)) {
            $slug = $originalSlug . '-' . $counter;
            $counter++;
        }

        return $slug;
    }
}

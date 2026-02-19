<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Base\Controller;
use App\Contracts\Services\ArticleServiceInterface;
use App\Http\Requests\StoreArticleRequest;
use App\Http\Requests\UpdateArticleRequest;
use App\Http\Resources\ArticleResource;
use App\Http\Resources\ArticleResource as ArticleCollection;
use App\Models\Article;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Article API Controller
 * Handles API requests for article operations
 */
class ArticleController extends Controller
{
    /**
     * Create a new article controller instance.
     *
     * @param ArticleServiceInterface $articleService
     */
    public function __construct(
        private readonly ArticleServiceInterface $articleService
    ) {
    }

    /**
     * Get all published articles.
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = $request->integer('per_page', 15);
        $tenantId = $this->tenantId();

        $articles = $this->articleService->getPublishedArticles($tenantId, $perPage);

        return $this->success(
            ArticleCollection::collection($articles),
            'Articles retrieved successfully'
        );
    }

    /**
     * Store a newly created article.
     *
     * @param StoreArticleRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function store(StoreArticleRequest $request): JsonResponse
    {
        $validatedData = $request->validated();
        $validatedData['tenant_id'] = $this->tenantId();
        $validatedData['author_id'] = $this->user()->id;

        $article = $this->articleService->create($validatedData);

        if (!$article) {
            return $this->error('Failed to create article', 500);
        }

        return $this->success(
            new ArticleResource($article),
            'Article created successfully',
            201
        );
    }

    /**
     * Display the specified article.
     *
     * @param int $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function show(int $id): JsonResponse
    {
        $article = $this->articleService->findById($id);

        if (!$article) {
            return $this->notFound('Article not found');
        }

        // Increment view count asynchronously
        dispatch(new \App\Jobs\IncrementArticleViewJob($article->id));

        return $this->success(
            new ArticleResource($article->load(['author', 'categories', 'tags'])),
            'Article retrieved successfully'
        );
    }

    /**
     * Get trending articles.
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function trending(Request $request): JsonResponse
    {
        $days = $request->integer('days', 7);
        $perPage = $request->integer('per_page', 15);
        $tenantId = $this->tenantId();

        $articles = Article::byTenant($tenantId)
            ->trending($days)
            ->with(['author', 'categories'])
            ->paginate($perPage);

        return $this->success(
            ArticleCollection::collection($articles),
            'Trending articles retrieved successfully'
        );
    }

    /**
     * Search articles.
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function search(Request $request): JsonResponse
    {
        $query = $request->string('q', '')->toString();
        $perPage = $request->integer('per_page', 15);
        $tenantId = $this->tenantId();

        $articles = Article::byTenant($tenantId)
            ->published()
            ->search($query)
            ->with(['author', 'categories'])
            ->paginate($perPage);

        return $this->success(
            ArticleCollection::collection($articles),
            'Search results retrieved successfully'
        );
    }

    /**
     * Get articles by category.
     *
     * @param int $categoryId
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function byCategory(int $categoryId, Request $request): JsonResponse
    {
        $perPage = $request->integer('per_page', 15);
        $tenantId = $this->tenantId();

        $articles = Article::byTenant($tenantId)
            ->published()
            ->byCategory($categoryId)
            ->with(['author', 'categories'])
            ->paginate($perPage);

        return $this->success(
            ArticleCollection::collection($articles),
            'Category articles retrieved successfully'
        );
    }

    /**
     * Update the specified article.
     *
     * @param UpdateArticleRequest $request
     * @param int $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function update(UpdateArticleRequest $request, int $id): JsonResponse
    {
        $article = $this->articleService->update($id, $request->validated());

        if (!$article) {
            return $this->notFound('Article not found');
        }

        return $this->success(
            new ArticleResource($article),
            'Article updated successfully'
        );
    }

    /**
     * Remove the specified article.
     *
     * @param int $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function destroy(int $id): JsonResponse
    {
        if (!$this->articleService->delete($id)) {
            return $this->error('Failed to delete article', 500);
        }

        return $this->success(null, 'Article deleted successfully');
    }

    /**
     * Publish the specified article.
     *
     * @param int $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function publish(int $id): JsonResponse
    {
        if (!$this->articleService->publish($id)) {
            return $this->notFound('Article not found');
        }

        return $this->success(null, 'Article published successfully');
    }

    /**
     * Unpublish the specified article.
     *
     * @param int $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function unpublish(int $id): JsonResponse
    {
        if (!$this->articleService->unpublish($id)) {
            return $this->notFound('Article not found');
        }

        return $this->success(null, 'Article unpublished successfully');
    }
}

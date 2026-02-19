<?php

declare(strict_types=1);

namespace App\Base;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Base Repository Class
 * Provides common functionality for all repository implementations
 *
 * @template T of Model
 */
abstract class BaseRepository implements \App\Contracts\RepositoryInterface
{
    /**
     * The model instance
     *
     * @var T&Model
     */
    protected Model $model;

    /**
     * Cache expiration time in minutes
     */
    protected int $cacheExpiry = 60; // 1 hour

    /**
     * Constructor
     */
    public function __construct()
    {
        $this->model = $this->resolveModel();
    }

    /**
     * Resolve the model instance
     *
     * @return T&Model
     */
    abstract protected function resolveModel(): Model;

    /**
     * {@inheritdoc}
     */
    public function findById(int $id): ?Model
    {
        $cacheKey = $this->getCacheKey("find_by_id_{$id}");

        return Cache::remember($cacheKey, $this->cacheExpiry, function () use ($id): ?Model {
            return $this->model->find($id);
        });
    }

    /**
     * {@inheritdoc}
     */
    public function all(array $columns = ['*']): Collection
    {
        $cacheKey = $this->getCacheKey('all');

        return Cache::remember($cacheKey, $this->cacheExpiry, function () use ($columns): Collection {
            return $this->model->select($columns)->get();
        });
    }

    /**
     * {@inheritdoc}
     */
    public function create(array $data): Model
    {
        $instance = $this->model->create($data);

        // Clear related cache
        $this->clearCache();

        return $instance;
    }

    /**
     * {@inheritdoc}
     */
    public function update(int $id, array $data): ?Model
    {
        $instance = $this->findById($id);

        if (!$instance) {
            return null;
        }

        $instance->update($data);

        // Clear related cache
        $this->clearCache();
        $this->clearCache("find_by_id_{$id}");

        return $instance;
    }

    /**
     * {@inheritdoc}
     */
    public function delete(int $id): bool
    {
        $instance = $this->findById($id);

        if (!$instance) {
            return false;
        }

        $result = $instance->delete();

        // Clear related cache
        $this->clearCache();
        $this->clearCache("find_by_id_{$id}");

        return $result;
    }

    /**
     * {@inheritdoc}
     */
    public function paginate(int $perPage = 15, array $columns = ['*']): \Illuminate\Contracts\Pagination\LengthAwarePaginator
    {
        $cacheKey = $this->getCacheKey("paginate_{$perPage}_" . md5(serialize($columns)));

        return Cache::remember($cacheKey, $this->cacheExpiry, function () use ($perPage, $columns): \Illuminate\Contracts\Pagination\LengthAwarePaginator {
            return $this->model->select($columns)->paginate($perPage);
        });
    }

    /**
     * Get cache key for the repository
     */
    protected function getCacheKey(string $suffix = ''): string
    {
        $modelName = Str::lower(class_basename($this->model));
        return "repo_{$modelName}_{$suffix}";
    }

    /**
     * Clear cache for the repository
     */
    protected function clearCache(?string $suffix = null): void
    {
        if ($suffix !== null) {
            Cache::forget($this->getCacheKey($suffix));
        } else {
            // In a real implementation, we would flush all keys related to this repo
            // For now, we'll just flush the specific keys we know about
            Cache::flush(); // This is a simplification - in practice, use tags or more specific clearing
        }
    }
}

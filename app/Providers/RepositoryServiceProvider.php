<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Repositories\ArticleRepository;
use App\Contracts\RepositoryInterface;

/**
 * Repository Service Provider
 * Registers repository bindings for dependency injection
 */
class RepositoryServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     *
     * @return void
     */
    public function register(): void
    {
        // Bind repository interfaces to implementations
        $this->app->bind(
            \App\Contracts\RepositoryInterface::class,
            \App\Base\BaseRepository::class
        );

        // Bind specific repositories
        $this->app->singleton('article_repository', function ($app) {
            return new ArticleRepository();
        });
    }

    /**
     * Bootstrap services.
     *
     * @return void
     */
    public function boot(): void
    {
        //
    }
}

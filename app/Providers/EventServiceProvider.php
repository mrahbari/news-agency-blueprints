<?php

namespace App\Providers;

use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Listeners\SendEmailVerificationNotification;
use Illuminate\Support\Facades\Event;

/**
 * Event Service Provider
 * Registers event listeners for the application
 */
class EventServiceProvider extends ServiceProvider
{
    /**
     * The event to listener mappings for the application.
     *
     * @var array<class-string, array<int, class-string>>
     */
    protected $listen = [
        Registered::class => [
            SendEmailVerificationNotification::class,
        ],

        // Article events
        \App\Events\ArticleCreated::class => [
            \App\Listeners\ClearArticleCacheOnCreate::class,
        ],

        \App\Events\ArticleUpdated::class => [
            \App\Listeners\ClearArticleCacheOnUpdate::class,
        ],

        \App\Events\ArticleDeleted::class => [
            \App\Listeners\ClearArticleCacheOnUpdate::class,
        ],

        \App\Events\ArticlePublished::class => [
            \App\Listeners\SendArticlePublishedNotification::class,
        ],

        \App\Events\ArticleUnpublished::class => [
            // Add listeners for unpublished events if needed
        ],

        \App\Events\ArticleViewed::class => [
            \App\Listeners\TrackArticleViewAnalytics::class,
        ],
    ];

    /**
     * Register any events for your application.
     *
     * @return void
     */
    public function boot(): void
    {
        //
    }

    /**
     * Determine if events and listeners should be automatically discovered.
     *
     * @return bool
     */
    public function shouldDiscoverEvents(): bool
    {
        return false;
    }
}

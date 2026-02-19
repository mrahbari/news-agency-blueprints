<?php

declare(strict_types=1);

namespace App\Models;

use App\Base\BaseModel;
use App\Events\ArticlePublished;
use App\Events\ArticleUnpublished;
use App\Events\ArticleViewed;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Article Model
 * Represents an article in the news agency system
 */
class Article extends BaseModel
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'articles';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'tenant_id',
        'author_id',
        'title',
        'slug',
        'excerpt',
        'content',
        'featured_image',
        'status',
        'published_at',
        'views_count',
        'likes_count',
        'shares_count',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'published_at' => 'datetime',
        'views_count' => 'integer',
        'likes_count' => 'integer',
        'shares_count' => 'integer',
    ];

    /**
     * The event map for the application.
     *
     * @var array<string, string>
     */
    protected $dispatchesEvents = [
        'created' => \App\Events\ArticleCreated::class,
        'updated' => \App\Events\ArticleUpdated::class,
        'deleted' => \App\Events\ArticleDeleted::class,
    ];

    /**
     * Get the author of the article.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    /**
     * Get the tenant that owns the article.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'tenant_id');
    }

    /**
     * Get the categories for the article.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsToMany
     */
    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'article_categories', 'article_id', 'category_id');
    }

    /**
     * Get the tags for the article.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsToMany
     */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'article_tags', 'article_id', 'tag_id');
    }

    /**
     * Get the analytics records for the article.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function analytics(): HasMany
    {
        return $this->hasMany(Analytics::class, 'article_id');
    }

    /**
     * Scope to get published articles only.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopePublished($query)
    {
        return $query->where('status', 'published')
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    /**
     * Scope to get draft articles.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeDraft($query)
    {
        return $query->where('status', 'draft');
    }

    /**
     * Scope to get archived articles.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeArchived($query)
    {
        return $query->where('status', 'archived');
    }

    /**
     * Scope to get articles by author.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param int $authorId
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeByAuthor($query, int $authorId)
    {
        return $query->where('author_id', $authorId);
    }

    /**
     * Scope to get articles by tenant.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param int $tenantId
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeByTenant($query, int $tenantId)
    {
        return $query->where('tenant_id', $tenantId);
    }

    /**
     * Scope to get articles by category.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param int $categoryId
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeByCategory($query, int $categoryId)
    {
        return $query->whereHas('categories', function ($q) use ($categoryId) {
            $q->where('category_id', $categoryId);
        });
    }

    /**
     * Scope to get articles by tag.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param int $tagId
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeByTag($query, int $tagId)
    {
        return $query->whereHas('tags', function ($q) use ($tagId) {
            $q->where('tag_id', $tagId);
        });
    }

    /**
     * Scope to search articles by title or content.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param string $searchTerm
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeSearch($query, string $searchTerm)
    {
        return $query->where(function ($q) use ($searchTerm) {
            $q->where('title', 'LIKE', "%{$searchTerm}%")
                ->orWhere('content', 'LIKE', "%{$searchTerm}%")
                ->orWhere('excerpt', 'LIKE', "%{$searchTerm}%");
        });
    }

    /**
     * Scope to get featured articles (high view count).
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param int $minimumViews
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeFeatured($query, int $minimumViews = 1000)
    {
        return $query->where('views_count', '>=', $minimumViews);
    }

    /**
     * Scope to get trending articles (recent with high engagement).
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param int $days
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeTrending($query, int $days = 7)
    {
        return $query->published()
            ->where('published_at', '>=', now()->subDays($days))
            ->orderByRaw('(views_count + likes_count * 2 + shares_count * 3) DESC');
    }

    /**
     * Scope to get recent articles.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param int $days
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeRecent($query, int $days = 30)
    {
        return $query->published()
            ->where('created_at', '>=', now()->subDays($days))
            ->orderBy('created_at', 'desc');
    }

    /**
     * Scope to order by views.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param string $direction
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeOrderByViews($query, string $direction = 'desc')
    {
        return $query->orderBy('views_count', $direction);
    }

    /**
     * Scope to order by likes.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param string $direction
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeOrderByLikes($query, string $direction = 'desc')
    {
        return $query->orderBy('likes_count', $direction);
    }

    /**
     * Publish the article.
     *
     * @return bool
     */
    public function publish(): bool
    {
        $this->update([
            'status' => 'published',
            'published_at' => $this->published_at ?? now(),
        ]);

        event(new ArticlePublished($this));

        return true;
    }

    /**
     * Unpublish the article.
     *
     * @return bool
     */
    public function unpublish(): bool
    {
        $this->update([
            'status' => 'draft',
        ]);

        event(new ArticleUnpublished($this));

        return true;
    }

    /**
     * Increment view count.
     *
     * @return int
     */
    public function incrementViews(): int
    {
        $this->increment('views_count');

        event(new ArticleViewed($this));

        return $this->views_count;
    }

    /**
     * Check if article is published.
     *
     * @return bool
     */
    public function isPublished(): bool
    {
        return $this->status === 'published' && $this->published_at !== null;
    }

    /**
     * Check if article is draft.
     *
     * @return bool
     */
    public function isDraft(): bool
    {
        return $this->status === 'draft';
    }

    /**
     * Check if article is archived.
     *
     * @return bool
     */
    public function isArchived(): bool
    {
        return $this->status === 'archived';
    }
}

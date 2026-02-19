<?php

declare(strict_types=1);

namespace App\Base;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * Base Model Class
 * Provides common functionality for all Eloquent models
 *
 * @mixin Model
 */
abstract class BaseModel extends Model
{
    /**
     * The attributes that are mass assignable.
     * Child classes should override this.
     *
     * @var array<int, string>
     */
    protected $fillable = [];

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
        'created_at' => 'datetime:Y-m-d H:i:s',
        'updated_at' => 'datetime:Y-m-d H:i:s',
    ];

    /**
     * Indicates if the model should be timestamped.
     *
     * @var bool
     */
    public $timestamps = true;

    /**
     * The storage format of the model's date columns.
     *
     * @var string
     */
    protected $dateFormat = 'Y-m-d H:i:s';

    /**
     * Boot the model and apply global scopes.
     *
     * @return void
     */
    protected static function boot(): void
    {
        parent::boot();

        // Apply tenant scope if the model has tenant_id
        static::addGlobalScope(function ($query) {
            if (tenant() && $query->getModel()->getTable() !== 'tenants') {
                $model = $query->getModel();
                if ($model->hasColumn('tenant_id')) {
                    $query->where('tenant_id', tenant()->id);
                }
            }
        });
    }

    /**
     * Scope to get active records only.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    /**
     * Scope to filter by tenant.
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
     * Scope to order by creation date.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param string $direction
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeOrdered($query, string $direction = 'desc')
    {
        return $query->orderBy('created_at', $direction);
    }

    /**
     * Check if the model has a specific column.
     *
     * @param string $column
     * @return bool
     */
    public function hasColumn(string $column): bool
    {
        return $this->getConnection()
            ->getSchemaBuilder()
            ->hasColumn($this->getTable(), $column);
    }

    /**
     * Generate a unique slug from a string.
     *
     * @param string $value
     * @param string $column
     * @return string
     */
    protected function generateUniqueSlug(string $value, string $column = 'slug'): string
    {
        $originalSlug = Str::slug($value);
        $slug = $originalSlug;
        $counter = 1;

        while ($this->slugExists($slug, $column)) {
            $slug = $originalSlug . '-' . $counter;
            $counter++;
        }

        return $slug;
    }

    /**
     * Check if a slug exists.
     *
     * @param string $slug
     * @param string $column
     * @return bool
     */
    protected function slugExists(string $slug, string $column = 'slug'): bool
    {
        return $this->exists
            ? static::where($column, $slug)->where('id', '!=', $this->id)->exists()
            : static::where($column, $slug)->exists();
    }

    /**
     * Get the model's UUID.
     *
     * @return string|null
     */
    public function getUuidAttribute(): ?string
    {
        return $this->attributes['uuid'] ?? null;
    }
}

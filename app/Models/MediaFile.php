<?php

namespace App\Models;

use App\Base\BaseModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Media File Model
 * Represents uploaded media files (images, videos, documents)
 */
class MediaFile extends BaseModel
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'media_files';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'tenant_id',
        'user_id',
        'filename_original',
        'filename_storage',
        'mime_type',
        'file_size',
        'disk',
        'path',
        'path_processed',
        'thumbnails',
        'alt_text',
        'caption',
        'width',
        'height',
        'duration',
        'status',
        'processed_at',
        'processing_failed_at',
        'processing_error',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'file_size' => 'integer',
        'width' => 'integer',
        'height' => 'integer',
        'duration' => 'integer',
        'thumbnails' => 'array',
        'processed_at' => 'datetime',
        'processing_failed_at' => 'datetime',
        'created_at' => 'datetime:Y-m-d H:i:s',
        'updated_at' => 'datetime:Y-m-d H:i:s',
    ];

    /**
     * Get the tenant that owns the media file
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'tenant_id');
    }

    /**
     * Get the user who uploaded the media file
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Scope to get media files by tenant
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
     * Scope to get media files by user
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param int $userId
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeByUser($query, int $userId)
    {
        return $query->where('user_id', $userId);
    }

    /**
     * Scope to get active media files only
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    /**
     * Scope to get image files only
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeImages($query)
    {
        return $query->where('mime_type', 'LIKE', 'image/%');
    }

    /**
     * Scope to get video files only
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeVideos($query)
    {
        return $query->where('mime_type', 'LIKE', 'video/%');
    }

    /**
     * Scope to get processed files only
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeProcessed($query)
    {
        return $query->whereNotNull('processed_at');
    }

    /**
     * Scope to get files that failed processing
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeProcessingFailed($query)
    {
        return $query->whereNotNull('processing_failed_at');
    }

    /**
     * Get the public URL for the media file
     *
     * @return string|null
     */
    public function getUrl(): ?string
    {
        if ($this->status === 'deleted') {
            return null;
        }

        return app(\App\Services\MediaManagementService::class)->getUrl($this);
    }

    /**
     * Get the processed URL for the media file
     *
     * @return string|null
     */
    public function getProcessedUrl(): ?string
    {
        if (!$this->path_processed || $this->status === 'deleted') {
            return $this->getUrl();
        }

        return \Illuminate\Support\Facades\Storage::disk($this->disk)->url($this->path_processed);
    }

    /**
     * Get thumbnail URL by size name
     *
     * @param string $size
     * @return string|null
     */
    public function getThumbnailUrl(string $size): ?string
    {
        if (!$this->thumbnails || !isset($this->thumbnails[$size])) {
            return null;
        }

        return \Illuminate\Support\Facades\Storage::disk($this->disk)->url($this->thumbnails[$size]);
    }

    /**
     * Check if the file is an image
     *
     * @return bool
     */
    public function isImage(): bool
    {
        return str_starts_with($this->mime_type, 'image/');
    }

    /**
     * Check if the file is a video
     *
     * @return bool
     */
    public function isVideo(): bool
    {
        return str_starts_with($this->mime_type, 'video/');
    }

    /**
     * Check if the file has been processed
     *
     * @return bool
     */
    public function isProcessed(): bool
    {
        return $this->processed_at !== null;
    }

    /**
     * Check if processing failed
     *
     * @return bool
     */
    public function hasProcessingFailed(): bool
    {
        return $this->processing_failed_at !== null;
    }

    /**
     * Status constants
     */
    const STATUS_ACTIVE = 'active';
    const STATUS_DELETED = 'deleted';
    const STATUS_PENDING = 'pending';
}

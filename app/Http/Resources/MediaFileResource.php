<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

/**
 * Media File Resource
 * Transforms media file data for API responses
 */
class MediaFileResource extends \Illuminate\Http\Resources\Json\JsonResource
{
    /**
     * Transform the resource into an array
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'filename_original' => $this->filename_original,
            'filename_storage' => $this->filename_storage,
            'mime_type' => $this->mime_type,
            'file_size' => $this->file_size,
            'file_size_formatted' => $this->formatFileSize($this->file_size),
            'disk' => $this->disk,
            'path' => $this->path,
            'alt_text' => $this->alt_text,
            'caption' => $this->caption,
            'width' => $this->width,
            'height' => $this->height,
            'duration' => $this->duration,
            'status' => $this->status,
            'processed_at' => $this->processed_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),

            // URLs
            'urls' => [
                'original' => $this->when($this->status === 'active', $this->getUrl()),
                'processed' => $this->when($this->status === 'active', $this->getProcessedUrl()),
                'thumbnails' => $this->when($this->status === 'active', $this->getThumbnailUrls()),
            ],

            // Relationships
            'user' => new UserResource($this->whenLoaded('user')),

            // Meta information
            'meta' => [
                'is_image' => $this->isImage(),
                'is_video' => $this->isVideo(),
                'is_processed' => $this->isProcessed(),
                'processing_failed' => $this->hasProcessingFailed(),
                'dimensions' => $this->width && $this->height ? "{$this->width}x{$this->height}" : null,
            ],

            // Links
            'links' => [
                'self' => url('/api/media/' . $this->id),
                'download' => url('/api/media/' . $this->id . '/download'),
            ],
        ];
    }

    /**
     * Format file size to human-readable format
     */
    protected function formatFileSize(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        $bytes /= (1 << (10 * $pow));

        return round($bytes, 2) . ' ' . $units[$pow];
    }

    /**
     * Get thumbnail URLs
     *
     * @return array<string, string>
     */
    protected function getThumbnailUrls(): array
    {
        if (!$this->thumbnails) {
            return [];
        }

        $urls = [];
        foreach ($this->thumbnails as $size => $path) {
            $urls[$size] = \Illuminate\Support\Facades\Storage::disk($this->disk)->url($path);
        }

        return $urls;
    }

    /**
     * Customize the outgoing response for the resource
     */
    public function withResponse(Request $request, JsonResponse $response): void
    {
        $response->header('X-Resource-Type', 'MediaFile');
    }
}

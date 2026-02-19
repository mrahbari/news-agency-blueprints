<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\Services\MediaServiceInterface;
use App\Jobs\ProcessMediaFileJob;
use App\Models\MediaFile;
use Aws\S3\S3Client;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Media Management Service
 * Handles media file uploads, processing, and delivery
 */
class MediaManagementService implements MediaServiceInterface
{
    /**
     * Allowed MIME types by category.
     *
     * @var array<string, array<string>>
     */
    private array $allowedMimeTypes = [
        'image' => [
            'image/jpeg',
            'image/png',
            'image/gif',
            'image/webp',
            'image/svg+xml',
        ],
        'video' => [
            'video/mp4',
            'video/mpeg',
            'video/quicktime',
        ],
        'document' => [
            'application/pdf',
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ],
    ];

    /**
     * Upload a media file.
     *
     * @param UploadedFile $file
     * @param int $userId
     * @param int|null $tenantId
     * @param array $options
     * @return MediaFile|null
     */
    public function upload(
        UploadedFile $file,
        int $userId,
        ?int $tenantId = null,
        array $options = []
    ): ?MediaFile {
        try {
            // Validate file
            if (!$this->validateFile($file, $options)) {
                Log::warning('Media file validation failed', [
                    'user_id' => $userId,
                    'filename' => $file->getClientOriginalName(),
                ]);
                return null;
            }

            // Generate unique filename
            $filenameStorage = $this->generateUniqueFilename($file);

            // Determine storage disk
            $disk = $options['disk'] ?? config('filesystems.default', 'local');

            // Store the file
            $path = $file->storeAs(
                $this->getTenantPath($tenantId),
                $filenameStorage,
                $disk
            );

            // Create media file record
            $mediaFile = MediaFile::create([
                'tenant_id' => $tenantId,
                'user_id' => $userId,
                'filename_original' => $file->getClientOriginalName(),
                'filename_storage' => $filenameStorage,
                'mime_type' => $file->getMimeType(),
                'file_size' => $file->getSize(),
                'disk' => $disk,
                'path' => $path,
                'alt_text' => $options['alt_text'] ?? null,
                'caption' => $options['caption'] ?? null,
                'status' => MediaFile::STATUS_ACTIVE,
            ]);

            // Queue processing job if needed
            if ($this->needsProcessing($file, $options)) {
                ProcessMediaFileJob::dispatch($mediaFile->id, $options);
            }

            // Clear related caches
            $this->clearRelatedCaches($tenantId, $userId);

            return $mediaFile;
        } catch (\Exception $e) {
            Log::error('Media upload failed', [
                'exception' => $e,
                'user_id' => $userId,
                'tenant_id' => $tenantId,
                'filename' => $file->getClientOriginalName(),
            ]);

            return null;
        }
    }

    /**
     * Find a media file by ID.
     *
     * @param int $id
     * @return MediaFile|null
     */
    public function findById(int $id): ?MediaFile
    {
        return MediaFile::find($id);
    }

    /**
     * Get media files by user with pagination.
     *
     * @param int $userId
     * @param int $tenantId
     * @param int $perPage
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
     */
    public function getByUser(int $userId, int $tenantId, int $perPage = 15)
    {
        return MediaFile::where('tenant_id', $tenantId)
            ->where('user_id', $userId)
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);
    }

    /**
     * Delete a media file.
     *
     * @param MediaFile $mediaFile
     * @return bool
     */
    public function delete(MediaFile $mediaFile): bool
    {
        try {
            // Delete the physical file
            $deleted = Storage::disk($mediaFile->disk)->delete($mediaFile->path);

            if ($deleted) {
                // Also delete processed file if exists
                if ($mediaFile->path_processed) {
                    Storage::disk($mediaFile->disk)->delete($mediaFile->path_processed);
                }

                // Delete thumbnails if exist
                if ($mediaFile->thumbnails) {
                    foreach ($mediaFile->thumbnails as $thumbnailPath) {
                        Storage::disk($mediaFile->disk)->delete($thumbnailPath);
                    }
                }

                // Update the media file record
                $mediaFile->update(['status' => MediaFile::STATUS_DELETED]);

                // Clear caches
                $this->clearRelatedCaches($mediaFile->tenant_id, $mediaFile->user_id);
            }

            return $deleted;
        } catch (\Exception $e) {
            Log::error('Failed to delete media file', [
                'exception' => $e,
                'media_file_id' => $mediaFile->id,
            ]);

            return false;
        }
    }

    /**
     * Get the public URL for a media file.
     *
     * @param MediaFile $mediaFile
     * @return string|null
     */
    public function getUrl(MediaFile $mediaFile): ?string
    {
        if ($mediaFile->status === MediaFile::STATUS_DELETED) {
            return null;
        }

        if ($mediaFile->disk === 's3') {
            // Use CDN domain if configured
            $cdnDomain = config('filesystems.disks.s3.cdn_domain');

            if ($cdnDomain) {
                return "https://{$cdnDomain}/{$mediaFile->path}";
            }

            return Storage::disk('s3')->url($mediaFile->path);
        }

        return Storage::disk($mediaFile->disk)->url($mediaFile->path);
    }

    /**
     * Generate a signed URL for temporary access.
     *
     * @param MediaFile $mediaFile
     * @param int $expirationMinutes
     * @return string|null
     */
    public function generateSignedUrl(MediaFile $mediaFile, int $expirationMinutes = 30): ?string
    {
        try {
            if ($mediaFile->disk === 's3') {
                $s3Client = new S3Client([
                    'version' => 'latest',
                    'region' => config('filesystems.disks.s3.region'),
                    'credentials' => [
                        'key' => config('filesystems.disks.s3.key'),
                        'secret' => config('filesystems.disks.s3.secret'),
                    ],
                ]);

                $cmd = $s3Client->getCommand('GetObject', [
                    'Bucket' => config('filesystems.disks.s3.bucket'),
                    'Key' => $mediaFile->path,
                ]);

                $request = $s3Client->createPresignedRequest(
                    $cmd,
                    now()->addMinutes($expirationMinutes)
                );

                return (string) $request->getUri();
            }

            // For local storage
            return Storage::disk($mediaFile->disk)->temporaryUrl(
                $mediaFile->path,
                now()->addMinutes($expirationMinutes)
            );
        } catch (\Exception $e) {
            Log::error('Failed to generate signed URL', [
                'exception' => $e,
                'media_file_id' => $mediaFile->id,
            ]);

            return null;
        }
    }

    /**
     * Validate the uploaded file.
     *
     * @param UploadedFile $file
     * @param array $options
     * @return bool
     */
    private function validateFile(UploadedFile $file, array $options): bool
    {
        $mimeType = $file->getMimeType();
        $allowedTypes = $options['allowed_types'] ?? $this->getAllAllowedTypes();
        $maxSize = $options['max_size'] ?? config('media.max_size', 10 * 1024 * 1024);

        // Validate file type
        if (!in_array($mimeType, $allowedTypes, true)) {
            return false;
        }

        // Validate file size
        if ($file->getSize() > $maxSize) {
            return false;
        }

        return true;
    }

    /**
     * Get all allowed MIME types.
     *
     * @return array<string>
     */
    private function getAllAllowedTypes(): array
    {
        return array_merge(
            $this->allowedMimeTypes['image'],
            $this->allowedMimeTypes['video'],
            $this->allowedMimeTypes['document']
        );
    }

    /**
     * Generate a unique filename.
     *
     * @param UploadedFile $file
     * @return string
     */
    private function generateUniqueFilename(UploadedFile $file): string
    {
        $name = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $name = Str::slug($name);
        $uniqueId = Str::random(10);
        $extension = $file->getClientOriginalExtension();

        return $name . '_' . $uniqueId . '.' . $extension;
    }

    /**
     * Get the tenant-specific storage path.
     *
     * @param int|null $tenantId
     * @return string
     */
    private function getTenantPath(?int $tenantId): string
    {
        if ($tenantId) {
            return "tenants/{$tenantId}/media";
        }

        return 'public/media';
    }

    /**
     * Determine if the file needs processing.
     *
     * @param UploadedFile $file
     * @param array $options
     * @return bool
     */
    private function needsProcessing(UploadedFile $file, array $options): bool
    {
        $mimeType = $file->getMimeType();

        // Process images for optimization/resizing
        if (str_starts_with($mimeType, 'image/')) {
            return true;
        }

        // Check if processing is explicitly requested
        return $options['process'] ?? false;
    }

    /**
     * Clear related caches.
     *
     * @param int|null $tenantId
     * @param int|null $userId
     * @return void
     */
    private function clearRelatedCaches(?int $tenantId, ?int $userId): void
    {
        if ($userId) {
            Cache::forget("user_media_{$userId}");
        }

        if ($tenantId) {
            Cache::forget("tenant_media_{$tenantId}");
        }
    }
}

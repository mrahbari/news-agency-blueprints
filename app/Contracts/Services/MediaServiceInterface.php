<?php

declare(strict_types=1);

namespace App\Contracts\Services;

use App\Models\MediaFile;
use Illuminate\Http\UploadedFile;

/**
 * Media Service Interface
 * Contract for media operations
 */
interface MediaServiceInterface
{
    /**
     * Upload a media file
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
    ): ?MediaFile;

    /**
     * Find a media file by ID
     *
     * @param int $id
     * @return MediaFile|null
     */
    public function findById(int $id): ?MediaFile;

    /**
     * Get media files by user with pagination
     *
     * @param int $userId
     * @param int $tenantId
     * @param int $perPage
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
     */
    public function getByUser(int $userId, int $tenantId, int $perPage = 15);

    /**
     * Delete a media file
     *
     * @param MediaFile $mediaFile
     * @return bool
     */
    public function delete(MediaFile $mediaFile): bool;

    /**
     * Get the public URL for a media file
     *
     * @param MediaFile $mediaFile
     * @return string|null
     */
    public function getUrl(MediaFile $mediaFile): ?string;

    /**
     * Generate a signed URL for temporary access
     *
     * @param MediaFile $mediaFile
     * @param int $expirationMinutes
     * @return string|null
     */
    public function generateSignedUrl(MediaFile $mediaFile, int $expirationMinutes = 30): ?string;
}

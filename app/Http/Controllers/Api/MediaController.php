<?php

namespace App\Http\Controllers\Api;

use App\Base\Controller;
use App\Http\Resources\MediaFileResource;
use App\Http\Requests\UploadMediaRequest;
use App\Services\MediaManagementService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

/**
 * Media API Controller
 * Handles API requests for media operations
 */
class MediaController extends Controller
{
    /**
     * The media service instance
     *
     * @var \App\Services\MediaManagementService
     */
    protected $mediaService;

    /**
     * Constructor
     *
     * @param \App\Services\MediaManagementService $mediaService
     */
    public function __construct(MediaManagementService $mediaService)
    {
        $this->mediaService = $mediaService;
    }

    /**
     * Get all media files
     *
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $perPage = $request->get('per_page', 15);
            $tenantId = $request->user()->tenant_id;

            $mediaFiles = $this->mediaService->getByUser(
                $request->user()->id,
                $tenantId,
                $perPage
            );

            return $this->success(
                MediaFileResource::collection($mediaFiles),
                'Media files retrieved successfully'
            );
        } catch (\Exception $e) {
            \Log::error('Error retrieving media files: ' . $e->getMessage());

            return $this->error('Failed to retrieve media files', 500);
        }
    }

    /**
     * Upload a new media file
     *
     * @param \App\Http\Requests\UploadMediaRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function upload(UploadMediaRequest $request): JsonResponse
    {
        try {
            $file = $request->file('file');

            $mediaFile = $this->mediaService->upload(
                $file,
                $request->user()->id,
                $request->user()->tenant_id,
                [
                    'alt_text' => $request->input('alt_text'),
                    'caption' => $request->input('caption'),
                    'disk' => $request->input('disk'),
                    'process' => $request->input('process', true),
                ]
            );

            if (!$mediaFile) {
                return $this->error('Failed to upload media file', 500);
            }

            return $this->success(
                new MediaFileResource($mediaFile),
                'Media file uploaded successfully',
                201
            );
        } catch (\Exception $e) {
            \Log::error('Error uploading media file: ' . $e->getMessage(), [
                'error' => $e,
                'user_id' => $request->user()->id,
            ]);

            return $this->error('Failed to upload media file', 500);
        }
    }

    /**
     * Display the specified media file
     *
     * @param int $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function show(int $id): JsonResponse
    {
        try {
            $mediaFile = $this->mediaService->findById($id);

            if (!$mediaFile) {
                return $this->error('Media file not found', 404);
            }

            return $this->success(
                new MediaFileResource($mediaFile),
                'Media file retrieved successfully'
            );
        } catch (\Exception $e) {
            \Log::error('Error retrieving media file: ' . $e->getMessage());

            return $this->error('Failed to retrieve media file', 500);
        }
    }

    /**
     * Delete the specified media file
     *
     * @param int $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function destroy(int $id): JsonResponse
    {
        try {
            $mediaFile = $this->mediaService->findById($id);

            if (!$mediaFile) {
                return $this->error('Media file not found', 404);
            }

            $deleted = $this->mediaService->delete($mediaFile);

            if (!$deleted) {
                return $this->error('Failed to delete media file', 500);
            }

            return $this->success(null, 'Media file deleted successfully');
        } catch (\Exception $e) {
            \Log::error('Error deleting media file: ' . $e->getMessage());

            return $this->error('Failed to delete media file', 500);
        }
    }

    /**
     * Download the specified media file
     *
     * @param int $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function download(int $id): JsonResponse
    {
        try {
            $mediaFile = $this->mediaService->findById($id);

            if (!$mediaFile) {
                return $this->error('Media file not found', 404);
            }

            $url = $this->mediaService->getUrl($mediaFile);

            return $this->success([
                'download_url' => $url,
                'filename' => $mediaFile->filename_original,
                'mime_type' => $mediaFile->mime_type,
                'file_size' => $mediaFile->file_size,
            ], 'Download URL generated successfully');
        } catch (\Exception $e) {
            \Log::error('Error generating download URL: ' . $e->getMessage());

            return $this->error('Failed to generate download URL', 500);
        }
    }
}

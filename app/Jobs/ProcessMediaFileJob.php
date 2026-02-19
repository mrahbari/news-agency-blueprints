<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Facades\Image;
use App\Models\MediaFile;

/**
 * Process Media File Job
 * Handles image optimization, resizing, and thumbnail generation
 */
class ProcessMediaFileJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
    
    /**
     * The media file ID
     *
     * @var int
     */
    public $mediaFileId;
    
    /**
     * Processing options
     *
     * @var array
     */
    public $options;
    
    /**
     * Number of attempts
     *
     * @var int
     */
    public $tries = 3;
    
    /**
     * Timeout for the job
     *
     * @var int
     */
    public $timeout = 300; // 5 minutes
    
    /**
     * Create a new job instance
     *
     * @param int $mediaFileId
     * @param array $options
     */
    public function __construct(int $mediaFileId, array $options = [])
    {
        $this->mediaFileId = $mediaFileId;
        $this->options = $options;
    }
    
    /**
     * Execute the job
     *
     * @return void
     */
    public function handle()
    {
        $mediaFile = MediaFile::find($this->mediaFileId);
        
        if (!$mediaFile) {
            \Log::warning('Media file not found for processing', [
                'media_file_id' => $this->mediaFileId,
            ]);
            
            return;
        }
        
        // Only process image files
        if (!str_starts_with($mediaFile->mime_type, 'image/')) {
            return;
        }
        
        try {
            // Download the file from storage
            $fileContents = Storage::disk($mediaFile->disk)->get($mediaFile->path);
            
            // Process the image
            $processedImage = $this->processImage($fileContents, $this->options);
            
            // Save the processed image back to storage
            $processedImagePath = $this->saveProcessedImage($processedImage, $mediaFile);
            
            // Update the media file record with processed info
            $mediaFile->update([
                'path_processed' => $processedImagePath,
                'processed_at' => now(),
            ]);
            
            // Generate thumbnails if requested
            if ($this->options['thumbnails'] ?? false) {
                $this->generateThumbnails($mediaFile, $processedImage);
            }
            
            \Log::info('Media file processed successfully', [
                'media_file_id' => $this->mediaFileId,
                'original_size' => $mediaFile->file_size,
                'processed_path' => $processedImagePath,
            ]);
        } catch (\Exception $e) {
            \Log::error('Failed to process media file: ' . $e->getMessage(), [
                'media_file_id' => $this->mediaFileId,
                'exception' => $e,
            ]);
            
            throw $e; // Re-throw to trigger retry logic
        }
    }
    
    /**
     * Process the image based on options
     *
     * @param string $fileContents
     * @param array $options
     * @return \Intervention\Image\Image
     */
    protected function processImage(string $fileContents, array $options): \Intervention\Image\Image
    {
        $image = Image::make($fileContents);
        
        // Resize if dimensions are specified
        if (isset($options['width']) || isset($options['height'])) {
            $width = $options['width'] ?? null;
            $height = $options['height'] ?? null;
            $aspectRatio = $options['aspect_ratio'] ?? true;
            
            if ($aspectRatio) {
                $image->resize($width, $height, function ($constraint) {
                    $constraint->aspectRatio();
                    $constraint->upsize();
                });
            } else {
                $image->resize($width, $height);
            }
        }
        
        // Apply quality optimization
        $quality = $options['quality'] ?? 85;
        
        // Apply watermark if specified
        if (isset($options['watermark'])) {
            $watermarkPath = $options['watermark']['path'] ?? null;
            $position = $options['watermark']['position'] ?? 'bottom-right';
            
            if ($watermarkPath && Storage::exists($watermarkPath)) {
                $watermark = Image::make(Storage::get($watermarkPath));
                
                $image->insert($watermark, $position, 10, 10);
            }
        }
        
        return $image;
    }
    
    /**
     * Save the processed image to storage
     *
     * @param \Intervention\Image\Image $image
     * @param \App\Models\MediaFile $mediaFile
     * @return string
     */
    protected function saveProcessedImage(\Intervention\Image\Image $image, MediaFile $mediaFile): string
    {
        $quality = $this->options['quality'] ?? 85;
        
        // Create a processed version of the file
        $pathInfo = pathinfo($mediaFile->path);
        $processedPath = $pathInfo['dirname'] . '/' . $pathInfo['filename'] . '_processed.' . $pathInfo['extension'];
        
        $imageBinary = $image->encode($pathInfo['extension'], $quality);
        
        Storage::disk($mediaFile->disk)->put($processedPath, $imageBinary);
        
        return $processedPath;
    }
    
    /**
     * Generate thumbnails for the media file
     *
     * @param \App\Models\MediaFile $mediaFile
     * @param \Intervention\Image\Image $image
     * @return void
     */
    protected function generateThumbnails(MediaFile $mediaFile, \Intervention\Image\Image $image): void
    {
        $thumbnailSizes = $this->options['thumbnail_sizes'] ?? [
            ['width' => 150, 'height' => 150, 'name' => 'thumb'],
            ['width' => 300, 'height' => 300, 'name' => 'small'],
            ['width' => 600, 'height' => 600, 'name' => 'medium'],
        ];
        
        foreach ($thumbnailSizes as $size) {
            $thumbnail = clone $image;
            
            $thumbnail->resize($size['width'], $size['height'], function ($constraint) {
                $constraint->aspectRatio();
                $constraint->upsize();
            });
            
            $pathInfo = pathinfo($mediaFile->path);
            $thumbnailPath = $pathInfo['dirname'] . '/' . $pathInfo['filename'] . '_' . $size['name'] . '.' . $pathInfo['extension'];
            
            $thumbnailBinary = $thumbnail->encode($pathInfo['extension'], 80);
            
            Storage::disk($mediaFile->disk)->put($thumbnailPath, $thumbnailBinary);
            
            // Store thumbnail reference in a separate table or as JSON in the media file
            $mediaFile->update([
                'thumbnails' => array_merge(
                    $mediaFile->thumbnails ?: [],
                    [$size['name'] => $thumbnailPath]
                )
            ]);
        }
    }
    
    /**
     * Handle a job failure
     *
     * @param \Throwable $exception
     * @return void
     */
    public function failed(\Throwable $exception)
    {
        \Log::error('ProcessMediaFileJob failed: ' . $exception->getMessage(), [
            'media_file_id' => $this->mediaFileId,
            'exception' => $exception,
        ]);
        
        // Update the media file to indicate processing failed
        $mediaFile = MediaFile::find($this->mediaFileId);
        if ($mediaFile) {
            $mediaFile->update([
                'processing_failed_at' => now(),
                'processing_error' => $exception->getMessage(),
            ]);
        }
    }
}
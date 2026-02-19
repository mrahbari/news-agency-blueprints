<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Upload Media Request
 * Handles validation and authorization for media uploads
 */
class UploadMediaRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request
     *
     * @return bool
     */
    public function authorize(): bool
    {
        return $this->user()->can('create', \App\Models\MediaFile::class);
    }

    /**
     * Get the validation rules that apply to the request
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $allowedMimeTypes = config('media.allowed_types', [
            'image/jpeg',
            'image/png',
            'image/gif',
            'image/webp',
            'image/svg+xml',
            'video/mp4',
            'video/mpeg',
            'video/quicktime',
            'application/pdf',
        ]);

        $maxSize = config('media.max_size', 10 * 1024 * 1024); // 10MB

        return [
            'file' => ['required', 'file', 'max:' . ($maxSize / 1024), 'mimetypes:' . implode(',', $allowedMimeTypes)],
            'alt_text' => ['nullable', 'string', 'max:255'],
            'caption' => ['nullable', 'string', 'max:500'],
            'disk' => ['nullable', 'string', 'in:local,s3'],
            'process' => ['nullable', 'boolean'],
        ];
    }

    /**
     * Get custom messages for validator errors
     *
     * @return array<string, mixed>
     */
    public function messages(): array
    {
        return [
            'file.required' => 'A file must be uploaded',
            'file.file' => 'The uploaded file must be a valid file',
            'file.max' => 'The file size must not exceed ' . (config('media.max_size', 10 * 1024 * 1024) / 1024 / 1024) . 'MB',
            'file.mimetypes' => 'The file type is not allowed',
            'alt_text.max' => 'The alt text must not exceed 255 characters',
            'caption.max' => 'The caption must not exceed 500 characters',
        ];
    }

    /**
     * Get custom attributes for validator errors
     *
     * @return array<string, mixed>
     */
    public function attributes(): array
    {
        return [
            'file' => 'media file',
            'alt_text' => 'alternative text',
            'caption' => 'image caption',
        ];
    }
}

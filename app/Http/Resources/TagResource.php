<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

/**
 * Tag Resource
 * Transforms tag data for API responses
 */
class TagResource extends \Illuminate\Http\Resources\Json\JsonResource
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
            'name' => $this->name,
            'slug' => $this->slug,
            'description' => $this->description,
            'color' => $this->color,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),

            // Meta information
            'meta' => [
                'articles_count' => $this->whenCounted('articles'),
            ],

            // Links
            'links' => [
                'self' => url('/api/tags/' . $this->id),
                'articles' => url('/api/tags/' . $this->id . '/articles'),
            ],
        ];
    }

    /**
     * Customize the outgoing response for the resource
     */
    public function withResponse(Request $request, JsonResponse $response): void
    {
        $response->header('X-Resource-Type', 'Tag');
    }
}

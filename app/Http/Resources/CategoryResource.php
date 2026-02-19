<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

/**
 * Category Resource
 * Transforms category data for API responses
 */
class CategoryResource extends \Illuminate\Http\Resources\Json\JsonResource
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
            'sort_order' => $this->sort_order,
            'is_active' => $this->is_active,
            'parent_id' => $this->parent_id,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),

            // Relationships
            'parent' => new self($this->whenLoaded('parent')),
            'children' => self::collection($this->whenLoaded('children')),

            // Meta information
            'meta' => [
                'articles_count' => $this->whenCounted('articles'),
                'has_children' => $this->children->isNotEmpty(),
            ],

            // Links
            'links' => [
                'self' => url('/api/categories/' . $this->id),
                'articles' => url('/api/categories/' . $this->id . '/articles'),
            ],
        ];
    }

    /**
     * Customize the outgoing response for the resource
     */
    public function withResponse(Request $request, JsonResponse $response): void
    {
        $response->header('X-Resource-Type', 'Category');
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

/**
 * Article Resource
 * Transforms article data for API responses
 */
class ArticleResource extends \Illuminate\Http\Resources\Json\JsonResource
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
            'uuid' => $this->uuid,
            'title' => $this->title,
            'slug' => $this->slug,
            'excerpt' => $this->excerpt,
            'content' => $this->content,
            'featured_image' => $this->featured_image,
            'featured_image_url' => $this->when($this->featured_image, url('storage/' . $this->featured_image)),
            'status' => $this->status,
            'views_count' => $this->views_count,
            'likes_count' => $this->likes_count,
            'shares_count' => $this->shares_count,
            'published_at' => $this->published_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),

            // Relationships
            'author' => new UserResource($this->whenLoaded('author')),
            'categories' => CategoryResource::collection($this->whenLoaded('categories')),
            'tags' => TagResource::collection($this->whenLoaded('tags')),

            // Meta information
            'meta' => [
                'is_published' => $this->isPublished(),
                'is_draft' => $this->isDraft(),
                'is_archived' => $this->isArchived(),
                'reading_time_minutes' => $this->getReadingTime(),
            ],

            // Links
            'links' => [
                'self' => url('/api/articles/' . $this->id),
                'slug' => url('/articles/' . $this->slug),
                'edit' => url('/api/articles/' . $this->id . '/edit'),
            ],
        ];
    }

    /**
     * Calculate estimated reading time in minutes
     */
    protected function getReadingTime(): int
    {
        $words = str_word_count(strip_tags($this->content));
        return max(1, (int) ceil($words / 200)); // Average 200 words per minute
    }

    /**
     * Customize the outgoing response for the resource
     */
    public function withResponse(Request $request, JsonResponse $response): void
    {
        $response->header('X-Resource-Type', 'Article');
        $response->header('X-Resource-ID', (string) $this->id);
    }
}

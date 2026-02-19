<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

/**
 * User Resource
 * Transforms user data for API responses
 */
class UserResource extends \Illuminate\Http\Resources\Json\JsonResource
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
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->role,
            'avatar_url' => $this->when($this->avatar, url('storage/' . $this->avatar)),
            'bio' => $this->when($this->bio, $this->bio),
            'tenant_id' => $this->tenant_id,
            'created_at' => $this->created_at?->toIso8601String(),

            // Meta information
            'meta' => [
                'articles_count' => $this->whenCounted('articles'),
                'is_admin' => $this->role === 'admin',
            ],

            // Links
            'links' => [
                'self' => url('/api/users/' . $this->id),
                'articles' => url('/api/users/' . $this->id . '/articles'),
            ],
        ];
    }

    /**
     * Customize the outgoing response for the resource
     */
    public function withResponse(Request $request, JsonResponse $response): void
    {
        $response->header('X-Resource-Type', 'User');
    }
}

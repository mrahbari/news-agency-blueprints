<?php

namespace App\DTOs;

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Create Article DTO
 * Data transfer object for creating new articles
 */
class CreateArticleDto extends BaseDto
{
    /**
     * Validation rules for the DTO
     *
     * @var array
     */
    protected array $rules = [
        'tenant_id' => 'required|integer|exists:tenants,id',
        'author_id' => 'required|integer|exists:users,id',
        'title' => 'required|string|max:255',
        'excerpt' => 'nullable|string|max:500',
        'content' => 'required|string',
        'featured_image' => 'nullable|string|max:255',
        'status' => 'required|in:draft,published,archived',
        'published_at' => 'nullable|date',
    ];
    
    /**
     * {@inheritdoc}
     */
    protected function validate(): void
    {
        $validator = Validator::make($this->data, $this->rules);
        
        if ($validator->fails()) {
            throw new ValidationException($validator);
        }
    }
    
    /**
     * Get the tenant ID
     *
     * @return int
     */
    public function getTenantId(): int
    {
        return $this->data['tenant_id'];
    }
    
    /**
     * Get the author ID
     *
     * @return int
     */
    public function getAuthorId(): int
    {
        return $this->data['author_id'];
    }
    
    /**
     * Get the article title
     *
     * @return string
     */
    public function getTitle(): string
    {
        return $this->data['title'];
    }
    
    /**
     * Get the article excerpt
     *
     * @return string|null
     */
    public function getExcerpt(): ?string
    {
        return $this->data['excerpt'] ?? null;
    }
    
    /**
     * Get the article content
     *
     * @return string
     */
    public function getContent(): string
    {
        return $this->data['content'];
    }
    
    /**
     * Get the featured image path
     *
     * @return string|null
     */
    public function getFeaturedImage(): ?string
    {
        return $this->data['featured_image'] ?? null;
    }
    
    /**
     * Get the article status
     *
     * @return string
     */
    public function getStatus(): string
    {
        return $this->data['status'];
    }
    
    /**
     * Get the publication date
     *
     * @return \DateTime|null
     */
    public function getPublishedAt(): ?\DateTime
    {
        return isset($this->data['published_at']) 
            ? new \DateTime($this->data['published_at']) 
            : null;
    }
}
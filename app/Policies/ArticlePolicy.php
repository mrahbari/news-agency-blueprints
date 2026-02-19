<?php

namespace App\Policies;

use App\Models\Article;
use App\Models\User;

/**
 * Article Policy
 * Defines authorization rules for article operations
 */
class ArticlePolicy
{
    /**
     * Determine whether the user can view any articles
     *
     * @param \App\Models\User $user
     * @return bool
     */
    public function viewAny(User $user): bool
    {
        // All authenticated users can view articles
        return true;
    }

    /**
     * Determine whether the user can view the article
     *
     * @param \App\Models\User $user
     * @param \App\Models\Article $article
     * @return bool
     */
    public function view(User $user, Article $article): bool
    {
        // Users can view published articles
        if ($article->isPublished()) {
            return true;
        }

        // Users can view their own articles
        if ($user->id === $article->author_id) {
            return true;
        }

        // Editors and admins can view all articles in their tenant
        if ($user->tenant_id === $article->tenant_id &&
            in_array($user->role, ['admin', 'editor'])) {
            return true;
        }

        return false;
    }

    /**
     * Determine whether the user can create articles
     *
     * @param \App\Models\User $user
     * @return bool
     */
    public function create(User $user): bool
    {
        // Authors, editors, and admins can create articles
        return in_array($user->role, ['author', 'editor', 'admin']);
    }

    /**
     * Determine whether the user can update the article
     *
     * @param \App\Models\User $user
     * @param \App\Models\Article $article
     * @return bool
     */
    public function update(User $user, Article $article): bool
    {
        // Authors can update their own articles
        if ($user->id === $article->author_id) {
            return true;
        }

        // Editors and admins can update any article in their tenant
        if ($user->tenant_id === $article->tenant_id &&
            in_array($user->role, ['editor', 'admin'])) {
            return true;
        }

        return false;
    }

    /**
     * Determine whether the user can delete the article
     *
     * @param \App\Models\User $user
     * @param \App\Models\Article $article
     * @return bool
     */
    public function delete(User $user, Article $article): bool
    {
        // Authors can delete their own draft articles
        if ($user->id === $article->author_id && $article->isDraft()) {
            return true;
        }

        // Editors and admins can delete any article in their tenant
        if ($user->tenant_id === $article->tenant_id &&
            in_array($user->role, ['editor', 'admin'])) {
            return true;
        }

        return false;
    }

    /**
     * Determine whether the user can publish the article
     *
     * @param \App\Models\User $user
     * @param \App\Models\Article $article
     * @return bool
     */
    public function publish(User $user, Article $article): bool
    {
        // Authors can publish their own articles
        if ($user->id === $article->author_id) {
            return true;
        }

        // Editors and admins can publish any article in their tenant
        if ($user->tenant_id === $article->tenant_id &&
            in_array($user->role, ['editor', 'admin'])) {
            return true;
        }

        return false;
    }

    /**
     * Determine whether the user can unpublish the article
     *
     * @param \App\Models\User $user
     * @param \App\Models\Article $article
     * @return bool
     */
    public function unpublish(User $user, Article $article): bool
    {
        // Editors and admins can unpublish articles
        return $user->tenant_id === $article->tenant_id &&
               in_array($user->role, ['editor', 'admin']);
    }

    /**
     * Determine whether the user can restore the article
     *
     * @param \App\Models\User $user
     * @param \App\Models\Article $article
     * @return bool
     */
    public function restore(User $user, Article $article): bool
    {
        // Only admins can restore deleted articles
        return $user->role === 'admin' && $user->tenant_id === $article->tenant_id;
    }

    /**
     * Determine whether the user can permanently delete the article
     *
     * @param \App\Models\User $user
     * @param \App\Models\Article $article
     * @return bool
     */
    public function forceDelete(User $user, Article $article): bool
    {
        // Only admins can permanently delete articles
        return $user->role === 'admin' && $user->tenant_id === $article->tenant_id;
    }

    /**
     * Determine whether the user can manage article settings
     *
     * @param \App\Models\User $user
     * @param \App\Models\Article $article
     * @return bool
     */
    public function manage(User $user, Article $article): bool
    {
        // Only editors and admins can manage article settings
        return $user->tenant_id === $article->tenant_id &&
               in_array($user->role, ['editor', 'admin']);
    }
}

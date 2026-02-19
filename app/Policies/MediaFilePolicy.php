<?php

namespace App\Policies;

use App\Models\MediaFile;
use App\Models\User;

/**
 * Media File Policy
 * Defines authorization rules for media file operations
 */
class MediaFilePolicy
{
    /**
     * Determine whether the user can view any media files
     *
     * @param \App\Models\User $user
     * @return bool
     */
    public function viewAny(User $user): bool
    {
        // All authenticated users can view media files
        return true;
    }

    /**
     * Determine whether the user can view the media file
     *
     * @param \App\Models\User $user
     * @param \App\Models\MediaFile $mediaFile
     * @return bool
     */
    public function view(User $user, MediaFile $mediaFile): bool
    {
        // Users can view media files from their tenant
        if ($user->tenant_id === $mediaFile->tenant_id) {
            return true;
        }

        // Users can view their own media files
        if ($user->id === $mediaFile->user_id) {
            return true;
        }

        return false;
    }

    /**
     * Determine whether the user can create media files
     *
     * @param \App\Models\User $user
     * @return bool
     */
    public function create(User $user): bool
    {
        // All authenticated users can upload media files
        return true;
    }

    /**
     * Determine whether the user can update the media file
     *
     * @param \App\Models\User $user
     * @param \App\Models\MediaFile $mediaFile
     * @return bool
     */
    public function update(User $user, MediaFile $mediaFile): bool
    {
        // Users can update their own media files
        if ($user->id === $mediaFile->user_id) {
            return true;
        }

        // Editors and admins can update any media file in their tenant
        if ($user->tenant_id === $mediaFile->tenant_id &&
            in_array($user->role, ['editor', 'admin'])) {
            return true;
        }

        return false;
    }

    /**
     * Determine whether the user can delete the media file
     *
     * @param \App\Models\User $user
     * @param \App\Models\MediaFile $mediaFile
     * @return bool
     */
    public function delete(User $user, MediaFile $mediaFile): bool
    {
        // Users can delete their own media files
        if ($user->id === $mediaFile->user_id) {
            return true;
        }

        // Editors and admins can delete any media file in their tenant
        if ($user->tenant_id === $mediaFile->tenant_id &&
            in_array($user->role, ['editor', 'admin'])) {
            return true;
        }

        return false;
    }

    /**
     * Determine whether the user can manage media settings
     *
     * @param \App\Models\User $user
     * @return bool
     */
    public function manage(User $user): bool
    {
        // Only editors and admins can manage media settings
        return in_array($user->role, ['editor', 'admin']);
    }
}

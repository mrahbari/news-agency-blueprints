<?php

namespace App\Policies;

use App\Models\User;

/**
 * User Policy
 * Defines authorization rules for user operations
 */
class UserPolicy
{
    /**
     * Determine whether the user can view any users
     *
     * @param \App\Models\User $user
     * @return bool
     */
    public function viewAny(User $user): bool
    {
        // Editors and admins can view all users in their tenant
        return in_array($user->role, ['editor', 'admin']);
    }

    /**
     * Determine whether the user can view the user
     *
     * @param \App\Models\User $user
     * @param \App\Models\User $model
     * @return bool
     */
    public function view(User $user, User $model): bool
    {
        // Users can view their own profile
        if ($user->id === $model->id) {
            return true;
        }

        // Editors and admins can view users in their tenant
        if ($user->tenant_id === $model->tenant_id &&
            in_array($user->role, ['editor', 'admin'])) {
            return true;
        }

        return false;
    }

    /**
     * Determine whether the user can create users
     *
     * @param \App\Models\User $user
     * @return bool
     */
    public function create(User $user): bool
    {
        // Only editors and admins can create users
        return in_array($user->role, ['editor', 'admin']);
    }

    /**
     * Determine whether the user can update the user
     *
     * @param \App\Models\User $user
     * @param \App\Models\User $model
     * @return bool
     */
    public function update(User $user, User $model): bool
    {
        // Users can update their own profile
        if ($user->id === $model->id) {
            return true;
        }

        // Editors and admins can update users in their tenant
        // But cannot update users with higher or equal role
        if ($user->tenant_id === $model->tenant_id &&
            in_array($user->role, ['editor', 'admin'])) {

            // Admins can update anyone except other admins
            if ($user->role === 'admin' && $model->role !== 'admin') {
                return true;
            }

            // Editors can update authors and subscribers
            if ($user->role === 'editor' &&
                in_array($model->role, ['author', 'subscriber'])) {
                return true;
            }
        }

        return false;
    }

    /**
     * Determine whether the user can delete the user
     *
     * @param \App\Models\User $user
     * @param \App\Models\User $model
     * @return bool
     */
    public function delete(User $user, User $model): bool
    {
        // Users cannot delete themselves
        if ($user->id === $model->id) {
            return false;
        }

        // Only admins can delete users
        if ($user->role === 'admin' &&
            $user->tenant_id === $model->tenant_id &&
            $model->role !== 'admin') {
            return true;
        }

        return false;
    }

    /**
     * Determine whether the user can manage user roles
     *
     * @param \App\Models\User $user
     * @return bool
     */
    public function manageRoles(User $user): bool
    {
        // Only admins can manage user roles
        return $user->role === 'admin';
    }
}

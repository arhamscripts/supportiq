<?php

namespace App\Policies;

use App\Models\User;

/**
 * Admin user management (FR-04). Admins cannot change their own role or
 * deactivate themselves, so the system can never lose its last admin that way.
 */
class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function changeRole(User $user, User $target): bool
    {
        return $user->isAdmin() && ! $user->is($target);
    }

    public function deactivate(User $user, User $target): bool
    {
        return $user->isAdmin() && ! $user->is($target) && $target->is_active;
    }

    public function activate(User $user, User $target): bool
    {
        return $user->isAdmin() && ! $target->is_active;
    }
}

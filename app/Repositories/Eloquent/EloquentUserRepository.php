<?php

namespace App\Repositories\Eloquent;

use App\Enums\Role;
use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class EloquentUserRepository implements UserRepositoryInterface
{
    public function assignableStaff(): Collection
    {
        return User::query()
            ->staff()
            ->active()
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'role']);
    }

    public function activeAdmins(): Collection
    {
        return User::query()
            ->where('role', Role::Admin)
            ->active()
            ->get();
    }

    public function paginateForAdmin(array $filters, int $perPage = 25): LengthAwarePaginator
    {
        return User::query()
            ->when($filters['search'], fn (Builder $query, string $term) => $query->where(
                fn (Builder $q) => $q->whereLike('name', "%{$term}%")->orWhereLike('email', "%{$term}%")
            ))
            ->when($filters['role'], fn (Builder $query, Role $role) => $query->where('role', $role))
            ->when($filters['active'] !== null, fn (Builder $query) => $query->where('is_active', $filters['active']))
            ->withCount([
                'tickets',
                'assignedTickets as open_assigned_count' => fn (Builder $query) => $query->open(),
            ])
            ->orderBy('name')
            ->orderBy('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function updateRole(User $user, Role $role): User
    {
        // role is not mass-assignable (Phase 1), so it is set explicitly.
        $user->forceFill(['role' => $role])->save();

        return $user;
    }

    public function setActive(User $user, bool $active): User
    {
        $user->forceFill(['is_active' => $active])->save();

        return $user;
    }
}

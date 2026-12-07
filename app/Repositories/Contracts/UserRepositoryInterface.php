<?php

namespace App\Repositories\Contracts;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface UserRepositoryInterface
{
    /**
     * Active agents and admins, for the assignee select.
     *
     * @return Collection<int, User>
     */
    public function assignableStaff(): Collection;

    /**
     * @return Collection<int, User>
     */
    public function activeAdmins(): Collection;

    /**
     * User management list (FR-04) with ticket counts.
     *
     * @param  array{search: string|null, role: Role|null, active: bool|null}  $filters
     * @return LengthAwarePaginator<int, User>
     */
    public function paginateForAdmin(array $filters, int $perPage = 25): LengthAwarePaginator;

    public function updateRole(User $user, Role $role): User;

    public function setActive(User $user, bool $active): User;
}

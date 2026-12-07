<?php

namespace App\Services;

use App\Enums\Role;
use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

/**
 * User management (FR-04). Policies stop admins from changing their own
 * role or deactivating themselves, so there is always an admin left.
 */
class UserService
{
    public function __construct(
        private UserRepositoryInterface $users,
        private TicketService $tickets,
    ) {}

    /**
     * Filters from the query string; unknown values are ignored.
     *
     * @param  array<string, mixed>  $input
     * @return array{search: string|null, role: Role|null, active: bool|null}
     */
    public function filters(array $input): array
    {
        $search = is_string($input['q'] ?? null) ? trim($input['q']) : '';

        return [
            'search' => $search !== '' ? mb_substr($search, 0, 100) : null,
            'role' => Role::tryFrom((string) ($input['role'] ?? '')),
            'active' => match ($input['status'] ?? null) {
                'active' => true,
                'inactive' => false,
                default => null,
            },
        ];
    }

    /**
     * @param  array{search: string|null, role: Role|null, active: bool|null}  $filters
     * @return LengthAwarePaginator<int, User>
     */
    public function paginate(array $filters): LengthAwarePaginator
    {
        return $this->users->paginateForAdmin($filters, config('supportiq.tickets.per_page'));
    }

    /**
     * A user who stops being staff gives their open tickets back to the queue.
     *
     * @return int How many tickets were unassigned.
     */
    public function changeRole(User $user, Role $role): int
    {
        return DB::transaction(function () use ($user, $role) {
            $released = $user->isStaff() && ! $role->isStaff()
                ? $this->tickets->releaseAssignedTickets($user)
                : 0;

            $this->users->updateRole($user, $role);

            return $released;
        });
    }

    /**
     * Deactivated users can't sign in (Phase 1) and their open tickets go back to the queue.
     *
     * @return int How many tickets were unassigned.
     */
    public function deactivate(User $user): int
    {
        return DB::transaction(function () use ($user) {
            $released = $this->tickets->releaseAssignedTickets($user);
            $this->users->setActive($user, false);

            return $released;
        });
    }

    public function activate(User $user): void
    {
        $this->users->setActive($user, true);
    }
}

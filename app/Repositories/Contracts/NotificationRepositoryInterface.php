<?php

namespace App\Repositories\Contracts;

use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Collection;

/**
 * A user's in-app notifications (FR-60, FR-61).
 */
interface NotificationRepositoryInterface
{
    /**
     * @return LengthAwarePaginator<int, DatabaseNotification>
     */
    public function paginateFor(User $user, int $perPage = 20): LengthAwarePaginator;

    /**
     * @return Collection<int, DatabaseNotification>
     */
    public function recentFor(User $user, int $limit = 6): Collection;

    public function unreadCount(User $user): int;

    /**
     * Only the user's own notifications can be found.
     *
     * @throws ModelNotFoundException
     */
    public function findFor(User $user, string $id): DatabaseNotification;

    public function markRead(DatabaseNotification $notification): void;

    public function markAllRead(User $user): int;
}

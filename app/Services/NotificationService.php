<?php

namespace App\Services;

use App\Models\User;
use App\Repositories\Contracts\NotificationRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Collection;

/**
 * In-app notifications: the bell and the notifications page (FR-61).
 */
class NotificationService
{
    public function __construct(private NotificationRepositoryInterface $notifications) {}

    /**
     * @return LengthAwarePaginator<int, DatabaseNotification>
     */
    public function paginate(User $user): LengthAwarePaginator
    {
        return $this->notifications->paginateFor($user);
    }

    /**
     * @return Collection<int, DatabaseNotification>
     */
    public function recent(User $user): Collection
    {
        return $this->notifications->recentFor($user);
    }

    public function unreadCount(User $user): int
    {
        return $this->notifications->unreadCount($user);
    }

    /**
     * Mark one as read and return where it points.
     */
    public function open(User $user, string $id): string
    {
        $notification = $this->notifications->findFor($user, $id);
        $this->notifications->markRead($notification);

        return $notification->data['url'] ?? route('notifications.index', absolute: false);
    }

    public function markAllRead(User $user): int
    {
        return $this->notifications->markAllRead($user);
    }
}

<?php

namespace App\Repositories\Eloquent;

use App\Enums\TicketStatus;
use App\Models\ActivityLog;
use App\Models\Attachment;
use App\Models\Ticket;
use App\Models\TicketComment;
use App\Models\User;
use App\Repositories\Contracts\TicketRepositoryInterface;
use App\Support\TicketFilters;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class EloquentTicketRepository implements TicketRepositoryInterface
{
    /**
     * Columns the ticket lists need from each relation.
     */
    private const LIST_RELATIONS = ['customer:id,name', 'category:id,name,slug', 'assignee:id,name'];

    public function create(array $attributes): Ticket
    {
        // refresh() loads the generated reference and the column defaults.
        return Ticket::create($attributes)->refresh();
    }

    public function update(Ticket $ticket, array $attributes): Ticket
    {
        $ticket->update($attributes);

        return $ticket;
    }

    public function touch(Ticket $ticket): void
    {
        $ticket->touch();
    }

    public function delete(Ticket $ticket): void
    {
        $ticket->delete();
    }

    // ---------------------------------------------------------------- customer

    public function paginateForCustomer(User $customer, int $perPage = 25): LengthAwarePaginator
    {
        return Ticket::query()
            ->forCustomer($customer)
            ->with(['category:id,name,slug', 'assignee:id,name'])
            ->latest()
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function statusCountsForCustomer(User $customer): array
    {
        return $this->countByStatus(Ticket::query()->forCustomer($customer));
    }

    public function recentForCustomer(User $customer, int $limit = 5): Collection
    {
        return Ticket::query()
            ->forCustomer($customer)
            ->with('category:id,name,slug')
            ->latest('updated_at')
            ->latest('id')
            ->limit($limit)
            ->get();
    }

    // ------------------------------------------------------------------- staff

    public function paginateForStaff(TicketFilters $filters, User $viewer, int $perPage = 25): LengthAwarePaginator
    {
        $query = Ticket::query()
            ->with(self::LIST_RELATIONS)
            ->search($filters->search)
            ->when($filters->priority, fn (Builder $q, $priority) => $q->where('priority', $priority))
            ->when($filters->categoryId, fn (Builder $q, int $id) => $q->where('category_id', $id));

        match ($filters->status) {
            TicketFilters::STATUS_ACTIVE => $query->open(),
            TicketFilters::STATUS_ALL => null,
            default => $query->where('status', $filters->status),
        };

        match ($filters->assignee) {
            null => null,
            'me' => $query->assignedTo($viewer),
            'unassigned' => $query->assignedTo(null),
            default => $query->assignedTo((int) $filters->assignee),
        };

        match ($filters->sort) {
            'oldest' => $query->oldest()->oldest('id'),
            'priority' => $query->orderByPriority()->oldest()->oldest('id'),
            default => $query->latest('updated_at')->latest('id'),
        };

        return $query->paginate($perPage)->withQueryString();
    }

    public function statusCountsForAssignee(User $assignee): array
    {
        return $this->countByStatus(Ticket::query()->assignedTo($assignee));
    }

    public function countUnassignedActive(): int
    {
        return Ticket::query()->open()->assignedTo(null)->count();
    }

    public function unassignedActive(int $limit = 10): Collection
    {
        return Ticket::query()
            ->open()
            ->assignedTo(null)
            ->with(self::LIST_RELATIONS)
            ->orderByPriority()
            ->oldest()
            ->oldest('id')
            ->limit($limit)
            ->get();
    }

    public function activeAssignedTo(User $assignee, ?int $limit = null): Collection
    {
        return Ticket::query()
            ->open()
            ->assignedTo($assignee)
            ->with(self::LIST_RELATIONS)
            ->latest('updated_at')
            ->latest('id')
            ->when($limit, fn (Builder $q, int $limit) => $q->limit($limit))
            ->get();
    }

    // ------------------------------------------------------------ conversation

    public function loadConversation(Ticket $ticket, bool $forStaff): Ticket
    {
        return $ticket->load([
            $forStaff ? 'customer:id,name,email' : 'customer:id,name',
            'category:id,name,slug',
            'assignee:id,name',
            // Files attached to the ticket itself, not to a reply.
            'attachments' => fn (HasMany $query) => $query->whereNull('comment_id')->oldest('id'),
            'comments' => function (HasMany $query) use ($forStaff) {
                $query->when(! $forStaff, fn ($q) => $q->where('is_internal', false))
                    ->with(['author:id,name,role', 'attachments'])
                    ->oldest()
                    ->oldest('id');
            },
        ]);
    }

    public function addComment(Ticket $ticket, array $attributes): TicketComment
    {
        return $ticket->comments()->create($attributes);
    }

    public function historyFor(Ticket $ticket, int $limit = 20): Collection
    {
        $comments = TicketComment::query()
            ->where('ticket_id', $ticket->id)
            ->where('is_internal', false)
            ->with('author:id,role')
            ->latest()
            ->latest('id')
            ->limit($limit)
            ->get(['id', 'user_id', 'body', 'created_at']);

        $statusChanges = ActivityLog::query()
            ->where('ticket_id', $ticket->id)
            ->where('action', 'status_changed')
            ->latest()
            ->latest('id')
            ->limit($limit)
            ->get(['id', 'action', 'old_values', 'new_values', 'created_at']);

        return $comments->toBase()
            ->merge($statusChanges)
            ->sortByDesc(fn (TicketComment|ActivityLog $entry) => $entry->created_at)
            ->take($limit)
            ->sortBy(fn (TicketComment|ActivityLog $entry) => $entry->created_at)
            ->values();
    }

    public function hasPublicReplySince(Ticket $ticket, \DateTimeInterface $since): bool
    {
        return TicketComment::query()
            ->where('ticket_id', $ticket->id)
            ->where('is_internal', false)
            ->where('created_at', '>', $since)
            ->exists();
    }

    public function addAttachment(Ticket $ticket, array $attributes): Attachment
    {
        return $ticket->attachments()->create($attributes);
    }

    /**
     * @param  Builder<Ticket>  $query
     * @return array<string, int>
     */
    private function countByStatus(Builder $query): array
    {
        $counts = $query
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->toBase()
            ->pluck('aggregate', 'status');

        return collect(TicketStatus::cases())
            ->mapWithKeys(fn (TicketStatus $status) => [$status->value => (int) ($counts[$status->value] ?? 0)])
            ->all();
    }
}

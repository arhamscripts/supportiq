<?php

namespace App\Repositories\Eloquent;

use App\Enums\TicketStatus;
use App\Models\Attachment;
use App\Models\Ticket;
use App\Models\TicketComment;
use App\Models\User;
use App\Repositories\Contracts\TicketRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class EloquentTicketRepository implements TicketRepositoryInterface
{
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
        $counts = Ticket::query()
            ->forCustomer($customer)
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->toBase()
            ->pluck('aggregate', 'status');

        return collect(TicketStatus::cases())
            ->mapWithKeys(fn (TicketStatus $status) => [$status->value => (int) ($counts[$status->value] ?? 0)])
            ->all();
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

    public function loadConversation(Ticket $ticket, bool $includeInternal): Ticket
    {
        return $ticket->load([
            'customer:id,name',
            'category:id,name,slug',
            'assignee:id,name',
            // Files attached to the ticket itself, not to a reply.
            'attachments' => fn (HasMany $query) => $query->whereNull('comment_id')->oldest('id'),
            'comments' => function (HasMany $query) use ($includeInternal) {
                $query->when(! $includeInternal, fn ($q) => $q->where('is_internal', false))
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

    public function addAttachment(Ticket $ticket, array $attributes): Attachment
    {
        return $ticket->attachments()->create($attributes);
    }
}

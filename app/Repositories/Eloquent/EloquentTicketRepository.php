<?php

namespace App\Repositories\Eloquent;

use App\Models\Ticket;
use App\Models\User;
use App\Repositories\Contracts\TicketRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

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

    public function paginateForCustomer(User $customer, int $perPage = 25): LengthAwarePaginator
    {
        return Ticket::query()
            ->forCustomer($customer)
            ->with(['category:id,name,slug', 'assignee:id,name'])
            ->latest()
            ->latest('id')
            ->paginate($perPage);
    }
}

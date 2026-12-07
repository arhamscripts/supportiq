<?php

namespace App\Http\Requests;

use App\Enums\Role;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Ticket;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * FR-21, FR-22: staff change status, priority, category or assignee.
 * Each field is optional, so one select can be saved at a time.
 */
class UpdateTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Ticket $ticket */
        $ticket = $this->route('ticket');

        return $this->user()->can('update', $ticket)
            && (! $this->has('assigned_to') || $this->user()->can('assign', $ticket));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status' => ['sometimes', Rule::enum(TicketStatus::class)],
            'priority' => ['sometimes', Rule::enum(TicketPriority::class)],
            'category_id' => ['sometimes', 'nullable', 'integer', 'exists:categories,id'],
            'assigned_to' => [
                'sometimes',
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where(fn (Builder $query) => $query
                    ->whereIn('role', [Role::Agent->value, Role::Admin->value])
                    ->where('is_active', true)),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'assigned_to.exists' => 'Tickets can only be assigned to an active agent or admin.',
        ];
    }

    /**
     * The validated changes with ids as integers.
     *
     * @return array{status?: string, priority?: string, category_id?: int|null, assigned_to?: int|null}
     */
    public function changes(): array
    {
        $data = $this->validated();

        foreach (['category_id', 'assigned_to'] as $key) {
            if (array_key_exists($key, $data)) {
                $data[$key] = $data[$key] === null ? null : (int) $data[$key];
            }
        }

        return $data;
    }
}

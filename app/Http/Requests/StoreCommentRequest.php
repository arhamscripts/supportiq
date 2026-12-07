<?php

namespace App\Http\Requests;

use App\Models\Ticket;
use App\Models\TicketComment;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A public reply on a ticket (FR-14). Internal notes get their own request in Phase 3.
 */
class StoreCommentRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Ticket $ticket */
        $ticket = $this->route('ticket');

        return $this->user()->can('create', [TicketComment::class, $ticket, false]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'body' => ['required', 'string', 'min:2', 'max:10000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['body' => 'reply'];
    }
}

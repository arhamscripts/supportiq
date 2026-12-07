<?php

namespace App\Http\Requests;

use App\Models\TicketComment;
use Illuminate\Foundation\Http\FormRequest;

/**
 * FR-23: a public reply or an internal note from the ticket workspace.
 */
class StoreStaffCommentRequest extends FormRequest
{
    public function authorize(): bool
    {
        // A public reply on a closed ticket is refused until it is reopened.
        return $this->user()->can('create', [TicketComment::class, $this->route('ticket'), $this->isInternal()]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'body' => ['required', 'string', 'min:2', 'max:10000'],
            'internal' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['body' => $this->isInternal() ? 'note' : 'reply'];
    }

    public function isInternal(): bool
    {
        return $this->boolean('internal');
    }
}

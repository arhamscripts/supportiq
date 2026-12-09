<?php

namespace App\Http\Requests;

use App\Models\AiSuggestion;
use App\Models\TicketComment;
use App\Services\Ai\Tools\SuggestReplyTool;
use Illuminate\Foundation\Http\FormRequest;

/**
 * FR-43: "Approve & send" an AI draft, as written or edited.
 */
class ApproveDraftRequest extends FormRequest
{
    public function authorize(): bool
    {
        $draft = $this->route('suggestion');

        // A finished, unreviewed draft, on a ticket the agent may reply to
        // (not closed).
        return $draft instanceof AiSuggestion
            && $draft->ticket !== null
            && $this->user()->can('review', $draft)
            && $this->user()->can('create', [TicketComment::class, $draft->ticket, false]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'body' => ['required', 'string', 'min:2', 'max:'.SuggestReplyTool::MAX_BODY],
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

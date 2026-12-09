<?php

namespace App\Http\Requests;

use App\Enums\TicketPriority;
use App\Models\AiSuggestion;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * FR-31: accept the AI triage as suggested, or with the agent's edits.
 */
class AcceptTriageRequest extends FormRequest
{
    public function authorize(): bool
    {
        $suggestion = $this->route('suggestion');

        return $suggestion instanceof AiSuggestion && $this->user()->can('review', $suggestion);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'priority' => ['required', Rule::enum(TicketPriority::class)],
            'summary' => ['required', 'string', 'max:'.config('supportiq.ai.triage.summary_max')],
        ];
    }

    /**
     * @return array{category_id: int, priority: string, summary: string}
     */
    public function values(): array
    {
        return [
            'category_id' => (int) $this->validated('category_id'),
            'priority' => (string) $this->validated('priority'),
            'summary' => (string) $this->validated('summary'),
        ];
    }
}

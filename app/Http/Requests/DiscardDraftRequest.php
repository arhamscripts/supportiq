<?php

namespace App\Http\Requests;

use App\Models\AiSuggestion;
use Illuminate\Foundation\Http\FormRequest;

/**
 * FR-43: discarding a draft needs a reason, which is kept with it.
 */
class DiscardDraftRequest extends FormRequest
{
    public function authorize(): bool
    {
        $draft = $this->route('suggestion');

        return $draft instanceof AiSuggestion && $this->user()->can('review', $draft);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', 'min:3', 'max:500'],
        ];
    }
}

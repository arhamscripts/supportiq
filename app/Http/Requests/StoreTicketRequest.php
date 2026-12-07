<?php

namespace App\Http\Requests;

use App\Models\Ticket;
use App\Rules\AllowedAttachment;
use Illuminate\Foundation\Http\FormRequest;

/**
 * FR-10, FR-11: validation for a new ticket and its attachments.
 */
class StoreTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Ticket::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $limits = config('supportiq.attachments');

        return [
            'subject' => ['required', 'string', 'min:5', 'max:255'],
            'description' => ['required', 'string', 'min:10', 'max:10000'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'attachments' => ['nullable', 'array', 'max:'.$limits['max_files']],
            'attachments.*' => [
                'required',
                'file',
                'max:'.$limits['max_kilobytes'],
                // Allowed extension, and contents that match it.
                AllowedAttachment::fromConfig(),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'category_id' => 'category',
            'attachments.*' => 'attachment',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'attachments.max' => 'You can attach up to :max files.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'subject' => is_string($this->subject) ? trim($this->subject) : $this->subject,
        ]);
    }
}

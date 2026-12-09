<?php

namespace App\Http\Resources;

use App\Models\AiUsageLog;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str;

/**
 * One AI call (FR-45). The list leaves out the prompt and response; the
 * detail drawer's row (loaded by id) has them.
 *
 * @mixin AiUsageLog
 */
class AiUsageLogResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $detail = $this->resource->hasAttribute('prompt');

        return [
            'id' => $this->id,
            'operation' => $this->operation,
            'operation_label' => AiUsageLog::OPERATIONS[$this->operation] ?? Str::headline($this->operation),
            'model' => $this->model,
            'status' => $this->status->value,
            'total_tokens' => $this->total_tokens,
            'latency_ms' => $this->latency_ms,
            'error' => $detail ? $this->error_message : ($this->error_message === null ? null : Str::limit($this->error_message, 160, '…')),
            'user' => $this->user ? ['id' => $this->user->id, 'name' => $this->user->name] : null,
            'ticket' => $this->ticket ? [
                'id' => $this->ticket->id,
                'reference' => $this->ticket->reference,
                'subject' => $this->ticket->subject,
                'deleted' => $this->ticket->trashed(),
            ] : null,
            'suggestion_id' => $this->ai_suggestion_id,
            'created_at' => $this->created_at?->toIso8601String(),
            $this->mergeWhen($detail, fn () => [
                'prompt' => $this->prompt,
                'response' => $this->response,
                'prompt_tokens' => $this->prompt_tokens,
                'completion_tokens' => $this->completion_tokens,
            ]),
        ];
    }
}

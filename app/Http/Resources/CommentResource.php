<?php

namespace App\Http\Resources;

use App\Models\TicketComment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin TicketComment
 */
class CommentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $isStaffViewer = (bool) $request->user()?->isStaff();

        return [
            'id' => $this->id,
            'body' => $this->body,
            'is_internal' => $this->is_internal,
            // Shown to staff only (PRD §6.4 transparency is for the agent UI).
            'is_ai_assisted' => $this->when($isStaffViewer, $this->is_ai_assisted),
            'author' => $this->author ? [
                'id' => $this->author->id,
                'name' => $this->author->name,
                'is_staff' => $this->author->isStaff(),
            ] : null,
            'attachments' => AttachmentResource::collection($this->whenLoaded('attachments')),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}

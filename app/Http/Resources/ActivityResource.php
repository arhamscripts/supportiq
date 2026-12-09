<?php

namespace App\Http\Resources;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One ticket timeline entry (FR-62, NFR-15), described in plain words.
 *
 * @mixin ActivityLog
 */
class ActivityResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'action' => $this->action,
            'description' => $this->describe(),
            'actor' => $this->user ? ['id' => $this->user->id, 'name' => $this->user->name] : null,
            // On the global activity log (FR-62); the ticket page doesn't load it.
            'ticket' => $this->whenLoaded('ticket', fn () => $this->ticket ? [
                'id' => $this->ticket->id,
                'reference' => $this->ticket->reference,
                'subject' => $this->ticket->subject,
                'deleted' => $this->ticket->trashed(),
            ] : null),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }

    private function describe(): string
    {
        $old = $this->old_values ?? [];
        $new = $this->new_values ?? [];

        return match ($this->action) {
            'created' => 'created the ticket',
            'deleted' => 'deleted the ticket',
            'restored' => 'restored the ticket',
            // FR-62: AI accept/reject.
            'ai_triage_accepted' => 'accepted the AI triage',
            'ai_triage_edited' => 'applied an edited AI triage',
            'ai_triage_dismissed' => 'dismissed the AI triage',
            'ai_draft_approved' => 'sent an AI-drafted reply',
            'ai_draft_edited' => 'sent an edited AI-drafted reply',
            'ai_draft_discarded' => isset($new['reason']) ? sprintf('discarded an AI draft (%s)', $new['reason']) : 'discarded an AI draft',
            'status_changed' => sprintf(
                'changed the status from %s to %s',
                $this->label(TicketStatus::class, $old['status'] ?? null),
                $this->label(TicketStatus::class, $new['status'] ?? null),
            ),
            'priority_changed' => sprintf(
                'changed the priority from %s to %s',
                $this->label(TicketPriority::class, $old['priority'] ?? null),
                $this->label(TicketPriority::class, $new['priority'] ?? null),
            ),
            'category_changed' => $this->describeChange('category', $old, $new, 'category_id', 'set the category to %2$s', 'removed the category %1$s', 'changed the category from %1$s to %2$s'),
            'assigned' => $this->describeChange('assignee', $old, $new, 'assigned_to', 'assigned the ticket to %2$s', 'unassigned %1$s', 'reassigned the ticket from %1$s to %2$s'),
            default => str_replace('_', ' ', $this->action),
        };
    }

    /**
     * @param  class-string<TicketStatus|TicketPriority>  $enum
     */
    private function label(string $enum, ?string $value): string
    {
        return $value === null ? 'none' : ($enum::tryFrom($value)?->label() ?? $value);
    }

    /**
     * For values stored as {id, name}: pick the wording for set, removed or changed.
     *
     * @param  array<string, mixed>  $old
     * @param  array<string, mixed>  $new
     */
    private function describeChange(string $noun, array $old, array $new, string $idKey, string $set, string $removed, string $changed): string
    {
        $name = fn (array $values) => $values['name'] ?? (isset($values[$idKey]) ? "{$noun} #{$values[$idKey]}" : null);
        $from = $name($old);
        $to = $name($new);

        // "Bilal assigned the ticket to themselves", not "... to Bilal".
        if ($to !== null && $this->user_id !== null && ($new[$idKey] ?? null) === $this->user_id) {
            $to = 'themselves';
        }

        return match (true) {
            $from === null => sprintf($set, $from, $to),
            $to === null => sprintf($removed, $from, $to),
            default => sprintf($changed, $from, $to),
        };
    }
}

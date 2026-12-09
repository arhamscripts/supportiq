<?php

namespace App\Services\Ai\Tools;

use App\Enums\TicketStatus;
use App\Models\ActivityLog;
use App\Models\TicketComment;
use App\Repositories\Contracts\TicketRepositoryInterface;
use App\Services\Ai\PromptRedactor;
use Illuminate\Support\Str;

/**
 * get_ticket_history (FR-41, §6.3): public replies and status changes of the
 * ticket being answered. It takes no ticket id from the model: it is locked
 * to the current ticket (§6.4), and internal notes are never included.
 */
class GetTicketHistoryTool implements AiTool
{
    private const MAX_MESSAGE = 1500;

    public function __construct(
        private TicketRepositoryInterface $tickets,
        private PromptRedactor $redactor,
    ) {}

    public function name(): string
    {
        return 'get_ticket_history';
    }

    public function schema(): array
    {
        return [
            'type' => 'function',
            'function' => [
                'name' => $this->name(),
                'description' => 'Get the conversation so far on the ticket you are answering: public replies from the customer and support, and status changes, oldest first.',
                'parameters' => ['type' => 'object', 'properties' => new \stdClass],
            ],
        ];
    }

    public function handle(array $args, ReplyContext $context): array
    {
        $ticket = $context->ticket;

        $entries = $this->tickets->historyFor($ticket)->map(function (TicketComment|ActivityLog $entry) use ($ticket) {
            $at = $entry->created_at?->toIso8601String();

            if ($entry instanceof ActivityLog) {
                return [
                    'at' => $at,
                    'event' => sprintf(
                        'Status changed from %s to %s',
                        $this->statusLabel($entry->old_values['status'] ?? null),
                        $this->statusLabel($entry->new_values['status'] ?? null),
                    ),
                ];
            }

            return [
                'at' => $at,
                'from' => $entry->author?->isStaff() ? 'support agent' : 'the customer',
                'message' => Str::limit($this->redactor->redact($entry->body, $ticket), self::MAX_MESSAGE),
            ];
        });

        return [
            'ticket' => $ticket->reference,
            'status' => $ticket->status->label(),
            'opened_at' => $ticket->created_at?->toIso8601String(),
            'history' => $entries->all(),
        ];
    }

    private function statusLabel(mixed $value): string
    {
        return is_string($value) ? (TicketStatus::tryFrom($value)?->label() ?? $value) : 'unknown';
    }
}

<?php

namespace Database\Factories;

use App\Enums\AiSuggestionStatus;
use App\Enums\AiSuggestionType;
use App\Enums\TicketPriority;
use App\Models\AiSuggestion;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AiSuggestion>
 */
class AiSuggestionFactory extends Factory
{
    /**
     * Defaults to a pending triage suggestion.
     */
    public function definition(): array
    {
        return [
            'ticket_id' => Ticket::factory(),
            'requested_by' => null,
            'type' => AiSuggestionType::Triage,
            'payload' => [
                'category' => 'technical',
                'priority' => fake()->randomElement(TicketPriority::cases())->value,
                'summary' => fake()->sentence(15),
            ],
            'status' => AiSuggestionStatus::Pending,
        ];
    }

    public function reply(): static
    {
        return $this->state(fn () => [
            'type' => AiSuggestionType::Reply,
            'requested_by' => User::factory()->agent(),
            'payload' => ['body' => fake()->paragraphs(2, true)],
        ]);
    }

    public function status(AiSuggestionStatus $status): static
    {
        return $this->state(fn () => [
            'status' => $status,
            'reviewed_by' => in_array($status, [AiSuggestionStatus::Pending, AiSuggestionStatus::Failed], true)
                ? null
                : User::factory()->agent(),
            'reviewed_at' => $status === AiSuggestionStatus::Pending ? null : now(),
            'reject_reason' => $status === AiSuggestionStatus::Rejected ? fake()->sentence() : null,
        ]);
    }
}

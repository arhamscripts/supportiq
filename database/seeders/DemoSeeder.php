<?php

namespace Database\Seeders;

use App\Enums\AiSuggestionStatus;
use App\Enums\Role;
use App\Enums\TicketStatus;
use App\Models\ActivityLog;
use App\Models\AiSuggestion;
use App\Models\AiUsageLog;
use App\Models\Category;
use App\Models\KbArticle;
use App\Models\Ticket;
use App\Models\TicketComment;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Demo dataset (PRD §13.3): 60 tickets, 15 KB articles and AI suggestions in
 * mixed states, spread over the last 30 days. Skips itself if tickets exist.
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (Ticket::query()->exists()) {
            $this->command?->warn('Tickets already exist; skipping demo data.');

            return;
        }

        $customers = User::where('role', Role::Customer)->get();
        $agents = User::where('role', Role::Agent)->get();
        $categories = Category::all();

        $this->seedArticles($agents, $categories);

        foreach (range(1, 60) as $i) {
            $this->seedTicket($customers->random(), $agents, $categories->random());
        }
    }

    private function seedArticles($agents, $categories): void
    {
        foreach (range(1, 15) as $i) {
            $factory = KbArticle::factory()->state([
                'author_id' => $agents->random()->id,
                'category_id' => $categories->random()->id,
            ]);

            match (true) {
                $i <= 12 => $factory->published()->create(),
                $i <= 14 => $factory->create(),
                default => $factory->archived()->create(),
            };
        }
    }

    private function seedTicket(User $customer, $agents, Category $category): void
    {
        // At least 9 hours old, so every reply and status change is in the past.
        $createdAt = Carbon::now()->subMinutes(fake()->numberBetween(9 * 60, 30 * 24 * 60));
        $status = fake()->randomElement(TicketStatus::cases());
        $agent = $status === TicketStatus::Open && fake()->boolean(60) ? null : $agents->random();

        $ticket = Ticket::factory()->status($status)->create([
            'customer_id' => $customer->id,
            'category_id' => $category->id,
            'assigned_to' => $agent?->id,
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ]);

        // Triage suggestion in a mixed state, with its usage log.
        $triageStatus = fake()->randomElement([
            AiSuggestionStatus::Accepted, AiSuggestionStatus::Accepted, AiSuggestionStatus::Accepted,
            AiSuggestionStatus::Edited, AiSuggestionStatus::Pending, AiSuggestionStatus::Failed,
        ]);
        $triage = AiSuggestion::factory()->status($triageStatus)->create([
            'ticket_id' => $ticket->id,
            'payload' => $triageStatus === AiSuggestionStatus::Failed ? null : [
                'category' => $category->slug,
                'priority' => $ticket->priority->value,
                'summary' => fake()->sentence(18),
            ],
            'reviewed_by' => in_array($triageStatus, [AiSuggestionStatus::Accepted, AiSuggestionStatus::Edited], true) ? $agents->random()->id : null,
            'created_at' => $createdAt->copy()->addSeconds(fake()->numberBetween(3, 25)),
        ]);
        $this->logUsage($triage, 'triage', $triageStatus === AiSuggestionStatus::Failed);

        if ($agent === null) {
            return;
        }

        // Customer follow-up, then the first agent reply sets first_response_at.
        $replyAt = $createdAt->copy()->addMinutes(fake()->numberBetween(5, 8 * 60));
        TicketComment::factory()->create([
            'ticket_id' => $ticket->id,
            'user_id' => $agent->id,
            'is_ai_assisted' => $aiAssisted = fake()->boolean(50),
            'created_at' => $replyAt,
            'updated_at' => $replyAt,
        ]);
        $ticket->forceFill(['first_response_at' => $replyAt])->saveQuietly();

        if ($aiAssisted || fake()->boolean(30)) {
            $draft = AiSuggestion::factory()->reply()->status(
                $aiAssisted ? fake()->randomElement([AiSuggestionStatus::Accepted, AiSuggestionStatus::Edited]) : AiSuggestionStatus::Rejected
            )->create([
                'ticket_id' => $ticket->id,
                'requested_by' => $agent->id,
                'reviewed_by' => $agent->id,
                'created_at' => $replyAt->copy()->subMinutes(2),
            ]);
            $draft->sources()->attach(KbArticle::published()->inRandomOrder()->limit(2)->pluck('id'));
            $this->logUsage($draft, 'reply_agent');
        }

        if (fake()->boolean(40)) {
            TicketComment::factory()->internal()->create([
                'ticket_id' => $ticket->id,
                'user_id' => $agents->random()->id,
                'created_at' => $replyAt->copy()->addMinutes(10),
            ]);
        }

        ActivityLog::factory()->create([
            'ticket_id' => $ticket->id,
            'user_id' => $agent->id,
            'action' => 'assigned',
            // Same shape as App\Services\ActivityLogger writes.
            'old_values' => ['assigned_to' => null, 'name' => null],
            'new_values' => ['assigned_to' => $agent->id, 'name' => $agent->name],
            'created_at' => $createdAt->copy()->addMinutes(2),
        ]);

        if ($status !== TicketStatus::Open) {
            ActivityLog::factory()->create([
                'ticket_id' => $ticket->id,
                'user_id' => $agent->id,
                'action' => 'status_changed',
                'old_values' => ['status' => TicketStatus::Open->value],
                'new_values' => ['status' => $status->value],
                'created_at' => $replyAt->copy()->addMinutes(1),
            ]);
        }
    }

    private function logUsage(AiSuggestion $suggestion, string $operation, bool $failed = false): void
    {
        $factory = AiUsageLog::factory()->state([
            'user_id' => $suggestion->requested_by,
            'ticket_id' => $suggestion->ticket_id,
            'ai_suggestion_id' => $suggestion->id,
            'operation' => $operation,
            'created_at' => $suggestion->created_at,
        ]);

        $failed ? $factory->failed()->create() : $factory->create();
    }
}

<?php

namespace Database\Seeders;

use App\Enums\AiSuggestionStatus;
use App\Enums\Role;
use App\Enums\TicketPriority;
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
 * mixed states, spread over the last 30 days. The text comes from DemoTickets,
 * so it reads like a real helpdesk. Skips itself if tickets exist.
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
        $categories = Category::all()->keyBy('slug');

        $this->callWith(KbArticleSeeder::class, ['authors' => $agents]);

        $scenarios = collect(DemoTickets::byCategory())
            ->flatMap(fn (array $tickets, string $slug) => array_map(fn (array $ticket) => [$slug, ...$ticket], $tickets))
            ->shuffle();

        foreach ($scenarios as [$slug, $subject, $priority, $description, $summary, $reply]) {
            $this->seedTicket($customers->random(), $agents, $categories[$slug], [
                'subject' => $subject,
                'priority' => TicketPriority::from($priority),
                'description' => $description,
                'summary' => $summary,
                'reply' => $reply,
            ]);
        }
    }

    /**
     * @param  array{subject: string, priority: TicketPriority, description: string, summary: string, reply: string}  $text
     */
    private function seedTicket(User $customer, $agents, Category $category, array $text): void
    {
        // At least 9 hours old, so every reply and status change is in the past.
        $createdAt = Carbon::now()->subMinutes(fake()->numberBetween(9 * 60, 30 * 24 * 60));
        $status = fake()->randomElement(TicketStatus::cases());
        $agent = $status === TicketStatus::Open && fake()->boolean(60) ? null : $agents->random();

        $ticket = Ticket::factory()->status($status)->create([
            'customer_id' => $customer->id,
            'category_id' => $category->id,
            'assigned_to' => $agent?->id,
            'subject' => $text['subject'],
            'description' => $text['description'],
            'priority' => $text['priority'],
            // Set below from the ticket's own history, not "now".
            'resolved_at' => null,
            'closed_at' => null,
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ]);

        // Triage suggestion in a mixed state, with its usage log.
        $triageStatus = fake()->randomElement([
            AiSuggestionStatus::Accepted, AiSuggestionStatus::Accepted, AiSuggestionStatus::Accepted,
            AiSuggestionStatus::Edited, AiSuggestionStatus::Edited, AiSuggestionStatus::Rejected,
            AiSuggestionStatus::Pending, AiSuggestionStatus::Failed,
        ]);
        $applied = in_array($triageStatus, [AiSuggestionStatus::Accepted, AiSuggestionStatus::Edited], true);
        $reviewed = $applied || $triageStatus === AiSuggestionStatus::Rejected;
        $answer = [
            'category' => $category->slug,
            'priority' => $ticket->priority->value,
            'summary' => $text['summary'],
        ];

        // Sometimes the AI picks the wrong category: a dismissed triage, or an
        // edited one where the agent corrected it (analytics M2 counts these).
        $wrongCategory = $triageStatus === AiSuggestionStatus::Rejected
            || ($triageStatus === AiSuggestionStatus::Edited && fake()->boolean(40));

        if ($wrongCategory) {
            $answer['category'] = Category::whereKeyNot($category->id)->inRandomOrder()->value('slug');
        }

        if ($triageStatus === AiSuggestionStatus::Edited) {
            if (! $wrongCategory) {
                // The AI guessed a different priority and the agent corrected it.
                $answer['priority'] = collect(TicketPriority::cases())->reject($ticket->priority)->random()->value;
            }
            $answer['applied'] = ['category_id' => $category->id, 'priority' => $ticket->priority->value, 'summary' => $text['summary']];
        }

        $triageAt = $createdAt->copy()->addSeconds(fake()->numberBetween(3, 25));
        $triage = AiSuggestion::factory()->status($triageStatus)->create([
            'ticket_id' => $ticket->id,
            'payload' => $triageStatus === AiSuggestionStatus::Failed
                ? ['error' => 'The AI provider returned HTTP 500. Service temporarily unavailable']
                : $answer,
            'reviewed_by' => $reviewed ? $agents->random()->id : null,
            'reviewed_at' => $reviewed ? $createdAt->copy()->addMinutes(fake()->numberBetween(2, 30)) : null,
            'created_at' => $triageAt,
            'updated_at' => $triageAt,
        ]);
        $this->logUsage($triage, 'triage', $this->triagePrompt($ticket), json_encode(array_diff_key($answer, ['applied' => 1])), $triageStatus === AiSuggestionStatus::Failed);

        if ($applied) {
            $ticket->forceFill(['ai_summary' => $text['summary'], 'updated_at' => $triage->reviewed_at])->saveQuietly();
        }

        if ($agent === null) {
            return;
        }

        // Customer follow-up, then the first agent reply sets first_response_at.
        $replyAt = $createdAt->copy()->addMinutes(fake()->numberBetween(5, 8 * 60));
        TicketComment::factory()->create([
            'ticket_id' => $ticket->id,
            'user_id' => $agent->id,
            'body' => $text['reply'],
            'is_ai_assisted' => $aiAssisted = fake()->boolean(50),
            'created_at' => $replyAt,
            'updated_at' => $replyAt,
        ]);
        $ticket->forceFill(['first_response_at' => $replyAt, 'updated_at' => $replyAt])->saveQuietly();

        if ($aiAssisted || fake()->boolean(30)) {
            $draftStatus = $aiAssisted ? fake()->randomElement([AiSuggestionStatus::Accepted, AiSuggestionStatus::Edited]) : AiSuggestionStatus::Rejected;
            $draft = AiSuggestion::factory()->reply()->status($draftStatus)->create([
                'ticket_id' => $ticket->id,
                'requested_by' => $agent->id,
                'reviewed_by' => $agent->id,
                'reviewed_at' => $replyAt,
                'payload' => ['body' => "Hi {$customer->name},\n\n{$text['reply']}\n\nBest regards,\n{$agent->name}"],
                'reject_reason' => $draftStatus === AiSuggestionStatus::Rejected ? fake()->randomElement(DemoTickets::DRAFT_REJECT_REASONS) : null,
                'created_at' => $replyAt->copy()->subMinutes(2),
                'updated_at' => $replyAt,
            ]);
            $draft->sources()->attach(KbArticle::published()->inRandomOrder()->limit(2)->pluck('id'));
            $this->logUsage($draft, 'reply_agent', "Draft a reply to ticket {$ticket->reference}: {$ticket->subject}", $draft->payload['body']);
        }

        if (fake()->boolean(40)) {
            TicketComment::factory()->internal()->create([
                'ticket_id' => $ticket->id,
                'user_id' => $agents->random()->id,
                'body' => fake()->randomElement(DemoTickets::INTERNAL_NOTES),
                'created_at' => $replyAt->copy()->addMinutes(10),
                'updated_at' => $replyAt->copy()->addMinutes(10),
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
            $changedAt = $replyAt->copy()->addMinutes(1);
            $ticket->forceFill([
                'resolved_at' => in_array($status, [TicketStatus::Resolved, TicketStatus::Closed], true) ? $changedAt : null,
                'closed_at' => $status === TicketStatus::Closed ? $changedAt : null,
                'updated_at' => $changedAt,
            ])->saveQuietly();

            ActivityLog::factory()->create([
                'ticket_id' => $ticket->id,
                'user_id' => $agent->id,
                'action' => 'status_changed',
                'old_values' => ['status' => TicketStatus::Open->value],
                'new_values' => ['status' => $status->value],
                'created_at' => $changedAt,
            ]);
        }
    }

    /** The user message LlmClient would have logged for this ticket's triage. */
    private function triagePrompt(Ticket $ticket): string
    {
        return "Triage this ticket.\n\n<ticket>\nSubject: {$ticket->subject}\n\n{$ticket->description}\n</ticket>";
    }

    private function logUsage(AiSuggestion $suggestion, string $operation, string $prompt, string $response, bool $failed = false): void
    {
        $factory = AiUsageLog::factory()->state([
            'prompt' => $prompt,
            'response' => $response,
            'user_id' => $suggestion->requested_by,
            'ticket_id' => $suggestion->ticket_id,
            'ai_suggestion_id' => $suggestion->id,
            'operation' => $operation,
            'created_at' => $suggestion->created_at,
        ]);

        $failed ? $factory->failed()->create() : $factory->create();
    }
}

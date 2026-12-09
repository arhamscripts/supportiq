<?php

namespace App\Models;

use App\Enums\AiSuggestionStatus;
use App\Enums\AiSuggestionType;
use Database\Factories\AiSuggestionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A triage suggestion or a reply draft. Never shown to customers and never
 * acted on without an agent's review (FR-43, FR-44).
 *
 * @property AiSuggestionType $type
 * @property AiSuggestionStatus $status
 * @property array<string, mixed>|null $payload
 */
class AiSuggestion extends Model
{
    /** @use HasFactory<AiSuggestionFactory> */
    use HasFactory;

    protected $fillable = [
        'ticket_id',
        'requested_by',
        'type',
        'payload',
        'status',
        'reviewed_by',
        'reviewed_at',
        'reject_reason',
    ];

    protected $attributes = [
        'status' => 'pending',
    ];

    protected function casts(): array
    {
        return [
            'type' => AiSuggestionType::class,
            'status' => AiSuggestionStatus::class,
            'payload' => 'array',
            'reviewed_at' => 'datetime',
        ];
    }

    /**
     * Queued or being worked on: pending, with no answer yet.
     */
    public function isRunning(): bool
    {
        return $this->status === AiSuggestionStatus::Pending && $this->payload === null;
    }

    /**
     * Has an answer that no one has accepted, edited or dismissed yet.
     */
    public function isReviewable(): bool
    {
        return $this->status === AiSuggestionStatus::Pending && $this->payload !== null;
    }

    /**
     * @return BelongsTo<Ticket, $this>
     */
    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * Knowledge-base articles the reply draft used (FR-42).
     *
     * @return BelongsToMany<KbArticle, $this>
     */
    public function sources(): BelongsToMany
    {
        return $this->belongsToMany(KbArticle::class, 'ai_suggestion_sources');
    }

    /**
     * @return HasMany<AiUsageLog, $this>
     */
    public function usageLogs(): HasMany
    {
        return $this->hasMany(AiUsageLog::class);
    }
}

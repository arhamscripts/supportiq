<?php

namespace App\Models;

use App\Enums\AiUsageStatus;
use Database\Factories\AiUsageLogFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Append-only record of one LLM or embedding call (FR-45).
 *
 * @property AiUsageStatus $status
 */
class AiUsageLog extends Model
{
    /** @use HasFactory<AiUsageLogFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    /** Operation => label, for the AI usage log filter (FR-45). */
    public const OPERATIONS = [
        'triage' => 'Triage',
        'reply_agent' => 'Reply agent',
        'kb_search' => 'KB search',
        'embedding' => 'Article embedding',
    ];

    protected $fillable = [
        'user_id',
        'ticket_id',
        'ai_suggestion_id',
        'operation',
        'model',
        'prompt',
        'response',
        'prompt_tokens',
        'completion_tokens',
        'total_tokens',
        'latency_ms',
        'status',
        'error_message',
    ];

    protected function casts(): array
    {
        return [
            'status' => AiUsageStatus::class,
            'prompt_tokens' => 'integer',
            'completion_tokens' => 'integer',
            'total_tokens' => 'integer',
            'latency_ms' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('AI usage logs are append-only.'));
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Ticket, $this>
     */
    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    /**
     * @return BelongsTo<AiSuggestion, $this>
     */
    public function suggestion(): BelongsTo
    {
        return $this->belongsTo(AiSuggestion::class, 'ai_suggestion_id');
    }
}

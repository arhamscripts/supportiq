<?php

namespace App\Models;

use App\Enums\AiSuggestionType;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Observers\TicketObserver;
use Database\Factories\TicketFactory;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string|null $reference
 * @property TicketStatus $status
 * @property TicketPriority $priority
 * @property Carbon|null $first_response_at
 * @property Carbon|null $resolved_at
 * @property Carbon|null $closed_at
 */
#[ObservedBy(TicketObserver::class)]
class Ticket extends Model
{
    /** @use HasFactory<TicketFactory> */
    use HasFactory, SoftDeletes;

    public const REFERENCE_PREFIX = 'SIQ-';

    /**
     * `reference` is generated from the id and never mass-assigned.
     * Services only pass FormRequest-validated data into fill().
     */
    protected $fillable = [
        'customer_id',
        'assigned_to',
        'category_id',
        'subject',
        'description',
        'status',
        'priority',
        'ai_summary',
        'first_response_at',
        'resolved_at',
        'closed_at',
    ];

    protected $attributes = [
        'status' => 'open',
        'priority' => 'medium',
    ];

    protected function casts(): array
    {
        return [
            'status' => TicketStatus::class,
            'priority' => TicketPriority::class,
            'first_response_at' => 'datetime',
            'resolved_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // FR-12: readable reference such as SIQ-000123, derived from the id.
        static::created(function (Ticket $ticket) {
            if ($ticket->reference === null) {
                $ticket->forceFill(['reference' => static::formatReference($ticket->id)])->saveQuietly();
            }
        });
    }

    public static function formatReference(int $id): string
    {
        return self::REFERENCE_PREFIX.str_pad((string) $id, 6, '0', STR_PAD_LEFT);
    }

    // ---------------------------------------------------------------- relations

    /**
     * @return BelongsTo<User, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * All comments, including internal notes. Staff only.
     *
     * @return HasMany<TicketComment, $this>
     */
    public function comments(): HasMany
    {
        return $this->hasMany(TicketComment::class);
    }

    /**
     * Comments a customer may see (internal notes excluded).
     *
     * @return HasMany<TicketComment, $this>
     */
    public function publicComments(): HasMany
    {
        return $this->hasMany(TicketComment::class)->where('is_internal', false);
    }

    /**
     * @return HasMany<Attachment, $this>
     */
    public function attachments(): HasMany
    {
        return $this->hasMany(Attachment::class);
    }

    /**
     * @return HasMany<AiSuggestion, $this>
     */
    public function aiSuggestions(): HasMany
    {
        return $this->hasMany(AiSuggestion::class);
    }

    /**
     * The most recent triage suggestion for this ticket.
     *
     * @return HasOne<AiSuggestion, $this>
     */
    public function latestTriage(): HasOne
    {
        return $this->hasOne(AiSuggestion::class)->ofMany(
            ['id' => 'max'],
            fn (Builder $query) => $query->where('type', AiSuggestionType::Triage),
        );
    }

    /**
     * @return HasMany<ActivityLog, $this>
     */
    public function activities(): HasMany
    {
        return $this->hasMany(ActivityLog::class);
    }

    // ------------------------------------------------------------------- scopes

    /**
     * Tickets still being worked on (not resolved or closed).
     *
     * @param  Builder<Ticket>  $query
     */
    public function scopeOpen(Builder $query): void
    {
        $query->whereIn('status', TicketStatus::active());
    }

    /**
     * @param  Builder<Ticket>  $query
     */
    public function scopeAssignedTo(Builder $query, User|int|null $user): void
    {
        $user === null
            ? $query->whereNull('assigned_to')
            : $query->where('assigned_to', $user instanceof User ? $user->id : $user);
    }

    /**
     * @param  Builder<Ticket>  $query
     */
    public function scopeForCustomer(Builder $query, User|int $user): void
    {
        $query->where('customer_id', $user instanceof User ? $user->id : $user);
    }

    /**
     * Most urgent first. Priorities are strings, so the order is spelled out.
     *
     * @param  Builder<Ticket>  $query
     */
    public function scopeOrderByPriority(Builder $query, string $direction = 'desc'): void
    {
        $cases = collect(TicketPriority::cases())
            ->map(fn (TicketPriority $priority, int $rank) => "WHEN '{$priority->value}' THEN {$rank}")
            ->implode(' ');

        $query->orderByRaw("CASE priority {$cases} END ".($direction === 'asc' ? 'asc' : 'desc'));
    }

    /**
     * Case-insensitive match on subject, description or reference.
     * whereLike() uses ILIKE on PostgreSQL and LIKE on SQLite.
     *
     * @param  Builder<Ticket>  $query
     */
    public function scopeSearch(Builder $query, ?string $term): void
    {
        $term = trim((string) $term);

        if ($term === '') {
            return;
        }

        $query->where(function (Builder $query) use ($term) {
            $query->whereLike('subject', "%{$term}%")
                ->orWhereLike('description', "%{$term}%")
                ->orWhereLike('reference', "%{$term}%");
        });
    }
}

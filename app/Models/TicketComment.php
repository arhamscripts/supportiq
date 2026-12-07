<?php

namespace App\Models;

use Database\Factories\TicketCommentFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property bool $is_internal
 * @property bool $is_ai_assisted
 */
class TicketComment extends Model
{
    /** @use HasFactory<TicketCommentFactory> */
    use HasFactory;

    protected $fillable = [
        'ticket_id',
        'user_id',
        'body',
        'is_internal',
        'is_ai_assisted',
    ];

    protected $attributes = [
        'is_internal' => false,
        'is_ai_assisted' => false,
    ];

    protected function casts(): array
    {
        return [
            'is_internal' => 'boolean',
            'is_ai_assisted' => 'boolean',
        ];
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
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * @return HasMany<Attachment, $this>
     */
    public function attachments(): HasMany
    {
        return $this->hasMany(Attachment::class, 'comment_id');
    }

    /**
     * @param  Builder<TicketComment>  $query
     */
    public function scopePublic(Builder $query): void
    {
        $query->where('is_internal', false);
    }

    /**
     * @param  Builder<TicketComment>  $query
     */
    public function scopeInternal(Builder $query): void
    {
        $query->where('is_internal', true);
    }
}

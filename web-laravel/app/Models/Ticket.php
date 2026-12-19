<?php

namespace App\Models;

use App\Enums\SentimentLabel;
use App\Enums\TicketCategory;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use Database\Factories\TicketFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Ticket extends Model
{
    /** @use HasFactory<TicketFactory> */
    use HasFactory, SoftDeletes;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'ticket_code',
        'idempotency_key',
        'user_id',
        'assigned_to',
        'category',
        'subject',
        'message',
        'status',
        'priority',
        'priority_rank',
        'sentiment',
        'negative_probability',
        'is_manually_overridden',
        'needs_ai_recheck',
        'lock_version',
        'analyzed_at',
        'resolved_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'category' => TicketCategory::class,
            'status' => TicketStatus::class,
            'priority' => TicketPriority::class,
            'priority_rank' => 'integer',
            'sentiment' => SentimentLabel::class,
            'negative_probability' => 'float',
            'is_manually_overridden' => 'boolean',
            'needs_ai_recheck' => 'boolean',
            'lock_version' => 'integer',
            'analyzed_at' => 'datetime',
            'resolved_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /**
     * @return HasMany<TicketAnalysis, $this>
     */
    public function analyses(): HasMany
    {
        return $this->hasMany(TicketAnalysis::class)->orderByDesc('id');
    }

    /**
     * @return HasOne<TicketAnalysis, $this>
     */
    public function latestAnalysis(): HasOne
    {
        return $this->hasOne(TicketAnalysis::class)->latestOfMany();
    }

    /**
     * @return HasMany<TicketAuditLog, $this>
     */
    public function auditLogs(): HasMany
    {
        return $this->hasMany(TicketAuditLog::class)->orderByDesc('id');
    }
}

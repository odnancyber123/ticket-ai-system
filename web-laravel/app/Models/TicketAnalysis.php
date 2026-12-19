<?php

namespace App\Models;

use App\Enums\AnalysisSource;
use App\Enums\SentimentLabel;
use App\Enums\TicketPriority;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class TicketAnalysis extends Model
{
    public const UPDATED_AT = null;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'ticket_id',
        'source',
        'sentiment',
        'negative_probability',
        'assigned_priority',
        'urgency_keywords',
        'model_version',
        'latency_ms',
        'notes',
        'created_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'source' => AnalysisSource::class,
            'sentiment' => SentimentLabel::class,
            'negative_probability' => 'float',
            'assigned_priority' => TicketPriority::class,
            'urgency_keywords' => 'array',
            'latency_ms' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new LogicException('ticket_analyses records are append-only and cannot be updated.');
        });

        static::deleting(function (): void {
            throw new LogicException('ticket_analyses records are append-only and cannot be deleted.');
        });
    }

    /**
     * @return BelongsTo<Ticket, $this>
     */
    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }
}

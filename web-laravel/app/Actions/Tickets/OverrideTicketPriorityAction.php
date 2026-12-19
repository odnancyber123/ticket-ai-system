<?php

namespace App\Actions\Tickets;

use App\Enums\AnalysisSource;
use App\Enums\SentimentLabel;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Exceptions\OptimisticLockException;
use App\Models\Ticket;
use App\Models\TicketAnalysis;
use App\Models\TicketAuditLog;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class OverrideTicketPriorityAction
{
    public function execute(
        Ticket $ticket,
        User $actor,
        TicketPriority $newPriority,
        ?TicketStatus $newStatus,
        string $reason,
        int $expectedLockVersion,
    ): Ticket {
        $updated = DB::transaction(function () use ($ticket, $actor, $newPriority, $newStatus, $reason, $expectedLockVersion): Ticket {
            /** @var Ticket $locked */
            $locked = Ticket::whereKey($ticket->id)->lockForUpdate()->firstOrFail();

            if ($locked->lock_version !== $expectedLockVersion) {
                throw new OptimisticLockException;
            }

            $targetStatus = $newStatus ?? $locked->status;
            if (! $locked->status->canTransitionTo($targetStatus)) {
                throw new InvalidArgumentException(sprintf(
                    'Transisi status dari %s ke %s tidak diperbolehkan.',
                    $locked->status->label(),
                    $targetStatus->label()
                ));
            }

            $oldValues = [
                'priority' => $locked->priority->value,
                'status' => $locked->status->value,
                'is_manually_overridden' => $locked->is_manually_overridden,
            ];

            $resolvedAt = $locked->resolved_at;
            if ($targetStatus === TicketStatus::RESOLVED && $resolvedAt === null) {
                $resolvedAt = now();
            } elseif (in_array($targetStatus, [TicketStatus::OPEN, TicketStatus::IN_PROGRESS, TicketStatus::ESCALATED], true)) {
                $resolvedAt = null;
            }

            $locked->update([
                'priority' => $newPriority,
                'priority_rank' => $newPriority->rank(),
                'status' => $targetStatus,
                'assigned_to' => $locked->assigned_to ?? $actor->id,
                'is_manually_overridden' => true,
                'resolved_at' => $resolvedAt,
                'lock_version' => $locked->lock_version + 1,
            ]);

            TicketAnalysis::create([
                'ticket_id' => $locked->id,
                'source' => AnalysisSource::MANUAL_OVERRIDE,
                'sentiment' => $locked->sentiment ?? SentimentLabel::NEUTRAL,
                'negative_probability' => $locked->negative_probability ?? 0.0,
                'assigned_priority' => $newPriority,
                'urgency_keywords' => [],
                'model_version' => 'manual-override',
                'latency_ms' => 0,
                'notes' => mb_substr($reason, 0, 255),
                'created_at' => now(),
            ]);

            TicketAuditLog::create([
                'ticket_id' => $locked->id,
                'actor_id' => $actor->id,
                'action' => 'manual_override',
                'old_values' => $oldValues,
                'new_values' => [
                    'priority' => $locked->priority->value,
                    'status' => $locked->status->value,
                    'is_manually_overridden' => true,
                ],
                'reason' => mb_substr($reason, 0, 255),
                'created_at' => now(),
            ]);

            return $locked->refresh();
        });

        Cache::forget((string) config('ai.dashboard_cache_key', 'dashboard:metrics:v1'));

        return $updated;
    }
}

<?php

namespace App\Actions\Tickets;

use App\Enums\TicketStatus;
use App\Exceptions\OptimisticLockException;
use App\Models\Ticket;
use App\Models\TicketAuditLog;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class UpdateTicketStatusAction
{
    public function execute(
        Ticket $ticket,
        User $actor,
        TicketStatus $newStatus,
        ?string $reason,
        int $expectedLockVersion,
    ): Ticket {
        $updated = DB::transaction(function () use ($ticket, $actor, $newStatus, $reason, $expectedLockVersion): Ticket {
            /** @var Ticket $locked */
            $locked = Ticket::whereKey($ticket->id)->lockForUpdate()->firstOrFail();

            if ($locked->lock_version !== $expectedLockVersion) {
                throw new OptimisticLockException;
            }

            if (! $locked->status->canTransitionTo($newStatus)) {
                throw new InvalidArgumentException(sprintf(
                    'Transisi status dari %s ke %s tidak diperbolehkan.',
                    $locked->status->label(),
                    $newStatus->label()
                ));
            }

            $oldValues = [
                'status' => $locked->status->value,
                'assigned_to' => $locked->assigned_to,
                'resolved_at' => $locked->resolved_at?->toIso8601String(),
            ];

            $resolvedAt = $locked->resolved_at;
            if ($newStatus === TicketStatus::RESOLVED) {
                $resolvedAt = now();
            } elseif (in_array($newStatus, [TicketStatus::OPEN, TicketStatus::IN_PROGRESS, TicketStatus::ESCALATED], true)) {
                $resolvedAt = null;
            }

            $locked->update([
                'status' => $newStatus,
                'assigned_to' => $locked->assigned_to ?? $actor->id,
                'resolved_at' => $resolvedAt,
                'lock_version' => $locked->lock_version + 1,
            ]);

            TicketAuditLog::create([
                'ticket_id' => $locked->id,
                'actor_id' => $actor->id,
                'action' => 'status_changed',
                'old_values' => $oldValues,
                'new_values' => [
                    'status' => $locked->status->value,
                    'assigned_to' => $locked->assigned_to,
                    'resolved_at' => $locked->resolved_at?->toIso8601String(),
                ],
                'reason' => $reason !== null && trim($reason) !== ''
                    ? mb_substr(trim($reason), 0, 255)
                    : sprintf('Status diperbarui menjadi %s.', $newStatus->label()),
                'created_at' => now(),
            ]);

            return $locked->refresh();
        });

        Cache::forget((string) config('ai.dashboard_cache_key', 'dashboard:metrics:v1'));

        return $updated;
    }
}

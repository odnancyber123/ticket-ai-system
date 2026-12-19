<?php

namespace App\Actions\Tickets;

use App\DTOs\TicketAnalysisResult;
use App\Enums\AnalysisSource;
use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\TicketAnalysis;
use App\Models\TicketAuditLog;
use App\Services\AI\PriorityMapper;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class ProcessTicketAnalysisAction
{
    public function __construct(
        private readonly PriorityMapper $priorityMapper,
    ) {}

    public function execute(int $ticketId, TicketAnalysisResult $result): Ticket
    {
        $updatedTicket = DB::transaction(function () use ($ticketId, $result): Ticket {
            /** @var Ticket $ticket */
            $ticket = Ticket::whereKey($ticketId)->lockForUpdate()->firstOrFail();

            $oldValues = [
                'status' => $ticket->status->value,
                'priority' => $ticket->priority->value,
                'sentiment' => $ticket->sentiment?->value,
                'negative_probability' => $ticket->negative_probability,
                'needs_ai_recheck' => $ticket->needs_ai_recheck,
            ];

            TicketAnalysis::create([
                'ticket_id' => $ticket->id,
                'source' => $result->source,
                'sentiment' => $result->sentiment,
                'negative_probability' => $result->negativeProbability,
                'assigned_priority' => $result->assignedPriority,
                'urgency_keywords' => $result->urgencyKeywords,
                'model_version' => $result->modelVersion,
                'latency_ms' => $result->latencyMs,
                'notes' => $result->notes,
                'created_at' => now(),
            ]);

            $isFallback = $result->source === AnalysisSource::FALLBACK_RULE;

            if ($ticket->is_manually_overridden) {
                $ticket->update([
                    'sentiment' => $result->sentiment,
                    'negative_probability' => $result->negativeProbability,
                    'needs_ai_recheck' => $isFallback,
                    'analyzed_at' => now(),
                    'lock_version' => $ticket->lock_version + 1,
                ]);

                $reason = 'Analisis AI dicatat, tetapi prioritas & status manual override CS/Admin tetap dipertahankan.';
            } else {
                $nextStatus = $ticket->status;
                if (in_array($ticket->status, [TicketStatus::PENDING_AI, TicketStatus::OPEN, TicketStatus::ESCALATED], true)) {
                    $nextStatus = $this->priorityMapper->mapInitialStatus($result->assignedPriority);
                }

                $ticket->update([
                    'status' => $nextStatus,
                    'priority' => $result->assignedPriority,
                    'priority_rank' => $result->assignedPriority->rank(),
                    'sentiment' => $result->sentiment,
                    'negative_probability' => $result->negativeProbability,
                    'needs_ai_recheck' => $isFallback,
                    'analyzed_at' => now(),
                    'lock_version' => $ticket->lock_version + 1,
                ]);

                $reason = $isFallback
                    ? ($result->notes ?? 'Klasifikasi fallback otomatis dijalankan karena layanan AI tidak tersedia.')
                    : sprintf('Klasifikasi otomatis selesai oleh model %s.', $result->modelVersion);
            }

            TicketAuditLog::create([
                'ticket_id' => $ticket->id,
                'actor_id' => null,
                'action' => $isFallback ? 'fallback_analyzed' : 'ai_analyzed',
                'old_values' => $oldValues,
                'new_values' => [
                    'status' => $ticket->status->value,
                    'priority' => $ticket->priority->value,
                    'sentiment' => $ticket->sentiment?->value,
                    'negative_probability' => $ticket->negative_probability,
                    'needs_ai_recheck' => $ticket->needs_ai_recheck,
                    'preserved_manual_override' => $ticket->is_manually_overridden,
                ],
                'reason' => mb_substr($reason, 0, 255),
                'created_at' => now(),
            ]);

            return $ticket->refresh();
        });

        Cache::forget((string) config('ai.dashboard_cache_key', 'dashboard:metrics:v1'));

        return $updatedTicket;
    }
}

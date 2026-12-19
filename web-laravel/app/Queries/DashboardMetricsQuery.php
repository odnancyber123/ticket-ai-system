<?php

namespace App\Queries;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

class DashboardMetricsQuery
{
    /**
     * @return array{
     *     total_tickets: int,
     *     critical_escalated: int,
     *     pending_ai: int,
     *     avg_negative_probability: float,
     *     fallback_count: int,
     *     resolved_count: int,
     *     priority_distribution: array<string, int>
     * }
     */
    public function forStaff(): array
    {
        $cacheKey = (string) config('ai.dashboard_cache_key', 'dashboard:metrics:v1');
        $ttl = (int) config('ai.dashboard_cache_ttl', 60);

        return Cache::remember($cacheKey, $ttl, function (): array {
            $base = Ticket::query();

            $total = (clone $base)->count();
            $criticalEscalated = (clone $base)
                ->where(function ($query): void {
                    $query->where('priority', TicketPriority::CRITICAL->value)
                        ->orWhere('status', TicketStatus::ESCALATED->value);
                })
                ->whereNotIn('status', [TicketStatus::RESOLVED->value, TicketStatus::CLOSED->value])
                ->count();

            $pendingAi = (clone $base)->where('status', TicketStatus::PENDING_AI->value)->count();
            $avgProb = (clone $base)->whereNotNull('negative_probability')->avg('negative_probability');
            $fallbackCount = (clone $base)->where('needs_ai_recheck', true)->count();
            $resolvedCount = (clone $base)
                ->whereIn('status', [TicketStatus::RESOLVED->value, TicketStatus::CLOSED->value])
                ->count();

            $rawCounts = (clone $base)
                ->selectRaw('priority, COUNT(*) as total')
                ->groupBy('priority')
                ->pluck('total', 'priority');

            $distribution = [];
            foreach (TicketPriority::cases() as $priority) {
                $distribution[$priority->value] = (int) ($rawCounts[$priority->value] ?? 0);
            }

            return [
                'total_tickets' => $total,
                'critical_escalated' => $criticalEscalated,
                'pending_ai' => $pendingAi,
                'avg_negative_probability' => round((float) ($avgProb ?? 0.0), 4),
                'fallback_count' => $fallbackCount,
                'resolved_count' => $resolvedCount,
                'priority_distribution' => $distribution,
            ];
        });
    }

    /**
     * @return array{
     *     total_tickets: int,
     *     critical_escalated: int,
     *     pending_ai: int,
     *     avg_negative_probability: float,
     *     fallback_count: int,
     *     resolved_count: int,
     *     priority_distribution: array<string, int>
     * }
     */
    public function forCustomer(User $user): array
    {
        $base = Ticket::query()->where('user_id', $user->id);

        $total = (clone $base)->count();
        $criticalEscalated = (clone $base)
            ->where(function ($query): void {
                $query->where('priority', TicketPriority::CRITICAL->value)
                    ->orWhere('status', TicketStatus::ESCALATED->value);
            })
            ->whereNotIn('status', [TicketStatus::RESOLVED->value, TicketStatus::CLOSED->value])
            ->count();

        $pendingAi = (clone $base)->where('status', TicketStatus::PENDING_AI->value)->count();
        $avgProb = (clone $base)->whereNotNull('negative_probability')->avg('negative_probability');
        $fallbackCount = (clone $base)->where('needs_ai_recheck', true)->count();
        $resolvedCount = (clone $base)
            ->whereIn('status', [TicketStatus::RESOLVED->value, TicketStatus::CLOSED->value])
            ->count();

        $rawCounts = (clone $base)
            ->selectRaw('priority, COUNT(*) as total')
            ->groupBy('priority')
            ->pluck('total', 'priority');

        $distribution = [];
        foreach (TicketPriority::cases() as $priority) {
            $distribution[$priority->value] = (int) ($rawCounts[$priority->value] ?? 0);
        }

        return [
            'total_tickets' => $total,
            'critical_escalated' => $criticalEscalated,
            'pending_ai' => $pendingAi,
            'avg_negative_probability' => round((float) ($avgProb ?? 0.0), 4),
            'fallback_count' => $fallbackCount,
            'resolved_count' => $resolvedCount,
            'priority_distribution' => $distribution,
        ];
    }
}

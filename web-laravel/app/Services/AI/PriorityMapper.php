<?php

namespace App\Services\AI;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;

class PriorityMapper
{
    public function mapPriority(float $negativeProbability): TicketPriority
    {
        $prob = max(0.0, min(1.0, $negativeProbability));
        $critical = (float) config('ai.thresholds.critical', 0.85);
        $high = (float) config('ai.thresholds.high', 0.65);
        $medium = (float) config('ai.thresholds.medium', 0.40);

        if ($prob >= $critical) {
            return TicketPriority::CRITICAL;
        }

        if ($prob >= $high) {
            return TicketPriority::HIGH;
        }

        if ($prob >= $medium) {
            return TicketPriority::MEDIUM;
        }

        return TicketPriority::LOW;
    }

    public function mapInitialStatus(TicketPriority $priority): TicketStatus
    {
        return match ($priority) {
            TicketPriority::CRITICAL, TicketPriority::HIGH => TicketStatus::ESCALATED,
            TicketPriority::MEDIUM, TicketPriority::LOW => TicketStatus::OPEN,
        };
    }
}

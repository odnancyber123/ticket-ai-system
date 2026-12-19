<?php

namespace App\Http\Controllers;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use Illuminate\Http\JsonResponse;

class TicketStatusApiController extends Controller
{
    public function show(Ticket $ticket): JsonResponse
    {
        $this->authorize('view', $ticket);

        return response()->json([
            'ticket_id' => $ticket->id,
            'status' => $ticket->status->value,
            'status_label' => $ticket->status->label(),
            'priority' => $ticket->priority->value,
            'priority_label' => $ticket->priority->label(),
            'sentiment' => $ticket->sentiment?->value,
            'negative_probability' => $ticket->negative_probability,
            'needs_ai_recheck' => $ticket->needs_ai_recheck,
            'is_pending_ai' => $ticket->status === TicketStatus::PENDING_AI,
            'analyzed_at' => $ticket->analyzed_at?->toIso8601String(),
        ]);
    }
}

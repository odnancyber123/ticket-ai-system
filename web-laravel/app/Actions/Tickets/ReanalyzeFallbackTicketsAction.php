<?php

namespace App\Actions\Tickets;

use App\Jobs\AnalyzeTicketJob;
use App\Models\Ticket;

class ReanalyzeFallbackTicketsAction
{
    public function execute(): int
    {
        $dispatched = 0;

        Ticket::query()
            ->where('needs_ai_recheck', true)
            ->orderBy('id')
            ->chunkById(50, function ($tickets) use (&$dispatched): void {
                foreach ($tickets as $ticket) {
                    AnalyzeTicketJob::dispatch($ticket->id);
                    $dispatched++;
                }
            });

        return $dispatched;
    }
}

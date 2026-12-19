<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Queries\TicketIndexQuery;
use App\Services\Export\CsvSanitizer;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TicketExportController extends Controller
{
    public function export(
        Request $request,
        TicketIndexQuery $ticketIndexQuery,
        CsvSanitizer $sanitizer,
    ): StreamedResponse {
        $this->authorize('export', Ticket::class);

        $filters = $request->only(['status', 'priority', 'sentiment', 'category', 'search', 'sort', 'needs_recheck']);
        $query = $ticketIndexQuery->build($request->user(), $filters);
        $filename = sprintf('ticketai-export-%s.csv', now()->format('Ymd-His'));

        return response()->streamDownload(function () use ($query, $sanitizer): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            fputcsv($handle, [
                'Ticket Code',
                'Customer Name',
                'Customer Email',
                'Category',
                'Subject',
                'Priority',
                'Status',
                'Sentiment',
                'Negative Probability',
                'Manual Override',
                'Needs AI Recheck',
                'Created At',
            ]);

            $query->chunk(200, function ($tickets) use ($handle, $sanitizer): void {
                foreach ($tickets as $ticket) {
                    fputcsv($handle, [
                        $sanitizer->sanitize($ticket->ticket_code),
                        $sanitizer->sanitize($ticket->user?->name),
                        $sanitizer->sanitize($ticket->user?->email),
                        $sanitizer->sanitize($ticket->category->label()),
                        $sanitizer->sanitize($ticket->subject),
                        $sanitizer->sanitize($ticket->priority->label()),
                        $sanitizer->sanitize($ticket->status->label()),
                        $sanitizer->sanitize($ticket->sentiment?->label() ?? '-'),
                        $ticket->negative_probability !== null ? number_format($ticket->negative_probability, 4, '.', '') : '',
                        $ticket->is_manually_overridden ? 'Yes' : 'No',
                        $ticket->needs_ai_recheck ? 'Yes' : 'No',
                        $ticket->created_at?->toIso8601String() ?? '',
                    ]);
                }
            });

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}

<?php

namespace App\Jobs;

use App\Actions\Tickets\ProcessTicketAnalysisAction;
use App\Contracts\TicketClassifierInterface;
use App\Models\Ticket;
use App\Services\AI\FallbackKeywordScorer;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Throwable;

class AnalyzeTicketJob implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /**
     * @var list<int>
     */
    public array $backoff = [2, 5, 10];

    public int $uniqueFor = 60;

    public function __construct(
        public readonly int $ticketId,
    ) {}

    public function uniqueId(): string
    {
        return (string) $this->ticketId;
    }

    public function handle(
        TicketClassifierInterface $classifier,
        ProcessTicketAnalysisAction $processAction,
    ): void {
        $ticket = Ticket::find($this->ticketId);
        if ($ticket === null) {
            return;
        }

        $result = $classifier->classify(
            subject: $ticket->subject,
            message: $ticket->message,
            category: $ticket->category->value,
        );

        $processAction->execute($ticket->id, $result);
    }

    public function failed(?Throwable $exception): void
    {
        $ticket = Ticket::find($this->ticketId);
        if ($ticket === null) {
            return;
        }

        Log::warning('AnalyzeTicketJob failed after retries; executing FallbackKeywordScorer.', [
            'ticket_id' => $ticket->id,
            'error_type' => $exception !== null ? $exception::class : 'unknown',
        ]);

        /** @var FallbackKeywordScorer $fallbackScorer */
        $fallbackScorer = app(FallbackKeywordScorer::class);
        /** @var ProcessTicketAnalysisAction $processAction */
        $processAction = app(ProcessTicketAnalysisAction::class);

        $fallbackResult = $fallbackScorer->score(
            subject: $ticket->subject,
            message: $ticket->message,
            errorNote: 'Layanan AI gagal/tidak terjangkau; diklasifikasi dengan aturan fallback.',
        );

        $processAction->execute($ticket->id, $fallbackResult);
    }
}

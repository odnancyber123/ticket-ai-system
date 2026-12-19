<?php

namespace App\Http\Controllers;

use App\Actions\Tickets\CreateTicketAction;
use App\Actions\Tickets\UpdateTicketStatusAction;
use App\DTOs\CreateTicketData;
use App\Enums\SentimentLabel;
use App\Enums\TicketCategory;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Exceptions\OptimisticLockException;
use App\Http\Requests\StoreTicketRequest;
use App\Http\Requests\UpdateTicketStatusRequest;
use App\Models\Ticket;
use App\Queries\TicketIndexQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use InvalidArgumentException;

class TicketController extends Controller
{
    public function index(Request $request, TicketIndexQuery $ticketIndexQuery): View
    {
        $this->authorize('viewAny', Ticket::class);

        $filters = $request->only(['status', 'priority', 'sentiment', 'category', 'search', 'sort', 'needs_recheck']);
        $tickets = $ticketIndexQuery->paginate($request->user(), $filters);

        return view('tickets.index', [
            'tickets' => $tickets,
            'filters' => $filters,
            'statuses' => TicketStatus::cases(),
            'priorities' => TicketPriority::cases(),
            'sentiments' => SentimentLabel::cases(),
            'categories' => TicketCategory::cases(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Ticket::class);

        return view('tickets.create', [
            'categories' => TicketCategory::cases(),
            'idempotencyKey' => (string) Str::uuid(),
        ]);
    }

    public function store(StoreTicketRequest $request, CreateTicketAction $action): RedirectResponse
    {
        $this->authorize('create', Ticket::class);

        $validated = $request->validated();

        $ticket = $action->execute(new CreateTicketData(
            userId: (int) $request->user()->id,
            idempotencyKey: (string) $validated['idempotency_key'],
            category: TicketCategory::from((string) $validated['category']),
            subject: (string) $validated['subject'],
            message: (string) $validated['message'],
        ));

        return redirect()
            ->route('tickets.show', $ticket)
            ->with('success', sprintf('Tiket %s berhasil dikirim dan sedang dianalisis oleh AI.', $ticket->ticket_code));
    }

    public function show(Ticket $ticket): View
    {
        $this->authorize('view', $ticket);

        $ticket->load([
            'user:id,name,email,role',
            'assignee:id,name,email',
            'latestAnalysis',
            'analyses',
            'auditLogs.actor:id,name,role',
        ]);

        return view('tickets.show', [
            'ticket' => $ticket,
            'priorities' => TicketPriority::cases(),
            'allowedStatuses' => $ticket->status->allowedTransitions(),
            'pollIntervalMs' => (int) config('ai.polling.interval_ms', 2000),
            'pollMaxAttempts' => (int) config('ai.polling.max_attempts', 15),
        ]);
    }

    public function updateStatus(
        UpdateTicketStatusRequest $request,
        Ticket $ticket,
        UpdateTicketStatusAction $action,
    ): RedirectResponse {
        $this->authorize('updateStatus', $ticket);

        $validated = $request->validated();

        try {
            $action->execute(
                ticket: $ticket,
                actor: $request->user(),
                newStatus: TicketStatus::from((string) $validated['status']),
                reason: $validated['reason'] ?? null,
                expectedLockVersion: (int) $validated['lock_version'],
            );
        } catch (OptimisticLockException|InvalidArgumentException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('tickets.show', $ticket)
            ->with('success', 'Status tiket berhasil diperbarui.');
    }
}

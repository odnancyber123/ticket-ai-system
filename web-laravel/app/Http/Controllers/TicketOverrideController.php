<?php

namespace App\Http\Controllers;

use App\Actions\Tickets\OverrideTicketPriorityAction;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Exceptions\OptimisticLockException;
use App\Http\Requests\OverrideTicketRequest;
use App\Models\Ticket;
use Illuminate\Http\RedirectResponse;
use InvalidArgumentException;

class TicketOverrideController extends Controller
{
    public function store(
        OverrideTicketRequest $request,
        Ticket $ticket,
        OverrideTicketPriorityAction $action,
    ): RedirectResponse {
        $this->authorize('override', $ticket);

        $validated = $request->validated();

        try {
            $action->execute(
                ticket: $ticket,
                actor: $request->user(),
                newPriority: TicketPriority::from((string) $validated['priority']),
                newStatus: isset($validated['status']) ? TicketStatus::from((string) $validated['status']) : null,
                reason: (string) $validated['override_reason'],
                expectedLockVersion: (int) $validated['lock_version'],
            );
        } catch (OptimisticLockException|InvalidArgumentException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('tickets.show', $ticket)
            ->with('success', 'Prioritas tiket berhasil di-override secara manual dan tercatat di audit log.');
    }
}

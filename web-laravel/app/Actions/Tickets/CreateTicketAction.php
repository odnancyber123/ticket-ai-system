<?php

namespace App\Actions\Tickets;

use App\DTOs\CreateTicketData;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Jobs\AnalyzeTicketJob;
use App\Models\Ticket;
use App\Models\TicketAuditLog;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreateTicketAction
{
    public function execute(CreateTicketData $data): Ticket
    {
        $lock = Cache::lock('ticket_create:'.$data->idempotencyKey, 10);

        return $lock->block(5, function () use ($data): Ticket {
            $existing = Ticket::where('idempotency_key', $data->idempotencyKey)->first();
            if ($existing !== null) {
                return $existing;
            }

            try {
                $ticket = DB::transaction(function () use ($data): Ticket {
                    $ticket = Ticket::create([
                        'ticket_code' => $this->generateUniqueCode(),
                        'idempotency_key' => $data->idempotencyKey,
                        'user_id' => $data->userId,
                        'category' => $data->category,
                        'subject' => $data->subject,
                        'message' => $data->message,
                        'status' => TicketStatus::PENDING_AI,
                        'priority' => TicketPriority::LOW,
                        'priority_rank' => TicketPriority::LOW->rank(),
                        'is_manually_overridden' => false,
                        'needs_ai_recheck' => false,
                        'lock_version' => 1,
                    ]);

                    TicketAuditLog::create([
                        'ticket_id' => $ticket->id,
                        'actor_id' => $data->userId,
                        'action' => 'created',
                        'old_values' => null,
                        'new_values' => [
                            'ticket_code' => $ticket->ticket_code,
                            'category' => $ticket->category->value,
                            'status' => $ticket->status->value,
                            'priority' => $ticket->priority->value,
                        ],
                        'reason' => 'Tiket keluhan/ulasan dikirim oleh pelanggan.',
                        'created_at' => now(),
                    ]);

                    AnalyzeTicketJob::dispatch($ticket->id)->afterCommit();

                    return $ticket;
                });
            } catch (QueryException $exception) {
                $duplicate = Ticket::where('idempotency_key', $data->idempotencyKey)->first();
                if ($duplicate !== null) {
                    return $duplicate;
                }

                throw $exception;
            }

            Cache::forget((string) config('ai.dashboard_cache_key', 'dashboard:metrics:v1'));

            return $ticket;
        });
    }

    private function generateUniqueCode(): string
    {
        $datePart = now()->format('Ymd');

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $code = sprintf('TKT-%s-%s', $datePart, strtoupper(Str::random(6)));
            if (! Ticket::withTrashed()->where('ticket_code', $code)->exists()) {
                return $code;
            }
        }

        return sprintf('TKT-%s-%s', $datePart, strtoupper(Str::substr((string) Str::ulid(), -8)));
    }
}

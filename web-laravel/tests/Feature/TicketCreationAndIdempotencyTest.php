<?php

namespace Tests\Feature;

use App\Enums\TicketCategory;
use App\Enums\TicketStatus;
use App\Jobs\AnalyzeTicketJob;
use App\Models\Ticket;
use App\Models\TicketAuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\TestCase;

class TicketCreationAndIdempotencyTest extends TestCase
{
    use RefreshDatabase;

    public function test_valid_customer_creates_ticket_with_audit_log_and_dispatches_job(): void
    {
        Queue::fake();

        $customer = User::factory()->customer()->create();
        $idempotencyKey = (string) Str::uuid();

        $response = $this->actingAs($customer)->post(route('tickets.store'), [
            'idempotency_key' => $idempotencyKey,
            'category' => TicketCategory::BILLING->value,
            'subject' => 'Saldo terpotong dua kali saat checkout',
            'message' => 'Pembayaran virtual account saya terpotong dua kali namun status masih belum dibayar.',
        ]);

        $ticket = Ticket::where('idempotency_key', $idempotencyKey)->first();
        $this->assertNotNull($ticket);
        $response->assertRedirect(route('tickets.show', $ticket));

        $this->assertSame(TicketStatus::PENDING_AI, $ticket->status);
        $this->assertSame(1, TicketAuditLog::where('ticket_id', $ticket->id)->where('action', 'created')->count());

        Queue::assertPushed(AnalyzeTicketJob::class, fn (AnalyzeTicketJob $job): bool => $job->ticketId === $ticket->id);
    }

    public function test_validation_rejects_invalid_ticket_payload(): void
    {
        Queue::fake();
        $customer = User::factory()->customer()->create();

        $response = $this->actingAs($customer)->post(route('tickets.store'), [
            'idempotency_key' => (string) Str::uuid(),
            'category' => 'invalid_category',
            'subject' => 'Hi',
            'message' => '',
        ]);

        $response->assertStatus(302);
        $response->assertSessionHasErrors(['category', 'subject', 'message']);
        $this->assertDatabaseCount('tickets', 0);
        Queue::assertNothingPushed();
    }

    public function test_double_submit_with_same_idempotency_key_creates_only_one_ticket(): void
    {
        Queue::fake();
        $customer = User::factory()->customer()->create();
        $idempotencyKey = (string) Str::uuid();

        $payload = [
            'idempotency_key' => $idempotencyKey,
            'category' => TicketCategory::TECHNICAL->value,
            'subject' => 'Aplikasi crash saat membuka keranjang',
            'message' => 'Setiap kali membuka halaman keranjang aplikasi selalu keluar sendiri.',
        ];

        $first = $this->actingAs($customer)->post(route('tickets.store'), $payload);
        $second = $this->actingAs($customer)->post(route('tickets.store'), $payload);

        $this->assertDatabaseCount('tickets', 1);
        $ticket = Ticket::firstOrFail();

        $first->assertRedirect(route('tickets.show', $ticket));
        $second->assertRedirect(route('tickets.show', $ticket));
        Queue::assertPushed(AnalyzeTicketJob::class, 1);
    }
}

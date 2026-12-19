<?php

namespace Tests\Feature;

use App\Enums\SentimentLabel;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LivePollingAndExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_status_snapshot_returns_contract_json_and_enforces_authorization(): void
    {
        $owner = User::factory()->customer()->create();
        $otherCustomer = User::factory()->customer()->create();

        $ticket = Ticket::factory()->for($owner)->create([
            'status' => TicketStatus::ESCALATED,
            'priority' => TicketPriority::CRITICAL,
            'priority_rank' => TicketPriority::CRITICAL->rank(),
            'sentiment' => SentimentLabel::NEGATIVE,
            'negative_probability' => 0.9142,
            'needs_ai_recheck' => false,
        ]);

        $this->actingAs($otherCustomer)
            ->getJson(route('tickets.status-snapshot', $ticket))
            ->assertForbidden();

        $this->actingAs($owner)
            ->getJson(route('tickets.status-snapshot', $ticket))
            ->assertOk()
            ->assertJsonStructure([
                'ticket_id',
                'status',
                'status_label',
                'priority',
                'priority_label',
                'sentiment',
                'negative_probability',
                'needs_ai_recheck',
                'is_pending_ai',
                'analyzed_at',
            ])
            ->assertJson([
                'ticket_id' => $ticket->id,
                'status' => 'escalated',
                'priority' => 'critical',
                'is_pending_ai' => false,
            ]);
    }

    public function test_csv_export_streams_valid_csv_and_prevents_formula_injection(): void
    {
        $agent = User::factory()->agent()->create();
        $customer = User::factory()->customer()->create(['name' => '=HYPERLINK("http://evil.test")']);

        Ticket::factory()->for($customer)->create([
            'subject' => '=SUM(A1:A2) keluhan berbahaya',
        ]);

        $response = $this->actingAs($agent)->get(route('tickets.export'));

        $response->assertOk();
        $this->assertStringContainsString('text/csv', (string) $response->headers->get('Content-Type'));

        $csvContent = $response->streamedContent();
        $this->assertStringContainsString("'=SUM(A1:A2) keluhan berbahaya", $csvContent);
        $this->assertStringContainsString("'=HYPERLINK(", $csvContent);
    }
}

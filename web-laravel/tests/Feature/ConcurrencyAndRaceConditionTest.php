<?php

namespace Tests\Feature;

use App\Actions\Tickets\OverrideTicketPriorityAction;
use App\Actions\Tickets\ProcessTicketAnalysisAction;
use App\DTOs\TicketAnalysisResult;
use App\Enums\AnalysisSource;
use App\Enums\SentimentLabel;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Exceptions\OptimisticLockException;
use App\Models\Ticket;
use App\Models\TicketAnalysis;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class ConcurrencyAndRaceConditionTest extends TestCase
{
    use RefreshDatabase;

    public function test_late_ai_job_does_not_overwrite_manual_override_priority_or_status(): void
    {
        $agent = User::factory()->agent()->create();
        $ticket = Ticket::factory()->pendingAi()->create();

        app(OverrideTicketPriorityAction::class)->execute(
            ticket: $ticket,
            actor: $agent,
            newPriority: TicketPriority::CRITICAL,
            newStatus: TicketStatus::ESCALATED,
            reason: 'Dikonfirmasi langsung lewat telepon sebagai kasus kritis.',
            expectedLockVersion: $ticket->lock_version,
        );

        $ticket->refresh();
        $this->assertTrue($ticket->is_manually_overridden);
        $this->assertSame(TicketPriority::CRITICAL, $ticket->priority);
        $this->assertSame(TicketStatus::ESCALATED, $ticket->status);

        // Now simulate a late-arriving AI job returning LOW priority
        app(ProcessTicketAnalysisAction::class)->execute(
            $ticket->id,
            new TicketAnalysisResult(
                source: AnalysisSource::ML_MODEL,
                sentiment: SentimentLabel::POSITIVE,
                negativeProbability: 0.1200,
                assignedPriority: TicketPriority::LOW,
                urgencyKeywords: [],
                modelVersion: 'tfidf-logreg-v1.0.0',
                latencyMs: 18,
            )
        );

        $ticket->refresh();
        $this->assertSame(TicketPriority::CRITICAL, $ticket->priority);
        $this->assertSame(TicketStatus::ESCALATED, $ticket->status);
        $this->assertEquals(0.1200, $ticket->negative_probability);

        // Both manual_override and ml_model must be preserved in append-only ticket_analyses
        $sources = TicketAnalysis::where('ticket_id', $ticket->id)->pluck('source')->all();
        $this->assertContains(AnalysisSource::MANUAL_OVERRIDE, $sources);
        $this->assertContains(AnalysisSource::ML_MODEL, $sources);
    }

    public function test_optimistic_lock_rejects_stale_concurrent_override(): void
    {
        $agentOne = User::factory()->agent()->create();
        $agentTwo = User::factory()->agent()->create();
        $ticket = Ticket::factory()->create(['lock_version' => 1]);

        $action = app(OverrideTicketPriorityAction::class);

        $action->execute(
            ticket: $ticket,
            actor: $agentOne,
            newPriority: TicketPriority::HIGH,
            newStatus: TicketStatus::IN_PROGRESS,
            reason: 'Agen pertama mengambil tiket ini.',
            expectedLockVersion: 1,
        );

        $this->assertSame(2, $ticket->refresh()->lock_version);

        $this->expectException(OptimisticLockException::class);

        $action->execute(
            ticket: $ticket,
            actor: $agentTwo,
            newPriority: TicketPriority::LOW,
            newStatus: null,
            reason: 'Agen kedua mencoba menimpa dengan versi lama.',
            expectedLockVersion: 1,
        );
    }

    public function test_ticket_analyses_table_enforces_append_only_immutability(): void
    {
        $ticket = Ticket::factory()->create();
        $analysis = TicketAnalysis::create([
            'ticket_id' => $ticket->id,
            'source' => AnalysisSource::ML_MODEL,
            'sentiment' => SentimentLabel::NEGATIVE,
            'negative_probability' => 0.8800,
            'assigned_priority' => TicketPriority::CRITICAL,
            'urgency_keywords' => ['saldo terpotong'],
            'model_version' => 'tfidf-logreg-v1.0.0',
            'latency_ms' => 11,
            'created_at' => now(),
        ]);

        $this->expectException(LogicException::class);
        $analysis->update(['notes' => 'Attempted mutation']);
    }
}

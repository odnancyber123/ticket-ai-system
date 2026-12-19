<?php

namespace Tests\Feature;

use App\Actions\Tickets\ProcessTicketAnalysisAction;
use App\Contracts\TicketClassifierInterface;
use App\Enums\AnalysisSource;
use App\Enums\SentimentLabel;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Jobs\AnalyzeTicketJob;
use App\Models\Ticket;
use App\Models\TicketAnalysis;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use RuntimeException;
use Tests\TestCase;

class AiAnalysisAndFallbackTest extends TestCase
{
    use RefreshDatabase;

    public function test_happy_path_ai_job_updates_ticket_and_appends_analysis(): void
    {
        config()->set('ai.api_key', 'test-internal-secret-key');
        config()->set('ai.prediction_cache.enabled', false);

        Http::fake([
            '*/api/v1/predict' => Http::response([
                'sentiment' => 'negative',
                'negative_probability' => 0.9142,
                'urgency_keywords' => ['saldo terpotong', 'dua kali'],
                'model_version' => 'tfidf-logreg-v1.0.0',
                'latency_ms' => 12,
            ], 200),
        ]);

        $ticket = Ticket::factory()->pendingAi()->create([
            'subject' => 'Saldo terpotong dua kali',
            'message' => 'Saya sudah bayar namun saldo terpotong dua kali dan transaksi gagal.',
        ]);

        $job = new AnalyzeTicketJob($ticket->id);
        $job->handle(app(TicketClassifierInterface::class), app(ProcessTicketAnalysisAction::class));

        Http::assertSent(function (Request $request): bool {
            return str_ends_with($request->url(), '/api/v1/predict')
                && $request->hasHeader('X-Internal-Api-Key', 'test-internal-secret-key');
        });

        $ticket->refresh();
        $this->assertSame(TicketStatus::ESCALATED, $ticket->status);
        $this->assertSame(TicketPriority::CRITICAL, $ticket->priority);
        $this->assertSame(SentimentLabel::NEGATIVE, $ticket->sentiment);
        $this->assertEquals(0.9142, $ticket->negative_probability);
        $this->assertFalse($ticket->needs_ai_recheck);

        $analysis = TicketAnalysis::where('ticket_id', $ticket->id)->firstOrFail();
        $this->assertSame(AnalysisSource::ML_MODEL, $analysis->source);
        $this->assertSame(['saldo terpotong', 'dua kali'], $analysis->urgency_keywords);
    }

    public function test_prediction_cache_prevents_duplicate_http_calls_for_identical_text(): void
    {
        config()->set('ai.prediction_cache.enabled', true);

        Http::fake([
            '*/api/v1/predict' => Http::response([
                'sentiment' => 'negative',
                'negative_probability' => 0.7800,
                'urgency_keywords' => ['server error'],
                'model_version' => 'tfidf-logreg-v1.0.0',
                'latency_ms' => 15,
            ], 200),
        ]);

        $ticketOne = Ticket::factory()->pendingAi()->create([
            'subject' => 'Server error 500 saat checkout',
            'message' => 'Halaman checkout selalu menampilkan server error 500.',
        ]);
        $ticketTwo = Ticket::factory()->pendingAi()->create([
            'subject' => 'Server error 500 saat checkout',
            'message' => 'Halaman checkout selalu menampilkan server error 500.',
        ]);

        (new AnalyzeTicketJob($ticketOne->id))->handle(app(TicketClassifierInterface::class), app(ProcessTicketAnalysisAction::class));
        (new AnalyzeTicketJob($ticketTwo->id))->handle(app(TicketClassifierInterface::class), app(ProcessTicketAnalysisAction::class));

        Http::assertSentCount(1);
        $this->assertSame(TicketPriority::HIGH, $ticketTwo->refresh()->priority);
    }

    public function test_fallback_runs_automatically_when_ai_job_fails(): void
    {
        $ticket = Ticket::factory()->pendingAi()->create([
            'subject' => 'Penipuan saldo terpotong dua kali',
            'message' => 'Pembayaran gagal tetapi saldo terpotong dua kali dari rekening.',
        ]);

        $job = new AnalyzeTicketJob($ticket->id);
        $job->failed(new RuntimeException('Connection refused'));

        $ticket->refresh();
        $this->assertNotSame(TicketStatus::PENDING_AI, $ticket->status);
        $this->assertTrue($ticket->needs_ai_recheck);
        $this->assertContains($ticket->priority, [TicketPriority::HIGH, TicketPriority::CRITICAL]);

        $analysis = TicketAnalysis::where('ticket_id', $ticket->id)->latest('id')->firstOrFail();
        $this->assertSame(AnalysisSource::FALLBACK_RULE, $analysis->source);
    }

    public function test_admin_reanalyze_dispatches_jobs_for_fallback_tickets(): void
    {
        Queue::fake();

        $admin = User::factory()->admin()->create();
        $fallbackTicket = Ticket::factory()->create(['needs_ai_recheck' => true]);
        Ticket::factory()->create(['needs_ai_recheck' => false]);

        $this->actingAs($admin)
            ->post(route('admin.ai-monitor.reanalyze'))
            ->assertRedirect(route('admin.ai-monitor.index'));

        Queue::assertPushed(AnalyzeTicketJob::class, 1);
        Queue::assertPushed(AnalyzeTicketJob::class, fn (AnalyzeTicketJob $job): bool => $job->ticketId === $fallbackTicket->id);
    }
}

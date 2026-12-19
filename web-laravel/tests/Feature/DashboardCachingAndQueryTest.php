<?php

namespace Tests\Feature;

use App\Actions\Tickets\CreateTicketAction;
use App\Actions\Tickets\UpdateTicketStatusAction;
use App\DTOs\CreateTicketData;
use App\Enums\TicketCategory;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;
use App\Queries\DashboardMetricsQuery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\TestCase;

class DashboardCachingAndQueryTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_metrics_cache_populates_and_invalidates_on_ticket_mutations(): void
    {
        Queue::fake();
        $cacheKey = (string) config('ai.dashboard_cache_key', 'dashboard:metrics:v1');
        Cache::forget($cacheKey);

        $customer = User::factory()->customer()->create();
        $agent = User::factory()->agent()->create();

        $metricsQuery = app(DashboardMetricsQuery::class);
        $initial = $metricsQuery->forStaff();
        $this->assertSame(0, $initial['total_tickets']);
        $this->assertTrue(Cache::has($cacheKey));

        $ticket = app(CreateTicketAction::class)->execute(new CreateTicketData(
            userId: $customer->id,
            idempotencyKey: (string) Str::uuid(),
            category: TicketCategory::BILLING,
            subject: 'Uji invalidasi cache dashboard',
            message: 'Memastikan cache KPI otomatis terhapus saat tiket baru dibuat.',
        ));

        $this->assertFalse(Cache::has($cacheKey));

        $afterCreate = $metricsQuery->forStaff();
        $this->assertSame(1, $afterCreate['total_tickets']);
        $this->assertTrue(Cache::has($cacheKey));

        app(UpdateTicketStatusAction::class)->execute(
            ticket: $ticket,
            actor: $agent,
            newStatus: TicketStatus::OPEN,
            reason: 'Uji invalidasi cache saat update status.',
            expectedLockVersion: $ticket->lock_version,
        );

        $this->assertFalse(Cache::has($cacheKey));
    }

    public function test_dashboard_and_ticket_pages_render_without_n_plus_one_lazy_loading_violations(): void
    {
        $agent = User::factory()->agent()->create();
        $customer = User::factory()->customer()->create();

        Ticket::factory()->count(5)->for($customer)->create([
            'priority' => TicketPriority::HIGH,
            'priority_rank' => TicketPriority::HIGH->rank(),
        ]);

        // Model::shouldBeStrict() is active in testing env; any N+1 lazy loading throws LazyLoadingViolationException
        $this->actingAs($agent)->get(route('dashboard'))->assertOk();
        $this->actingAs($agent)->get(route('tickets.index'))->assertOk();
        $this->actingAs($agent)->get(route('tickets.show', Ticket::firstOrFail()))->assertOk();
    }
}

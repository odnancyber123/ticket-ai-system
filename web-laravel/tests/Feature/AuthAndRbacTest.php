<?php

namespace Tests\Feature;

use App\Enums\TicketPriority;
use App\Enums\UserRole;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AuthAndRbacTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_for_protected_routes(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->get(route('tickets.index'))->assertRedirect(route('login'));
        $this->get(route('tickets.create'))->assertRedirect(route('login'));
        $this->get(route('admin.ai-monitor.index'))->assertRedirect(route('login'));
    }

    public function test_customer_can_only_view_own_tickets_and_is_forbidden_from_staff_endpoints(): void
    {
        $customerA = User::factory()->customer()->create();
        $customerB = User::factory()->customer()->create();

        $ticketA = Ticket::factory()->for($customerA)->create(['subject' => 'Tiket Milik Customer A']);
        $ticketB = Ticket::factory()->for($customerB)->create(['subject' => 'Tiket Rahasia Customer B']);

        $this->actingAs($customerA)
            ->get(route('tickets.index'))
            ->assertOk()
            ->assertSee('Tiket Milik Customer A')
            ->assertDontSee('Tiket Rahasia Customer B');

        $this->actingAs($customerA)->get(route('tickets.show', $ticketA))->assertOk();
        $this->actingAs($customerA)->get(route('tickets.show', $ticketB))->assertForbidden();
        $this->actingAs($customerA)->get(route('admin.ai-monitor.index'))->assertForbidden();
        $this->actingAs($customerA)->get(route('tickets.export'))->assertForbidden();

        $this->actingAs($customerA)
            ->post(route('tickets.override', $ticketA), [
                'priority' => TicketPriority::CRITICAL->value,
                'override_reason' => 'Percobaan override ilegal oleh customer',
                'lock_version' => $ticketA->lock_version,
            ])
            ->assertForbidden();
    }

    public function test_agent_can_view_all_tickets_and_override_but_cannot_access_admin_monitor(): void
    {
        $agent = User::factory()->agent()->create();
        $customer = User::factory()->customer()->create();
        $ticket = Ticket::factory()->for($customer)->create([
            'priority' => TicketPriority::LOW,
            'priority_rank' => TicketPriority::LOW->rank(),
        ]);

        $this->actingAs($agent)->get(route('tickets.show', $ticket))->assertOk();
        $this->actingAs($agent)->get(route('admin.ai-monitor.index'))->assertForbidden();

        $this->actingAs($agent)
            ->post(route('tickets.override', $ticket), [
                'priority' => TicketPriority::HIGH->value,
                'override_reason' => 'Pelanggan VIP membutuhkan eskalasi cepat.',
                'lock_version' => $ticket->lock_version,
            ])
            ->assertRedirect(route('tickets.show', $ticket));

        $this->assertSame(TicketPriority::HIGH, $ticket->refresh()->priority);
        $this->assertTrue($ticket->is_manually_overridden);
    }

    public function test_admin_can_access_ai_monitor_even_when_ai_service_is_offline(): void
    {
        Http::fake([
            '*/api/v1/health' => Http::response([], 503),
        ]);

        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('admin.ai-monitor.index'))
            ->assertOk()
            ->assertSee('Offline / Degraded');
    }

    public function test_registration_always_assigns_customer_role(): void
    {
        $response = $this->post('/register', [
            'name' => 'Pengguna Baru',
            'email' => 'baru@ticketai.test',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'role' => UserRole::ADMIN->value,
        ]);

        $response->assertRedirect(route('dashboard'));
        $user = User::where('email', 'baru@ticketai.test')->firstOrFail();
        $this->assertSame(UserRole::CUSTOMER, $user->role);
    }
}

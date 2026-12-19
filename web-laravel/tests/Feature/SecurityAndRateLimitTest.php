<?php

namespace Tests\Feature;

use App\Enums\TicketCategory;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\TestCase;

class SecurityAndRateLimitTest extends TestCase
{
    use RefreshDatabase;

    public function test_xss_payload_is_escaped_in_ticket_detail_view(): void
    {
        $customer = User::factory()->customer()->create();
        $xssPayload = "<script>alert('xss')</script>";

        $ticket = Ticket::factory()->for($customer)->create([
            'subject' => 'Uji Keamanan '.$xssPayload,
            'message' => 'Detail keluhan berisi '.$xssPayload,
        ]);

        $response = $this->actingAs($customer)->get(route('tickets.show', $ticket));

        $response->assertOk();
        $response->assertDontSee($xssPayload, false);
        $response->assertSee('&lt;script&gt;alert(&#039;xss&#039;)&lt;/script&gt;', false);
    }

    public function test_security_headers_are_present_on_web_responses(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk();
        $response->assertHeader('X-Frame-Options', 'DENY');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertNotEmpty($response->headers->get('Content-Security-Policy'));
    }

    public function test_ticket_creation_rate_limit_returns_429_when_exceeded(): void
    {
        Queue::fake();
        config()->set('ai.rate_limits.ticket_create', 2);

        $customer = User::factory()->customer()->create();

        for ($i = 1; $i <= 2; $i++) {
            $this->actingAs($customer)->post(route('tickets.store'), [
                'idempotency_key' => (string) Str::uuid(),
                'category' => TicketCategory::GENERAL->value,
                'subject' => "Keluhan ke-{$i} untuk uji rate limit",
                'message' => 'Isi pesan keluhan yang valid dan lebih dari sepuluh karakter.',
            ])->assertRedirect();
        }

        $this->actingAs($customer)->post(route('tickets.store'), [
            'idempotency_key' => (string) Str::uuid(),
            'category' => TicketCategory::GENERAL->value,
            'subject' => 'Keluhan ke-3 yang harus dibatasi',
            'message' => 'Permintaan ketiga dalam satu menit wajib menerima HTTP 429.',
        ])->assertStatus(429);
    }
}

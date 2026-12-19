<?php

namespace Database\Factories;

use App\Enums\SentimentLabel;
use App\Enums\TicketCategory;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Ticket>
 */
class TicketFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $priority = fake()->randomElement(TicketPriority::cases());
        $status = match ($priority) {
            TicketPriority::CRITICAL, TicketPriority::HIGH => TicketStatus::ESCALATED,
            default => TicketStatus::OPEN,
        };

        return [
            'ticket_code' => sprintf('TKT-%s-%s', now()->format('Ymd'), strtoupper(Str::random(6))),
            'idempotency_key' => (string) Str::uuid(),
            'user_id' => User::factory()->customer(),
            'assigned_to' => null,
            'category' => fake()->randomElement(TicketCategory::cases()),
            'subject' => fake()->sentence(6),
            'message' => fake()->paragraph(3),
            'status' => $status,
            'priority' => $priority,
            'priority_rank' => $priority->rank(),
            'sentiment' => $priority->rank() >= 3 ? SentimentLabel::NEGATIVE : SentimentLabel::POSITIVE,
            'negative_probability' => match ($priority) {
                TicketPriority::CRITICAL => 0.9200,
                TicketPriority::HIGH => 0.7400,
                TicketPriority::MEDIUM => 0.4800,
                TicketPriority::LOW => 0.1400,
            },
            'is_manually_overridden' => false,
            'needs_ai_recheck' => false,
            'lock_version' => 1,
            'analyzed_at' => now(),
            'resolved_at' => null,
        ];
    }

    public function pendingAi(): static
    {
        return $this->state(fn (): array => [
            'status' => TicketStatus::PENDING_AI,
            'priority' => TicketPriority::LOW,
            'priority_rank' => TicketPriority::LOW->rank(),
            'sentiment' => null,
            'negative_probability' => null,
            'analyzed_at' => null,
        ]);
    }
}

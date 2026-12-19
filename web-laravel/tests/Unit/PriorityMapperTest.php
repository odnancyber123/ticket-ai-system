<?php

namespace Tests\Unit;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Services\AI\PriorityMapper;
use Tests\TestCase;

class PriorityMapperTest extends TestCase
{
    public function test_maps_probability_boundaries_accurately(): void
    {
        $mapper = new PriorityMapper;

        $this->assertSame(TicketPriority::CRITICAL, $mapper->mapPriority(0.85));
        $this->assertSame(TicketPriority::CRITICAL, $mapper->mapPriority(0.99));
        $this->assertSame(TicketPriority::HIGH, $mapper->mapPriority(0.8499));
        $this->assertSame(TicketPriority::HIGH, $mapper->mapPriority(0.65));
        $this->assertSame(TicketPriority::MEDIUM, $mapper->mapPriority(0.6499));
        $this->assertSame(TicketPriority::MEDIUM, $mapper->mapPriority(0.40));
        $this->assertSame(TicketPriority::LOW, $mapper->mapPriority(0.3999));
        $this->assertSame(TicketPriority::LOW, $mapper->mapPriority(0.0));

        $this->assertSame(TicketStatus::ESCALATED, $mapper->mapInitialStatus(TicketPriority::CRITICAL));
        $this->assertSame(TicketStatus::ESCALATED, $mapper->mapInitialStatus(TicketPriority::HIGH));
        $this->assertSame(TicketStatus::OPEN, $mapper->mapInitialStatus(TicketPriority::MEDIUM));
        $this->assertSame(TicketStatus::OPEN, $mapper->mapInitialStatus(TicketPriority::LOW));
    }

    public function test_dynamically_respects_config_thresholds_without_hardcoding(): void
    {
        config()->set('ai.thresholds.critical', 0.90);
        config()->set('ai.thresholds.high', 0.75);
        config()->set('ai.thresholds.medium', 0.50);

        $mapper = new PriorityMapper;

        $this->assertSame(TicketPriority::HIGH, $mapper->mapPriority(0.85));
        $this->assertSame(TicketPriority::CRITICAL, $mapper->mapPriority(0.90));
        $this->assertSame(TicketPriority::LOW, $mapper->mapPriority(0.45));
        $this->assertSame(TicketPriority::MEDIUM, $mapper->mapPriority(0.55));
    }
}

<?php

namespace App\Enums;

enum TicketPriority: string
{
    case LOW = 'low';
    case MEDIUM = 'medium';
    case HIGH = 'high';
    case CRITICAL = 'critical';

    public function label(): string
    {
        return match ($this) {
            self::LOW => 'Low',
            self::MEDIUM => 'Medium',
            self::HIGH => 'High',
            self::CRITICAL => 'Critical',
        };
    }

    public function rank(): int
    {
        return match ($this) {
            self::LOW => 1,
            self::MEDIUM => 2,
            self::HIGH => 3,
            self::CRITICAL => 4,
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::LOW => 'bg-white text-neutral-600 border-neutral-200',
            self::MEDIUM => 'bg-white text-neutral-800 border-neutral-200',
            self::HIGH => 'bg-white text-amber-800 border-neutral-200',
            self::CRITICAL => 'bg-red-50/70 text-red-700 border-red-200/80 font-medium',
        };
    }

    public function dotClass(): string
    {
        return match ($this) {
            self::LOW => 'bg-neutral-400',
            self::MEDIUM => 'bg-yellow-500',
            self::HIGH => 'bg-amber-600',
            self::CRITICAL => 'bg-red-600',
        };
    }
}

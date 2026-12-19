<?php

namespace App\Enums;

enum SentimentLabel: string
{
    case POSITIVE = 'positive';
    case NEUTRAL = 'neutral';
    case NEGATIVE = 'negative';

    public function label(): string
    {
        return match ($this) {
            self::POSITIVE => 'Positif',
            self::NEUTRAL => 'Netral',
            self::NEGATIVE => 'Negatif',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::POSITIVE => 'bg-white text-emerald-700 border-neutral-200',
            self::NEUTRAL => 'bg-white text-neutral-600 border-neutral-200',
            self::NEGATIVE => 'bg-white text-red-700 border-neutral-200',
        };
    }

    public function dotClass(): string
    {
        return match ($this) {
            self::POSITIVE => 'bg-emerald-600',
            self::NEUTRAL => 'bg-neutral-400',
            self::NEGATIVE => 'bg-red-600',
        };
    }
}

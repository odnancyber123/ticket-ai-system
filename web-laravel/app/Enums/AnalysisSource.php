<?php

namespace App\Enums;

enum AnalysisSource: string
{
    case ML_MODEL = 'ml_model';
    case FALLBACK_RULE = 'fallback_rule';
    case MANUAL_OVERRIDE = 'manual_override';

    public function label(): string
    {
        return match ($this) {
            self::ML_MODEL => 'ML Model',
            self::FALLBACK_RULE => 'Fallback Rule',
            self::MANUAL_OVERRIDE => 'Manual Override',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::ML_MODEL => 'bg-neutral-100 text-neutral-800 border-neutral-200',
            self::FALLBACK_RULE => 'bg-amber-50/70 text-amber-800 border-amber-200/80',
            self::MANUAL_OVERRIDE => 'bg-neutral-900 text-white border-neutral-900',
        };
    }
}

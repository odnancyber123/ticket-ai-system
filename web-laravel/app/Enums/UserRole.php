<?php

namespace App\Enums;

enum UserRole: string
{
    case CUSTOMER = 'customer';
    case AGENT = 'agent';
    case ADMIN = 'admin';

    public function label(): string
    {
        return match ($this) {
            self::CUSTOMER => 'Customer',
            self::AGENT => 'CS Agent',
            self::ADMIN => 'Admin',
        };
    }

    public function badgeClass(): string
    {
        return 'bg-neutral-100 text-neutral-700 border-neutral-200';
    }

    public function isStaff(): bool
    {
        return $this === self::AGENT || $this === self::ADMIN;
    }
}

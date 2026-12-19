<?php

namespace App\Enums;

enum TicketStatus: string
{
    case PENDING_AI = 'pending_ai';
    case OPEN = 'open';
    case ESCALATED = 'escalated';
    case IN_PROGRESS = 'in_progress';
    case RESOLVED = 'resolved';
    case CLOSED = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::PENDING_AI => 'Pending AI',
            self::OPEN => 'Open',
            self::ESCALATED => 'Escalated',
            self::IN_PROGRESS => 'In Progress',
            self::RESOLVED => 'Resolved',
            self::CLOSED => 'Closed',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::PENDING_AI => 'bg-neutral-50 text-neutral-700 border-neutral-200',
            self::OPEN => 'bg-white text-neutral-700 border-neutral-200',
            self::ESCALATED => 'bg-red-50/60 text-red-700 border-red-200/80 font-medium',
            self::IN_PROGRESS => 'bg-white text-neutral-800 border-neutral-300',
            self::RESOLVED => 'bg-white text-emerald-700 border-neutral-200',
            self::CLOSED => 'bg-neutral-100 text-neutral-500 border-neutral-200',
        };
    }

    public function dotClass(): string
    {
        return match ($this) {
            self::PENDING_AI => 'bg-neutral-500 animate-pulse',
            self::OPEN => 'bg-sky-600',
            self::ESCALATED => 'bg-red-600',
            self::IN_PROGRESS => 'bg-neutral-900',
            self::RESOLVED => 'bg-emerald-600',
            self::CLOSED => 'bg-neutral-400',
        };
    }

    /**
     * Allowed operational transitions for CS Agent / Admin.
     *
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::PENDING_AI => [self::OPEN, self::ESCALATED, self::IN_PROGRESS],
            self::OPEN => [self::ESCALATED, self::IN_PROGRESS, self::RESOLVED, self::CLOSED],
            self::ESCALATED => [self::IN_PROGRESS, self::RESOLVED, self::CLOSED],
            self::IN_PROGRESS => [self::ESCALATED, self::RESOLVED, self::CLOSED],
            self::RESOLVED => [self::IN_PROGRESS, self::CLOSED],
            self::CLOSED => [self::OPEN],
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return $this === $next || in_array($next, $this->allowedTransitions(), true);
    }
}

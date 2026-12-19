<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Ticket;
use App\Models\User;

class TicketPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Ticket $ticket): bool
    {
        if ($user->isStaff()) {
            return true;
        }

        return $ticket->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->hasRole(UserRole::CUSTOMER, UserRole::AGENT, UserRole::ADMIN);
    }

    public function override(User $user, Ticket $ticket): bool
    {
        return $user->isStaff();
    }

    public function updateStatus(User $user, Ticket $ticket): bool
    {
        return $user->isStaff();
    }

    public function export(User $user): bool
    {
        return $user->isStaff();
    }

    public function reanalyze(User $user): bool
    {
        return $user->isAdmin();
    }
}

<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\MaintenanceTicket;
use App\Models\User;

class MaintenanceTicketPolicy
{
    public function view(User $user, MaintenanceTicket $ticket): bool
    {
        return $user->isAdmin() || $ticket->tenant_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->isTenant();
    }
}
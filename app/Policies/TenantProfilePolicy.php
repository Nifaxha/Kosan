<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\TenantProfile;
use App\Models\User;

class TenantProfilePolicy
{
    public function viewKtp(User $user, TenantProfile $profile): bool
    {
        return ($user->isAdmin() || $profile->user_id === $user->id)
            && $profile->ktp_path !== null
            && $profile->ktp_path !== '';
    }
} 
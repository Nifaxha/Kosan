<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\ContractStatus;
use App\Models\Contract;
use App\Models\User;

class ContractPolicy
{
    public function view(User $user, Contract $contract): bool
    {
        return $user->isAdmin() || $contract->tenant_id === $user->id;
    }

    public function sign(User $user, Contract $contract): bool
    {
        return $user->isTenant()
            && $contract->tenant_id === $user->id
            && $contract->status === ContractStatus::PendingSignature;
    }

    public function downloadPdf(User $user, Contract $contract): bool
    {
        return ($user->isAdmin() || $contract->tenant_id === $user->id)
            && $contract->signed_pdf_path !== null
            && $contract->signed_pdf_path !== '';
    }
}
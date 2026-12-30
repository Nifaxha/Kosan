<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use App\Models\User;

class InvoicePolicy
{
    public function view(User $user, Invoice $invoice): bool
    {
        return $user->isAdmin() || $invoice->tenant_id === $user->id;
    }

    public function pay(User $user, Invoice $invoice): bool
    {
        return $user->isTenant()
            && $invoice->tenant_id === $user->id
            && in_array($invoice->status, [InvoiceStatus::Unpaid, InvoiceStatus::Overdue], true);
    }

    public function downloadReceipt(User $user, Invoice $invoice): bool
    {
        return ($user->isAdmin() || $invoice->tenant_id === $user->id)
            && $invoice->status === InvoiceStatus::Paid
            && $invoice->receipt_pdf_path !== null
            && $invoice->receipt_pdf_path !== '';
    }
}
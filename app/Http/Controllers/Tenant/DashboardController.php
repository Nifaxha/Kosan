<?php

declare(strict_types=1);

namespace App\Http\Controllers\Tenant;

use App\Enums\ContractStatus;
use App\Enums\InvoiceStatus;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();

        $activeContract = $user->contracts()
            ->with('room:id,code,name,floor,dimensions')
            ->where('status', ContractStatus::Active)
            ->latest('end_date')
            ->first();

        $pendingContract = $user->contracts()
            ->with('room:id,code,name')
            ->where('status', ContractStatus::PendingSignature)
            ->latest('id')
            ->first();

        $nextInvoice = $user->invoices()
            ->with('room:id,code,name')
            ->whereIn('status', [InvoiceStatus::Overdue, InvoiceStatus::Unpaid])
            ->orderBy('due_date')
            ->first();

        return Inertia::render('tenant/dashboard', [
            'activeContract' => $activeContract,
            'pendingContract' => $pendingContract,
            'nextInvoice' => $nextInvoice,
        ]);
    }
}
<?php

declare(strict_types=1);

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Services\Billing\InvoiceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class InvoiceController extends Controller
{
    public function index(Request $request): Response
    {
        $invoices = $request->user()
            ->invoices()
            ->with('room:id,code,name')
            ->orderByDesc('period_year')
            ->orderByDesc('period_month')
            ->orderByDesc('id')
            ->get();

        return Inertia::render('tenant/invoices/index', [
            'invoices' => $invoices,
        ]);
    }

    public function show(Invoice $invoice): Response
    {
        Gate::authorize('view', $invoice);
        $invoice->load([
            'room:id,code,name',
            'contract:id,contract_number',
            'latestPendingPayment',
        ]);

        return Inertia::render('tenant/invoices/show', [
            'invoice' => $invoice,
            'pendingPayment' => $invoice->latestPendingPayment && ! $invoice->latestPendingPayment->is_expired
                ? $invoice->latestPendingPayment
                : null,
        ]);
    }

    public function payQris(Invoice $invoice, InvoiceService $invoiceService): RedirectResponse
    {
        Gate::authorize('pay', $invoice);

        try {
            $invoiceService->getOrCreateQrisPayment($invoice);
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Kode QRIS siap dipindai menggunakan e-wallet atau mobile banking Anda.');
    }

    public function checkQris(Invoice $invoice, InvoiceService $invoiceService): RedirectResponse
    {
        Gate::authorize('view', $invoice);

        try {
            $result = $invoiceService->syncLatestQrisStatus($invoice);
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        if ($result === null) {
            return back()->with('error', 'Belum ada pembayaran QRIS aktif untuk dicek.');
        }

        return back()->with(
            'success',
            $result === 'paid'
                ? 'Terima kasih! Pembayaran Anda telah LUNAS dan kuitansi PDF siap diunduh.'
                : 'Pembayaran masih diproses atau belum selesai. Silakan coba lagi setelah membayar.',
        );
    }
}
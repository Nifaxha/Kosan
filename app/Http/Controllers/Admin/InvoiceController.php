<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\ContractStatus;
use App\Enums\InvoiceStatus;
use App\Http\Controllers\Controller;
use App\Models\Contract;
use App\Models\Invoice;
use App\Services\Billing\InvoiceService;
use App\Services\Payment\PaymentSettlementService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class InvoiceController extends Controller
{
    public function index(Request $request): Response
    {
        $statusFilter = $request->string('status')->toString();
        $tz = config('kos.timezone', 'Asia/Jakarta');
        $now = Carbon::now($tz);

        $invoices = Invoice::query()
            ->with(['room:id,code,name', 'tenant:id,name,phone'])
            ->when(
                in_array($statusFilter, array_column(InvoiceStatus::cases(), 'value'), true),
                fn ($q) => $q->where('status', $statusFilter),
            )
            ->orderByDesc('period_year')
            ->orderByDesc('period_month')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $summary = [
            'paid_this_month' => (int) Invoice::query()
                ->where('status', InvoiceStatus::Paid)
                ->whereYear('paid_at', $now->year)
                ->whereMonth('paid_at', $now->month)
                ->sum('total_amount'),
            'unpaid_total' => (int) Invoice::query()
                ->where('status', InvoiceStatus::Unpaid)
                ->sum('total_amount'),
            'overdue_total' => (int) Invoice::query()
                ->where('status', InvoiceStatus::Overdue)
                ->sum('total_amount'),
            'overdue_count' => Invoice::query()->where('status', InvoiceStatus::Overdue)->count(),
        ];

        return Inertia::render('admin/invoices/index', [
            'invoices' => $invoices,
            'summary' => $summary,
            'statusFilter' => $statusFilter,
            'statusOptions' => array_map(
                static fn (InvoiceStatus $s): array => ['value' => $s->value, 'label' => $s->label()],
                InvoiceStatus::cases(),
            ),
        ]);
    }

    public function create(): Response
    {
        $now = Carbon::now(config('kos.timezone', 'Asia/Jakarta'));

        return Inertia::render('admin/invoices/create', [
            'contracts' => Contract::query()
                ->with(['room:id,code,name', 'tenant:id,name,phone'])
                ->where('status', ContractStatus::Active)
                ->orderBy('contract_number')
                ->get(['id', 'contract_number', 'room_id', 'tenant_id', 'monthly_rent', 'billing_day']),
            'defaults' => [
                'period_year' => $now->year,
                'period_month' => $now->month,
                'due_date' => $now->format('Y-m-d'),
            ],
        ]);
    }

    public function store(Request $request, InvoiceService $invoiceService): RedirectResponse
    {
        $validated = $request->validate([
            'contract_id' => ['required', 'integer', 'exists:contracts,id'],
            'period_year' => ['required', 'integer', 'min:2024', 'max:2100'],
            'period_month' => ['required', 'integer', 'min:1', 'max:12'],
            'due_date' => ['required', 'date_format:Y-m-d'],
            'base_amount' => ['required', 'integer', 'min:1000', 'max:100000000'],
            'extra_amount' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'discount_amount' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $invoice = $invoiceService->createManual($validated);

        return redirect()
            ->route('admin.invoices.show', $invoice->id)
            ->with('success', "Tagihan {$invoice->invoice_number} berhasil dibuat.");
    }

    public function show(Invoice $invoice): Response
    {
        $invoice->load([
            'room:id,code,name',
            'tenant:id,name,phone',
            'contract:id,contract_number,billing_day',
            'payments' => fn ($q) => $q->with('recorder:id,name')->latest('id'),
        ]);

        return Inertia::render('admin/invoices/show', [
            'invoice' => $invoice,
        ]);
    }

    public function generate(Request $request, InvoiceService $invoiceService): RedirectResponse
    {
        $tz = config('kos.timezone', 'Asia/Jakarta');
        $validated = $request->validate([
            'period' => ['nullable', 'date_format:Y-m'],
        ]);

        $target = ! empty($validated['period'])
            ? Carbon::createFromFormat('Y-m-d', $validated['period'].'-01', $tz)
            : Carbon::now($tz);

        $count = $invoiceService->generateForPeriod($target);
        $invoiceService->syncOverdueStatuses();

        return back()->with('success', "Generate selesai untuk {$target->locale('id')->translatedFormat('F Y')}: {$count} tagihan baru dibuat.");
    }

    public function markCashPaid(
        Request $request,
        Invoice $invoice,
        PaymentSettlementService $settlementService,
    ): RedirectResponse {
        $validated = $request->validate([
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $updated = $settlementService->markCashPaid($invoice, $request->user(), $validated['notes'] ?? null);

        return back()->with('success', "Tagihan ditandai LUNAS (Tunai). Kuitansi {$updated->receipt_number} siap diunduh.");
    }

    public function checkQris(Invoice $invoice, InvoiceService $invoiceService): RedirectResponse
    {
        try {
            $result = $invoiceService->syncLatestQrisStatus($invoice);
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        if ($result === null) {
            return back()->with('error', 'Belum ada transaksi QRIS menunggu pembayaran pada tagihan ini.');
        }

        return back()->with(
            'success',
            $result === 'paid'
                ? 'Pembayaran QRIS terkonfirmasi LUNAS dan kuitansi PDF telah dibuat.'
                : "Status transaksi QRIS saat ini: {$result}.",
        );
    }

    public function remind(Invoice $invoice, InvoiceService $invoiceService): RedirectResponse
    {
        $invoiceService->sendManualReminder($invoice);

        return back()->with('success', 'Pengingat WhatsApp berhasil masuk antrean.');
    }

    public function void(Invoice $invoice): RedirectResponse
    {
        if (! $invoice->is_payable) {
            return back()->with('error', 'Hanya tagihan Belum Dibayar atau Terlambat yang dapat dibatalkan.');
        }

        $invoice->update(['status' => InvoiceStatus::Void]);

        return back()->with('success', "Tagihan {$invoice->invoice_number} dibatalkan.");
    }
}
<?php

declare(strict_types=1);

namespace App\Services\Billing;

use App\Enums\ContractStatus;
use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Jobs\SendWhatsAppMessageJob;
use App\Models\Contract;
use App\Models\Invoice;
use App\Models\Payment;
use App\Services\Payment\MidtransClient;
use App\Services\Payment\PaymentSettlementService;
use App\Support\Rupiah;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class InvoiceService
{
    public function __construct(
        private readonly MidtransClient $midtransClient,
        private readonly PaymentSettlementService $settlementService,
    ) {}

    /**
     * Generate tagihan bulanan secara idempoten untuk semua kontrak aktif pada periode tertentu.
     */
    public function generateForPeriod(CarbonInterface $targetDate): int
    {
        $tz = config('kos.timezone', 'Asia/Jakarta');
        $periodStart = Carbon::parse($targetDate->format('Y-m-d'), $tz)->startOfMonth();
        $periodEnd = $periodStart->copy()->endOfMonth();
        $year = $periodStart->year;
        $month = $periodStart->month;

        $contracts = Contract::query()
            ->where('status', ContractStatus::Active)
            ->whereDate('start_date', '<=', $periodEnd->format('Y-m-d'))
            ->whereDate('end_date', '>=', $periodStart->format('Y-m-d'))
            ->get();

        $createdCount = 0;

        foreach ($contracts as $contract) {
            $created = DB::transaction(function () use ($contract, $year, $month, $periodStart): bool {
                $exists = Invoice::query()
                    ->where('contract_id', $contract->id)
                    ->where('period_year', $year)
                    ->where('period_month', $month)
                    ->exists();

                if ($exists) {
                    return false;
                }

                $dueDay = min(28, max(1, (int) $contract->billing_day), $periodStart->daysInMonth);
                $dueDate = Carbon::create($year, $month, $dueDay, 0, 0, 0, config('kos.timezone', 'Asia/Jakarta'))->format('Y-m-d');

                Invoice::query()->create([
                    'invoice_number' => $this->generateInvoiceNumber($year, $month),
                    'contract_id' => $contract->id,
                    'room_id' => $contract->room_id,
                    'tenant_id' => $contract->tenant_id,
                    'period_year' => $year,
                    'period_month' => $month,
                    'due_date' => $dueDate,
                    'base_amount' => $contract->monthly_rent,
                    'extra_amount' => 0,
                    'discount_amount' => 0,
                    'total_amount' => $contract->monthly_rent,
                    'status' => InvoiceStatus::Unpaid,
                ]);

                return true;
            });

            if ($created) {
                $createdCount++;
            }
        }

        return $createdCount;
    }

    /**
     * @param array{
     *     contract_id: int,
     *     period_year: int,
     *     period_month: int,
     *     due_date: string,
     *     base_amount: int,
     *     extra_amount?: int,
     *     discount_amount?: int,
     *     notes?: ?string
     * } $data
     */
    public function createManual(array $data): Invoice
    {
        $contract = Contract::query()->findOrFail($data['contract_id']);

        $duplicate = Invoice::query()
            ->where('contract_id', $contract->id)
            ->where('period_year', $data['period_year'])
            ->where('period_month', $data['period_month'])
            ->exists();

        if ($duplicate) {
            throw ValidationException::withMessages([
                'period_month' => 'Tagihan untuk kontrak dan periode bulan/tahun tersebut sudah ada.',
            ]);
        }

        $base = (int) $data['base_amount'];
        $extra = (int) ($data['extra_amount'] ?? 0);
        $discount = (int) ($data['discount_amount'] ?? 0);
        $total = max(0, $base + $extra - $discount);

        if ($total < 1000) {
            throw ValidationException::withMessages([
                'base_amount' => 'Total tagihan minimal Rp 1.000.',
            ]);
        }

        $today = Carbon::now(config('kos.timezone', 'Asia/Jakarta'))->format('Y-m-d');
        $status = $data['due_date'] < $today ? InvoiceStatus::Overdue : InvoiceStatus::Unpaid;

        return DB::transaction(fn (): Invoice => Invoice::query()->create([
            'invoice_number' => $this->generateInvoiceNumber((int) $data['period_year'], (int) $data['period_month']),
            'contract_id' => $contract->id,
            'room_id' => $contract->room_id,
            'tenant_id' => $contract->tenant_id,
            'period_year' => (int) $data['period_year'],
            'period_month' => (int) $data['period_month'],
            'due_date' => $data['due_date'],
            'base_amount' => $base,
            'extra_amount' => $extra,
            'discount_amount' => $discount,
            'total_amount' => $total,
            'status' => $status,
            'notes' => $data['notes'] ?? null,
        ]));
    }

    public function syncOverdueStatuses(): int
    {
        $today = Carbon::now(config('kos.timezone', 'Asia/Jakarta'))->format('Y-m-d');

        return Invoice::query()
            ->where('status', InvoiceStatus::Unpaid)
            ->whereDate('due_date', '<', $today)
            ->update(['status' => InvoiceStatus::Overdue]);
    }

    /**
     * Kirim pengingat WA otomatis untuk H-3, H, dan H+3 secara atomik (tanpa duplikasi).
     *
     * @return array{h_minus_3: int, h: int, h_plus_3: int}
     */
    public function sendScheduledReminders(): array
    {
        $this->syncOverdueStatuses();

        $tz = config('kos.timezone', 'Asia/Jakarta');
        $today = Carbon::now($tz)->startOfDay();

        return [
            'h_minus_3' => $this->dispatchBatch(
                targetDate: $today->copy()->addDays(3)->format('Y-m-d'),
                column: 'reminder_h_minus_3_sent_at',
                template: 'invoice_reminder_h_minus_3',
                statuses: [InvoiceStatus::Unpaid],
                label: 'jatuh tempo 3 hari lagi',
            ),
            'h' => $this->dispatchBatch(
                targetDate: $today->format('Y-m-d'),
                column: 'reminder_h_sent_at',
                template: 'invoice_reminder_h',
                statuses: [InvoiceStatus::Unpaid],
                label: 'jatuh tempo HARI INI',
            ),
            'h_plus_3' => $this->dispatchBatch(
                targetDate: $today->copy()->subDays(3)->format('Y-m-d'),
                column: 'reminder_h_plus_3_sent_at',
                template: 'invoice_reminder_h_plus_3',
                statuses: [InvoiceStatus::Overdue, InvoiceStatus::Unpaid],
                label: 'TERLAMBAT 3 hari',
            ),
        ];
    }

    public function sendManualReminder(Invoice $invoice): void
    {
        $invoice->loadMissing(['tenant', 'room']);
        if (! $invoice->is_payable) {
            throw ValidationException::withMessages([
                'status' => 'Hanya tagihan Belum Dibayar atau Terlambat yang dapat diingatkan.',
            ]);
        }

        $dueLabel = Carbon::parse($invoice->due_date->format('Y-m-d'))->locale('id')->translatedFormat('d F Y');
        $amount = Rupiah::format($invoice->total_amount);
        $url = route('tenant.invoices.show', $invoice->id);

        SendWhatsAppMessageJob::dispatch(
            $invoice->tenant->phone,
            "Halo {$invoice->tenant->name}, pengingat tagihan sewa kamar *{$invoice->room->code}* periode *{$invoice->period_label}* ({$invoice->invoice_number}) sebesar *{$amount}* dengan jatuh tempo *{$dueLabel}*.\n"
            ."Bayar mudah via QRIS di: {$url}",
            'invoice_reminder_manual',
            Invoice::class,
            $invoice->id,
        );
    }

    public function getOrCreateQrisPayment(Invoice $invoice): Payment
    {
        if (! $invoice->is_payable) {
            throw ValidationException::withMessages([
                'payment' => 'Tagihan ini sudah lunas atau dibatalkan.',
            ]);
        }

        // Pakai ulang pembayaran QRIS pending yang masih berlaku & nominalnya sama
        $existing = Payment::query()
            ->where('invoice_id', $invoice->id)
            ->where('method', PaymentMethod::QrisMidtrans)
            ->where('status', PaymentStatus::Pending)
            ->where('amount', $invoice->total_amount)
            ->where('expires_at', '>', now()->addMinute())
            ->latest('id')
            ->first();

        if ($existing) {
            return $existing;
        }

        // Tandai QRIS lama yang sudah lewat waktu agar rapi
        Payment::query()
            ->where('invoice_id', $invoice->id)
            ->where('method', PaymentMethod::QrisMidtrans)
            ->where('status', PaymentStatus::Pending)
            ->where('expires_at', '<=', now()->addMinute())
            ->update(['status' => PaymentStatus::Expire]);

        $orderId = 'KOS-'.$invoice->id.'-'.now()->format('YmdHis').'-'.strtoupper(Str::random(4));
        $result = $this->midtransClient->chargeQris($invoice, $orderId);

        return Payment::query()->create([
            'invoice_id' => $invoice->id,
            'order_id' => $orderId,
            'method' => PaymentMethod::QrisMidtrans,
            'amount' => $invoice->total_amount,
            'status' => PaymentStatus::Pending,
            'midtrans_transaction_id' => $result['transaction_id'],
            'qris_acquirer' => $result['acquirer'],
            'qr_string' => $result['qr_string'],
            'qr_url' => $result['qr_url'],
            'raw_charge_response' => $result['raw'],
            'expires_at' => $result['expires_at'],
        ]);
    }

    public function syncLatestQrisStatus(Invoice $invoice): ?string
    {
        $pending = Payment::query()
            ->where('invoice_id', $invoice->id)
            ->where('method', PaymentMethod::QrisMidtrans)
            ->where('status', PaymentStatus::Pending)
            ->latest('id')
            ->first();

        if (! $pending) {
            return null;
        }

        $body = $this->midtransClient->getStatus($pending->order_id);
        $txStatus = (string) ($body['transaction_status'] ?? '');
        $fraudStatus = (string) ($body['fraud_status'] ?? 'accept');
        $grossAmount = (string) ($body['gross_amount'] ?? '');

        if ($grossAmount !== '' && is_numeric($grossAmount) && abs((float) $grossAmount - $pending->amount) > 0.001) {
            throw ValidationException::withMessages([
                'payment' => 'Nominal transaksi Midtrans tidak cocok dengan nominal tagihan.',
            ]);
        }

        if ($txStatus === 'settlement' || ($txStatus === 'capture' && $fraudStatus === 'accept')) {
            $this->settlementService->settleFromMidtrans($pending, $body);

            return 'paid';
        }

        $mapped = PaymentStatus::tryFrom($txStatus);
        if ($mapped !== null && in_array($mapped, [PaymentStatus::Expire, PaymentStatus::Cancel, PaymentStatus::Deny, PaymentStatus::Failure], true)) {
            $this->settlementService->markNonSettledFromMidtrans($pending, $mapped, $body);

            return $mapped->value;
        }

        return 'pending';
    }

    /**
     * @param array<int, InvoiceStatus> $statuses
     */
    private function dispatchBatch(
        string $targetDate,
        string $column,
        string $template,
        array $statuses,
        string $label,
    ): int {
        $invoices = Invoice::query()
            ->with(['tenant', 'room'])
            ->whereIn('status', $statuses)
            ->whereDate('due_date', $targetDate)
            ->whereNull($column)
            ->get();

        $count = 0;
        foreach ($invoices as $invoice) {
            $claimed = Invoice::query()
                ->whereKey($invoice->id)
                ->whereNull($column)
                ->update([$column => now()]);

            if ($claimed === 0) {
                continue;
            }

            $dueLabel = Carbon::parse($invoice->due_date->format('Y-m-d'))->locale('id')->translatedFormat('d F Y');
            $amount = Rupiah::format($invoice->total_amount);
            $url = route('tenant.invoices.show', $invoice->id);

            SendWhatsAppMessageJob::dispatch(
                $invoice->tenant->phone,
                "Halo {$invoice->tenant->name}, pengingat tagihan sewa kamar *{$invoice->room->code}* periode *{$invoice->period_label}* ({$invoice->invoice_number}) sebesar *{$amount}* ({$label}, tanggal {$dueLabel}).\n"
                ."Silakan bayar melalui QRIS di: {$url}",
                $template,
                Invoice::class,
                $invoice->id,
            );

            $count++;
        }

        return $count;
    }

    private function generateInvoiceNumber(int $year, int $month): string
    {
        $prefix = 'INV/'.sprintf('%04d/%02d/', $year, $month);

        $last = Invoice::query()
            ->where('invoice_number', 'like', $prefix.'%')
            ->orderByDesc('invoice_number')
            ->lockForUpdate()
            ->value('invoice_number');

        $seq = 1;
        if (is_string($last)) {
            $seq = ((int) substr($last, strlen($prefix))) + 1;
        }

        return $prefix.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }
}
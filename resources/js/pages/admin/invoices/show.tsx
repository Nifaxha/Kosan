import {
    InvoiceStatusBadge,
    PaymentStatusBadge,
} from "@/components/kos/status-badge";
import AdminLayout from "@/layouts/admin-layout";
import {
    formatRupiah,
    formatTanggalId,
    formatTanggalWaktuId,
} from "@/lib/format";
import { Head, Link, router } from "@inertiajs/react";

interface PaymentItem {
    id: number;
    order_id: string;
    method_label: string;
    amount: number;
    status: string;
    status_label: string;
    midtrans_transaction_id: string | null;
    settled_at: string | null;
    created_at: string;
    notes: string | null;
    recorder: { name: string } | null;
}

interface Props {
    invoice: {
        id: number;
        invoice_number: string;
        period_label: string;
        due_date: string;
        base_amount: number;
        extra_amount: number;
        discount_amount: number;
        total_amount: number;
        status: string;
        status_label: string;
        is_payable: boolean;
        notes: string | null;
        paid_at: string | null;
        paid_method_label: string | null;
        receipt_number: string | null;
        has_receipt: boolean;
        room: { code: string; name: string };
        tenant: { name: string; phone: string };
        contract: { id: number; contract_number: string };
        payments: PaymentItem[];
    };
}

export default function AdminInvoiceShow({ invoice }: Props) {
    const handleCashPaid = () => {
        const notes = prompt("Catatan pembayaran tunai (opsional):");
        if (notes !== null) {
            router.post(`/admin/tagihan/${invoice.id}/bayar-tunai`, {
                notes: notes || null,
            });
        }
    };

    const handleVoid = () => {
        if (confirm("Batalkan tagihan ini?")) {
            router.patch(`/admin/tagihan/${invoice.id}/batalkan`);
        }
    };

    return (
        <AdminLayout title={`Tagihan ${invoice.invoice_number}`}>
            <Head title={`Tagihan ${invoice.invoice_number}`} />

            <div className="mb-4 flex flex-wrap items-center justify-between gap-3">
                <Link
                    href="/admin/tagihan"
                    className="text-sm font-medium text-slate-600 hover:text-slate-900"
                >
                    ← Kembali ke daftar tagihan
                </Link>

                <div className="flex flex-wrap gap-2">
                    {invoice.is_payable && (
                        <>
                            <button
                                type="button"
                                onClick={handleCashPaid}
                                className="rounded-lg bg-emerald-600 px-3.5 py-2 text-xs font-semibold text-white hover:bg-emerald-700"
                            >
                                Catat Bayar Tunai
                            </button>
                            <button
                                type="button"
                                onClick={() =>
                                    router.post(
                                        `/admin/tagihan/${invoice.id}/cek-qris`,
                                    )
                                }
                                className="rounded-lg border border-sky-300 bg-sky-50 px-3.5 py-2 text-xs font-semibold text-sky-800"
                            >
                                Cek Status QRIS
                            </button>
                            <button
                                type="button"
                                onClick={() =>
                                    router.post(
                                        `/admin/tagihan/${invoice.id}/ingatkan`,
                                    )
                                }
                                className="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700"
                            >
                                Kirim Pengingat WA
                            </button>
                            <button
                                type="button"
                                onClick={handleVoid}
                                className="rounded-lg border border-rose-200 bg-white px-3.5 py-2 text-xs font-semibold text-rose-600"
                            >
                                Batalkan
                            </button>
                        </>
                    )}

                    {invoice.has_receipt && (
                        <a
                            href={`/files/tagihan/${invoice.id}/kuitansi?download=1`}
                            className="rounded-lg bg-emerald-600 px-3.5 py-2 text-xs font-semibold text-white hover:bg-emerald-700"
                        >
                            Unduh Kuitansi PDF
                        </a>
                    )}
                </div>
            </div>

            <div className="grid grid-cols-1 gap-5 lg:grid-cols-3">
                <div className="space-y-4 lg:col-span-2">
                    <div className="rounded-2xl border border-slate-200 bg-white p-5">
                        <div className="flex items-start justify-between gap-3 border-b border-slate-100 pb-3">
                            <div>
                                <h2 className="text-lg font-bold text-slate-900">
                                    {invoice.tenant.name} — {invoice.room.name}{" "}
                                    ({invoice.room.code})
                                </h2>
                                <p className="text-xs text-slate-500">
                                    Periode {invoice.period_label} · Kontrak{" "}
                                    {invoice.contract.contract_number}
                                </p>
                            </div>
                            <InvoiceStatusBadge
                                status={invoice.status}
                                label={invoice.status_label}
                            />
                        </div>

                        <dl className="mt-4 space-y-2 text-sm">
                            <div className="flex justify-between">
                                <dt className="text-slate-600">Sewa Pokok</dt>
                                <dd>{formatRupiah(invoice.base_amount)}</dd>
                            </div>
                            {invoice.extra_amount > 0 && (
                                <div className="flex justify-between">
                                    <dt className="text-slate-600">
                                        Biaya Tambahan
                                    </dt>
                                    <dd>
                                        {formatRupiah(invoice.extra_amount)}
                                    </dd>
                                </div>
                            )}
                            {invoice.discount_amount > 0 && (
                                <div className="flex justify-between">
                                    <dt className="text-slate-600">Diskon</dt>
                                    <dd>
                                        -{" "}
                                        {formatRupiah(invoice.discount_amount)}
                                    </dd>
                                </div>
                            )}
                            <div className="flex justify-between border-t border-slate-100 pt-2 text-base font-bold text-slate-900">
                                <dt>Total Tagihan</dt>
                                <dd className="text-emerald-700">
                                    {formatRupiah(invoice.total_amount)}
                                </dd>
                            </div>
                        </dl>

                        {invoice.notes && (
                            <p className="mt-3 rounded-lg bg-slate-50 p-3 text-xs text-slate-600">
                                Catatan: {invoice.notes}
                            </p>
                        )}
                    </div>

                    <div className="rounded-2xl border border-slate-200 bg-white p-5">
                        <h3 className="mb-3 font-bold text-slate-900">
                            Riwayat Pembayaran
                        </h3>
                        {invoice.payments.length === 0 ? (
                            <p className="text-xs text-slate-500">
                                Belum ada percobaan pembayaran.
                            </p>
                        ) : (
                            <div className="space-y-2.5">
                                {invoice.payments.map((payment) => (
                                    <div
                                        key={payment.id}
                                        className="rounded-xl border border-slate-100 bg-slate-50 p-3 text-xs"
                                    >
                                        <div className="flex flex-wrap items-center justify-between gap-2">
                                            <span className="font-mono font-semibold text-slate-800">
                                                {payment.order_id}
                                            </span>
                                            <PaymentStatusBadge
                                                status={payment.status}
                                                label={payment.status_label}
                                            />
                                        </div>
                                        <p className="mt-1 text-slate-600">
                                            {payment.method_label} ·{" "}
                                            <strong>
                                                {formatRupiah(payment.amount)}
                                            </strong>{" "}
                                            ·{" "}
                                            {payment.settled_at
                                                ? `Lunas ${formatTanggalWaktuId(payment.settled_at)}`
                                                : formatTanggalWaktuId(
                                                      payment.created_at,
                                                  )}
                                        </p>
                                        {payment.recorder && (
                                            <p className="text-slate-500">
                                                Dicatat oleh:{" "}
                                                {payment.recorder.name}
                                            </p>
                                        )}
                                        {payment.notes && (
                                            <p className="mt-1 text-slate-600">
                                                Catatan: {payment.notes}
                                            </p>
                                        )}
                                    </div>
                                ))}
                            </div>
                        )}
                    </div>
                </div>

                <div className="space-y-4">
                    <div className="rounded-2xl border border-slate-200 bg-white p-5 text-xs">
                        <h3 className="text-sm font-bold text-slate-900">
                            Informasi Tambahan
                        </h3>
                        <dl className="mt-3 space-y-2">
                            <div className="flex justify-between gap-2">
                                <dt className="text-slate-500">Jatuh Tempo</dt>
                                <dd className="font-semibold">
                                    {formatTanggalId(invoice.due_date)}
                                </dd>
                            </div>
                            <div className="flex justify-between gap-2">
                                <dt className="text-slate-500">WA Penyewa</dt>
                                <dd>{invoice.tenant.phone}</dd>
                            </div>
                            {invoice.paid_at && (
                                <>
                                    <div className="flex justify-between gap-2">
                                        <dt className="text-slate-500">
                                            Waktu Lunas
                                        </dt>
                                        <dd className="text-right font-semibold">
                                            {formatTanggalWaktuId(
                                                invoice.paid_at,
                                            )}
                                        </dd>
                                    </div>
                                    <div className="flex justify-between gap-2">
                                        <dt className="text-slate-500">
                                            Metode
                                        </dt>
                                        <dd>{invoice.paid_method_label}</dd>
                                    </div>
                                    <div className="flex justify-between gap-2">
                                        <dt className="text-slate-500">
                                            No. Kuitansi
                                        </dt>
                                        <dd className="font-mono font-semibold">
                                            {invoice.receipt_number}
                                        </dd>
                                    </div>
                                </>
                            )}
                        </dl>
                    </div>
                </div>
            </div>
        </AdminLayout>
    );
}

import { InvoiceStatusBadge } from "@/components/kos/status-badge";
import TenantLayout from "@/layouts/tenant-layout";
import {
    formatRupiah,
    formatTanggalId,
    formatTanggalWaktuId,
} from "@/lib/format";
import { Head, Link, router } from "@inertiajs/react";
import { useEffect } from "react";

interface PendingPayment {
    id: number;
    order_id: string;
    amount: number;
    qr_url: string | null;
    qr_string: string | null;
    expires_at: string | null;
    qris_acquirer: string | null;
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
    };
    pendingPayment: PendingPayment | null;
}

export default function TenantInvoiceShow({ invoice, pendingPayment }: Props) {
    useEffect(() => {
        if (!pendingPayment || !invoice.is_payable) return;

        const timer = window.setInterval(() => {
            router.reload({ only: ["invoice", "pendingPayment"] });
        }, 10000);

        return () => window.clearInterval(timer);
    }, [pendingPayment, invoice.is_payable]);

    return (
        <TenantLayout title={`Tagihan ${invoice.period_label}`}>
            <Head title={`Tagihan ${invoice.invoice_number}`} />

            <Link
                href="/penyewa/tagihan"
                className="mb-4 inline-flex text-sm font-medium text-slate-600 hover:text-slate-900"
            >
                ← Kembali ke daftar tagihan
            </Link>

            <div className="space-y-4">
                <div className="rounded-2xl border border-slate-200 bg-white p-5">
                    <div className="flex items-start justify-between gap-2 border-b border-slate-100 pb-3">
                        <div>
                            <p className="text-xs text-slate-500">
                                {invoice.invoice_number}
                            </p>
                            <h2 className="text-lg font-bold text-slate-900">
                                {invoice.room.name} ({invoice.room.code})
                            </h2>
                            <p className="text-xs text-slate-600">
                                Jatuh tempo {formatTanggalId(invoice.due_date)}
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
                                <dd>{formatRupiah(invoice.extra_amount)}</dd>
                            </div>
                        )}
                        {invoice.discount_amount > 0 && (
                            <div className="flex justify-between">
                                <dt className="text-slate-600">Diskon</dt>
                                <dd>
                                    - {formatRupiah(invoice.discount_amount)}
                                </dd>
                            </div>
                        )}
                        <div className="flex justify-between border-t border-slate-100 pt-2 text-base font-bold">
                            <dt>Total</dt>
                            <dd className="text-emerald-700">
                                {formatRupiah(invoice.total_amount)}
                            </dd>
                        </div>
                    </dl>
                </div>

                {invoice.is_payable && !pendingPayment && (
                    <div className="rounded-2xl border border-slate-200 bg-white p-5 text-center">
                        <p className="text-sm text-slate-600">
                            Bayar instan menggunakan QRIS dari GoPay, OVO, DANA,
                            ShopeePay, atau mobile banking.
                        </p>
                        <button
                            type="button"
                            onClick={() =>
                                router.post(
                                    `/penyewa/tagihan/${invoice.id}/bayar-qris`,
                                )
                            }
                            className="mt-4 w-full rounded-xl bg-slate-900 px-5 py-3 text-sm font-semibold text-white hover:bg-slate-800 sm:w-auto"
                        >
                            Buat Kode QRIS ({formatRupiah(invoice.total_amount)}
                            )
                        </button>
                    </div>
                )}

                {invoice.is_payable && pendingPayment && (
                    <div className="rounded-2xl border border-sky-200 bg-white p-5 text-center">
                        <p className="text-xs font-bold tracking-wide text-sky-700 uppercase">
                            Pindai QRIS untuk Membayar
                        </p>
                        <p className="mt-1 text-2xl font-bold text-slate-900">
                            {formatRupiah(pendingPayment.amount)}
                        </p>

                        {pendingPayment.qr_url && (
                            <img
                                src={pendingPayment.qr_url}
                                alt="Kode QRIS Pembayaran"
                                className="mx-auto my-4 h-64 w-64 rounded-xl border border-slate-200 bg-white p-2 object-contain"
                            />
                        )}

                        <p className="font-mono text-xs text-slate-500">
                            Order ID: {pendingPayment.order_id}
                        </p>
                        {pendingPayment.expires_at && (
                            <p className="mt-1 text-xs text-amber-700">
                                Berlaku sampai{" "}
                                {formatTanggalWaktuId(
                                    pendingPayment.expires_at,
                                )}
                            </p>
                        )}

                        <div className="mt-4 flex flex-wrap justify-center gap-2">
                            <button
                                type="button"
                                onClick={() =>
                                    router.post(
                                        `/penyewa/tagihan/${invoice.id}/cek-qris`,
                                    )
                                }
                                className="rounded-lg bg-emerald-600 px-4 py-2 text-xs font-semibold text-white hover:bg-emerald-700"
                            >
                                Saya Sudah Bayar — Cek Status
                            </button>
                            <button
                                type="button"
                                onClick={() =>
                                    router.reload({
                                        only: ["invoice", "pendingPayment"],
                                    })
                                }
                                className="rounded-lg border border-slate-300 px-4 py-2 text-xs font-semibold text-slate-700"
                            >
                                Muat Ulang
                            </button>
                        </div>
                        <p className="mt-3 text-[11px] text-slate-400">
                            Halaman ini otomatis memeriksa pembaruan status
                            setiap 10 detik.
                        </p>
                    </div>
                )}

                {invoice.status === "paid" && (
                    <div className="rounded-2xl border border-emerald-200 bg-emerald-50/60 p-5">
                        <h3 className="text-base font-bold text-emerald-900">
                            Pembayaran Lunas
                        </h3>
                        <dl className="mt-2 space-y-1 text-xs text-slate-700">
                            <div>
                                No. Kuitansi:{" "}
                                <strong>{invoice.receipt_number}</strong>
                            </div>
                            <div>
                                Metode:{" "}
                                <strong>{invoice.paid_method_label}</strong>
                            </div>
                            {invoice.paid_at && (
                                <div>
                                    Waktu:{" "}
                                    <strong>
                                        {formatTanggalWaktuId(invoice.paid_at)}
                                    </strong>
                                </div>
                            )}
                        </dl>
                        {invoice.has_receipt && (
                            <a
                                href={`/files/tagihan/${invoice.id}/kuitansi?download=1`}
                                className="mt-4 inline-flex rounded-lg bg-emerald-600 px-4 py-2 text-xs font-semibold text-white hover:bg-emerald-700"
                            >
                                Unduh Kuitansi PDF
                            </a>
                        )}
                    </div>
                )}
            </div>
        </TenantLayout>
    );
}

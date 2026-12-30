import { InvoiceStatusBadge } from "@/components/kos/status-badge";
import TenantLayout from "@/layouts/tenant-layout";
import { formatRupiah, formatTanggalId } from "@/lib/format";
import { Head, Link } from "@inertiajs/react";

interface InvoiceItem {
    id: number;
    invoice_number: string;
    period_label: string;
    due_date: string;
    total_amount: number;
    status: string;
    status_label: string;
    is_payable: boolean;
    has_receipt: boolean;
    room: { code: string; name: string };
}

export default function TenantInvoicesIndex({
    invoices,
}: {
    invoices: InvoiceItem[];
}) {
    return (
        <TenantLayout title="Tagihan Saya">
            <Head title="Tagihan Saya" />

            <div className="space-y-3">
                {invoices.length === 0 ? (
                    <div className="rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-center text-sm text-slate-500">
                        Belum ada tagihan pada akun Anda.
                    </div>
                ) : (
                    invoices.map((invoice) => (
                        <div
                            key={invoice.id}
                            className="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs"
                        >
                            <div className="flex items-center justify-between gap-2">
                                <span className="text-xs font-semibold text-slate-500">
                                    {invoice.invoice_number}
                                </span>
                                <InvoiceStatusBadge
                                    status={invoice.status}
                                    label={invoice.status_label}
                                />
                            </div>
                            <h2 className="mt-1 text-base font-bold text-slate-900">
                                {invoice.period_label} —{" "}
                                {formatRupiah(invoice.total_amount)}
                            </h2>
                            <p className="mt-0.5 text-xs text-slate-600">
                                Kamar {invoice.room.code} · Jatuh tempo{" "}
                                {formatTanggalId(invoice.due_date)}
                            </p>
                            <div className="mt-3 flex flex-wrap gap-2">
                                <Link
                                    href={`/penyewa/tagihan/${invoice.id}`}
                                    className="rounded-lg bg-slate-900 px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-slate-800"
                                >
                                    {invoice.is_payable
                                        ? "Bayar QRIS"
                                        : "Detail"}
                                </Link>
                                {invoice.has_receipt && (
                                    <a
                                        href={`/files/tagihan/${invoice.id}/kuitansi?download=1`}
                                        className="rounded-lg border border-emerald-300 bg-emerald-50 px-3.5 py-1.5 text-xs font-semibold text-emerald-800"
                                    >
                                        Unduh Kuitansi
                                    </a>
                                )}
                            </div>
                        </div>
                    ))
                )}
            </div>
        </TenantLayout>
    );
}

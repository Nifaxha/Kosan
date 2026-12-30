import { InvoiceStatusBadge } from "@/components/kos/status-badge";
import AdminLayout from "@/layouts/admin-layout";
import { formatRupiah, formatTanggalId } from "@/lib/format";
import { Head, Link, router } from "@inertiajs/react";

interface InvoiceItem {
    id: number;
    invoice_number: string;
    period_label: string;
    due_date: string;
    total_amount: number;
    status: string;
    status_label: string;
    paid_method_label: string | null;
    has_receipt: boolean;
    room: { code: string; name: string };
    tenant: { name: string; phone: string };
}

interface Props {
    invoices: { data: InvoiceItem[] };
    summary: {
        paid_this_month: number;
        unpaid_total: number;
        overdue_total: number;
        overdue_count: number;
    };
    statusFilter: string;
    statusOptions: { value: string; label: string }[];
}

export default function AdminInvoicesIndex({
    invoices,
    summary,
    statusFilter,
    statusOptions,
}: Props) {
    return (
        <AdminLayout title="Tagihan & Pembayaran">
            <Head title="Tagihan Admin" />

            <div className="mb-5 grid grid-cols-1 gap-3 sm:grid-cols-3">
                <div className="rounded-2xl border border-emerald-200 bg-emerald-50/60 p-4">
                    <p className="text-xs font-medium text-emerald-800">
                        Lunas Bulan Ini
                    </p>
                    <p className="mt-1 text-xl font-bold text-emerald-900">
                        {formatRupiah(summary.paid_this_month)}
                    </p>
                </div>
                <div className="rounded-2xl border border-amber-200 bg-amber-50/60 p-4">
                    <p className="text-xs font-medium text-amber-800">
                        Belum Dibayar
                    </p>
                    <p className="mt-1 text-xl font-bold text-amber-900">
                        {formatRupiah(summary.unpaid_total)}
                    </p>
                </div>
                <div className="rounded-2xl border border-rose-200 bg-rose-50/60 p-4">
                    <p className="text-xs font-medium text-rose-800">
                        Terlambat ({summary.overdue_count} tagihan)
                    </p>
                    <p className="mt-1 text-xl font-bold text-rose-900">
                        {formatRupiah(summary.overdue_total)}
                    </p>
                </div>
            </div>

            <div className="mb-5 flex flex-wrap items-center justify-between gap-3">
                <div className="flex flex-wrap gap-2">
                    <button
                        type="button"
                        onClick={() => router.get("/admin/tagihan")}
                        className={`rounded-full px-3 py-1 text-xs font-semibold ${
                            statusFilter === ""
                                ? "bg-slate-900 text-white"
                                : "border border-slate-300 bg-white text-slate-700"
                        }`}
                    >
                        Semua
                    </button>
                    {statusOptions.map((opt) => (
                        <button
                            key={opt.value}
                            type="button"
                            onClick={() =>
                                router.get("/admin/tagihan", {
                                    status: opt.value,
                                })
                            }
                            className={`rounded-full px-3 py-1 text-xs font-semibold ${
                                statusFilter === opt.value
                                    ? "bg-slate-900 text-white"
                                    : "border border-slate-300 bg-white text-slate-700"
                            }`}
                        >
                            {opt.label}
                        </button>
                    ))}
                </div>

                <div className="flex flex-wrap gap-2">
                    <button
                        type="button"
                        onClick={() => router.post("/admin/tagihan/generate")}
                        className="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-100"
                    >
                        Generate Bulan Ini
                    </button>
                    <Link
                        href="/admin/tagihan/create"
                        className="rounded-lg bg-slate-900 px-3.5 py-2 text-xs font-semibold text-white hover:bg-slate-800"
                    >
                        + Tagihan Manual
                    </Link>
                </div>
            </div>

            <div className="space-y-3">
                {invoices.data.length === 0 ? (
                    <div className="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center text-sm text-slate-500">
                        Belum ada tagihan pada filter ini.
                    </div>
                ) : (
                    invoices.data.map((invoice) => (
                        <div
                            key={invoice.id}
                            className="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-slate-200 bg-white p-4 shadow-xs"
                        >
                            <div>
                                <div className="flex flex-wrap items-center gap-2">
                                    <span className="text-xs font-semibold text-slate-500">
                                        {invoice.invoice_number}
                                    </span>
                                    <InvoiceStatusBadge
                                        status={invoice.status}
                                        label={invoice.status_label}
                                    />
                                    {invoice.paid_method_label && (
                                        <span className="text-[11px] text-slate-500">
                                            via {invoice.paid_method_label}
                                        </span>
                                    )}
                                </div>
                                <h2 className="mt-1 text-base font-bold text-slate-900">
                                    {invoice.tenant.name} — {invoice.room.code}{" "}
                                    ({invoice.period_label})
                                </h2>
                                <p className="mt-0.5 text-xs text-slate-600">
                                    Jatuh tempo:{" "}
                                    {formatTanggalId(invoice.due_date)} · Total:{" "}
                                    <strong>
                                        {formatRupiah(invoice.total_amount)}
                                    </strong>
                                </p>
                            </div>

                            <div className="flex flex-wrap gap-2">
                                {invoice.has_receipt && (
                                    <a
                                        href={`/files/tagihan/${invoice.id}/kuitansi?download=1`}
                                        className="rounded-lg border border-emerald-300 bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-800"
                                    >
                                        Kuitansi PDF
                                    </a>
                                )}
                                <Link
                                    href={`/admin/tagihan/${invoice.id}`}
                                    className="rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white hover:bg-slate-800"
                                >
                                    Kelola
                                </Link>
                            </div>
                        </div>
                    ))
                )}
            </div>
        </AdminLayout>
    );
}

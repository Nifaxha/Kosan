import {
    ContractStatusBadge,
    InvoiceStatusBadge,
} from "@/components/kos/status-badge";
import TenantLayout from "@/layouts/tenant-layout";
import { formatRupiah, formatTanggalId } from "@/lib/format";
import { Head, Link, usePage } from "@inertiajs/react";

interface ContractSummary {
    id: number;
    contract_number: string;
    start_date: string;
    end_date: string;
    billing_day: number;
    monthly_rent: number;
    status: string;
    status_label: string;
    room: { code: string; name: string };
}

interface InvoiceSummary {
    id: number;
    invoice_number: string;
    period_label: string;
    due_date: string;
    total_amount: number;
    status: string;
    status_label: string;
}

interface Props {
    activeContract: ContractSummary | null;
    pendingContract: ContractSummary | null;
    nextInvoice: InvoiceSummary | null;
}

export default function TenantDashboard({
    activeContract,
    pendingContract,
    nextInvoice,
}: Props) {
    const { auth } = usePage<{ auth: { user: { name: string } } }>().props;

    return (
        <TenantLayout title={`Halo, ${auth.user.name}`}>
            <Head title="Beranda Penyewa" />

            <div className="space-y-4">
                {pendingContract && (
                    <div className="rounded-2xl border border-amber-300 bg-amber-50 p-4">
                        <p className="text-xs font-bold tracking-wide text-amber-800 uppercase">
                            Perlu Tanda Tangan
                        </p>
                        <h2 className="mt-1 text-base font-bold text-slate-900">
                            Kontrak {pendingContract.contract_number} —{" "}
                            {pendingContract.room.name} (
                            {pendingContract.room.code})
                        </h2>
                        <Link
                            href={`/penyewa/kontrak/${pendingContract.id}`}
                            className="mt-3 inline-flex rounded-lg bg-slate-900 px-4 py-2 text-xs font-semibold text-white hover:bg-slate-800"
                        >
                            Baca &amp; Tanda Tangani →
                        </Link>
                    </div>
                )}

                {nextInvoice && (
                    <div
                        className={`rounded-2xl border p-4 ${
                            nextInvoice.status === "overdue"
                                ? "border-rose-300 bg-rose-50"
                                : "border-sky-200 bg-sky-50"
                        }`}
                    >
                        <div className="flex items-center justify-between gap-2">
                            <span className="text-xs font-bold tracking-wide text-slate-700 uppercase">
                                Tagihan Berjalan
                            </span>
                            <InvoiceStatusBadge
                                status={nextInvoice.status}
                                label={nextInvoice.status_label}
                            />
                        </div>
                        <h2 className="mt-1 text-lg font-bold text-slate-900">
                            {formatRupiah(nextInvoice.total_amount)} —{" "}
                            {nextInvoice.period_label}
                        </h2>
                        <p className="text-xs text-slate-600">
                            {nextInvoice.invoice_number} · Jatuh tempo{" "}
                            {formatTanggalId(nextInvoice.due_date)}
                        </p>
                        <Link
                            href={`/penyewa/tagihan/${nextInvoice.id}`}
                            className="mt-3 inline-flex rounded-lg bg-slate-900 px-4 py-2 text-xs font-semibold text-white hover:bg-slate-800"
                        >
                            Bayar via QRIS →
                        </Link>
                    </div>
                )}

                {activeContract ? (
                    <div className="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
                        <div className="flex items-start justify-between gap-3">
                            <div>
                                <p className="text-xs font-medium text-slate-500">
                                    Kamar Aktif
                                </p>
                                <h2 className="text-lg font-bold text-slate-900">
                                    {activeContract.room.name} (
                                    {activeContract.room.code})
                                </h2>
                            </div>
                            <ContractStatusBadge
                                status={activeContract.status}
                                label={activeContract.status_label}
                            />
                        </div>
                        <dl className="mt-4 grid grid-cols-2 gap-3 border-t border-slate-100 pt-4 text-sm">
                            <div>
                                <dt className="text-xs text-slate-500">
                                    Sewa / Bulan
                                </dt>
                                <dd className="font-bold text-emerald-700">
                                    {formatRupiah(activeContract.monthly_rent)}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-xs text-slate-500">
                                    Jatuh Tempo
                                </dt>
                                <dd className="font-semibold">
                                    Tanggal {activeContract.billing_day}
                                </dd>
                            </div>
                            <div className="col-span-2">
                                <dt className="text-xs text-slate-500">
                                    Masa Sewa
                                </dt>
                                <dd className="font-medium">
                                    {formatTanggalId(activeContract.start_date)}{" "}
                                    s.d.{" "}
                                    {formatTanggalId(activeContract.end_date)}
                                </dd>
                            </div>
                        </dl>
                    </div>
                ) : (
                    !pendingContract && (
                        <div className="rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-center text-sm text-slate-500">
                            Belum ada kontrak aktif pada akun Anda.
                        </div>
                    )
                )}

                <div className="grid grid-cols-3 gap-3">
                    <Link
                        href="/penyewa/tagihan"
                        className="rounded-2xl border border-slate-200 bg-white p-4 hover:border-slate-400"
                    >
                        <h3 className="text-sm font-bold text-slate-900">
                            Tagihan
                        </h3>
                        <p className="mt-0.5 text-xs text-slate-500">
                            QRIS &amp; kuitansi
                        </p>
                    </Link>
                    <Link
                        href="/penyewa/kontrak"
                        className="rounded-2xl border border-slate-200 bg-white p-4 hover:border-slate-400"
                    >
                        <h3 className="text-sm font-bold text-slate-900">
                            Kontrak
                        </h3>
                        <p className="mt-0.5 text-xs text-slate-500">
                            Arsip PDF
                        </p>
                    </Link>
                    <Link
                        href="/penyewa/profil"
                        className="rounded-2xl border border-slate-200 bg-white p-4 hover:border-slate-400"
                    >
                        <h3 className="text-sm font-bold text-slate-900">
                            Profil
                        </h3>
                        <p className="mt-0.5 text-xs text-slate-500">
                            Data &amp; KTP
                        </p>
                    </Link>
                </div>
            </div>
        </TenantLayout>
    );
}

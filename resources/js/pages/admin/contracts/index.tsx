import { ContractStatusBadge } from "@/components/kos/status-badge";
import AdminLayout from "@/layouts/admin-layout";
import { formatRupiah, formatTanggalId } from "@/lib/format";
import { Head, Link, router } from "@inertiajs/react";

interface ContractItem {
    id: number;
    contract_number: string;
    start_date: string;
    end_date: string;
    billing_day: number;
    monthly_rent: number;
    status: string;
    status_label: string;
    has_pdf: boolean;
    remaining_days: number | null;
    room: { code: string; name: string };
    tenant: { name: string; phone: string };
}

interface Props {
    contracts: { data: ContractItem[] };
    statusFilter: string;
    statusOptions: { value: string; label: string }[];
}

export default function AdminContractsIndex({
    contracts,
    statusFilter,
    statusOptions,
}: Props) {
    return (
        <AdminLayout title="Kontrak Sewa Digital">
            <Head title="Kontrak Sewa" />

            <div className="mb-5 flex flex-wrap items-center justify-between gap-3">
                <div className="flex flex-wrap gap-2">
                    <button
                        type="button"
                        onClick={() => router.get("/admin/kontrak")}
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
                                router.get("/admin/kontrak", {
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

                <Link
                    href="/admin/kontrak/create"
                    className="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800"
                >
                    + Buat Kontrak
                </Link>
            </div>

            <div className="space-y-3">
                {contracts.data.length === 0 ? (
                    <div className="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center text-sm text-slate-500">
                        Belum ada data kontrak.
                    </div>
                ) : (
                    contracts.data.map((contract) => (
                        <div
                            key={contract.id}
                            className="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-slate-200 bg-white p-4 shadow-xs"
                        >
                            <div>
                                <div className="flex flex-wrap items-center gap-2">
                                    <span className="text-xs font-semibold text-slate-500">
                                        {contract.contract_number}
                                    </span>
                                    <ContractStatusBadge
                                        status={contract.status}
                                        label={contract.status_label}
                                    />
                                    {contract.status === "active" &&
                                        contract.remaining_days !== null &&
                                        contract.remaining_days <= 30 &&
                                        contract.remaining_days >= 0 && (
                                            <span className="rounded-full bg-rose-50 px-2 py-0.5 text-[11px] font-semibold text-rose-700">
                                                Habis {contract.remaining_days}{" "}
                                                hari lagi
                                            </span>
                                        )}
                                </div>
                                <h2 className="mt-1 text-base font-bold text-slate-900">
                                    {contract.tenant.name} —{" "}
                                    {contract.room.name} ({contract.room.code})
                                </h2>
                                <p className="mt-0.5 text-xs text-slate-600">
                                    {formatTanggalId(contract.start_date)} s.d.{" "}
                                    {formatTanggalId(contract.end_date)} · Jatuh
                                    tempo tgl{" "}
                                    <strong>{contract.billing_day}</strong> ·{" "}
                                    <strong>
                                        {formatRupiah(contract.monthly_rent)}
                                        /bln
                                    </strong>
                                </p>
                            </div>

                            <div className="flex flex-wrap gap-2">
                                {contract.has_pdf && (
                                    <a
                                        href={`/files/kontrak/${contract.id}/pdf?download=1`}
                                        className="rounded-lg border border-emerald-300 bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-800 hover:bg-emerald-100"
                                    >
                                        Unduh PDF
                                    </a>
                                )}
                                <Link
                                    href={`/admin/kontrak/${contract.id}`}
                                    className="rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white hover:bg-slate-800"
                                >
                                    Detail
                                </Link>
                            </div>
                        </div>
                    ))
                )}
            </div>
        </AdminLayout>
    );
}

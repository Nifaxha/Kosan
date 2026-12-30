import { ContractStatusBadge } from "@/components/kos/status-badge";
import TenantLayout from "@/layouts/tenant-layout";
import { formatRupiah, formatTanggalId } from "@/lib/format";
import { Head, Link } from "@inertiajs/react";

interface ContractItem {
    id: number;
    contract_number: string;
    start_date: string;
    end_date: string;
    monthly_rent: number;
    status: string;
    status_label: string;
    has_pdf: boolean;
    room: { code: string; name: string };
}

export default function TenantContractsIndex({
    contracts,
}: {
    contracts: ContractItem[];
}) {
    return (
        <TenantLayout title="Kontrak Saya">
            <Head title="Kontrak Saya" />

            <div className="space-y-3">
                {contracts.length === 0 ? (
                    <div className="rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-center text-sm text-slate-500">
                        Belum ada kontrak yang terdaftar.
                    </div>
                ) : (
                    contracts.map((contract) => (
                        <div
                            key={contract.id}
                            className="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs"
                        >
                            <div className="flex flex-wrap items-center justify-between gap-2">
                                <span className="text-xs font-semibold text-slate-500">
                                    {contract.contract_number}
                                </span>
                                <ContractStatusBadge
                                    status={contract.status}
                                    label={contract.status_label}
                                />
                            </div>
                            <h2 className="mt-1 text-base font-bold text-slate-900">
                                {contract.room.name} ({contract.room.code})
                            </h2>
                            <p className="mt-0.5 text-xs text-slate-600">
                                {formatTanggalId(contract.start_date)} s.d.{" "}
                                {formatTanggalId(contract.end_date)} ·{" "}
                                <strong>
                                    {formatRupiah(contract.monthly_rent)}/bln
                                </strong>
                            </p>
                            <div className="mt-3 flex flex-wrap gap-2">
                                <Link
                                    href={`/penyewa/kontrak/${contract.id}`}
                                    className="rounded-lg bg-slate-900 px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-slate-800"
                                >
                                    {contract.status === "pending_signature"
                                        ? "Baca & Tanda Tangani"
                                        : "Lihat Detail"}
                                </Link>
                                {contract.has_pdf && (
                                    <a
                                        href={`/files/kontrak/${contract.id}/pdf?download=1`}
                                        className="rounded-lg border border-emerald-300 bg-emerald-50 px-3.5 py-1.5 text-xs font-semibold text-emerald-800"
                                    >
                                        Unduh PDF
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

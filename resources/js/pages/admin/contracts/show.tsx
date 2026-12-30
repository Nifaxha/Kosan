import { ContractStatusBadge } from "@/components/kos/status-badge";
import AdminLayout from "@/layouts/admin-layout";
import {
    formatRupiah,
    formatTanggalId,
    formatTanggalWaktuId,
} from "@/lib/format";
import { Head, Link, router } from "@inertiajs/react";

interface Props {
    contract: {
        id: number;
        contract_number: string;
        start_date: string;
        end_date: string;
        billing_day: number;
        billing_day_mode_label: string;
        monthly_rent: number;
        deposit_amount: number;
        rendered_content: string;
        status: string;
        status_label: string;
        has_pdf: boolean;
        signed_at: string | null;
        signed_ip: string | null;
        signed_user_agent: string | null;
        document_hash: string | null;
        expiry_reminded_at: string | null;
        termination_notes: string | null;
        room: { code: string; name: string; dimensions: string; floor: number };
        tenant: { name: string; phone: string };
    };
    has_signature: boolean;
    tenant_profile_id: number | null;
    tenant_has_ktp: boolean;
}

export default function AdminContractShow({
    contract,
    has_signature,
    tenant_profile_id,
    tenant_has_ktp,
}: Props) {
    return (
        <AdminLayout title={`Kontrak ${contract.contract_number}`}>
            <Head title={`Kontrak ${contract.contract_number}`} />

            <div className="mb-4 flex flex-wrap items-center justify-between gap-3">
                <Link
                    href="/admin/kontrak"
                    className="text-sm font-medium text-slate-600 hover:text-slate-900"
                >
                    ← Kembali ke daftar kontrak
                </Link>

                <div className="flex flex-wrap gap-2">
                    {contract.status === "draft" && (
                        <button
                            type="button"
                            onClick={() =>
                                router.patch(
                                    `/admin/kontrak/${contract.id}/kirim`,
                                )
                            }
                            className="rounded-lg bg-sky-600 px-3.5 py-2 text-xs font-semibold text-white hover:bg-sky-700"
                        >
                            Kirim ke Penyewa (WA)
                        </button>
                    )}

                    {contract.has_pdf && (
                        <>
                            <a
                                href={`/files/kontrak/${contract.id}/pdf`}
                                target="_blank"
                                rel="noreferrer"
                                className="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-100"
                            >
                                Lihat PDF
                            </a>
                            <a
                                href={`/files/kontrak/${contract.id}/pdf?download=1`}
                                className="rounded-lg bg-emerald-600 px-3.5 py-2 text-xs font-semibold text-white hover:bg-emerald-700"
                            >
                                Unduh PDF Final
                            </a>
                        </>
                    )}

                    {["draft", "pending_signature", "active"].includes(
                        contract.status,
                    ) && (
                        <button
                            type="button"
                            onClick={() => {
                                const notes = prompt(
                                    "Alasan mengakhiri kontrak (opsional):",
                                );
                                if (notes !== null) {
                                    router.patch(
                                        `/admin/kontrak/${contract.id}/akhiri`,
                                        {
                                            termination_notes: notes || null,
                                        },
                                    );
                                }
                            }}
                            className="rounded-lg border border-rose-200 bg-white px-3.5 py-2 text-xs font-semibold text-rose-600 hover:bg-rose-50"
                        >
                            Akhiri Kontrak
                        </button>
                    )}
                </div>
            </div>

            <div className="grid grid-cols-1 gap-5 lg:grid-cols-3">
                <div className="space-y-4 lg:col-span-2">
                    <div className="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6">
                        <div className="mb-4 flex items-center justify-between gap-3 border-b border-slate-100 pb-3">
                            <div>
                                <h2 className="text-lg font-bold text-slate-900">
                                    Isi Perjanjian Sewa
                                </h2>
                                <p className="text-xs text-slate-500">
                                    {contract.room.name} ({contract.room.code})
                                    · {contract.tenant.name}
                                </p>
                            </div>
                            <ContractStatusBadge
                                status={contract.status}
                                label={contract.status_label}
                            />
                        </div>

                        <div
                            className="space-y-3 text-sm leading-relaxed text-slate-700 [&_h2]:mt-4 [&_h2]:font-bold [&_h2]:text-slate-900 [&_ol]:list-decimal [&_ol]:space-y-1 [&_ol]:pl-5 [&_table]:w-full [&_table]:border-collapse [&_td]:border [&_td]:border-slate-200 [&_td]:px-3 [&_td]:py-1.5 [&_td.label]:w-1/3 [&_td.label]:bg-slate-50 [&_td.label]:font-semibold"
                            dangerouslySetInnerHTML={{
                                __html: contract.rendered_content,
                            }}
                        />
                    </div>
                </div>

                <div className="space-y-4">
                    <div className="rounded-2xl border border-slate-200 bg-white p-5 text-sm">
                        <h3 className="font-bold text-slate-900">Ringkasan</h3>
                        <dl className="mt-3 space-y-2.5 text-xs">
                            <div className="flex justify-between gap-2">
                                <dt className="text-slate-500">Sewa / Bulan</dt>
                                <dd className="font-semibold text-emerald-700">
                                    {formatRupiah(contract.monthly_rent)}
                                </dd>
                            </div>
                            <div className="flex justify-between gap-2">
                                <dt className="text-slate-500">Deposit</dt>
                                <dd className="font-medium">
                                    {formatRupiah(contract.deposit_amount)}
                                </dd>
                            </div>
                            <div className="flex justify-between gap-2">
                                <dt className="text-slate-500">Periode</dt>
                                <dd className="text-right font-medium">
                                    {formatTanggalId(contract.start_date)} s.d.{" "}
                                    {formatTanggalId(contract.end_date)}
                                </dd>
                            </div>
                            <div className="flex justify-between gap-2">
                                <dt className="text-slate-500">Jatuh Tempo</dt>
                                <dd className="font-medium">
                                    Tanggal {contract.billing_day}
                                </dd>
                            </div>
                            <div className="flex justify-between gap-2">
                                <dt className="text-slate-500">WA Penyewa</dt>
                                <dd className="font-medium">
                                    {contract.tenant.phone}
                                </dd>
                            </div>
                            {tenant_has_ktp && tenant_profile_id && (
                                <div className="pt-2">
                                    <a
                                        href={`/files/ktp/${tenant_profile_id}`}
                                        target="_blank"
                                        rel="noreferrer"
                                        className="font-semibold text-sky-700 hover:underline"
                                    >
                                        Lihat Foto KTP Privat →
                                    </a>
                                </div>
                            )}
                        </dl>
                    </div>

                    {contract.signed_at && (
                        <div className="rounded-2xl border border-emerald-200 bg-emerald-50/50 p-5 text-xs">
                            <h3 className="text-sm font-bold text-slate-900">
                                Bukti Tanda Tangan Digital
                            </h3>
                            {has_signature && (
                                <img
                                    src={`/files/kontrak/${contract.id}/tanda-tangan`}
                                    alt="Tanda tangan penyewa"
                                    className="my-3 max-h-28 w-full rounded-lg border border-slate-200 bg-white object-contain p-2"
                                />
                            )}
                            <dl className="space-y-2 text-slate-700">
                                <div>
                                    <dt className="text-slate-500">
                                        Waktu Tanda Tangan
                                    </dt>
                                    <dd className="font-semibold">
                                        {formatTanggalWaktuId(
                                            contract.signed_at,
                                        )}
                                    </dd>
                                </div>
                                <div>
                                    <dt className="text-slate-500">
                                        Alamat IP
                                    </dt>
                                    <dd className="font-mono">
                                        {contract.signed_ip}
                                    </dd>
                                </div>
                                <div>
                                    <dt className="text-slate-500">
                                        Hash Dokumen (SHA-256)
                                    </dt>
                                    <dd className="font-mono break-all text-[11px]">
                                        {contract.document_hash}
                                    </dd>
                                </div>
                            </dl>
                        </div>
                    )}

                    {contract.termination_notes && (
                        <div className="rounded-2xl border border-rose-200 bg-rose-50 p-4 text-xs text-rose-800">
                            <strong>Catatan Pengakhiran:</strong>{" "}
                            {contract.termination_notes}
                        </div>
                    )}
                </div>
            </div>
        </AdminLayout>
    );
}

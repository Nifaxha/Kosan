import { SignaturePad } from "@/components/kos/signature-pad";
import { ContractStatusBadge } from "@/components/kos/status-badge";
import TenantLayout from "@/layouts/tenant-layout";
import { formatTanggalWaktuId } from "@/lib/format";
import { Head, Link, useForm } from "@inertiajs/react";
import type { FormEvent } from "react";

interface Props {
    contract: {
        id: number;
        contract_number: string;
        rendered_content: string;
        status: string;
        status_label: string;
        has_pdf: boolean;
        signed_at: string | null;
        signed_ip: string | null;
        document_hash: string | null;
        room: { code: string; name: string };
    };
    can_sign: boolean;
    has_signature: boolean;
}

export default function TenantContractShow({
    contract,
    can_sign,
    has_signature,
}: Props) {
    const { data, setData, post, processing, errors } = useForm({
        signature: "",
        agreed: false,
    });

    const handleSign = (event: FormEvent) => {
        event.preventDefault();
        post(`/penyewa/kontrak/${contract.id}/tanda-tangan`);
    };

    return (
        <TenantLayout title={`Kontrak ${contract.contract_number}`}>
            <Head title={`Kontrak ${contract.contract_number}`} />

            <Link
                href="/penyewa/kontrak"
                className="mb-4 inline-flex text-sm font-medium text-slate-600 hover:text-slate-900"
            >
                ← Kembali ke daftar kontrak
            </Link>

            <div className="space-y-4">
                <div className="rounded-2xl border border-slate-200 bg-white p-4 sm:p-6">
                    <div className="mb-4 flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
                        <p className="text-sm font-bold text-slate-900">
                            {contract.room.name} ({contract.room.code})
                        </p>
                        <ContractStatusBadge
                            status={contract.status}
                            label={contract.status_label}
                        />
                    </div>

                    <div
                        className="space-y-3 text-sm leading-relaxed text-slate-700 [&_h2]:mt-4 [&_h2]:font-bold [&_h2]:text-slate-900 [&_ol]:list-decimal [&_ol]:space-y-1 [&_ol]:pl-5 [&_table]:w-full [&_table]:border-collapse [&_td]:border [&_td]:border-slate-200 [&_td]:px-2.5 [&_td]:py-1.5 [&_td.label]:w-2/5 [&_td.label]:bg-slate-50 [&_td.label]:font-semibold"
                        dangerouslySetInnerHTML={{
                            __html: contract.rendered_content,
                        }}
                    />
                </div>

                {can_sign && (
                    <form
                        onSubmit={handleSign}
                        className="space-y-4 rounded-2xl border border-amber-300 bg-white p-4 shadow-xs sm:p-6"
                    >
                        <h2 className="text-base font-bold text-slate-900">
                            Tanda Tangan Digital Penyewa
                        </h2>
                        <SignaturePad
                            onChange={(dataUrl) =>
                                setData("signature", dataUrl)
                            }
                        />
                        {errors.signature && (
                            <p className="text-xs text-rose-600">
                                {errors.signature}
                            </p>
                        )}

                        <label className="flex items-start gap-2 text-sm text-slate-700">
                            <input
                                type="checkbox"
                                checked={data.agreed}
                                onChange={(e) =>
                                    setData("agreed", e.target.checked)
                                }
                                className="mt-0.5 h-4 w-4 rounded border-slate-300"
                            />
                            <span>
                                Saya telah membaca seluruh isi kontrak di atas
                                dan menyetujui untuk menandatanganinya secara
                                elektronik. Waktu &amp; alamat IP saya akan
                                dicatat sebagai bukti sah.
                            </span>
                        </label>
                        {errors.agreed && (
                            <p className="text-xs text-rose-600">
                                {errors.agreed}
                            </p>
                        )}

                        <button
                            type="submit"
                            disabled={
                                processing || !data.signature || !data.agreed
                            }
                            className="w-full rounded-lg bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-slate-800 disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            {processing
                                ? "Menyimpan PDF..."
                                : "Tandatangani & Aktifkan Kontrak"}
                        </button>
                    </form>
                )}

                {contract.signed_at && (
                    <div className="rounded-2xl border border-emerald-200 bg-emerald-50/50 p-4 sm:p-5">
                        <h2 className="text-sm font-bold text-slate-900">
                            Dokumen Telah Ditandatangani
                        </h2>
                        {has_signature && (
                            <img
                                src={`/files/kontrak/${contract.id}/tanda-tangan`}
                                alt="Tanda tangan"
                                className="my-3 max-h-24 rounded-lg border border-slate-200 bg-white object-contain p-2"
                            />
                        )}
                        <dl className="space-y-1.5 text-xs text-slate-700">
                            <div>
                                <span className="text-slate-500">Waktu: </span>
                                <strong>
                                    {formatTanggalWaktuId(contract.signed_at)}
                                </strong>
                            </div>
                            <div>
                                <span className="text-slate-500">
                                    Alamat IP:{" "}
                                </span>
                                <span className="font-mono">
                                    {contract.signed_ip}
                                </span>
                            </div>
                            <div>
                                <span className="text-slate-500">
                                    Hash SHA-256:{" "}
                                </span>
                                <span className="font-mono break-all text-[11px]">
                                    {contract.document_hash}
                                </span>
                            </div>
                        </dl>
                        {contract.has_pdf && (
                            <div className="mt-4 flex flex-wrap gap-2">
                                <a
                                    href={`/files/kontrak/${contract.id}/pdf?download=1`}
                                    className="rounded-lg bg-emerald-600 px-4 py-2 text-xs font-semibold text-white hover:bg-emerald-700"
                                >
                                    Unduh PDF Kontrak Final
                                </a>
                                <a
                                    href={`/files/kontrak/${contract.id}/pdf`}
                                    target="_blank"
                                    rel="noreferrer"
                                    className="rounded-lg border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-700"
                                >
                                    Buka di Tab Baru
                                </a>
                            </div>
                        )}
                    </div>
                )}
            </div>
        </TenantLayout>
    );
}

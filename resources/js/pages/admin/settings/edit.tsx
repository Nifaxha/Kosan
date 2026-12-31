import AdminLayout from "@/layouts/admin-layout";
import { Head, useForm } from "@inertiajs/react";
import type { FormEvent } from "react";

interface Props {
    settings: {
        kos_name: string;
        kos_address: string;
        owner_name: string;
        owner_phone: string;
        contract_template: string;
    };
}

export default function AdminSettingsEdit({ settings }: Props) {
    const { data, setData, put, processing, errors } = useForm(settings);

    const handleSubmit = (event: FormEvent) => {
        event.preventDefault();
        put("/admin/pengaturan");
    };

    return (
        <AdminLayout title="Pengaturan Kos & Template">
            <Head title="Pengaturan Kos" />

            <form
                onSubmit={handleSubmit}
                className="space-y-5 rounded-2xl border border-slate-200 bg-white p-5 sm:p-6"
            >
                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label className="mb-1 block text-xs font-medium text-slate-700">
                            Nama Kos
                        </label>
                        <input
                            type="text"
                            required
                            value={data.kos_name}
                            onChange={(e) =>
                                setData("kos_name", e.target.value)
                            }
                            className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                        />
                        {errors.kos_name && (
                            <p className="mt-1 text-xs text-rose-600">
                                {errors.kos_name}
                            </p>
                        )}
                    </div>

                    <div>
                        <label className="mb-1 block text-xs font-medium text-slate-700">
                            Nama Pemilik / Pengelola
                        </label>
                        <input
                            type="text"
                            required
                            value={data.owner_name}
                            onChange={(e) =>
                                setData("owner_name", e.target.value)
                            }
                            className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                        />
                        {errors.owner_name && (
                            <p className="mt-1 text-xs text-rose-600">
                                {errors.owner_name}
                            </p>
                        )}
                    </div>

                    <div className="sm:col-span-2">
                        <label className="mb-1 block text-xs font-medium text-slate-700">
                            Alamat Lengkap Kos (dipakai pada kuitansi &amp;
                            kontrak PDF)
                        </label>
                        <textarea
                            rows={2}
                            required
                            value={data.kos_address}
                            onChange={(e) =>
                                setData("kos_address", e.target.value)
                            }
                            className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                        />
                        {errors.kos_address && (
                            <p className="mt-1 text-xs text-rose-600">
                                {errors.kos_address}
                            </p>
                        )}
                    </div>

                    <div className="sm:col-span-2">
                        <label className="mb-1 block text-xs font-medium text-slate-700">
                            Nomor WA Penerima Notifikasi Admin (opsional,
                            default ke nomor akun admin)
                        </label>
                        <input
                            type="text"
                            placeholder="0812xxxxxxxx"
                            value={data.owner_phone}
                            onChange={(e) =>
                                setData("owner_phone", e.target.value)
                            }
                            className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                        />
                        {errors.owner_phone && (
                            <p className="mt-1 text-xs text-rose-600">
                                {errors.owner_phone}
                            </p>
                        )}
                    </div>
                </div>

                <div>
                    <label className="mb-1 block text-xs font-medium text-slate-700">
                        Template Kontrak Sewa
                    </label>
                    <p className="mb-2 text-[11px] text-slate-500">
                        Sesuaikan placeholder dengan template kontrak Tahap 3
                        kamu (misalnya <code>{"{{kos_name}}"}</code>,{" "}
                        <code>{"{{tenant_name}}"}</code>,{" "}
                        <code>{"{{room_code}}"}</code>,{" "}
                        <code>{"{{monthly_rent}}"}</code>,{" "}
                        <code>{"{{start_date}}"}</code>,{" "}
                        <code>{"{{end_date}}"}</code>).
                    </p>
                    <textarea
                        rows={10}
                        value={data.contract_template}
                        onChange={(e) =>
                            setData("contract_template", e.target.value)
                        }
                        className="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono text-xs"
                    />
                    {errors.contract_template && (
                        <p className="mt-1 text-xs text-rose-600">
                            {errors.contract_template}
                        </p>
                    )}
                </div>

                <div className="flex justify-end">
                    <button
                        type="submit"
                        disabled={processing}
                        className="rounded-lg bg-slate-900 px-5 py-2 text-sm font-semibold text-white hover:bg-slate-800 disabled:opacity-50"
                    >
                        {processing ? "Menyimpan..." : "Simpan Pengaturan"}
                    </button>
                </div>
            </form>
        </AdminLayout>
    );
}

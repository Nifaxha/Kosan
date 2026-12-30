import AdminLayout from "@/layouts/admin-layout";
import { Head, Link, useForm } from "@inertiajs/react";
import { type FormEvent } from "react";

interface TenantPayload {
    id: number;
    name: string;
    phone: string;
    email: string;
    is_active: boolean;
    profile_id: number | null;
    nik: string;
    address: string;
    occupation: string;
    emergency_contact_name: string;
    emergency_contact_phone: string;
    has_ktp: boolean;
}

export default function AdminTenantForm({
    tenant,
}: {
    tenant: TenantPayload | null;
}) {
    const isEdit = tenant !== null;

    const { data, setData, post, processing, errors } = useForm<{
        _method?: string;
        name: string;
        phone: string;
        email: string;
        password: string;
        is_active: boolean;
        nik: string;
        address: string;
        occupation: string;
        emergency_contact_name: string;
        emergency_contact_phone: string;
        ktp_photo: File | null;
    }>({
        ...(isEdit ? { _method: "put" } : {}),
        name: tenant?.name ?? "",
        phone: tenant?.phone ?? "",
        email: tenant?.email ?? "",
        password: "",
        is_active: tenant?.is_active ?? true,
        nik: tenant?.nik ?? "",
        address: tenant?.address ?? "",
        occupation: tenant?.occupation ?? "",
        emergency_contact_name: tenant?.emergency_contact_name ?? "",
        emergency_contact_phone: tenant?.emergency_contact_phone ?? "",
        ktp_photo: null,
    });

    const handleSubmit = (event: FormEvent) => {
        event.preventDefault();
        const url = isEdit ? `/admin/penyewa/${tenant.id}` : "/admin/penyewa";
        post(url, { forceFormData: true });
    };

    return (
        <AdminLayout
            title={
                isEdit ? `Edit Penyewa: ${tenant.name}` : "Tambah Penyewa Baru"
            }
        >
            <Head title={isEdit ? "Edit Penyewa" : "Tambah Penyewa"} />

            <Link
                href="/admin/penyewa"
                className="mb-4 inline-flex text-sm font-medium text-slate-600 hover:text-slate-900"
            >
                ← Kembali ke daftar penyewa
            </Link>

            <form
                onSubmit={handleSubmit}
                className="space-y-5 rounded-2xl border border-slate-200 bg-white p-5 sm:p-6"
            >
                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label className="mb-1 block text-xs font-medium text-slate-700">
                            Nama Lengkap
                        </label>
                        <input
                            type="text"
                            required
                            value={data.name}
                            onChange={(e) => setData("name", e.target.value)}
                            className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                        />
                        {errors.name && (
                            <p className="mt-1 text-xs text-rose-600">
                                {errors.name}
                            </p>
                        )}
                    </div>
                    <div>
                        <label className="mb-1 block text-xs font-medium text-slate-700">
                            Nomor WhatsApp (dipakai untuk login)
                        </label>
                        <input
                            type="tel"
                            required
                            value={data.phone}
                            onChange={(e) => setData("phone", e.target.value)}
                            placeholder="0812xxxxxxxx"
                            className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                        />
                        {errors.phone && (
                            <p className="mt-1 text-xs text-rose-600">
                                {errors.phone}
                            </p>
                        )}
                    </div>
                    <div>
                        <label className="mb-1 block text-xs font-medium text-slate-700">
                            Email (opsional)
                        </label>
                        <input
                            type="email"
                            value={data.email}
                            onChange={(e) => setData("email", e.target.value)}
                            className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                        />
                        {errors.email && (
                            <p className="mt-1 text-xs text-rose-600">
                                {errors.email}
                            </p>
                        )}
                    </div>
                    <div>
                        <label className="mb-1 block text-xs font-medium text-slate-700">
                            {isEdit
                                ? "Kata Sandi Baru (kosongkan bila tidak diubah)"
                                : "Kata Sandi"}
                        </label>
                        <input
                            type="password"
                            required={!isEdit}
                            value={data.password}
                            onChange={(e) =>
                                setData("password", e.target.value)
                            }
                            className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                        />
                        {errors.password && (
                            <p className="mt-1 text-xs text-rose-600">
                                {errors.password}
                            </p>
                        )}
                    </div>
                    <div>
                        <label className="mb-1 block text-xs font-medium text-slate-700">
                            NIK (16 digit, disimpan terenkripsi)
                        </label>
                        <input
                            type="text"
                            inputMode="numeric"
                            maxLength={16}
                            value={data.nik}
                            onChange={(e) => setData("nik", e.target.value)}
                            className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                        />
                        {errors.nik && (
                            <p className="mt-1 text-xs text-rose-600">
                                {errors.nik}
                            </p>
                        )}
                    </div>
                    <div>
                        <label className="mb-1 block text-xs font-medium text-slate-700">
                            Pekerjaan / Status
                        </label>
                        <input
                            type="text"
                            value={data.occupation}
                            onChange={(e) =>
                                setData("occupation", e.target.value)
                            }
                            placeholder="Mahasiswa / Karyawan"
                            className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                        />
                    </div>
                    <div>
                        <label className="mb-1 block text-xs font-medium text-slate-700">
                            Nama Kontak Darurat
                        </label>
                        <input
                            type="text"
                            value={data.emergency_contact_name}
                            onChange={(e) =>
                                setData(
                                    "emergency_contact_name",
                                    e.target.value,
                                )
                            }
                            className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                        />
                    </div>
                    <div>
                        <label className="mb-1 block text-xs font-medium text-slate-700">
                            No. WA Kontak Darurat
                        </label>
                        <input
                            type="tel"
                            value={data.emergency_contact_phone}
                            onChange={(e) =>
                                setData(
                                    "emergency_contact_phone",
                                    e.target.value,
                                )
                            }
                            className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                        />
                    </div>
                </div>

                <div>
                    <label className="mb-1 block text-xs font-medium text-slate-700">
                        Alamat Asal
                    </label>
                    <textarea
                        rows={2}
                        value={data.address}
                        onChange={(e) => setData("address", e.target.value)}
                        className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                    />
                </div>

                <div>
                    <label className="mb-1 block text-xs font-medium text-slate-700">
                        Foto KTP (disimpan di storage privat, maks. 5 MB)
                    </label>
                    <input
                        type="file"
                        accept="image/jpeg,image/png,image/webp"
                        onChange={(e) =>
                            setData("ktp_photo", e.target.files?.[0] ?? null)
                        }
                        className="block w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-900 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-white"
                    />
                    {errors.ktp_photo && (
                        <p className="mt-1 text-xs text-rose-600">
                            {errors.ktp_photo}
                        </p>
                    )}
                    {isEdit && tenant.has_ktp && tenant.profile_id && (
                        <a
                            href={`/files/ktp/${tenant.profile_id}`}
                            target="_blank"
                            rel="noreferrer"
                            className="mt-2 inline-block text-xs font-semibold text-emerald-700 hover:underline"
                        >
                            Lihat foto KTP tersimpan saat ini →
                        </a>
                    )}
                </div>

                <label className="flex items-center gap-2 text-sm text-slate-700">
                    <input
                        type="checkbox"
                        checked={data.is_active}
                        onChange={(e) => setData("is_active", e.target.checked)}
                        className="h-4 w-4 rounded border-slate-300"
                    />
                    Akun penyewa aktif (dapat login ke portal)
                </label>

                <div className="flex justify-end gap-2">
                    <Link
                        href="/admin/penyewa"
                        className="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium"
                    >
                        Batal
                    </Link>
                    <button
                        type="submit"
                        disabled={processing}
                        className="rounded-lg bg-slate-900 px-5 py-2 text-sm font-semibold text-white hover:bg-slate-800 disabled:opacity-50"
                    >
                        {processing ? "Menyimpan..." : "Simpan Penyewa"}
                    </button>
                </div>
            </form>
        </AdminLayout>
    );
}

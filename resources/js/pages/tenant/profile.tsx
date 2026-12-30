import TenantLayout from "@/layouts/tenant-layout";
import { Head, useForm } from "@inertiajs/react";
import type { FormEvent } from "react";

interface Props {
    profile: {
        id: number | null;
        name: string;
        phone: string;
        email: string;
        nik: string;
        address: string;
        occupation: string;
        emergency_contact_name: string;
        emergency_contact_phone: string;
        has_ktp: boolean;
    };
}

export default function TenantProfilePage({ profile }: Props) {
    const { data, setData, post, processing, errors } = useForm<{
        name: string;
        email: string;
        nik: string;
        address: string;
        occupation: string;
        emergency_contact_name: string;
        emergency_contact_phone: string;
        ktp_photo: File | null;
    }>({
        name: profile.name,
        email: profile.email,
        nik: profile.nik,
        address: profile.address,
        occupation: profile.occupation,
        emergency_contact_name: profile.emergency_contact_name,
        emergency_contact_phone: profile.emergency_contact_phone,
        ktp_photo: null,
    });

    const handleSubmit = (event: FormEvent) => {
        event.preventDefault();
        post("/penyewa/profil", { forceFormData: true });
    };

    return (
        <TenantLayout title="Profil & Dokumen KTP">
            <Head title="Profil Saya" />

            <form
                onSubmit={handleSubmit}
                className="space-y-4 rounded-2xl border border-slate-200 bg-white p-4 sm:p-6"
            >
                <div className="rounded-lg bg-slate-100 px-3 py-2 text-xs text-slate-600">
                    Nomor WA Login:{" "}
                    <strong className="text-slate-900">{profile.phone}</strong>{" "}
                    (hubungi pemilik kos bila ingin mengganti nomor).
                </div>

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
                            Email (opsional)
                        </label>
                        <input
                            type="email"
                            value={data.email}
                            onChange={(e) => setData("email", e.target.value)}
                            className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                        />
                    </div>
                    <div>
                        <label className="mb-1 block text-xs font-medium text-slate-700">
                            NIK (16 digit)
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
                        Foto KTP (tersimpan di storage privat)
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
                    {profile.has_ktp && profile.id && (
                        <a
                            href={`/files/ktp/${profile.id}`}
                            target="_blank"
                            rel="noreferrer"
                            className="mt-2 inline-block text-xs font-semibold text-emerald-700 hover:underline"
                        >
                            Lihat KTP saya yang tersimpan →
                        </a>
                    )}
                </div>

                <button
                    type="submit"
                    disabled={processing}
                    className="w-full rounded-lg bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-slate-800 disabled:opacity-50"
                >
                    {processing ? "Menyimpan..." : "Simpan Profil"}
                </button>
            </form>
        </TenantLayout>
    );
}

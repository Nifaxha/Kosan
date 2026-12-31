import TenantLayout from "@/layouts/tenant-layout";
import { Head, Link, useForm } from "@inertiajs/react";
import type { FormEvent } from "react";

interface Option {
    value: string;
    label: string;
}

interface Props {
    activeRoom: { code: string; name: string } | null;
    categoryOptions: Option[];
    priorityOptions: Option[];
}

export default function TenantTicketCreate({
    activeRoom,
    categoryOptions,
    priorityOptions,
}: Props) {
    const { data, setData, post, processing, errors } = useForm<{
        category: string;
        priority: string;
        title: string;
        description: string;
        photos: File[];
    }>({
        category: "plumbing",
        priority: "medium",
        title: "",
        description: "",
        photos: [],
    });

    const handleSubmit = (event: FormEvent) => {
        event.preventDefault();
        post("/penyewa/keluhan", { forceFormData: true });
    };

    return (
        <TenantLayout title="Buat Keluhan Baru">
            <Head title="Buat Keluhan" />

            <Link
                href="/penyewa/keluhan"
                className="mb-4 inline-flex text-sm font-medium text-slate-600 hover:text-slate-900"
            >
                ← Kembali ke daftar keluhan
            </Link>

            <form
                onSubmit={handleSubmit}
                className="space-y-4 rounded-2xl border border-slate-200 bg-white p-5"
            >
                <p className="rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-600">
                    Lokasi laporan:{" "}
                    <strong>
                        {activeRoom
                            ? `${activeRoom.name} (${activeRoom.code})`
                            : "Area Umum"}
                    </strong>
                </p>

                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label className="mb-1 block text-xs font-medium text-slate-700">
                            Kategori
                        </label>
                        <select
                            required
                            value={data.category}
                            onChange={(e) =>
                                setData("category", e.target.value)
                            }
                            className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                        >
                            {categoryOptions.map((opt) => (
                                <option key={opt.value} value={opt.value}>
                                    {opt.label}
                                </option>
                            ))}
                        </select>
                        {errors.category && (
                            <p className="mt-1 text-xs text-rose-600">
                                {errors.category}
                            </p>
                        )}
                    </div>
                    <div>
                        <label className="mb-1 block text-xs font-medium text-slate-700">
                            Tingkat Urgensi
                        </label>
                        <select
                            required
                            value={data.priority}
                            onChange={(e) =>
                                setData("priority", e.target.value)
                            }
                            className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                        >
                            {priorityOptions.map((opt) => (
                                <option key={opt.value} value={opt.value}>
                                    {opt.label}
                                </option>
                            ))}
                        </select>
                        {errors.priority && (
                            <p className="mt-1 text-xs text-rose-600">
                                {errors.priority}
                            </p>
                        )}
                    </div>
                </div>

                <div>
                    <label className="mb-1 block text-xs font-medium text-slate-700">
                        Judul Keluhan
                    </label>
                    <input
                        type="text"
                        required
                        maxLength={150}
                        placeholder="Contoh: Lampu kamar mandi mati"
                        value={data.title}
                        onChange={(e) => setData("title", e.target.value)}
                        className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                    />
                    {errors.title && (
                        <p className="mt-1 text-xs text-rose-600">
                            {errors.title}
                        </p>
                    )}
                </div>

                <div>
                    <label className="mb-1 block text-xs font-medium text-slate-700">
                        Kronologi / Detail Kerusakan
                    </label>
                    <textarea
                        rows={4}
                        required
                        maxLength={2000}
                        placeholder="Jelaskan kondisi kerusakan dan sejak kapan terjadi..."
                        value={data.description}
                        onChange={(e) => setData("description", e.target.value)}
                        className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                    />
                    {errors.description && (
                        <p className="mt-1 text-xs text-rose-600">
                            {errors.description}
                        </p>
                    )}
                </div>

                <div>
                    <label className="mb-1 block text-xs font-medium text-slate-700">
                        Foto Bukti (opsional, maks. 3 foto, JPG/PNG/WebP maks. 3
                        MB/foto)
                    </label>
                    <input
                        type="file"
                        multiple
                        accept="image/jpeg,image/png,image/webp"
                        onChange={(e) => {
                            const list = Array.from(e.target.files ?? []).slice(
                                0,
                                3,
                            );
                            setData("photos", list);
                        }}
                        className="block w-full text-xs text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-900 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white"
                    />
                    {errors.photos && (
                        <p className="mt-1 text-xs text-rose-600">
                            {errors.photos}
                        </p>
                    )}
                </div>

                <div className="flex justify-end gap-2">
                    <Link
                        href="/penyewa/keluhan"
                        className="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium"
                    >
                        Batal
                    </Link>
                    <button
                        type="submit"
                        disabled={processing}
                        className="rounded-lg bg-slate-900 px-5 py-2 text-sm font-semibold text-white hover:bg-slate-800 disabled:opacity-50"
                    >
                        {processing ? "Mengirim..." : "Kirim Keluhan"}
                    </button>
                </div>
            </form>
        </TenantLayout>
    );
}

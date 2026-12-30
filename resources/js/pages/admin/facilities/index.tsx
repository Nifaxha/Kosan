import AdminLayout from "@/layouts/admin-layout";
import { Head, router, useForm } from "@inertiajs/react";
import { type FormEvent, useState } from "react";

interface Facility {
    id: number;
    name: string;
    slug: string;
    icon?: string | null;
    rooms_count: number;
}

export default function AdminFacilitiesIndex({
    facilities,
}: {
    facilities: Facility[];
}) {
    const [editingId, setEditingId] = useState<number | null>(null);
    const { data, setData, post, put, processing, errors, reset } = useForm({
        name: "",
        icon: "",
    });

    const handleSubmit = (event: FormEvent) => {
        event.preventDefault();
        if (editingId) {
            put(`/admin/fasilitas/${editingId}`, {
                onSuccess: () => {
                    setEditingId(null);
                    reset();
                },
            });
            return;
        }

        post("/admin/fasilitas", { onSuccess: () => reset() });
    };

    const startEdit = (facility: Facility) => {
        setEditingId(facility.id);
        setData({ name: facility.name, icon: facility.icon ?? "" });
    };

    return (
        <AdminLayout title="Master Fasilitas">
            <Head title="Master Fasilitas" />

            <form
                onSubmit={handleSubmit}
                className="mb-6 flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-4 sm:flex-row sm:items-end"
            >
                <div className="flex-1">
                    <label className="mb-1 block text-xs font-medium text-slate-700">
                        Nama Fasilitas
                    </label>
                    <input
                        type="text"
                        required
                        value={data.name}
                        onChange={(e) => setData("name", e.target.value)}
                        placeholder="Contoh: Kulkas Mini"
                        className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                    />
                    {errors.name && (
                        <p className="mt-1 text-xs text-rose-600">
                            {errors.name}
                        </p>
                    )}
                </div>
                <div className="sm:w-48">
                    <label className="mb-1 block text-xs font-medium text-slate-700">
                        Kode Ikon (opsional)
                    </label>
                    <input
                        type="text"
                        value={data.icon}
                        onChange={(e) => setData("icon", e.target.value)}
                        placeholder="wifi"
                        className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                    />
                </div>
                <div className="flex gap-2">
                    <button
                        type="submit"
                        disabled={processing}
                        className="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800"
                    >
                        {editingId ? "Simpan" : "Tambah"}
                    </button>
                    {editingId && (
                        <button
                            type="button"
                            onClick={() => {
                                setEditingId(null);
                                reset();
                            }}
                            className="rounded-lg border border-slate-300 px-3 py-2 text-sm"
                        >
                            Batal
                        </button>
                    )}
                </div>
            </form>

            <div className="overflow-x-auto rounded-2xl border border-slate-200 bg-white">
                <table className="w-full text-left text-sm">
                    <thead className="border-b border-slate-200 bg-slate-50 text-xs font-semibold text-slate-600 uppercase">
                        <tr>
                            <th className="px-4 py-3">Nama</th>
                            <th className="px-4 py-3">Slug</th>
                            <th className="px-4 py-3">Dipakai</th>
                            <th className="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody className="divide-y divide-slate-100">
                        {facilities.map((facility) => (
                            <tr key={facility.id}>
                                <td className="px-4 py-3 font-medium text-slate-900">
                                    {facility.name}
                                </td>
                                <td className="px-4 py-3 text-slate-500">
                                    {facility.slug}
                                </td>
                                <td className="px-4 py-3 text-slate-600">
                                    {facility.rooms_count} kamar
                                </td>
                                <td className="space-x-2 px-4 py-3 text-right">
                                    <button
                                        type="button"
                                        onClick={() => startEdit(facility)}
                                        className="text-xs font-semibold text-sky-700 hover:underline"
                                    >
                                        Edit
                                    </button>
                                    <button
                                        type="button"
                                        onClick={() => {
                                            if (
                                                confirm(
                                                    `Hapus fasilitas "${facility.name}"?`,
                                                )
                                            ) {
                                                router.delete(
                                                    `/admin/fasilitas/${facility.id}`,
                                                );
                                            }
                                        }}
                                        className="text-xs font-semibold text-rose-600 hover:underline"
                                    >
                                        Hapus
                                    </button>
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>
        </AdminLayout>
    );
}

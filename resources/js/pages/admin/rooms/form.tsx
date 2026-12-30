import AdminLayout from "@/layouts/admin-layout";
import { Head, Link, router, useForm } from "@inertiajs/react";
import { type FormEvent } from "react";

interface Facility {
    id: number;
    name: string;
}

interface RoomPhoto {
    id: number;
    url: string;
    is_cover: boolean;
}

interface RoomPayload {
    id: number;
    code: string;
    name: string;
    slug: string;
    floor: number;
    dimensions: string;
    size_m2?: string | null;
    monthly_price: number;
    deposit_amount: number;
    status: string;
    description?: string | null;
    is_published: boolean;
    facility_ids: number[];
    photos: RoomPhoto[];
}

interface Props {
    room: RoomPayload | null;
    facilities: Facility[];
    statusOptions: { value: string; label: string }[];
}

export default function AdminRoomForm({
    room,
    facilities,
    statusOptions,
}: Props) {
    const isEdit = room !== null;

    const { data, setData, post, processing, errors } = useForm<{
        _method?: string;
        code: string;
        name: string;
        floor: string;
        dimensions: string;
        size_m2: string;
        monthly_price: string;
        deposit_amount: string;
        status: string;
        description: string;
        is_published: boolean;
        facility_ids: number[];
        photos: File[];
    }>({
        ...(isEdit ? { _method: "put" } : {}),
        code: room?.code ?? "",
        name: room?.name ?? "",
        floor: String(room?.floor ?? 1),
        dimensions: room?.dimensions ?? "3x4 m",
        size_m2: room?.size_m2 ?? "",
        monthly_price: String(room?.monthly_price ?? ""),
        deposit_amount: String(room?.deposit_amount ?? 0),
        status: room?.status ?? "available",
        description: room?.description ?? "",
        is_published: room?.is_published ?? true,
        facility_ids: room?.facility_ids ?? [],
        photos: [],
    });

    const toggleFacility = (id: number) => {
        setData(
            "facility_ids",
            data.facility_ids.includes(id)
                ? data.facility_ids.filter((item) => item !== id)
                : [...data.facility_ids, id],
        );
    };

    const handleSubmit = (event: FormEvent) => {
        event.preventDefault();
        const url = isEdit ? `/admin/kamar/${room.slug}` : "/admin/kamar";
        post(url, { forceFormData: true });
    };

    return (
        <AdminLayout
            title={isEdit ? `Edit Kamar ${room.code}` : "Tambah Kamar Baru"}
        >
            <Head title={isEdit ? "Edit Kamar" : "Tambah Kamar"} />

            <Link
                href="/admin/kamar"
                className="mb-4 inline-flex text-sm font-medium text-slate-600 hover:text-slate-900"
            >
                ← Kembali ke daftar kamar
            </Link>

            <form
                onSubmit={handleSubmit}
                className="space-y-5 rounded-2xl border border-slate-200 bg-white p-5 sm:p-6"
            >
                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <div>
                        <label className="mb-1 block text-xs font-medium text-slate-700">
                            Kode Kamar
                        </label>
                        <input
                            type="text"
                            required
                            value={data.code}
                            onChange={(e) => setData("code", e.target.value)}
                            placeholder="A-101"
                            className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                        />
                        {errors.code && (
                            <p className="mt-1 text-xs text-rose-600">
                                {errors.code}
                            </p>
                        )}
                    </div>
                    <div className="lg:col-span-2">
                        <label className="mb-1 block text-xs font-medium text-slate-700">
                            Nama Kamar
                        </label>
                        <input
                            type="text"
                            required
                            value={data.name}
                            onChange={(e) => setData("name", e.target.value)}
                            placeholder="Kamar AC Nyaman Lantai 1"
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
                            Lantai
                        </label>
                        <input
                            type="number"
                            min={1}
                            required
                            value={data.floor}
                            onChange={(e) => setData("floor", e.target.value)}
                            className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                        />
                    </div>
                    <div>
                        <label className="mb-1 block text-xs font-medium text-slate-700">
                            Ukuran (mis. 3x4 m)
                        </label>
                        <input
                            type="text"
                            required
                            value={data.dimensions}
                            onChange={(e) =>
                                setData("dimensions", e.target.value)
                            }
                            className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                        />
                    </div>
                    <div>
                        <label className="mb-1 block text-xs font-medium text-slate-700">
                            Luas (m², opsional)
                        </label>
                        <input
                            type="number"
                            step="0.5"
                            min={1}
                            value={data.size_m2}
                            onChange={(e) => setData("size_m2", e.target.value)}
                            className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                        />
                    </div>
                    <div>
                        <label className="mb-1 block text-xs font-medium text-slate-700">
                            Harga / Bulan (Rp)
                        </label>
                        <input
                            type="number"
                            min={50000}
                            step={50000}
                            required
                            value={data.monthly_price}
                            onChange={(e) =>
                                setData("monthly_price", e.target.value)
                            }
                            className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                        />
                        {errors.monthly_price && (
                            <p className="mt-1 text-xs text-rose-600">
                                {errors.monthly_price}
                            </p>
                        )}
                    </div>
                    <div>
                        <label className="mb-1 block text-xs font-medium text-slate-700">
                            Deposit Awal (Rp)
                        </label>
                        <input
                            type="number"
                            min={0}
                            step={50000}
                            value={data.deposit_amount}
                            onChange={(e) =>
                                setData("deposit_amount", e.target.value)
                            }
                            className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                        />
                    </div>
                    <div>
                        <label className="mb-1 block text-xs font-medium text-slate-700">
                            Status Kamar
                        </label>
                        <select
                            value={data.status}
                            onChange={(e) => setData("status", e.target.value)}
                            className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                        >
                            {statusOptions.map((opt) => (
                                <option key={opt.value} value={opt.value}>
                                    {opt.label}
                                </option>
                            ))}
                        </select>
                    </div>
                </div>

                <div>
                    <label className="mb-1 block text-xs font-medium text-slate-700">
                        Deskripsi
                    </label>
                    <textarea
                        rows={3}
                        value={data.description}
                        onChange={(e) => setData("description", e.target.value)}
                        className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                    />
                </div>

                <div>
                    <p className="mb-2 text-xs font-medium text-slate-700">
                        Fasilitas
                    </p>
                    <div className="flex flex-wrap gap-2">
                        {facilities.map((facility) => {
                            const checked = data.facility_ids.includes(
                                facility.id,
                            );
                            return (
                                <button
                                    key={facility.id}
                                    type="button"
                                    onClick={() => toggleFacility(facility.id)}
                                    className={`rounded-full border px-3 py-1 text-xs font-medium transition ${
                                        checked
                                            ? "border-slate-900 bg-slate-900 text-white"
                                            : "border-slate-300 bg-white text-slate-700"
                                    }`}
                                >
                                    {facility.name}
                                </button>
                            );
                        })}
                    </div>
                </div>

                <div>
                    <label className="mb-1 block text-xs font-medium text-slate-700">
                        Unggah Foto Kamar (bisa pilih banyak, maks. 5 MB/foto)
                    </label>
                    <input
                        type="file"
                        multiple
                        accept="image/jpeg,image/png,image/webp"
                        onChange={(e) =>
                            setData(
                                "photos",
                                e.target.files
                                    ? Array.from(e.target.files)
                                    : [],
                            )
                        }
                        className="block w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-900 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-white"
                    />
                    {errors.photos && (
                        <p className="mt-1 text-xs text-rose-600">
                            {errors.photos}
                        </p>
                    )}
                </div>

                {isEdit && room.photos.length > 0 && (
                    <div>
                        <p className="mb-2 text-xs font-medium text-slate-700">
                            Foto Tersimpan ({room.photos.length})
                        </p>
                        <div className="grid grid-cols-2 gap-3 sm:grid-cols-4">
                            {room.photos.map((photo) => (
                                <div
                                    key={photo.id}
                                    className="overflow-hidden rounded-xl border border-slate-200"
                                >
                                    <img
                                        src={photo.url}
                                        alt=""
                                        className="aspect-4/3 w-full object-cover"
                                    />
                                    <div className="flex items-center justify-between gap-2 p-2 text-xs">
                                        {photo.is_cover ? (
                                            <span className="font-semibold text-emerald-700">
                                                Sampul
                                            </span>
                                        ) : (
                                            <button
                                                type="button"
                                                onClick={() =>
                                                    router.patch(
                                                        `/admin/kamar/${room.slug}/foto/${photo.id}/sampul`,
                                                    )
                                                }
                                                className="font-medium text-sky-700 hover:underline"
                                            >
                                                Jadikan Sampul
                                            </button>
                                        )}
                                        <button
                                            type="button"
                                            onClick={() => {
                                                if (
                                                    confirm("Hapus foto ini?")
                                                ) {
                                                    router.delete(
                                                        `/admin/kamar/${room.slug}/foto/${photo.id}`,
                                                    );
                                                }
                                            }}
                                            className="font-medium text-rose-600 hover:underline"
                                        >
                                            Hapus
                                        </button>
                                    </div>
                                </div>
                            ))}
                        </div>
                    </div>
                )}

                <label className="flex items-center gap-2 text-sm text-slate-700">
                    <input
                        type="checkbox"
                        checked={data.is_published}
                        onChange={(e) =>
                            setData("is_published", e.target.checked)
                        }
                        className="h-4 w-4 rounded border-slate-300"
                    />
                    Tampilkan kamar di halaman publik
                </label>

                <div className="flex justify-end gap-2 pt-2">
                    <Link
                        href="/admin/kamar"
                        className="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700"
                    >
                        Batal
                    </Link>
                    <button
                        type="submit"
                        disabled={processing}
                        className="rounded-lg bg-slate-900 px-5 py-2 text-sm font-semibold text-white hover:bg-slate-800 disabled:opacity-50"
                    >
                        {processing ? "Menyimpan..." : "Simpan Kamar"}
                    </button>
                </div>
            </form>
        </AdminLayout>
    );
}

import { RoomStatusBadge } from "@/components/kos/status-badge";
import AdminLayout from "@/layouts/admin-layout";
import { formatRupiah } from "@/lib/format";
import { Head, Link, router } from "@inertiajs/react";

interface RoomItem {
    id: number;
    code: string;
    name: string;
    slug: string;
    floor: number;
    dimensions: string;
    monthly_price: number;
    status: string;
    status_label: string;
    is_published: boolean;
    active_surveys_count: number;
    cover_photo?: { url: string } | null;
}

interface Props {
    rooms: RoomItem[];
    statusOptions: { value: string; label: string }[];
}

export default function AdminRoomsIndex({ rooms, statusOptions }: Props) {
    const handleStatusChange = (room: RoomItem, nextStatus: string) => {
        if (nextStatus === room.status) return;

        if (nextStatus === "occupied" && room.active_surveys_count > 0) {
            const ok = confirm(
                `Kamar ${room.code} memiliki ${room.active_surveys_count} jadwal survei aktif.\n\nMengubah status menjadi Terisi akan membatalkan seluruh survei tersebut secara otomatis dan mengirim WA rekomendasi kamar kosong lainnya. Lanjutkan?`,
            );
            if (!ok) return;
        }

        router.patch(
            `/admin/kamar/${room.slug}/status`,
            { status: nextStatus },
            { preserveScroll: true },
        );
    };

    return (
        <AdminLayout title="Kelola Kamar">
            <Head title="Kelola Kamar" />

            <div className="mb-5 flex justify-end">
                <Link
                    href="/admin/kamar/create"
                    className="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800"
                >
                    + Tambah Kamar
                </Link>
            </div>

            <div className="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
                {rooms.map((room) => (
                    <div
                        key={room.id}
                        className="flex flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs"
                    >
                        <div className="relative aspect-16/9 bg-slate-100">
                            {room.cover_photo ? (
                                <img
                                    src={room.cover_photo.url}
                                    alt={room.name}
                                    className="h-full w-full object-cover"
                                />
                            ) : (
                                <div className="flex h-full items-center justify-center text-xs text-slate-400">
                                    Belum ada foto
                                </div>
                            )}
                            <div className="absolute top-2.5 left-2.5 flex gap-1.5">
                                <RoomStatusBadge
                                    status={room.status}
                                    label={room.status_label}
                                />
                                {!room.is_published && (
                                    <span className="rounded-full bg-slate-800/80 px-2 py-0.5 text-xs font-medium text-white">
                                        Tersembunyi
                                    </span>
                                )}
                            </div>
                        </div>

                        <div className="flex flex-1 flex-col p-4">
                            <p className="text-xs text-slate-500">
                                {room.code} · Lantai {room.floor} ·{" "}
                                {room.dimensions}
                            </p>
                            <h2 className="mt-0.5 font-bold text-slate-900">
                                {room.name}
                            </h2>
                            <p className="mt-1 text-base font-bold text-emerald-700">
                                {formatRupiah(room.monthly_price)}
                                <span className="text-xs font-normal text-slate-500">
                                    {" "}
                                    / bln
                                </span>
                            </p>

                            {room.active_surveys_count > 0 && (
                                <p className="mt-2 text-xs font-medium text-amber-700">
                                    {room.active_surveys_count} jadwal survei
                                    aktif
                                </p>
                            )}

                            <div className="mt-4">
                                <label className="mb-1 block text-[11px] font-medium text-slate-500">
                                    Ubah Status Cepat
                                </label>
                                <select
                                    value={room.status}
                                    onChange={(e) =>
                                        handleStatusChange(room, e.target.value)
                                    }
                                    className="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs font-medium"
                                >
                                    {statusOptions.map((opt) => (
                                        <option
                                            key={opt.value}
                                            value={opt.value}
                                        >
                                            {opt.label}
                                        </option>
                                    ))}
                                </select>
                            </div>

                            <div className="mt-4 flex gap-2 border-t border-slate-100 pt-3">
                                <Link
                                    href={`/admin/kamar/${room.slug}/edit`}
                                    className="flex-1 rounded-lg border border-slate-300 px-3 py-1.5 text-center text-xs font-semibold text-slate-700 hover:bg-slate-100"
                                >
                                    Edit & Foto
                                </Link>
                                <button
                                    type="button"
                                    onClick={() => {
                                        if (
                                            confirm(
                                                `Hapus kamar "${room.name}"?`,
                                            )
                                        ) {
                                            router.delete(
                                                `/admin/kamar/${room.slug}`,
                                            );
                                        }
                                    }}
                                    className="rounded-lg border border-rose-200 px-3 py-1.5 text-xs font-semibold text-rose-600 hover:bg-rose-50"
                                >
                                    Hapus
                                </button>
                            </div>
                        </div>
                    </div>
                ))}
            </div>
        </AdminLayout>
    );
}

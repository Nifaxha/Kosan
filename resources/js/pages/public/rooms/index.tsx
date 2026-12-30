import { RoomStatusBadge } from "@/components/kos/status-badge";
import PublicLayout from "@/layouts/public-layout";
import { formatRupiah } from "@/lib/format";
import { Head, Link, router } from "@inertiajs/react";
import { type FormEvent, useState } from "react";

interface Facility {
    id: number;
    name: string;
    slug: string;
}

interface RoomCardItem {
    id: number;
    code: string;
    name: string;
    slug: string;
    floor: number;
    dimensions: string;
    monthly_price: number;
    status: string;
    status_label: string;
    cover_photo?: { url: string } | null;
    facilities: Facility[];
}

interface Props {
    rooms: {
        data: RoomCardItem[];
        links: { url: string | null; label: string; active: boolean }[];
    };
    facilities: Facility[];
    filters: {
        min_price: string;
        max_price: string;
        status: string;
        facilities: string[];
    };
    stats: {
        available: number;
        booked: number;
        total: number;
    };
}

export default function PublicRoomsIndex({
    rooms,
    facilities,
    filters,
    stats,
}: Props) {
    const [minPrice, setMinPrice] = useState(filters.min_price);
    const [maxPrice, setMaxPrice] = useState(filters.max_price);
    const [status, setStatus] = useState(filters.status);
    const [selectedFacilities, setSelectedFacilities] = useState<string[]>(
        filters.facilities,
    );

    const toggleFacility = (slug: string) => {
        setSelectedFacilities((prev) =>
            prev.includes(slug)
                ? prev.filter((item) => item !== slug)
                : [...prev, slug],
        );
    };

    const applyFilters = (event: FormEvent) => {
        event.preventDefault();
        router.get(
            "/",
            {
                min_price: minPrice || undefined,
                max_price: maxPrice || undefined,
                status: status || undefined,
                facilities:
                    selectedFacilities.length > 0
                        ? selectedFacilities
                        : undefined,
            },
            { preserveState: true, replace: true },
        );
    };

    const resetFilters = () => {
        setMinPrice("");
        setMaxPrice("");
        setStatus("");
        setSelectedFacilities([]);
        router.get("/", {}, { replace: true });
    };

    return (
        <PublicLayout>
            <Head title="Cari Kamar Kos" />

            <section className="mb-6 rounded-2xl bg-slate-900 p-6 text-white sm:p-8">
                <h1 className="text-2xl font-bold tracking-tight sm:text-3xl">
                    Temukan Kamar Kos Siap Huni
                </h1>
                <p className="mt-2 max-w-2xl text-sm text-slate-300">
                    Lihat ketersediaan kamar secara langsung, bandingkan harga &
                    fasilitas, lalu jadwalkan survei tanpa perlu login.
                </p>
                <div className="mt-4 flex flex-wrap gap-3 text-xs font-medium">
                    <span className="rounded-full bg-emerald-500/20 px-3 py-1 text-emerald-200">
                        {stats.available} Kosong
                    </span>
                    <span className="rounded-full bg-amber-500/20 px-3 py-1 text-amber-200">
                        {stats.booked} Dipesan
                    </span>
                    <span className="rounded-full bg-white/10 px-3 py-1 text-slate-200">
                        {stats.total} Total Unit
                    </span>
                </div>
            </section>

            <form
                onSubmit={applyFilters}
                className="mb-6 space-y-4 rounded-2xl border border-slate-200 bg-white p-4 shadow-xs sm:p-5"
            >
                <div className="grid grid-cols-1 gap-3 sm:grid-cols-3">
                    <div>
                        <label className="mb-1 block text-xs font-medium text-slate-600">
                            Harga Minimum (Rp)
                        </label>
                        <input
                            type="number"
                            min={0}
                            step={50000}
                            placeholder="Contoh: 700000"
                            value={minPrice}
                            onChange={(e) => setMinPrice(e.target.value)}
                            className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none"
                        />
                    </div>
                    <div>
                        <label className="mb-1 block text-xs font-medium text-slate-600">
                            Harga Maksimum (Rp)
                        </label>
                        <input
                            type="number"
                            min={0}
                            step={50000}
                            placeholder="Contoh: 1500000"
                            value={maxPrice}
                            onChange={(e) => setMaxPrice(e.target.value)}
                            className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none"
                        />
                    </div>
                    <div>
                        <label className="mb-1 block text-xs font-medium text-slate-600">
                            Status Kamar
                        </label>
                        <select
                            value={status}
                            onChange={(e) => setStatus(e.target.value)}
                            className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none"
                        >
                            <option value="">Semua Status</option>
                            <option value="available">Kosong</option>
                            <option value="booked">Dipesan</option>
                            <option value="occupied">Terisi</option>
                        </select>
                    </div>
                </div>

                {facilities.length > 0 && (
                    <div>
                        <p className="mb-2 text-xs font-medium text-slate-600">
                            Filter Fasilitas
                        </p>
                        <div className="flex flex-wrap gap-2">
                            {facilities.map((facility) => {
                                const active = selectedFacilities.includes(
                                    facility.slug,
                                );
                                return (
                                    <button
                                        key={facility.id}
                                        type="button"
                                        onClick={() =>
                                            toggleFacility(facility.slug)
                                        }
                                        className={`rounded-full border px-3 py-1 text-xs font-medium transition ${
                                            active
                                                ? "border-slate-900 bg-slate-900 text-white"
                                                : "border-slate-300 bg-white text-slate-700 hover:bg-slate-100"
                                        }`}
                                    >
                                        {facility.name}
                                    </button>
                                );
                            })}
                        </div>
                    </div>
                )}

                <div className="flex flex-wrap gap-2 pt-1">
                    <button
                        type="submit"
                        className="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800"
                    >
                        Terapkan Filter
                    </button>
                    <button
                        type="button"
                        onClick={resetFilters}
                        className="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100"
                    >
                        Reset
                    </button>
                </div>
            </form>

            {rooms.data.length === 0 ? (
                <div className="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center text-sm text-slate-500">
                    Tidak ada kamar yang cocok dengan filter tersebut.
                </div>
            ) : (
                <div className="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    {rooms.data.map((room) => (
                        <article
                            key={room.id}
                            className="flex flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs transition hover:shadow-md"
                        >
                            <Link
                                href={`/kamar/${room.slug}`}
                                className="relative block aspect-4/3 bg-slate-200"
                            >
                                {room.cover_photo ? (
                                    <img
                                        src={room.cover_photo.url}
                                        alt={room.name}
                                        className="h-full w-full object-cover"
                                    />
                                ) : (
                                    <div className="flex h-full w-full items-center justify-center bg-slate-100 text-xs font-medium text-slate-400">
                                        Foto {room.code} belum tersedia
                                    </div>
                                )}
                                <div className="absolute top-3 left-3">
                                    <RoomStatusBadge
                                        status={room.status}
                                        label={room.status_label}
                                    />
                                </div>
                            </Link>

                            <div className="flex flex-1 flex-col p-4">
                                <p className="text-xs font-medium text-slate-500">
                                    Kode {room.code} · Lantai {room.floor} ·{" "}
                                    {room.dimensions}
                                </p>
                                <h2 className="mt-1 text-base font-bold text-slate-900">
                                    {room.name}
                                </h2>
                                <p className="mt-1 text-lg font-bold text-emerald-700">
                                    {formatRupiah(room.monthly_price)}
                                    <span className="text-xs font-normal text-slate-500">
                                        {" "}
                                        / bulan
                                    </span>
                                </p>

                                <div className="mt-3 flex flex-wrap gap-1.5">
                                    {room.facilities.slice(0, 4).map((f) => (
                                        <span
                                            key={f.id}
                                            className="rounded-md bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-600"
                                        >
                                            {f.name}
                                        </span>
                                    ))}
                                    {room.facilities.length > 4 && (
                                        <span className="rounded-md bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-500">
                                            +{room.facilities.length - 4}
                                        </span>
                                    )}
                                </div>

                                <div className="mt-auto pt-4">
                                    <Link
                                        href={`/kamar/${room.slug}`}
                                        className="block w-full rounded-lg bg-slate-900 px-4 py-2 text-center text-sm font-semibold text-white hover:bg-slate-800"
                                    >
                                        {room.status === "occupied"
                                            ? "Lihat Detail Kamar"
                                            : "Detail & Booking Survei"}
                                    </Link>
                                </div>
                            </div>
                        </article>
                    ))}
                </div>
            )}
        </PublicLayout>
    );
}

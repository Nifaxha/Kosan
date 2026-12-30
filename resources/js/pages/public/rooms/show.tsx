import { RoomStatusBadge } from "@/components/kos/status-badge";
import PublicLayout from "@/layouts/public-layout";
import { formatRupiah } from "@/lib/format";
import { Head, Link, useForm } from "@inertiajs/react";
import { type FormEvent, useEffect, useState } from "react";

interface RoomPhoto {
    id: number;
    url: string;
    caption?: string | null;
}

interface Facility {
    id: number;
    name: string;
}

interface RoomDetail {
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
    status_label: string;
    description?: string | null;
    photos: RoomPhoto[];
    facilities: Facility[];
}

interface SlotItem {
    time: string;
    available: boolean;
    reason: string | null;
}

interface Availability {
    date: string;
    room_allows_survey: boolean;
    day_locked: boolean;
    lock_reason: string | null;
    slots: SlotItem[];
}

interface AlternativeRoom {
    id: number;
    name: string;
    code: string;
    slug: string;
    monthly_price: number;
    cover_photo?: { url: string } | null;
}

interface Props {
    room: RoomDetail;
    initialDate: string;
    initialAvailability: Availability;
    alternatives: AlternativeRoom[];
}

export default function PublicRoomShow({
    room,
    initialDate,
    initialAvailability,
    alternatives,
}: Props) {
    const [activePhotoIndex, setActivePhotoIndex] = useState(0);
    const [availability, setAvailability] =
        useState<Availability>(initialAvailability);
    const [loadingSlots, setLoadingSlots] = useState(false);

    const { data, setData, post, processing, errors } = useForm({
        visitor_name: "",
        visitor_phone: "",
        scheduled_date: initialDate,
        scheduled_time: "",
        notes: "",
    });

    useEffect(() => {
        if (data.scheduled_date === initialDate) {
            setAvailability(initialAvailability);
            return;
        }

        let cancelled = false;
        setLoadingSlots(true);

        fetch(
            `/kamar/${room.slug}/slot?date=${encodeURIComponent(data.scheduled_date)}`,
        )
            .then((res) => res.json())
            .then((json: Availability) => {
                if (!cancelled) {
                    setAvailability(json);
                    setData("scheduled_time", "");
                }
            })
            .finally(() => {
                if (!cancelled) setLoadingSlots(false);
            });

        return () => {
            cancelled = true;
        };
    }, [
        data.scheduled_date,
        initialAvailability,
        initialDate,
        room.slug,
        setData,
    ]);

    const handleSubmit = (event: FormEvent) => {
        event.preventDefault();
        post(`/kamar/${room.slug}/survei`);
    };

    const activePhoto = room.photos[activePhotoIndex];

    return (
        <PublicLayout>
            <Head title={`${room.name} (${room.code})`} />

            <Link
                href="/"
                className="mb-4 inline-flex text-sm font-medium text-slate-600 hover:text-slate-900"
            >
                ← Kembali ke daftar kamar
            </Link>

            <div className="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <div className="space-y-5 lg:col-span-2">
                    <div className="overflow-hidden rounded-2xl border border-slate-200 bg-white">
                        <div className="aspect-16/10 bg-slate-100">
                            {activePhoto ? (
                                <img
                                    src={activePhoto.url}
                                    alt={activePhoto.caption ?? room.name}
                                    className="h-full w-full object-cover"
                                />
                            ) : (
                                <div className="flex h-full w-full items-center justify-center text-sm text-slate-400">
                                    Belum ada foto untuk kamar ini
                                </div>
                            )}
                        </div>
                        {room.photos.length > 1 && (
                            <div className="flex gap-2 overflow-x-auto p-3">
                                {room.photos.map((photo, index) => (
                                    <button
                                        key={photo.id}
                                        type="button"
                                        onClick={() =>
                                            setActivePhotoIndex(index)
                                        }
                                        className={`h-16 w-20 shrink-0 overflow-hidden rounded-lg border-2 ${
                                            index === activePhotoIndex
                                                ? "border-slate-900"
                                                : "border-transparent opacity-70 hover:opacity-100"
                                        }`}
                                    >
                                        <img
                                            src={photo.url}
                                            alt=""
                                            className="h-full w-full object-cover"
                                        />
                                    </button>
                                ))}
                            </div>
                        )}
                    </div>

                    <div className="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6">
                        <div className="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <p className="text-xs font-medium text-slate-500">
                                    Kode {room.code} · Lantai {room.floor} ·{" "}
                                    {room.dimensions}
                                    {room.size_m2
                                        ? ` (${room.size_m2} m²)`
                                        : ""}
                                </p>
                                <h1 className="mt-1 text-2xl font-bold text-slate-900">
                                    {room.name}
                                </h1>
                            </div>
                            <RoomStatusBadge
                                status={room.status}
                                label={room.status_label}
                            />
                        </div>

                        <div className="mt-4 flex flex-wrap items-baseline gap-4 border-y border-slate-100 py-4">
                            <div>
                                <p className="text-xs text-slate-500">
                                    Harga Sewa
                                </p>
                                <p className="text-2xl font-bold text-emerald-700">
                                    {formatRupiah(room.monthly_price)}
                                    <span className="text-sm font-normal text-slate-500">
                                        {" "}
                                        / bulan
                                    </span>
                                </p>
                            </div>
                            {room.deposit_amount > 0 && (
                                <div>
                                    <p className="text-xs text-slate-500">
                                        Deposit Awal
                                    </p>
                                    <p className="text-base font-semibold text-slate-800">
                                        {formatRupiah(room.deposit_amount)}
                                    </p>
                                </div>
                            )}
                        </div>

                        {room.description && (
                            <div className="mt-4">
                                <h2 className="text-sm font-semibold text-slate-900">
                                    Deskripsi
                                </h2>
                                <p className="mt-1.5 text-sm leading-relaxed whitespace-pre-line text-slate-600">
                                    {room.description}
                                </p>
                            </div>
                        )}

                        <div className="mt-5">
                            <h2 className="text-sm font-semibold text-slate-900">
                                Fasilitas
                            </h2>
                            <div className="mt-2 flex flex-wrap gap-2">
                                {room.facilities.map((facility) => (
                                    <span
                                        key={facility.id}
                                        className="rounded-lg bg-slate-100 px-3 py-1.5 text-xs font-medium text-slate-700"
                                    >
                                        {facility.name}
                                    </span>
                                ))}
                            </div>
                        </div>
                    </div>
                </div>

                <div>
                    <div className="sticky top-24 rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
                        <h2 className="text-lg font-bold text-slate-900">
                            Booking Survei
                        </h2>
                        <p className="mt-1 text-xs text-slate-500">
                            Pilih tanggal & jam survei. Bila sudah ada survei
                            disetujui pada hari tersebut, Anda tetap bisa
                            memilih hari lain.
                        </p>

                        {!availability.room_allows_survey ? (
                            <div className="mt-4 space-y-4">
                                <div className="rounded-xl border border-rose-200 bg-rose-50 p-3.5 text-sm text-rose-800">
                                    {availability.lock_reason}
                                </div>
                                {alternatives.length > 0 && (
                                    <div>
                                        <p className="mb-2 text-xs font-semibold text-slate-700">
                                            Kamar Kosong Lainnya:
                                        </p>
                                        <div className="space-y-2">
                                            {alternatives.map((alt) => (
                                                <Link
                                                    key={alt.id}
                                                    href={`/kamar/${alt.slug}`}
                                                    className="block rounded-xl border border-slate-200 p-3 transition hover:border-slate-400"
                                                >
                                                    <p className="text-sm font-semibold text-slate-900">
                                                        {alt.name} ({alt.code})
                                                    </p>
                                                    <p className="text-xs font-medium text-emerald-700">
                                                        {formatRupiah(
                                                            alt.monthly_price,
                                                        )}{" "}
                                                        / bulan
                                                    </p>
                                                </Link>
                                            ))}
                                        </div>
                                    </div>
                                )}
                            </div>
                        ) : (
                            <form
                                onSubmit={handleSubmit}
                                className="mt-4 space-y-3.5"
                            >
                                <div>
                                    <label className="mb-1 block text-xs font-medium text-slate-700">
                                        Nama Lengkap
                                    </label>
                                    <input
                                        type="text"
                                        required
                                        value={data.visitor_name}
                                        onChange={(e) =>
                                            setData(
                                                "visitor_name",
                                                e.target.value,
                                            )
                                        }
                                        placeholder="Nama Anda"
                                        className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none"
                                    />
                                    {errors.visitor_name && (
                                        <p className="mt-1 text-xs text-rose-600">
                                            {errors.visitor_name}
                                        </p>
                                    )}
                                </div>

                                <div>
                                    <label className="mb-1 block text-xs font-medium text-slate-700">
                                        Nomor WhatsApp
                                    </label>
                                    <input
                                        type="tel"
                                        inputMode="tel"
                                        required
                                        value={data.visitor_phone}
                                        onChange={(e) =>
                                            setData(
                                                "visitor_phone",
                                                e.target.value,
                                            )
                                        }
                                        placeholder="0812xxxxxxxx"
                                        className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none"
                                    />
                                    {errors.visitor_phone && (
                                        <p className="mt-1 text-xs text-rose-600">
                                            {errors.visitor_phone}
                                        </p>
                                    )}
                                </div>

                                <div>
                                    <label className="mb-1 block text-xs font-medium text-slate-700">
                                        Tanggal Survei
                                    </label>
                                    <input
                                        type="date"
                                        min={initialDate}
                                        required
                                        value={data.scheduled_date}
                                        onChange={(e) =>
                                            setData(
                                                "scheduled_date",
                                                e.target.value,
                                            )
                                        }
                                        className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none"
                                    />
                                    {errors.scheduled_date && (
                                        <p className="mt-1 text-xs text-rose-600">
                                            {errors.scheduled_date}
                                        </p>
                                    )}
                                </div>

                                <div>
                                    <label className="mb-1.5 block text-xs font-medium text-slate-700">
                                        Pilih Jam (WIB)
                                    </label>
                                    {loadingSlots ? (
                                        <p className="text-xs text-slate-500">
                                            Memeriksa ketersediaan jadwal...
                                        </p>
                                    ) : availability.day_locked ? (
                                        <div className="rounded-lg border border-amber-200 bg-amber-50 p-3 text-xs text-amber-800">
                                            {availability.lock_reason}
                                        </div>
                                    ) : (
                                        <div className="grid grid-cols-3 gap-2">
                                            {availability.slots.map((slot) => (
                                                <button
                                                    key={slot.time}
                                                    type="button"
                                                    disabled={!slot.available}
                                                    onClick={() =>
                                                        setData(
                                                            "scheduled_time",
                                                            slot.time,
                                                        )
                                                    }
                                                    title={slot.reason ?? ""}
                                                    className={`rounded-lg border px-2 py-2 text-xs font-semibold transition ${
                                                        !slot.available
                                                            ? "cursor-not-allowed border-slate-200 bg-slate-100 text-slate-400 line-through"
                                                            : data.scheduled_time ===
                                                                slot.time
                                                              ? "border-slate-900 bg-slate-900 text-white"
                                                              : "border-slate-300 bg-white text-slate-700 hover:border-slate-900"
                                                    }`}
                                                >
                                                    {slot.time}
                                                </button>
                                            ))}
                                        </div>
                                    )}
                                    {errors.scheduled_time && (
                                        <p className="mt-1 text-xs text-rose-600">
                                            {errors.scheduled_time}
                                        </p>
                                    )}
                                </div>

                                <div>
                                    <label className="mb-1 block text-xs font-medium text-slate-700">
                                        Catatan (opsional)
                                    </label>
                                    <textarea
                                        rows={2}
                                        value={data.notes}
                                        onChange={(e) =>
                                            setData("notes", e.target.value)
                                        }
                                        placeholder="Contoh: Datang bersama orang tua"
                                        className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none"
                                    />
                                </div>

                                <button
                                    type="submit"
                                    disabled={
                                        processing ||
                                        availability.day_locked ||
                                        !data.scheduled_time
                                    }
                                    className="w-full rounded-lg bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-800 disabled:cursor-not-allowed disabled:opacity-50"
                                >
                                    {processing
                                        ? "Mengirim..."
                                        : "Ajukan Jadwal Survei"}
                                </button>
                            </form>
                        )}
                    </div>
                </div>
            </div>
        </PublicLayout>
    );
}

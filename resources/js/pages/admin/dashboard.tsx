import AdminLayout from "@/layouts/admin-layout";
import { Head, Link } from "@inertiajs/react";

interface Props {
    summary: {
        total_rooms: number;
        available_rooms: number;
        booked_rooms: number;
        occupied_rooms: number;
        pending_surveys: number;
        active_tenants: number;
        pending_contracts: number;
        expiring_contracts: number;
    };
}

export default function AdminDashboard({ summary }: Props) {
    const cards = [
        {
            label: "Total Kamar",
            value: summary.total_rooms,
            color: "text-slate-900",
        },
        {
            label: "Kosong",
            value: summary.available_rooms,
            color: "text-emerald-700",
        },
        {
            label: "Dipesan",
            value: summary.booked_rooms,
            color: "text-amber-700",
        },
        {
            label: "Terisi",
            value: summary.occupied_rooms,
            color: "text-rose-700",
        },
        {
            label: "Survei Menunggu",
            value: summary.pending_surveys,
            color: "text-sky-700",
        },
        {
            label: "Penyewa Aktif",
            value: summary.active_tenants,
            color: "text-slate-900",
        },
        {
            label: "Menunggu TTD",
            value: summary.pending_contracts,
            color: "text-amber-700",
        },
        {
            label: "Habis ≤ 30 Hari",
            value: summary.expiring_contracts,
            color: "text-rose-700",
        },
    ];

    return (
        <AdminLayout title="Ringkasan Kos">
            <Head title="Dashboard Admin" />

            <div className="grid grid-cols-2 gap-4 sm:grid-cols-4">
                {cards.map((card) => (
                    <div
                        key={card.label}
                        className="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs"
                    >
                        <p className="text-xs font-medium text-slate-500">
                            {card.label}
                        </p>
                        <p className={`mt-1 text-2xl font-bold ${card.color}`}>
                            {card.value}
                        </p>
                    </div>
                ))}
            </div>

            <div className="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <Link
                    href="/admin/kamar"
                    className="rounded-2xl border border-slate-200 bg-white p-5 transition hover:border-slate-400"
                >
                    <h2 className="font-bold text-slate-900">Kelola Kamar</h2>
                    <p className="mt-1 text-sm text-slate-600">
                        Unit kamar, foto, fasilitas, dan status.
                    </p>
                </Link>
                <Link
                    href="/admin/survei"
                    className="rounded-2xl border border-slate-200 bg-white p-5 transition hover:border-slate-400"
                >
                    <h2 className="font-bold text-slate-900">Booking Survei</h2>
                    <p className="mt-1 text-sm text-slate-600">
                        Setujui, tolak, atau jadwalkan ulang survei.
                    </p>
                </Link>
                <Link
                    href="/admin/penyewa"
                    className="rounded-2xl border border-slate-200 bg-white p-5 transition hover:border-slate-400"
                >
                    <h2 className="font-bold text-slate-900">Data Penyewa</h2>
                    <p className="mt-1 text-sm text-slate-600">
                        Akun login WA penyewa &amp; foto KTP privat.
                    </p>
                </Link>
                <Link
                    href="/admin/kontrak"
                    className="rounded-2xl border border-slate-200 bg-white p-5 transition hover:border-slate-400"
                >
                    <h2 className="font-bold text-slate-900">Kontrak Sewa</h2>
                    <p className="mt-1 text-sm text-slate-600">
                        Buat kontrak otomatis, pantau TTD &amp; PDF final.
                    </p>
                </Link>
            </div>
        </AdminLayout>
    );
}

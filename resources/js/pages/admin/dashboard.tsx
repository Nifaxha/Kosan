import AdminLayout from "@/layouts/admin-layout";
import { formatRupiah } from "@/lib/format";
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
        unpaid_invoices: number;
        overdue_invoices: number;
        paid_this_month: number;
        open_tickets: number;
    };
}

export default function AdminDashboard({ summary }: Props) {
    const cards = [
        {
            label: "Total Kamar",
            value: String(summary.total_rooms),
            color: "text-slate-900",
        },
        {
            label: "Kosong",
            value: String(summary.available_rooms),
            color: "text-emerald-700",
        },
        {
            label: "Dipesan",
            value: String(summary.booked_rooms),
            color: "text-amber-700",
        },
        {
            label: "Terisi",
            value: String(summary.occupied_rooms),
            color: "text-rose-700",
        },
        {
            label: "Survei Menunggu",
            value: String(summary.pending_surveys),
            color: "text-sky-700",
        },
        {
            label: "Tagihan Belum Lunas",
            value: String(summary.unpaid_invoices),
            color: "text-amber-700",
        },
        {
            label: "Tagihan Terlambat",
            value: String(summary.overdue_invoices),
            color: "text-rose-700",
        },
        {
            label: "Pemasukan Bulan Ini",
            value: formatRupiah(summary.paid_this_month),
            color: "text-emerald-700",
        },

        {
            label: "Keluhan Aktif",
            value: String(summary.open_tickets),
            color: "text-orange-700",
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
                        <p
                            className={`mt-1 text-xl font-bold sm:text-2xl ${card.color}`}
                        >
                            {card.value}
                        </p>
                    </div>
                ))}
            </div>

            <div className="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <Link
                    href="/admin/tagihan"
                    className="rounded-2xl border border-slate-200 bg-white p-5 transition hover:border-slate-400"
                >
                    <h2 className="font-bold text-slate-900">
                        Tagihan &amp; Pembayaran
                    </h2>
                    <p className="mt-1 text-sm text-slate-600">
                        Generate bulanan, QRIS, catat tunai &amp; kuitansi.
                    </p>
                </Link>
                <Link
                    href="/admin/kontrak"
                    className="rounded-2xl border border-slate-200 bg-white p-5 transition hover:border-slate-400"
                >
                    <h2 className="font-bold text-slate-900">Kontrak Sewa</h2>
                    <p className="mt-1 text-sm text-slate-600">
                        {summary.pending_contracts} menunggu TTD ·{" "}
                        {summary.expiring_contracts} habis ≤ 30 hari.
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
                        {summary.active_tenants} penyewa aktif &amp; arsip KTP
                        privat.
                    </p>
                </Link>
            </div>
        </AdminLayout>
    );
}

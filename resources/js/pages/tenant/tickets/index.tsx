import {
    TicketPriorityBadge,
    TicketStatusBadge,
} from "@/components/kos/status-badge";
import TenantLayout from "@/layouts/tenant-layout";
import { formatTanggalWaktuId } from "@/lib/format";
import { Head, Link } from "@inertiajs/react";

interface TicketItem {
    id: number;
    ticket_number: string;
    title: string;
    category_label: string;
    priority: string;
    priority_label: string;
    status: string;
    status_label: string;
    photos_count: number;
    created_at: string;
    room: { code: string; name: string } | null;
}

export default function TenantTicketsIndex({
    tickets,
}: {
    tickets: TicketItem[];
}) {
    return (
        <TenantLayout title="Keluhan & Maintenance">
            <Head title="Keluhan Saya" />

            <div className="mb-4 flex items-center justify-between gap-3">
                <p className="text-xs text-slate-600">
                    Laporkan kerusakan kamar atau fasilitas agar segera
                    ditangani.
                </p>
                <Link
                    href="/penyewa/keluhan/buat"
                    className="shrink-0 rounded-lg bg-slate-900 px-3.5 py-2 text-xs font-semibold text-white hover:bg-slate-800"
                >
                    + Buat Keluhan
                </Link>
            </div>

            <div className="space-y-3">
                {tickets.length === 0 ? (
                    <div className="rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-center text-sm text-slate-500">
                        Belum ada laporan keluhan.
                    </div>
                ) : (
                    tickets.map((ticket) => (
                        <Link
                            key={ticket.id}
                            href={`/penyewa/keluhan/${ticket.id}`}
                            className="block rounded-2xl border border-slate-200 bg-white p-4 shadow-xs transition hover:border-slate-400"
                        >
                            <div className="flex flex-wrap items-center justify-between gap-2">
                                <span className="text-xs font-semibold text-slate-500">
                                    {ticket.ticket_number}
                                </span>
                                <div className="flex items-center gap-1.5">
                                    <TicketPriorityBadge
                                        status={ticket.priority}
                                        label={ticket.priority_label}
                                    />
                                    <TicketStatusBadge
                                        status={ticket.status}
                                        label={ticket.status_label}
                                    />
                                </div>
                            </div>
                            <h2 className="mt-1.5 text-base font-bold text-slate-900">
                                {ticket.title}
                            </h2>
                            <p className="mt-0.5 text-xs text-slate-600">
                                {ticket.category_label} ·{" "}
                                {ticket.room
                                    ? `Kamar ${ticket.room.code}`
                                    : "Area Umum"}
                                {ticket.photos_count > 0
                                    ? ` · ${ticket.photos_count} foto`
                                    : ""}
                            </p>
                            <p className="mt-1 text-[11px] text-slate-400">
                                {formatTanggalWaktuId(ticket.created_at)}
                            </p>
                        </Link>
                    ))
                )}
            </div>
        </TenantLayout>
    );
}

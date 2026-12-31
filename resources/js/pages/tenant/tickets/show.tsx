import {
    TicketPriorityBadge,
    TicketStatusBadge,
} from "@/components/kos/status-badge";
import TenantLayout from "@/layouts/tenant-layout";
import { formatTanggalWaktuId } from "@/lib/format";
import { Head, Link } from "@inertiajs/react";

interface Props {
    ticket: {
        id: number;
        ticket_number: string;
        title: string;
        description: string;
        category_label: string;
        priority: string;
        priority_label: string;
        status: string;
        status_label: string;
        admin_notes: string | null;
        created_at: string;
        resolved_at: string | null;
        room: { code: string; name: string } | null;
        handler: { name: string } | null;
        photos: { id: number; url: string; original_name: string | null }[];
    };
}

export default function TenantTicketShow({ ticket }: Props) {
    return (
        <TenantLayout title={`Keluhan ${ticket.ticket_number}`}>
            <Head title={ticket.ticket_number} />

            <Link
                href="/penyewa/keluhan"
                className="mb-4 inline-flex text-sm font-medium text-slate-600 hover:text-slate-900"
            >
                ← Kembali ke daftar keluhan
            </Link>

            <div className="space-y-4">
                <div className="rounded-2xl border border-slate-200 bg-white p-5">
                    <div className="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
                        <span className="font-mono text-xs text-slate-500">
                            {ticket.ticket_number}
                        </span>
                        <div className="flex gap-1.5">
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

                    <h2 className="mt-3 text-lg font-bold text-slate-900">
                        {ticket.title}
                    </h2>
                    <p className="mt-1 text-xs text-slate-500">
                        {ticket.category_label} ·{" "}
                        {ticket.room
                            ? `${ticket.room.name} (${ticket.room.code})`
                            : "Area Umum"}{" "}
                        · {formatTanggalWaktuId(ticket.created_at)}
                    </p>

                    <p className="mt-4 whitespace-pre-line text-sm text-slate-700">
                        {ticket.description}
                    </p>

                    {ticket.photos.length > 0 && (
                        <div className="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3">
                            {ticket.photos.map((photo) => (
                                <a
                                    key={photo.id}
                                    href={photo.url}
                                    target="_blank"
                                    rel="noreferrer"
                                    className="overflow-hidden rounded-xl border border-slate-200"
                                >
                                    <img
                                        src={photo.url}
                                        alt={
                                            photo.original_name ??
                                            "Foto keluhan"
                                        }
                                        className="h-32 w-full object-cover"
                                    />
                                </a>
                            ))}
                        </div>
                    )}
                </div>

                {ticket.admin_notes && (
                    <div className="rounded-2xl border border-emerald-200 bg-emerald-50/60 p-5">
                        <h3 className="text-sm font-bold text-emerald-900">
                            Tanggapan Pengelola
                        </h3>
                        <p className="mt-2 whitespace-pre-line text-sm text-slate-700">
                            {ticket.admin_notes}
                        </p>
                        <p className="mt-2 text-xs text-slate-500">
                            {ticket.handler
                                ? `Oleh ${ticket.handler.name}`
                                : "Pengelola"}
                            {ticket.resolved_at
                                ? ` · Selesai ${formatTanggalWaktuId(ticket.resolved_at)}`
                                : ""}
                        </p>
                    </div>
                )}
            </div>
        </TenantLayout>
    );
}

import {
    TicketPriorityBadge,
    TicketStatusBadge,
} from "@/components/kos/status-badge";
import AdminLayout from "@/layouts/admin-layout";
import { formatTanggalWaktuId } from "@/lib/format";
import { Head, Link, useForm } from "@inertiajs/react";
import type { FormEvent } from "react";

interface Option {
    value: string;
    label: string;
}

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
        tenant: { name: string; phone: string };
        room: { code: string; name: string } | null;
        handler: { name: string } | null;
        photos: { id: number; url: string; original_name: string | null }[];
    };
    statusOptions: Option[];
    priorityOptions: Option[];
}

export default function AdminTicketShow({
    ticket,
    statusOptions,
    priorityOptions,
}: Props) {
    const { data, setData, patch, processing, errors } = useForm({
        status: ticket.status,
        priority: ticket.priority,
        admin_notes: ticket.admin_notes ?? "",
        notify_tenant: true,
    });

    const handleSubmit = (event: FormEvent) => {
        event.preventDefault();
        patch(`/admin/keluhan/${ticket.id}`);
    };

    return (
        <AdminLayout title={`Keluhan ${ticket.ticket_number}`}>
            <Head title={ticket.ticket_number} />

            <Link
                href="/admin/keluhan"
                className="mb-4 inline-flex text-sm font-medium text-slate-600 hover:text-slate-900"
            >
                ← Kembali ke daftar keluhan
            </Link>

            <div className="grid grid-cols-1 gap-5 lg:grid-cols-3">
                <div className="space-y-4 lg:col-span-2">
                    <div className="rounded-2xl border border-slate-200 bg-white p-5">
                        <div className="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
                            <div>
                                <p className="font-mono text-xs text-slate-500">
                                    {ticket.ticket_number}
                                </p>
                                <h2 className="mt-1 text-lg font-bold text-slate-900">
                                    {ticket.title}
                                </h2>
                            </div>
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

                        <dl className="mt-3 grid grid-cols-2 gap-3 text-xs sm:grid-cols-4">
                            <div>
                                <dt className="text-slate-500">Penyewa</dt>
                                <dd className="font-semibold">
                                    {ticket.tenant.name}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-slate-500">WA</dt>
                                <dd>{ticket.tenant.phone}</dd>
                            </div>
                            <div>
                                <dt className="text-slate-500">Lokasi</dt>
                                <dd className="font-semibold">
                                    {ticket.room
                                        ? ticket.room.code
                                        : "Area Umum"}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-slate-500">Kategori</dt>
                                <dd>{ticket.category_label}</dd>
                            </div>
                        </dl>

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
                                            className="h-36 w-full object-cover"
                                        />
                                    </a>
                                ))}
                            </div>
                        )}

                        <p className="mt-4 text-xs text-slate-400">
                            Dilaporkan {formatTanggalWaktuId(ticket.created_at)}
                            {ticket.resolved_at
                                ? ` · Selesai ${formatTanggalWaktuId(ticket.resolved_at)}`
                                : ""}
                            {ticket.handler
                                ? ` · Ditangani ${ticket.handler.name}`
                                : ""}
                        </p>
                    </div>
                </div>

                <form
                    onSubmit={handleSubmit}
                    className="space-y-4 self-start rounded-2xl border border-slate-200 bg-white p-5"
                >
                    <h3 className="text-sm font-bold text-slate-900">
                        Perbarui Penanganan
                    </h3>

                    <div>
                        <label className="mb-1 block text-xs font-medium text-slate-700">
                            Status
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
                        {errors.status && (
                            <p className="mt-1 text-xs text-rose-600">
                                {errors.status}
                            </p>
                        )}
                    </div>

                    <div>
                        <label className="mb-1 block text-xs font-medium text-slate-700">
                            Urgensi
                        </label>
                        <select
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
                    </div>

                    <div>
                        <label className="mb-1 block text-xs font-medium text-slate-700">
                            Catatan / Tindak Lanjut
                        </label>
                        <textarea
                            rows={4}
                            value={data.admin_notes}
                            onChange={(e) =>
                                setData("admin_notes", e.target.value)
                            }
                            placeholder="Contoh: Tukang dijadwalkan besok pukul 10.00 WIB"
                            className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                        />
                    </div>

                    <label className="flex items-center gap-2 text-xs text-slate-700">
                        <input
                            type="checkbox"
                            checked={data.notify_tenant}
                            onChange={(e) =>
                                setData("notify_tenant", e.target.checked)
                            }
                            className="rounded border-slate-300"
                        />
                        Kirim notifikasi WA ke penyewa jika status berubah
                    </label>

                    <button
                        type="submit"
                        disabled={processing}
                        className="w-full rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800 disabled:opacity-50"
                    >
                        {processing ? "Menyimpan..." : "Simpan Perubahan"}
                    </button>
                </form>
            </div>
        </AdminLayout>
    );
}

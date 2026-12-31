import {
    TicketPriorityBadge,
    TicketStatusBadge,
} from "@/components/kos/status-badge";
import AdminLayout from "@/layouts/admin-layout";
import { formatTanggalWaktuId } from "@/lib/format";
import { Head, Link, router } from "@inertiajs/react";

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
    tenant: { name: string; phone: string };
    room: { code: string; name: string } | null;
}

interface Props {
    tickets: {
        data: TicketItem[];
        prev_page_url: string | null;
        next_page_url: string | null;
    };
    summary: {
        open: number;
        in_progress: number;
        resolved: number;
        closed: number;
    };
    statusFilter: string;
    priorityFilter: string;
    statusOptions: { value: string; label: string }[];
    priorityOptions: { value: string; label: string }[];
}

export default function AdminTicketsIndex({
    tickets,
    summary,
    statusFilter,
    priorityFilter,
    statusOptions,
    priorityOptions,
}: Props) {
    const applyFilter = (nextStatus: string, nextPriority: string) => {
        const params: Record<string, string> = {};
        if (nextStatus) params.status = nextStatus;
        if (nextPriority) params.priority = nextPriority;
        router.get("/admin/keluhan", params);
    };

    return (
        <AdminLayout title="Keluhan & Maintenance">
            <Head title="Keluhan Admin" />

            <div className="mb-5 grid grid-cols-2 gap-3 sm:grid-cols-4">
                <div className="rounded-2xl border border-sky-200 bg-sky-50/60 p-4">
                    <p className="text-xs font-medium text-sky-800">Baru</p>
                    <p className="mt-1 text-2xl font-bold text-sky-900">
                        {summary.open}
                    </p>
                </div>
                <div className="rounded-2xl border border-amber-200 bg-amber-50/60 p-4">
                    <p className="text-xs font-medium text-amber-800">
                        Diproses
                    </p>
                    <p className="mt-1 text-2xl font-bold text-amber-900">
                        {summary.in_progress}
                    </p>
                </div>
                <div className="rounded-2xl border border-emerald-200 bg-emerald-50/60 p-4">
                    <p className="text-xs font-medium text-emerald-800">
                        Selesai
                    </p>
                    <p className="mt-1 text-2xl font-bold text-emerald-900">
                        {summary.resolved}
                    </p>
                </div>
                <div className="rounded-2xl border border-slate-200 bg-slate-50 p-4">
                    <p className="text-xs font-medium text-slate-600">
                        Ditutup
                    </p>
                    <p className="mt-1 text-2xl font-bold text-slate-800">
                        {summary.closed}
                    </p>
                </div>
            </div>

            <div className="mb-5 flex flex-wrap items-center justify-between gap-3">
                <div className="flex flex-wrap gap-2">
                    <button
                        type="button"
                        onClick={() => applyFilter("", priorityFilter)}
                        className={`rounded-full px-3 py-1 text-xs font-semibold ${
                            statusFilter === ""
                                ? "bg-slate-900 text-white"
                                : "border border-slate-300 bg-white text-slate-700"
                        }`}
                    >
                        Semua
                    </button>
                    {statusOptions.map((opt) => (
                        <button
                            key={opt.value}
                            type="button"
                            onClick={() =>
                                applyFilter(opt.value, priorityFilter)
                            }
                            className={`rounded-full px-3 py-1 text-xs font-semibold ${
                                statusFilter === opt.value
                                    ? "bg-slate-900 text-white"
                                    : "border border-slate-300 bg-white text-slate-700"
                            }`}
                        >
                            {opt.label}
                        </button>
                    ))}
                </div>

                <select
                    value={priorityFilter}
                    onChange={(e) => applyFilter(statusFilter, e.target.value)}
                    className="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs"
                >
                    <option value="">Semua Urgensi</option>
                    {priorityOptions.map((opt) => (
                        <option key={opt.value} value={opt.value}>
                            {opt.label}
                        </option>
                    ))}
                </select>
            </div>

            <div className="space-y-3">
                {tickets.data.length === 0 ? (
                    <div className="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center text-sm text-slate-500">
                        Belum ada tiket keluhan pada filter ini.
                    </div>
                ) : (
                    tickets.data.map((ticket) => (
                        <div
                            key={ticket.id}
                            className="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-slate-200 bg-white p-4 shadow-xs"
                        >
                            <div>
                                <div className="flex flex-wrap items-center gap-2">
                                    <span className="font-mono text-xs text-slate-500">
                                        {ticket.ticket_number}
                                    </span>
                                    <TicketPriorityBadge
                                        status={ticket.priority}
                                        label={ticket.priority_label}
                                    />
                                    <TicketStatusBadge
                                        status={ticket.status}
                                        label={ticket.status_label}
                                    />
                                </div>
                                <h2 className="mt-1 text-base font-bold text-slate-900">
                                    {ticket.title}
                                </h2>
                                <p className="mt-0.5 text-xs text-slate-600">
                                    {ticket.tenant.name} ·{" "}
                                    {ticket.room
                                        ? `Kamar ${ticket.room.code}`
                                        : "Area Umum"}{" "}
                                    · {ticket.category_label}
                                    {ticket.photos_count > 0
                                        ? ` · ${ticket.photos_count} foto`
                                        : ""}
                                </p>
                                <p className="mt-0.5 text-[11px] text-slate-400">
                                    {formatTanggalWaktuId(ticket.created_at)}
                                </p>
                            </div>

                            <Link
                                href={`/admin/keluhan/${ticket.id}`}
                                className="rounded-lg bg-slate-900 px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-slate-800"
                            >
                                Tangani
                            </Link>
                        </div>
                    ))
                )}
            </div>

            {(tickets.prev_page_url || tickets.next_page_url) && (
                <div className="mt-5 flex justify-end gap-2">
                    {tickets.prev_page_url && (
                        <Link
                            href={tickets.prev_page_url}
                            className="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium"
                        >
                            ← Sebelumnya
                        </Link>
                    )}
                    {tickets.next_page_url && (
                        <Link
                            href={tickets.next_page_url}
                            className="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium"
                        >
                            Berikutnya →
                        </Link>
                    )}
                </div>
            )}
        </AdminLayout>
    );
}

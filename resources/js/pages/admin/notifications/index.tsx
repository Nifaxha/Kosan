import { NotificationStatusBadge } from "@/components/kos/status-badge";
import AdminLayout from "@/layouts/admin-layout";
import { formatTanggalWaktuId } from "@/lib/format";
import { Head, Link, router } from "@inertiajs/react";
import { useState, type FormEvent } from "react";

interface LogItem {
    id: number;
    recipient: string;
    template: string | null;
    message: string;
    status: string;
    error_message: string | null;
    sent_at: string | null;
    created_at: string;
}

interface Props {
    logs: {
        data: LogItem[];
        prev_page_url: string | null;
        next_page_url: string | null;
    };
    summary: { total: number; sent: number; failed: number; pending: number };
    statusFilter: string;
    search: string;
}

export default function AdminNotificationsIndex({
    logs,
    summary,
    statusFilter,
    search,
}: Props) {
    const [q, setQ] = useState(search);

    const applyFilter = (nextStatus: string, nextSearch: string) => {
        const params: Record<string, string> = {};
        if (nextStatus) params.status = nextStatus;
        if (nextSearch.trim()) params.q = nextSearch.trim();
        router.get("/admin/notifikasi", params);
    };

    const handleSearch = (event: FormEvent) => {
        event.preventDefault();
        applyFilter(statusFilter, q);
    };

    return (
        <AdminLayout title="Log Notifikasi WhatsApp">
            <Head title="Log Notifikasi WA" />

            <div className="mb-5 grid grid-cols-2 gap-3 sm:grid-cols-4">
                <div className="rounded-2xl border border-slate-200 bg-white p-4">
                    <p className="text-xs font-medium text-slate-500">
                        Total Log
                    </p>
                    <p className="mt-1 text-2xl font-bold text-slate-900">
                        {summary.total}
                    </p>
                </div>
                <div className="rounded-2xl border border-emerald-200 bg-emerald-50/60 p-4">
                    <p className="text-xs font-medium text-emerald-800">
                        Terkirim
                    </p>
                    <p className="mt-1 text-2xl font-bold text-emerald-900">
                        {summary.sent}
                    </p>
                </div>
                <div className="rounded-2xl border border-amber-200 bg-amber-50/60 p-4">
                    <p className="text-xs font-medium text-amber-800">
                        Menunggu
                    </p>
                    <p className="mt-1 text-2xl font-bold text-amber-900">
                        {summary.pending}
                    </p>
                </div>
                <div className="rounded-2xl border border-rose-200 bg-rose-50/60 p-4">
                    <p className="text-xs font-medium text-rose-800">Gagal</p>
                    <p className="mt-1 text-2xl font-bold text-rose-900">
                        {summary.failed}
                    </p>
                </div>
            </div>

            <div className="mb-5 flex flex-wrap items-center justify-between gap-3">
                <div className="flex flex-wrap gap-2">
                    {[
                        { value: "", label: "Semua" },
                        { value: "sent", label: "Terkirim" },
                        { value: "pending", label: "Menunggu" },
                        { value: "failed", label: "Gagal" },
                    ].map((opt) => (
                        <button
                            key={opt.value || "all"}
                            type="button"
                            onClick={() => applyFilter(opt.value, q)}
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

                <form onSubmit={handleSearch} className="flex gap-2">
                    <input
                        type="text"
                        value={q}
                        onChange={(e) => setQ(e.target.value)}
                        placeholder="Cari nomor WA / template / pesan..."
                        className="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs"
                    />
                    <button
                        type="submit"
                        className="rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white"
                    >
                        Cari
                    </button>
                </form>
            </div>

            <div className="space-y-3">
                {logs.data.length === 0 ? (
                    <div className="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center text-sm text-slate-500">
                        Belum ada log notifikasi.
                    </div>
                ) : (
                    logs.data.map((log) => (
                        <div
                            key={log.id}
                            className="rounded-2xl border border-slate-200 bg-white p-4 text-xs shadow-xs"
                        >
                            <div className="flex flex-wrap items-center justify-between gap-2">
                                <div className="flex flex-wrap items-center gap-2">
                                    <span className="font-mono font-semibold text-slate-900">
                                        {log.recipient}
                                    </span>
                                    {log.template && (
                                        <span className="rounded bg-slate-100 px-2 py-0.5 font-mono text-[11px] text-slate-600">
                                            {log.template}
                                        </span>
                                    )}
                                </div>
                                <NotificationStatusBadge status={log.status} />
                            </div>
                            <p className="mt-2 whitespace-pre-line text-slate-700">
                                {log.message}
                            </p>
                            {log.error_message && (
                                <p className="mt-2 rounded bg-rose-50 px-2.5 py-1.5 text-rose-700">
                                    Error: {log.error_message}
                                </p>
                            )}
                            <p className="mt-2 text-[11px] text-slate-400">
                                {formatTanggalWaktuId(
                                    log.sent_at ?? log.created_at,
                                )}
                            </p>
                        </div>
                    ))
                )}
            </div>

            {(logs.prev_page_url || logs.next_page_url) && (
                <div className="mt-5 flex justify-end gap-2">
                    {logs.prev_page_url && (
                        <Link
                            href={logs.prev_page_url}
                            className="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium"
                        >
                            ← Sebelumnya
                        </Link>
                    )}
                    {logs.next_page_url && (
                        <Link
                            href={logs.next_page_url}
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

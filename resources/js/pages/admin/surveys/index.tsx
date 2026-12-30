import { SurveyStatusBadge } from "@/components/kos/status-badge";
import AdminLayout from "@/layouts/admin-layout";
import { formatTanggalId } from "@/lib/format";
import { Head, router, useForm } from "@inertiajs/react";
import { type FormEvent, useState } from "react";

interface SurveyItem {
    id: number;
    booking_code: string;
    visitor_name: string;
    visitor_phone: string;
    scheduled_date: string;
    time_label: string;
    status: string;
    status_label: string;
    notes?: string | null;
    admin_notes?: string | null;
    room: {
        name: string;
        code: string;
        status: string;
    };
}

interface Props {
    bookings: { data: SurveyItem[] };
    statusFilter: string;
    slots: string[];
    statusOptions: { value: string; label: string }[];
}

export default function AdminSurveysIndex({
    bookings,
    statusFilter,
    slots,
    statusOptions,
}: Props) {
    const [rescheduling, setRescheduling] = useState<SurveyItem | null>(null);
    const rescheduleForm = useForm({
        scheduled_date: "",
        scheduled_time: slots[0] ?? "09:00",
        admin_notes: "",
    });

    const openReschedule = (item: SurveyItem) => {
        setRescheduling(item);
        rescheduleForm.setData({
            scheduled_date: item.scheduled_date.slice(0, 10),
            scheduled_time: item.time_label,
            admin_notes: "",
        });
    };

    const submitReschedule = (event: FormEvent) => {
        event.preventDefault();
        if (!rescheduling) return;

        rescheduleForm.patch(
            `/admin/survei/${rescheduling.id}/jadwalkan-ulang`,
            {
                onSuccess: () => setRescheduling(null),
            },
        );
    };

    return (
        <AdminLayout title="Booking Survei">
            <Head title="Kelola Survei" />

            <div className="mb-5 flex flex-wrap gap-2">
                <button
                    type="button"
                    onClick={() => router.get("/admin/survei")}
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
                            router.get("/admin/survei", { status: opt.value })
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

            <div className="space-y-3">
                {bookings.data.length === 0 ? (
                    <div className="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center text-sm text-slate-500">
                        Belum ada jadwal survei.
                    </div>
                ) : (
                    bookings.data.map((item) => (
                        <div
                            key={item.id}
                            className="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs"
                        >
                            <div className="flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    <div className="flex flex-wrap items-center gap-2">
                                        <span className="text-xs font-semibold text-slate-500">
                                            {item.booking_code}
                                        </span>
                                        <SurveyStatusBadge
                                            status={item.status}
                                            label={item.status_label}
                                        />
                                    </div>
                                    <h2 className="mt-1 text-base font-bold text-slate-900">
                                        {item.visitor_name}{" "}
                                        <span className="text-xs font-normal text-slate-500">
                                            ({item.visitor_phone})
                                        </span>
                                    </h2>
                                    <p className="mt-0.5 text-sm text-slate-700">
                                        {item.room.name} ({item.room.code}) ·{" "}
                                        {formatTanggalId(item.scheduled_date)}{" "}
                                        pukul{" "}
                                        <strong>{item.time_label} WIB</strong>
                                    </p>
                                    {item.notes && (
                                        <p className="mt-1 text-xs text-slate-500">
                                            Catatan pengunjung: {item.notes}
                                        </p>
                                    )}
                                    {item.admin_notes && (
                                        <p className="mt-1 text-xs text-sky-700">
                                            Catatan admin: {item.admin_notes}
                                        </p>
                                    )}
                                </div>

                                <div className="flex flex-wrap gap-2">
                                    {(item.status === "pending" ||
                                        item.status === "rescheduled") && (
                                        <button
                                            type="button"
                                            onClick={() => {
                                                if (
                                                    confirm(
                                                        "Setujui survei ini? Status kamar akan berubah ke Dipesan dan survei lain di hari yang sama akan ditolak otomatis.",
                                                    )
                                                ) {
                                                    router.patch(
                                                        `/admin/survei/${item.id}/setujui`,
                                                    );
                                                }
                                            }}
                                            className="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-700"
                                        >
                                            Setujui
                                        </button>
                                    )}

                                    {(item.status === "pending" ||
                                        item.status === "approved" ||
                                        item.status === "rescheduled") && (
                                        <button
                                            type="button"
                                            onClick={() => openReschedule(item)}
                                            className="rounded-lg bg-sky-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-sky-700"
                                        >
                                            Jadwalkan Ulang
                                        </button>
                                    )}

                                    {item.status === "approved" && (
                                        <button
                                            type="button"
                                            onClick={() =>
                                                router.patch(
                                                    `/admin/survei/${item.id}/selesai`,
                                                )
                                            }
                                            className="rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white hover:bg-slate-800"
                                        >
                                            Tandai Selesai
                                        </button>
                                    )}

                                    {(item.status === "pending" ||
                                        item.status === "rescheduled") && (
                                        <button
                                            type="button"
                                            onClick={() => {
                                                const reason = prompt(
                                                    "Alasan penolakan (opsional):",
                                                );
                                                if (reason !== null) {
                                                    router.patch(
                                                        `/admin/survei/${item.id}/tolak`,
                                                        {
                                                            admin_notes:
                                                                reason || null,
                                                        },
                                                    );
                                                }
                                            }}
                                            className="rounded-lg border border-rose-200 px-3 py-1.5 text-xs font-semibold text-rose-600 hover:bg-rose-50"
                                        >
                                            Tolak
                                        </button>
                                    )}
                                </div>
                            </div>
                        </div>
                    ))
                )}
            </div>

            {rescheduling && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
                    <form
                        onSubmit={submitReschedule}
                        className="w-full max-w-md space-y-4 rounded-2xl bg-white p-5 shadow-xl"
                    >
                        <h3 className="text-lg font-bold text-slate-900">
                            Jadwalkan Ulang {rescheduling.booking_code}
                        </h3>
                        <div>
                            <label className="mb-1 block text-xs font-medium text-slate-700">
                                Tanggal Baru
                            </label>
                            <input
                                type="date"
                                required
                                value={rescheduleForm.data.scheduled_date}
                                onChange={(e) =>
                                    rescheduleForm.setData(
                                        "scheduled_date",
                                        e.target.value,
                                    )
                                }
                                className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                            />
                            {rescheduleForm.errors.scheduled_date && (
                                <p className="mt-1 text-xs text-rose-600">
                                    {rescheduleForm.errors.scheduled_date}
                                </p>
                            )}
                        </div>
                        <div>
                            <label className="mb-1 block text-xs font-medium text-slate-700">
                                Jam Baru (WIB)
                            </label>
                            <select
                                value={rescheduleForm.data.scheduled_time}
                                onChange={(e) =>
                                    rescheduleForm.setData(
                                        "scheduled_time",
                                        e.target.value,
                                    )
                                }
                                className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                            >
                                {slots.map((slot) => (
                                    <option key={slot} value={slot}>
                                        {slot} WIB
                                    </option>
                                ))}
                            </select>
                            {rescheduleForm.errors.scheduled_time && (
                                <p className="mt-1 text-xs text-rose-600">
                                    {rescheduleForm.errors.scheduled_time}
                                </p>
                            )}
                        </div>
                        <div>
                            <label className="mb-1 block text-xs font-medium text-slate-700">
                                Catatan (opsional)
                            </label>
                            <textarea
                                rows={2}
                                value={rescheduleForm.data.admin_notes}
                                onChange={(e) =>
                                    rescheduleForm.setData(
                                        "admin_notes",
                                        e.target.value,
                                    )
                                }
                                className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                            />
                        </div>
                        <div className="flex justify-end gap-2">
                            <button
                                type="button"
                                onClick={() => setRescheduling(null)}
                                className="rounded-lg border border-slate-300 px-4 py-2 text-sm"
                            >
                                Batal
                            </button>
                            <button
                                type="submit"
                                disabled={rescheduleForm.processing}
                                className="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white"
                            >
                                Simpan Jadwal
                            </button>
                        </div>
                    </form>
                </div>
            )}
        </AdminLayout>
    );
}

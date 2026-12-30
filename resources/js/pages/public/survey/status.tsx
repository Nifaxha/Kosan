import { SurveyStatusBadge } from "@/components/kos/status-badge";
import PublicLayout from "@/layouts/public-layout";
import { formatRupiah, formatTanggalId } from "@/lib/format";
import { Head, Link } from "@inertiajs/react";

interface Props {
    booking: {
        booking_code: string;
        visitor_name: string;
        visitor_phone_masked: string;
        scheduled_date: string;
        time_label: string;
        status: string;
        status_label: string;
        notes?: string | null;
        admin_notes?: string | null;
        room: {
            name: string;
            code: string;
            slug: string;
            monthly_price: number;
            cover_url?: string | null;
        };
    };
}

export default function SurveyStatusPage({ booking }: Props) {
    return (
        <PublicLayout>
            <Head title={`Status Survei ${booking.booking_code}`} />

            <div className="mx-auto max-w-xl rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
                <div className="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p className="text-xs font-medium text-slate-500">
                            Kode Booking
                        </p>
                        <h1 className="text-xl font-bold tracking-tight text-slate-900">
                            {booking.booking_code}
                        </h1>
                    </div>
                    <SurveyStatusBadge
                        status={booking.status}
                        label={booking.status_label}
                    />
                </div>

                <dl className="mt-5 space-y-3 border-y border-slate-100 py-4 text-sm">
                    <div className="flex justify-between gap-4">
                        <dt className="text-slate-500">Nama</dt>
                        <dd className="font-medium text-slate-900">
                            {booking.visitor_name}
                        </dd>
                    </div>
                    <div className="flex justify-between gap-4">
                        <dt className="text-slate-500">WhatsApp</dt>
                        <dd className="font-medium text-slate-900">
                            {booking.visitor_phone_masked}
                        </dd>
                    </div>
                    <div className="flex justify-between gap-4">
                        <dt className="text-slate-500">Kamar</dt>
                        <dd className="text-right font-medium text-slate-900">
                            {booking.room.name} ({booking.room.code})
                            <div className="text-xs text-emerald-700">
                                {formatRupiah(booking.room.monthly_price)} /
                                bulan
                            </div>
                        </dd>
                    </div>
                    <div className="flex justify-between gap-4">
                        <dt className="text-slate-500">Jadwal Survei</dt>
                        <dd className="text-right font-medium text-slate-900">
                            {formatTanggalId(booking.scheduled_date)}
                            <div className="text-xs text-slate-500">
                                Pukul {booking.time_label} WIB
                            </div>
                        </dd>
                    </div>
                </dl>

                {booking.admin_notes && (
                    <div className="mt-4 rounded-xl bg-slate-50 p-3.5 text-sm text-slate-700">
                        <p className="text-xs font-semibold text-slate-500">
                            Catatan Pemilik Kos
                        </p>
                        <p className="mt-1">{booking.admin_notes}</p>
                    </div>
                )}

                <div className="mt-5 flex flex-wrap gap-2">
                    <Link
                        href={`/kamar/${booking.room.slug}`}
                        className="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100"
                    >
                        Lihat Kamar
                    </Link>
                    <Link
                        href="/"
                        className="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800"
                    >
                        Kembali ke Beranda
                    </Link>
                </div>
            </div>
        </PublicLayout>
    );
}

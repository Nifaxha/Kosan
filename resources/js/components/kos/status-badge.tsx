interface BadgeProps {
    status: string;
    label?: string;
}

const roomStyles: Record<string, string> = {
    available: "bg-emerald-50 text-emerald-700 ring-emerald-200",
    booked: "bg-amber-50 text-amber-700 ring-amber-200",
    occupied: "bg-rose-50 text-rose-700 ring-rose-200",
    maintenance: "bg-slate-100 text-slate-700 ring-slate-200",
};

const roomLabels: Record<string, string> = {
    available: "Kosong",
    booked: "Dipesan",
    occupied: "Terisi",
    maintenance: "Perawatan",
};

const surveyStyles: Record<string, string> = {
    pending: "bg-amber-50 text-amber-700 ring-amber-200",
    approved: "bg-emerald-50 text-emerald-700 ring-emerald-200",
    rejected: "bg-rose-50 text-rose-700 ring-rose-200",
    rescheduled: "bg-sky-50 text-sky-700 ring-sky-200",
    completed: "bg-slate-100 text-slate-700 ring-slate-200",
    cancelled: "bg-slate-100 text-slate-500 ring-slate-200",
};

const surveyLabels: Record<string, string> = {
    pending: "Menunggu",
    approved: "Disetujui",
    rejected: "Ditolak",
    rescheduled: "Dijadwalkan Ulang",
    completed: "Selesai",
    cancelled: "Dibatalkan",
};

export function RoomStatusBadge({ status, label }: BadgeProps) {
    return (
        <span
            className={`inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset ${
                roomStyles[status] ??
                "bg-slate-100 text-slate-700 ring-slate-200"
            }`}
        >
            {label ?? roomLabels[status] ?? status}
        </span>
    );
}

export function SurveyStatusBadge({ status, label }: BadgeProps) {
    return (
        <span
            className={`inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset ${
                surveyStyles[status] ??
                "bg-slate-100 text-slate-700 ring-slate-200"
            }`}
        >
            {label ?? surveyLabels[status] ?? status}
        </span>
    );
}

const contractStyles: Record<string, string> = {
    draft: "bg-slate-100 text-slate-700 ring-slate-200",
    pending_signature: "bg-amber-50 text-amber-700 ring-amber-200",
    active: "bg-emerald-50 text-emerald-700 ring-emerald-200",
    expired: "bg-slate-100 text-slate-500 ring-slate-200",
    terminated: "bg-rose-50 text-rose-700 ring-rose-200",
};

const contractLabels: Record<string, string> = {
    draft: "Draf",
    pending_signature: "Menunggu Tanda Tangan",
    active: "Aktif",
    expired: "Berakhir",
    terminated: "Diakhiri",
};

export function ContractStatusBadge({ status, label }: BadgeProps) {
    return (
        <span
            className={`inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset ${
                contractStyles[status] ??
                "bg-slate-100 text-slate-700 ring-slate-200"
            }`}
        >
            {label ?? contractLabels[status] ?? status}
        </span>
    );
}

const invoiceStyles: Record<string, string> = {
    unpaid: "bg-amber-50 text-amber-700 ring-amber-200",
    overdue: "bg-rose-50 text-rose-700 ring-rose-200",
    paid: "bg-emerald-50 text-emerald-700 ring-emerald-200",
    void: "bg-slate-100 text-slate-500 ring-slate-200",
};

const invoiceLabels: Record<string, string> = {
    unpaid: "Belum Dibayar",
    overdue: "Terlambat",
    paid: "Lunas",
    void: "Dibatalkan",
};

export function InvoiceStatusBadge({ status, label }: BadgeProps) {
    return (
        <span
            className={`inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset ${
                invoiceStyles[status] ??
                "bg-slate-100 text-slate-700 ring-slate-200"
            }`}
        >
            {label ?? invoiceLabels[status] ?? status}
        </span>
    );
}

const paymentStyles: Record<string, string> = {
    pending: "bg-sky-50 text-sky-700 ring-sky-200",
    settlement: "bg-emerald-50 text-emerald-700 ring-emerald-200",
    expire: "bg-slate-100 text-slate-500 ring-slate-200",
    cancel: "bg-rose-50 text-rose-600 ring-rose-200",
    deny: "bg-rose-50 text-rose-700 ring-rose-200",
    failure: "bg-rose-50 text-rose-700 ring-rose-200",
};

export function PaymentStatusBadge({ status, label }: BadgeProps) {
    return (
        <span
            className={`inline-flex items-center rounded-full px-2 py-0.5 text-[11px] font-semibold ring-1 ring-inset ${
                paymentStyles[status] ??
                "bg-slate-100 text-slate-700 ring-slate-200"
            }`}
        >
            {label ?? status}
        </span>
    );
}

const ticketStatusStyles: Record<string, string> = {
    open: "bg-sky-50 text-sky-700 ring-sky-200",
    in_progress: "bg-amber-50 text-amber-700 ring-amber-200",
    resolved: "bg-emerald-50 text-emerald-700 ring-emerald-200",
    closed: "bg-slate-100 text-slate-600 ring-slate-200",
};

export function TicketStatusBadge({ status, label }: BadgeProps) {
    return (
        <span
            className={`inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset ${
                ticketStatusStyles[status] ??
                "bg-slate-100 text-slate-700 ring-slate-200"
            }`}
        >
            {label ?? status}
        </span>
    );
}

const ticketPriorityStyles: Record<string, string> = {
    low: "bg-slate-100 text-slate-600 ring-slate-200",
    medium: "bg-sky-50 text-sky-700 ring-sky-200",
    high: "bg-orange-50 text-orange-700 ring-orange-200",
    urgent: "bg-rose-50 text-rose-700 ring-rose-200",
};

export function TicketPriorityBadge({ status, label }: BadgeProps) {
    return (
        <span
            className={`inline-flex items-center rounded-full px-2 py-0.5 text-[11px] font-semibold ring-1 ring-inset ${
                ticketPriorityStyles[status] ??
                "bg-slate-100 text-slate-700 ring-slate-200"
            }`}
        >
            {label ?? status}
        </span>
    );
}

const notificationStyles: Record<string, string> = {
    sent: "bg-emerald-50 text-emerald-700 ring-emerald-200",
    pending: "bg-amber-50 text-amber-700 ring-amber-200",
    failed: "bg-rose-50 text-rose-700 ring-rose-200",
};

export function NotificationStatusBadge({ status, label }: BadgeProps) {
    return (
        <span
            className={`inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset ${
                notificationStyles[status] ??
                "bg-slate-100 text-slate-700 ring-slate-200"
            }`}
        >
            {label ?? status}
        </span>
    );
}

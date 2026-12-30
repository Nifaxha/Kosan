export function formatRupiah(amount: number): string {
    return new Intl.NumberFormat("id-ID", {
        style: "currency",
        currency: "IDR",
        minimumFractionDigits: 0,
        maximumFractionDigits: 0,
    }).format(amount);
}

export function formatTanggalId(dateStr: string): string {
    const clean = dateStr.slice(0, 10);
    const [year, month, day] = clean.split("-").map(Number);
    if (!year || !month || !day) return dateStr;

    const date = new Date(year, month - 1, day);
    return new Intl.DateTimeFormat("id-ID", {
        weekday: "long",
        day: "numeric",
        month: "long",
        year: "numeric",
    }).format(date);
}

export function formatTanggalWaktuId(isoStr: string): string {
    const date = new Date(isoStr);
    if (Number.isNaN(date.getTime())) return isoStr;

    return `${new Intl.DateTimeFormat("id-ID", {
        timeZone: "Asia/Jakarta",
        day: "numeric",
        month: "long",
        year: "numeric",
        hour: "2-digit",
        minute: "2-digit",
        second: "2-digit",
    }).format(date)} WIB`;
}

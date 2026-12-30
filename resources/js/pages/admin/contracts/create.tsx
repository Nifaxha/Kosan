import AdminLayout from "@/layouts/admin-layout";
import { formatRupiah } from "@/lib/format";
import { Head, Link, useForm } from "@inertiajs/react";
import { type FormEvent } from "react";

interface RoomOption {
    id: number;
    code: string;
    name: string;
    monthly_price: number;
    deposit_amount: number;
    status: string;
}

interface TenantOption {
    id: number;
    name: string;
    phone: string;
}

interface Props {
    rooms: RoomOption[];
    tenants: TenantOption[];
    billingModes: { value: string; label: string }[];
    defaults: { start_date: string; end_date: string };
}

export default function AdminContractCreate({
    rooms,
    tenants,
    billingModes,
    defaults,
}: Props) {
    const { data, setData, post, processing, errors } = useForm({
        room_id: "",
        tenant_id: "",
        start_date: defaults.start_date,
        end_date: defaults.end_date,
        billing_day_mode: "contract_start",
        billing_day: "1",
        monthly_rent: "",
        deposit_amount: "",
        send_now: true,
    });

    const handleRoomChange = (roomId: string) => {
        const selected = rooms.find((r) => String(r.id) === roomId);
        setData((prev) => ({
            ...prev,
            room_id: roomId,
            monthly_rent: selected
                ? String(selected.monthly_price)
                : prev.monthly_rent,
            deposit_amount: selected
                ? String(selected.deposit_amount)
                : prev.deposit_amount,
        }));
    };

    const handleSubmit = (event: FormEvent) => {
        event.preventDefault();
        post("/admin/kontrak");
    };

    return (
        <AdminLayout title="Buat Kontrak Sewa Baru">
            <Head title="Buat Kontrak" />

            <Link
                href="/admin/kontrak"
                className="mb-4 inline-flex text-sm font-medium text-slate-600 hover:text-slate-900"
            >
                ← Kembali ke daftar kontrak
            </Link>

            <form
                onSubmit={handleSubmit}
                className="space-y-5 rounded-2xl border border-slate-200 bg-white p-5 sm:p-6"
            >
                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label className="mb-1 block text-xs font-medium text-slate-700">
                            Pilih Penyewa
                        </label>
                        <select
                            required
                            value={data.tenant_id}
                            onChange={(e) =>
                                setData("tenant_id", e.target.value)
                            }
                            className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                        >
                            <option value="">-- Pilih penyewa --</option>
                            {tenants.map((tenant) => (
                                <option key={tenant.id} value={tenant.id}>
                                    {tenant.name} ({tenant.phone})
                                </option>
                            ))}
                        </select>
                        {errors.tenant_id && (
                            <p className="mt-1 text-xs text-rose-600">
                                {errors.tenant_id}
                            </p>
                        )}
                    </div>

                    <div>
                        <label className="mb-1 block text-xs font-medium text-slate-700">
                            Pilih Kamar
                        </label>
                        <select
                            required
                            value={data.room_id}
                            onChange={(e) => handleRoomChange(e.target.value)}
                            className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                        >
                            <option value="">-- Pilih kamar --</option>
                            {rooms.map((room) => (
                                <option key={room.id} value={room.id}>
                                    {room.code} — {room.name} (
                                    {formatRupiah(room.monthly_price)})
                                </option>
                            ))}
                        </select>
                        {errors.room_id && (
                            <p className="mt-1 text-xs text-rose-600">
                                {errors.room_id}
                            </p>
                        )}
                    </div>

                    <div>
                        <label className="mb-1 block text-xs font-medium text-slate-700">
                            Tanggal Mulai Sewa
                        </label>
                        <input
                            type="date"
                            required
                            value={data.start_date}
                            onChange={(e) =>
                                setData("start_date", e.target.value)
                            }
                            className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                        />
                        {errors.start_date && (
                            <p className="mt-1 text-xs text-rose-600">
                                {errors.start_date}
                            </p>
                        )}
                    </div>

                    <div>
                        <label className="mb-1 block text-xs font-medium text-slate-700">
                            Tanggal Berakhir Sewa
                        </label>
                        <input
                            type="date"
                            required
                            value={data.end_date}
                            onChange={(e) =>
                                setData("end_date", e.target.value)
                            }
                            className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                        />
                        {errors.end_date && (
                            <p className="mt-1 text-xs text-rose-600">
                                {errors.end_date}
                            </p>
                        )}
                    </div>

                    <div>
                        <label className="mb-1 block text-xs font-medium text-slate-700">
                            Aturan Tanggal Jatuh Tempo
                        </label>
                        <select
                            value={data.billing_day_mode}
                            onChange={(e) =>
                                setData("billing_day_mode", e.target.value)
                            }
                            className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                        >
                            {billingModes.map((mode) => (
                                <option key={mode.value} value={mode.value}>
                                    {mode.label}
                                </option>
                            ))}
                        </select>
                    </div>

                    {data.billing_day_mode === "custom" && (
                        <div>
                            <label className="mb-1 block text-xs font-medium text-slate-700">
                                Tanggal Jatuh Tempo Kustom (1–28)
                            </label>
                            <input
                                type="number"
                                min={1}
                                max={28}
                                required
                                value={data.billing_day}
                                onChange={(e) =>
                                    setData("billing_day", e.target.value)
                                }
                                className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                            />
                            {errors.billing_day && (
                                <p className="mt-1 text-xs text-rose-600">
                                    {errors.billing_day}
                                </p>
                            )}
                        </div>
                    )}

                    <div>
                        <label className="mb-1 block text-xs font-medium text-slate-700">
                            Harga Sewa / Bulan (Rp)
                        </label>
                        <input
                            type="number"
                            min={50000}
                            required
                            value={data.monthly_rent}
                            onChange={(e) =>
                                setData("monthly_rent", e.target.value)
                            }
                            className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                        />
                        {errors.monthly_rent && (
                            <p className="mt-1 text-xs text-rose-600">
                                {errors.monthly_rent}
                            </p>
                        )}
                    </div>

                    <div>
                        <label className="mb-1 block text-xs font-medium text-slate-700">
                            Deposit Awal (Rp)
                        </label>
                        <input
                            type="number"
                            min={0}
                            value={data.deposit_amount}
                            onChange={(e) =>
                                setData("deposit_amount", e.target.value)
                            }
                            className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                        />
                    </div>
                </div>

                <label className="flex items-center gap-2 text-sm text-slate-700">
                    <input
                        type="checkbox"
                        checked={data.send_now}
                        onChange={(e) => setData("send_now", e.target.checked)}
                        className="h-4 w-4 rounded border-slate-300"
                    />
                    Langsung kirim ke penyewa untuk ditandatangani (beserta
                    notifikasi WA)
                </label>

                <div className="flex justify-end gap-2">
                    <Link
                        href="/admin/kontrak"
                        className="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium"
                    >
                        Batal
                    </Link>
                    <button
                        type="submit"
                        disabled={processing}
                        className="rounded-lg bg-slate-900 px-5 py-2 text-sm font-semibold text-white hover:bg-slate-800 disabled:opacity-50"
                    >
                        {processing ? "Membuat..." : "Generate Kontrak"}
                    </button>
                </div>
            </form>
        </AdminLayout>
    );
}

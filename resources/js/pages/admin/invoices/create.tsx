import AdminLayout from "@/layouts/admin-layout";
import { formatRupiah } from "@/lib/format";
import { Head, Link, useForm } from "@inertiajs/react";
import type { FormEvent } from "react";

interface ContractOption {
    id: number;
    contract_number: string;
    monthly_rent: number;
    billing_day: number;
    room: { code: string; name: string };
    tenant: { name: string; phone: string };
}

interface Props {
    contracts: ContractOption[];
    defaults: { period_year: number; period_month: number; due_date: string };
}

export default function AdminInvoiceCreate({ contracts, defaults }: Props) {
    const { data, setData, post, processing, errors } = useForm({
        contract_id: "",
        period_year: String(defaults.period_year),
        period_month: String(defaults.period_month),
        due_date: defaults.due_date,
        base_amount: "",
        extra_amount: "0",
        discount_amount: "0",
        notes: "",
    });

    const handleContractChange = (contractId: string) => {
        const selected = contracts.find((c) => String(c.id) === contractId);
        setData((prev) => ({
            ...prev,
            contract_id: contractId,
            base_amount: selected
                ? String(selected.monthly_rent)
                : prev.base_amount,
        }));
    };

    const handleSubmit = (event: FormEvent) => {
        event.preventDefault();
        post("/admin/tagihan");
    };

    return (
        <AdminLayout title="Buat Tagihan Manual">
            <Head title="Buat Tagihan" />

            <Link
                href="/admin/tagihan"
                className="mb-4 inline-flex text-sm font-medium text-slate-600 hover:text-slate-900"
            >
                ← Kembali ke daftar tagihan
            </Link>

            <form
                onSubmit={handleSubmit}
                className="space-y-4 rounded-2xl border border-slate-200 bg-white p-5 sm:p-6"
            >
                <div>
                    <label className="mb-1 block text-xs font-medium text-slate-700">
                        Kontrak Aktif
                    </label>
                    <select
                        required
                        value={data.contract_id}
                        onChange={(e) => handleContractChange(e.target.value)}
                        className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                    >
                        <option value="">-- Pilih kontrak aktif --</option>
                        {contracts.map((c) => (
                            <option key={c.id} value={c.id}>
                                {c.contract_number} — {c.tenant.name} (
                                {c.room.code}, {formatRupiah(c.monthly_rent)})
                            </option>
                        ))}
                    </select>
                    {errors.contract_id && (
                        <p className="mt-1 text-xs text-rose-600">
                            {errors.contract_id}
                        </p>
                    )}
                </div>

                <div className="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div>
                        <label className="mb-1 block text-xs font-medium text-slate-700">
                            Tahun Periode
                        </label>
                        <input
                            type="number"
                            required
                            value={data.period_year}
                            onChange={(e) =>
                                setData("period_year", e.target.value)
                            }
                            className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                        />
                    </div>
                    <div>
                        <label className="mb-1 block text-xs font-medium text-slate-700">
                            Bulan Periode (1–12)
                        </label>
                        <input
                            type="number"
                            min={1}
                            max={12}
                            required
                            value={data.period_month}
                            onChange={(e) =>
                                setData("period_month", e.target.value)
                            }
                            className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                        />
                        {errors.period_month && (
                            <p className="mt-1 text-xs text-rose-600">
                                {errors.period_month}
                            </p>
                        )}
                    </div>
                    <div>
                        <label className="mb-1 block text-xs font-medium text-slate-700">
                            Jatuh Tempo
                        </label>
                        <input
                            type="date"
                            required
                            value={data.due_date}
                            onChange={(e) =>
                                setData("due_date", e.target.value)
                            }
                            className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                        />
                    </div>
                    <div>
                        <label className="mb-1 block text-xs font-medium text-slate-700">
                            Sewa Pokok (Rp)
                        </label>
                        <input
                            type="number"
                            min={1000}
                            required
                            value={data.base_amount}
                            onChange={(e) =>
                                setData("base_amount", e.target.value)
                            }
                            className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                        />
                        {errors.base_amount && (
                            <p className="mt-1 text-xs text-rose-600">
                                {errors.base_amount}
                            </p>
                        )}
                    </div>
                    <div>
                        <label className="mb-1 block text-xs font-medium text-slate-700">
                            Biaya Tambahan (Rp)
                        </label>
                        <input
                            type="number"
                            min={0}
                            value={data.extra_amount}
                            onChange={(e) =>
                                setData("extra_amount", e.target.value)
                            }
                            className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                        />
                    </div>
                    <div>
                        <label className="mb-1 block text-xs font-medium text-slate-700">
                            Diskon / Potongan (Rp)
                        </label>
                        <input
                            type="number"
                            min={0}
                            value={data.discount_amount}
                            onChange={(e) =>
                                setData("discount_amount", e.target.value)
                            }
                            className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                        />
                    </div>
                </div>

                <div>
                    <label className="mb-1 block text-xs font-medium text-slate-700">
                        Catatan (opsional, misal: listrik tambahan)
                    </label>
                    <textarea
                        rows={2}
                        value={data.notes}
                        onChange={(e) => setData("notes", e.target.value)}
                        className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                    />
                </div>

                <div className="flex justify-end gap-2">
                    <Link
                        href="/admin/tagihan"
                        className="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium"
                    >
                        Batal
                    </Link>
                    <button
                        type="submit"
                        disabled={processing}
                        className="rounded-lg bg-slate-900 px-5 py-2 text-sm font-semibold text-white hover:bg-slate-800 disabled:opacity-50"
                    >
                        {processing ? "Menyimpan..." : "Simpan Tagihan"}
                    </button>
                </div>
            </form>
        </AdminLayout>
    );
}

import { Head, useForm } from "@inertiajs/react";
import type { FormEvent } from "react";

interface LoginProps {
    status?: string;
}

export default function Login({ status }: LoginProps) {
    const { data, setData, post, processing, errors, reset } = useForm({
        phone: "",
        password: "",
        remember: false,
    });

    const handleSubmit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        post("/login", {
            onFinish: () => reset("password"),
        });
    };

    return (
        <div className="flex min-h-screen items-center justify-center bg-slate-50 px-4 py-10">
            <Head title="Masuk" />

            <div className="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
                <div className="mb-6 text-center">
                    <h1 className="text-2xl font-bold tracking-tight text-slate-900">
                        KosKu
                    </h1>
                    <p className="mt-1 text-sm text-slate-600">
                        Masuk menggunakan nomor WhatsApp yang terdaftar
                    </p>
                </div>

                {status && (
                    <div className="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-sm text-emerald-700">
                        {status}
                    </div>
                )}

                <form onSubmit={handleSubmit} className="space-y-4">
                    <div>
                        <label
                            htmlFor="phone"
                            className="mb-1.5 block text-sm font-medium text-slate-700"
                        >
                            Nomor WhatsApp
                        </label>
                        <input
                            id="phone"
                            type="tel"
                            inputMode="tel"
                            autoComplete="username"
                            autoFocus
                            placeholder="0812xxxxxxxx atau 62812xxxxxxxx"
                            value={data.phone}
                            onChange={(e) => setData("phone", e.target.value)}
                            className="block w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 shadow-xs transition focus:border-slate-900 focus:ring-2 focus:ring-slate-900/10 focus:outline-none"
                            required
                        />
                        {errors.phone && (
                            <p className="mt-1.5 text-xs text-red-600">
                                {errors.phone}
                            </p>
                        )}
                    </div>

                    <div>
                        <label
                            htmlFor="password"
                            className="mb-1.5 block text-sm font-medium text-slate-700"
                        >
                            Kata Sandi
                        </label>
                        <input
                            id="password"
                            type="password"
                            autoComplete="current-password"
                            placeholder="Masukkan kata sandi"
                            value={data.password}
                            onChange={(e) =>
                                setData("password", e.target.value)
                            }
                            className="block w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 shadow-xs transition focus:border-slate-900 focus:ring-2 focus:ring-slate-900/10 focus:outline-none"
                            required
                        />
                        {errors.password && (
                            <p className="mt-1.5 text-xs text-red-600">
                                {errors.password}
                            </p>
                        )}
                    </div>

                    <label className="flex items-center gap-2 text-sm text-slate-600">
                        <input
                            type="checkbox"
                            checked={data.remember}
                            onChange={(e) =>
                                setData("remember", e.target.checked)
                            }
                            className="h-4 w-4 rounded border-slate-300 text-slate-900 focus:ring-slate-900"
                        />
                        Ingat saya di perangkat ini
                    </label>

                    <button
                        type="submit"
                        disabled={processing}
                        className="w-full rounded-lg bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-800 disabled:cursor-not-allowed disabled:opacity-60"
                    >
                        {processing ? "Memproses..." : "Masuk"}
                    </button>
                </form>

                <p className="mt-6 text-center text-xs text-slate-500">
                    Belum punya akun atau lupa kata sandi? Hubungi pemilik kos.
                </p>
            </div>
        </div>
    );
}

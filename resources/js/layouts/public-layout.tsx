import { Link, usePage } from "@inertiajs/react";
import type { ReactNode } from "react";

interface SharedUser {
    name: string;
    role: string;
}

interface SharedProps {
    auth?: { user?: SharedUser | null };
    flash?: { success?: string | null; error?: string | null };
}

export default function PublicLayout({ children }: { children: ReactNode }) {
    const { auth, flash } = usePage<SharedProps>().props;

    return (
        <div className="flex min-h-screen flex-col bg-slate-50 text-slate-900">
            <header className="sticky top-0 z-30 border-b border-slate-200 bg-white/95 backdrop-blur">
                <div className="mx-auto flex h-16 max-w-6xl items-center justify-between px-4 sm:px-6">
                    <Link
                        href="/"
                        className="text-lg font-bold tracking-tight text-slate-900"
                    >
                        KosKu
                    </Link>

                    <div className="flex items-center gap-3">
                        <Link
                            href="/"
                            className="text-sm font-medium text-slate-600 hover:text-slate-900"
                        >
                            Daftar Kamar
                        </Link>
                        {auth?.user ? (
                            <Link
                                href={
                                    auth.user.role === "admin"
                                        ? "/admin"
                                        : "/penyewa"
                                }
                                className="rounded-lg bg-slate-900 px-3.5 py-2 text-sm font-medium text-white hover:bg-slate-800"
                            >
                                Dashboard
                            </Link>
                        ) : (
                            <Link
                                href="/login"
                                className="rounded-lg bg-slate-900 px-3.5 py-2 text-sm font-medium text-white hover:bg-slate-800"
                            >
                                Masuk
                            </Link>
                        )}
                    </div>
                </div>
            </header>

            <main className="mx-auto w-full max-w-6xl flex-1 px-4 py-6 sm:px-6 sm:py-8">
                {flash?.success && (
                    <div className="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                        {flash.success}
                    </div>
                )}
                {flash?.error && (
                    <div className="mb-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                        {flash.error}
                    </div>
                )}
                {children}
            </main>

            <footer className="border-t border-slate-200 bg-white py-6 text-center text-xs text-slate-500">
                KosKu — Manajemen & Pembayaran Kos-Kosan (WIB)
            </footer>
        </div>
    );
}

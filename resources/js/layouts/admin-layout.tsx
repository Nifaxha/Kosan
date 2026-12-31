import { Link, router, usePage } from "@inertiajs/react";
import type { ReactNode } from "react";

interface SharedProps {
    auth: { user: { name: string; phone: string } };
    flash?: { success?: string | null; error?: string | null };
}

const navItems = [
    { href: "/admin", label: "Ringkasan" },
    { href: "/admin/kamar", label: "Kamar" },
    { href: "/admin/fasilitas", label: "Fasilitas" },
    { href: "/admin/survei", label: "Survei" },
    { href: "/admin/penyewa", label: "Penyewa" },
    { href: "/admin/kontrak", label: "Kontrak" },
    { href: "/admin/tagihan", label: "Tagihan" },
    { href: "/admin/keluhan", label: "Keluhan" },
    { href: "/admin/notifikasi", label: "Log WA" },
    { href: "/admin/pengaturan", label: "Pengaturan" },
    { href: "/", label: "Lihat Publik" },
];

export default function AdminLayout({
    title,
    children,
}: {
    title: string;
    children: ReactNode;
}) {
    const page = usePage<SharedProps>();
    const { auth, flash } = page.props;
    const currentUrl = page.url.split("?")[0];

    return (
        <div className="min-h-screen bg-slate-50 text-slate-900">
            <header className="sticky top-0 z-30 border-b border-slate-200 bg-white">
                <div className="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-3 px-4 py-3 sm:px-6">
                    <div className="flex items-center gap-4">
                        <Link
                            href="/admin"
                            className="text-lg font-bold text-slate-900"
                        >
                            KosKu{" "}
                            <span className="text-xs font-semibold text-amber-600">
                                Admin
                            </span>
                        </Link>
                        <nav className="flex flex-wrap items-center gap-1">
                            {navItems.map((item) => {
                                const active =
                                    item.href === "/admin"
                                        ? currentUrl === "/admin"
                                        : item.href !== "/" &&
                                          currentUrl.startsWith(item.href);

                                return (
                                    <Link
                                        key={item.href}
                                        href={item.href}
                                        className={`rounded-lg px-3 py-1.5 text-sm font-medium transition ${
                                            active
                                                ? "bg-slate-900 text-white"
                                                : "text-slate-600 hover:bg-slate-100 hover:text-slate-900"
                                        }`}
                                    >
                                        {item.label}
                                    </Link>
                                );
                            })}
                        </nav>
                    </div>

                    <div className="flex items-center gap-3">
                        <span className="hidden text-xs text-slate-600 sm:inline">
                            {auth.user.name}
                        </span>
                        <button
                            type="button"
                            onClick={() => router.post("/logout")}
                            className="rounded-lg border border-slate-300 px-3 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-100"
                        >
                            Keluar
                        </button>
                    </div>
                </div>
            </header>

            <main className="mx-auto max-w-7xl px-4 py-6 sm:px-6">
                <h1 className="mb-5 text-2xl font-bold tracking-tight text-slate-900">
                    {title}
                </h1>

                {flash?.success && (
                    <div className="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                        {flash.success}
                    </div>
                )}
                {flash?.error && (
                    <div className="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                        {flash.error}
                    </div>
                )}

                {children}
            </main>
        </div>
    );
}

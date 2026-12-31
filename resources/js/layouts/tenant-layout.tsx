import { Link, router, usePage } from "@inertiajs/react";
import type { ReactNode } from "react";

interface SharedProps {
    auth: { user: { name: string; phone: string } };
    flash?: { success?: string | null; error?: string | null };
}

const navItems = [
    { href: "/penyewa", label: "Beranda" },
    { href: "/penyewa/tagihan", label: "Tagihan" },
    { href: "/penyewa/keluhan", label: "Keluhan" },
    { href: "/penyewa/kontrak", label: "Kontrak" },
    { href: "/penyewa/profil", label: "Profil" },
];

export default function TenantLayout({
    title,
    children,
}: {
    title: string;
    children: ReactNode;
}) {
    const page = usePage<SharedProps>();
    const { auth, flash } = page.props;
    const currentUrl = page.url.split("?")[0];

    const isActive = (href: string) =>
        href === "/penyewa"
            ? currentUrl === "/penyewa"
            : currentUrl.startsWith(href);

    return (
        <div className="min-h-screen bg-slate-50 pb-20 text-slate-900 sm:pb-8">
            <header className="sticky top-0 z-30 border-b border-slate-200 bg-white">
                <div className="mx-auto flex h-14 max-w-3xl items-center justify-between px-4">
                    <div className="flex items-center gap-5">
                        <Link
                            href="/penyewa"
                            className="text-base font-bold text-slate-900"
                        >
                            KosKu{" "}
                            <span className="text-xs font-semibold text-emerald-600">
                                Penyewa
                            </span>
                        </Link>
                        <nav className="hidden items-center gap-1 sm:flex">
                            {navItems.map((item) => (
                                <Link
                                    key={item.href}
                                    href={item.href}
                                    className={`rounded-lg px-3 py-1.5 text-sm font-medium ${
                                        isActive(item.href)
                                            ? "bg-slate-900 text-white"
                                            : "text-slate-600 hover:bg-slate-100"
                                    }`}
                                >
                                    {item.label}
                                </Link>
                            ))}
                        </nav>
                    </div>

                    <div className="flex items-center gap-3">
                        <span className="hidden text-xs text-slate-500 sm:inline">
                            {auth.user.name}
                        </span>
                        <button
                            type="button"
                            onClick={() => router.post("/logout")}
                            className="rounded-lg border border-slate-300 px-3 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-100"
                        >
                            Keluar
                        </button>
                    </div>
                </div>
            </header>

            <main className="mx-auto max-w-3xl px-4 py-5">
                <h1 className="mb-4 text-xl font-bold tracking-tight text-slate-900 sm:text-2xl">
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

            <nav className="fixed inset-x-0 bottom-0 z-30 border-t border-slate-200 bg-white sm:hidden">
                <div className="grid grid-cols-3">
                    {navItems.map((item) => (
                        <Link
                            key={item.href}
                            href={item.href}
                            className={`py-3 text-center text-xs font-semibold ${
                                isActive(item.href)
                                    ? "text-slate-900"
                                    : "text-slate-500"
                            }`}
                        >
                            {item.label}
                        </Link>
                    ))}
                </div>
            </nav>
        </div>
    );
}

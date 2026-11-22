import { Link, router, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { useEffect, useState } from 'react';
import { cn } from '@/lib/utils';

const NAVIGATION: { group: string; items: { href: string; label: string }[] }[] = [
    { group: 'Ringkasan', items: [{ href: '/admin', label: 'Dashboard' }] },
    {
        group: 'Operasional',
        items: [
            { href: '/admin/booking', label: 'Booking' },
            { href: '/admin/pembayaran', label: 'Pembayaran' },
            { href: '/admin/pelanggan', label: 'Pelanggan' },
        ],
    },
    {
        group: 'Jadwal',
        items: [
            { href: '/admin/fotografer', label: 'Owner & tim fotografer' },
            { href: '/admin/libur-fotografer', label: 'Libur fotografer' },
            { href: '/admin/libur-studio', label: 'Hari libur studio' },
            { href: '/admin/pengaturan', label: 'Jam operasional' },
        ],
    },
    {
        group: 'Katalog foto',
        items: [
            { href: '/admin/layanan', label: 'Layanan' },
            { href: '/admin/paket', label: 'Paket' },
            { href: '/admin/tema', label: 'Tema foto' },
            { href: '/admin/add-on', label: 'Add-on' },
            { href: '/admin/mua', label: 'MUA partner' },
        ],
    },
    {
        group: 'Frame & cafe',
        items: [
            { href: '/admin/frame', label: 'Katalog frame' },
            { href: '/admin/cafe', label: 'Foto cafe Piyee' },
        ],
    },
    {
        group: 'Konten situs',
        items: [
            { href: '/admin/galeri', label: 'Galeri' },
            { href: '/admin/faq', label: 'FAQ' },
            { href: '/admin/testimoni', label: 'Testimoni' },
        ],
    },
    { group: 'Sistem', items: [{ href: '/admin/pengguna', label: 'Pengguna admin' }] },
];

function isActive(url: string, href: string): boolean {
    const path = url.split('?')[0];

    return href === '/admin' ? path === '/admin' : path === href || path.startsWith(`${href}/`);
}

function Flash() {
    const { flash } = usePage().props;
    const [visible, setVisible] = useState<{ type: 'success' | 'error'; text: string } | null>(null);

    useEffect(() => {
        if (flash?.success) setVisible({ type: 'success', text: flash.success });
        else if (flash?.error) setVisible({ type: 'error', text: flash.error });
        else return;

        const timer = window.setTimeout(() => setVisible(null), 4500);

        return () => window.clearTimeout(timer);
    }, [flash]);

    if (!visible) return null;

    return (
        <div
            role="status"
            className={cn(
                'fixed right-4 bottom-4 z-50 max-w-sm rounded-[10px] px-4 py-3 text-sm font-bold shadow-lg',
                visible.type === 'success' ? 'bg-brand text-white' : 'bg-red-600 text-white',
            )}
        >
            {visible.text}
        </div>
    );
}

export default function AdminLayout({ children }: { children: ReactNode }) {
    const { url, props } = usePage();
    const user = props.auth.user;
    const [open, setOpen] = useState(false);

    useEffect(() => setOpen(false), [url]);

    return (
        <div className="min-h-screen bg-[#f5f1ec] text-brand lg:grid lg:grid-cols-[250px_minmax(0,1fr)]">
            <aside
                className={cn(
                    'fixed inset-y-0 left-0 z-40 w-[250px] overflow-y-auto bg-brand text-white transition-transform lg:sticky lg:top-0 lg:h-screen lg:translate-x-0',
                    open ? 'translate-x-0' : '-translate-x-full',
                )}
            >
                <Link href="/admin" className="flex items-center gap-3 px-5 py-5">
                    <img src="/images/logo.webp" alt="" className="h-10 w-auto" />
                    <span className="leading-tight font-bold">
                        Rumah Foto
                        <span className="block text-xs font-medium text-brand-muted">Panel admin</span>
                    </span>
                </Link>
                <nav aria-label="Menu admin" className="px-3 pb-6">
                    {NAVIGATION.map((section) => (
                        <div key={section.group} className="mt-4">
                            <p className="px-3 text-[11px] font-bold tracking-wider text-brand-muted/80 uppercase">{section.group}</p>
                            <ul className="mt-1">
                                {section.items.map((item) => (
                                    <li key={item.href}>
                                        <Link
                                            href={item.href}
                                            className={cn(
                                                'block rounded-md px-3 py-2 text-sm font-medium transition-colors',
                                                isActive(url, item.href) ? 'bg-white font-bold text-brand' : 'text-white/90 hover:bg-white/10',
                                            )}
                                        >
                                            {item.label}
                                        </Link>
                                    </li>
                                ))}
                            </ul>
                        </div>
                    ))}
                </nav>
            </aside>
            {open && <button type="button" aria-label="Tutup menu" className="fixed inset-0 z-30 bg-black/40 lg:hidden" onClick={() => setOpen(false)} />}

            <div className="min-w-0">
                <header className="sticky top-0 z-20 flex h-16 items-center justify-between gap-3 border-b border-brand/10 bg-white px-4 lg:px-8">
                    <button
                        type="button"
                        onClick={() => setOpen(true)}
                        className="inline-flex size-10 items-center justify-center rounded-md lg:hidden"
                        aria-label="Buka menu"
                    >
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path d="M4 7h16M4 12h16M4 17h16" stroke="currentColor" strokeWidth="2" strokeLinecap="round" />
                        </svg>
                    </button>
                    <a href="/" target="_blank" rel="noreferrer" className="hidden text-sm font-bold underline-offset-4 hover:underline sm:block">
                        Lihat situs ↗
                    </a>
                    <div className="flex items-center gap-3">
                        <span className="hidden text-right text-sm leading-tight sm:block">
                            <span className="block font-bold">{user?.name}</span>
                            <span className="block text-xs font-medium text-brand/60">{user?.email}</span>
                        </span>
                        <button
                            type="button"
                            onClick={() => router.post('/logout')}
                            className="h-9 rounded-[10px] border border-brand/30 px-3 text-sm font-bold hover:border-brand"
                        >
                            Keluar
                        </button>
                    </div>
                </header>
                <main className="px-4 py-6 lg:px-8 lg:py-8">{children}</main>
            </div>
            <Flash />
        </div>
    );
}

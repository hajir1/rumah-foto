import { Head, Link, router } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import StatusBadge from '@/components/admin/status-badge';
import { formatRupiah, whatsappLink } from '@/lib/format';
import { formatDate } from '@/lib/pricing';

type DashboardProps = {
    stats: {
        todaySessions: number;
        weekSessions: number;
        dpThisMonth: number;
        balanceThisMonth: number;
        outstanding: number;
        outstandingCount: number;
        pendingDp: number;
    };
    nextDays: { date: string; total: number }[];
    today: {
        code: string;
        time: string;
        customer: string;
        phone: string;
        service: string;
        photographer: string | null;
        location: string;
        status: string;
        statusLabel: string;
        balance: number;
    }[];
    recentPayments: { id: number; code: string | null; type: string; method: string; amount: number; paidAt: string | null }[];
};

const short = new Intl.DateTimeFormat('id-ID', { weekday: 'short', day: 'numeric', timeZone: 'Asia/Jakarta' });
const dateTime = new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium', timeStyle: 'short', timeZone: 'Asia/Jakarta' });

function Stat({ label, value, hint }: { label: string; value: string; hint?: string }) {
    return (
        <div className="rounded-[10px] bg-white p-5 shadow-sm ring-1 ring-brand/10">
            <p className="text-sm font-medium text-brand/70">{label}</p>
            <p className="mt-1 text-[26px] leading-tight font-bold">{value}</p>
            {hint && <p className="mt-1 text-xs font-medium text-brand/60">{hint}</p>}
        </div>
    );
}

export default function Dashboard({ stats, nextDays, today, recentPayments }: DashboardProps) {
    const [code, setCode] = useState('');
    const max = Math.max(1, ...nextDays.map((day) => day.total));

    const findBooking = (event: FormEvent) => {
        event.preventDefault();
        if (code.trim()) router.get('/admin/booking', { search: code.trim().toUpperCase() });
    };

    return (
        <>
            <Head title="Dashboard" />
            <div className="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
                <div>
                    <h1 className="text-[28px] leading-display font-bold">Dashboard</h1>
                    <p className="mt-1 font-medium text-brand/70">{formatDate(new Date().toISOString().slice(0, 10))}</p>
                </div>
                <form onSubmit={findBooking} className="flex w-full gap-2 lg:w-auto" role="search">
                    <label htmlFor="booking-code" className="sr-only">
                        Kode booking
                    </label>
                    <input
                        id="booking-code"
                        value={code}
                        onChange={(event) => setCode(event.target.value)}
                        placeholder="Kode booking, mis. RFS-20261109-AB12"
                        className="h-11 w-full rounded-[10px] border border-brand/20 bg-white px-3 font-medium lg:w-80"
                    />
                    <button type="submit" className="h-11 shrink-0 rounded-[10px] bg-brand px-4 font-bold text-white">
                        Cari & lunasi
                    </button>
                </form>
            </div>

            <div className="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <Stat label="Sesi hari ini" value={String(stats.todaySessions)} hint={`${stats.weekSessions} sesi dalam 7 hari`} />
                <Stat label="DP masuk bulan ini" value={formatRupiah(stats.dpThisMonth)} hint="Online via Midtrans" />
                <Stat label="Pelunasan bulan ini" value={formatRupiah(stats.balanceThisMonth)} hint="Dibayar di studio" />
                <Stat label="Sisa tagihan berjalan" value={formatRupiah(stats.outstanding)} hint={`${stats.outstandingCount} booking belum lunas · ${stats.pendingDp} menunggu DP`} />
            </div>

            <div className="mt-6 grid gap-6 xl:grid-cols-[minmax(0,1fr)_minmax(0,360px)]">
                <section className="rounded-[10px] bg-white p-5 shadow-sm ring-1 ring-brand/10">
                    <div className="flex items-center justify-between gap-3">
                        <h2 className="text-lg font-bold">Jadwal hari ini</h2>
                        <Link href="/admin/booking?period=today" className="text-sm font-bold underline underline-offset-2">
                            Semua booking hari ini
                        </Link>
                    </div>
                    {today.length === 0 ? (
                        <p className="mt-6 text-center font-medium text-brand/60">Belum ada sesi hari ini.</p>
                    ) : (
                        <ul className="mt-4 divide-y divide-brand/10">
                            {today.map((booking) => (
                                <li key={booking.code} className="flex flex-wrap items-center gap-x-4 gap-y-1 py-3">
                                    <span className="w-24 font-bold tabular-nums">{booking.time}</span>
                                    <div className="min-w-0 flex-1">
                                        <Link href={`/admin/booking/${booking.code}`} className="font-bold underline-offset-2 hover:underline">
                                            {booking.customer}
                                        </Link>
                                        <p className="truncate text-sm font-medium text-brand/70">
                                            {booking.service} · {booking.photographer} · {booking.location === 'outdoor' ? 'Outdoor' : 'Studio'}
                                        </p>
                                    </div>
                                    <StatusBadge value={booking.status} label={booking.statusLabel} />
                                    {booking.balance > 0 && booking.status === 'dp_paid' && (
                                        <span className="text-sm font-bold">Sisa {formatRupiah(booking.balance)}</span>
                                    )}
                                    <a href={whatsappLink(booking.phone.replace(/^0/, '62'))} target="_blank" rel="noreferrer" className="text-sm font-bold underline">
                                        WA
                                    </a>
                                </li>
                            ))}
                        </ul>
                    )}
                </section>

                <div className="space-y-6">
                    <section className="rounded-[10px] bg-white p-5 shadow-sm ring-1 ring-brand/10">
                        <h2 className="text-lg font-bold">Sesi 14 hari ke depan</h2>
                        <div className="mt-4 flex h-36 items-end gap-1.5" role="img" aria-label="Jumlah sesi per hari untuk 14 hari ke depan">
                            {nextDays.map((day) => (
                                <div key={day.date} className="flex flex-1 flex-col items-center gap-1" title={`${formatDate(day.date)}: ${day.total} sesi`}>
                                    <span className="text-[10px] font-bold">{day.total || ''}</span>
                                    <div className="w-full rounded-t bg-brand-light" style={{ height: `${(day.total / max) * 100}px`, minHeight: day.total ? 4 : 1 }} />
                                    <span className="text-[9px] font-medium whitespace-nowrap text-brand/60">{short.format(new Date(`${day.date}T00:00:00+07:00`)).split(' ')[1]}</span>
                                </div>
                            ))}
                        </div>
                    </section>

                    <section className="rounded-[10px] bg-white p-5 shadow-sm ring-1 ring-brand/10">
                        <div className="flex items-center justify-between">
                            <h2 className="text-lg font-bold">Pembayaran terakhir</h2>
                            <Link href="/admin/pembayaran" className="text-sm font-bold underline underline-offset-2">
                                Semua
                            </Link>
                        </div>
                        <ul className="mt-3 divide-y divide-brand/10 text-sm">
                            {recentPayments.map((payment) => (
                                <li key={payment.id} className="flex items-center justify-between gap-3 py-2.5">
                                    <span className="min-w-0">
                                        <Link href={`/admin/booking/${payment.code}`} className="block truncate font-bold">
                                            {payment.code}
                                        </Link>
                                        <span className="text-xs font-medium text-brand/60">
                                            {payment.type} · {payment.method} · {payment.paidAt ? dateTime.format(new Date(payment.paidAt)) : ''}
                                        </span>
                                    </span>
                                    <span className="font-bold whitespace-nowrap">{formatRupiah(payment.amount)}</span>
                                </li>
                            ))}
                            {recentPayments.length === 0 && <li className="py-4 text-center font-medium text-brand/60">Belum ada pembayaran.</li>}
                        </ul>
                    </section>
                </div>
            </div>
        </>
    );
}

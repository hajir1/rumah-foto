import { Head, router, usePage } from '@inertiajs/react';
import { useCallback, useEffect, useState } from 'react';
import Container from '@/components/container';
import PageBanner from '@/components/page-banner';
import PrimaryButton from '@/components/primary-button';
import { formatRupiah, whatsappLink } from '@/lib/format';
import { formatDate, formatMinutes } from '@/lib/pricing';
import { cn } from '@/lib/utils';

type Status = 'pending_payment' | 'dp_paid' | 'paid' | 'completed' | 'cancelled' | 'expired';

type BookingStatusProps = {
    booking: {
        code: string;
        status: Status;
        statusLabel: string;
        service: string;
        package: string;
        photographer: string | null;
        theme: string | null;
        location: 'indoor' | 'outdoor';
        locationAddress: string | null;
        date: string;
        startTime: string;
        endTime: string;
        sessionMinutes: number;
        prepMinutes: number;
        peopleCount: number;
        printCount: number;
        lines: { key: string; label: string; quantity: number; amount: number }[];
        total: number;
        dp: number;
        dpPercent: number;
        paid: number;
        balance: number;
        expiresAt: string | null;
        customerName: string;
    };
    payment: { configured: boolean; snapToken: string | null; clientKey: string | null; scriptUrl: string };
};

type SnapResult = Record<string, unknown>;

declare global {
    interface Window {
        snap?: {
            pay: (
                token: string,
                callbacks: { onSuccess?: (r: SnapResult) => void; onPending?: (r: SnapResult) => void; onError?: (r: SnapResult) => void; onClose?: () => void },
            ) => void;
        };
    }
}

function useCountdown(target: string | null): number {
    const [left, setLeft] = useState(() => (target ? new Date(target).getTime() - Date.now() : 0));

    useEffect(() => {
        if (!target) return;
        const timer = window.setInterval(() => setLeft(new Date(target).getTime() - Date.now()), 1000);

        return () => window.clearInterval(timer);
    }, [target]);

    return Math.max(0, left);
}

/** Loads Midtrans snap.js once, with the public client key. */
function useSnapScript(url: string, clientKey: string | null, enabled: boolean): boolean {
    const [ready, setReady] = useState(() => typeof window !== 'undefined' && !!window.snap);

    useEffect(() => {
        if (!enabled || !clientKey || window.snap) return;

        const script = document.createElement('script');
        script.src = url;
        script.dataset.clientKey = clientKey;
        script.async = true;
        script.onload = () => setReady(true);
        document.body.appendChild(script);
    }, [url, clientKey, enabled]);

    return ready;
}

export default function BookingStatus({ booking, payment }: BookingStatusProps) {
    const { site } = usePage().props;
    const pending = booking.status === 'pending_payment';
    const left = useCountdown(pending ? booking.expiresAt : null);
    const expired = booking.status === 'expired' || (pending && left === 0);
    const minutes = String(Math.floor(left / 60000)).padStart(2, '0');
    const seconds = String(Math.floor((left % 60000) / 1000)).padStart(2, '0');
    const snapReady = useSnapScript(payment.scriptUrl, payment.clientKey, pending && !!payment.snapToken);
    const [waiting, setWaiting] = useState(false);
    const message = `Halo Rumah Foto, saya ${booking.customerName} dengan kode booking ${booking.code} (${formatDate(booking.date)}, ${booking.startTime}).`;

    // After paying, the status changes only when Midtrans notifies the server: poll the page for a minute.
    useEffect(() => {
        if (!waiting || !pending) return;

        let rounds = 0;
        const timer = window.setInterval(() => {
            rounds += 1;
            router.reload({ only: ['booking'] });
            if (rounds >= 12) {
                window.clearInterval(timer);
                setWaiting(false);
            }
        }, 5000);

        return () => window.clearInterval(timer);
    }, [waiting, pending]);

    const pay = useCallback(() => {
        if (!payment.snapToken || !window.snap) return;

        window.snap.pay(payment.snapToken, {
            onSuccess: () => setWaiting(true),
            onPending: () => setWaiting(true),
            onClose: () => router.reload({ only: ['booking'] }),
        });
    }, [payment.snapToken]);

    const confirmed = ['dp_paid', 'paid', 'completed'].includes(booking.status);

    return (
        <>
            <Head title={`Booking ${booking.code}`} />
            <PageBanner title="Status Booking" description={`Kode booking Anda: ${booking.code}`} />

            <Container className="grid max-w-[1100px] gap-8 py-[46px] lg:grid-cols-[minmax(0,1fr)_minmax(0,380px)]">
                <div className="space-y-6">
                    <div className={cn('rounded-[10px] p-5', expired ? 'bg-red-50 text-red-800' : pending ? 'bg-cream' : 'bg-brand text-white')}>
                        <p className="text-sm font-bold uppercase">{expired ? 'Kedaluwarsa' : booking.statusLabel}</p>
                        {pending && !expired && (
                            <>
                                <p className="mt-2 text-[40px] leading-none font-bold tabular-nums">
                                    {minutes}:{seconds}
                                </p>
                                <p className="mt-2 font-medium">
                                    Jadwal fotografer sedang ditahan. Bayar DP {booking.dpPercent}% sebelum waktu habis agar jadwal tidak dilepas.
                                </p>
                                {waiting && (
                                    <p className="mt-3 rounded-md bg-white p-3 text-sm font-bold" role="status">
                                        Menunggu konfirmasi dari Midtrans… halaman ini diperbarui otomatis.
                                    </p>
                                )}
                            </>
                        )}
                        {confirmed && (
                            <div className="mt-2 font-medium">
                                <p>
                                    DP sudah kami terima. Simpan kode booking <strong className="font-bold">{booking.code}</strong>.
                                </p>
                                {booking.balance > 0 && (
                                    <p className="mt-1">
                                        Sisa {formatRupiah(booking.balance)} dibayar saat Anda datang ke Rumah Foto. Tunjukkan kode booking ini kepada staf kami.
                                    </p>
                                )}
                            </div>
                        )}
                        {expired && <p className="mt-2 font-medium">Waktu pembayaran DP habis dan jadwal sudah dilepas. Silakan booking ulang.</p>}
                    </div>

                    <dl className="divide-y divide-brand/10 rounded-[10px] border border-brand bg-white">
                        {[
                            ['Layanan', `${booking.service} – ${booking.package}`],
                            ['Fotografer', booking.photographer ?? '-'],
                            ['Lokasi', booking.location === 'outdoor' ? `Outdoor · ${booking.locationAddress}` : `Studio Rumah Foto${booking.theme ? ` · ${booking.theme}` : ''}`],
                            ['Tanggal', formatDate(booking.date)],
                            ['Jam sesi', `${booking.startTime} – ${booking.endTime} (${formatMinutes(booking.sessionMinutes)})`],
                            ...(booking.prepMinutes > 0 ? [['Makeup', `Mohon datang ${formatMinutes(booking.prepMinutes)} lebih awal`]] : []),
                            ['Jumlah orang', `${booking.peopleCount} orang`],
                            ['Cetak foto', booking.printCount > 0 ? `${booking.printCount} lembar` : 'File digital'],
                        ].map(([term, value]) => (
                            <div key={term} className="flex justify-between gap-4 px-5 py-3">
                                <dt className="font-medium text-brand/70">{term}</dt>
                                <dd className="text-right font-bold">{value}</dd>
                            </div>
                        ))}
                    </dl>
                </div>

                <aside className="space-y-4">
                    <div className="rounded-[10px] bg-brand p-5 text-white">
                        <h2 className="text-lg font-bold">Rincian biaya</h2>
                        <ul className="mt-3 space-y-2 text-sm font-medium">
                            {booking.lines.map((line) => (
                                <li key={line.key} className="flex justify-between gap-4">
                                    <span className="text-brand-muted">
                                        {line.label}
                                        {line.quantity > 1 && ` × ${line.quantity}`}
                                    </span>
                                    <span>{formatRupiah(line.amount)}</span>
                                </li>
                            ))}
                        </ul>
                        <p className="mt-4 flex items-end justify-between border-t border-white/20 pt-4">
                            <span>Total</span>
                            <span className="text-[26px] leading-none font-bold">{formatRupiah(booking.total)}</span>
                        </p>
                        <div className="mt-4 space-y-1 rounded-md bg-white p-3 text-sm font-medium text-brand">
                            <p className="flex justify-between gap-3 font-bold">
                                <span>DP {booking.dpPercent}% (online)</span>
                                <span>{formatRupiah(booking.dp)}</span>
                            </p>
                            <p className="flex justify-between gap-3">
                                <span>Sudah dibayar</span>
                                <span>{formatRupiah(booking.paid)}</span>
                            </p>
                            <p className="flex justify-between gap-3">
                                <span>Sisa, dibayar di studio</span>
                                <span>{formatRupiah(booking.balance)}</span>
                            </p>
                        </div>
                    </div>

                    {pending && !expired && (
                        <>
                            {payment.snapToken ? (
                                <button
                                    type="button"
                                    onClick={pay}
                                    disabled={!snapReady}
                                    className="flex h-[52px] w-full items-center justify-center rounded-[10px] bg-brand font-bold text-white hover:bg-brand-light disabled:opacity-50"
                                >
                                    {snapReady ? `Bayar DP ${formatRupiah(booking.dp)}` : 'Memuat pembayaran…'}
                                </button>
                            ) : (
                                <p className="rounded-[10px] bg-cream p-4 text-sm font-medium">
                                    {payment.configured
                                        ? 'Pembayaran online sedang tidak tersedia. Muat ulang halaman ini beberapa saat lagi, atau hubungi admin.'
                                        : 'Pembayaran online belum diaktifkan. Hubungi admin lewat WhatsApp untuk pembayaran DP.'}
                                </p>
                            )}
                            <p className="text-sm font-medium text-brand/80">
                                Pembayaran DP diproses Midtrans: virtual account bank, QRIS, e-wallet, atau kartu. Kami tidak menyimpan data kartu Anda.
                            </p>
                        </>
                    )}

                    <PrimaryButton href={whatsappLink(site.whatsapp, message)} external className="w-full">
                        Hubungi admin via WhatsApp
                    </PrimaryButton>
                </aside>
            </Container>
        </>
    );
}

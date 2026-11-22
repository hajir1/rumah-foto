import { Head, Link, router, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import StatusBadge from '@/components/admin/status-badge';
import { formatRupiah, whatsappLink } from '@/lib/format';
import { formatDate, formatMinutes } from '@/lib/pricing';

type Payment = {
    id: number;
    type: string;
    method: string;
    amount: number;
    status: string;
    reference: string | null;
    note: string | null;
    recordedBy: string | null;
    paidAt: string | null;
    createdAt: string;
};

type BookingShowProps = {
    booking: {
        code: string;
        status: string;
        statusLabel: string;
        createdAt: string;
        expiresAt: string | null;
        date: string;
        startTime: string;
        endTime: string;
        prepMinutes: number;
        service: string;
        package: string;
        photographer: string | null;
        theme: string | null;
        location: 'indoor' | 'outdoor';
        locationAddress: string | null;
        peopleCount: number;
        printCount: number;
        notes: string | null;
        consentSocial: boolean;
        lines: { key: string; label: string; quantity: number; amount: number }[];
        total: number;
        dp: number;
        paid: number;
        balance: number;
        customer: { name: string; email: string; phone: string };
        payments: Payment[];
    };
    methods: { value: string; label: string }[];
    canRecordBalance: boolean;
    canComplete: boolean;
    canCancel: boolean;
};

const dateTime = new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium', timeStyle: 'short', timeZone: 'Asia/Jakarta' });
const PAYMENT_STATUS: Record<string, string> = { paid: 'Lunas', pending: 'Menunggu', failed: 'Gagal' };

export default function BookingShow({ booking, methods, canRecordBalance, canComplete, canCancel }: BookingShowProps) {
    const form = useForm({ method: methods[0]?.value ?? 'cash', amount: String(booking.balance), note: '' });

    const recordBalance = (event: FormEvent) => {
        event.preventDefault();
        if (window.confirm(`Catat pelunasan ${formatRupiah(Number(form.data.amount))} untuk ${booking.code}?`)) {
            form.post(`/admin/booking/${booking.code}/pelunasan`, { preserveScroll: true });
        }
    };

    const action = (path: string, question: string) => {
        if (window.confirm(question)) router.post(`/admin/booking/${booking.code}/${path}`, {}, { preserveScroll: true });
    };

    const detail: [string, string][] = [
        ['Layanan', `${booking.service} – ${booking.package}`],
        ['Fotografer', booking.photographer ?? '-'],
        ['Lokasi', booking.location === 'outdoor' ? `Outdoor · ${booking.locationAddress}` : `Studio${booking.theme ? ` · tema ${booking.theme}` : ''}`],
        ['Jadwal', `${formatDate(booking.date)}, ${booking.startTime}–${booking.endTime}`],
        ...(booking.prepMinutes > 0 ? ([['Makeup', `Datang ${formatMinutes(booking.prepMinutes)} lebih awal`]] as [string, string][]) : []),
        ['Jumlah orang', `${booking.peopleCount} orang`],
        ['Cetak', booking.printCount > 0 ? `${booking.printCount} lembar` : 'File digital'],
        ['Izin unggah medsos', booking.consentSocial ? 'Ya' : 'Tidak'],
        ['Dibuat', dateTime.format(new Date(booking.createdAt))],
    ];

    return (
        <>
            <Head title={`Booking ${booking.code}`} />
            <Link href="/admin/booking" className="text-sm font-bold underline-offset-4 hover:underline">
                ← Booking
            </Link>
            <div className="mt-2 flex flex-wrap items-center gap-3">
                <h1 className="text-[28px] leading-display font-bold">{booking.code}</h1>
                <StatusBadge value={booking.status} label={booking.statusLabel} />
            </div>

            <div className="mt-6 grid gap-6 xl:grid-cols-[minmax(0,1fr)_minmax(0,380px)]">
                <div className="space-y-6">
                    <section className="rounded-[10px] bg-white p-5 shadow-sm ring-1 ring-brand/10">
                        <h2 className="text-lg font-bold">Detail sesi</h2>
                        <dl className="mt-3 divide-y divide-brand/10 text-sm">
                            {detail.map(([term, value]) => (
                                <div key={term} className="flex justify-between gap-4 py-2.5">
                                    <dt className="font-medium text-brand/70">{term}</dt>
                                    <dd className="text-right font-bold">{value}</dd>
                                </div>
                            ))}
                        </dl>
                        {booking.notes && (
                            <p className="mt-3 rounded-md bg-cream p-3 text-sm font-medium">
                                <strong>Catatan pelanggan:</strong> {booking.notes}
                            </p>
                        )}
                    </section>

                    <section className="rounded-[10px] bg-white p-5 shadow-sm ring-1 ring-brand/10">
                        <h2 className="text-lg font-bold">Riwayat pembayaran</h2>
                        <div className="mt-3 overflow-x-auto">
                            <table className="w-full text-left text-sm">
                                <thead className="text-xs text-brand/60 uppercase">
                                    <tr>
                                        <th className="py-2 pr-3">Waktu</th>
                                        <th className="py-2 pr-3">Jenis</th>
                                        <th className="py-2 pr-3">Metode</th>
                                        <th className="py-2 pr-3">Nominal</th>
                                        <th className="py-2 pr-3">Status</th>
                                        <th className="py-2">Keterangan</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-brand/10">
                                    {booking.payments.map((payment) => (
                                        <tr key={payment.id}>
                                            <td className="py-2 pr-3 whitespace-nowrap">{dateTime.format(new Date(payment.paidAt ?? payment.createdAt))}</td>
                                            <td className="py-2 pr-3 font-bold">{payment.type}</td>
                                            <td className="py-2 pr-3">{payment.method}</td>
                                            <td className="py-2 pr-3 font-bold whitespace-nowrap">{formatRupiah(payment.amount)}</td>
                                            <td className="py-2 pr-3">{PAYMENT_STATUS[payment.status] ?? payment.status}</td>
                                            <td className="py-2 text-xs font-medium text-brand/70">
                                                {[payment.reference, payment.recordedBy && `oleh ${payment.recordedBy}`, payment.note].filter(Boolean).join(' · ')}
                                            </td>
                                        </tr>
                                    ))}
                                    {booking.payments.length === 0 && (
                                        <tr>
                                            <td colSpan={6} className="py-4 text-center font-medium text-brand/60">
                                                Belum ada pembayaran.
                                            </td>
                                        </tr>
                                    )}
                                </tbody>
                            </table>
                        </div>
                    </section>
                </div>

                <aside className="space-y-6">
                    <section className="rounded-[10px] bg-white p-5 shadow-sm ring-1 ring-brand/10">
                        <h2 className="text-lg font-bold">Pelanggan</h2>
                        <p className="mt-2 font-bold">{booking.customer.name}</p>
                        <p className="text-sm font-medium text-brand/70">{booking.customer.email}</p>
                        <a href={whatsappLink(booking.customer.phone.replace(/^0/, '62'))} target="_blank" rel="noreferrer" className="text-sm font-bold underline">
                            {booking.customer.phone} (WhatsApp)
                        </a>
                    </section>

                    <section className="rounded-[10px] bg-brand p-5 text-white">
                        <h2 className="text-lg font-bold">Tagihan</h2>
                        <ul className="mt-3 space-y-1.5 text-sm font-medium">
                            {booking.lines.map((line) => (
                                <li key={line.key} className="flex justify-between gap-3">
                                    <span className="text-brand-muted">
                                        {line.label}
                                        {line.quantity > 1 && ` × ${line.quantity}`}
                                    </span>
                                    <span>{formatRupiah(line.amount)}</span>
                                </li>
                            ))}
                        </ul>
                        <dl className="mt-4 space-y-1 border-t border-white/20 pt-3 text-sm">
                            <div className="flex justify-between">
                                <dt>Total</dt>
                                <dd className="font-bold">{formatRupiah(booking.total)}</dd>
                            </div>
                            <div className="flex justify-between">
                                <dt>Sudah dibayar</dt>
                                <dd className="font-bold">{formatRupiah(booking.paid)}</dd>
                            </div>
                            <div className="flex justify-between text-lg">
                                <dt className="font-bold">Sisa</dt>
                                <dd className="font-bold">{formatRupiah(booking.balance)}</dd>
                            </div>
                        </dl>
                    </section>

                    {canRecordBalance && (
                        <form onSubmit={recordBalance} className="space-y-3 rounded-[10px] bg-white p-5 shadow-sm ring-1 ring-brand/10" noValidate>
                            <h2 className="text-lg font-bold">Catat pelunasan di studio</h2>
                            <p className="text-sm font-medium text-brand/70">Cocokkan kode booking dengan yang ditunjukkan pelanggan sebelum mencatat.</p>
                            <label className="block text-sm font-bold">
                                Metode
                                <select
                                    value={form.data.method}
                                    onChange={(event) => form.setData('method', event.target.value)}
                                    className="mt-1 h-11 w-full rounded-[10px] border border-brand/20 bg-white px-3 font-medium"
                                >
                                    {methods.map((method) => (
                                        <option key={method.value} value={method.value}>
                                            {method.label}
                                        </option>
                                    ))}
                                </select>
                            </label>
                            <label className="block text-sm font-bold">
                                Nominal
                                <input
                                    type="number"
                                    min={1}
                                    max={booking.balance}
                                    value={form.data.amount}
                                    onChange={(event) => form.setData('amount', event.target.value)}
                                    className="mt-1 h-11 w-full rounded-[10px] border border-brand/20 px-3 font-medium"
                                />
                            </label>
                            {form.errors.amount && <p className="text-sm font-medium text-red-700">{form.errors.amount}</p>}
                            <label className="block text-sm font-bold">
                                Catatan <span className="font-medium text-brand/60">(opsional)</span>
                                <input
                                    value={form.data.note}
                                    onChange={(event) => form.setData('note', event.target.value)}
                                    placeholder="No. referensi transfer, dsb."
                                    className="mt-1 h-11 w-full rounded-[10px] border border-brand/20 px-3 font-medium"
                                />
                            </label>
                            <button type="submit" disabled={form.processing} className="h-11 w-full rounded-[10px] bg-brand font-bold text-white disabled:opacity-50">
                                Simpan pelunasan
                            </button>
                        </form>
                    )}

                    {(canComplete || canCancel) && (
                        <div className="flex flex-col gap-2">
                            {canComplete && (
                                <button
                                    type="button"
                                    onClick={() => action('selesai', 'Tandai sesi ini selesai?')}
                                    className="h-11 rounded-[10px] bg-emerald-700 font-bold text-white"
                                >
                                    Tandai sesi selesai
                                </button>
                            )}
                            {canCancel && (
                                <button
                                    type="button"
                                    onClick={() => action('batal', 'Batalkan booking ini? Jadwal fotografer akan dibuka kembali.')}
                                    className="h-11 rounded-[10px] border border-red-300 font-bold text-red-700"
                                >
                                    Batalkan booking
                                </button>
                            )}
                        </div>
                    )}
                </aside>
            </div>
        </>
    );
}

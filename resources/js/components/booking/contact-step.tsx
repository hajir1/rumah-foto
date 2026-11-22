import type { FormEvent } from 'react';
import PriceSummary from '@/components/booking/price-summary';
import { addMinutes, formatDate, formatMinutes } from '@/lib/pricing';
import { formatRupiah } from '@/lib/format';
import type { BookingConfig, Photographer, Quote, Service, ServicePackage, Theme } from '@/types';

export type ContactForm = {
    name: string;
    email: string;
    phone: string;
    notes: string;
    terms: boolean;
    consent_social: boolean;
};

type ContactStepProps = {
    data: ContactForm;
    errors: Partial<Record<string, string>>;
    processing: boolean;
    setData: <K extends keyof ContactForm>(key: K, value: ContactForm[K]) => void;
    onSubmit: () => void;
    service: Service;
    pkg: ServicePackage;
    config: BookingConfig;
    photographer: Photographer;
    theme: Theme | null;
    quote: Quote;
    date: string;
    startTime: string;
    holdMinutes: number;
};

const input =
    'mt-1.5 h-12 w-full rounded-[10px] border border-brand/30 bg-white px-4 font-medium focus:border-brand focus:ring-2 focus:ring-brand/20 focus:outline-none';

export default function ContactStep(props: ContactStepProps) {
    const { data, errors, processing, setData, onSubmit, service, pkg, config, photographer, theme, quote, date, startTime, holdMinutes } = props;
    const outdoor = config.location === 'outdoor';

    const submit = (event: FormEvent) => {
        event.preventDefault();
        onSubmit();
    };

    const error = (field: string) =>
        errors[field] ? (
            <p className="mt-1 text-sm font-medium text-red-700" role="alert">
                {errors[field]}
            </p>
        ) : null;

    const otherErrors = Object.entries(errors).filter(([field]) => !['name', 'email', 'phone', 'notes', 'terms'].includes(field));

    return (
        <form onSubmit={submit} className="grid gap-8 lg:grid-cols-[minmax(0,1fr)_minmax(0,400px)]" noValidate>
            <div className="space-y-5">
                <div>
                    <label htmlFor="name" className="font-bold">
                        Nama lengkap
                    </label>
                    <input id="name" className={input} value={data.name} onChange={(e) => setData('name', e.target.value)} autoComplete="name" required />
                    {error('name')}
                </div>
                <div className="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label htmlFor="email" className="font-bold">
                            Email
                        </label>
                        <input id="email" type="email" className={input} value={data.email} onChange={(e) => setData('email', e.target.value)} autoComplete="email" required />
                        {error('email')}
                    </div>
                    <div>
                        <label htmlFor="phone" className="font-bold">
                            Nomor WhatsApp
                        </label>
                        <input
                            id="phone"
                            type="tel"
                            inputMode="tel"
                            placeholder="081234567890"
                            className={input}
                            value={data.phone}
                            onChange={(e) => setData('phone', e.target.value)}
                            autoComplete="tel"
                            required
                        />
                        {error('phone')}
                    </div>
                </div>
                <div>
                    <label htmlFor="notes" className="font-bold">
                        Catatan <span className="font-medium text-brand/60">(opsional)</span>
                    </label>
                    <textarea
                        id="notes"
                        rows={3}
                        className={`${input} h-auto py-3`}
                        value={data.notes}
                        onChange={(e) => setData('notes', e.target.value)}
                        placeholder="Konsep, warna baju, atau permintaan khusus"
                    />
                    {error('notes')}
                </div>
                <label className="flex items-start gap-3 font-medium">
                    <input type="checkbox" className="mt-1 size-5 accent-[#764b28]" checked={data.terms} onChange={(e) => setData('terms', e.target.checked)} />
                    <span>
                        Saya menyetujui syarat & ketentuan: jadwal ditahan {holdMinutes} menit untuk pembayaran DP, DP tidak dapat dikembalikan bila
                        batal sepihak, reschedule paling lambat H-1, dan keterlambatan memotong durasi sesi.
                    </span>
                </label>
                {error('terms')}
                <label className="flex items-start gap-3 font-medium">
                    <input
                        type="checkbox"
                        className="mt-1 size-5 accent-[#764b28]"
                        checked={data.consent_social}
                        onChange={(e) => setData('consent_social', e.target.checked)}
                    />
                    <span>Saya mengizinkan Rumah Foto mengunggah hasil foto ke media sosial.</span>
                </label>

                {otherErrors.length > 0 && (
                    <div role="alert" className="rounded-md bg-red-50 p-3 text-sm font-medium text-red-700">
                        {otherErrors.map(([field, message]) => (
                            <p key={field}>{message}</p>
                        ))}
                    </div>
                )}
            </div>

            <aside className="space-y-4 lg:sticky lg:top-[160px] lg:self-start">
                <div className="rounded-[10px] border border-brand bg-white p-5">
                    <h3 className="text-lg font-bold">Ringkasan</h3>
                    <dl className="mt-3 space-y-2 text-sm font-medium">
                        {[
                            ['Paket', `${service.name} – ${pkg.name}`],
                            ['Fotografer', photographer.name],
                            ['Lokasi', outdoor ? config.location_address : `Studio${theme ? ` · ${theme.name}` : ''}`],
                            ['Tanggal', formatDate(date)],
                            ['Jam', `${startTime} – ${addMinutes(startTime, quote.studioMinutes)} (${formatMinutes(quote.studioMinutes)})`],
                            ...(quote.prepMinutes > 0 ? [['Makeup', `Datang ${formatMinutes(quote.prepMinutes)} lebih awal`]] : []),
                        ].map(([term, value]) => (
                            <div key={term} className="flex justify-between gap-4">
                                <dt className="text-brand/70">{term}</dt>
                                <dd className="text-right font-bold">{value}</dd>
                            </div>
                        ))}
                    </dl>
                </div>
                <PriceSummary quote={quote} />
                <div className="rounded-[10px] border border-brand/30 bg-white p-4 text-sm leading-[1.5] font-medium">
                    <p className="font-bold">Catatan pembayaran</p>
                    <ul className="mt-2 list-disc space-y-1 pl-5">
                        <li>
                            Sekarang cukup bayar <strong>DP {quote.dpPercent}% ({formatRupiah(quote.dp)})</strong> secara online lewat Midtrans (VA bank,
                            QRIS, e-wallet, atau kartu).
                        </li>
                        <li>
                            Sisa <strong>{formatRupiah(quote.balance)}</strong> dibayar langsung di Rumah Foto saat Anda datang (tunai, transfer, QRIS, atau
                            kartu){outdoor ? ', atau kepada tim kami di lokasi' : ''}.
                        </li>
                        <li>Pelunasan dicocokkan dengan kode booking yang Anda terima setelah DP berhasil.</li>
                    </ul>
                </div>
                <button
                    type="submit"
                    disabled={processing}
                    className="flex h-[52px] w-full items-center justify-center rounded-[10px] bg-brand font-bold text-white hover:bg-brand-light disabled:opacity-50"
                >
                    {processing ? 'Memproses…' : `Booking & bayar DP ${formatRupiah(quote.dp)}`}
                </button>
            </aside>
        </form>
    );
}

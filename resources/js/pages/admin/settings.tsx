import { Head, Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';

type Hours = { day: number; label: string; open_time: string; close_time: string; is_closed: boolean };

type SettingsProps = {
    studio: { name: string; address: string | null; description: string | null; capacity_people: number; slot_minutes: number };
    hours: Hours[];
    dpPercent: number;
    midtransConfigured: boolean;
};

const input = 'mt-1.5 h-11 w-full rounded-[10px] border border-brand/20 bg-white px-3 font-medium focus:border-brand focus:outline-none';

export default function Settings({ studio, hours, dpPercent, midtransConfigured }: SettingsProps) {
    const form = useForm({
        name: studio.name,
        address: studio.address ?? '',
        description: studio.description ?? '',
        capacity_people: String(studio.capacity_people),
        slot_minutes: String(studio.slot_minutes),
        hours,
    });
    const errors = form.errors as Record<string, string>;

    const setHours = (index: number, patch: Partial<Hours>) =>
        form.setData(
            'hours',
            form.data.hours.map((row, position) => (position === index ? { ...row, ...patch } : row)),
        );

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.put('/admin/pengaturan', { preserveScroll: true });
    };

    return (
        <>
            <Head title="Jam operasional" />
            <h1 className="text-[28px] leading-display font-bold">Studio & jam operasional</h1>
            <p className="mt-1 max-w-2xl font-medium text-brand/70">
                Semua fotografer mengikuti jam ini. Untuk libur per tanggal, gunakan{' '}
                <Link href="/admin/libur-studio" className="font-bold underline">
                    Hari libur studio
                </Link>{' '}
                atau{' '}
                <Link href="/admin/libur-fotografer" className="font-bold underline">
                    Libur fotografer
                </Link>
                .
            </p>

            <form onSubmit={submit} className="mt-6 grid max-w-4xl gap-6" noValidate>
                <section className="grid gap-4 rounded-[10px] bg-white p-5 shadow-sm ring-1 ring-brand/10 sm:grid-cols-2 lg:p-8">
                    <label className="font-bold sm:col-span-2">
                        Nama studio
                        <input className={input} value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} />
                        {errors.name && <span className="mt-1 block text-sm font-medium text-red-700">{errors.name}</span>}
                    </label>
                    <label className="font-bold sm:col-span-2">
                        Alamat
                        <input className={input} value={form.data.address} onChange={(e) => form.setData('address', e.target.value)} />
                    </label>
                    <label className="font-bold">
                        Kapasitas studio (orang)
                        <input type="number" className={input} value={form.data.capacity_people} onChange={(e) => form.setData('capacity_people', e.target.value)} />
                        {errors.capacity_people && <span className="mt-1 block text-sm font-medium text-red-700">{errors.capacity_people}</span>}
                    </label>
                    <label className="font-bold">
                        Durasi 1 slot
                        <select className={input} value={form.data.slot_minutes} onChange={(e) => form.setData('slot_minutes', e.target.value)}>
                            {[10, 15, 20, 30, 45, 60].map((minutes) => (
                                <option key={minutes} value={minutes}>
                                    {minutes} menit
                                </option>
                            ))}
                        </select>
                        <span className="mt-1 block text-sm font-medium text-brand/60">Mengubah ini juga mengubah durasi semua paket (durasi = jumlah slot × menit).</span>
                    </label>
                </section>

                <section className="rounded-[10px] bg-white p-5 shadow-sm ring-1 ring-brand/10 lg:p-8">
                    <h2 className="text-lg font-bold">Jam buka mingguan</h2>
                    <div className="mt-4 divide-y divide-brand/10">
                        {form.data.hours.map((row, index) => (
                            <div key={row.day} className="grid grid-cols-[90px_1fr] items-center gap-3 py-3 sm:grid-cols-[110px_120px_1fr_1fr]">
                                <span className="font-bold">{row.label}</span>
                                <label className="flex items-center gap-2 text-sm font-medium">
                                    <input type="checkbox" className="accent-[#764b28]" checked={row.is_closed} onChange={(e) => setHours(index, { is_closed: e.target.checked })} />
                                    Tutup
                                </label>
                                <label className="col-span-1 text-sm font-medium sm:col-span-1">
                                    Buka
                                    <input type="time" disabled={row.is_closed} className={input} value={row.open_time} onChange={(e) => setHours(index, { open_time: e.target.value })} />
                                </label>
                                <label className="text-sm font-medium">
                                    Tutup
                                    <input type="time" disabled={row.is_closed} className={input} value={row.close_time} onChange={(e) => setHours(index, { close_time: e.target.value })} />
                                    {errors[`hours.${index}.close_time`] && <span className="mt-1 block text-red-700">{errors[`hours.${index}.close_time`]}</span>}
                                </label>
                            </div>
                        ))}
                    </div>
                </section>

                <section className="rounded-[10px] bg-cream p-5 text-sm font-medium">
                    <p>
                        <strong>Pembayaran:</strong> DP {dpPercent}% dibayar online lewat Midtrans, sisanya dicatat di halaman booking saat pelanggan datang.
                    </p>
                    <p className="mt-1">
                        Status Midtrans:{' '}
                        <strong>{midtransConfigured ? 'terhubung (kunci terisi di .env)' : 'belum dikonfigurasi, isi MIDTRANS_SERVER_KEY dan MIDTRANS_CLIENT_KEY di .env'}</strong>
                    </p>
                </section>

                <div>
                    <button type="submit" disabled={form.processing} className="h-11 rounded-[10px] bg-brand px-6 font-bold text-white disabled:opacity-50">
                        {form.processing ? 'Menyimpan…' : 'Simpan pengaturan'}
                    </button>
                </div>
            </form>
        </>
    );
}

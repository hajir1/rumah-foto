import { useState } from 'react';
import { addMinutes, formatMinutes } from '@/lib/pricing';
import { cn } from '@/lib/utils';
import type { SlotsData } from '@/types';

type SlotGridProps = {
    data: SlotsData | null;
    slotsNeeded: number;
    slotMinutes: number;
    startTime: string | null;
    loading: boolean;
    onSelect: (start: string | null) => void;
};

/**
 * Slot grid: choosing a start time reserves as many consecutive slots as the
 * composed package needs. Ranges that would overlap a booked or past slot,
 * or run past closing time, cannot be chosen.
 */
export default function SlotGrid({ data, slotsNeeded, slotMinutes, startTime, loading, onSelect }: SlotGridProps) {
    const [hover, setHover] = useState<number | null>(null);
    const [message, setMessage] = useState<string | null>(null);

    if (!data) {
        return <p className="rounded-[10px] bg-white p-5 text-center font-medium">Pilih tanggal untuk melihat jam yang tersedia.</p>;
    }

    if (data.reason) {
        return <p className="rounded-[10px] bg-white p-5 text-center font-medium">{data.reason}. Silakan pilih tanggal lain.</p>;
    }

    const slots = data.slots;
    const fits = (index: number) =>
        index + slotsNeeded <= slots.length && slots.slice(index, index + slotsNeeded).every((slot) => slot.status === 'available');
    const selectedIndex = startTime ? slots.findIndex((slot) => slot.start === startTime) : -1;
    const inRange = (index: number, from: number) => from >= 0 && index >= from && index < from + slotsNeeded;

    const choose = (index: number) => {
        if (fits(index)) {
            setMessage(null);
            onSelect(slots[index].start);
        } else {
            setMessage(
                `Mulai ${slots[index].start} tidak cukup untuk ${formatMinutes(slotsNeeded * slotMinutes)}: ada jam yang sudah dipesan atau melewati jam tutup.`,
            );
        }
    };

    return (
        <div className={cn('transition-opacity', loading && 'opacity-60')}>
            <p className="text-center text-sm font-medium text-brand/70 italic">
                *Durasi Anda {formatMinutes(slotsNeeded * slotMinutes)} = {slotsNeeded} slot berurutan. Klik jam mulai.
            </p>
            <div className="mt-3 flex flex-wrap justify-center gap-4 text-xs font-bold">
                <span className="flex items-center gap-1.5">
                    <span className="size-4 rounded border border-dashed border-brand/40 bg-white" /> Tersedia
                </span>
                <span className="flex items-center gap-1.5">
                    <span className="size-4 rounded bg-brand" /> Sudah direservasi
                </span>
                <span className="flex items-center gap-1.5">
                    <span className="size-4 rounded bg-brand-light/30 ring-2 ring-brand-light" /> Pilihan Anda
                </span>
            </div>

            <div
                className="mt-4 grid grid-cols-4 gap-2 sm:grid-cols-5 lg:grid-cols-6"
                onMouseLeave={() => setHover(null)}
                role="group"
                aria-label="Jam sesi"
            >
                {slots.map((slot, index) => {
                    const taken = slot.status !== 'available';
                    const selected = inRange(index, selectedIndex);
                    const previewing = hover !== null && inRange(index, hover);
                    const previewOk = hover !== null && fits(hover);

                    return (
                        <button
                            key={slot.start}
                            type="button"
                            disabled={taken}
                            onClick={() => choose(index)}
                            onMouseEnter={() => setHover(index)}
                            onFocus={() => setHover(index)}
                            aria-pressed={selected}
                            aria-label={`${slot.start}${slot.status === 'booked' ? ', sudah direservasi' : slot.status === 'past' ? ', sudah lewat' : ''}`}
                            className={cn(
                                'h-11 rounded-md text-sm font-bold transition-colors',
                                slot.status === 'available' && 'border border-dashed border-brand/40 bg-white',
                                slot.status === 'booked' && 'cursor-not-allowed bg-brand text-white',
                                slot.status === 'past' && 'cursor-not-allowed bg-placeholder/40 text-brand/30 line-through',
                                selected && 'border-solid border-brand-light bg-brand-light/25 ring-2 ring-brand-light',
                                !selected && previewing && !taken && (previewOk ? 'bg-brand-light/15' : 'bg-red-50 text-red-700'),
                            )}
                        >
                            {slot.start}
                        </button>
                    );
                })}
            </div>

            {message && (
                <p role="alert" className="mt-3 rounded-md bg-red-50 p-3 text-sm font-medium text-red-700">
                    {message}
                </p>
            )}
            {startTime && selectedIndex >= 0 && (
                <p className="mt-4 rounded-md bg-cream p-3 text-center font-bold">
                    Sesi Anda: {startTime} – {addMinutes(startTime, slotsNeeded * slotMinutes)}
                </p>
            )}
        </div>
    );
}

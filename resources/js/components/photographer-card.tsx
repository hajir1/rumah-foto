import { useState } from 'react';
import ImageSlider from '@/components/image-slider';
import { formatRupiah } from '@/lib/format';
import { cn } from '@/lib/utils';
import type { Photographer } from '@/types';

type PhotographerCardProps = {
    photographer: Photographer;
    selected?: boolean;
    disabled?: boolean;
    disabledReason?: string;
    onSelect?: () => void;
};

/** Photo of the photographer when uploaded, otherwise a camera badge (teams are not shown by name). */
export function Avatar({ photographer, className }: { photographer: Photographer; className?: string }) {
    return photographer.photo ? (
        <img src={photographer.photo} alt="" className={cn('rounded-full object-cover', className)} />
    ) : (
        <span aria-hidden="true" className={cn('grid place-items-center rounded-full bg-brand-light text-white', className)}>
            <svg viewBox="0 0 24 24" fill="none" className="size-[55%]">
                <path
                    d="M4 8.5A1.5 1.5 0 0 1 5.5 7h2l1.2-2h6.6l1.2 2h2A1.5 1.5 0 0 1 20 8.5v9a1.5 1.5 0 0 1-1.5 1.5h-13A1.5 1.5 0 0 1 4 17.5z"
                    stroke="currentColor"
                    strokeWidth="1.8"
                    strokeLinejoin="round"
                />
                <circle cx="12" cy="13" r="3.4" stroke="currentColor" strokeWidth="1.8" />
            </svg>
        </span>
    );
}

/** Photographer with portfolio slider and fee. Selectable when `onSelect` is given. */
export default function PhotographerCard({ photographer, selected = false, disabled = false, disabledReason, onSelect }: PhotographerCardProps) {
    const [open, setOpen] = useState(false);

    return (
        <article
            className={cn(
                'flex flex-col overflow-hidden rounded-[10px] border-2 bg-white transition-colors',
                selected ? 'border-brand' : 'border-transparent ring-1 ring-brand/20',
                disabled && 'opacity-50',
            )}
        >
            <ImageSlider images={photographer.portfolio} alt={`Portofolio ${photographer.name}`} aspect="aspect-[4/3]" rounded="rounded-none" />
            <div className="flex flex-1 flex-col p-4">
                <div className="flex items-center gap-3">
                    <Avatar photographer={photographer} className="size-11 shrink-0 text-sm" />
                    <div className="min-w-0">
                        <h3 className="truncate text-lg leading-tight font-bold">{photographer.name}</h3>
                        <p className="truncate text-sm font-medium text-brand/70">
                            {photographer.title}
                            {photographer.experienceYears > 0 && ` · ${photographer.experienceYears} th`}
                        </p>
                    </div>
                </div>
                {photographer.bio && (
                    <p className={cn('mt-3 text-sm leading-[1.5] font-medium text-brand/80', !open && 'line-clamp-2')}>{photographer.bio}</p>
                )}
                {photographer.bio && photographer.bio.length > 90 && (
                    <button type="button" onClick={() => setOpen(!open)} className="mt-1 self-start text-xs font-bold underline underline-offset-2">
                        {open ? 'Tutup' : 'Selengkapnya'}
                    </button>
                )}
                <div className="mt-auto flex items-end justify-between gap-3 pt-4">
                    <p>
                        <span className="block text-xs font-medium text-brand/70">Biaya fotografer</span>
                        <span className="font-bold">{photographer.fee > 0 ? `+${formatRupiah(photographer.fee)}` : 'Tanpa biaya tambahan'}</span>
                    </p>
                    {onSelect && (
                        <button
                            type="button"
                            onClick={onSelect}
                            disabled={disabled}
                            aria-pressed={selected}
                            className={cn(
                                'h-10 shrink-0 rounded-[10px] px-4 text-sm font-bold disabled:cursor-not-allowed',
                                selected ? 'bg-brand text-white' : 'border border-brand text-brand hover:bg-brand hover:text-white',
                            )}
                        >
                            {selected ? 'Terpilih ✓' : 'Pilih'}
                        </button>
                    )}
                </div>
                {disabled && disabledReason && <p className="mt-2 text-xs font-medium">{disabledReason}</p>}
            </div>
        </article>
    );
}

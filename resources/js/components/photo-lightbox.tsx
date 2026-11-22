import { useEffect } from 'react';
import { cn } from '@/lib/utils';

export type LightboxPhoto = { title: string; image: string | null };

type PhotoLightboxProps = {
    photos: LightboxPhoto[];
    index: number | null;
    onClose: () => void;
    onStep: (delta: number) => void;
};

/** Full-screen photo viewer with arrow keys, Escape and previous/next buttons. */
export default function PhotoLightbox({ photos, index, onClose, onStep }: PhotoLightboxProps) {
    const current = index === null ? null : photos[index];

    useEffect(() => {
        if (index === null) {
            return;
        }

        const onKey = (event: KeyboardEvent) => {
            if (event.key === 'Escape') onClose();
            if (event.key === 'ArrowRight') onStep(1);
            if (event.key === 'ArrowLeft') onStep(-1);
        };

        document.addEventListener('keydown', onKey);
        document.body.style.overflow = 'hidden';

        return () => {
            document.removeEventListener('keydown', onKey);
            document.body.style.overflow = '';
        };
    }, [index, onClose, onStep]);

    if (!current) {
        return null;
    }

    return (
        <div
            role="dialog"
            aria-modal="true"
            aria-label={current.title}
            className="fixed inset-0 z-50 flex items-center justify-center bg-black/85 p-4"
            onClick={onClose}
        >
            <figure className="max-h-full max-w-5xl" onClick={(event) => event.stopPropagation()}>
                <img src={current.image ?? undefined} alt={current.title} className="max-h-[80vh] w-auto rounded-[10px]" />
                <figcaption className="mt-3 text-center font-medium text-white">{current.title}</figcaption>
            </figure>
            {[
                { label: 'Foto sebelumnya', delta: -1, className: 'left-3', path: 'M15 6l-6 6 6 6' },
                { label: 'Foto berikutnya', delta: 1, className: 'right-3', path: 'M9 6l6 6-6 6' },
            ].map((control) => (
                <button
                    key={control.label}
                    type="button"
                    aria-label={control.label}
                    onClick={(event) => {
                        event.stopPropagation();
                        onStep(control.delta);
                    }}
                    className={cn(
                        'absolute top-1/2 flex size-11 -translate-y-1/2 items-center justify-center rounded-full bg-white/15 text-white hover:bg-white/25',
                        control.className,
                    )}
                >
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <path d={control.path} stroke="currentColor" strokeWidth="2" strokeLinecap="round" />
                    </svg>
                </button>
            ))}
            <button
                type="button"
                onClick={onClose}
                aria-label="Tutup"
                className="absolute top-3 right-3 flex size-11 items-center justify-center rounded-full bg-white/15 text-white hover:bg-white/25"
            >
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <path d="M6 6l12 12M18 6L6 18" stroke="currentColor" strokeWidth="2" strokeLinecap="round" />
                </svg>
            </button>
        </div>
    );
}

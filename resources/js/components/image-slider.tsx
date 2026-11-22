import { useRef, useState } from 'react';
import { cn } from '@/lib/utils';

type ImageSliderProps = {
    images: string[];
    alt: string;
    className?: string;
    /** Tailwind aspect class for each slide. */
    aspect?: string;
    rounded?: string;
};

/**
 * Swipeable photo slider (CSS scroll-snap) with arrows and dots.
 * Used for theme examples and photographer portfolios.
 */
export default function ImageSlider({ images, alt, className, aspect = 'aspect-[4/3]', rounded = 'rounded-[10px]' }: ImageSliderProps) {
    const track = useRef<HTMLDivElement>(null);
    const [index, setIndex] = useState(0);

    const go = (next: number) => {
        const element = track.current;
        if (!element) return;
        const target = (next + images.length) % images.length;
        element.scrollTo({ left: target * element.clientWidth, behavior: 'smooth' });
    };

    const onScroll = () => {
        const element = track.current;
        if (element) setIndex(Math.round(element.scrollLeft / Math.max(1, element.clientWidth)));
    };

    if (images.length === 0) {
        return <div className={cn('bg-placeholder', aspect, rounded, className)} />;
    }

    return (
        <div className={cn('group/slider relative overflow-hidden', rounded, className)}>
            <div
                ref={track}
                onScroll={onScroll}
                className="flex snap-x snap-mandatory overflow-x-auto [scrollbar-width:none] [&::-webkit-scrollbar]:hidden"
                aria-roledescription="carousel"
                aria-label={alt}
            >
                {images.map((src, position) => (
                    <img
                        key={`${src}-${position}`}
                        src={src}
                        alt={`${alt} – foto ${position + 1} dari ${images.length}`}
                        loading="lazy"
                        draggable={false}
                        className={cn('w-full shrink-0 snap-center object-cover', aspect)}
                    />
                ))}
            </div>

            {images.length > 1 && (
                <>
                    <button
                        type="button"
                        onClick={(event) => {
                            event.stopPropagation();
                            go(index - 1);
                        }}
                        aria-label="Foto sebelumnya"
                        className="absolute top-1/2 left-2 grid size-8 -translate-y-1/2 place-items-center rounded-full bg-white/90 text-lg font-bold text-brand shadow transition-opacity sm:opacity-0 sm:group-hover/slider:opacity-100 focus-visible:opacity-100"
                    >
                        ‹
                    </button>
                    <button
                        type="button"
                        onClick={(event) => {
                            event.stopPropagation();
                            go(index + 1);
                        }}
                        aria-label="Foto berikutnya"
                        className="absolute top-1/2 right-2 grid size-8 -translate-y-1/2 place-items-center rounded-full bg-white/90 text-lg font-bold text-brand shadow transition-opacity sm:opacity-0 sm:group-hover/slider:opacity-100 focus-visible:opacity-100"
                    >
                        ›
                    </button>
                    <div className="pointer-events-none absolute inset-x-0 bottom-2 flex justify-center gap-1.5">
                        {images.map((src, position) => (
                            <span
                                key={`${src}-dot-${position}`}
                                className={cn('h-1.5 rounded-full bg-white shadow transition-all', position === index ? 'w-4' : 'w-1.5 opacity-60')}
                            />
                        ))}
                    </div>
                </>
            )}
        </div>
    );
}

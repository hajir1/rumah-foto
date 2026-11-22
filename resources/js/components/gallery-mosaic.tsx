import { Link } from '@inertiajs/react';
import { cn } from '@/lib/utils';
import type { GalleryItem } from '@/types';

function Tile({ item, className }: { item: GalleryItem | undefined; className?: string }) {
    if (!item) {
        return <div className={cn('rounded-[10px] bg-placeholder', className)} />;
    }

    return (
        <Link
            href="/galeri"
            className={cn('group relative block min-h-0 min-w-0 overflow-hidden rounded-[10px] bg-placeholder', className)}
            aria-label={item.title}
        >
            <img
                src={item.image}
                alt={item.title}
                loading="lazy"
                className="absolute inset-0 size-full object-cover transition-transform duration-500 group-hover:scale-105"
            />
        </Link>
    );
}

/**
 * Bento grid from the Figma "Gallery" section (11 tiles).
 * Desktop keeps the exact tile proportions; mobile falls back to two columns.
 */
export default function GalleryMosaic({ items }: { items: GalleryItem[] }) {
    const pick = (index: number) => (items.length ? items[index % items.length] : undefined);

    return (
        <>
            {/* Mobile & tablet */}
            <div className="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:hidden">
                {Array.from({ length: 9 }, (_, index) => (
                    <Tile
                        key={index}
                        item={pick(index)}
                        className={cn('aspect-square', index === 0 && 'col-span-2 aspect-[2/1] sm:col-span-2 sm:row-span-2 sm:aspect-auto')}
                    />
                ))}
            </div>

            {/* Desktop: proportions taken from the 1327px-wide Figma grid */}
            <div className="hidden flex-col gap-[15px] lg:flex">
                <div className="grid aspect-[1327/385] grid-cols-[650fr_276fr_373fr] gap-[14px]">
                    <Tile item={pick(0)} />
                    <Tile item={pick(1)} />
                    <div className="grid min-h-0 grid-rows-2 gap-[15px]">
                        <Tile item={pick(2)} />
                        <Tile item={pick(3)} />
                    </div>
                </div>
                <div className="grid aspect-[1328/572] grid-cols-[863fr_465fr] gap-[14px]">
                    <div className="grid min-h-0 grid-rows-2 gap-[16px]">
                        <div className="grid min-h-0 grid-cols-[201fr_203fr_417fr] gap-[14px]">
                            <Tile item={pick(4)} />
                            <Tile item={pick(5)} />
                            <Tile item={pick(6)} />
                        </div>
                        <div className="grid min-h-0 grid-cols-[201fr_417fr_203fr] gap-[14px]">
                            <Tile item={pick(7)} />
                            <Tile item={pick(8)} />
                            <Tile item={pick(9)} />
                        </div>
                    </div>
                    <Tile item={pick(10)} />
                </div>
            </div>
        </>
    );
}

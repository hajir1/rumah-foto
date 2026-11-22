import { Link } from '@inertiajs/react';
import { cn } from '@/lib/utils';
import type { Paginated } from '@/types';

/** Laravel paginator links: « 1 2 … 9 » plus "showing x–y of z". */
export default function Pagination<T>({ page }: { page: Paginated<T> }) {
    const label = (text: string) => text.replace('&laquo; Previous', '‹').replace('Next &raquo;', '›').replace('&laquo;', '‹').replace('&raquo;', '›');

    return (
        <div className="flex flex-col items-center justify-between gap-3 sm:flex-row">
            <p className="text-sm font-medium text-brand/70">
                {page.total === 0 ? 'Tidak ada data' : `Menampilkan ${page.from}–${page.to} dari ${page.total}`}
            </p>
            {page.last_page > 1 && (
                <nav aria-label="Halaman" className="flex flex-wrap gap-1">
                    {page.links.map((link, index) =>
                        link.url ? (
                            <Link
                                key={`${link.label}-${index}`}
                                href={link.url}
                                preserveScroll
                                preserveState
                                className={cn(
                                    'grid h-9 min-w-9 place-items-center rounded-md border px-2 text-sm font-bold',
                                    link.active ? 'border-brand bg-brand text-white' : 'border-brand/20 bg-white hover:border-brand',
                                )}
                                aria-current={link.active ? 'page' : undefined}
                            >
                                {label(link.label)}
                            </Link>
                        ) : (
                            <span key={`${link.label}-${index}`} className="grid h-9 min-w-9 place-items-center px-2 text-sm text-brand/40">
                                {label(link.label)}
                            </span>
                        ),
                    )}
                </nav>
            )}
        </div>
    );
}

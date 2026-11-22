import { cn } from '@/lib/utils';
import type { MakeupArtist } from '@/types';

type MakeupArtistListProps = {
    artists: MakeupArtist[];
    title?: string;
    className?: string;
};

function InstagramGlyph({ className }: { className?: string }) {
    return (
        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true" className={className}>
            <rect x="3.5" y="3.5" width="17" height="17" rx="5" stroke="currentColor" strokeWidth="1.8" />
            <circle cx="12" cy="12" r="4" stroke="currentColor" strokeWidth="1.8" />
            <circle cx="17.2" cy="6.8" r="1.1" fill="currentColor" />
        </svg>
    );
}

/** Partner makeup artists with links to their Instagram, so customers can check their work first. */
export default function MakeupArtistList({ artists, title = 'Lihat hasil rias MUA partner kami', className }: MakeupArtistListProps) {
    if (artists.length === 0) {
        return null;
    }

    return (
        <section aria-label="MUA partner" className={cn('rounded-[10px] bg-white p-4', className)}>
            <p className="font-bold">{title}</p>
            <p className="mt-0.5 text-sm font-medium text-brand/70">Kunjungi Instagram mereka untuk melihat contoh riasan sebelum memilih.</p>
            <ul className="mt-3 grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                {artists.map((artist) => (
                    <li key={artist.id}>
                        <a
                            href={artist.url}
                            target="_blank"
                            rel="noopener noreferrer"
                            className="flex items-center gap-3 rounded-[10px] border border-brand/20 p-2.5 transition-colors hover:border-brand hover:bg-cream"
                        >
                            {artist.photo ? (
                                <img src={artist.photo} alt="" className="size-11 shrink-0 rounded-full object-cover" />
                            ) : (
                                <span className="grid size-11 shrink-0 place-items-center rounded-full bg-gradient-to-br from-[#f58529] via-[#dd2a7b] to-[#8134af] text-white">
                                    <InstagramGlyph className="size-6" />
                                </span>
                            )}
                            <span className="min-w-0">
                                <span className="block truncate font-bold">{artist.name}</span>
                                <span className="block truncate text-sm font-medium text-brand/70">
                                    @{artist.instagram}
                                </span>
                                {artist.specialty && <span className="block truncate text-xs font-medium text-brand/60">{artist.specialty}</span>}
                            </span>
                        </a>
                    </li>
                ))}
            </ul>
        </section>
    );
}

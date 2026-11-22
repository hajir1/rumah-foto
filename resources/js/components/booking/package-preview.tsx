import { formatMinutes } from '@/lib/pricing';
import type { BookingConfig, Quote, Service, ServicePackage, Theme } from '@/types';

type PackagePreviewProps = {
    service: Service;
    pkg: ServicePackage;
    theme: Theme | null;
    config: BookingConfig;
    quote: Quote;
};

/** Visual preview of the package the customer is composing. */
export default function PackagePreview({ service, pkg, theme, config, quote }: PackagePreviewProps) {
    const outdoor = config.location === 'outdoor';
    const segments = [
        { label: 'Makeup', minutes: quote.prepMinutes, className: 'bg-brand-muted text-brand' },
        { label: outdoor ? 'Sesi di lokasi' : 'Sesi foto', minutes: quote.sessionMinutes, className: 'bg-brand text-white' },
        { label: 'Ganti kostum', minutes: quote.studioMinutes - quote.sessionMinutes, className: 'bg-brand-light text-white' },
    ].filter((segment) => segment.minutes > 0);

    const chips = [
        `${config.people_count} orang`,
        config.print_count > 0 ? `${config.print_count} cetak 8R` : 'File digital',
        config.mua_count > 0 ? `MUA ${config.mua_count} orang` : null,
        config.costume_count > 0 ? `${config.costume_count} kostum tambahan` : null,
        ...pkg.facilities.filter((facility) => /foto edit|file/i.test(facility)),
    ].filter(Boolean) as string[];

    const themeImages = !outdoor && theme ? theme.images : [];
    const samples = [...themeImages, ...service.samples, service.image ?? ''].filter(Boolean).filter((src, index, all) => all.indexOf(src) === index);

    return (
        <section aria-label="Preview paket" className="overflow-hidden rounded-[10px] border border-brand bg-white">
            <div className="grid grid-cols-3 gap-1 p-1">
                <img src={samples[0]} alt="" className="col-span-2 row-span-2 aspect-square size-full rounded-[8px] object-cover" />
                {samples.slice(1, 3).map((src) => (
                    <img key={src} src={src} alt="" loading="lazy" className="aspect-square size-full rounded-[8px] object-cover" />
                ))}
            </div>
            <div className="p-4">
                <p className="text-sm font-medium text-brand/70">Preview paket racikan</p>
                <h3 className="text-xl leading-display font-bold">
                    {service.name} {pkg.name} · {outdoor ? 'Outdoor' : (theme?.name ?? 'Indoor')}
                </h3>
                <ul className="mt-3 flex flex-wrap gap-2">
                    {chips.map((chip) => (
                        <li key={chip} className="rounded-full bg-cream px-3 py-1 text-xs font-bold">
                            {chip}
                        </li>
                    ))}
                </ul>
                <div className="mt-4">
                    <p className="text-xs font-bold text-brand/70">Alur waktu · {formatMinutes(quote.totalMinutes)}</p>
                    <div className="mt-1.5 flex h-8 overflow-hidden rounded-md text-[11px] font-bold">
                        {segments.map((segment) => (
                            <div
                                key={segment.label}
                                className={`flex items-center justify-center truncate px-1 ${segment.className}`}
                                style={{ flexGrow: segment.minutes }}
                                title={`${segment.label} ${segment.minutes} menit`}
                            >
                                {segment.label} {segment.minutes}′
                            </div>
                        ))}
                    </div>
                </div>
            </div>
        </section>
    );
}

import Icon from '@/components/icon';
import MakeupArtistList from '@/components/makeup-artist-list';
import ImageSlider from '@/components/image-slider';
import PackagePreview from '@/components/booking/package-preview';
import PriceSummary from '@/components/booking/price-summary';
import QuantityStepper from '@/components/booking/quantity-stepper';
import { formatRupiah } from '@/lib/format';
import { formatMinutes } from '@/lib/pricing';
import { cn } from '@/lib/utils';
import type { Addon, BookingConfig, Location, MakeupArtist, Quote, Service, ServicePackage, Theme } from '@/types';

type CustomizeStepProps = {
    services: Service[];
    themes: Theme[];
    makeupArtists: MakeupArtist[];
    addons: Addon[];
    config: BookingConfig;
    onChange: (patch: Partial<BookingConfig>) => void;
    service: Service;
    pkg: ServicePackage;
    quote: Quote;
    slotMinutes: number;
    studioCapacity: number;
    onNext: () => void;
};

const LOCATION_COPY: Record<Location, { title: string; text: string }> = {
    indoor: { title: 'Indoor', text: 'Di studio Rumah Foto, dengan set sesuai tema.' },
    outdoor: { title: 'Outdoor', text: 'Fotografer datang ke lokasi Anda (dalam kota).' },
};

export default function CustomizeStep(props: CustomizeStepProps) {
    const { services, themes, makeupArtists, addons, config, onChange, service, pkg, quote, slotMinutes, studioCapacity, onNext } = props;
    const location = service.locations.includes(config.location) ? config.location : service.locations[0];
    const indoor = location === 'indoor';
    const maxPeople = indoor ? studioCapacity : 300;
    const addressMissing = !indoor && config.location_address.trim().length < 8;
    const addon = (code: string) => addons.find((item) => item.code === code);
    const mua = addon('mua');
    const costume = addon('costume');
    const print = addon('print');
    const extraPerson = addon('extra_person');

    const packagePatch = (next: ServicePackage): Partial<BookingConfig> => ({
            package: next.slug,
            extra_slots: 0,
            people_count: Math.max(config.people_count, 1),
            print_count: Math.max(config.print_count, next.includedPrints),
            mua_count: Math.max(config.mua_count, next.includedMua),
        });
    const choosePackage = (next: ServicePackage) => onChange(packagePatch(next));

    const heading = 'text-[20px] leading-display font-bold lg:text-[22px]';

    return (
        <div className="grid gap-8 pb-16 lg:grid-cols-[minmax(0,1fr)_minmax(0,400px)] lg:pb-0">
            <div className="space-y-8">
                <section>
                    <h3 className={heading}>1. Layanan & paket</h3>
                    <div className="mt-4 flex flex-wrap gap-2" role="tablist" aria-label="Layanan">
                        {services.map((item) => (
                            <button
                                key={item.slug}
                                type="button"
                                role="tab"
                                aria-selected={item.slug === service.slug}
                                onClick={() => {
                                    const first = item.packages[0];
                                    if (first) onChange({ service: item.slug, location: item.locations[0], ...packagePatch(first) });
                                }}
                                className={cn(
                                    'h-10 rounded-full border px-4 text-sm font-bold',
                                    item.slug === service.slug ? 'border-brand bg-brand text-white' : 'border-brand/30 bg-white hover:border-brand',
                                )}
                            >
                                {item.name}
                                {!item.locations.includes('indoor') && <span className="ml-1 font-medium opacity-70">· outdoor</span>}
                            </button>
                        ))}
                    </div>
                    {service.description && <p className="mt-3 font-medium text-brand/80">{service.description}</p>}
                    <div className="mt-4 grid gap-3 sm:grid-cols-3">
                        {service.packages.map((item) => {
                            const selected = item.slug === pkg.slug;

                            return (
                                <button
                                    key={item.slug}
                                    type="button"
                                    onClick={() => choosePackage(item)}
                                    aria-pressed={selected}
                                    className={cn(
                                        'rounded-[10px] border-2 bg-white p-4 text-left transition-colors',
                                        selected ? 'border-brand' : 'border-transparent ring-1 ring-brand/20 hover:ring-brand',
                                    )}
                                >
                                    <span className="block font-bold">{item.name}</span>
                                    <span className="block text-sm font-medium text-brand/70">
                                        {item.duration} · {item.includedPeople} orang
                                    </span>
                                    <span className="mt-2 block text-lg font-bold">{formatRupiah(item.price)}</span>
                                    <span className="mt-2 block text-xs font-medium text-brand/70">{item.facilities.join(' · ')}</span>
                                </button>
                            );
                        })}
                    </div>
                </section>

                <section>
                    <h3 className={heading}>2. Lokasi foto</h3>
                    <div className="mt-4 grid gap-3 sm:grid-cols-2" role="radiogroup" aria-label="Lokasi foto">
                        {(['indoor', 'outdoor'] as Location[]).map((option) => {
                            const available = service.locations.includes(option);
                            const selected = option === location;

                            return (
                                <button
                                    key={option}
                                    type="button"
                                    role="radio"
                                    aria-checked={selected}
                                    disabled={!available}
                                    onClick={() => onChange({ location: option })}
                                    className={cn(
                                        'rounded-[10px] border-2 bg-white p-4 text-left transition-colors disabled:cursor-not-allowed disabled:opacity-40',
                                        selected ? 'border-brand' : 'border-transparent ring-1 ring-brand/20 hover:ring-brand',
                                    )}
                                >
                                    <span className="block font-bold">{LOCATION_COPY[option].title}</span>
                                    <span className="block text-sm font-medium text-brand/70">
                                        {available ? LOCATION_COPY[option].text : `Tidak tersedia untuk ${service.name}`}
                                    </span>
                                    {option === 'outdoor' && available && service.outdoorFee > 0 && (
                                        <span className="mt-1 block text-sm font-bold">+{formatRupiah(service.outdoorFee)} transport</span>
                                    )}
                                </button>
                            );
                        })}
                    </div>
                    {!indoor && (
                        <div className="mt-4">
                            <label htmlFor="location_address" className="font-bold">
                                Alamat lokasi foto
                            </label>
                            <textarea
                                id="location_address"
                                rows={2}
                                value={config.location_address}
                                onChange={(event) => onChange({ location_address: event.target.value })}
                                placeholder="Nama gedung / jalan, kelurahan, kota"
                                className="mt-1.5 w-full rounded-[10px] border border-brand/30 bg-white px-4 py-3 font-medium focus:border-brand focus:ring-2 focus:ring-brand/20 focus:outline-none"
                            />
                            <p className="mt-1 text-sm font-medium text-brand/70">Biaya transport berlaku untuk area Kota Malang dan sekitarnya.</p>
                        </div>
                    )}
                </section>

                {indoor && themes.length > 0 && (
                    <section>
                        <h3 className={heading}>3. Tema & set studio</h3>
                        <p className="mt-1 text-sm font-medium text-brand/70">Geser foto untuk melihat contoh hasil tiap tema.</p>
                        <div className="mt-4 grid grid-cols-2 gap-3 xl:grid-cols-4" role="radiogroup" aria-label="Tema foto">
                            {themes.map((theme) => {
                                const selected = theme.code === config.theme;

                                return (
                                    <div
                                        key={theme.code}
                                        className={cn(
                                            'overflow-hidden rounded-[10px] border-2 bg-white',
                                            selected ? 'border-brand' : 'border-transparent ring-1 ring-brand/20',
                                        )}
                                    >
                                        <ImageSlider images={theme.images} alt={`Contoh tema ${theme.name}`} aspect="aspect-square" rounded="rounded-none" />
                                        <button
                                            type="button"
                                            role="radio"
                                            aria-checked={selected}
                                            onClick={() => onChange({ theme: theme.code })}
                                            className="block w-full p-3 text-left"
                                        >
                                            <span className="block text-sm leading-tight font-bold">
                                                {selected && '✓ '}
                                                {theme.name}
                                            </span>
                                            <span className="mt-0.5 line-clamp-2 block text-xs font-medium text-brand/70">{theme.tagline}</span>
                                        </button>
                                    </div>
                                );
                            })}
                        </div>
                    </section>
                )}

                <section>
                    <h3 className={heading}>{indoor ? 4 : 3}. Durasi foto</h3>
                    <div className="mt-4 flex flex-wrap gap-2" role="radiogroup" aria-label="Durasi foto">
                        {Array.from({ length: pkg.maxExtraSlots + 1 }, (_, extra) => {
                            const minutes = (pkg.slotCount + extra) * slotMinutes;
                            const selected = config.extra_slots === extra;

                            return (
                                <button
                                    key={extra}
                                    type="button"
                                    role="radio"
                                    aria-checked={selected}
                                    onClick={() => onChange({ extra_slots: extra })}
                                    className={cn(
                                        'rounded-[10px] border px-4 py-2 text-left',
                                        selected ? 'border-brand bg-brand text-white' : 'border-brand/30 bg-white hover:border-brand',
                                    )}
                                >
                                    <span className="block font-bold">{formatMinutes(minutes)}</span>
                                    <span className={cn('block text-xs font-medium', selected ? 'text-brand-muted' : 'text-brand/70')}>
                                        {extra === 0 ? 'Termasuk paket' : `+${formatRupiah(extra * pkg.extraSlotPrice)}`}
                                    </span>
                                </button>
                            );
                        })}
                    </div>
                </section>

                <section>
                    <h3 className={heading}>{indoor ? 5 : 4}. Jumlah orang, cetak & add-on</h3>
                    <div className="mt-2 divide-y divide-brand/10 rounded-[10px] bg-white px-4">
                        <QuantityStepper
                            id="people_count"
                            label="Jumlah orang"
                            hint={`${pkg.includedPeople} orang termasuk paket, berikutnya ${formatRupiah(extraPerson?.price ?? 0)}/orang${indoor ? ` · maks. ${studioCapacity} di studio` : ''}`}
                            value={config.people_count}
                            min={1}
                            max={maxPeople}
                            onChange={(value) => onChange({ people_count: value, mua_count: Math.min(config.mua_count, value) })}
                        />
                        <QuantityStepper
                            id="print_count"
                            label="Cetak foto 8R"
                            hint={`${pkg.includedPrints} lembar termasuk paket, tambahan ${formatRupiah(print?.price ?? 0)}/lembar`}
                            value={config.print_count}
                            max={print?.maxQuantity ?? 30}
                            onChange={(value) => onChange({ print_count: value })}
                        />
                        {mua && (
                            <QuantityStepper
                                id="mua_count"
                                label="Makeup artist (MUA)"
                                hint={`${pkg.includedMua > 0 ? `${pkg.includedMua} orang termasuk paket, ` : ''}${formatRupiah(mua.price)}/orang · ${mua.minutesPerUnit} menit/orang sebelum sesi`}
                                value={config.mua_count}
                                max={Math.min(mua.maxQuantity, config.people_count)}
                                onChange={(value) => onChange({ mua_count: value })}
                            />
                        )}
                        {mua && config.mua_count > 0 && (
                            <div className="py-3">
                                <MakeupArtistList artists={makeupArtists} title="MUA partner kami" className="bg-cream" />
                            </div>
                        )}
                        {costume && indoor && (
                            <QuantityStepper
                                id="costume_count"
                                label="Kostum tambahan"
                                hint={`${formatRupiah(costume.price)}/set · menambah ${costume.minutesPerUnit} menit sesi`}
                                value={config.costume_count}
                                max={costume.maxQuantity}
                                onChange={(value) => onChange({ costume_count: value })}
                            />
                        )}
                    </div>
                </section>
            </div>

            <aside className="space-y-4 lg:sticky lg:top-[160px] lg:self-start">
                <PackagePreview service={service} pkg={pkg} theme={themes.find((item) => item.code === config.theme) ?? null} config={config} quote={quote} />
                <PriceSummary quote={quote} />
                {addressMissing && <p className="text-sm font-bold text-red-700">Isi alamat lokasi outdoor terlebih dahulu.</p>}
                <button
                    type="button"
                    onClick={onNext}
                    disabled={addressMissing}
                    className="flex h-[52px] w-full items-center justify-center gap-2 rounded-[10px] bg-brand font-bold text-white hover:bg-brand-light disabled:opacity-40"
                >
                    Lanjut pilih fotografer & jadwal
                    <Icon name="nextLight" size={22} />
                </button>
            </aside>

            {/* Mobile: keep the live total in view while adjusting options. */}
            <div className="fixed inset-x-0 bottom-0 z-30 flex items-center justify-between gap-3 bg-brand px-5 py-3 text-white shadow-[0_-4px_16px_rgb(0_0_0/0.15)] lg:hidden" aria-live="polite">
                <p>
                    <span className="block text-lg leading-tight font-bold">{formatRupiah(quote.total)}</span>
                    <span className="block text-xs font-medium text-brand-muted">
                        DP {formatRupiah(quote.dp)} · sesi {formatMinutes(quote.studioMinutes)}
                    </span>
                </p>
                <button type="button" onClick={onNext} disabled={addressMissing} className="h-11 rounded-[10px] bg-white px-4 text-sm font-bold text-brand disabled:opacity-50">
                    Pilih jadwal
                </button>
            </div>
        </div>
    );
}

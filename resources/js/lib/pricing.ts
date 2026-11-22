import type { Addon, BookingConfig, Photographer, Quote, QuoteLine, Service, ServicePackage } from '@/types';

/**
 * Live estimate shown while the customer composes a package.
 * Mirrors App\Services\PricingService, which recalculates the final total on the server.
 */
export function calculateQuote(
    service: Service,
    pkg: ServicePackage,
    photographer: Photographer | null,
    addons: Addon[],
    config: BookingConfig,
    slotMinutes: number,
    dpPercent: number,
): Quote {
    const byCode = Object.fromEntries(addons.map((addon) => [addon.code, addon]));
    const location = service.locations.includes(config.location) ? config.location : service.locations[0];
    const extraSlots = Math.min(Math.max(0, config.extra_slots), pkg.maxExtraSlots);
    const people = Math.max(1, config.people_count);
    const prints = Math.max(0, config.print_count);
    const mua = Math.min(Math.max(0, config.mua_count), people);
    const costumes = location === 'indoor' ? Math.max(0, config.costume_count) : 0;

    const line = (key: string, label: string, quantity: number, unitPrice: number): QuoteLine => ({
        key,
        label,
        quantity,
        unitPrice,
        amount: quantity * unitPrice,
    });

    const lines: QuoteLine[] = [line('package', `${service.name} – ${pkg.name}`, 1, pkg.price)];

    if (photographer && photographer.fee > 0) {
        lines.push(line('photographer', `Fotografer: ${photographer.name}`, 1, photographer.fee));
    }

    if (location === 'outdoor' && service.outdoorFee > 0) {
        lines.push(line('outdoor', 'Transport outdoor (dalam kota)', 1, service.outdoorFee));
    }

    if (extraSlots > 0) {
        lines.push(line('extra_slots', `Tambahan durasi ${slotMinutes} menit`, extraSlots, pkg.extraSlotPrice));
    }

    const quantities: Record<string, number> = {
        extra_person: Math.max(0, people - pkg.includedPeople),
        print: Math.max(0, prints - pkg.includedPrints),
        mua: Math.max(0, mua - pkg.includedMua),
        costume: costumes,
    };

    for (const [code, quantity] of Object.entries(quantities)) {
        const addon = byCode[code];

        if (quantity > 0 && addon) {
            lines.push(line(code, addon.name, quantity, addon.price));
        }
    }

    const sessionMinutes = (pkg.slotCount + extraSlots) * slotMinutes;
    const costumeMinutes = costumes * (byCode.costume?.minutesPerUnit ?? 0);
    const slotsNeeded = Math.ceil((sessionMinutes + costumeMinutes) / slotMinutes);
    const studioMinutes = slotsNeeded * slotMinutes;
    const prepMinutes = mua * (byCode.mua?.minutesPerUnit ?? 0);
    const total = lines.reduce((sum, item) => sum + item.amount, 0);
    const dp = downPayment(total, dpPercent);

    return {
        lines,
        total,
        dp,
        balance: total - dp,
        dpPercent,
        sessionMinutes,
        costumeMinutes,
        studioMinutes,
        slotsNeeded,
        prepMinutes,
        totalMinutes: prepMinutes + studioMinutes,
    };
}

/** DP rounded up to Rp 1.000, never above the total (same as PricingService::downPayment). */
export function downPayment(total: number, percent: number): number {
    return Math.min(total, Math.ceil((total * percent) / 100 / 1000) * 1000);
}

/** "1 jam 20 menit" style duration. */
export function formatMinutes(minutes: number): string {
    const hours = Math.floor(minutes / 60);
    const rest = minutes % 60;

    if (hours === 0) return `${rest} menit`;
    if (rest === 0) return `${hours} jam`;

    return `${hours} jam ${rest} menit`;
}

/** Adds minutes to an "HH:MM" time. */
export function addMinutes(time: string, minutes: number): string {
    const [h, m] = time.split(':').map(Number);
    const total = h * 60 + m + minutes;

    return `${String(Math.floor(total / 60)).padStart(2, '0')}:${String(total % 60).padStart(2, '0')}`;
}

const dateFormatter = new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'long', year: 'numeric', timeZone: 'Asia/Jakarta' });
const dayFormatter = new Intl.DateTimeFormat('id-ID', { weekday: 'long', timeZone: 'Asia/Jakarta' });

/** "Jumat, 6 November 2026" */
export function formatDate(isoDate: string, withDay = true): string {
    const date = new Date(`${isoDate.slice(0, 10)}T00:00:00+07:00`);

    return withDay ? `${dayFormatter.format(date)}, ${dateFormatter.format(date)}` : dateFormatter.format(date);
}

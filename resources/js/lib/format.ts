const rupiah = new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
});

/** Formats a number as "Rp 150.000". */
export function formatRupiah(value: number): string {
    return rupiah.format(value).replace(/ /g, ' ');
}

/** Builds a wa.me link with an optional prefilled message. */
export function whatsappLink(phone: string, message?: string): string {
    const text = message ? `?text=${encodeURIComponent(message)}` : '';

    return `https://wa.me/${phone}${text}`;
}

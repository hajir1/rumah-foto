import { formatRupiah } from '@/lib/format';
import { formatMinutes } from '@/lib/pricing';
import type { Quote } from '@/types';

export default function PriceSummary({ quote, showPayment = true }: { quote: Quote; showPayment?: boolean }) {
    return (
        <div className="rounded-[10px] bg-brand p-5 text-white" aria-live="polite">
            <h3 className="text-lg font-bold">Estimasi biaya</h3>
            <ul className="mt-4 space-y-2 text-sm font-medium">
                {quote.lines.map((line) => (
                    <li key={line.key} className="flex justify-between gap-4">
                        <span className="text-brand-muted">
                            {line.label}
                            {line.quantity > 1 && ` × ${line.quantity}`}
                        </span>
                        <span className="shrink-0">{formatRupiah(line.amount)}</span>
                    </li>
                ))}
            </ul>
            <div className="mt-4 flex items-end justify-between border-t border-white/20 pt-4">
                <span className="font-medium">Total</span>
                <span className="text-[28px] leading-none font-bold">{formatRupiah(quote.total)}</span>
            </div>
            {showPayment && (
                <div className="mt-4 rounded-md bg-white p-3 text-brand">
                    <p className="flex justify-between gap-3 font-bold">
                        <span>DP {quote.dpPercent}% dibayar sekarang</span>
                        <span className="whitespace-nowrap">{formatRupiah(quote.dp)}</span>
                    </p>
                    <p className="mt-1 flex justify-between gap-3 text-sm font-medium text-brand/80">
                        <span>Sisa {100 - quote.dpPercent}% dibayar di studio</span>
                        <span className="whitespace-nowrap">{formatRupiah(quote.balance)}</span>
                    </p>
                </div>
            )}
            <dl className="mt-4 grid grid-cols-2 gap-3 text-sm">
                <div className="rounded-md bg-white/10 p-3">
                    <dt className="text-brand-muted">Durasi sesi</dt>
                    <dd className="font-bold">{formatMinutes(quote.studioMinutes)}</dd>
                </div>
                <div className="rounded-md bg-white/10 p-3">
                    <dt className="text-brand-muted">Total waktu</dt>
                    <dd className="font-bold">{formatMinutes(quote.totalMinutes)}</dd>
                </div>
            </dl>
        </div>
    );
}

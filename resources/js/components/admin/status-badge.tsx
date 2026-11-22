import { cn } from '@/lib/utils';

const STYLES: Record<string, string> = {
    pending_payment: 'bg-amber-100 text-amber-800',
    dp_paid: 'bg-sky-100 text-sky-800',
    paid: 'bg-emerald-100 text-emerald-800',
    completed: 'bg-brand text-white',
    cancelled: 'bg-zinc-200 text-zinc-700',
    expired: 'bg-red-100 text-red-700',
};

export default function StatusBadge({ value, label }: { value: string; label: string }) {
    return <span className={cn('inline-flex rounded-full px-2.5 py-0.5 text-xs font-bold whitespace-nowrap', STYLES[value] ?? 'bg-cream')}>{label}</span>;
}

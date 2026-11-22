import { cn } from '@/lib/utils';

type StepIndicatorProps = {
    steps: string[];
    current: number;
    reachable: number;
    onSelect: (index: number) => void;
};

export default function StepIndicator({ steps, current, reachable, onSelect }: StepIndicatorProps) {
    return (
        <ol className="flex gap-2 overflow-x-auto pb-1 sm:gap-3" aria-label="Langkah booking">
            {steps.map((step, index) => {
                const done = index < current;
                const active = index === current;

                return (
                    <li key={step} className="min-w-[120px] flex-1">
                        <button
                            type="button"
                            onClick={() => onSelect(index)}
                            disabled={index > reachable}
                            aria-current={active ? 'step' : undefined}
                            className="group flex w-full flex-col gap-2 text-left disabled:cursor-not-allowed"
                        >
                            <span className={cn('h-1.5 rounded-full transition-colors', active || done ? 'bg-brand' : 'bg-brand/15')} />
                            <span className={cn('flex items-center gap-2 text-sm font-bold', active ? 'text-brand' : 'text-brand/60')}>
                                <span
                                    className={cn(
                                        'flex size-6 shrink-0 items-center justify-center rounded-full text-xs',
                                        active || done ? 'bg-brand text-white' : 'border border-brand/40',
                                    )}
                                >
                                    {done ? '✓' : index + 1}
                                </span>
                                {step}
                            </span>
                        </button>
                    </li>
                );
            })}
        </ol>
    );
}

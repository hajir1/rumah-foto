import { cn } from '@/lib/utils';

type QuantityStepperProps = {
    id: string;
    label: string;
    hint?: string;
    value: number;
    min?: number;
    max: number;
    onChange: (value: number) => void;
};

export default function QuantityStepper({ id, label, hint, value, min = 0, max, onChange }: QuantityStepperProps) {
    const button =
        'flex size-10 items-center justify-center rounded-full border border-brand text-xl font-bold transition-colors hover:bg-brand hover:text-white disabled:cursor-not-allowed disabled:opacity-30 disabled:hover:bg-transparent disabled:hover:text-brand';

    return (
        <div className="flex flex-wrap items-center justify-between gap-x-4 gap-y-2 py-3">
            <div className="min-w-[190px] flex-1">
                <label htmlFor={id} className="font-bold">
                    {label}
                </label>
                {hint && <p className="mt-0.5 text-sm font-medium text-brand/70">{hint}</p>}
            </div>
            <div className="flex shrink-0 items-center gap-2">
                <button type="button" className={button} onClick={() => onChange(value - 1)} disabled={value <= min} aria-label={`Kurangi ${label}`}>
                    −
                </button>
                <input
                    id={id}
                    type="number"
                    inputMode="numeric"
                    min={min}
                    max={max}
                    value={value}
                    onChange={(event) => onChange(Math.min(max, Math.max(min, Number(event.target.value) || min)))}
                    className={cn('h-10 w-14 rounded-md border border-brand/30 bg-white text-center font-bold [appearance:textfield] focus:border-brand focus:outline-none [&::-webkit-inner-spin-button]:appearance-none')}
                />
                <button type="button" className={button} onClick={() => onChange(value + 1)} disabled={value >= max} aria-label={`Tambah ${label}`}>
                    +
                </button>
            </div>
        </div>
    );
}

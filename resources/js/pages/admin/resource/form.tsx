import { Head, Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { cn } from '@/lib/utils';
import type { Field, ImageValue, ResourceMeta } from '@/types';

type ResourceFormProps = {
    resource: ResourceMeta;
    fields: Field[];
    values: Record<string, unknown>;
    recordId: number | null;
    recordTitle?: string;
};

// eslint-disable-next-line @typescript-eslint/no-explicit-any
type FormValues = Record<string, any>;

const input =
    'mt-1.5 h-11 w-full rounded-[10px] border border-brand/20 bg-white px-3 font-medium focus:border-brand focus:ring-2 focus:ring-brand/15 focus:outline-none';

/** Builds the form state: uploads are sent as `<name>` / `<name>_new`, existing images as `<name>_keep`. */
function initialData(fields: Field[], values: Record<string, unknown>): FormValues {
    const data: FormValues = {};

    for (const field of fields) {
        const value = values[field.name];

        if (field.type === 'image') {
            data[field.name] = null;
            data[`${field.name}_remove`] = false;
        } else if (field.type === 'images') {
            data[`${field.name}_keep`] = ((value as ImageValue[]) ?? []).map((image) => image.path);
            data[`${field.name}_new`] = [];
        } else if (field.type === 'toggle') {
            data[field.name] = Boolean(value);
        } else if (field.type === 'checkboxes') {
            data[field.name] = (value as string[]) ?? [];
        } else {
            data[field.name] = value ?? '';
        }
    }

    return data;
}

export default function ResourceForm({ resource, fields, values, recordId, recordTitle }: ResourceFormProps) {
    const editing = recordId !== null;
    const hasFiles = fields.some((field) => field.type === 'image' || field.type === 'images');
    const form = useForm<FormValues>(initialData(fields, values));
    const errors = form.errors as Record<string, string>;

    const submit = (event: FormEvent) => {
        event.preventDefault();

        if (editing) {
            // Files cannot be sent with PUT multipart, so spoof the method.
            form.transform((data) => ({ ...data, _method: 'put' }));
            form.post(`${resource.baseUrl}/${recordId}`, { forceFormData: hasFiles, preserveScroll: true });
        } else {
            form.post(resource.baseUrl, { forceFormData: hasFiles, preserveScroll: true });
        }
    };

    const fieldError = (name: string) => {
        const message = errors[name] ?? Object.entries(errors).find(([key]) => key.startsWith(`${name}.`) || key.startsWith(`${name}_new`))?.[1];

        return message ? (
            <p className="mt-1 text-sm font-medium text-red-700" role="alert">
                {message}
            </p>
        ) : null;
    };

    const renderField = (field: Field) => {
        const value = form.data[field.name];
        const set = (next: unknown) => form.setData(field.name, next);

        switch (field.type) {
            case 'textarea':
            case 'lines':
                return (
                    <textarea
                        id={field.name}
                        rows={field.type === 'lines' ? 5 : 4}
                        className={cn(input, 'h-auto py-2.5')}
                        value={String(value ?? '')}
                        onChange={(event) => set(event.target.value)}
                    />
                );
            case 'select':
                return (
                    <select id={field.name} className={input} value={String(value ?? '')} onChange={(event) => set(event.target.value)}>
                        <option value="">Pilih…</option>
                        {Object.entries(field.options ?? {}).map(([optionValue, label]) => (
                            <option key={optionValue} value={optionValue}>
                                {label}
                            </option>
                        ))}
                    </select>
                );
            case 'checkboxes': {
                const selected = (value as string[]) ?? [];

                return (
                    <div className="mt-2 grid gap-2 sm:grid-cols-2">
                        {Object.entries(field.options ?? {}).map(([optionValue, label]) => (
                            <label key={optionValue} className="flex items-center gap-2 rounded-md border border-brand/15 bg-white px-3 py-2 text-sm font-medium">
                                <input
                                    type="checkbox"
                                    className="size-4 accent-[#764b28]"
                                    checked={selected.includes(optionValue)}
                                    onChange={(event) => set(event.target.checked ? [...selected, optionValue] : selected.filter((item) => item !== optionValue))}
                                />
                                {label}
                            </label>
                        ))}
                    </div>
                );
            }
            case 'toggle':
                return (
                    <label className="mt-2 inline-flex cursor-pointer items-center gap-3">
                        <input type="checkbox" className="peer sr-only" checked={Boolean(value)} onChange={(event) => set(event.target.checked)} />
                        <span className="relative h-6 w-11 rounded-full bg-zinc-300 transition-colors peer-checked:bg-brand after:absolute after:top-0.5 after:left-0.5 after:size-5 after:rounded-full after:bg-white after:transition-transform peer-checked:after:translate-x-5" />
                        <span className="text-sm font-medium">{value ? 'Ya' : 'Tidak'}</span>
                    </label>
                );
            case 'money':
                return (
                    <div className="relative">
                        <span className="pointer-events-none absolute top-1/2 left-3 mt-[3px] -translate-y-1/2 text-sm font-bold text-brand/60">Rp</span>
                        <input
                            id={field.name}
                            type="number"
                            min={0}
                            step={1000}
                            inputMode="numeric"
                            className={cn(input, 'pl-10')}
                            value={String(value ?? '')}
                            onChange={(event) => set(event.target.value)}
                        />
                    </div>
                );
            case 'image': {
                const current = values[field.name] as ImageValue | undefined;
                const file = value as File | null;
                const removed = Boolean(form.data[`${field.name}_remove`]);

                return (
                    <div className="mt-2 flex flex-wrap items-center gap-4">
                        {current?.url && !removed && !file && <img src={current.url} alt="" className="size-24 rounded-md object-cover" />}
                        {file && <img src={URL.createObjectURL(file)} alt="" className="size-24 rounded-md object-cover" />}
                        <div className="space-y-2">
                            <input
                                id={field.name}
                                type="file"
                                accept="image/jpeg,image/png,image/webp"
                                onChange={(event) => set(event.target.files?.[0] ?? null)}
                                className="block text-sm file:mr-3 file:h-9 file:rounded-md file:border-0 file:bg-brand file:px-3 file:font-bold file:text-white"
                            />
                            {current?.url && !file && (
                                <label className="flex items-center gap-2 text-sm font-medium">
                                    <input
                                        type="checkbox"
                                        className="accent-[#764b28]"
                                        checked={removed}
                                        onChange={(event) => form.setData(`${field.name}_remove`, event.target.checked)}
                                    />
                                    Hapus gambar
                                </label>
                            )}
                        </div>
                    </div>
                );
            }
            case 'images': {
                const existing = ((values[field.name] as ImageValue[]) ?? []).filter((image) =>
                    (form.data[`${field.name}_keep`] as (string | null)[]).includes(image.path),
                );
                const added = (form.data[`${field.name}_new`] as File[]) ?? [];

                return (
                    <div className="mt-2 space-y-3">
                        <div className="flex flex-wrap gap-3">
                            {existing.map((image) => (
                                <div key={image.path} className="relative">
                                    <img src={image.url ?? undefined} alt="" className="size-24 rounded-md object-cover" />
                                    <button
                                        type="button"
                                        onClick={() =>
                                            form.setData(
                                                `${field.name}_keep`,
                                                (form.data[`${field.name}_keep`] as string[]).filter((path) => path !== image.path),
                                            )
                                        }
                                        className="absolute -top-2 -right-2 grid size-6 place-items-center rounded-full bg-red-600 text-xs font-bold text-white"
                                        aria-label="Hapus foto"
                                    >
                                        ×
                                    </button>
                                </div>
                            ))}
                            {added.map((file, index) => (
                                <div key={`${file.name}-${index}`} className="relative">
                                    <img src={URL.createObjectURL(file)} alt="" className="size-24 rounded-md object-cover ring-2 ring-brand" />
                                    <button
                                        type="button"
                                        onClick={() => form.setData(`${field.name}_new`, added.filter((_, position) => position !== index))}
                                        className="absolute -top-2 -right-2 grid size-6 place-items-center rounded-full bg-red-600 text-xs font-bold text-white"
                                        aria-label="Batalkan foto baru"
                                    >
                                        ×
                                    </button>
                                </div>
                            ))}
                        </div>
                        <input
                            id={field.name}
                            type="file"
                            multiple
                            accept="image/jpeg,image/png,image/webp"
                            onChange={(event) => {
                                form.setData(`${field.name}_new`, [...added, ...Array.from(event.target.files ?? [])]);
                                event.target.value = '';
                            }}
                            className="block text-sm file:mr-3 file:h-9 file:rounded-md file:border-0 file:bg-brand file:px-3 file:font-bold file:text-white"
                        />
                    </div>
                );
            }
            default:
                return (
                    <input
                        id={field.name}
                        type={field.type === 'password' ? 'password' : field.type === 'email' ? 'email' : field.type === 'number' ? 'number' : field.type === 'date' ? 'date' : field.type === 'time' ? 'time' : 'text'}
                        autoComplete={field.type === 'password' ? 'new-password' : undefined}
                        className={input}
                        value={String(value ?? '')}
                        onChange={(event) => set(event.target.value)}
                    />
                );
        }
    };

    const title = editing ? `Ubah ${resource.singular.toLowerCase()}` : `Tambah ${resource.singular.toLowerCase()}`;

    return (
        <>
            <Head title={title} />
            <div className="mb-6">
                <Link href={resource.baseUrl} className="text-sm font-bold underline-offset-4 hover:underline">
                    ← {resource.title}
                </Link>
                <h1 className="mt-2 text-[28px] leading-display font-bold">
                    {title}
                    {recordTitle && <span className="block text-base font-medium text-brand/60">{recordTitle}</span>}
                </h1>
            </div>

            <form onSubmit={submit} className="max-w-3xl space-y-5 rounded-[10px] bg-white p-5 shadow-sm ring-1 ring-brand/10 lg:p-8" noValidate>
                {fields.map((field) => (
                    <div key={field.name}>
                        <label htmlFor={field.name} className="font-bold">
                            {field.label}
                            {field.required && <span className="text-red-600"> *</span>}
                        </label>
                        {renderField(field)}
                        {field.help && <p className="mt-1 text-sm font-medium text-brand/60">{field.help}</p>}
                        {fieldError(field.name)}
                    </div>
                ))}

                <div className="flex flex-wrap items-center gap-3 border-t border-brand/10 pt-5">
                    <button
                        type="submit"
                        disabled={form.processing}
                        className="h-11 rounded-[10px] bg-brand px-6 font-bold text-white hover:bg-brand-light disabled:opacity-50"
                    >
                        {form.processing ? 'Menyimpan…' : 'Simpan'}
                    </button>
                    <Link href={resource.baseUrl} className="font-bold underline-offset-4 hover:underline">
                        Batal
                    </Link>
                    {form.progress && <span className="text-sm font-medium">Mengunggah {form.progress.percentage}%</span>}
                </div>
            </form>
        </>
    );
}

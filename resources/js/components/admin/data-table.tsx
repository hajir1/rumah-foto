import { Link, router } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { useEffect, useRef, useState } from 'react';
import Pagination from '@/components/admin/pagination';
import StatusBadge from '@/components/admin/status-badge';
import { formatRupiah } from '@/lib/format';
import { formatDate } from '@/lib/pricing';
import { cn } from '@/lib/utils';
import type { Column, Filter, Paginated } from '@/types';

export type Row = { id: number | string } & Record<string, unknown>;

type DataTableProps = {
    baseUrl: string;
    columns: Column[];
    rows: Paginated<Row>;
    filters: Filter[];
    query: Record<string, string | number>;
    searchPlaceholder?: string | null;
    actions?: (row: Row) => ReactNode;
};

const dateTime = new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium', timeStyle: 'short', timeZone: 'Asia/Jakarta' });

function Cell({ column, value }: { column: Column; value: unknown }) {
    if (value === null || value === undefined || value === '') return <span className="text-brand/30">–</span>;

    switch (column.type) {
        case 'money':
            return <span className="font-bold whitespace-nowrap">{formatRupiah(Number(value))}</span>;
        case 'number':
            return <span className="tabular-nums">{String(value)}</span>;
        case 'boolean':
            return value ? (
                <span className="inline-flex rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-bold text-emerald-800">Ya</span>
            ) : (
                <span className="inline-flex rounded-full bg-zinc-100 px-2 py-0.5 text-xs font-bold text-zinc-600">Tidak</span>
            );
        case 'image':
            return <img src={String(value)} alt="" loading="lazy" className="size-11 rounded-md bg-cream object-cover" />;
        case 'badge':
            return <span className="inline-flex rounded-full bg-cream px-2.5 py-0.5 text-xs font-bold whitespace-nowrap">{String(value)}</span>;
        case 'status': {
            const status = value as { value: string; label: string };

            return <StatusBadge value={status.value} label={status.label} />;
        }
        case 'date':
            return <span className="whitespace-nowrap">{formatDate(String(value), false)}</span>;
        case 'datetime':
            return <span className="whitespace-nowrap">{dateTime.format(new Date(String(value)))}</span>;
        case 'link': {
            const link = value as { label: string; href: string };

            return (
                <Link href={link.href} className="font-bold whitespace-nowrap underline underline-offset-2">
                    {link.label}
                </Link>
            );
        }
        default:
            return <span>{String(value)}</span>;
    }
}

/**
 * Server-driven table: search (debounced), select filters, sortable headers,
 * page size and pagination all go through Inertia GET requests.
 */
export default function DataTable({ baseUrl, columns, rows, filters, query, searchPlaceholder, actions }: DataTableProps) {
    const [search, setSearch] = useState(String(query.search ?? ''));
    const first = useRef(true);

    const visit = (params: Record<string, string | number | null>) => {
        const merged = { ...query, ...params };
        const clean = Object.fromEntries(Object.entries(merged).filter(([, value]) => value !== '' && value !== null && value !== undefined));
        router.get(baseUrl, clean, { preserveState: true, preserveScroll: true, replace: true });
    };

    useEffect(() => {
        if (first.current) {
            first.current = false;

            return;
        }

        const timer = window.setTimeout(() => visit({ search, page: null }), 350);

        return () => window.clearTimeout(timer);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [search]);

    const sortBy = (key: string) => {
        const direction = query.sort === key && query.direction === 'asc' ? 'desc' : 'asc';
        visit({ sort: key, direction, page: null });
    };

    return (
        <div className="rounded-[10px] bg-white shadow-sm ring-1 ring-brand/10">
            <div className="flex flex-col gap-3 border-b border-brand/10 p-4 lg:flex-row lg:items-center">
                {searchPlaceholder && (
                    <input
                        type="search"
                        value={search}
                        onChange={(event) => setSearch(event.target.value)}
                        placeholder={searchPlaceholder}
                        aria-label="Cari"
                        className="h-10 w-full rounded-[10px] border border-brand/20 px-3 text-sm font-medium focus:border-brand focus:outline-none lg:max-w-xs"
                    />
                )}
                <div className="flex flex-wrap gap-2">
                    {filters.map((filter) => (
                        <select
                            key={filter.name}
                            value={String(query[filter.name] ?? '')}
                            onChange={(event) => visit({ [filter.name]: event.target.value, page: null })}
                            aria-label={filter.label}
                            className="h-10 rounded-[10px] border border-brand/20 bg-white px-3 text-sm font-medium"
                        >
                            <option value="">{filter.label}</option>
                            {filter.options.map((option) => (
                                <option key={option.value} value={option.value}>
                                    {option.label}
                                </option>
                            ))}
                        </select>
                    ))}
                </div>
                <label className="flex items-center gap-2 text-sm font-medium lg:ml-auto">
                    Tampilkan
                    <select
                        value={String(query.per_page ?? 10)}
                        onChange={(event) => visit({ per_page: event.target.value, page: null })}
                        className="h-10 rounded-[10px] border border-brand/20 bg-white px-2"
                    >
                        {[10, 25, 50, 100].map((size) => (
                            <option key={size} value={size}>
                                {size}
                            </option>
                        ))}
                    </select>
                </label>
            </div>

            <div className="overflow-x-auto">
                <table className="w-full text-left text-sm">
                    <thead className="bg-cream/60 text-xs tracking-wide text-brand/70 uppercase">
                        <tr>
                            {columns.map((column) => (
                                <th key={column.key} scope="col" className="px-4 py-3 font-bold whitespace-nowrap">
                                    {column.sortable ? (
                                        <button
                                            type="button"
                                            onClick={() => sortBy(column.key)}
                                            className="inline-flex items-center gap-1 uppercase hover:text-brand"
                                            aria-label={`Urutkan berdasarkan ${column.label}`}
                                        >
                                            {column.label}
                                            <span aria-hidden="true" className={cn(query.sort === column.key ? 'text-brand' : 'text-brand/30')}>
                                                {query.sort === column.key ? (query.direction === 'asc' ? '▲' : '▼') : '↕'}
                                            </span>
                                        </button>
                                    ) : (
                                        column.label
                                    )}
                                </th>
                            ))}
                            {actions && (
                                <th scope="col" className="px-4 py-3">
                                    <span className="sr-only">Aksi</span>
                                </th>
                            )}
                        </tr>
                    </thead>
                    <tbody className="divide-y divide-brand/10">
                        {rows.data.map((row) => (
                            <tr key={row.id} className="hover:bg-cream/40">
                                {columns.map((column) => (
                                    <td key={column.key} className="max-w-[320px] px-4 py-3 align-middle font-medium">
                                        <Cell column={column} value={row[column.key]} />
                                    </td>
                                ))}
                                {actions && <td className="px-4 py-3 text-right whitespace-nowrap">{actions(row)}</td>}
                            </tr>
                        ))}
                        {rows.data.length === 0 && (
                            <tr>
                                <td colSpan={columns.length + (actions ? 1 : 0)} className="px-4 py-10 text-center font-medium text-brand/60">
                                    Tidak ada data yang cocok.
                                </td>
                            </tr>
                        )}
                    </tbody>
                </table>
            </div>

            <div className="border-t border-brand/10 p-4">
                <Pagination page={rows} />
            </div>
        </div>
    );
}

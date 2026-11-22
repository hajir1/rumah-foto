import { Head, Link, router } from '@inertiajs/react';
import DataTable from '@/components/admin/data-table';
import type { Row } from '@/components/admin/data-table';
import type { Column, Filter, Paginated, ResourceMeta } from '@/types';

type ResourceIndexProps = {
    resource: ResourceMeta;
    columns: Column[];
    filters: Filter[];
    rows: Paginated<Row>;
    query: Record<string, string | number>;
};

export default function ResourceIndex({ resource, columns, filters, rows, query }: ResourceIndexProps) {
    const destroy = (row: Row) => {
        const name = String(row.name ?? row.title ?? row.question ?? row.date ?? `#${row.id}`);

        if (window.confirm(`Hapus ${resource.singular.toLowerCase()} "${name}"? Tindakan ini tidak bisa dibatalkan.`)) {
            router.delete(`${resource.baseUrl}/${row.id}`, { preserveScroll: true });
        }
    };

    const hasActions = resource.canEdit || resource.canDelete;

    return (
        <>
            <Head title={resource.title} />
            <div className="mb-6 flex flex-wrap items-center justify-between gap-3">
                <h1 className="text-[28px] leading-display font-bold">{resource.title}</h1>
                {resource.canCreate && (
                    <Link href={`${resource.baseUrl}/create`} className="inline-flex h-10 items-center rounded-[10px] bg-brand px-4 text-sm font-bold text-white hover:bg-brand-light">
                        + Tambah {resource.singular.toLowerCase()}
                    </Link>
                )}
            </div>

            <DataTable
                baseUrl={resource.baseUrl}
                columns={columns}
                rows={rows}
                filters={filters}
                query={query}
                searchPlaceholder={resource.searchPlaceholder}
                actions={
                    hasActions
                        ? (row) => (
                              <div className="inline-flex gap-2">
                                  {resource.canEdit && (
                                      <Link href={`${resource.baseUrl}/${row.id}/edit`} className="rounded-md border border-brand/20 px-3 py-1.5 text-xs font-bold hover:border-brand">
                                          Ubah
                                      </Link>
                                  )}
                                  {resource.canDelete && (
                                      <button
                                          type="button"
                                          onClick={() => destroy(row)}
                                          className="rounded-md border border-red-200 px-3 py-1.5 text-xs font-bold text-red-700 hover:border-red-500"
                                      >
                                          Hapus
                                      </button>
                                  )}
                              </div>
                          )
                        : undefined
                }
            />
        </>
    );
}

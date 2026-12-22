import { Head, router, usePage } from '@inertiajs/react';
import { ChevronDown, LayoutGrid, ListChecks, Table2, Tag } from 'lucide-react';
import { useCallback, useEffect, useMemo, useState } from 'react';

import { DataTable } from '@/components/data-table/data-table';
import type { SortDirection } from '@/components/data-table/data-table-column-header';
import { DataTablePagination } from '@/components/data-table/data-table-pagination';
import { DataTableFacetedFilter } from '@/components/data-table/data-table-faceted-filter';
import { FilterBar } from '@/components/data-table/filter-bar';
import { TableSearch } from '@/components/data-table/table-search';
import { useDataTable } from '@/components/data-table/use-data-table';
import { getDatasetColumns, SOURCE_LABELS, STATUS_LABELS, TAG_LABELS, type DatasetRow, type DatasetSource } from '@/components/dataset/columns';
import { PageGrid } from '@/components/dataset/page-grid';
import { PagePreviewDialog } from '@/components/dataset/page-preview-dialog';
import { TrainingSummary, type SetFilter, type TrainingGroup } from '@/components/dataset/training-summary';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuSeparator, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import { useRefreshOnReturn } from '@/hooks/use-refresh-on-return';
import { DashboardLayout } from '@/layouts/dashboard-layout';
import { send, SignedOut } from '@/lib/http';
import { cn } from '@/lib/utils';
import type { Paginated, SharedProps } from '@/types';

interface DatasetFilters {
    search: number | null;
    /** Only the pages a training run uses, to train or to test. */
    ready: true | null;
    split: string[];
    source: string[];
    origin: string[];
    status: string[];
    /** yes: saved or skipped on the labeling page; no: not looked at yet. */
    checked: string[];
    tag: string[];
    sort: string;
    direction: SortDirection;
    per_page: number;
    view: 'table' | 'grid';
}

interface DatasetProps {
    pages: Paginated<DatasetRow>;
    splitCounts: Record<string, number>;
    sourceCounts: Record<string, number>;
    checkedCounts: Record<string, number>;
    readyCount: number;
    training: TrainingGroup[];
    statusCounts: Record<string, number>;
    tagCounts: Record<string, number>;
    tagNames: string[];
    filters: DatasetFilters;
}

export default function Dataset({ pages, splitCounts, sourceCounts, checkedCounts, readyCount, training, statusCounts, tagCounts, tagNames, filters }: DatasetProps) {
    const { routes } = usePage<SharedProps>().props;
    // The editor opens in its own tab; coming back shows the page's new status.
    const refreshOnReturn = useRefreshOnReturn(['pages', 'splitCounts', 'sourceCounts', 'statusCounts', 'checkedCounts', 'readyCount', 'tagCounts', 'training']);
    const openEditor = (id: number) => {
        refreshOnReturn();
        window.open(`${routes.labeling}?page=${id}`, '_blank', 'noopener');
    };
    /** Walks the editor through every page these filters pick, in this order. */
    const openReview = () => {
        const query = new URLSearchParams({ review: '1', sort: filters.sort, direction: filters.direction });
        if (filters.search !== null) query.set('search', String(filters.search));
        if (filters.ready) query.set('ready', '1');
        for (const key of ['split', 'source', 'origin', 'status', 'checked', 'tag'] as const) {
            for (const v of filters[key]) query.append(`${key}[]`, v);
        }
        refreshOnReturn();
        window.open(`${routes.labeling}?${query}`, '_blank', 'noopener');
    };
    const [rows, setRows] = useState(pages.data);
    const [busy, setBusy] = useState<Set<string>>(new Set());
    const [error, setError] = useState<string | null>(null);
    const [previewId, setPreviewId] = useState<number | null>(null);
    const preview = rows.find((r) => r.id === previewId) ?? null;
    const setPreview = (row: DatasetRow | null) => setPreviewId(row?.id ?? null);
    const grid = filters.view === 'grid';
    const pageUrl = useCallback((id: number) => `${routes.labeling}/${id}`, [routes.labeling]);

    useEffect(() => setRows(pages.data), [pages.data]);

    const navigate = (overrides: Partial<Record<string, unknown>>) => {
        router.get(routes.dataset, { ...filters, ...overrides }, { preserveState: true, preserveScroll: true, replace: true });
    };

    /** Sets a tag on pages, showing it at once and putting it back if the server refuses. */
    const setTag = async (ids: number[], tag: string, on: boolean) => {
        const keys = ids.map((id) => `${id}:${tag}`);
        const before = new Map(rows.map((r) => [r.id, r.tags.includes(tag)]));
        setBusy((b) => new Set([...b, ...keys]));
        setRows((rs) => rs.map((r) => (ids.includes(r.id) ? { ...r, tags: on ? [...new Set([...r.tags, tag])] : r.tags.filter((t) => t !== tag) } : r)));
        try {
            const result = await send<{ data: Record<string, string[]> }>(routes.datasetTags, 'PATCH', { ids, tag, on });
            setRows((rs) => rs.map((r) => (result.data[r.id] ? { ...r, tags: result.data[r.id] } : r)));
            setError(null);
        } catch (e) {
            // Only this tag on these pages: others may have been set meanwhile.
            setRows((rs) => rs.map((r) => (ids.includes(r.id) ? { ...r, tags: before.get(r.id) ? [...new Set([...r.tags, tag])] : r.tags.filter((t) => t !== tag) } : r)));
            setError(e instanceof SignedOut ? 'You were signed out. Sign in again and retry.' : (e as Error).message);
        } finally {
            setBusy((b) => new Set([...b].filter((k) => !keys.includes(k))));
        }
    };

    const toggleTag = (row: DatasetRow, tag: string) => void setTag([row.id], tag, !row.tags.includes(tag));

    /** Takes a page out of the dataset, or puts it back as it was before the skip. */
    const setSkipped = async (row: DatasetRow, reason: string | null) => {
        const key = `${row.id}:skip`;
        const change = (part: Partial<DatasetRow>) => setRows((rs) => rs.map((r) => (r.id === row.id ? { ...r, ...part } : r)));
        setBusy((b) => new Set([...b, key]));
        try {
            if (reason) {
                await send(`${pageUrl(row.id)}/skip`, 'POST', { reason });
                // labeled_at stays the time before the skip: Undo gives it back.
                change({ status: 'skipped', skip_reason: reason });
            } else {
                // Skipped earlier: its labeled_at is the skip's own, so it counts as checked only if its cells were saved by hand.
                const skippedBefore = pages.data.some((r) => r.id === row.id && r.status === 'skipped');
                const { data } = await send<{ data: Pick<DatasetRow, 'status' | 'labeled_at'> }>(`${pageUrl(row.id)}/unskip`, 'POST', {
                    labeled_at: skippedBefore && !row.edits ? null : row.labeled_at,
                });
                change({ ...data, skip_reason: null });
            }
            setError(null);
        } catch (e) {
            setError(e instanceof SignedOut ? 'You were signed out. Sign in again and retry.' : (e as Error).message);
        } finally {
            setBusy((b) => new Set([...b].filter((k) => k !== key)));
        }
    };

    // Pages changed here so that the filters no longer pick them: they stay on screen, but the server's
    // list is shorter by that many, so Next starts that much earlier and no page is passed unseen.
    const gone = rows.filter((r) => {
        const status = filters.status.length ? filters.status.includes(r.status) : filters.search !== null || r.status !== 'skipped';
        const tag = !filters.tag.length || filters.tag.some((t) => (t === 'none' ? r.tags.length === 0 : r.tags.includes(t)));
        // A skip counts as checked.
        const checked = !filters.checked.length || filters.checked.includes(r.labeled_at || r.status === 'skipped' ? 'yes' : 'no');
        return !(status && tag && checked && (!filters.ready || r.status === 'done'));
    }).length;
    const pagination = useMemo(() => {
        if (!pages.next_page_url || gone === 0) return pages;
        const url = new URL(pages.next_page_url, window.location.origin);
        url.searchParams.set('shift', String(Number(url.searchParams.get('shift') ?? 0) + gone));
        return { ...pages, next_page_url: url.toString() };
    }, [pages, gone]);

    const columns = useMemo(
        () =>
            getDatasetColumns({
                sort: filters.sort,
                direction: filters.direction,
                onSort: (sort, direction) => navigate({ sort, direction }),
                tagNames,
                busy,
                onToggleTag: toggleTag,
                onPreview: setPreview,
            }),
        // eslint-disable-next-line react-hooks/exhaustive-deps
        [filters, tagNames, busy, rows],
    );

    const table = useDataTable(columns, rows, (row) => String(row.id));
    const selected = table.getSelectedRowModel().rows.map((r) => r.original.id);
    const isFiltered =
        filters.ready !== null ||
        filters.search !== null ||
        filters.split.length > 0 ||
        filters.source.length > 0 ||
        filters.origin.length > 0 ||
        filters.status.length > 0 ||
        filters.checked.length > 0 ||
        filters.tag.length > 0;

    // A set in the summary is a combination of filters; it is lit when exactly those are on.
    const same = (a: string[] = [], b: string[] = []) => a.length === b.length && a.every((v) => b.includes(v));
    const setActive = (f: SetFilter) =>
        same(f.source, filters.source) && same(f.origin, filters.origin) && same(f.split, filters.split) && same(f.status, filters.status) && filters.tag.length === 0 && filters.search === null;
    const selectSet = (f: SetFilter) =>
        navigate(setActive(f) ? { source: [], origin: [], split: [], status: [], page: undefined } : { source: [], origin: [], split: [], status: [], tag: [], search: undefined, ...f, page: undefined });

    return (
        <DashboardLayout
            title="Dataset"
            description="Everything the models train and are tested on"
            flush
            actions={
                <div className="flex items-center gap-2">
                    <div className="flex items-center rounded-full border border-input p-0.5" role="group" aria-label="View">
                        {(
                            [
                                ['table', Table2, 'Table'],
                                ['grid', LayoutGrid, 'Photos'],
                            ] as const
                        ).map(([view, Icon, label]) => (
                            <button
                                key={view}
                                type="button"
                                aria-pressed={filters.view === view}
                                onClick={() => filters.view !== view && navigate({ view, page: pages.current_page, shift: new URLSearchParams(window.location.search).get('shift') ?? undefined })}
                                className={cn(
                                    'flex h-7 items-center gap-1.5 rounded-full px-2.5 text-xs font-medium transition-colors [&_svg]:size-3.5',
                                    filters.view === view ? 'bg-muted text-foreground' : 'text-muted-foreground hover:text-foreground',
                                )}
                            >
                                <Icon />
                                {label}
                            </button>
                        ))}
                    </div>
                    <TableSearch
                        search={filters.search ? String(filters.search) : null}
                        placeholder="Page or scan number…"
                        label="Find a page"
                        onSearchChange={(search) => navigate({ search: search || undefined, page: undefined })}
                    />
                    <Button
                        size="sm"
                        className="rounded-full"
                        disabled={pages.total === 0}
                        onClick={openReview}
                        title="Open these pages one after another in the labeling editor, in this order"
                    >
                        <ListChecks />
                        Review {pages.total.toLocaleString()}
                    </Button>
                </div>
            }
            toolbar={
                <FilterBar
                    table={table}
                    total={pages.total}
                    isFiltered={isFiltered}
                    onReset={() =>
                        router.get(
                            routes.dataset,
                            { sort: filters.sort, direction: filters.direction, per_page: filters.per_page },
                            { preserveState: true, preserveScroll: true, replace: true },
                        )
                    }
                    csv={{
                        filename: 'dataset.csv',
                        header: ['Page', 'Scan', 'Source', 'Set', 'File', 'Split', 'Status', 'Skip reason', 'Tags', 'Cells', 'Phone cells', 'Seconds', 'Labeled at'],
                        row: (r) => [r.id, r.translation_id, r.source, r.origin, r.stem, r.split, r.status, r.skip_reason, r.tags.join(' '), r.cells, r.model_cells, r.seconds, r.labeled_at],
                    }}
                >
                    <label
                        className="flex h-8 cursor-pointer items-center gap-2 rounded-full border border-input px-3 text-sm font-medium transition-colors hover:bg-muted has-data-[state=checked]:bg-muted"
                        title="Used for training and testing: hand-labeled phone scans, 2025 app scans checked by hand, AngelinaDataset and DSBI"
                    >
                        <Checkbox checked={filters.ready === true} onCheckedChange={(on) => navigate({ ready: on === true ? 1 : undefined, page: undefined })} />
                        Ready
                        <span className="text-xs text-muted-foreground tabular-nums">{readyCount.toLocaleString()}</span>
                    </label>
                    <DataTableFacetedFilter
                        title="Source"
                        selected={filters.source}
                        onChange={(values) => navigate({ source: values, origin: [], page: undefined })}
                        options={(Object.keys(SOURCE_LABELS) as DatasetSource[]).map((s) => ({ label: SOURCE_LABELS[s], value: s, count: sourceCounts[s] ?? 0 }))}
                    />
                    <DataTableFacetedFilter
                        title="Status"
                        selected={filters.status}
                        onChange={(values) => navigate({ status: values, page: undefined })}
                        options={(['done', 'todo', 'skipped'] as const).map((s) => ({
                            // Skipped pages are out of the dataset; they show only when picked here.
                            label: s === 'skipped' ? 'Skipped (not in dataset)' : STATUS_LABELS[s],
                            value: s,
                            count: statusCounts[s] ?? 0,
                        }))}
                    />
                    <DataTableFacetedFilter
                        title="Checked"
                        selected={filters.checked}
                        onChange={(values) => navigate({ checked: values, page: undefined })}
                        options={[
                            { label: 'Not checked yet', value: 'no', count: checkedCounts.no ?? 0 },
                            { label: 'Checked by hand', value: 'yes', count: checkedCounts.yes ?? 0 },
                        ]}
                    />
                    <DataTableFacetedFilter
                        title="Split"
                        selected={filters.split}
                        onChange={(values) => navigate({ split: values, page: undefined })}
                        options={[
                            { label: 'Train', value: 'train', count: splitCounts.train ?? 0 },
                            { label: 'Val (old sets)', value: 'val', count: splitCounts.val ?? 0 },
                            { label: 'Test', value: 'test', count: splitCounts.test ?? 0 },
                        ]}
                    />
                    <DataTableFacetedFilter
                        title="Tags"
                        selected={filters.tag}
                        onChange={(values) => navigate({ tag: values, page: undefined })}
                        options={[
                            ...tagNames.map((t) => ({ label: TAG_LABELS[t] ?? t, value: t, count: tagCounts[t] ?? 0 })),
                            { label: 'No tags', value: 'none' },
                        ]}
                    />
                    {selected.length > 0 && (
                        <DropdownMenu>
                            <DropdownMenuTrigger asChild>
                                <Button variant="outline" size="sm" className="rounded-full">
                                    <Tag />
                                    Tag {selected.length} selected
                                    <ChevronDown />
                                </Button>
                            </DropdownMenuTrigger>
                            <DropdownMenuContent align="start">
                                {tagNames.map((t) => (
                                    <DropdownMenuItem key={`on-${t}`} onSelect={() => void setTag(selected, t, true)}>
                                        Mark {TAG_LABELS[t] ?? t}
                                    </DropdownMenuItem>
                                ))}
                                <DropdownMenuSeparator />
                                {tagNames.map((t) => (
                                    <DropdownMenuItem key={`off-${t}`} onSelect={() => void setTag(selected, t, false)}>
                                        Clear {TAG_LABELS[t] ?? t}
                                    </DropdownMenuItem>
                                ))}
                            </DropdownMenuContent>
                        </DropdownMenu>
                    )}
                    {grid && rows.length > 0 && (
                        <Button variant="ghost" size="sm" className="rounded-full" onClick={() => table.toggleAllPageRowsSelected(!table.getIsAllPageRowsSelected())}>
                            {table.getIsAllPageRowsSelected() ? 'Select none' : `Select all ${rows.length}`}
                        </Button>
                    )}
                    {error && <span className="text-sm text-destructive">{error}</span>}
                </FilterBar>
            }
        >
            <Head title="Dataset" />
            <TrainingSummary groups={training} active={setActive} onSelect={selectSet} />

            {grid ? (
                <div className="flex min-h-0 flex-1 flex-col">
                    <PageGrid
                        rows={rows}
                        tagNames={tagNames}
                        busy={busy}
                        selected={new Set(selected)}
                        onSelect={(row, on) => table.getRow(String(row.id)).toggleSelected(on)}
                        onToggleTag={toggleTag}
                        onSkip={(row, reason) => void setSkipped(row, reason)}
                        onUnskip={(row) => void setSkipped(row, null)}
                        onPreview={setPreview}
                        onEdit={(row) => openEditor(row.id)}
                        keysOn={preview === null}
                        scrollKey={`${pages.current_page}|${JSON.stringify(filters)}`}
                    />
                    <DataTablePagination table={table} pagination={pagination} onPerPageChange={(perPage) => navigate({ per_page: perPage })} />
                </div>
            ) : (
                <DataTable
                    table={table}
                    columnsCount={columns.length}
                    pagination={pagination}
                    onPerPageChange={(perPage) => navigate({ per_page: perPage })}
                    emptyMessage="No pages match these filters."
                    onRowClick={(row) => openEditor(row.id)}
                />
            )}
            <PagePreviewDialog
                row={preview}
                rows={rows}
                pageUrl={pageUrl}
                tagNames={tagNames}
                busy={busy}
                plain={grid}
                onToggleTag={toggleTag}
                onMove={setPreview}
                onClose={() => setPreview(null)}
                onEdit={(row) => openEditor(row.id)}
            />
        </DashboardLayout>
    );
}

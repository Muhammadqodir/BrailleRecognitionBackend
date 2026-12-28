import type { ColumnDef } from '@tanstack/react-table';

import { formatDateTime, Pill } from '@/components/badges';
import { DataTableColumnHeader, type SortDirection } from '@/components/data-table/data-table-column-header';
import { Checkbox } from '@/components/ui/checkbox';
import { ScanThumb } from '@/components/users/user-detail-dialog';
import { cn } from '@/lib/utils';

export interface DatasetRow {
    id: number;
    /** null for a page of an old set: it has a photo of its own. */
    translation_id: number | null;
    source: DatasetSource;
    /** Which old set the page came from (old_train, old_val or a benchmark); null for phone scans. */
    origin: string | null;
    /** The page's file name in its old set. */
    stem: string | null;
    image_url: string | null;
    /** A smaller picture, turned and cropped as the page is trained on. */
    thumb_url: string;
    /** The same, for the table's little squares. */
    small_url: string;
    split: 'train' | 'val' | 'test';
    status: 'todo' | 'done' | 'skipped';
    skip_reason: string | null;
    tags: string[];
    cells: number | null;
    model_cells: number | null;
    issues: Record<string, number> | null;
    edits: Record<string, number> | null;
    priority: number;
    labeled_by: string | null;
    labeled_at: string | null;
    seconds: number;
}

export type DatasetSource = 'phone' | 'app_2025' | 'angelina' | 'dsbi';

export const SOURCE_LABELS: Record<DatasetSource, string> = {
    phone: 'Phone scans',
    app_2025: '2025 app scans',
    angelina: 'AngelinaDataset',
    dsbi: 'DSBI',
};

/** What each source is, for tooltips. */
export const SOURCE_HINTS: Record<DatasetSource, string> = {
    phone: 'Scans the app read on the phone (since 4.0), labeled by hand on the labeling page',
    app_2025: 'App scans from 2025, labeled by the OCR server at the time',
    angelina: 'AngelinaDataset: book pages and user photos, labeled by people',
    dsbi: 'DSBI: flatbed scans of braille books, labeled by people',
};

export const ORIGIN_LABELS: Record<string, string> = {
    old_train: 'Old train set',
    old_val: 'Old val set',
    app_photos: 'App photos test',
    angelina_uploaded_test: 'Angelina uploaded test',
    angelina_val: 'Angelina val test',
    dsbi_scans: 'DSBI scans test',
};

export const SPLIT_LABELS: Record<DatasetRow['split'], string> = { train: 'Train', val: 'Val', test: 'Test' };

/** The line under a page's number: its scan, or for an old page its set and file. */
export function pageSubtitle(row: Pick<DatasetRow, 'translation_id' | 'origin' | 'stem'>): string {
    return row.translation_id !== null ? `scan ${row.translation_id}` : (row.stem ?? '');
}

/** What kind of braille a page shows. `key` sets it in the photo grid, the large view and the labeling editor. */
export const TAGS: Record<string, { label: string; hint: string; key: string }> = {
    two_sided: { label: 'Two-sided', hint: 'The back’s dents show between the dots. Label only the raised side.', key: 't' },
    box_braille: { label: 'Box braille', hint: 'Braille on a box or other packaging', key: 'o' },
    pc_screen: { label: 'PC screen', hint: 'A photo of a computer screen', key: 'p' },
    screenshot: { label: 'Screenshot', hint: 'A picture taken on the device itself, no camera', key: 's' },
    plate: { label: 'Plate', hint: 'A sign or a plate', key: 'l' },
};

export const TAG_LABELS: Record<string, string> = Object.fromEntries(Object.entries(TAGS).map(([tag, { label }]) => [tag, label]));

export const STATUS_LABELS: Record<DatasetRow['status'], string> = { todo: 'To label', done: 'Labeled', skipped: 'Skipped' };

export const SKIP_LABELS: Record<string, string> = {
    not_braille: 'not braille',
    unreadable: 'unreadable',
    rotated: 'turned',
    duplicate: 'duplicate',
    check_later: 'check later',
    other: 'other',
};

function duration(seconds: number): string {
    if (!seconds) return '—';
    return seconds < 60 ? `${seconds} s` : `${Math.round(seconds / 60)} min`;
}

/** What the admin changed against the phone's cells, or for a page not labeled yet, why it is in the queue. */
function changes(row: DatasetRow): string {
    if (row.status === 'done' && row.edits) {
        const e = row.edits;
        const parts = [
            e.added ? `+${e.added}` : null,
            e.deleted ? `−${e.deleted}` : null,
            e.moved ? `${e.moved} moved` : null,
            e.dots_changed ? `${e.dots_changed} dots` : null,
        ].filter(Boolean);
        return parts.length ? parts.join(' · ') : 'no changes';
    }
    if (row.status === 'todo' && row.issues) {
        const i = row.issues;
        const parts = [i.unsure ? `${i.unsure} unsure` : null, i.missed ? `${i.missed} missed` : null, i.dots ? `${i.dots} dots differ` : null].filter(Boolean);
        return parts.join(' · ') || '—';
    }
    return '—';
}

interface ColumnsOptions {
    sort: string;
    direction: SortDirection;
    onSort: (key: string, direction: SortDirection) => void;
    tagNames: string[];
    busy: Set<string>;
    onToggleTag: (row: DatasetRow, tag: string) => void;
    /** The photo was clicked: show it with its cells. */
    onPreview: (row: DatasetRow) => void;
}

export function getDatasetColumns({ sort, direction, onSort, tagNames, busy, onToggleTag, onPreview }: ColumnsOptions): ColumnDef<DatasetRow>[] {
    return [
        {
            id: 'select',
            header: ({ table }) => (
                <Checkbox
                    checked={table.getIsAllPageRowsSelected() || (table.getIsSomePageRowsSelected() && 'indeterminate')}
                    onCheckedChange={(value) => table.toggleAllPageRowsSelected(!!value)}
                    aria-label="Select all"
                />
            ),
            cell: ({ row }) => (
                <div onClick={(e) => e.stopPropagation()}>
                    <Checkbox checked={row.getIsSelected()} onCheckedChange={(value) => row.toggleSelected(!!value)} aria-label="Select row" />
                </div>
            ),
            enableHiding: false,
            size: 32,
        },
        {
            id: 'page',
            header: () => <DataTableColumnHeader title="Page" sortKey="id" currentSort={sort} currentDirection={direction} onSort={onSort} />,
            enableHiding: false,
            size: 170,
            cell: ({ row }) => (
                <div className="flex min-w-0 items-center gap-3">
                    <button
                        type="button"
                        title="Show the photo with its cells"
                        className="shrink-0 cursor-zoom-in rounded-md focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                        onClick={(e) => {
                            e.stopPropagation();
                            onPreview(row.original);
                        }}
                    >
                        <ScanThumb url={row.original.small_url} className="size-9" />
                    </button>
                    <div className="min-w-0">
                        <div className="font-medium tabular-nums">#{row.original.id}</div>
                        <div className="truncate font-mono text-xs text-muted-foreground" title={row.original.stem ?? undefined}>
                            {pageSubtitle(row.original)}
                        </div>
                    </div>
                </div>
            ),
        },
        {
            accessorKey: 'source',
            meta: { dropOrder: 6 },
            header: 'Source',
            size: 170,
            cell: ({ row }) => (
                <div className="min-w-0" title={SOURCE_HINTS[row.original.source]}>
                    <div className="truncate text-sm">{SOURCE_LABELS[row.original.source] ?? row.original.source}</div>
                    {row.original.origin && <div className="truncate text-xs text-muted-foreground">{ORIGIN_LABELS[row.original.origin] ?? row.original.origin}</div>}
                </div>
            ),
        },
        {
            accessorKey: 'split',
            meta: { dropOrder: 4 },
            header: 'Split',
            size: 80,
            cell: ({ row }) => <Pill>{SPLIT_LABELS[row.original.split] ?? row.original.split}</Pill>,
        },
        {
            accessorKey: 'status',
            header: 'Status',
            size: 160,
            cell: ({ row }) => (
                <span className={cn('text-sm', row.original.status === 'done' ? 'text-foreground' : 'text-muted-foreground')}>
                    {STATUS_LABELS[row.original.status]}
                    {row.original.status === 'skipped' && row.original.skip_reason && `: ${SKIP_LABELS[row.original.skip_reason] ?? row.original.skip_reason}`}
                </span>
            ),
        },
        {
            id: 'tags',
            header: 'Tags',
            size: 300,
            enableHiding: false,
            cell: ({ row }) => (
                <div className="flex flex-wrap gap-1.5" onClick={(e) => e.stopPropagation()}>
                    {tagNames.map((tag) => {
                        const on = row.original.tags.includes(tag);
                        return (
                            <button
                                key={tag}
                                type="button"
                                aria-pressed={on}
                                disabled={busy.has(`${row.original.id}:${tag}`)}
                                onClick={() => onToggleTag(row.original, tag)}
                                className={cn(
                                    'h-6 rounded-full border px-2.5 text-xs whitespace-nowrap transition-colors disabled:opacity-50',
                                    on ? 'border-primary bg-primary text-primary-foreground' : 'border-border text-muted-foreground hover:bg-muted hover:text-foreground',
                                )}
                            >
                                {TAG_LABELS[tag] ?? tag}
                            </button>
                        );
                    })}
                </div>
            ),
        },
        {
            id: 'cells',
            meta: { dropOrder: 5 },
            header: 'Cells',
            size: 90,
            cell: ({ row }) => (
                <span className="tabular-nums" title={row.original.model_cells !== null ? `The phone found ${row.original.model_cells}` : undefined}>
                    {row.original.cells ?? <span className="text-muted-foreground">{row.original.model_cells ?? '—'}</span>}
                </span>
            ),
        },
        {
            id: 'changes',
            meta: { dropOrder: 3 },
            header: 'Changes',
            size: 220,
            cell: ({ row }) => <span className="block truncate text-muted-foreground">{changes(row.original)}</span>,
        },
        {
            accessorKey: 'priority',
            meta: { dropOrder: 1 },
            header: () => <DataTableColumnHeader title="Priority" sortKey="priority" currentSort={sort} currentDirection={direction} onSort={onSort} />,
            size: 100,
            cell: ({ row }) => <span className="tabular-nums text-muted-foreground">{row.original.priority.toFixed(2)}</span>,
        },
        {
            accessorKey: 'seconds',
            meta: { dropOrder: 2 },
            header: () => <DataTableColumnHeader title="Time" sortKey="seconds" currentSort={sort} currentDirection={direction} onSort={onSort} />,
            size: 90,
            cell: ({ row }) => <span className="tabular-nums text-muted-foreground">{duration(row.original.seconds)}</span>,
        },
        {
            accessorKey: 'labeled_at',
            header: () => <DataTableColumnHeader title="Labeled" sortKey="labeled_at" currentSort={sort} currentDirection={direction} onSort={onSort} />,
            size: 190,
            cell: ({ row }) => {
                const text = row.original.labeled_at ? `${formatDateTime(row.original.labeled_at)}${row.original.labeled_by ? ` · ${row.original.labeled_by}` : ''}` : '—';

                return (
                    <span className="block truncate tabular-nums text-muted-foreground" title={text}>
                        {text}
                    </span>
                );
            },
        },
    ];
}

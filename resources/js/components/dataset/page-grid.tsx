import { Ban, ImageOff, PencilLine, Undo2 } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';

import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuLabel, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import { cn } from '@/lib/utils';

import { pageSubtitle, SKIP_LABELS, SOURCE_LABELS, TAGS, type DatasetRow } from './columns';

/** The tag's name with its key underlined, as in menus. */
function TagLabel({ tag }: { tag: string }) {
    const { label, key } = TAGS[tag] ?? { label: tag, key: '' };
    const at = key ? label.toLowerCase().indexOf(key) : -1;

    return at < 0 ? (
        label
    ) : (
        <>
            {label.slice(0, at)}
            <span className="underline underline-offset-2">{label[at]}</span>
            {label.slice(at + 1)}
        </>
    );
}

/** The page's tags as switches: one click sets or clears one. */
export function TagChips({ row, tagNames, busy, onToggle }: { row: DatasetRow; tagNames: string[]; busy: Set<string>; onToggle: (row: DatasetRow, tag: string) => void }) {
    return (
        <div className="flex min-w-0 flex-wrap items-center gap-1">
            {tagNames.map((tag) => {
                const on = row.tags.includes(tag);
                return (
                    <button
                        key={tag}
                        type="button"
                        aria-pressed={on}
                        disabled={busy.has(`${row.id}:${tag}`)}
                        title={TAGS[tag] ? `${TAGS[tag].hint} (${TAGS[tag].key.toUpperCase()})` : tag}
                        onClick={() => onToggle(row, tag)}
                        className={cn(
                            'h-6 rounded-full border px-1.5 text-[11px] font-medium whitespace-nowrap transition-colors',
                            on ? 'border-primary bg-primary text-primary-foreground' : 'border-input text-muted-foreground hover:bg-muted hover:text-foreground',
                        )}
                    >
                        <TagLabel tag={tag} />
                    </button>
                );
            })}
        </div>
    );
}

/** How many photos load at once with the page; the rest as they come near the screen. */
const EAGER = 12;

interface PageGridProps {
    rows: DatasetRow[];
    tagNames: string[];
    busy: Set<string>;
    selected: Set<number>;
    onSelect: (row: DatasetRow, on: boolean) => void;
    onToggleTag: (row: DatasetRow, tag: string) => void;
    onSkip: (row: DatasetRow, reason: string) => void;
    onUnskip: (row: DatasetRow) => void;
    onPreview: (row: DatasetRow) => void;
    onEdit: (row: DatasetRow) => void;
    /** Off while a dialog is open: its own keys work then. */
    keysOn: boolean;
    /** Changes with the list page, to start each one from the top. */
    scrollKey: string;
}

/**
 * The dataset as large photos, to look many pages over quickly: tags are
 * switches under each photo, and with the mouse on a photo their keys work
 * too. A skipped page stays in place, dimmed, until the next list page.
 */
export function PageGrid({ rows, tagNames, busy, selected, onSelect, onToggleTag, onSkip, onUnskip, onPreview, onEdit, keysOn, scrollKey }: PageGridProps) {
    const box = useRef<HTMLDivElement>(null);
    const hovered = useRef<number | null>(null);

    useEffect(() => {
        box.current?.scrollTo({ top: 0 });
        hovered.current = null;
    }, [scrollKey]);

    useEffect(() => {
        if (!keysOn) return;
        const onKey = (e: KeyboardEvent) => {
            const target = e.target as HTMLElement | null;
            if (e.metaKey || e.ctrlKey || e.altKey || e.repeat || target?.closest('input, textarea, select, [contenteditable], [role=menu], [role=dialog], [role=listbox]')) return;
            const row = rows.find((r) => r.id === hovered.current);
            if (!row) return;
            const key = e.key.toLowerCase();
            const tag = tagNames.find((t) => TAGS[t]?.key === key);
            if (tag) {
                if (!busy.has(`${row.id}:${tag}`)) onToggleTag(row, tag);
            } else if (key === 'e') {
                onEdit(row);
            } else {
                return;
            }
            e.preventDefault();
        };
        window.addEventListener('keydown', onKey);
        return () => window.removeEventListener('keydown', onKey);
    }, [keysOn, rows, tagNames, busy, onToggleTag, onEdit]);

    return (
        <div ref={box} className="min-h-0 flex-1 overflow-y-auto px-4 pt-3 pb-4 sm:px-6">
            {rows.length === 0 ? (
                <p className="py-10 text-center text-sm text-muted-foreground">No pages match these filters.</p>
            ) : (
                <div className="grid grid-cols-[repeat(auto-fill,minmax(min(100%,20rem),1fr))] gap-3">
                    {rows.map((row, i) => {
                        const skipped = row.status === 'skipped';
                        const skipping = busy.has(`${row.id}:skip`);
                        return (
                            <article
                                key={row.id}
                                onMouseEnter={() => (hovered.current = row.id)}
                                onMouseLeave={() => hovered.current === row.id && (hovered.current = null)}
                                className={cn('overflow-hidden rounded-lg border bg-card transition-shadow hover:ring-2 hover:ring-ring/40', selected.has(row.id) && 'ring-2 ring-primary')}
                            >
                                <div className="flex h-8 items-center gap-2 px-2 text-xs">
                                    <Checkbox
                                        className="size-3.5"
                                        checked={selected.has(row.id)}
                                        onCheckedChange={(on) => onSelect(row, on === true)}
                                        aria-label={`Select page ${row.id}`}
                                    />
                                    <span className="font-semibold tabular-nums">#{row.id}</span>
                                    <span className="truncate text-muted-foreground" title={`${SOURCE_LABELS[row.source]} · ${pageSubtitle(row)}`}>
                                        {SOURCE_LABELS[row.source]} · {row.split}
                                    </span>
                                    <span className="ml-auto shrink-0 tabular-nums text-muted-foreground">
                                        {row.cells !== null ? `${row.cells} cells` : row.model_cells !== null ? `${row.model_cells} found` : ''}
                                    </span>
                                    <div className="-mr-1 flex shrink-0 items-center">
                                        {skipped ? (
                                            <Button variant="ghost" size="sm" className="h-6 px-1.5" disabled={skipping} onClick={() => onUnskip(row)}>
                                                <Undo2 />
                                                Undo
                                            </Button>
                                        ) : (
                                            <DropdownMenu>
                                                <DropdownMenuTrigger asChild>
                                                    <Button variant="ghost" size="icon" className="size-6" disabled={skipping} title="Skip: take out of the dataset" aria-label={`Skip page ${row.id}`}>
                                                        <Ban />
                                                    </Button>
                                                </DropdownMenuTrigger>
                                                <DropdownMenuContent align="end">
                                                    <DropdownMenuLabel>Take out of the dataset</DropdownMenuLabel>
                                                    {Object.entries(SKIP_LABELS).map(([reason, label]) => (
                                                        <DropdownMenuItem key={reason} onSelect={() => onSkip(row, reason)}>
                                                            {label.charAt(0).toUpperCase() + label.slice(1)}
                                                        </DropdownMenuItem>
                                                    ))}
                                                </DropdownMenuContent>
                                            </DropdownMenu>
                                        )}
                                        <Button variant="ghost" size="icon" className="size-6" title="Open in the editor (E)" aria-label={`Edit page ${row.id}`} onClick={() => onEdit(row)}>
                                            <PencilLine />
                                        </Button>
                                    </div>
                                </div>
                                <div className="relative aspect-[4/5] bg-neutral-900">
                                    <button type="button" className="absolute inset-0 cursor-zoom-in" aria-label={`Look at page ${row.id} larger`} onClick={() => onPreview(row)}>
                                        <Photo key={row.thumb_url} row={row} dimmed={skipped} first={i < EAGER} />
                                    </button>
                                    {skipped && (
                                        <div className="pointer-events-none absolute inset-0 flex items-center justify-center">
                                            <span className="rounded-full bg-black/75 px-3 py-1 text-sm font-medium text-white">Skipped: {SKIP_LABELS[row.skip_reason ?? ''] ?? row.skip_reason}</span>
                                        </div>
                                    )}
                                </div>
                                <div className="p-1.5">
                                    <TagChips row={row} tagNames={tagNames} busy={busy} onToggle={onToggleTag} />
                                </div>
                            </article>
                        );
                    })}
                </div>
            )}
        </div>
    );
}

/** The small picture; the full photo if this server could not make one. */
function Photo({ row, dimmed, first }: { row: DatasetRow; dimmed: boolean; first: boolean }) {
    const [sources, setSources] = useState([row.thumb_url, row.image_url].filter((s): s is string => Boolean(s)));

    return sources.length > 0 ? (
        <img src={sources[0]} alt="" loading={first ? 'eager' : 'lazy'} decoding="async" className={cn('size-full object-contain transition-opacity', dimmed && 'opacity-30')} onError={() => setSources((s) => s.slice(1))} />
    ) : (
        <ImageOff className="m-auto size-6 text-white/50" />
    );
}

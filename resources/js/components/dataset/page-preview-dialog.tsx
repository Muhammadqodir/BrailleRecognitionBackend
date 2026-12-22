import { ArrowUpRight, ChevronLeft, ChevronRight, LoaderCircle, PencilLine } from 'lucide-react';
import { useEffect, useState } from 'react';

import { dotPosition, turnedSize, turnMatrix } from '@/components/labeling/cells';
import { COLORS } from '@/components/labeling/editor';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from '@/components/ui/dialog';

import { pageSubtitle, SOURCE_LABELS, TAGS, type DatasetRow } from './columns';
import { TagChips } from './page-grid';

interface PreviewData {
    photo_url: string | null;
    width: number;
    height: number;
    rotation: number;
    model_cells: number[][];
    cells: number[][] | null;
}

interface PagePreviewDialogProps {
    row: DatasetRow | null;
    /** The list page the row is on, for previous and next. */
    rows: DatasetRow[];
    pageUrl: (id: number) => string;
    tagNames: string[];
    busy: Set<string>;
    /** Open with the cells hidden. */
    plain: boolean;
    onToggleTag: (row: DatasetRow, tag: string) => void;
    onMove: (row: DatasetRow) => void;
    onClose: () => void;
    onEdit: (row: DatasetRow) => void;
}

/**
 * A page's photo with its cells drawn on it: the labeled cells once it is
 * labeled, the phone's own before. Loaded from the labeling page's JSON.
 * Arrow keys walk the list; the tags can be set here too. From the photo
 * grid it opens without the cells, so the paper itself can be seen.
 */
export function PagePreviewDialog({ row, rows, pageUrl, tagNames, busy, plain, onToggleTag, onMove, onClose, onEdit }: PagePreviewDialogProps) {
    const [data, setData] = useState<PreviewData | null>(null);
    const [error, setError] = useState<string | null>(null);
    const [showDots, setShowDots] = useState(true);
    const [showCells, setShowCells] = useState(!plain);
    useEffect(() => setShowCells(!plain), [plain]);

    const id = row?.id;
    const at = rows.findIndex((r) => r.id === id);
    const prev = at > 0 ? rows[at - 1] : null;
    const next = at >= 0 ? (rows[at + 1] ?? null) : null;

    useEffect(() => {
        if (!row) return;
        const onKey = (e: KeyboardEvent) => {
            if (e.metaKey || e.ctrlKey || e.altKey) return;
            const key = e.key.toLowerCase();
            const tag = tagNames.find((t) => TAGS[t]?.key === key);
            if (key === 'arrowleft' && prev) onMove(prev);
            else if (key === 'arrowright' && next) onMove(next);
            else if (e.repeat) return;
            else if (tag && !busy.has(`${row.id}:${tag}`)) onToggleTag(row, tag);
            else if (key === 'c') setShowCells((v) => !v);
            else if (key === 'e') onEdit(row);
            else return;
            e.preventDefault();
        };
        window.addEventListener('keydown', onKey);
        return () => window.removeEventListener('keydown', onKey);
    }, [row, prev, next, tagNames, busy, onToggleTag, onMove, onEdit]);

    useEffect(() => {
        if (id === undefined) return;
        let cancelled = false;
        setData(null);
        setError(null);
        fetch(pageUrl(id), { headers: { Accept: 'application/json' } })
            .then((r) => (r.ok ? r.json() : Promise.reject(new Error(r.status === 401 ? 'You were signed out.' : `Request failed with ${r.status}`))))
            .then(({ data }: { data: PreviewData }) => !cancelled && setData(data))
            .catch((e: Error) => !cancelled && setError(e.message));
        return () => {
            cancelled = true;
        };
        // By number: tagging the page must not load its photo again.
    }, [id, pageUrl]);

    const labeled = Boolean(data?.cells);
    // Saved cells are in the photo as it was turned for labeling; the phone's are in the photo as stored.
    const rotation = labeled ? (data?.rotation ?? 0) : 0;
    const cells = data ? (data.cells ?? data.model_cells) : [];
    const frame = data ? turnedSize(data.width, data.height, rotation) : { w: 1, h: 1 };
    const color = labeled ? COLORS.human : COLORS.model;
    const stroke = Math.max(frame.w, frame.h) / 600;

    return (
        <Dialog open={row !== null} onOpenChange={(open) => !open && onClose()}>
            <DialogContent className="flex max-h-[92vh] flex-col gap-3 sm:max-w-5xl">
                <DialogHeader>
                    <DialogTitle>
                        Page #{row?.id} · {row && (row.translation_id !== null ? pageSubtitle(row) : `${SOURCE_LABELS[row.source]} · ${row.stem}`)}
                    </DialogTitle>
                    <DialogDescription>
                        {data
                            ? `${cells.length} ${labeled ? 'labeled cells' : 'cells the phone found (not labeled yet)'}${rotation ? ` · turned ${rotation}°` : ''}`
                            : 'Loading…'}
                    </DialogDescription>
                </DialogHeader>

                <div className="flex min-h-0 flex-1 items-center justify-center overflow-auto rounded-md bg-neutral-900">
                    {error ? (
                        <p className="p-6 text-sm text-destructive">{error}</p>
                    ) : !data ? (
                        <LoaderCircle className="m-12 size-5 animate-spin text-muted-foreground" />
                    ) : data.photo_url ? (
                        <svg viewBox={`0 0 ${frame.w} ${frame.h}`} className="max-h-[72vh] w-auto max-w-full" style={{ aspectRatio: `${frame.w} / ${frame.h}` }}>
                            <image
                                href={data.photo_url}
                                width={data.width}
                                height={data.height}
                                preserveAspectRatio="none"
                                transform={`matrix(${turnMatrix(rotation, data.width, data.height).join(' ')})`}
                            />
                            {showCells && cells.map((c, i) => {
                                const w = c[2] - c[0];
                                const h = c[3] - c[1];
                                return (
                                    <g key={i}>
                                        <rect x={c[0]} y={c[1]} width={w} height={h} fill="none" stroke={color} strokeWidth={stroke} />
                                        {showDots &&
                                            [0, 1, 2, 3, 4, 5]
                                                .filter((d) => c[4] & (1 << d))
                                                .map((d) => {
                                                    const { fx, fy } = dotPosition(d);
                                                    return <circle key={d} cx={c[0] + w * fx} cy={c[1] + h * fy} r={Math.min(w, h) * 0.08} fill={color} fillOpacity={0.85} />;
                                                })}
                                    </g>
                                );
                            })}
                        </svg>
                    ) : (
                        <p className="p-6 text-sm text-muted-foreground">No photo</p>
                    )}
                </div>

                <div className="flex items-center justify-between gap-2">
                    <div className="flex items-center gap-1">
                        <Button variant="outline" size="icon-sm" disabled={!prev} onClick={() => prev && onMove(prev)} title="Previous page (←)" aria-label="Previous page">
                            <ChevronLeft />
                        </Button>
                        <Button variant="outline" size="icon-sm" disabled={!next} onClick={() => next && onMove(next)} title="Next page (→)" aria-label="Next page">
                            <ChevronRight />
                        </Button>
                        <Button variant="ghost" size="sm" onClick={() => setShowCells((v) => !v)} disabled={!data} title="C">
                            {showCells ? 'Hide cells' : 'Show cells'}
                        </Button>
                        {showCells && (
                            <Button variant="ghost" size="sm" onClick={() => setShowDots((v) => !v)} disabled={!data}>
                                {showDots ? 'Hide dots' : 'Show dots'}
                            </Button>
                        )}
                    </div>
                    {row && <TagChips row={row} tagNames={tagNames} busy={busy} onToggle={onToggleTag} />}
                    {row && (
                        <Button size="sm" onClick={() => onEdit(row)}>
                            <PencilLine />
                            Open in editor
                            <ArrowUpRight className="opacity-70" />
                        </Button>
                    )}
                </div>
            </DialogContent>
        </Dialog>
    );
}

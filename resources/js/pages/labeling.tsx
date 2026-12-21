import { Head, router, usePage } from '@inertiajs/react';
import { ArrowLeft, ArrowRight, Check, ChevronDown, Crop, Eye, EyeOff, Keyboard, LoaderCircle, Maximize, Redo2, RotateCw, ScanSearch, Sparkles, Trash2, Undo2, X } from 'lucide-react';
import { useCallback, useEffect, useMemo, useRef, useState, type ReactNode } from 'react';

import { ORIGIN_LABELS, SOURCE_LABELS } from '@/components/dataset/columns';
import { DotPad, Loupe } from '@/components/labeling/cell-panel';
import {
    boxOf,
    editStats,
    isChecked,
    isUnsure,
    match,
    readingOrder,
    turnBox,
    turnedSize,
    typicalSize,
    type Box,
    type LabelCell,
    type Suggestion,
} from '@/components/labeling/cells';
import { DET_CONF, detectCells } from '@/components/labeling/detector';
import { classify, grayPhoto, snap, turnedPhoto, type GrayPhoto } from '@/components/labeling/dot-classifier';
import { COLORS, Editor, type EditorHandle } from '@/components/labeling/editor';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { DashboardLayout } from '@/layouts/dashboard-layout';
import { send, SignedOut } from '@/lib/http';
import { languageName } from '@/lib/languages';
import type { SharedProps } from '@/types';

interface SplitStats {
    todo: number;
    done: number;
    skipped: number;
}

interface Stats {
    train: SplitStats;
    test: SplitStats;
    cells: number;
    seconds: number;
    today: number;
}

interface LabelingProps {
    startId: number | null;
    /** The translations list the start page was opened from with Tune: saving or skipping it goes back there. */
    returnUrl: string | null;
    stats: Stats;
    skipReasons: string[];
    tagNames: string[];
    langs: string[];
    classifierUrl: string | null;
    /** The newer detector a page starts from instead of the phone's cells, when installed. */
    detectorUrl: string | null;
    readerInstalled: boolean;
    /** Opened with Review from the Dataset page: the pages its filters picked, in its order. */
    review: Review | null;
}

interface Review {
    ids: number[];
    /** Of those, the ones already saved or skipped when the review started. */
    checked: number[];
    /** The filters as a query string, to keep the review across a reload. */
    query: string;
    /** The Dataset page with the same filters. */
    returnUrl: string;
}

interface PageData {
    id: number;
    /** null for a page of an old set (2025 app scans, AngelinaDataset, DSBI): it came labeled, with a photo of its own. */
    translation_id: number | null;
    source: 'phone' | 'app_2025' | 'angelina' | 'dsbi';
    origin: string | null;
    stem: string | null;
    photo_url: string | null;
    /** The photo's own size, unturned: model cells and suggestions are in it. */
    width: number;
    height: number;
    split: 'train' | 'val' | 'test';
    status: 'todo' | 'done' | 'skipped';
    skip_reason: string | null;
    tags: string[];
    /** Clockwise turn the saved cells are in. */
    rotation: number;
    /** [x1, y1, x2, y2] of the turned photo kept when saved; null = all of it. */
    crop: number[] | null;
    priority: number;
    issues: Record<string, number> | null;
    model_cells: number[][];
    suggestions: Suggestion[];
    cells: number[][] | null;
    lang: string;
    text: string | null;
    labeled_at: string | null;
    labeled_by: string | null;
    seconds: number;
    prev_id: number | null;
}

/** Server cells below this are too unsure to suggest. */
const SUGGEST_MIN = 0.35;

const SKIP_LABELS: Record<string, string> = {
    not_braille: 'Not braille',
    unreadable: 'Photo unreadable',
    rotated: 'Turned or upside down',
    duplicate: 'Duplicate',
    check_later: 'Check later',
    other: 'Other',
};

const TAG_LABELS: Record<string, { label: string; hint: string; key: string }> = {
    two_sided: { label: 'Two-sided', hint: 'The back’s dents show between the dots. Label only the raised side.', key: 'T' },
    side_light: { label: 'Light from below / side', hint: 'Raised dots can look like dents in this light.', key: 'L' },
    recheck: {
        label: 'Recheck',
        hint: 'The model disagrees with these labels where it is sure: cells left out, extra boxes or dots. Look again, then untick.',
        key: 'K',
    },
};

const SHORTCUTS: [string, string][] = [
    ['Click a box', 'Select it; drag to move, corners to resize'],
    ['Shift + click / Shift + drag', 'Select several cells; drag one to move all, a corner to resize all'],
    ['⌘A', 'Select every cell'],
    ['Drag on the photo', 'Draw a new cell'],
    ['Double-click / N', 'Add a cell of the usual size, centred on its dots'],
    ['B', 'Add a cell the size of the last one, next to the selected cell; drag it into place'],
    ['Click a red dashed box', 'Take the server’s cell'],
    ['1 – 6', 'Toggle that dot of the selected cell'],
    ['Tab / Shift+Tab', 'Next / previous cell in reading order'],
    ['V', 'The selected cell is right: mark it checked, go to the next unsure one'],
    ['U', 'Use the server’s dots for the selected cell'],
    ['C', 'Re-read the selected cell’s dots with the model'],
    ['A', 'Take all server suggestions'],
    ['Delete', 'Delete the selected cells; the red boxes under them go too, also when cells are moved'],
    ['Arrows', 'Nudge (Shift: 5 px); Alt + arrows: resize'],
    ['R', 'Turn the photo a quarter clockwise, cells and all'],
    ['X', 'Crop: drag the edges in to cut off the table and other background; Enter keeps the part inside (its cells only), Esc cancels'],
    ['M', 'Read the whole page again with the model, as it is turned now (replaces the cells; ⌘Z undoes). The number next to its button is the model threshold: lower it for faint pages'],
    ['H / D', 'Hide boxes / dots'],
    ['Space + drag, scroll', 'Pan'],
    ['Pinch, ⌘ + scroll, + / −', 'Zoom; F fits'],
    ['⌘Z / ⇧⌘Z', 'Undo / redo'],
    ['T / L / K', 'Mark the page two-sided / lit from below or the side / to recheck'],
    ['Enter', 'Save and go to the next page'],
    ['J', 'Skip the page as not braille (junk)'],
    ['[ / ]', 'Review: the previous / next page, without saving'],
];

/**
 * Unsaved work on a page, kept in this browser after every change so a lost
 * session or a closed tab does not lose it. `base` is when the page was last
 * saved: a draft older than a later save is dropped.
 */
interface Draft {
    base: string | null;
    savedAt: number;
    cells: LabelCell[];
    rejected: number[];
    tags?: string[];
    /** The turn the draft's cells are in. */
    rotation?: number;
    crop?: Box | null;
}

const draftKey = (id: number) => `labeling-draft:${id}`;

function readDraft(id: number): Draft | null {
    try {
        const raw = localStorage.getItem(draftKey(id));
        return raw ? (JSON.parse(raw) as Draft) : null;
    } catch {
        return null;
    }
}

function writeDraft(id: number, draft: Draft) {
    try {
        localStorage.setItem(draftKey(id), JSON.stringify(draft));
    } catch {
        // Storage full or blocked: the page still works, only without the safety net.
    }
}

function clearDraft(id: number) {
    try {
        localStorage.removeItem(draftKey(id));
    } catch {
        // Nothing to clear.
    }
}

function formatHours(seconds: number): string {
    const h = Math.floor(seconds / 3600);
    const m = Math.round((seconds % 3600) / 60);
    return h ? `${h} h ${m} min` : `${m} min`;
}

/** Whether a box's centre is inside the crop (always, with no crop): the server keeps the same cells. */
function inCrop(b: Box, crop: Box | null): boolean {
    if (!crop) return true;
    const cx = (b.x1 + b.x2) / 2;
    const cy = (b.y1 + b.y2) / 2;
    return cx >= crop.x1 && cx <= crop.x2 && cy >= crop.y1 && cy <= crop.y2;
}

/** The phone's cells (or a newer model's, same shape) as the page starts from them. */
function startCells(rows: number[][], suggestions: Suggestion[], firstId: number): LabelCell[] {
    let id = firstId;
    const cells: LabelCell[] = rows.map((c) => ({ ...boxOf(c), id: id++, pattern: c[4], origin: 'model', score: c[5], margin: c[6] }));
    // Where both found a cell but read different dots, keep the server's reading to offer.
    const sure = suggestions.filter((s) => s[5] >= 0.5);
    for (const [i, j] of match(cells, sure.map(boxOf))) {
        if (sure[j][4] !== cells[i].pattern) cells[i].serverPattern = sure[j][4];
    }
    return cells;
}

export default function Labeling({ startId, returnUrl, stats: initialStats, skipReasons, tagNames, langs, classifierUrl, detectorUrl, readerInstalled, review }: LabelingProps) {
    const { routes } = usePage<SharedProps>().props;
    const [pageId, setPageId] = useState<number | null>(startId);
    const [page, setPage] = useState<PageData | null>(null);
    const [loading, setLoading] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const [stats, setStats] = useState(initialStats);
    /** Opened with Tune and still on that page. */
    const tuning = returnUrl !== null && pageId === startId;
    // Tune opens this page in a tab of its own (one history entry). There,
    // finishing closes the tab and the Translations tab behind it refreshes.
    const [ownTab] = useState(() => window.history.length <= 1);
    const leaveTuning = useCallback(
        (force = false) => {
            if (!returnUrl) return;
            if (ownTab) {
                window.close();
            }
            // Not closable (or not our own tab): show the list here instead.
            window.setTimeout(() => (force ? (window.location.href = returnUrl) : router.visit(returnUrl)), 150);
        },
        [ownTab, returnUrl],
    );
    /** Where the page is in the review, and the pages before and after it there. */
    const reviewAt = review && pageId !== null ? review.ids.indexOf(pageId) : -1;
    const reviewPrev = review && reviewAt > 0 ? review.ids[reviewAt - 1] : null;
    const reviewNext = review && reviewAt >= 0 ? (review.ids[reviewAt + 1] ?? null) : null;
    /** Pages of the review saved or skipped, before it or in it. */
    const [reviewChecked, setReviewChecked] = useState(() => new Set(review?.checked ?? []));
    const markChecked = useCallback((id: number) => setReviewChecked((s) => (s.has(id) ? s : new Set([...s, id]))), []);
    /** Back to the Dataset page: closes this tab when Review opened it. */
    const leaveReview = useCallback(() => {
        if (!review) return;
        if (ownTab) window.close();
        window.setTimeout(() => (window.location.href = review.returnUrl), 150);
    }, [ownTab, review]);
    /** After a save or skip: the review's next page, or the queue's. */
    const moveOn = useCallback(
        (queueNext: number | null) => {
            const next = review ? reviewNext : queueNext;
            setPageId(next);
            if (!next) setPage(null);
        },
        [review, reviewNext],
    );
    const [cells, setCells] = useState<LabelCell[]>([]);
    /** The cells the page opened with, and the turn they are in. */
    const initialCells = useRef<LabelCell[]>([]);
    const initialRotation = useRef(0);
    /** Selected cell ids, the last one selected last: it is the one the panel shows. */
    const [selection, setSelection] = useState<number[]>([]);
    const selectedId = selection.length ? selection[selection.length - 1] : null;
    const selectedIds = useMemo(() => new Set(selection), [selection]);
    const setSelectedId = useCallback((id: number | null) => setSelection(id === null ? [] : [id]), []);
    const [rejected, setRejected] = useState<Set<number>>(new Set());
    const [tags, setTags] = useState<string[]>([]);
    /** How far the photo is turned clockwise: the cells are in the turned photo. */
    const [rotation, setRotation] = useState(0);
    const rotationRef = useRef(rotation);
    rotationRef.current = rotation;
    /** The part of the turned photo kept: cells outside it are background. */
    const [crop, setCrop] = useState<Box | null>(null);
    /** Crop mode, with the crop as it was before, to put back on cancel. */
    const [cropping, setCropping] = useState<{ before: Box | null } | null>(null);
    /** The photo as shown: the file itself, or a turned copy of it. */
    const [shownUrl, setShownUrl] = useState<string | null>(null);
    const [showBoxes, setShowBoxes] = useState(true);
    const [showDots, setShowDots] = useState(true);
    const [showHelp, setShowHelp] = useState(false);
    const [saving, setSaving] = useState(false);
    const [notice, setNotice] = useState<ReactNode>(null);
    const [restoredAt, setRestoredAt] = useState<number | null>(null);
    const [lang, setLang] = useState('EN');
    const [reading, setReading] = useState<{ text: string; braille: string } | null>(null);
    const [readingBusy, setReadingBusy] = useState(false);
    const [dirty, setDirty] = useState(false);
    /** Where the page's starting cells came from: the phone, or the newer model run here. */
    const [source, setSource] = useState<{ kind: 'phone' | 'running' | 'model' | 'failed'; cells?: number; seconds?: number; conf?: number }>({ kind: 'phone' });
    /** The detector's score threshold for M: lower finds more cells on faint pages. Each page starts at the app's. */
    const [threshold, setThreshold] = useState(DET_CONF);
    /** The threshold the model last read this page with, so a change to it reads the page again. */
    const ranConf = useRef(DET_CONF);
    const undo = useRef<LabelCell[][]>([]);
    const redo = useRef<LabelCell[][]>([]);
    const nextId = useRef(1);
    /** The cell drawn, added or reshaped last: B copies its size. */
    const lastBox = useRef<Box | null>(null);
    const editor = useRef<EditorHandle>(null);
    const turned = useRef<{ key: string; url: Promise<string> } | null>(null);
    const gray = useRef<{ key: string; photo: Promise<GrayPhoto> } | null>(null);
    const active = useRef({ seconds: 0, last: Date.now() });
    const cellsRef = useRef(cells);
    cellsRef.current = cells;

    const pageUrl = (id: number) => `${routes.labeling}/${id}`;

    const signedOut = (
        <span>
            You were signed out. Your changes are kept in this browser:{' '}
            <a href={routes.login} target="_blank" rel="noreferrer" className="font-medium underline">
                sign in again
            </a>{' '}
            in the new tab, then come back and save.
        </span>
    );

    // Active time only: gaps over a minute are breaks, not labeling.
    const touch = useCallback(() => {
        const now = Date.now();
        active.current.seconds += Math.min(now - active.current.last, 60_000) / 1000;
        active.current.last = now;
    }, []);

    useEffect(() => {
        if (!pageId) return;
        let cancelled = false;
        setLoading(true);
        setError(null);
        fetch(pageUrl(pageId), { headers: { Accept: 'application/json' } })
            .then((r) => (r.ok ? r.json() : Promise.reject(r.status === 401 ? new SignedOut() : new Error(`Request failed with ${r.status}`))))
            .then(({ data }: { data: PageData }) => {
                if (cancelled) return;
                let id = 1;
                let loaded: LabelCell[];
                let loadedRotation = 0;
                if (data.cells) {
                    loaded = data.cells.map((c) => ({ ...boxOf(c), id: id++, pattern: c[4], origin: 'human', dotsByHand: true }));
                    loadedRotation = data.rotation ?? 0;
                } else {
                    loaded = startCells(data.model_cells, data.suggestions, id);
                    id += loaded.length;
                }
                initialCells.current = loaded;
                initialRotation.current = loadedRotation;
                // Unsaved work from before (a lost session, a closed tab) picks up where it stopped.
                const draft = readDraft(data.id);
                const restore = draft && draft.base === (data.labeled_at ?? null) ? draft : null;
                if (draft && !restore) clearDraft(data.id);
                const start = restore ? restore.cells : loaded;
                nextId.current = Math.max(id, ...start.map((c) => c.id + 1));
                undo.current = [];
                redo.current = [];
                active.current = { seconds: 0, last: Date.now() };
                setPage(data);
                setRotation(restore ? (restore.rotation ?? 0) : loadedRotation);
                setCrop(restore ? (restore.crop ?? null) : data.crop ? boxOf(data.crop) : null);
                setCropping(null);
                setCells(start);
                setSelectedId(null);
                setRejected(new Set(restore?.rejected ?? []));
                setTags(restore?.tags ?? data.tags ?? []);
                setReading(null);
                setDirty(Boolean(restore));
                setRestoredAt(restore?.savedAt ?? null);
                setLang(langs.includes(data.lang) ? data.lang : 'EN');
                ranConf.current = DET_CONF;
                setThreshold(DET_CONF);

                // An unlabeled page starts from the newer model's cells, unless work on it was already restored.
                const fresh = !data.cells && !restore && data.photo_url;
                setSource({ kind: fresh && detectorUrl && classifierUrl ? 'running' : 'phone' });
                if (fresh && detectorUrl && classifierUrl) {
                    const t0 = performance.now();
                    grayPhoto(data.photo_url!, data.width, data.height)
                        .then((g) => detectCells(detectorUrl, classifierUrl, data.photo_url!, g))
                        .then((rows) => {
                            if (cancelled) return;
                            // Edits made while it ran win: the newer cells are only taken on an untouched page.
                            if (undo.current.length || cellsRef.current !== start) {
                                setSource({ kind: 'phone' });
                                return;
                            }
                            const fromModel = startCells(rows, data.suggestions, 1);
                            initialCells.current = fromModel;
                            setSource({ kind: 'model', cells: fromModel.length, seconds: (performance.now() - t0) / 1000 });
                            nextId.current = fromModel.length + 1;
                            setCells(fromModel);
                            setSelectedId(null);
                        })
                        .catch(() => !cancelled && setSource({ kind: 'failed' }));
                }
            })
            .catch((e: Error) => !cancelled && (e instanceof SignedOut ? (setError(null), setNotice(signedOut)) : setError(e.message)))
            .finally(() => !cancelled && setLoading(false));
        return () => {
            cancelled = true;
        };
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [pageId]);

    /** The photo turned as it is now, made once per page and turn. */
    const turnedUrl = useCallback((): Promise<string> | null => {
        if (!page?.photo_url) return null;
        const r = rotationRef.current;
        const key = `${page.id}:${r}`;
        if (turned.current?.key !== key) turned.current = { key, url: turnedPhoto(page.photo_url, page.width, page.height, r) };
        return turned.current.url;
    }, [page]);

    useEffect(() => {
        const url = turnedUrl();
        if (!url) {
            setShownUrl(null);
            return;
        }
        let cancelled = false;
        url.then((u) => !cancelled && setShownUrl(u)).catch((e: Error) => !cancelled && setNotice(`The photo could not be turned: ${e.message}`));
        return () => {
            cancelled = true;
        };
    }, [turnedUrl, rotation]);

    // Turned copies are local blobs: free them once another photo or turn is shown.
    useEffect(() => {
        if (!shownUrl?.startsWith('blob:')) return;
        return () => URL.revokeObjectURL(shownUrl);
    }, [shownUrl]);

    // Every change goes to the draft, shortly after it is made.
    useEffect(() => {
        if (!page || !dirty) return;
        const timer = window.setTimeout(
            () => writeDraft(page.id, { base: page.labeled_at ?? null, savedAt: Date.now(), cells, rejected: [...rejected], tags, rotation, crop }),
            300,
        );
        return () => window.clearTimeout(timer);
    }, [page, cells, rejected, tags, rotation, crop, dirty]);

    const discardDraft = () => {
        if (!page) return;
        clearDraft(page.id);
        undo.current = [];
        redo.current = [];
        setRotation(initialRotation.current);
        setCrop(page.crop ? boxOf(page.crop) : null);
        setCropping(null);
        setCells(initialCells.current);
        setSelectedId(null);
        setRejected(new Set());
        setTags(page.tags ?? []);
        setDirty(false);
        setRestoredAt(null);
    };

    useEffect(() => {
        if (!pageId) return;
        const query = review ? `${review.query}&page=${pageId}` : `page=${pageId}${tuning ? `&return=${encodeURIComponent(returnUrl)}` : ''}`;
        window.history.replaceState(null, '', `${routes.labeling}?${query}`);
    }, [pageId, routes.labeling, tuning, returnUrl, review]);

    // Reviewing: fetch the next page's photo now, so moving on does not wait for it.
    useEffect(() => {
        if (!reviewNext || !page) return;
        const ctl = new AbortController();
        fetch(`${routes.labeling}/${reviewNext}`, { headers: { Accept: 'application/json' }, signal: ctl.signal })
            .then((r) => (r.ok ? r.json() : null))
            .then((j: { data?: { photo_url?: string | null } } | null) => {
                if (j?.data?.photo_url) new Image().src = j.data.photo_url;
            })
            .catch(() => undefined);
        return () => ctl.abort();
    }, [page, reviewNext, routes.labeling]);

    /** The turned photo's size: the cells' coordinate space. */
    const frame = page ? turnedSize(page.width, page.height, rotation) : { w: 1000, h: 1000 };

    /** The server's cells, turned with the photo. */
    const pageSuggestions = useMemo<Suggestion[]>(() => {
        if (!page) return [];
        return page.suggestions.map((s) => {
            const b = turnBox(boxOf(s), 0, rotation, page.width, page.height);
            return [b.x1, b.y1, b.x2, b.y2, s[4], s[5]];
        });
    }, [page, rotation]);

    const suggestions = useMemo(() => {
        const candidates = pageSuggestions
            .map((cell, index) => ({ cell, index }))
            .filter(({ cell, index }) => cell[5] >= SUGGEST_MIN && !rejected.has(index) && inCrop(boxOf(cell), crop));
        const covered = new Set(match(candidates.map(({ cell }) => boxOf(cell)), cells, 0.2).map(([i]) => i));
        return candidates.filter((_, i) => !covered.has(i));
    }, [pageSuggestions, cells, rejected, crop]);

    const ordered = useMemo(() => readingOrder(cells), [cells]);
    const selected = cells.find((c) => c.id === selectedId) ?? null;
    const group = useMemo(() => cells.filter((c) => selectedIds.has(c.id)), [cells, selectedIds]);
    const size = useMemo(() => typicalSize(cells.length ? cells : pageSuggestions.map(boxOf), frame.w), [cells, pageSuggestions, frame.w]);

    // ---- editing ----
    const snapshot = useCallback(() => {
        undo.current.push(cellsRef.current);
        if (undo.current.length > 200) undo.current.shift();
        redo.current = [];
        setDirty(true);
        touch();
    }, [touch]);

    const toggleTag = useCallback(
        (tag: string) => {
            setTags((ts) => (ts.includes(tag) ? ts.filter((t) => t !== tag) : [...ts, tag]));
            setDirty(true);
            touch();
        },
        [touch],
    );

    const update = useCallback((id: number, change: Partial<LabelCell>) => {
        setCells((cs) => cs.map((c) => (c.id === id ? { ...c, ...change } : c)));
    }, []);

    /** Changes every selected cell, each by its own box. */
    const updateGroup = useCallback(
        (change: (c: LabelCell) => Partial<LabelCell>) => setCells((cs) => cs.map((c) => (selectedIds.has(c.id) ? { ...c, ...change(c) } : c))),
        [selectedIds],
    );

    /** Shift + click: adds the cell to the selection, or takes it out. */
    const selectCell = useCallback((id: number | null, additive = false) => {
        if (id === null) setSelection([]);
        else if (!additive) setSelection([id]);
        else setSelection((sel) => (sel.includes(id) ? sel.filter((x) => x !== id) : [...sel, id]));
    }, []);

    /** Shift + drag: adds the cells whose centres are inside the box. */
    const selectBox = useCallback((box: Box) => {
        const inside = cellsRef.current.filter((c) => {
            const cx = (c.x1 + c.x2) / 2;
            const cy = (c.y1 + c.y2) / 2;
            return cx >= box.x1 && cx <= box.x2 && cy >= box.y1 && cy <= box.y2;
        });
        setSelection((sel) => [...sel, ...inside.map((c) => c.id).filter((id) => !sel.includes(id))]);
    }, []);

    /** The turned photo in grey for the dot model, made once per page and turn. */
    const loadGray = useCallback(() => {
        const url = turnedUrl();
        if (!page || !url) return null;
        const r = rotationRef.current;
        const key = `${page.id}:${r}`;
        if (gray.current?.key !== key) {
            const { w, h } = turnedSize(page.width, page.height, r);
            gray.current = { key, photo: url.then((u) => grayPhoto(u, w, h)) };
        }
        return gray.current.photo;
    }, [page, turnedUrl]);

    /** Reads the dots of these cells with the model, unless they were set by hand meanwhile. */
    const readDots = useCallback(
        async (targets: LabelCell[], force = false) => {
            const photo = loadGray();
            if (!classifierUrl || !photo || targets.length === 0) return;
            try {
                const results = await classify(classifierUrl, await photo, targets);
                setCells((cs) =>
                    cs.map((c) => {
                        const k = targets.findIndex((t) => t.id === c.id);
                        if (k < 0 || (c.dotsByHand && !force)) return c;
                        return { ...c, pattern: results[k].pattern, margin: results[k].margin, dotsByHand: force ? false : c.dotsByHand };
                    }),
                );
            } catch (e) {
                setNotice(`The dot model could not run: ${(e as Error).message}`);
            }
        },
        [classifierUrl, loadGray],
    );

    /**
     * Turns the photo a quarter clockwise, with every cell on it. The phone's
     * dots were read the other way up, so the model reads them again (dots
     * set by hand stay). Undo does not cross a turn: turn back instead.
     */
    const rotate = useCallback(() => {
        if (!page || cropping) return;
        const from = rotationRef.current;
        const to = (from + 90) % 360;
        const turnedCells = cellsRef.current.map((c) => {
            const { serverPattern: _, ...rest } = turnBox(c, from, to, page.width, page.height);
            return rest;
        });
        undo.current = [];
        redo.current = [];
        lastBox.current = null;
        rotationRef.current = to;
        setRotation(to);
        setCrop((c) => (c ? turnBox(c, from, to, page.width, page.height) : null));
        setCells(turnedCells);
        setSelectedId(null);
        setDirty(true);
        touch();
        void readDots(turnedCells.filter((c) => !c.dotsByHand));
    }, [page, cropping, readDots, setSelectedId, touch]);

    /**
     * Runs the model on the page as it is turned now and starts over from its
     * cells: for photos that came in sideways, which it reads badly until turned.
     * Undoable; a turn made while it runs wins.
     */
    const rereadPage = useCallback(async (conf?: number) => {
        const url = turnedUrl();
        const photo = loadGray();
        if (!page || !detectorUrl || !classifierUrl || !url || !photo || source.kind === 'running') return;
        const r = rotationRef.current;
        const t0 = performance.now();
        const c = conf ?? threshold;
        ranConf.current = c;
        setSource({ kind: 'running' });
        try {
            const rows = await detectCells(detectorUrl, classifierUrl, await url, await photo, c);
            if (rotationRef.current !== r) {
                setSource({ kind: 'phone' });
                return;
            }
            snapshot();
            const fresh = startCells(
                rows.filter((row) => inCrop(boxOf(row), crop)),
                pageSuggestions,
                nextId.current,
            );
            nextId.current += fresh.length;
            setCells(fresh);
            setSelectedId(null);
            setRejected(new Set());
            setSource({ kind: 'model', cells: fresh.length, seconds: (performance.now() - t0) / 1000, conf: c });
        } catch (e) {
            setSource({ kind: 'failed' });
            setNotice(`The model could not read the page: ${(e as Error).message}`);
        }
    }, [page, detectorUrl, classifierUrl, turnedUrl, loadGray, source.kind, threshold, snapshot, pageSuggestions, setSelectedId, crop]);

    // A new threshold reads the page again once the spinner settles (and after a run that is going on).
    useEffect(() => {
        if (!page || source.kind === 'running' || threshold === ranConf.current) return;
        const t = setTimeout(() => void rereadPage(threshold), 500);
        return () => clearTimeout(t);
    }, [page, source.kind, threshold, rereadPage]);

    // ---- crop ----
    const startCrop = useCallback(() => {
        if (!page) return;
        setCropping({ before: crop });
        setSelectedId(null);
        // Starts from the whole photo, a little in from its edges, for the edges to be dragged in.
        if (!crop) {
            const m = Math.round(Math.min(frame.w, frame.h) * 0.02);
            setCrop({ x1: m, y1: m, x2: frame.w - m, y2: frame.h - m });
        }
        window.setTimeout(() => editor.current?.fit(), 0);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [page, crop, frame.w, frame.h, setSelectedId]);

    /** Keeps the part inside the crop: cells whose centre is outside it are deleted (undoable). */
    const applyCrop = useCallback(() => {
        if (!cropping) return;
        const c = crop && (crop.x1 > 1 || crop.y1 > 1 || crop.x2 < frame.w - 1 || crop.y2 < frame.h - 1) ? crop : null;
        const outside = cellsRef.current.filter((cell) => !inCrop(cell, c));
        if (outside.length) {
            snapshot();
            setCells((cs) => cs.filter((cell) => inCrop(cell, c)));
        }
        setCrop(c ? { x1: Math.round(c.x1), y1: Math.round(c.y1), x2: Math.round(c.x2), y2: Math.round(c.y2) } : null);
        setCropping(null);
        setDirty(true);
        touch();
        if (outside.length) setNotice(`${outside.length} cell${outside.length === 1 ? '' : 's'} outside the crop deleted (⌘Z brings them back).`);
        window.setTimeout(() => editor.current?.fit(), 0);
    }, [cropping, crop, frame.w, frame.h, snapshot, touch]);

    const cancelCrop = useCallback(() => {
        if (!cropping) return;
        setCrop(cropping.before);
        setCropping(null);
        window.setTimeout(() => editor.current?.fit(), 0);
    }, [cropping]);

    /** Back to the whole photo. Cells deleted by the crop stay deleted (undo brings them back). */
    const clearCrop = useCallback(() => {
        setCrop(null);
        setCropping(null);
        setDirty(true);
        touch();
        window.setTimeout(() => editor.current?.fit(), 0);
    }, [touch]);

    const addCell = useCallback(
        (box: Box, from?: Partial<LabelCell>, read = true) => {
            snapshot();
            const id = nextId.current++;
            const cell: LabelCell = { ...box, id, pattern: 0, origin: 'human', ...from };
            lastBox.current = box;
            setCells((cs) => [...cs, cell]);
            setSelectedId(id);
            if (read && !cell.pattern) void readDots([cell]);
            return id;
        },
        [snapshot, readDots],
    );

    /**
     * A cell the size of the last one drawn or reshaped, just right of the
     * selected cell (or of that last one), to be dragged into place: quicker
     * than drawing when the boxes need adjusting anyway. Its dots are read
     * again where it is dropped.
     */
    const addNext = useCallback(() => {
        const ref = cellsRef.current.find((c) => c.id === selectedId) ?? lastBox.current;
        const w = lastBox.current ? lastBox.current.x2 - lastBox.current.x1 : size.w;
        const h = lastBox.current ? lastBox.current.y2 - lastBox.current.y1 : size.h;
        let x1: number, cy: number;
        if (ref) {
            x1 = ref.x2 + (ref.x2 - ref.x1) * 0.3;
            cy = (ref.y1 + ref.y2) / 2;
        } else {
            const p = editor.current?.pointer();
            if (!p) return;
            x1 = p.x - w / 2;
            cy = p.y;
        }
        const box = { x1, y1: cy - h / 2, x2: x1 + w, y2: cy + h / 2 };
        addCell(box);
        editor.current?.reveal(box);
    }, [selectedId, size, addCell]);

    /** Hides the server's cells under these, so deleting a wrong cell does not leave its red twin behind. */
    const rejectUnder = useCallback(
        (removed: Box[]) => {
            if (removed.length === 0) return;
            const open = pageSuggestions.map((cell, index) => ({ cell, index })).filter(({ index }) => !rejected.has(index));
            const under = match(open.map(({ cell }) => boxOf(cell)), removed, 0.2).map(([i]) => open[i].index);
            if (under.length) setRejected(new Set([...rejected, ...under]));
        },
        [pageSuggestions, rejected],
    );

    /** Deletes every cell of one colour at once, as one undo step. */
    const removeWhere = useCallback(
        (keep: (c: LabelCell) => boolean) => {
            snapshot();
            rejectUnder(cellsRef.current.filter((c) => !keep(c)));
            setCells((cs) => cs.filter(keep));
            setSelectedId(null);
        },
        [snapshot, rejectUnder, setSelectedId],
    );

    /** A cell of the page's usual size at a point, centred on its dots by the model when it is available. */
    const addAt = useCallback(
        async (x: number, y: number) => {
            const id = addCell({ x1: x - size.w / 2, y1: y - size.h / 2, x2: x + size.w / 2, y2: y + size.h / 2 }, { pattern: 0 }, false);
            const photo = loadGray();
            if (!classifierUrl || !photo) return;
            try {
                const placed = await snap(classifierUrl, await photo, { x1: x - size.w / 2, y1: y - size.h / 2, x2: x + size.w / 2, y2: y + size.h / 2 });
                setCells((cs) => cs.map((c) => (c.id === id && !c.dotsByHand && !c.moved ? { ...c, ...placed.box, pattern: placed.pattern, margin: placed.margin } : c)));
            } catch (e) {
                setNotice(`The dot model could not run: ${(e as Error).message}`);
            }
        },
        [addCell, size, classifierUrl, loadGray],
    );

    const accept = useCallback(
        (index: number) => {
            const s = pageSuggestions[index];
            if (s) addCell(boxOf(s), { pattern: s[4], origin: 'server' });
        },
        [pageSuggestions, addCell],
    );

    const acceptAll = useCallback(() => {
        if (suggestions.length === 0) return;
        snapshot();
        setCells((cs) => [...cs, ...suggestions.map(({ cell }) => ({ ...boxOf(cell), id: nextId.current++, pattern: cell[4], origin: 'server' as const }))]);
    }, [suggestions, snapshot]);

    const toggleDot = useCallback(
        (id: number, dot: number) => {
            const c = cellsRef.current.find((x) => x.id === id);
            if (!c) return;
            snapshot();
            update(id, { pattern: c.pattern ^ (1 << dot), dotsByHand: true });
        },
        [snapshot, update],
    );

    /** Deletes these cells (and the red suggestions under them), then selects the next one in reading order. */
    const remove = useCallback(
        (ids: number[]) => {
            const gone = new Set(ids);
            const left = ordered.filter((c) => !gone.has(c.id));
            const last = Math.max(...ordered.map((c, i) => (gone.has(c.id) ? i : -1)));
            const next = ordered.slice(last + 1).find((c) => !gone.has(c.id)) ?? left[left.length - 1];
            snapshot();
            rejectUnder(ordered.filter((c) => gone.has(c.id)));
            setCells((cs) => cs.filter((c) => !gone.has(c.id)));
            setSelectedId(ids.length === 1 ? (next?.id ?? null) : null);
        },
        [ordered, snapshot, rejectUnder, setSelectedId],
    );

    const step = useCallback(
        (dir: 1 | -1) => {
            if (ordered.length === 0) return;
            const i = ordered.findIndex((c) => c.id === selectedId);
            const next = ordered[(i < 0 ? (dir > 0 ? 0 : ordered.length - 1) : (i + dir + ordered.length) % ordered.length)];
            setSelectedId(next.id);
            editor.current?.reveal(next);
        },
        [ordered, selectedId],
    );

    /** The next unsure cell after [fromId] in reading order, wrapping round. */
    const nextUnsure = useCallback(
        (fromId: number | null, list: LabelCell[] = ordered) => {
            const i = list.findIndex((c) => c.id === fromId);
            for (let k = 1; k <= list.length; k++) {
                const c = list[(Math.max(i, -1) + k + list.length) % list.length];
                if (isUnsure(c) && c.id !== fromId) return c;
            }
            return null;
        },
        [ordered],
    );

    const goTo = useCallback((c: LabelCell | null) => {
        if (!c) return;
        setSelectedId(c.id);
        editor.current?.reveal(c);
    }, []);

    /** The phone got this cell right: mark it checked and move on to the next one it was unsure of. */
    const confirm = useCallback(
        (ids: number[]) => {
            snapshot();
            const set = new Set(ids);
            const list = ordered.map((c) => (set.has(c.id) ? { ...c, checked: true } : c));
            setCells((cs) => cs.map((c) => (set.has(c.id) ? { ...c, checked: true } : c)));
            const next = nextUnsure(ids[ids.length - 1], list);
            if (next) goTo(next);
            else setSelectedId(null);
        },
        [ordered, snapshot, nextUnsure, goTo, setSelectedId],
    );

    const undoLast = useCallback(() => {
        const prev = undo.current.pop();
        if (!prev) return;
        redo.current.push(cellsRef.current);
        setCells(prev);
    }, []);

    const redoLast = useCallback(() => {
        const next = redo.current.pop();
        if (!next) return;
        undo.current.push(cellsRef.current);
        setCells(next);
    }, []);

    // ---- saving ----
    const save = useCallback(async () => {
        if (!page || saving || cropping) return;
        const blank = ordered.find((c) => c.pattern === 0 && inCrop(c, crop));
        if (blank) {
            setSelectedId(blank.id);
            editor.current?.reveal(blank);
            setNotice('This cell has no raised dots. Set its dots, or delete it if it is not a cell.');
            return;
        }
        touch();
        setSaving(true);
        try {
            const initial = initialCells.current.map((c) => turnBox(c, initialRotation.current, rotation, page.width, page.height));
            const kept = cells.filter((c) => inCrop(c, crop));
            // An old set's page came labeled: what changed is counted against the cells it opened with.
            const base = page.translation_id === null ? initial.map((c): LabelCell => ({ ...c, origin: 'model' })) : initial;
            const result = await send<{ next_id: number | null; stats: Stats }>(pageUrl(page.id), 'PUT', {
                cells: kept.map((c) => [c.x1, c.y1, c.x2, c.y2, c.pattern]),
                edits: editStats(base, kept),
                tags,
                rotation,
                crop: crop ? [crop.x1, crop.y1, crop.x2, crop.y2] : null,
                seconds: Math.round(active.current.seconds),
            });
            clearDraft(page.id);
            markChecked(page.id);
            setDirty(false);
            setStats(result.stats);
            setNotice(null);
            if (tuning) {
                leaveTuning();
                return;
            }
            moveOn(result.next_id);
        } catch (e) {
            setNotice(e instanceof SignedOut ? signedOut : (e as Error).message);
        } finally {
            setSaving(false);
        }
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [page, cells, ordered, saving, touch, tags, rotation, crop, tuning, leaveTuning, moveOn, markChecked]);

    const skip = useCallback(
        async (reason: string) => {
            if (!page || saving) return;
            touch();
            setSaving(true);
            try {
                const result = await send<{ next_id: number | null; stats: Stats }>(`${pageUrl(page.id)}/skip`, 'POST', { reason, seconds: Math.round(active.current.seconds) });
                clearDraft(page.id);
                markChecked(page.id);
                setDirty(false);
                setStats(result.stats);
                if (tuning) {
                    leaveTuning();
                    return;
                }
                moveOn(result.next_id);
            } catch (e) {
                setNotice(e instanceof SignedOut ? signedOut : (e as Error).message);
            } finally {
                setSaving(false);
            }
        },
        // eslint-disable-next-line react-hooks/exhaustive-deps
        [page, saving, touch, tuning, leaveTuning, moveOn, markChecked],
    );

    const readText = useCallback(async () => {
        if (!page) return;
        setReadingBusy(true);
        try {
            const result = await send<{ data: { text: string; braille: string } }>(`${pageUrl(page.id)}/read`, 'POST', {
                lang,
                rotation,
                cells: cells.filter((c) => c.pattern > 0).map((c) => [c.x1, c.y1, c.x2, c.y2, c.pattern]),
            });
            setReading(result.data);
        } catch (e) {
            setNotice(e instanceof SignedOut ? signedOut : (e as Error).message);
        } finally {
            setReadingBusy(false);
        }
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [page, cells, lang, rotation]);

    // ---- keyboard ----
    useEffect(() => {
        const onKey = (e: KeyboardEvent) => {
            const t = e.target as HTMLElement;
            if (t.closest('input, textarea, select, [role="listbox"], [role="menu"]')) return;
            touch();
            const mod = e.metaKey || e.ctrlKey;
            const key = e.key.toLowerCase();
            if (cropping) {
                // While cropping only the crop's own keys and the view work.
                if (e.key === 'Enter' || (key === 'x' && !mod)) {
                    e.preventDefault();
                    applyCrop();
                } else if (e.key === 'Escape') {
                    cancelCrop();
                } else if (key === 'f') {
                    editor.current?.fit();
                } else if (e.key === '+' || e.key === '=') {
                    editor.current?.zoomBy(1.25);
                } else if (e.key === '-') {
                    editor.current?.zoomBy(0.8);
                }
                return;
            }
            if (mod && key === 'z') {
                e.preventDefault();
                if (e.shiftKey) redoLast();
                else undoLast();
                return;
            }
            if (mod && key === 'a') {
                e.preventDefault();
                setSelection(cellsRef.current.map((c) => c.id));
                return;
            }
            if (mod) return;
            if (selected && group.length === 1 && /^[1-6]$/.test(e.key)) {
                toggleDot(selected.id, Number(e.key) - 1);
            } else if (e.key === 'Tab') {
                e.preventDefault();
                step(e.shiftKey ? -1 : 1);
            } else if (group.length && (e.key === 'Delete' || e.key === 'Backspace')) {
                e.preventDefault();
                remove(group.map((c) => c.id));
            } else if (group.length && e.key.startsWith('Arrow')) {
                e.preventDefault();
                const d = e.shiftKey ? 5 : 1;
                const dx = e.key === 'ArrowLeft' ? -d : e.key === 'ArrowRight' ? d : 0;
                const dy = e.key === 'ArrowUp' ? -d : e.key === 'ArrowDown' ? d : 0;
                snapshot();
                rejectUnder(group);
                if (e.altKey) {
                    // Alt + arrows: wider / narrower, taller / shorter, keeping the top-left corner.
                    updateGroup((c) => ({ x2: Math.max(c.x2 + dx, c.x1 + 2), y2: Math.max(c.y2 + dy, c.y1 + 2), moved: true }));
                } else {
                    updateGroup((c) => ({ x1: c.x1 + dx, x2: c.x2 + dx, y1: c.y1 + dy, y2: c.y2 + dy, moved: true }));
                }
            } else if (key === 'b') {
                addNext();
            } else if (key === 'r') {
                rotate();
            } else if (key === 'x') {
                startCrop();
            } else if (key === 'm') {
                void rereadPage();
            } else if (key === 'n') {
                const p = editor.current?.pointer();
                if (p) void addAt(p.x, p.y);
            } else if (key === 'a') {
                acceptAll();
            } else if (key === 'v' && group.length) {
                confirm(group.map((c) => c.id));
            } else if (key === 'u' && selected?.serverPattern !== undefined) {
                snapshot();
                update(selected.id, { pattern: selected.serverPattern, dotsByHand: true });
            } else if (key === 'c' && group.length) {
                snapshot();
                void readDots(group, true);
            } else if (key === 't' && tagNames.includes('two_sided')) {
                toggleTag('two_sided');
            } else if (key === 'l' && tagNames.includes('side_light')) {
                toggleTag('side_light');
            } else if (key === 'k' && tagNames.includes('recheck')) {
                toggleTag('recheck');
            } else if (key === 'h') {
                setShowBoxes((v) => !v);
            } else if (key === 'd') {
                setShowDots((v) => !v);
            } else if (key === 'f') {
                editor.current?.fit();
            } else if (e.key === '+' || e.key === '=') {
                editor.current?.zoomBy(1.25);
            } else if (e.key === '-') {
                editor.current?.zoomBy(0.8);
            } else if (e.key === 'Escape') {
                setSelectedId(null);
            } else if (e.key === 'Enter') {
                e.preventDefault();
                void save();
            } else if (key === 'j' && !mod && skipReasons.includes('not_braille')) {
                void skip('not_braille');
            } else if (e.key === '[' && reviewPrev) {
                setPageId(reviewPrev);
            } else if (e.key === ']' && reviewNext) {
                setPageId(reviewNext);
            } else if (e.key === '?') {
                setShowHelp((v) => !v);
            }
        };
        window.addEventListener('keydown', onKey);
        return () => window.removeEventListener('keydown', onKey);
    }, [selected, group, rejectUnder, toggleDot, step, remove, snapshot, update, updateGroup, addAt, acceptAll, readDots, save, skip, skipReasons, reviewPrev, reviewNext, undoLast, redoLast, touch, toggleTag, tagNames, confirm, addNext, rotate, rereadPage, setSelectedId, cropping, startCrop, applyCrop, cancelCrop]);

    useEffect(() => {
        const warn = (e: BeforeUnloadEvent) => {
            if (dirty) e.preventDefault();
        };
        window.addEventListener('beforeunload', warn);
        return () => window.removeEventListener('beforeunload', warn);
    }, [dirty]);

    // ---- view ----
    const total = (s: SplitStats) => s.todo + s.done + s.skipped;
    const unsureLeft = cells.filter(isUnsure).length;

    const actions = (
        <div className="flex items-center gap-1.5">
            {tuning ? (
                ownTab ? (
                    <Button variant="ghost" size="sm" onClick={() => {
                            if (dirty && !window.confirm('Close without saving your changes?')) return;
                            // Asked already: drop the leave-page warning before closing.
                            setDirty(false);
                            window.setTimeout(() => leaveTuning(true), 0);
                        }} title="Close this tab without saving">
                        <X />
                        Close
                    </Button>
                ) : (
                    <Button variant="ghost" size="sm" asChild>
                        <a href={returnUrl} title="Back to the translations list without saving">
                            <ArrowLeft />
                            Translations
                        </a>
                    </Button>
                )
            ) : review ? (
                <>
                    <Button
                        variant="ghost"
                        size="sm"
                        onClick={() => {
                            if (dirty && !window.confirm('Leave without saving your changes?')) return;
                            setDirty(false);
                            window.setTimeout(leaveReview, 0);
                        }}
                        title="Back to the Dataset page"
                    >
                        <X />
                        Dataset
                    </Button>
                    <Button variant="ghost" size="sm" disabled={!reviewPrev} onClick={() => reviewPrev && setPageId(reviewPrev)} title="The page before this one in the review ( [ )">
                        <ArrowLeft />
                        Previous
                    </Button>
                    <Button variant="ghost" size="sm" disabled={!reviewNext} onClick={() => reviewNext && setPageId(reviewNext)} title="The next page, without saving this one ( ] )">
                        Next
                        <ArrowRight />
                    </Button>
                </>
            ) : (
                <Button variant="ghost" size="sm" disabled={!page?.prev_id} onClick={() => page?.prev_id && setPageId(page.prev_id)} title="The page labeled before this one">
                    <ArrowLeft />
                    Previous
                </Button>
            )}
            <DropdownMenu>
                <DropdownMenuTrigger asChild>
                    <Button variant="outline" size="sm" disabled={!page}>
                        Skip
                        <ChevronDown />
                    </Button>
                </DropdownMenuTrigger>
                <DropdownMenuContent align="end">
                    {skipReasons.map((r) => (
                        <DropdownMenuItem key={r} onSelect={() => void skip(r)}>
                            {SKIP_LABELS[r] ?? r}
                        </DropdownMenuItem>
                    ))}
                </DropdownMenuContent>
            </DropdownMenu>
            <Button size="sm" disabled={!page || saving} onClick={() => void save()}>
                {saving ? <LoaderCircle className="animate-spin" /> : <Check />}
                {tuning ? 'Save to dataset' : <>Save &amp; next</>}
            </Button>
        </div>
    );

    const toolbar = (
        <div className="flex min-w-0 flex-1 items-center gap-4 overflow-x-auto text-xs whitespace-nowrap text-muted-foreground">
            {review && reviewAt >= 0 && (
                <span title="Pages the Dataset filters picked, in the table's order; left = not saved or skipped yet">
                    Review <span className="font-medium text-foreground tabular-nums">{(reviewAt + 1).toLocaleString()}</span> / {review.ids.length.toLocaleString()} ·{' '}
                    <span className="font-medium text-foreground tabular-nums">{(review.ids.length - reviewChecked.size).toLocaleString()}</span> left
                </span>
            )}
            <span>
                Train <span className="font-medium text-foreground tabular-nums">{stats.train.done}</span> / {total(stats.train)}
            </span>
            <span>
                Test <span className="font-medium text-foreground tabular-nums">{stats.test.done}</span> / {total(stats.test)}
            </span>
            <span title="Phone scans labeled and old-set pages reviewed today">
                Today <span className="font-medium text-foreground tabular-nums">{stats.today}</span>
            </span>
            <span title="Cells you labeled on phone scans · time spent labeling and reviewing">
                <span className="font-medium text-foreground tabular-nums">{stats.cells.toLocaleString()}</span> cells · {formatHours(stats.seconds)}
            </span>
            {page && (
                <span className="ml-auto flex items-center gap-1.5">
                    {page.translation_id === null && (
                        <Badge variant="outline" title="A page of an old set: it came labeled; fixes saved here go into labels:export --old">
                            {page.origin ? (ORIGIN_LABELS[page.origin] ?? page.origin) : 'Old set'}
                        </Badge>
                    )}
                    {page.split === 'test' && (
                        <Badge variant="secondary" title="Test pages are never trained on: they measure the model on people it has not seen">
                            Test page
                        </Badge>
                    )}
                    {rotation !== 0 && <Badge variant="outline">Turned {rotation}°</Badge>}
                    {crop && !cropping && (
                        <Badge
                            variant="outline"
                            title={`Cropped to ${Math.round(crop.x2 - crop.x1)} × ${Math.round(crop.y2 - crop.y1)} px: only the part inside is saved and exported for training (X changes it)`}
                        >
                            Cropped
                        </Badge>
                    )}
                    {page.status !== 'todo' && (
                        <Badge variant="outline">
                            {page.status === 'done' ? `Labeled${page.labeled_by ? ` by ${page.labeled_by}` : ''}` : `Skipped: ${SKIP_LABELS[page.skip_reason ?? ''] ?? page.skip_reason}`}
                        </Badge>
                    )}
                    {source.kind !== 'phone' && (
                        <Badge variant={source.kind === 'failed' ? 'destructive' : 'secondary'} className="gap-1">
                            {source.kind === 'running' && <LoaderCircle className="size-3 animate-spin" />}
                            {source.kind === 'running'
                                ? 'New model reading…'
                                : source.kind === 'model'
                                  ? `New model · ${source.cells} cells · ${source.seconds?.toFixed(1)} s${source.conf !== undefined && source.conf !== DET_CONF ? ` · ≥ ${source.conf}` : ''}`
                                  : 'New model failed: phone cells'}
                        </Badge>
                    )}
                    <span className="max-w-80 truncate" title={page.stem ?? undefined}>
                        Page #{page.id} · {page.translation_id !== null ? `scan ${page.translation_id}` : `${SOURCE_LABELS[page.source]} · ${page.stem}`}
                    </span>
                </span>
            )}
        </div>
    );

    return (
        <DashboardLayout title="Labeling" description="Correct the phone model's cells to train the next one" actions={actions} toolbar={toolbar} flush>
            <Head title="Labeling" />
            {!pageId ? (
                review ? (
                    <div className="flex flex-1 flex-col items-center justify-center gap-3 p-6 text-sm text-muted-foreground">
                        {review.ids.length ? `Review finished: you went through all ${review.ids.length.toLocaleString()} pages.` : 'No pages match these filters.'}
                        <Button size="sm" onClick={leaveReview}>
                            <ArrowLeft />
                            Back to the dataset
                        </Button>
                    </div>
                ) : (
                    <div className="flex flex-1 items-center justify-center p-6 text-sm text-muted-foreground">
                        Nothing left to label. New phone scans join the queue with <code className="mx-1 rounded bg-muted px-1">php artisan labels:queue</code>.
                    </div>
                )
            ) : (
                <div className="flex min-h-0 flex-1">
                    <div className="relative min-w-0 flex-1">
                        {page && (
                            <Editor
                                ref={editor}
                                photoUrl={shownUrl}
                                width={frame.w}
                                height={frame.h}
                                cells={cells}
                                suggestions={suggestions}
                                selectedId={selectedId}
                                selectedIds={selectedIds}
                                showBoxes={showBoxes}
                                showDots={showDots}
                                onSelect={selectCell}
                                onSelectBox={selectBox}
                                onBeginEdit={snapshot}
                                onMove={(boxes) => {
                                    const byId = new Map(boxes.map((b) => [b.id, b.box]));
                                    setCells((cs) => cs.map((c) => (byId.has(c.id) ? { ...c, ...byId.get(c.id), moved: true } : c)));
                                }}
                                onEndMove={(ids, from) => {
                                    // The red box the cell sat on was the same cell: it goes with it.
                                    rejectUnder(from);
                                    const moved = cellsRef.current.filter((c) => ids.includes(c.id));
                                    const last = moved.find((c) => c.id === selectedId) ?? moved[0];
                                    if (last) lastBox.current = { x1: last.x1, y1: last.y1, x2: last.x2, y2: last.y2 };
                                    void readDots(moved);
                                }}
                                onToggleDot={toggleDot}
                                onCreate={(box) => addCell(box)}
                                onCreateAt={(x, y) => void addAt(x, y)}
                                onAccept={accept}
                                crop={crop}
                                cropping={cropping !== null}
                                onCrop={setCrop}
                            />
                        )}
                        {(loading || error) && (
                            <div className="absolute inset-0 flex items-center justify-center bg-background/60 text-sm">
                                {loading ? <LoaderCircle className="size-5 animate-spin" /> : <span className="text-destructive">{error}</span>}
                            </div>
                        )}
                        <div className="absolute bottom-3 left-3 flex gap-1 rounded-lg border bg-background/90 p-1 shadow-sm backdrop-blur">
                            <Button variant="ghost" size="icon-sm" title="Undo (⌘Z)" onClick={undoLast}>
                                <Undo2 />
                            </Button>
                            <Button variant="ghost" size="icon-sm" title="Redo (⇧⌘Z)" onClick={redoLast}>
                                <Redo2 />
                            </Button>
                            <Button variant="ghost" size="icon-sm" title="Turn the photo clockwise (R)" onClick={rotate} disabled={!page || cropping !== null}>
                                <RotateCw />
                            </Button>
                            <Button
                                variant={cropping ? 'secondary' : 'ghost'}
                                size="icon-sm"
                                title="Crop off the background around the sheet (X)"
                                aria-pressed={cropping !== null}
                                onClick={cropping ? applyCrop : startCrop}
                                disabled={!page}
                            >
                                <Crop />
                            </Button>
                            {detectorUrl && classifierUrl && (
                                <Button
                                    variant="ghost"
                                    size="icon-sm"
                                    title="Read the page again with the model, as turned now (M)"
                                    onClick={() => void rereadPage()}
                                    disabled={!page || source.kind === 'running'}
                                >
                                    {source.kind === 'running' ? <LoaderCircle className="animate-spin" /> : <ScanSearch />}
                                </Button>
                            )}
                            {detectorUrl && classifierUrl && (
                                <Input
                                    type="number"
                                    min={0.01}
                                    max={0.95}
                                    step={0.05}
                                    value={threshold}
                                    disabled={!page}
                                    title={`Model threshold: lower finds more cells on faint pages, and more false ones (the app uses ${DET_CONF}). Changing it reads the page again.`}
                                    className="h-7 w-[4.5rem] px-1.5 text-xs md:text-xs"
                                    onChange={(e) => {
                                        const v = Math.round(Number(e.target.value) * 100) / 100;
                                        if (v >= 0.01 && v <= 0.95) setThreshold(v);
                                    }}
                                />
                            )}
                            <Button variant="ghost" size="icon-sm" title="Fit (F)" onClick={() => editor.current?.fit()}>
                                <Maximize />
                            </Button>
                            <Button variant="ghost" size="icon-sm" title="Hide boxes (H)" onClick={() => setShowBoxes((v) => !v)}>
                                {showBoxes ? <Eye /> : <EyeOff />}
                            </Button>
                            <Button variant="ghost" size="icon-sm" title="Shortcuts (?)" onClick={() => setShowHelp((v) => !v)}>
                                <Keyboard />
                            </Button>
                        </div>
                        {cropping && (
                            <div className="absolute top-3 left-3 flex items-center gap-2 rounded-lg border bg-background/95 py-1 pr-1 pl-3 text-xs shadow-md backdrop-blur">
                                <span className="text-muted-foreground">Drag the edges in to cut off the background. Cells outside are deleted.</span>
                                <Button size="xs" onClick={applyCrop}>
                                    <Check />
                                    Crop (Enter)
                                </Button>
                                {cropping.before && (
                                    <Button variant="ghost" size="xs" onClick={clearCrop}>
                                        Whole photo
                                    </Button>
                                )}
                                <Button variant="ghost" size="xs" onClick={cancelCrop}>
                                    Cancel (Esc)
                                </Button>
                            </div>
                        )}
                        {notice && (
                            <div className="absolute top-3 left-1/2 flex max-w-[90%] -translate-x-1/2 items-center gap-2 rounded-md border bg-background px-3 py-2 text-sm shadow-md">
                                {notice}
                                <Button variant="ghost" size="icon-xs" onClick={() => setNotice(null)}>
                                    <X />
                                </Button>
                            </div>
                        )}
                        {showHelp && (
                            <div className="absolute bottom-14 left-3 w-[26rem] rounded-lg border bg-background p-3 text-xs shadow-lg">
                                <table className="w-full">
                                    <tbody>
                                        {SHORTCUTS.map(([k, v]) => (
                                            <tr key={k}>
                                                <td className="py-0.5 pr-3 font-medium whitespace-nowrap">{k}</td>
                                                <td className="py-0.5 text-muted-foreground">{v}</td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        )}
                    </div>

                    <aside className="flex w-80 shrink-0 flex-col gap-5 overflow-y-auto border-l p-4 text-sm">
                        {page && (
                            <>
                                {restoredAt && (
                                    <div className="flex items-center justify-between gap-2 rounded-md border border-amber-500/40 bg-amber-500/10 px-2.5 py-2 text-xs">
                                        <span>
                                            Unsaved changes from{' '}
                                            {new Date(restoredAt).toLocaleString(undefined, { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' })} restored.
                                        </span>
                                        <Button variant="ghost" size="xs" onClick={discardDraft}>
                                            Discard
                                        </Button>
                                    </div>
                                )}
                                <section className="flex flex-col gap-2">
                                    <h2 className="text-xs font-medium text-muted-foreground">This page is</h2>
                                    <div className="flex flex-wrap gap-1.5">
                                        {tagNames.map((t) => {
                                            const on = tags.includes(t);
                                            const info = TAG_LABELS[t];
                                            return (
                                                <Button
                                                    key={t}
                                                    variant={on ? 'default' : 'outline'}
                                                    size="xs"
                                                    aria-pressed={on}
                                                    title={`${info?.hint ?? ''} (${info?.key ?? ''})`}
                                                    onClick={() => toggleTag(t)}
                                                >
                                                    {on && <Check />}
                                                    {info?.label ?? t}
                                                </Button>
                                            );
                                        })}
                                    </div>
                                    {tags.includes('two_sided') && <p className="text-xs text-muted-foreground">{TAG_LABELS.two_sided.hint}</p>}
                                    {tags.includes('recheck') && <p className="text-xs text-muted-foreground">{TAG_LABELS.recheck.hint}</p>}
                                </section>

                                <section className="flex flex-col gap-2">
                                    <h2 className="text-xs font-medium text-muted-foreground">On this page</h2>
                                    <div className="grid grid-cols-2 gap-x-3 gap-y-1 text-xs">
                                        <Legend
                                            color={COLORS.model}
                                            label={`${source.kind === 'model' ? 'Model' : 'Phone'} · ${cells.filter((c) => !isChecked(c) && !isUnsure(c)).length}`}
                                            onDelete={() => removeWhere((c) => isChecked(c) || isUnsure(c))}
                                            deleteTitle={`Delete all blue cells (the ${source.kind === 'model' ? 'model' : 'phone'}'s sure ones)`}
                                        />
                                        <Legend
                                            color={COLORS.unsure}
                                            label={`Unsure · ${unsureLeft}`}
                                            onDelete={() => removeWhere((c) => !isUnsure(c))}
                                            deleteTitle="Delete all yellow cells"
                                        />
                                        <Legend color={COLORS.human} label={`Checked · ${cells.filter(isChecked).length}`} />
                                        <Legend
                                            color={COLORS.server}
                                            dashed
                                            label={`Server only · ${suggestions.length}`}
                                            onDelete={() => setRejected(new Set([...rejected, ...suggestions.map((x) => x.index)]))}
                                            deleteTitle="Hide all red suggestions"
                                        />
                                    </div>
                                    {suggestions.length > 0 && (
                                        <div className="flex gap-1.5">
                                            <Button variant="outline" size="xs" onClick={acceptAll}>
                                                <Sparkles />
                                                Take all {suggestions.length} (A)
                                            </Button>
                                            <Button variant="ghost" size="xs" onClick={() => setRejected(new Set([...rejected, ...suggestions.map((s) => s.index)]))}>
                                                Dismiss
                                            </Button>
                                        </div>
                                    )}
                                    {unsureLeft > 0 && (
                                        <Button
                                            variant="ghost"
                                            size="xs"
                                            className="self-start"
                                            onClick={() => goTo(nextUnsure(selectedId))}
                                        >
                                            Go to the next unsure cell
                                        </Button>
                                    )}
                                </section>

                                <section className="flex flex-col gap-3">
                                    <h2 className="text-xs font-medium text-muted-foreground">{group.length > 1 ? `${group.length} cells selected` : 'Selected cell'}</h2>
                                    {group.length > 1 ? (
                                        <>
                                            <p className="text-xs text-muted-foreground">
                                                Drag any of them to move all, or a corner to resize all by the same amount. Arrows move them, Alt + arrows resize. Shift + click takes a
                                                cell out.
                                            </p>
                                            <div className="flex flex-wrap gap-1.5">
                                                {group.some(isUnsure) && (
                                                    <Button size="xs" onClick={() => confirm(group.map((c) => c.id))}>
                                                        <Check />
                                                        All correct (V)
                                                    </Button>
                                                )}
                                                {classifierUrl && (
                                                    <Button
                                                        variant="outline"
                                                        size="xs"
                                                        onClick={() => {
                                                            snapshot();
                                                            void readDots(group, true);
                                                        }}
                                                    >
                                                        Re-read dots (C)
                                                    </Button>
                                                )}
                                                <Button variant="destructive" size="xs" onClick={() => remove(group.map((c) => c.id))}>
                                                    <Trash2 />
                                                    Delete {group.length}
                                                </Button>
                                            </div>
                                        </>
                                    ) : selected ? (
                                        <>
                                            <Loupe photoUrl={shownUrl} box={selected} width={frame.w} height={frame.h} pattern={selected.pattern} />
                                            <DotPad pattern={selected.pattern} serverPattern={selected.serverPattern} onToggle={(d) => toggleDot(selected.id, d)} />
                                            <div className="flex flex-col gap-1 text-xs text-muted-foreground">
                                                <span>
                                                    {selected.origin === 'model' ? (source.kind === 'model' ? 'Found by the new model' : 'Found by the phone') : selected.origin === 'server' ? 'Taken from the server' : 'Added by hand'}
                                                    {selected.score !== undefined && ` · detector ${selected.score.toFixed(2)}`}
                                                    {selected.margin !== undefined && Number.isFinite(selected.margin) && ` · dots ${selected.margin.toFixed(1)}`}
                                                </span>
                                                {selected.serverPattern !== undefined && (
                                                    <span className="flex items-center gap-2">
                                                        <span>
                                                            Server reads <span className="text-base text-foreground">{String.fromCodePoint(0x2800 + selected.serverPattern)}</span>
                                                        </span>
                                                        <Button
                                                            variant="outline"
                                                            size="xs"
                                                            onClick={() => {
                                                                snapshot();
                                                                update(selected.id, { pattern: selected.serverPattern, dotsByHand: true });
                                                            }}
                                                        >
                                                            Use (U)
                                                        </Button>
                                                    </span>
                                                )}
                                            </div>
                                            <div className="flex flex-wrap gap-1.5">
                                                {isUnsure(selected) && (
                                                    <Button size="xs" onClick={() => confirm([selected.id])}>
                                                        <Check />
                                                        Correct (V)
                                                    </Button>
                                                )}
                                                {classifierUrl && (
                                                    <Button
                                                        variant="outline"
                                                        size="xs"
                                                        onClick={() => {
                                                            snapshot();
                                                            void readDots([selected], true);
                                                        }}
                                                    >
                                                        Re-read dots (C)
                                                    </Button>
                                                )}
                                                <Button variant="destructive" size="xs" onClick={() => remove([selected.id])}>
                                                    <Trash2 />
                                                    Delete
                                                </Button>
                                            </div>
                                        </>
                                    ) : (
                                        <p className="text-xs text-muted-foreground">
                                            Click a box, or press Tab to walk the cells in reading order. Drag on the photo to add a missing cell. Shift + click or Shift + drag selects
                                            several.
                                        </p>
                                    )}
                                </section>

                                <section className="flex flex-col gap-2">
                                    <h2 className="text-xs font-medium text-muted-foreground">Text</h2>
                                    {readerInstalled ? (
                                        <>
                                            <div className="flex gap-1.5">
                                                <Select value={lang} onValueChange={setLang}>
                                                    <SelectTrigger size="sm" className="flex-1">
                                                        <SelectValue />
                                                    </SelectTrigger>
                                                    <SelectContent>
                                                        {langs.map((l) => (
                                                            <SelectItem key={l} value={l}>
                                                                {languageName(l)}
                                                            </SelectItem>
                                                        ))}
                                                    </SelectContent>
                                                </Select>
                                                <Button variant="outline" size="sm" onClick={() => void readText()} disabled={readingBusy}>
                                                    {readingBusy && <LoaderCircle className="animate-spin" />}
                                                    Read
                                                </Button>
                                            </div>
                                            <p className="rounded-md bg-muted p-2 text-xs whitespace-pre-wrap">{reading ? reading.text || '(nothing)' : page.text?.trim() || '(nothing)'}</p>
                                            <p className="text-xs text-muted-foreground">
                                                {reading
                                                    ? `The cells as they are now, read as ${languageName(lang)}.`
                                                    : page.translation_id === null
                                                      ? 'Read shows the cells as text.'
                                                      : 'What the phone read. Read shows the cells as they are now.'}
                                            </p>
                                        </>
                                    ) : (
                                        <p className="text-xs text-muted-foreground">The braille reader is not installed here.</p>
                                    )}
                                </section>

                                {!classifierUrl && (
                                    <p className="text-xs text-muted-foreground">
                                        The dot model is not installed, so new cells start without dots. Put it at <code>storage/{'app/labeling/dot_classifier.onnx'}</code>.
                                    </p>
                                )}
                            </>
                        )}
                    </aside>
                </div>
            )}
        </DashboardLayout>
    );
}

function Legend({ color, label, dashed, onDelete, deleteTitle }: { color: string; label: string; dashed?: boolean; onDelete?: () => void; deleteTitle?: string }) {
    return (
        <span className="flex items-center gap-1.5">
            <span className="size-3 shrink-0 rounded-sm border-2" style={{ borderColor: color, borderStyle: dashed ? 'dashed' : 'solid' }} />
            {label}
            {onDelete && !label.endsWith(' 0') && (
                <button type="button" title={deleteTitle} onClick={onDelete} className="rounded p-0.5 text-muted-foreground hover:bg-muted hover:text-destructive">
                    <Trash2 className="size-3" />
                </button>
            )}
        </span>
    );
}

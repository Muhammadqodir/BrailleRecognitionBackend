import { useForm, usePage, router } from "@inertiajs/react";
import { Apple, ArrowDown, ChartLine, Play, Plus, X } from "lucide-react";
import { useState } from "react";
import { CartesianGrid, Line, LineChart, XAxis, YAxis } from "recharts";

import { formatDay } from "@/components/dashboard/format";
import { Button } from "@/components/ui/button";
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from "@/components/ui/card";
import { ChartContainer, ChartTooltip, type ChartConfig } from "@/components/ui/chart";
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from "@/components/ui/dialog";
import { Input } from "@/components/ui/input";
import { countryFlag } from "@/lib/countries";
import { cn } from "@/lib/utils";
import type { SharedProps } from "@/types";

type Store = "app_store" | "google_play";

interface RankPoint {
    date: string;
    rank: number | null;
}

interface StoreRank {
    rank: number | null;
    date: string;
    firstRank: number | null;
    firstDate: string;
    best: number | null;
    series: RankPoint[];
    leader: string | null;
    top: { id: string; name: string }[];
}

interface KeywordRow {
    id: number;
    country: string;
    keyword: string;
    /** False = tracked, but left out of the average chart. */
    inAverage: boolean;
    app_store: StoreRank | null;
    google_play: StoreRank | null;
}

interface DayAverage {
    average: number | null;
    found: number;
    checked: number;
}

interface AveragePoint {
    date: string;
    app_store: DayAverage | null;
    google_play: DayAverage | null;
}

export interface StoreRanksData {
    countries: string[];
    keywords: KeywordRow[];
    /** By country; a country with no keywords has no entry. */
    averages: Record<string, AveragePoint[]>;
    lastCheck: string | null;
}

const STORES: { key: Store; name: string; icon: typeof Apple }[] = [
    { key: "app_store", name: "App Store", icon: Apple },
    { key: "google_play", name: "Google Play", icon: Play },
];

/** Positions past this are drawn at the bottom edge of the sparkline. */
const FLOOR = 20;

function Spark({ series }: { series: RankPoint[] }) {
    if (series.length < 2) {
        return <span className="block h-5 w-16" />;
    }
    const w = 64;
    const h = 20;
    const y = (rank: number | null) =>
        rank === null ? h - 1 : 1 + ((Math.min(rank, FLOOR) - 1) / (FLOOR - 1)) * (h - 2);
    const points = series
        .map((p, i) => `${((i / (series.length - 1)) * (w - 2) + 1).toFixed(1)},${y(p.rank).toFixed(1)}`)
        .join(" ");

    return (
        <svg width={w} height={h} className="shrink-0 text-viz-blue" aria-hidden>
            <line x1={0} x2={w} y1={y(1)} y2={y(1)} className="stroke-border" strokeDasharray="2 2" />
            <polyline points={points} fill="none" stroke="currentColor" strokeWidth={1.5} strokeLinejoin="round" />
        </svg>
    );
}

function Change({ from, to }: { from: number | null; to: number | null }) {
    if (from === to) {
        return <span className="text-xs text-muted-foreground">–</span>;
    }
    if (to === null) {
        return <span className="text-xs text-trend-down">lost</span>;
    }
    if (from === null) {
        return <span className="text-xs text-trend-up">new</span>;
    }
    const better = to < from;

    return (
        <span className={cn("text-xs tabular-nums", better ? "text-trend-up" : "text-trend-down")}>
            {better ? "▲" : "▼"} {Math.abs(from - to)}
        </span>
    );
}

function Cell({ data }: { data: StoreRank | null }) {
    if (!data) {
        return <span className="text-xs text-muted-foreground">no check</span>;
    }
    const leaderIsUs = data.rank === 1;
    const title = data.top
        .map((app, i) => `${i + 1}. ${app.name || app.id}`)
        .join("\n");

    return (
        <div className="flex min-w-0 items-center gap-3" title={title}>
            <span
                className={cn(
                    "w-9 shrink-0 text-right text-sm font-semibold tabular-nums",
                    data.rank === null && "font-normal text-muted-foreground",
                    data.rank !== null && data.rank <= 3 && "text-trend-up",
                )}
            >
                {data.rank === null ? "—" : `#${data.rank}`}
            </span>
            <span className="w-10 shrink-0">
                <Change from={data.firstRank} to={data.rank} />
            </span>
            <Spark series={data.series} />
            <span className="hidden min-w-0 truncate text-xs text-muted-foreground @5xl/main:inline">
                {leaderIsUs ? "we are #1" : data.leader ? `#1 ${data.leader}` : ""}
            </span>
        </div>
    );
}

/** Best position first; not found, then not checked yet, at the end. Ties go to the other store. */
function byRank(store: Store) {
    const other: Store = store === "app_store" ? "google_play" : "app_store";
    const place = (row: KeywordRow, key: Store) => (row[key] ? (row[key].rank ?? 10_000) : 20_000);

    return (a: KeywordRow, b: KeywordRow) =>
        place(a, store) - place(b, store) || place(a, other) - place(b, other) || a.keyword.localeCompare(b.keyword);
}

const averageConfig = {
    app_store: { label: "App Store", color: "var(--viz-ios)" },
    google_play: { label: "Google Play", color: "var(--viz-android)" },
} satisfies ChartConfig;

function AverageTooltip({ active, payload }: { active?: boolean; payload?: readonly { payload?: AveragePoint }[] }) {
    const point = payload?.[0]?.payload;
    if (!active || !point) {
        return null;
    }

    return (
        <div className="grid gap-1.5 rounded-lg border border-border/50 bg-background px-2.5 py-1.5 text-xs shadow-xl">
            <span className="font-medium">{formatDay(point.date, true)}</span>
            {STORES.map(({ key, name }) => {
                const day = point[key];

                return (
                    day && (
                        <span key={key} className="flex items-center gap-1.5">
                            <span className="size-2.5 rounded-[3px]" style={{ background: averageConfig[key].color }} />
                            <span className="text-muted-foreground">{name}</span>
                            <span className="font-medium tabular-nums">{day.average === null ? "—" : `#${day.average.toFixed(1)}`}</span>
                            <span className="text-muted-foreground">
                                found for {day.found} of {day.checked}
                            </span>
                        </span>
                    )
                );
            })}
        </div>
    );
}

/** #1, then round steps down to just past the worst average. */
function rankTicks(points: AveragePoint[]): number[] {
    const worst = Math.max(2, ...points.flatMap((point) => STORES.map(({ key }) => point[key]?.average ?? 1)));
    const step = [1, 2, 5, 10, 20].find((size) => worst / size <= 4) ?? 50;
    const count = Math.ceil(worst / step);

    return [...new Set([1, ...Array.from({ length: count }, (_, i) => (i + 1) * step)])];
}

/** Average position over the listed keywords, #1 at the top. */
function AverageChart({ points }: { points: AveragePoint[] }) {
    if (points.length === 0) {
        return null;
    }
    const ticks = rankTicks(points);

    return (
        <div className="flex flex-col gap-2 pb-5">
            <div className="flex flex-wrap items-baseline gap-x-5 gap-y-1">
                <span className="text-xs font-medium text-muted-foreground">Average position</span>
                {STORES.map(({ key, name }) => {
                    const found = points.map((point) => point[key]?.average ?? null).filter((value) => value !== null);
                    const last: number | undefined = found[found.length - 1];
                    const change = last === undefined ? 0 : Math.round((last - found[0]) * 10) / 10;

                    return (
                        <span key={key} className="flex items-baseline gap-1.5 text-xs">
                            <span className="size-2.5 self-center rounded-[3px]" style={{ background: averageConfig[key].color }} />
                            <span className="text-muted-foreground">{name}</span>
                            <span className="text-sm font-semibold tabular-nums">{last === undefined ? "—" : `#${last.toFixed(1)}`}</span>
                            {change !== 0 && (
                                <span className={cn("tabular-nums", change < 0 ? "text-trend-up" : "text-trend-down")}>
                                    {change < 0 ? "▲" : "▼"} {Math.abs(change).toFixed(1)}
                                </span>
                            )}
                        </span>
                    );
                })}
            </div>
            <ChartContainer config={averageConfig} className="aspect-auto h-[180px] w-full">
                <LineChart data={points} margin={{ top: 8, right: 12, bottom: 0, left: -12 }}>
                    <CartesianGrid vertical={false} stroke="var(--border)" />
                    <YAxis reversed domain={[1, ticks[ticks.length - 1]]} ticks={ticks} interval={0} tickLine={false} axisLine={false} width={40} tickFormatter={(value) => `#${value}`} fontSize={11} />
                    <XAxis dataKey="date" tickLine={false} axisLine={false} tickMargin={8} minTickGap={28} tickFormatter={(value) => formatDay(String(value))} fontSize={11} />
                    <ChartTooltip content={<AverageTooltip />} />
                    {STORES.map(({ key, name }) => (
                        <Line
                            key={key}
                            name={name}
                            dataKey={(point: AveragePoint) => point[key]?.average ?? null}
                            stroke={`var(--color-${key})`}
                            strokeWidth={2}
                            dot={points.length <= 31 ? { r: 2.5, fill: `var(--color-${key})` } : false}
                            connectNulls
                            isAnimationActive={false}
                        />
                    ))}
                </LineChart>
            </ChartContainer>
        </div>
    );
}

function AddKeyword({ country, url, onClose }: { country: string; url: string; onClose: () => void }) {
    const form = useForm({ country, keyword: "" });

    return (
        <Dialog open onOpenChange={(open) => !open && onClose()}>
            <DialogContent>
                <form
                    className="grid gap-4"
                    onSubmit={(event) => {
                        event.preventDefault();
                        form.post(url, { preserveScroll: true, preserveState: true, onSuccess: onClose });
                    }}
                >
                    <DialogHeader>
                        <DialogTitle>
                            Add keyword for {countryFlag(country.toUpperCase())} {country.toUpperCase()}
                        </DialogTitle>
                        <DialogDescription>Checked in both stores. The first position appears after the next daily check.</DialogDescription>
                    </DialogHeader>
                    <div className="grid gap-1.5">
                        <Input
                            autoFocus
                            aria-label="Keyword"
                            aria-invalid={Boolean(form.errors.keyword)}
                            placeholder="braille photo translator"
                            maxLength={64}
                            value={form.data.keyword}
                            onChange={(event) => form.setData("keyword", event.target.value)}
                        />
                        {(form.errors.keyword ?? form.errors.country) && (
                            <p className="text-xs text-destructive">{form.errors.keyword ?? form.errors.country}</p>
                        )}
                    </div>
                    <DialogFooter>
                        <Button type="button" variant="outline" onClick={onClose}>
                            Cancel
                        </Button>
                        <Button type="submit" disabled={form.processing || form.data.keyword.trim() === ""}>
                            Add
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}

export function StoreRanks({ data }: { data: StoreRanksData }) {
    const { routes } = usePage<SharedProps>().props;
    const [country, setCountry] = useState(data.countries[0] ?? "us");
    const [adding, setAdding] = useState(false);
    const [removing, setRemoving] = useState<KeywordRow | null>(null);
    const [deleting, setDeleting] = useState(false);
    const [sortBy, setSortBy] = useState<Store>("app_store");
    const rows = data.keywords.filter((row) => row.country === country).sort(byRank(sortBy));
    const firstDate = rows
        .flatMap((row) => [row.app_store?.firstDate, row.google_play?.firstDate])
        .filter(Boolean)
        .sort()[0];

    return (
        <Card>
            <CardHeader className="flex flex-row flex-wrap items-start justify-between gap-3">
                <div className="flex flex-col gap-1">
                    <CardTitle>Search positions</CardTitle>
                    <CardDescription>
                        Where we show up in store search, checked daily from a US server
                        {firstDate ? ` · change since ${formatDay(firstDate)}` : ""}
                        {data.lastCheck ? ` · last check ${formatDay(data.lastCheck.slice(0, 10))}` : ""}
                    </CardDescription>
                </div>
                <div className="flex flex-wrap items-center gap-3">
                    <div className="flex flex-wrap gap-1">
                        {data.countries.map((code) => (
                            <button
                                key={code}
                                type="button"
                                onClick={() => setCountry(code)}
                                className={cn(
                                    "rounded-md border px-2 py-1 text-xs",
                                    code === country ? "border-foreground/30 bg-muted font-medium" : "text-muted-foreground hover:bg-muted/50",
                                )}
                            >
                                {countryFlag(code.toUpperCase())} {code.toUpperCase()}
                            </button>
                        ))}
                    </div>
                    <Button size="sm" variant="outline" onClick={() => setAdding(true)}>
                        <Plus /> Add keyword
                    </Button>
                </div>
            </CardHeader>
            <CardContent>
                <AverageChart points={data.averages[country] ?? []} />
                {rows.length === 0 ? (
                    <p className="py-8 text-center text-sm text-muted-foreground">
                        No keywords for this country yet. Add one to start checking it.
                    </p>
                ) : (
                    <div className="flex flex-col">
                        <div className="grid grid-cols-[minmax(0,11rem)_minmax(0,1fr)_minmax(0,1fr)_1.75rem_1.75rem] gap-x-3 border-b pb-2 text-[11px] font-medium text-muted-foreground">
                            <span>Keyword</span>
                            {STORES.map((store) => (
                                <button
                                    key={store.key}
                                    type="button"
                                    aria-pressed={sortBy === store.key}
                                    title={`Sort by ${store.name} position`}
                                    onClick={() => setSortBy(store.key)}
                                    className={cn("flex items-center gap-1.5 hover:text-foreground", sortBy === store.key && "text-foreground")}
                                >
                                    <store.icon className="size-3.5" /> {store.name}
                                    {sortBy === store.key && <ArrowDown className="size-3" />}
                                </button>
                            ))}
                            <span />
                            <span />
                        </div>
                        {rows.map((row) => (
                            <div
                                key={row.id}
                                className="grid grid-cols-[minmax(0,11rem)_minmax(0,1fr)_minmax(0,1fr)_1.75rem_1.75rem] items-center gap-x-3 border-b border-border/50 py-1.5 last:border-b-0"
                            >
                                <span className="flex min-w-0 flex-col">
                                    <span className={cn("truncate text-sm", !row.inAverage && "text-muted-foreground")}>{row.keyword}</span>
                                    {!row.inAverage && <span className="text-[11px] text-muted-foreground">not in average</span>}
                                </span>
                                <Cell data={row.app_store} />
                                <Cell data={row.google_play} />
                                <Button
                                    size="icon"
                                    variant="ghost"
                                    className={cn("size-7", row.inAverage ? "text-viz-blue" : "text-muted-foreground/50")}
                                    aria-label={`Count ${row.keyword} in the average`}
                                    aria-pressed={row.inAverage}
                                    title={row.inAverage ? "In the average chart. Click to only track it." : "Only tracked. Click to count it in the average chart."}
                                    onClick={() =>
                                        router.patch(
                                            `${routes.storeRankKeywords}/${row.id}`,
                                            { in_average: !row.inAverage },
                                            { preserveScroll: true, preserveState: true },
                                        )
                                    }
                                >
                                    <ChartLine className="size-3.5" />
                                </Button>
                                <Button
                                    size="icon"
                                    variant="ghost"
                                    className="size-7 text-muted-foreground hover:text-destructive"
                                    aria-label={`Remove ${row.keyword}`}
                                    title="Remove keyword"
                                    onClick={() => setRemoving(row)}
                                >
                                    <X className="size-3.5" />
                                </Button>
                            </div>
                        ))}
                        <p className="pt-3 text-[11px] text-muted-foreground">
                            Hover a position to see the top 5. App Store: the store's own search page (first ~12 apps), deeper places from the iTunes Search API. — = not in the results read; those are left out of the average. The chart button on a keyword sets whether it counts in the average.
                        </p>
                    </div>
                )}
            </CardContent>

            {adding && <AddKeyword country={country} url={routes.storeRankKeywords} onClose={() => setAdding(false)} />}

            <Dialog open={removing !== null} onOpenChange={(open) => !open && setRemoving(null)}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Remove “{removing?.keyword}”?</DialogTitle>
                        <DialogDescription>
                            It is no longer checked in {removing?.country.toUpperCase()} and leaves the average. Past positions are kept and come back if you add it again.
                        </DialogDescription>
                    </DialogHeader>
                    <DialogFooter>
                        <Button variant="outline" onClick={() => setRemoving(null)}>
                            Cancel
                        </Button>
                        <Button
                            variant="destructive"
                            disabled={deleting}
                            onClick={() =>
                                removing &&
                                router.delete(`${routes.storeRankKeywords}/${removing.id}`, {
                                    preserveScroll: true,
                                    preserveState: true,
                                    onStart: () => setDeleting(true),
                                    onFinish: () => setDeleting(false),
                                    onSuccess: () => setRemoving(null),
                                })
                            }
                        >
                            Remove
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </Card>
    );
}

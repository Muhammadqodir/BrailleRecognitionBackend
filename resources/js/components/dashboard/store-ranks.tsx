import { Apple, Play } from "lucide-react";
import { useState } from "react";

import { formatDay } from "@/components/dashboard/format";
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from "@/components/ui/card";
import { countryFlag } from "@/lib/countries";
import { cn } from "@/lib/utils";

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
    country: string;
    keyword: string;
    app_store: StoreRank | null;
    google_play: StoreRank | null;
}

export interface StoreRanksData {
    countries: string[];
    keywords: KeywordRow[];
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

export function StoreRanks({ data }: { data: StoreRanksData }) {
    const [country, setCountry] = useState(data.countries[0] ?? "us");
    const rows = data.keywords.filter((row) => row.country === country);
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
                {data.countries.length > 1 && (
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
                )}
            </CardHeader>
            <CardContent>
                {rows.length === 0 ? (
                    <p className="py-8 text-center text-sm text-muted-foreground">
                        No checks in this period. The checker posts once a day.
                    </p>
                ) : (
                    <div className="flex flex-col">
                        <div className="grid grid-cols-[minmax(0,11rem)_minmax(0,1fr)_minmax(0,1fr)] gap-x-4 border-b pb-2 text-[11px] font-medium text-muted-foreground">
                            <span>Keyword</span>
                            {STORES.map((store) => (
                                <span key={store.key} className="flex items-center gap-1.5">
                                    <store.icon className="size-3.5" /> {store.name}
                                </span>
                            ))}
                        </div>
                        {rows.map((row) => (
                            <div
                                key={row.keyword}
                                className="grid grid-cols-[minmax(0,11rem)_minmax(0,1fr)_minmax(0,1fr)] items-center gap-x-4 border-b border-border/50 py-1.5 last:border-b-0"
                            >
                                <span className="truncate text-sm">{row.keyword}</span>
                                <Cell data={row.app_store} />
                                <Cell data={row.google_play} />
                            </div>
                        ))}
                        <p className="pt-3 text-[11px] text-muted-foreground">
                            Hover a position to see the top 5. App Store: the store's own search page (first ~12 apps), deeper places from the iTunes Search API. — = not in the results read.
                        </p>
                    </div>
                )}
            </CardContent>
        </Card>
    );
}

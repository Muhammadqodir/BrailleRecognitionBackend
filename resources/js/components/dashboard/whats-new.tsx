import { Apple, Play } from "lucide-react";

import {
    formatDay,
    formatNumber,
    formatPercent,
    share,
} from "@/components/dashboard/format";
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from "@/components/ui/card";
import { cn } from "@/lib/utils";

interface Ranked {
    key: string | null;
    count: number;
}

export interface WhatsNewRelease {
    id: string;
    lastSeenAt: string;
    shown: number;
    platforms: { key: "ios" | "android"; count: number }[];
    reached: Ranked[];
    how: Ranked[];
    rated: number;
    storeOpened: number;
    leftAt: Ranked[];
}

const HOW: Record<string, { label: string; good?: boolean }> = {
    rate: { label: "Tapped “Rate the app”", good: true },
    later: { label: "Tapped “Not now”" },
    close: { label: "Closed with ✕" },
    swipe: { label: "Swiped down to close" },
    back: { label: "Went back (Android back)" },
    other: { label: "Other" },
    none: { label: "Left the app with them open" },
};

const STORY: Record<string, string> = {
    intro: "A big update is here",
    documents: "Scan whole documents",
    pdf: "Share as a PDF",
    crop: "Crop and straighten",
    cell: "Change a braille cell",
    rate: "Rating ask",
};

const PLATFORM = {
    ios: { name: "iPhone", icon: Apple },
    android: { name: "Android", icon: Play },
} as const;

function Bar({
    label,
    count,
    of,
    top,
    className,
}: {
    label: string;
    count: number;
    of: number;
    top: number;
    className: string;
}) {
    return (
        <div className="grid grid-cols-[minmax(0,14rem)_minmax(0,1fr)_3.5rem_3.5rem] items-center gap-x-3 py-1">
            <span className="truncate text-sm">{label}</span>
            <div className="h-4 rounded-[4px] bg-muted/50">
                <div
                    className={cn("h-full rounded-[4px]", className)}
                    style={{
                        width:
                            count > 0
                                ? `max(3px, ${(count / Math.max(1, top)) * 100}%)`
                                : 0,
                    }}
                />
            </div>
            <span className="text-right text-sm font-semibold tabular-nums">
                {formatNumber(count)}
            </span>
            <span className="text-right text-xs text-muted-foreground tabular-nums">
                {formatPercent(share(count, of))}
            </span>
        </div>
    );
}

function Stat({
    label,
    value,
    of,
}: {
    label: string;
    value: number;
    of?: number;
}) {
    return (
        <div className="flex min-w-0 flex-col gap-0.5 rounded-xl border border-border/70 px-4 py-3">
            <span className="text-xs text-muted-foreground">{label}</span>
            <span className="text-2xl font-semibold tabular-nums">
                {formatNumber(value)}
            </span>
            {of !== undefined && (
                <span className="text-xs text-muted-foreground tabular-nums">
                    {formatPercent(share(value, of))} of those who saw them
                </span>
            )}
        </div>
    );
}

function Release({ data }: { data: WhatsNewRelease }) {
    const last =
        data.reached.length > 0
            ? data.reached[data.reached.length - 1].count
            : 0;

    return (
        <div className="flex min-w-0 flex-col gap-4">
            <div className="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-muted-foreground">
                <span className="rounded-md bg-muted px-2 py-0.5 font-mono text-foreground">
                    {data.id || "no id"}
                </span>
                {data.platforms.map((p) => {
                    const Icon = PLATFORM[p.key].icon;
                    return (
                        <span key={p.key} className="flex items-center gap-1">
                            <Icon className="size-3.5" /> {PLATFORM[p.key].name}{" "}
                            <span className="font-semibold text-foreground tabular-nums">
                                {formatNumber(p.count)}
                            </span>
                        </span>
                    );
                })}
                <span className="ml-auto">
                    last seen {formatDay(data.lastSeenAt.slice(0, 10))}
                </span>
            </div>

            <div className="grid grid-cols-2 gap-3 @3xl/main:grid-cols-4">
                <Stat label="Saw the stories" value={data.shown} />
                <Stat
                    label="Reached the last story"
                    value={last}
                    of={data.shown}
                />
                <Stat
                    label="Tapped “Rate the app”"
                    value={data.rated}
                    of={data.shown}
                />
                <Stat
                    label="Store page opened"
                    value={data.storeOpened}
                    of={data.shown}
                />
            </div>

            <div className="grid grid-cols-1 gap-6 @5xl/main:grid-cols-2">
                <div className="min-w-0">
                    <div className="pb-1 text-xs font-medium text-muted-foreground">
                        How far they got (installs that reached each story)
                    </div>
                    {data.reached.map((r, i) => (
                        <Bar
                            key={i}
                            label={`${i + 1}. ${r.key ?? ""}`}
                            count={r.count}
                            of={data.shown}
                            top={data.shown}
                            className="bg-primary/80"
                        />
                    ))}
                </div>
                <div className="flex min-w-0 flex-col gap-4">
                    <div>
                        <div className="pb-1 text-xs font-medium text-muted-foreground">
                            How they left
                        </div>
                        {data.how.map((h) => (
                            <Bar
                                key={h.key ?? "none"}
                                label={
                                    HOW[h.key ?? "none"]?.label ?? h.key ?? ""
                                }
                                count={h.count}
                                of={data.shown}
                                top={data.shown}
                                className={
                                    HOW[h.key ?? "none"]?.good
                                        ? "bg-primary/80"
                                        : "bg-muted-foreground/45"
                                }
                            />
                        ))}
                    </div>
                    {data.leftAt.length > 0 && (
                        <div>
                            <div className="pb-1 text-xs font-medium text-muted-foreground">
                                Closed early, on which story
                            </div>
                            <ul className="flex flex-col gap-1 text-sm">
                                {data.leftAt.map((r) => (
                                    <li
                                        key={r.key ?? "none"}
                                        className="flex justify-between gap-3"
                                    >
                                        <span className="min-w-0 break-words">
                                            {r.key
                                                ? (STORY[r.key] ?? r.key)
                                                : "Unknown"}
                                        </span>
                                        <span className="font-semibold tabular-nums">
                                            {formatNumber(r.count)}
                                        </span>
                                    </li>
                                ))}
                            </ul>
                        </div>
                    )}
                </div>
            </div>
        </div>
    );
}

export function WhatsNew({ data }: { data: WhatsNewRelease[] }) {
    return (
        <Card>
            <CardHeader>
                <CardTitle>What’s new stories</CardTitle>
                <CardDescription>
                    Shown once after an update to people who had the app before.
                    Installs in the period, from the app’s own events: how far
                    they got through the stories, how they left them, and who
                    tapped to rate the app.
                </CardDescription>
            </CardHeader>
            <CardContent className="flex flex-col gap-8">
                {data.length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        No one has seen the stories in this period yet: they
                        come with the next app release.
                    </p>
                ) : (
                    data.map((release) => (
                        <Release key={release.id} data={release} />
                    ))
                )}
            </CardContent>
        </Card>
    );
}

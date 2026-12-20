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

export interface BraillooPlacement {
    key: "home" | "profile";
    offered: number | null;
    dismissed: number | null;
    taps: number;
    people: number;
}

export interface BraillooPromoData {
    taps: number;
    people: number;
    placements: BraillooPlacement[];
    platforms: { key: "ios" | "android"; count: number }[];
    bucket: "day" | "week";
    days: { date: string; count: number }[];
}

const PLACEMENT = {
    home: {
        name: "Home card",
        note: "Shown once someone has a scan; ✕ hides it for good",
    },
    profile: {
        name: "Profile card",
        note: "Under Account; English and Spanish users only",
    },
} as const;

const PLATFORM = {
    ios: { name: "iPhone", icon: Apple },
    android: { name: "Android", icon: Play },
} as const;

function Stat({
    label,
    value,
    note,
}: {
    label: string;
    value: number;
    note?: string;
}) {
    return (
        <div className="flex min-w-0 flex-col gap-0.5 rounded-xl border border-border/70 px-4 py-3">
            <span className="text-xs text-muted-foreground">{label}</span>
            <span className="text-2xl font-semibold tabular-nums">
                {formatNumber(value)}
            </span>
            {note && (
                <span className="text-xs text-muted-foreground">{note}</span>
            )}
        </div>
    );
}

function Days({
    days,
    bucket,
}: {
    days: BraillooPromoData["days"];
    bucket: BraillooPromoData["bucket"];
}) {
    const top = Math.max(1, ...days.map((d) => d.count));
    return (
        <div className="min-w-0">
            <div className="pb-2 text-xs font-medium text-muted-foreground">
                Taps per {bucket}
            </div>
            <div className="flex h-24 items-end gap-1">
                {days.map((d) => (
                    <div
                        key={d.date}
                        title={`${formatDay(d.date)}: ${d.count}`}
                        className={
                            d.count > 0
                                ? "min-w-[3px] flex-1 rounded-t-[3px] bg-primary/80"
                                : "min-w-[3px] flex-1 rounded-t-[3px] bg-muted"
                        }
                        style={{
                            height:
                                d.count > 0
                                    ? `max(4px, ${(d.count / top) * 100}%)`
                                    : "2px",
                        }}
                    />
                ))}
            </div>
            <div className="flex justify-between pt-1 text-xs text-muted-foreground">
                <span>{formatDay(days[0].date)}</span>
                <span>{formatDay(days[days.length - 1].date)}</span>
            </div>
        </div>
    );
}

export function BraillooPromo({ data }: { data: BraillooPromoData }) {
    const home = data.placements.find((p) => p.key === "home");

    return (
        <Card>
            <CardHeader>
                <CardTitle>Brailloo promo</CardTitle>
                <CardDescription>
                    Taps on the cards that send people to Brailloo, our
                    learn-braille app: each tap opens its store page. Whether a
                    tap became an install shows in Brailloo’s own store
                    consoles.
                </CardDescription>
            </CardHeader>
            <CardContent className="flex flex-col gap-6">
                {data.taps === 0 && (home?.offered ?? 0) === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        No taps in this period yet: the cards come with app
                        4.9.1.
                    </p>
                ) : (
                    <>
                        <div className="grid grid-cols-2 gap-3 @3xl/main:grid-cols-4">
                            <Stat label="Taps" value={data.taps} />
                            <Stat
                                label="People who tapped"
                                value={data.people}
                                note="installs"
                            />
                            <Stat
                                label="Home card shown to"
                                value={home?.offered ?? 0}
                                note={`${formatPercent(share(home?.people ?? 0, home?.offered ?? 0))} of them tapped it`}
                            />
                            <Stat
                                label="Home card closed with ✕"
                                value={home?.dismissed ?? 0}
                                note={`${formatPercent(share(home?.dismissed ?? 0, home?.offered ?? 0))} of those shown`}
                            />
                        </div>

                        <div className="grid grid-cols-1 gap-6 @5xl/main:grid-cols-2">
                            <div className="min-w-0">
                                <div className="pb-1 text-xs font-medium text-muted-foreground">
                                    Where they tapped
                                </div>
                                <ul className="flex flex-col divide-y divide-border/60">
                                    {data.placements.map((p) => (
                                        <li
                                            key={p.key}
                                            className="flex items-center justify-between gap-3 py-2"
                                        >
                                            <span className="min-w-0">
                                                <span className="block text-sm">
                                                    {PLACEMENT[p.key].name}
                                                </span>
                                                <span className="block text-xs text-muted-foreground">
                                                    {PLACEMENT[p.key].note}
                                                </span>
                                            </span>
                                            <span className="text-right tabular-nums">
                                                <span className="block text-sm font-semibold">
                                                    {formatNumber(p.taps)} taps
                                                </span>
                                                <span className="block text-xs text-muted-foreground">
                                                    {formatNumber(p.people)}{" "}
                                                    people
                                                </span>
                                            </span>
                                        </li>
                                    ))}
                                </ul>
                                <div className="flex flex-wrap gap-x-4 pt-2 text-xs text-muted-foreground">
                                    {data.platforms.map((p) => {
                                        const Icon = PLATFORM[p.key].icon;
                                        return (
                                            <span
                                                key={p.key}
                                                className="flex items-center gap-1"
                                            >
                                                <Icon className="size-3.5" />{" "}
                                                {PLATFORM[p.key].name}{" "}
                                                <span className="font-semibold text-foreground tabular-nums">
                                                    {formatNumber(p.count)}
                                                </span>{" "}
                                                taps
                                            </span>
                                        );
                                    })}
                                </div>
                            </div>
                            {data.days.length > 0 && (
                                <Days days={data.days} bucket={data.bucket} />
                            )}
                        </div>
                    </>
                )}
            </CardContent>
        </Card>
    );
}

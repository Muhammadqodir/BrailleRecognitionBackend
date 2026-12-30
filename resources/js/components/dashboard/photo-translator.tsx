import { formatNumber, formatPercent, share } from "@/components/dashboard/format";
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from "@/components/ui/card";

export interface PhotoTranslatorData {
    on: boolean;
    views: number;
    uploads: number;
    read: number;
    unclear: number;
    limit: number;
    stores: number;
    reasons: { key: string; count: number }[];
    prompts: { key: string; ios: number; android: number }[];
    flagged: number;
}

const REASON: Record<string, string> = {
    no_braille: "No braille found",
    type: "Not a photo we can open",
    size: "Photo too large",
    busy: "Reader was busy",
    error: "Error on our side",
    attempts: "Too many tries (refused)",
    network: "Network’s daily limit (refused)",
    daily: "Site’s daily limit (refused)",
    limit: "Visitor’s limit (refused)",
    check: "Not confirmed as a person (refused)",
};

const PROMPT: Record<string, string> = {
    "photo-result": "Under a result",
    "photo-last": "After the last translation",
    "photo-limit": "At the limit",
};

export function PhotoTranslator({ data }: { data: PhotoTranslatorData }) {
    const steps = [
        { label: "Page opened", value: data.views },
        { label: "Photos sent", value: data.uploads },
        {
            label: "Read clearly",
            value: data.read,
            note: `${formatNumber(data.unclear)} more read, but unclear`,
        },
        { label: "Limit reached", value: data.limit },
        { label: "Store button clicked", value: data.stores },
    ];
    const top = Math.max(1, ...steps.map((s) => s.value));

    return (
        <Card>
            <CardHeader>
                <CardTitle>Website photo translator</CardTitle>
                <CardDescription>
                    From opening the page to a store. These are counts of what
                    happened, not of people; known robots are left out of page
                    views.
                    {!data.on && " The tool is switched off right now."}
                </CardDescription>
            </CardHeader>
            <CardContent className="flex flex-col gap-6">
                <ul className="flex flex-col gap-3">
                    {steps.map((s, i) => (
                        <li key={s.label}>
                            <div className="flex items-baseline justify-between gap-3 text-sm">
                                <span>
                                    {s.label}
                                    {s.note && (
                                        <span className="text-xs text-muted-foreground">
                                            {" "}
                                            · {s.note}
                                        </span>
                                    )}
                                </span>
                                <span className="tabular-nums">
                                    <span className="font-semibold">
                                        {formatNumber(s.value)}
                                    </span>
                                    {i > 0 && data.views > 0 && (
                                        <span className="text-xs text-muted-foreground">
                                            {" "}
                                            {formatPercent(
                                                share(s.value, data.views),
                                            )}{" "}
                                            of views
                                        </span>
                                    )}
                                </span>
                            </div>
                            <div className="mt-1 h-2 rounded-full bg-muted">
                                <div
                                    className="h-2 rounded-full bg-primary/80"
                                    style={{
                                        width: `${(s.value / top) * 100}%`,
                                    }}
                                />
                            </div>
                        </li>
                    ))}
                </ul>
                <div className="grid grid-cols-1 gap-6 @3xl/main:grid-cols-2">
                    <div>
                        <div className="pb-1 text-xs font-medium text-muted-foreground">
                            Store buttons, by place
                        </div>
                        <ul className="flex flex-col divide-y divide-border/60 text-sm">
                            {data.prompts.map((p) => (
                                <li
                                    key={p.key}
                                    className="flex justify-between gap-3 py-2"
                                >
                                    <span>{PROMPT[p.key] ?? p.key}</span>
                                    <span className="text-right tabular-nums">
                                        iPhone {formatNumber(p.ios)} · Android{" "}
                                        {formatNumber(p.android)}
                                    </span>
                                </li>
                            ))}
                        </ul>
                    </div>
                    <div>
                        <div className="pb-1 text-xs font-medium text-muted-foreground">
                            Why a photo was not read
                        </div>
                        {data.reasons.length === 0 ? (
                            <p className="py-2 text-sm text-muted-foreground">
                                Nothing in this period.
                            </p>
                        ) : (
                            <ul className="flex flex-col divide-y divide-border/60 text-sm">
                                {data.reasons.map((r) => (
                                    <li
                                        key={r.key}
                                        className="flex justify-between gap-3 py-2"
                                    >
                                        <span>{REASON[r.key] ?? r.key}</span>
                                        <span className="tabular-nums">
                                            {formatNumber(r.count)}
                                        </span>
                                    </li>
                                ))}
                            </ul>
                        )}
                        {data.flagged > 0 && (
                            <p className="pt-2 text-sm">
                                {formatNumber(data.flagged)} address
                                {data.flagged === 1 ? " keeps" : "es keep"}{" "}
                                hitting the limits.
                            </p>
                        )}
                    </div>
                </div>
            </CardContent>
        </Card>
    );
}

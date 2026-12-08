import { Apple, Play } from 'lucide-react';

import { formatNumber, formatPercent, share } from '@/components/dashboard/format';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { cn } from '@/lib/utils';

type Outcome = 'trial' | 'bought' | 'failed' | 'cancelled' | 'none';

interface Ranked {
    key: string | null;
    count: number;
}

interface Row {
    key: string | null;
    viewed: number;
    tapped: number;
    started: number;
}

export interface PaywallPlatform {
    platform: 'ios' | 'android';
    viewed: number;
    loadErrors: number;
    tapped: number;
    outcomes: { key: Outcome; count: number }[];
    trialShown: Ranked[];
    eligibility: Ranked[];
    failures: Ranked[];
    loadReasons: Ranked[];
    placements: Row[];
    currencies: Row[];
    versions: Row[];
}

const PLATFORM = {
    ios: { name: 'iPhone', icon: Apple, bar: 'bg-viz-ios', tint: 'var(--viz-ios)' },
    android: { name: 'Android', icon: Play, bar: 'bg-viz-android', tint: 'var(--viz-android)' },
} as const;

const OUTCOME: Record<Outcome, { label: string; good?: boolean }> = {
    trial: { label: 'Started a trial', good: true },
    bought: { label: 'Paid straight away', good: true },
    cancelled: { label: 'Closed the store sheet' },
    failed: { label: 'Store error' },
    none: { label: 'No answer from the store' },
};

const SHOWN: Record<string, string> = { shown: 'Trial shown', not_shown: 'No trial shown' };

function Bar({ label, count, of, top, className }: { label: string; count: number; of: number | null; top: number; className: string }) {
    return (
        <div className="grid grid-cols-[minmax(0,11rem)_minmax(0,1fr)_3.5rem_3.5rem] items-center gap-x-3 py-1">
            <span className="truncate text-sm">{label}</span>
            <div className="h-4 rounded-[4px] bg-muted/50">
                <div className={cn('h-full rounded-[4px]', className)} style={{ width: count > 0 ? `max(3px, ${(count / Math.max(1, top)) * 100}%)` : 0 }} />
            </div>
            <span className="text-right text-sm font-semibold tabular-nums">{formatNumber(count)}</span>
            <span className="text-right text-xs text-muted-foreground tabular-nums">{of === null ? '' : formatPercent(share(count, of))}</span>
        </div>
    );
}

function Table({ title, rows, label }: { title: string; rows: Row[]; label: (key: string | null) => string }) {
    if (rows.length === 0) {
        return null;
    }

    return (
        <div className="min-w-0">
            <div className="pb-1 text-xs font-medium text-muted-foreground">{title}</div>
            <table className="w-full text-sm">
                <thead>
                    <tr className="text-[11px] text-muted-foreground">
                        <th className="py-1 text-left font-medium" />
                        <th className="py-1 text-right font-medium">Saw</th>
                        <th className="py-1 text-right font-medium">Tapped</th>
                        <th className="py-1 text-right font-medium">Started</th>
                        <th className="py-1 text-right font-medium">Tap → start</th>
                    </tr>
                </thead>
                <tbody>
                    {rows.map((row) => (
                        <tr key={row.key ?? 'none'} className="border-t border-border/60">
                            <td className="max-w-[9rem] truncate py-1">{label(row.key)}</td>
                            <td className="py-1 text-right tabular-nums">{row.viewed ? formatNumber(row.viewed) : '—'}</td>
                            <td className="py-1 text-right tabular-nums">{formatNumber(row.tapped)}</td>
                            <td className="py-1 text-right tabular-nums">{formatNumber(row.started)}</td>
                            <td className="py-1 text-right text-muted-foreground tabular-nums">{row.tapped ? formatPercent(share(row.started, row.tapped)) : '—'}</td>
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}

function Chips({ title, rows, label }: { title: string; rows: Ranked[]; label: (key: string | null) => string }) {
    if (rows.length === 0) {
        return null;
    }

    return (
        <div className="min-w-0">
            <div className="pb-1 text-xs font-medium text-muted-foreground">{title}</div>
            <ul className="flex flex-col gap-1 text-sm">
                {rows.map((row) => (
                    <li key={row.key ?? 'none'} className="flex justify-between gap-3">
                        <span className="min-w-0 break-words">{label(row.key)}</span>
                        <span className="font-semibold tabular-nums">{formatNumber(row.count)}</span>
                    </li>
                ))}
            </ul>
        </div>
    );
}

function PlatformPaywall({ data }: { data: PaywallPlatform }) {
    const meta = PLATFORM[data.platform];
    const Icon = meta.icon;
    const started = data.outcomes.filter((o) => o.key === 'trial' || o.key === 'bought').reduce((sum, o) => sum + o.count, 0);

    return (
        <div className="flex min-w-0 flex-col gap-4 rounded-xl border border-border/70 p-4">
            <div className="flex items-center gap-2">
                <span
                    className="flex size-7 items-center justify-center rounded-lg"
                    style={{ background: `color-mix(in oklch, ${meta.tint} 14%, transparent)`, color: meta.tint }}
                >
                    <Icon className="size-4" />
                </span>
                <span className="font-medium">{meta.name}</span>
                <span className="ml-auto text-xs text-muted-foreground">
                    <span className="font-semibold text-foreground tabular-nums">{formatPercent(share(started, data.viewed))}</span> of viewers started
                </span>
            </div>

            <div className="flex flex-col">
                <Bar label="Saw the paywall" count={data.viewed} of={null} top={data.viewed} className={meta.bar} />
                <Bar label="Plans did not load" count={data.loadErrors} of={data.viewed} top={data.viewed} className="bg-destructive/70" />
                <Bar label="Tapped the button" count={data.tapped} of={data.viewed} top={data.viewed} className={meta.bar} />
                <div className="mt-1 border-t border-dashed border-border pt-1.5 pb-0.5 text-[11px] font-medium text-muted-foreground">How the store sheet ended, of those who tapped</div>
                {data.outcomes.map((o) => (
                    <Bar
                        key={o.key}
                        label={OUTCOME[o.key].label}
                        count={o.count}
                        of={data.tapped}
                        top={data.viewed}
                        className={OUTCOME[o.key].good ? meta.bar : 'bg-muted-foreground/45'}
                    />
                ))}
            </div>

            <div className="grid grid-cols-1 gap-4 @xl/main:grid-cols-2">
                <Chips title="Why plans did not load" rows={data.loadReasons} label={(k) => k || 'Not logged (before 4.8)'} />
                <Chips title="Store errors" rows={data.failures} label={(k) => k || 'No message'} />
                <Chips title="Trial on the tapped plan" rows={data.trialShown} label={(k) => (k ? (SHOWN[k] ?? k) : 'Not logged (older app)')} />
                <Chips title="Store says trial eligible" rows={data.eligibility} label={(k) => k ?? 'Not logged (older app)'} />
            </div>

            <Table title="By where the paywall opened" rows={data.placements} label={(k) => k ?? 'Unknown'} />
            <Table title="By store currency (taps)" rows={data.currencies} label={(k) => k ?? 'Unknown'} />
            <Table title="By app version (first paywall seen)" rows={data.versions} label={(k) => k ?? 'Unknown'} />
        </div>
    );
}

export function PaywallFunnel({ data }: { data: PaywallPlatform[] }) {
    return (
        <Card>
            <CardHeader>
                <CardTitle>Paywall, step by step</CardTitle>
                <CardDescription>
                    Installs in the period, from the app’s own events: who saw the paywall, who tapped, and how the store sheet ended. Someone who cancelled once and
                    later started a trial counts as a trial. Percentages are of the step above.
                </CardDescription>
            </CardHeader>
            <CardContent className="grid grid-cols-1 gap-4 @4xl/main:grid-cols-2">
                {data.map((platform) => (
                    <PlatformPaywall key={platform.platform} data={platform} />
                ))}
            </CardContent>
        </Card>
    );
}

import { useState } from 'react';

import { formatMoney, formatNumber, formatPercent, languageName, share } from '@/components/dashboard/format';
import { NewTabLink } from '@/components/new-tab-link';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { countryFlag, countryName } from '@/lib/countries';
import { languageName as brailleLanguageName } from '@/lib/languages';
import { cn } from '@/lib/utils';

type Row = { key: string | null; count: number };

export interface Customer {
    key: string;
    userId: number | null;
    name: string | null;
    email: string | null;
    at: string;
    platform: 'ios' | 'android';
    country: string | null;
    plan: string | null;
    product: string | null;
    price: number | null;
    path: string | null;
    converted: boolean | null;
    status: string | null;
    willRenew: boolean | null;
    role: string | null;
    useCase: string | null;
    heardFrom: string | null;
    paywall: string | null;
    language: string | null;
    account: string | null;
    appVersion: string | null;
    installedAt: string | null;
    daysToBuy: number | null;
    scansBefore: number | null;
    scansAfter: number | null;
    brailleLanguage: string | null;
}

export interface CustomerSegment {
    summary: {
        people: number;
        revenue: number;
        medianDaysToBuy: number | null;
        medianScansBefore: number | null;
        medianScansAfter: number | null;
        signedIn: number;
        converted: number | null;
        linked: number;
    };
    by: Record<
        'country' | 'platform' | 'plan' | 'path' | 'role' | 'useCase' | 'heardFrom' | 'paywall' | 'language' | 'brailleLanguage' | 'account',
        Row[]
    >;
    people: Customer[];
}

export interface CustomersData {
    paid: CustomerSegment;
    trial: CustomerSegment;
}

/** Where the paywall was opened from (the app's `placement`). */
const PAYWALL_LABEL: Record<string, string> = {
    onboarding: 'End of onboarding',
    scan_gate: 'Out of free scans',
    history_lock: 'Locked history',
    premium_card: 'Premium card in Profile',
    free_scans_chip: 'Free-scans chip',
    upgrade_chip: 'Upgrade chip',
    trial_chip: 'Trial chip',
    unknown: 'Unknown place',
};

const PLATFORM_LABEL: Record<string, string> = { ios: 'iOS', android: 'Android' };
const ACCOUNT_LABEL: Record<string, string> = { anonymous: 'Not signed in', apple: 'Apple', google: 'Google', email: 'Email' };
const LIMIT = 6;

const country = (code: string | null) => (code ? `${countryFlag(code)} ${countryName(code)}` : 'Unknown');
const plainLabel = (missing: string) => (key: string | null) => key ?? missing;

function days(value: number | null): string {
    if (value === null) {
        return '—';
    }
    if (value < 1) {
        return value * 24 < 1 ? '< 1 h' : `${Math.round(value * 24)} h`;
    }

    return `${value.toLocaleString('en-US', { maximumFractionDigits: 1 })} d`;
}

function shortDate(iso: string): string {
    return new Date(iso).toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
}

/**
 * Who the paying customers (or new trials) of the period are: a few
 * numbers, every answer we have about them as ranked lists, and one line
 * per person.
 */
export function CustomersPortrait({ data, usersUrl }: { data: CustomersData; usersUrl: string }) {
    const [kind, setKind] = useState<'paid' | 'trial'>('paid');
    const segment = data[kind];
    const { summary, by } = segment;
    const paid = kind === 'paid';

    const lists: { title: string; rows: Row[]; label: (key: string | null) => string; hint?: string }[] = [
        { title: 'Country', rows: by.country, label: country, hint: 'store country' },
        paid
            ? { title: 'Plan', rows: by.plan, label: plainLabel('Unknown') }
            : { title: 'Plan tried', rows: by.plan, label: plainLabel('Unknown') },
        paid
            ? { title: 'How they started', rows: by.path, label: plainLabel('Unknown') }
            : { title: 'Platform', rows: by.platform, label: (key) => (key ? PLATFORM_LABEL[key] ?? key : 'Unknown') },
        { title: 'Who they are', rows: by.role, label: plainLabel('Not answered') },
        { title: 'What for', rows: by.useCase, label: plainLabel('Not answered') },
        { title: 'Heard about us from', rows: by.heardFrom, label: plainLabel('No answer (app 4.6.0 or older)') },
        { title: 'Bought from', rows: by.paywall, label: (key) => (key ? PAYWALL_LABEL[key] ?? key : 'Unknown (no app event)'), hint: 'paywall' },
        { title: 'Phone language', rows: by.language, label: languageName },
        { title: 'Braille they read', rows: by.brailleLanguage, label: (key) => (key ? brailleLanguageName(key) : 'No scans') },
        { title: 'Account', rows: by.account, label: (key) => (key ? ACCOUNT_LABEL[key] ?? key : 'No account found') },
    ];
    if (paid) {
        lists.splice(3, 0, { title: 'Platform', rows: by.platform, label: (key) => (key ? PLATFORM_LABEL[key] ?? key : 'Unknown') });
    }

    const stats: { label: string; value: string; note?: string }[] = [
        { label: paid ? 'New payers' : 'Trials started', value: formatNumber(summary.people) },
        paid
            ? { label: 'Their first payment', value: formatMoney(summary.revenue), note: 'before store fees' }
            : {
                  label: 'Converted to paid',
                  value: formatNumber(summary.converted ?? 0),
                  note: summary.people ? formatPercent(share(summary.converted ?? 0, summary.people), 0) : undefined,
              },
        { label: 'Install → buying', value: days(summary.medianDaysToBuy), note: 'median' },
        { label: 'Scans before buying', value: summary.medianScansBefore === null ? '—' : formatNumber(summary.medianScansBefore), note: 'median' },
        { label: 'Scans since', value: summary.medianScansAfter === null ? '—' : formatNumber(summary.medianScansAfter), note: 'median' },
        {
            label: 'Signed in',
            value: formatNumber(summary.signedIn),
            note: summary.people ? formatPercent(share(summary.signedIn, summary.people), 0) : undefined,
        },
    ];

    return (
        <Card>
            <CardHeader className="flex flex-row flex-wrap items-start justify-between gap-3">
                <div className="flex flex-col gap-1">
                    <CardTitle>Who pays</CardTitle>
                    <CardDescription>
                        {paid ? 'People who paid for the first time in this period' : 'People who started a free trial in this period'}: where they are, what they told
                        us, how they found the app
                    </CardDescription>
                </div>
                <div role="radiogroup" aria-label="Customers" className="flex items-center rounded-lg bg-muted p-0.5">
                    {(['paid', 'trial'] as const).map((key) => (
                        <button
                            key={key}
                            type="button"
                            role="radio"
                            aria-checked={kind === key}
                            onClick={() => setKind(key)}
                            className={cn(
                                'h-7 rounded-md px-2.5 text-xs font-medium whitespace-nowrap text-muted-foreground transition-colors hover:text-foreground',
                                kind === key && 'bg-background text-foreground shadow-sm ring-1 ring-foreground/5',
                            )}
                        >
                            {key === 'paid' ? 'Paid' : 'Trials'} <span className="tabular-nums opacity-70">{data[key].summary.people}</span>
                        </button>
                    ))}
                </div>
            </CardHeader>
            <CardContent className="flex flex-col gap-6">
                {summary.people === 0 ? (
                    <p className="py-8 text-center text-sm text-muted-foreground">{paid ? 'Nobody paid for the first time in this period.' : 'No trials started in this period.'}</p>
                ) : (
                    <>
                        <div className="grid grid-cols-2 gap-px overflow-hidden rounded-lg border bg-border @xl/main:grid-cols-3 @5xl/main:grid-cols-6">
                            {stats.map((stat) => (
                                <div key={stat.label} className="flex flex-col gap-0.5 bg-card px-3 py-2.5">
                                    <span className="text-[11px] text-muted-foreground">{stat.label}</span>
                                    <span className="text-lg font-semibold tabular-nums">
                                        {stat.value}
                                        {stat.note && <span className="ml-1.5 text-xs font-normal text-muted-foreground">{stat.note}</span>}
                                    </span>
                                </div>
                            ))}
                        </div>

                        <div className="grid grid-cols-1 gap-x-8 gap-y-6 @xl/main:grid-cols-2 @5xl/main:grid-cols-3 @7xl/main:grid-cols-4">
                            {lists.map((list) => (
                                <RankedList key={list.title} {...list} total={summary.people} />
                            ))}
                        </div>

                        <People people={segment.people} paid={paid} total={summary.people} usersUrl={usersUrl} />

                        {summary.linked < summary.people && (
                            <p className="text-[11px] text-muted-foreground">
                                {summary.people - summary.linked} of {summary.people} could not be matched to an account, so only their store country, platform and plan are known.
                            </p>
                        )}
                    </>
                )}
            </CardContent>
        </Card>
    );
}

function RankedList({ title, hint, rows, label, total }: { title: string; hint?: string; rows: Row[]; label: (key: string | null) => string; total: number }) {
    const known = rows.filter((row) => row.key !== null);
    const unknown = rows.find((row) => row.key === null);
    const rest = known.slice(LIMIT).reduce((sum, row) => sum + row.count, 0);
    const list = [
        ...known.slice(0, LIMIT).map((row) => ({ id: row.key as string, name: label(row.key), count: row.count, muted: false })),
        ...(rest > 0 ? [{ id: '__other', name: `Other (${known.length - LIMIT})`, count: rest, muted: true }] : []),
        ...(unknown ? [{ id: '__unknown', name: label(null), count: unknown.count, muted: true }] : []),
    ];

    return (
        <div className="flex min-w-0 flex-col gap-2">
            <p className="text-xs font-medium">
                {title}
                {hint && <span className="ml-1 font-normal text-muted-foreground">· {hint}</span>}
            </p>
            {list.map((row) => (
                <div key={row.id} className="flex flex-col gap-1">
                    <div className="flex items-baseline justify-between gap-3 text-sm">
                        <span className={cn('min-w-0 truncate', row.muted ? 'text-muted-foreground' : 'font-medium')} title={row.name}>
                            {row.name}
                        </span>
                        <span className="shrink-0 tabular-nums">
                            <span className="font-medium">{formatNumber(row.count)}</span>
                            <span className="ml-1.5 inline-block w-9 text-right text-xs text-muted-foreground">{formatPercent(share(row.count, total), 0)}</span>
                        </span>
                    </div>
                    <div className="h-1.5 rounded-full bg-muted">
                        <div
                            className={cn('h-full rounded-full', row.muted ? 'bg-muted-foreground/35' : 'bg-viz-violet')}
                            style={{ width: `${Math.max(1.5, share(row.count, total))}%` }}
                        />
                    </div>
                </div>
            ))}
        </div>
    );
}

function People({ people, paid, total, usersUrl }: { people: Customer[]; paid: boolean; total: number; usersUrl: string }) {
    return (
        <div className="flex flex-col">
            <p className="pb-2 text-xs font-medium">
                {paid ? 'Each payer' : 'Each trial'}
                <span className="ml-1 font-normal text-muted-foreground">· newest first{total > people.length ? `, ${people.length} of ${total}` : ''}</span>
            </p>
            <div className="flex flex-col divide-y divide-border/60 border-y border-border/60">
                {people.map((person) => {
                    const chips = [
                        person.role,
                        person.useCase,
                        person.heardFrom && `heard: ${person.heardFrom}`,
                        person.paywall && `from: ${PAYWALL_LABEL[person.paywall] ?? person.paywall}`,
                        person.language && languageName(person.language),
                        person.brailleLanguage && `reads ${brailleLanguageName(person.brailleLanguage)}`,
                    ].filter((chip): chip is string => Boolean(chip));
                    const who = person.email ?? person.name ?? (person.userId ? `#${person.userId}` : 'No account found');

                    return (
                        <div key={`${person.key}-${person.at}`} className="flex flex-col gap-1.5 py-2.5 @3xl/main:flex-row @3xl/main:items-center @3xl/main:gap-4">
                            <div className="flex min-w-0 items-center gap-2.5 @3xl/main:w-64 @3xl/main:shrink-0">
                                <span className={cn('size-2 shrink-0 rounded-full', person.platform === 'ios' ? 'bg-viz-ios' : 'bg-viz-android')} />
                                <span className="w-5 shrink-0 text-base leading-none">{person.country ? countryFlag(person.country) : '·'}</span>
                                <div className="min-w-0">
                                    <p className="truncate text-sm font-medium">
                                        {person.plan ?? person.product ?? '—'}
                                        {person.price !== null && <span className="ml-1.5 font-normal tabular-nums">{formatMoney(person.price)}</span>}
                                        {person.converted !== null && (
                                            <Badge variant="outline" className={cn('ml-1.5 h-5 px-1.5 text-[10px]', person.converted && 'border-trend-up/40 text-trend-up')}>
                                                {person.converted ? 'paid' : 'not paid'}
                                            </Badge>
                                        )}
                                    </p>
                                    {person.userId ? (
                                        <NewTabLink href={`${usersUrl}?search=${person.userId}`} icon={false} className="block truncate text-xs text-muted-foreground">
                                            {who}
                                        </NewTabLink>
                                    ) : (
                                        <p className="truncate text-xs text-muted-foreground">{who}</p>
                                    )}
                                </div>
                            </div>
                            <div className="flex min-w-0 flex-1 flex-wrap gap-1 pl-[2.375rem] @3xl/main:pl-0">
                                {chips.length === 0 ? (
                                    <span className="text-xs text-muted-foreground">Nothing answered</span>
                                ) : (
                                    chips.map((chip) => (
                                        <span key={chip} className="max-w-full truncate rounded-md bg-muted px-1.5 py-0.5 text-[11px]">
                                            {chip}
                                        </span>
                                    ))
                                )}
                            </div>
                            <div className="flex shrink-0 items-center gap-4 pl-[2.375rem] text-xs text-muted-foreground tabular-nums @3xl/main:pl-0">
                                <span title="From first app open to the trial or purchase">{days(person.daysToBuy)} to buy</span>
                                <span title="Scans before buying / since">
                                    {person.scansBefore ?? '—'} / {person.scansAfter ?? '—'} scans
                                </span>
                                <span className="w-12 text-right">{shortDate(person.at)}</span>
                            </div>
                        </div>
                    );
                })}
            </div>
        </div>
    );
}

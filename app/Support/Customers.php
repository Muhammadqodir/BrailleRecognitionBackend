<?php

namespace App\Support;

use App\Models\Subscription;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * A portrait of the people who paid (or started a trial) in a period: where
 * they are, what they told us in onboarding, how they heard about the app,
 * which paywall they bought from, and how they used the app before and after.
 *
 * A purchase reaches an account through the RevenueCat event's user, and the
 * account reaches its analytics through the install ID (events are sent
 * before sign-in, so analytics_events.user_id is empty).
 */
class Customers
{
    /** Events that say when and where someone decided to buy. */
    private const COMMIT_EVENTS = ['trial_started', 'purchase_completed'];

    private const PEOPLE_LIMIT = 100;

    /**
     * @param  Collection<int, array<string, mixed>>  $purchases  rows from Purchases::between() covering the period
     * @return array{paid: array<string, mixed>, trial: array<string, mixed>}
     */
    public static function portrait(Collection $purchases, Period $period): array
    {
        $inPeriod = Purchases::in($purchases, $period);

        // Rows are in time order, so the first per person is their first in the period.
        $payers = $inPeriod->where('firstPayment', true)->groupBy('user')->map(fn (Collection $rows) => $rows->first())->values();
        $trials = $inPeriod->where('trial', true)->groupBy('user')->map(fn (Collection $rows) => $rows->first())->values();

        // A trial from this period may have converted after it ended.
        $converted = $trials->isEmpty()
            ? collect()
            : Purchases::between($period->from, now())->where('firstPayment', true)->pluck('user')->unique()->flip();

        return [
            'paid' => self::segment($payers, 'paid', $converted),
            'trial' => self::segment($trials, 'trial', $converted),
        ];
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $rows  one purchase row per person
     * @param  Collection<string, int>  $converted  RevenueCat users who have paid
     * @return array<string, mixed>
     */
    private static function segment(Collection $rows, string $kind, Collection $converted): array
    {
        $people = self::people($rows, $kind, $converted);

        $breakdown = fn (string $field) => $people
            ->countBy(fn (array $person) => $person[$field] ?? '')
            ->map(fn (int $count, string|int $key) => ['key' => $key === '' ? null : (string) $key, 'count' => $count])
            // Biggest first, ties by name; unknowns last, whatever their size.
            ->sortBy([
                fn (array $a, array $b) => ($a['key'] === null) <=> ($b['key'] === null),
                fn (array $a, array $b) => $b['count'] <=> $a['count'],
                fn (array $a, array $b) => strcmp((string) $a['key'], (string) $b['key']),
            ])
            ->values()
            ->all();

        return [
            'summary' => [
                'people' => $people->count(),
                'revenue' => round((float) $people->sum('price'), 2),
                'medianDaysToBuy' => self::median($people->pluck('daysToBuy')),
                'medianScansBefore' => self::median($people->pluck('scansBefore')),
                'medianScansAfter' => self::median($people->pluck('scansAfter')),
                'signedIn' => $people->filter(fn (array $person) => !in_array($person['account'], [null, 'anonymous'], true))->count(),
                'converted' => $kind === 'trial' ? $people->where('converted', true)->count() : null,
                'linked' => $people->whereNotNull('userId')->count(),
            ],
            'by' => [
                'country' => $breakdown('country'),
                'platform' => $breakdown('platform'),
                'plan' => $breakdown('plan'),
                'path' => $breakdown('path'),
                'role' => $breakdown('role'),
                'useCase' => $breakdown('useCase'),
                'heardFrom' => $breakdown('heardFrom'),
                'paywall' => $breakdown('paywall'),
                'language' => $breakdown('language'),
                'brailleLanguage' => $breakdown('brailleLanguage'),
                'account' => $breakdown('account'),
            ],
            'people' => $people->sortByDesc('at')->take(self::PEOPLE_LIMIT)->values()->all(),
        ];
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private static function people(Collection $rows, string $kind, Collection $converted): Collection
    {
        if ($rows->isEmpty()) {
            return collect();
        }

        // The webhook links most events to an account; for the rest, try the RevenueCat ID.
        $byRcId = User::query()
            ->whereIn('rc_user_id', $rows->whereNull('userId')->pluck('user')->filter()->values())
            ->pluck('id', 'rc_user_id');
        $userIds = $rows->map(fn (array $row) => $row['userId'] ?? $byRcId[$row['user']] ?? null);

        $users = User::query()
            ->whereIn('id', $userIds->filter()->unique()->values())
            ->get(['id', 'install_id', 'name', 'email', 'auth_provider', 'role', 'use_case', 'created_at'])
            ->keyBy('id');
        $installs = $users->pluck('install_id')->filter()->unique()->values();

        $events = $installs->isEmpty() ? collect() : DB::table('analytics_events')
            ->whereIn('install_id', $installs)
            ->whereIn('name', ['app_opened', 'onboarding_answered', ...self::COMMIT_EVENTS])
            ->orderBy('id')
            ->get(['install_id', 'name', 'props', 'locale', 'app_version', 'created_at'])
            ->groupBy('install_id');

        $subscriptions = Subscription::query()
            ->whereIn('user_id', $users->keys())
            ->get(['user_id', 'status', 'will_renew', 'expires_at'])
            ->keyBy('user_id');

        $scans = DB::table('translations')
            ->whereIn('user_id', $users->keys())
            ->orderBy('created_at')
            ->get(['user_id', 'lang', 'created_at'])
            ->groupBy('user_id');

        return $rows->values()->map(function (array $row, int $index) use ($kind, $converted, $userIds, $users, $events, $subscriptions, $scans) {
            $userId = $userIds[$index];
            $user = $userId !== null ? $users->get($userId) : null;
            $own = $user?->install_id ? collect($events->get($user->install_id, [])) : collect();

            $opens = $own->where('name', 'app_opened');
            $installedAt = $opens->first()?->created_at ?? $user?->created_at;
            $locale = $opens->first()?->locale ?? $own->whereNotNull('locale')->first()?->locale;

            // When and where they said yes: the app's own trial/purchase event,
            // else the store's (a trial conversion's store event is days later).
            $commit = $own->first(fn ($event) => in_array($event->name, self::COMMIT_EVENTS, true));
            $boughtAt = Carbon::parse($commit->created_at ?? $row['at']);

            $userScans = collect($scans->get($userId, []));
            $before = $userScans->filter(fn ($scan) => Carbon::parse($scan->created_at)->lt($boughtAt));
            $subscription = $userId !== null ? $subscriptions->get($userId) : null;

            return [
                'key' => $row['user'],
                'userId' => $userId,
                'name' => $user?->name,
                'email' => $user?->email,
                'at' => Carbon::parse($row['at'])->toIso8601String(),
                'platform' => $row['platform'],
                'country' => $row['country'] !== '' ? $row['country'] : Country::fromLocale($locale),
                'plan' => self::plan($row['product']),
                'product' => $row['product'],
                'price' => $kind === 'paid' ? round((float) $row['revenue'], 2) : null,
                'path' => match (true) {
                    $kind === 'trial' => null,
                    $row['type'] === 'RENEWAL' => 'After a free trial',
                    default => 'Paid straight away',
                },
                'converted' => $kind === 'trial' ? $converted->has($row['user']) : null,
                'status' => $subscription?->status,
                'willRenew' => $subscription?->will_renew,
                'role' => $user?->role ?: self::answer($own, 'role'),
                'useCase' => $user?->use_case ?: self::answer($own, 'use_case'),
                'heardFrom' => self::answer($own, 'heard_from'),
                'paywall' => $commit ? (json_decode((string) $commit->props, true)['placement'] ?? null) : null,
                'language' => self::language($locale),
                'account' => $user?->auth_provider ?: ($user ? 'anonymous' : null),
                'appVersion' => $commit->app_version ?? $own->last()?->app_version,
                'installedAt' => $installedAt ? Carbon::parse($installedAt)->toIso8601String() : null,
                'daysToBuy' => $installedAt ? round(max(0, Carbon::parse($installedAt)->diffInMinutes($boughtAt)) / 1440, 1) : null,
                'scansBefore' => $user ? $before->count() : null,
                'scansAfter' => $user ? $userScans->count() - $before->count() : null,
                'brailleLanguage' => $userScans->countBy('lang')->sortDesc()->keys()->first(),
            ];
        });
    }

    /** The last answer to an onboarding question; changing your mind counts once. */
    private static function answer(Collection $events, string $question): ?string
    {
        $answer = $events
            ->where('name', 'onboarding_answered')
            ->map(fn ($event) => json_decode((string) $event->props, true) ?: [])
            ->last(fn (array $props) => ($props['question'] ?? null) === $question)['answer'] ?? null;

        return is_string($answer) && $answer !== '' ? $answer : null;
    }

    private static function plan(?string $product): ?string
    {
        $product = strtolower((string) $product);

        return match (true) {
            $product === '' => null,
            str_contains($product, 'lifetime') => 'Lifetime',
            str_contains($product, 'year') || str_contains($product, 'annual') => 'Yearly',
            str_contains($product, 'month') => 'Monthly',
            str_contains($product, 'week') => 'Weekly',
            default => $product,
        };
    }

    private static function language(?string $locale): ?string
    {
        $code = strtolower((string) preg_replace('/[-_].*$/', '', (string) $locale));

        return $code !== '' ? $code : null;
    }

    private static function median(Collection $values): ?float
    {
        $sorted = $values->filter(fn ($value) => $value !== null)->sort()->values();
        $count = $sorted->count();

        if ($count === 0) {
            return null;
        }

        $middle = intdiv($count, 2);

        return round($count % 2 ? (float) $sorted[$middle] : ($sorted[$middle - 1] + $sorted[$middle]) / 2, 1);
    }
}

<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * What happens on the paywall, per platform: who saw it, who tapped the
 * button, and how the store sheet ended for them. Everything is counted in
 * installs, not events, from the app's own analytics:
 *
 *   paywall_viewed → paywall_cta_tapped (= purchase_started) →
 *   trial_started | purchase_completed | purchase_cancelled | purchase_failed
 *
 * An install that tapped and later started a trial counts as a trial even if
 * it cancelled a sheet first; one with no outcome at all closed the app (or
 * the store never answered) while the sheet was up.
 */
class PaywallFunnel
{
    private const PLATFORMS = ['ios', 'android'];

    private const NAMES = ['paywall_viewed', 'paywall_plans_retried', 'paywall_cta_tapped', 'trial_started', 'purchase_completed', 'purchase_cancelled', 'purchase_failed'];

    /** Outcome per install, best first. */
    private const OUTCOMES = ['trial' => 'trial_started', 'bought' => 'purchase_completed', 'failed' => 'purchase_failed', 'cancelled' => 'purchase_cancelled'];

    /** @return list<array<string, mixed>> */
    public static function between(Period $period): array
    {
        $installs = [];

        DB::table('analytics_events')
            ->whereBetween('created_at', $period->range())
            ->whereIn('name', self::NAMES)
            ->whereIn('platform', self::PLATFORMS)
            ->select(['id', 'install_id', 'platform', 'name', 'props', 'app_version'])
            ->lazyById(2000, 'id')
            ->each(function ($row) use (&$installs) {
                $props = json_decode((string) $row->props, true) ?: [];
                $key = $row->platform.'|'.$row->install_id;
                $one = $installs[$key] ??= [
                    'platform' => $row->platform, 'viewed' => [], 'error' => null, 'version' => null,
                    'tap' => null, 'events' => [], 'started' => null, 'message' => null, 'reason' => null,
                ];

                $placement = is_string($props['placement'] ?? null) ? $props['placement'] : null;

                switch ($row->name) {
                    case 'paywall_viewed':
                        $one['viewed'][$placement ?? ''] = true;
                        $one['version'] ??= $row->app_version;
                        // Errored only if no view ever loaded the plans.
                        $failed = ($props['has_error'] ?? false) === true;
                        $one['error'] = $one['error'] === false ? false : $failed;
                        if ($failed) {
                            $one['reason'] = self::reason($props);
                        }
                        break;
                    case 'paywall_plans_retried':
                        // "Try again" that worked: the plans did load.
                        if (($props['plans_loaded'] ?? false) === true) {
                            $one['error'] = false;
                        } else {
                            $one['reason'] = self::reason($props);
                        }
                        break;
                    case 'paywall_cta_tapped':
                        $one['tap'] = $props;
                        break;
                    case 'trial_started':
                    case 'purchase_completed':
                        $one['started'] ??= $props;
                        $one['events'][$row->name] = true;
                        break;
                    case 'purchase_failed':
                        // 4.8+ logs the store's code; older apps only the translated message.
                        $one['message'] = is_string($props['error_code'] ?? null)
                            ? self::reason($props)
                            : (is_string($props['message'] ?? null) ? $props['message'] : null);
                        $one['events'][$row->name] = true;
                        break;
                    default:
                        $one['events'][$row->name] = true;
                }

                $installs[$key] = $one;
            });

        return array_map(fn (string $platform) => self::platform($platform, array_filter($installs, fn ($one) => $one['platform'] === $platform)), self::PLATFORMS);
    }

    /** @param array<string, array<string, mixed>> $installs */
    private static function platform(string $platform, array $installs): array
    {
        $viewed = array_filter($installs, fn ($one) => $one['viewed'] !== []);
        $tapped = array_filter($installs, fn ($one) => $one['tap'] !== null);

        $outcomes = array_fill_keys([...array_keys(self::OUTCOMES), 'none'], 0);
        $eligibility = $trialShown = $messages = [];
        $placements = $currencies = $versions = [];

        $row = fn () => ['viewed' => 0, 'tapped' => 0, 'started' => 0];

        foreach ($viewed as $one) {
            foreach (array_keys($one['viewed']) as $placement) {
                $placements[$placement] ??= $row();
                $placements[$placement]['viewed']++;
            }
            $version = (string) ($one['version'] ?? '');
            $versions[$version] ??= $row();
            $versions[$version]['viewed']++;
            if ($one['tap'] !== null) {
                $versions[$version]['tapped']++;
            }
            if ($one['started'] !== null) {
                $versions[$version]['started']++;
            }
        }

        foreach ($tapped as $one) {
            $tap = $one['tap'];
            $outcome = 'none';
            foreach (self::OUTCOMES as $key => $event) {
                if (isset($one['events'][$event])) {
                    $outcome = $key;
                    break;
                }
            }
            $outcomes[$outcome]++;

            $eligibility[(string) ($tap['intro_eligibility'] ?? '')] = ($eligibility[(string) ($tap['intro_eligibility'] ?? '')] ?? 0) + 1;
            $days = $tap['trial_days'] ?? null;
            $shown = $days === null ? '' : ((int) $days > 0 ? 'shown' : 'not_shown');
            $trialShown[$shown] = ($trialShown[$shown] ?? 0) + 1;

            if ($outcome === 'failed') {
                $message = mb_strimwidth((string) ($one['message'] ?? ''), 0, 90, '…');
                $messages[$message] = ($messages[$message] ?? 0) + 1;
            }

            $placement = is_string($tap['placement'] ?? null) ? $tap['placement'] : '';
            $placements[$placement] ??= $row();
            $placements[$placement]['tapped']++;

            $currency = is_string($tap['currency'] ?? null) ? $tap['currency'] : '';
            $currencies[$currency] ??= $row();
            $currencies[$currency]['tapped']++;
            if (in_array($outcome, ['trial', 'bought'], true)) {
                $placements[$placement]['started']++;
                $currencies[$currency]['started']++;
            }
        }

        return [
            'platform' => $platform,
            'viewed' => count($viewed),
            'loadErrors' => count(array_filter($viewed, fn ($one) => $one['error'] === true)),
            'tapped' => count($tapped),
            'outcomes' => collect($outcomes)->map(fn (int $count, string $key) => ['key' => $key, 'count' => $count])->values()->all(),
            'trialShown' => self::ranked($trialShown),
            'eligibility' => self::ranked($eligibility),
            'failures' => array_slice(self::ranked($messages), 0, 6),
            'loadReasons' => array_slice(self::ranked(array_count_values(array_map(
                fn ($one) => (string) ($one['reason'] ?? ''),
                array_filter($viewed, fn ($one) => $one['error'] === true),
            ))), 0, 6),
            'placements' => self::table($placements, 'viewed', 8),
            'currencies' => self::table($currencies, 'tapped', 10),
            'versions' => self::table($versions, 'viewed', 6),
        ];
    }

    /** Why the plans did not load, as the app logged it (4.8+): code and the store's words. */
    private static function reason(array $props): string
    {
        $code = is_string($props['error_code'] ?? null) ? $props['error_code'] : '';
        $detail = is_string($props['error_detail'] ?? null) ? $props['error_detail'] : '';

        return mb_strimwidth(trim($code.($detail !== '' ? ' — '.$detail : '')), 0, 110, '…');
    }

    /** @return list<array{key: string|null, count: int}> */
    private static function ranked(array $counts): array
    {
        // Most first; ties by name, with the unknown row last.
        uksort($counts, fn ($a, $b) => [$counts[$b], (string) $a === '' ? 1 : 0, (string) $a] <=> [$counts[$a], (string) $b === '' ? 1 : 0, (string) $b]);

        return collect($counts)->map(fn (int $count, $key) => ['key' => $key === '' ? null : (string) $key, 'count' => $count])->values()->all();
    }

    /** @return list<array{key: string|null, viewed: int, tapped: int, started: int}> */
    private static function table(array $rows, string $by, int $limit): array
    {
        uasort($rows, fn ($a, $b) => $b[$by] <=> $a[$by]);

        return collect(array_slice($rows, 0, $limit, true))
            ->map(fn (array $row, $key) => ['key' => $key === '' ? null : (string) $key, ...$row])
            ->values()->all();
    }
}

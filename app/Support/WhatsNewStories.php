<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * The "What's new" stories the app shows once after an update to people who
 * had it before: how many saw them, how far they got, and how they left.
 * Counted in installs, per release of the stories (`id`), from the app's own
 * events:
 *
 *   whats_new_shown   {id, stories}
 *   whats_new_closed  {id, how, story, seen}   how: rate, later, close, swipe, back
 *   rate_app_opened   {source: whats_new}       the store page it opened
 *
 * An install that was shown the stories but never sent a close closed the app
 * while they were up (or the event has not arrived yet).
 */
class WhatsNewStories
{
    private const NAMES = ['whats_new_shown', 'whats_new_closed', 'rate_app_opened'];

    private const PLATFORMS = ['ios', 'android'];

    /** Ways out, in the order the card lists them. */
    private const HOW = ['rate', 'later', 'close', 'swipe', 'back'];

    /** Story titles per release, for the reach bars; others show "Story N". */
    private const TITLES = [
        '2026-12-documents' => ['A big update is here', 'Scan whole documents', 'Share as a PDF', 'Crop and straighten', 'Change a braille cell', 'Your review helps (rating ask)'],
    ];

    /** @return list<array<string, mixed>> newest release first */
    public static function between(Period $period): array
    {
        $installs = [];

        DB::table('analytics_events')
            ->whereBetween('created_at', $period->range())
            ->whereIn('name', self::NAMES)
            ->select(['id', 'install_id', 'platform', 'name', 'props', 'created_at'])
            ->lazyById(2000, 'id')
            ->each(function ($row) use (&$installs) {
                $props = json_decode((string) $row->props, true) ?: [];
                if ($row->name === 'rate_app_opened' && ($props['source'] ?? null) !== 'whats_new') {
                    return;
                }
                $key = $row->platform.'|'.$row->install_id;
                $one = $installs[$key] ??= ['platform' => $row->platform, 'releases' => [], 'store' => false];

                if ($row->name === 'rate_app_opened') {
                    $one['store'] = true;
                    $installs[$key] = $one;

                    return;
                }

                $id = is_string($props['id'] ?? null) ? $props['id'] : '';
                $release = $one['releases'][$id] ??= ['shown' => false, 'stories' => null, 'how' => null, 'story' => null, 'seen' => 0, 'at' => null];

                if ($row->name === 'whats_new_shown') {
                    $release['shown'] = true;
                    $release['stories'] = is_numeric($props['stories'] ?? null) ? (int) $props['stories'] : $release['stories'];
                } else {
                    // The first close is how they left; a later one would be a
                    // retried send of the same.
                    $release['how'] ??= is_string($props['how'] ?? null) ? $props['how'] : '';
                    $release['story'] ??= is_string($props['story'] ?? null) ? $props['story'] : null;
                    $release['seen'] = max($release['seen'], is_numeric($props['seen'] ?? null) ? (int) $props['seen'] : 0);
                }
                $release['at'] = max((string) $release['at'], (string) $row->created_at);

                $one['releases'][$id] = $release;
                $installs[$key] = $one;
            });

        $byRelease = [];
        foreach ($installs as $one) {
            foreach ($one['releases'] as $id => $release) {
                $byRelease[$id][] = ['platform' => $one['platform'], 'store' => $one['store'], ...$release];
            }
        }

        $releases = [];
        foreach ($byRelease as $id => $rows) {
            $releases[] = self::release((string) $id, $rows);
        }
        usort($releases, fn (array $a, array $b) => strcmp((string) $b['lastSeenAt'], (string) $a['lastSeenAt']));

        return $releases;
    }

    /** @param list<array<string, mixed>> $rows one per install */
    private static function release(string $id, array $rows): array
    {
        // A close without a shown (sent before the period began) still counts
        // as someone who saw them.
        $total = max(1, max(array_map(fn ($row) => (int) ($row['stories'] ?? 0), $rows)), max(array_map(fn ($row) => (int) $row['seen'], $rows)));
        $titles = self::TITLES[$id] ?? [];

        $reached = array_fill(0, $total, 0);
        $how = array_fill_keys([...self::HOW, 'other', 'none'], 0);
        $leftAt = [];
        $platforms = array_fill_keys(self::PLATFORMS, 0);
        $store = 0;

        foreach ($rows as $row) {
            $seen = max(1, (int) $row['seen']);
            for ($i = 0; $i < min($seen, $total); $i++) {
                $reached[$i]++;
            }

            $way = $row['how'];
            if ($way === null) {
                $how['none']++;
            } else {
                $how[in_array($way, self::HOW, true) ? $way : 'other']++;
            }
            // Where those who gave up before the end let go.
            if (in_array($way, ['close', 'swipe', 'back'], true)) {
                $story = (string) ($row['story'] ?? '');
                $leftAt[$story] = ($leftAt[$story] ?? 0) + 1;
            }

            if (isset($platforms[$row['platform']])) {
                $platforms[$row['platform']]++;
            }
            if ($row['store']) {
                $store++;
            }
        }

        arsort($leftAt);

        return [
            'id' => $id,
            'lastSeenAt' => max(array_map(fn ($row) => (string) $row['at'], $rows)),
            'shown' => count($rows),
            'platforms' => array_map(fn (string $p) => ['key' => $p, 'count' => $platforms[$p]], self::PLATFORMS),
            'reached' => array_map(fn (int $i) => ['key' => $titles[$i] ?? 'Story '.($i + 1), 'count' => $reached[$i]], array_keys($reached)),
            'how' => array_values(array_filter(
                array_map(fn (string $k) => ['key' => $k, 'count' => $how[$k]], array_keys($how)),
                fn (array $r) => $r['count'] > 0 || in_array($r['key'], self::HOW, true),
            )),
            'rated' => $how['rate'],
            'storeOpened' => $store,
            'leftAt' => array_map(fn ($k, $v) => ['key' => $k === '' ? null : (string) $k, 'count' => $v], array_keys($leftAt), $leftAt),
        ];
    }
}

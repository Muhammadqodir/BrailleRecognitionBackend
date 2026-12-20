<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * How the app sends people to Brailloo, our learn-braille app: the home card
 * (shown once someone has a scan, closed for good with its ✕) and the card in
 * Profile, both opening Brailloo's store page. The app shows both only to
 * people who use English or Spanish (app, phone or braille they read). From the app's own events,
 * from 4.9.1:
 *
 *   brailloo_offered    {placement: home}           the home card shown
 *   brailloo_dismissed  {placement: home}           closed with ✕
 *   brailloo_opened     {placement: home|profile}   its store page opened
 *
 * Taps are every tap; people are installs. Whether a tap became an install
 * shows in Brailloo's own store consoles (Play links carry
 * utm_source=braille_scanner).
 */
class BraillooPromo
{
    private const NAMES = ['brailloo_offered', 'brailloo_dismissed', 'brailloo_opened'];

    private const PLACEMENTS = ['home', 'profile'];

    private const PLATFORMS = ['ios', 'android'];

    /** @return array<string, mixed> */
    public static function between(Period $period): array
    {
        $placements = [];
        foreach (self::PLACEMENTS as $p) {
            $placements[$p] = ['offered' => [], 'dismissed' => [], 'taps' => 0, 'tappers' => []];
        }
        $platforms = array_fill_keys(self::PLATFORMS, 0);
        $days = [];
        $tappers = [];

        DB::table('analytics_events')
            ->whereBetween('created_at', $period->range())
            ->whereIn('name', self::NAMES)
            ->select(['id', 'install_id', 'platform', 'name', 'props', 'created_at'])
            ->lazyById(2000, 'id')
            ->each(function ($row) use ($period, &$placements, &$platforms, &$days, &$tappers) {
                $props = json_decode((string) $row->props, true) ?: [];
                $where = is_string($props['placement'] ?? null) ? $props['placement'] : '';
                if (! isset($placements[$where])) {
                    return;
                }
                $install = $row->platform.'|'.$row->install_id;

                switch ($row->name) {
                    case 'brailloo_offered':
                        $placements[$where]['offered'][$install] = true;
                        break;
                    case 'brailloo_dismissed':
                        $placements[$where]['dismissed'][$install] = true;
                        break;
                    default:
                        $placements[$where]['taps']++;
                        $placements[$where]['tappers'][$install] = true;
                        $tappers[$install] = true;
                        if (isset($platforms[$row->platform])) {
                            $platforms[$row->platform]++;
                        }
                        $bucket = $period->bucketOf(substr((string) $row->created_at, 0, 10));
                        $days[$bucket] = ($days[$bucket] ?? 0) + 1;
                }
            });

        return [
            'taps' => array_sum(array_column($placements, 'taps')),
            'people' => count($tappers),
            'placements' => array_map(fn (string $p) => [
                'key' => $p,
                // Profile's card is always there; only the home card is
                // counted as shown.
                'offered' => $p === 'home' ? count($placements[$p]['offered']) : null,
                'dismissed' => $p === 'home' ? count($placements[$p]['dismissed']) : null,
                'taps' => $placements[$p]['taps'],
                'people' => count($placements[$p]['tappers']),
            ], self::PLACEMENTS),
            'platforms' => array_map(fn (string $p) => ['key' => $p, 'count' => $platforms[$p]], self::PLATFORMS),
            // Every day (or week, for long periods) of the period, quiet ones too.
            'bucket' => $period->bucket(),
            'days' => array_map(fn (string $d) => ['date' => $d, 'count' => $days[$d] ?? 0], $period->buckets()),
        ];
    }
}

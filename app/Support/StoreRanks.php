<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Where the app shows up in App Store and Google Play search, per keyword,
 * from the daily checks in `store_ranks` (tools/rank-tracker/ranks.py runs
 * them from a US server).
 *
 * For the period picked: the latest position, the first one in the period
 * (for the change), the day-by-day line, and who holds #1 now. Lower is
 * better; null means we were not in the results the checker read.
 */
class StoreRanks
{
    private const STORES = ['app_store', 'google_play'];

    /** @return array<string, mixed> */
    public static function between(Period $period): array
    {
        $rows = DB::table('store_ranks')
            ->whereBetween('date', [$period->from->toDateString(), $period->to->toDateString()])
            ->orderBy('date')
            ->get(['date', 'store', 'country', 'keyword', 'rank', 'top']);

        // The newest check overall, even if it is before the period, so the
        // card can say when the checker last ran.
        $lastCheck = DB::table('store_ranks')->max('checked_at');

        $countries = [];
        $byKey = [];
        foreach ($rows as $row) {
            $countries[$row->country] = true;
            $key = $row->country."\0".$row->keyword;
            $byKey[$key]['country'] = $row->country;
            $byKey[$key]['keyword'] = $row->keyword;
            $byKey[$key][$row->store][] = $row;
        }

        $keywords = [];
        foreach ($byKey as $entry) {
            $out = ['country' => $entry['country'], 'keyword' => $entry['keyword']];
            foreach (self::STORES as $store) {
                $checks = $entry[$store] ?? [];
                if ($checks === []) {
                    $out[$store] = null;
                    continue;
                }
                $first = $checks[0];
                $last = $checks[count($checks) - 1];
                $top = json_decode($last->top ?? '[]', true) ?: [];
                $out[$store] = [
                    'rank' => $last->rank,
                    'date' => $last->date,
                    'firstRank' => $first->rank,
                    'firstDate' => $first->date,
                    'best' => collect($checks)->pluck('rank')->filter()->min(),
                    'series' => array_map(fn ($c) => ['date' => $c->date, 'rank' => $c->rank], $checks),
                    'leader' => $top[0]['name'] ?? ($top[0]['id'] ?? null),
                    'top' => array_slice($top, 0, 5),
                ];
            }
            $keywords[] = $out;
        }

        $order = ['us' => 0, 'gb' => 1, 'ca' => 2, 'au' => 3, 'in' => 4];
        $countryList = array_keys($countries);
        usort($countryList, fn ($a, $b) => ($order[$a] ?? 9) <=> ($order[$b] ?? 9) ?: strcmp($a, $b));

        return [
            'countries' => $countryList,
            'keywords' => $keywords,
            'lastCheck' => $lastCheck,
        ];
    }
}

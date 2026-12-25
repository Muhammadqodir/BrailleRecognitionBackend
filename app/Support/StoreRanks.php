<?php

namespace App\Support;

use App\Models\StoreRankKeyword;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Where the app shows up in App Store and Google Play search, per keyword,
 * from the daily checks in `store_ranks` (tools/rank-tracker/ranks.py runs
 * them from a US server).
 *
 * For the period picked: the latest position, the first one in the period
 * (for the change), the day-by-day line, and who holds #1 now. Lower is
 * better; null means we were not in the results the checker read.
 *
 * Only keywords on the list (`store_rank_keywords`, edited on the card) are
 * reported; a removed one keeps its history but leaves the table and average.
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

        $checks = $rows->groupBy(fn ($row) => self::key($row->country, $row->keyword));
        $tracked = StoreRankKeyword::query()->orderBy('id')->get();

        $keywords = $tracked->map(function (StoreRankKeyword $entry) use ($checks) {
            $own = $checks->get(self::key($entry->country, $entry->keyword), collect());
            $out = [
                'id' => $entry->id,
                'country' => $entry->country,
                'keyword' => $entry->keyword,
                'inAverage' => $entry->in_average,
                'since' => $entry->created_at->toDateString(),
            ];
            foreach (self::STORES as $store) {
                $out[$store] = self::position($own->where('store', $store)->values());
            }

            return $out;
        });

        return [
            'countries' => StoreRankKeyword::COUNTRIES,
            'keywords' => $keywords->all(),
            'averages' => $keywords->where('inAverage', true)->groupBy('country')->map(fn (Collection $list) => self::averages($list))->all(),
            'lastCheck' => $lastCheck,
        ];
    }

    private static function key(string $country, string $keyword): string
    {
        return $country."\0".$keyword;
    }

    /** @return array<string, mixed>|null */
    private static function position(Collection $checks): ?array
    {
        if ($checks->isEmpty()) {
            return null;
        }
        $first = $checks->first();
        $last = $checks->last();
        $top = json_decode($last->top ?? '[]', true) ?: [];

        return [
            'rank' => $last->rank,
            'date' => $last->date,
            'firstRank' => $first->rank,
            'firstDate' => $first->date,
            'best' => $checks->pluck('rank')->filter()->min(),
            'series' => $checks->map(fn ($c) => ['date' => $c->date, 'rank' => $c->rank])->all(),
            'leader' => $top[0]['name'] ?? ($top[0]['id'] ?? null),
            'top' => array_slice($top, 0, 5),
        ];
    }

    /**
     * The plain average position per day and store, over the keywords we were
     * found for, except those marked as only tracked. A keyword we are missing from has no position to average, so
     * `found` of `checked` goes with it. A keyword counts from the day it joined
     * the list, and a day that covers under half of the list (a half-failed
     * run) is left out: its average would be of a different set of searches.
     *
     * @return list<array<string, mixed>>
     */
    private static function averages(Collection $keywords): array
    {
        $days = [];
        foreach (self::STORES as $store) {
            $byDay = $keywords
                ->flatMap(fn ($entry) => array_filter($entry[$store]['series'] ?? [], fn ($point) => $point['date'] >= $entry['since']))
                ->groupBy('date');
            foreach ($byDay as $date => $day) {
                // Added on the day itself may mean after that day's check.
                $expected = $keywords->where('since', '<', $date)->count();
                if ($day->count() * 2 < $expected) {
                    continue;
                }
                $ranks = $day->pluck('rank')->filter();
                $days[$date]['date'] = $date;
                $days[$date][$store] = [
                    'average' => $ranks->isEmpty() ? null : round($ranks->avg(), 1),
                    'found' => $ranks->count(),
                    'checked' => $day->count(),
                ];
            }
        }
        ksort($days);

        return array_values(array_map(fn ($day) => $day + ['app_store' => null, 'google_play' => null], $days));
    }
}

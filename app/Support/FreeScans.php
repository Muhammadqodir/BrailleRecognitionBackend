<?php

namespace App\Support;

use Illuminate\Support\Carbon;

/**
 * How many photo translations anyone gets before the paywall, right now.
 *
 * Normally FREE_SCANS. Between FREE_SCANS_PROMO_FROM and _TO (ISO 8601 with
 * an offset) it is FREE_SCANS_PROMO instead, if that is higher: the store
 * event for World Braille Day promises extra free scans that week. The app
 * reads the limit and what is left from /api/subscription, so the window
 * opens and closes without a release. Scans used during the window still
 * count afterwards, so nobody gets "new" free scans when it closes.
 */
class FreeScans
{
    public static function limit(?Carbon $at = null): int
    {
        $base = (int) config('services.revenuecat.free_scans', 5);
        $promo = (array) config('services.revenuecat.free_scans_promo', []);
        $count = (int) ($promo['count'] ?? 0);
        $from = (string) ($promo['from'] ?? '');
        $to = (string) ($promo['to'] ?? '');

        if ($count <= $base || $from === '' || $to === '') {
            return $base;
        }

        $at ??= now();

        return $at->betweenIncluded(Carbon::parse($from), Carbon::parse($to)) ? $count : $base;
    }
}

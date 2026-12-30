<?php

namespace App\Support;

use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Limits and counts of the website's photo translator (config/web_scan.php).
 *
 * A reading takes its place before the photo is read and gives it back when
 * nothing came out, so uploads sent at the same moment cannot share the last
 * one. Only a clear reading counts.
 */
class WebScans
{
    /** A place still pending after this long belongs to a request that died. */
    private const PENDING_MINUTES = 3;

    private const LIMITS = ['per_visitor', 'visitor_days', 'per_ip', 'attempts', 'attempts_minutes', 'daily_total', 'flag_after'];

    /** The tool is switched on and fully set up; the page works either way. */
    public static function on(): bool
    {
        $c = config('web_scan');
        foreach (self::LIMITS as $key) {
            if ($c[$key] < 1) {
                return false;
            }
        }

        return $c['enabled'] && $c['service_url'] && $c['service_secret'] && $c['turnstile_site_key'] && $c['turnstile_secret'];
    }

    /** Counted readings, and those running now, since [from]. */
    private static function taken(Carbon $from): Builder
    {
        return DB::table('web_scans')->where('created_at', '>=', $from)->where(fn ($q) => $q
            ->where('status', 'ok')
            ->orWhere(fn ($q) => $q->where('status', 'pending')->where('created_at', '>=', now()->subMinutes(self::PENDING_MINUTES))));
    }

    private static function window(): Carbon
    {
        return now()->subDays(config('web_scan.visitor_days'));
    }

    public static function left(?string $visitor): int
    {
        $used = $visitor === null ? 0 : self::taken(self::window())->where('visitor', $visitor)->count();

        return max(0, config('web_scan.per_visitor') - $used);
    }

    /** Whether every reading is used and done, not only taken by one still running. */
    public static function usedUp(string $visitor): bool
    {
        return DB::table('web_scans')->where('visitor', $visitor)->where('status', 'ok')
            ->where('created_at', '>=', self::window())->count() >= config('web_scan.per_visitor');
    }

    /** The day this visitor's next reading comes back. */
    public static function backOn(string $visitor): Carbon
    {
        $oldest = self::taken(self::window())->where('visitor', $visitor)
            ->orderByDesc('created_at')->skip(config('web_scan.per_visitor') - 1)->value('created_at');

        return Carbon::parse($oldest ?? now())->addDays(config('web_scan.visitor_days'));
    }

    /**
     * Takes a place for one reading.
     *
     * @return array{?int, ?string} the place, or why there is none: limit, network or daily
     */
    public static function reserve(string $visitor, string $ip, string $locale): array
    {
        return Cache::lock('web-scan-reserve', 10)->block(5, function () use ($visitor, $ip, $locale) {
            $no = match (true) {
                self::left($visitor) < 1 => 'limit',
                self::taken(now()->subDay())->where('ip_hash', $ip)->count() >= config('web_scan.per_ip') => 'network',
                DB::table('web_scans')->where('created_at', '>=', today())->where('status', '!=', 'refused')->count() >= config('web_scan.daily_total') => 'daily',
                default => null,
            };
            if ($no !== null) {
                return [null, $no];
            }

            return [DB::table('web_scans')->insertGetId([
                'visitor' => $visitor, 'ip_hash' => $ip, 'status' => 'pending', 'locale' => $locale, 'created_at' => now(),
            ]), null];
        });
    }

    public static function finish(int $place, string $status, ?string $reason = null, ?string $lang = null, ?int $cells = null): void
    {
        DB::table('web_scans')->where('id', $place)->update(compact('status', 'reason', 'lang', 'cells'));
    }

    /** Notes a refusal, at most one a minute per address and reason, and flags an address that keeps at it. */
    public static function refused(string $ip, string $reason, string $locale): void
    {
        if (! Cache::add("web-scan-refused:{$ip}:{$reason}", 1, 60)) {
            return;
        }
        DB::table('web_scans')->insert(['ip_hash' => $ip, 'status' => 'refused', 'reason' => $reason, 'locale' => $locale, 'created_at' => now()]);

        $times = DB::table('web_scans')->where('ip_hash', $ip)->where('status', 'refused')->where('created_at', '>=', now()->subDay())->count();
        if ($times >= config('web_scan.flag_after') && Cache::add("web-scan-flagged:{$ip}", 1, 86400)) {
            Log::warning('Photo translator: one address keeps hitting the limits', ['ip_hash' => $ip, 'refusals_24h' => $times]);
        }
    }

    /** Adds one to a day's count: view, limit, or store with the prompt and store. */
    public static function count(string $name, string $detail = ''): void
    {
        DB::table('web_scan_stats')->upsert(
            [['day' => today()->toDateString(), 'name' => $name, 'detail' => $detail, 'count' => 1]],
            ['day', 'name', 'detail'],
            ['count' => DB::raw('count + 1')],
        );
        self::prune();
    }

    /** Once a day, with the day's first page view: drops tries past 90 days (or the visitor window), as the privacy policy says. */
    private static function prune(): void
    {
        if (Cache::add('web-scan-pruned:'.today()->toDateString(), 1, 86400)) {
            DB::table('web_scans')->where('created_at', '<', now()->subDays(max(90, config('web_scan.visitor_days') + 1)))->delete();
        }
    }

    public static function isBot(Request $request): bool
    {
        $ua = (string) $request->userAgent();

        return $ua === '' || preg_match('/bot|crawl|spider|slurp|preview|lighthouse|headless|curl|wget|python|facebookexternalhit/i', $ua) === 1;
    }

    /** @return array<string, mixed> the dashboard's card */
    public static function between(Period $period): array
    {
        $stats = DB::table('web_scan_stats')
            ->whereBetween('day', [$period->from->toDateString(), $period->to->toDateString()])
            ->selectRaw('name, detail, SUM(count) as n')->groupBy('name', 'detail')->get();
        $of = fn (string $name) => (int) $stats->where('name', $name)->sum('n');
        $rows = DB::table('web_scans')->whereBetween('created_at', $period->range())
            ->selectRaw('status, reason, COUNT(*) as n')->groupBy('status', 'reason')->get();
        $status = fn (string $s) => (int) $rows->where('status', $s)->sum('n');

        return [
            'on' => self::on(),
            'views' => $of('view'),
            'uploads' => (int) $rows->where('status', '!=', 'refused')->sum('n'),
            'read' => $status('ok'),
            'unclear' => $status('unclear'),
            'limit' => $of('limit'),
            'stores' => $of('store'),
            'reasons' => $rows->whereIn('status', ['failed', 'refused'])->whereNotNull('reason')->groupBy('reason')
                ->map(fn ($g, $reason) => ['key' => $reason, 'count' => (int) $g->sum('n')])->sortByDesc('count')->values()->all(),
            'prompts' => array_map(fn (string $prompt) => [
                'key' => $prompt,
                'ios' => (int) $stats->where('name', 'store')->where('detail', $prompt.':ios')->sum('n'),
                'android' => (int) $stats->where('name', 'store')->where('detail', $prompt.':android')->sum('n'),
            ], AppLink::PROMPTS),
            'flagged' => config('web_scan.flag_after') < 1 ? 0 : DB::table('web_scans')->whereBetween('created_at', $period->range())
                ->where('status', 'refused')->groupBy('ip_hash')->havingRaw('COUNT(*) >= ?', [config('web_scan.flag_after')])->select('ip_hash')->get()->count(),
        ];
    }
}

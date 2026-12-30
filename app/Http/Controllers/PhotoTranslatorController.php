<?php

namespace App\Http\Controllers;

use App\Models\Translation;
use App\Support\AppLink;
use App\Support\Site;
use App\Support\VisitorIp;
use App\Support\WebScans;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

/**
 * The website's photo translator: the page, and the calls it makes. The
 * photo goes from PHP's upload temp file (gone when the request ends) to the
 * recognition service on this machine. A photo that could be read is kept with
 * its reading (Translation::keepWebReading), for the dashboard and training, as
 * the privacy policy says; one that could not is kept nowhere.
 *
 * Answers say what was read, or one short reason why not. How sure the
 * reading was, by what, and how fast is never part of one.
 */
class PhotoTranslatorController extends Controller
{
    /** The visitor's own count: a random number, encrypted and out of scripts' reach like every cookie here. */
    private const COOKIE = 'photo_visitor';

    private const TOKEN_MINUTES = 5;

    /** How long a finished reading can be read again in another language. */
    private const AGAIN_HOURS = 6;

    /** Codes the reader knows, with the language to announce the text in. */
    public const LANGS = [
        'EN2' => 'en', 'EN' => 'en', 'ES' => 'es', 'FR' => 'fr', 'PT' => 'pt', 'DE' => 'de', 'IT' => 'it', 'NL' => 'nl', 'PL' => 'pl',
        'LV' => 'lv', 'GR' => 'el', 'RU' => 'ru', 'UZ' => 'uz-Cyrl', 'UZL' => 'uz-Latn', 'AR' => 'ar', 'ID' => 'id',
    ];

    /** What a page that no language clearly fits is read as: the site language's own braille. */
    private const FALLBACK = ['en' => 'EN2', 'es' => 'ES', 'fr' => 'FR', 'pt' => 'PT', 'de' => 'DE', 'it' => 'IT', 'pl' => 'PL', 'ru' => 'RU'];

    public function show(Request $request): View
    {
        $visitor = $this->visitor($request);
        $on = WebScans::on();
        $left = $on ? WebScans::left($visitor) : 0;
        if (! WebScans::isBot($request)) {
            WebScans::count('view');
        }

        return view('photo', [
            'on' => $on,
            'left' => $left,
            'backOn' => $on && $left === 0 && $visitor !== null ? $this->day($visitor) : null,
            'phone' => AppLink::store(null, (string) $request->userAgent()),
        ]);
    }

    /** One upload's token: for this visitor, once, for a few minutes. */
    public function token(Request $request): JsonResponse
    {
        if (! WebScans::on()) {
            return $this->no('off', 503);
        }
        $visitor = $this->visitor($request) ?? Str::random(40);

        return response()->json(['token' => Crypt::encryptString(json_encode(['v' => $visitor, 'n' => Str::random(24), 'e' => now()->addMinutes(self::TOKEN_MINUTES)->timestamp]))])
            ->cookie(self::COOKIE, $visitor, 60 * 24 * 400, '/', null, $request->isSecure() || app()->isProduction(), true, false, 'lax')
            ->header('Cache-Control', 'no-store');
    }

    public function read(Request $request): JsonResponse
    {
        $locale = array_key_exists((string) $request->input('locale'), Site::locales()) ? (string) $request->input('locale') : 'en';
        if (! WebScans::on()) {
            return $this->no('off', 503);
        }

        $ip = VisitorIp::hash($request);
        if (RateLimiter::hit('web-scan:'.$ip, config('web_scan.attempts_minutes') * 60) > config('web_scan.attempts')) {
            WebScans::refused($ip, 'attempts', $locale);

            return $this->no('attempts', 429);
        }

        $photo = $request->file('photo');
        if (! $photo instanceof UploadedFile || ! $photo->isValid()) {
            // PHP drops a file over its own limit, so that arrives as an invalid one.
            return $this->no($photo instanceof UploadedFile && $photo->getError() === UPLOAD_ERR_INI_SIZE ? 'size' : 'type', 422);
        }
        if ($photo->getSize() > config('web_scan.max_mb') * 1024 * 1024) {
            return $this->no('size', 422);
        }

        $visitor = $this->spend($request->input('token'), $this->visitor($request));
        if ($visitor === null) {
            return $this->no('expired', 419);
        }
        if (! $this->human($request)) {
            WebScans::refused($ip, 'check', $locale);

            return $this->no('check', 403);
        }

        [$place, $why] = WebScans::reserve($visitor, $ip, $locale);
        if ($place === null) {
            WebScans::refused($ip, $why, $locale);

            return $this->no($why, 429, $why === 'limit' ? ['left' => 0, 'back' => $this->day($visitor, $locale)] : []);
        }

        $lang = array_key_exists((string) $request->input('lang'), self::LANGS) ? (string) $request->input('lang') : 'auto';
        try {
            $reply = Http::timeout(config('web_scan.service_timeout'))->connectTimeout(3)
                ->withHeaders(['X-Ocr-Secret' => config('web_scan.service_secret')])
                ->withBody((string) file_get_contents($photo->getRealPath()), 'application/octet-stream')
                ->post(rtrim(config('web_scan.service_url'), '/').'/read?'.http_build_query(['lang' => $lang, 'fallback' => self::FALLBACK[$locale]]));
            $r = $reply->json();
        } catch (Throwable $e) {
            $r = null;
            Log::error('Photo translator: the recognition service did not answer', ['type' => $e::class]);
        }

        if (($r['ok'] ?? false) !== true || ! isset(self::LANGS[$r['lang'] ?? ''])) {
            $reason = in_array($r['reason'] ?? null, ['busy', 'type', 'size', 'no_braille'], true) ? $r['reason'] : 'error';
            WebScans::finish($place, 'failed', $reason);

            return $this->no($reason, ['busy' => 503, 'error' => 502][$reason] ?? 422, ['left' => WebScans::left($visitor)]);
        }

        $unclear = (bool) ($r['unclear'] ?? false);
        // Where each cell is on the photo turned as below, what it reads as (null: not part of the text), and its dots.
        $boxes = array_map(fn ($b) => [round((float) $b[0], 3), round((float) $b[1], 3), round((float) $b[2], 3), round((float) $b[3], 3), $b[4] === null ? null : (string) $b[4], (int) ($b[5] ?? 0) & 63], $r['boxes'] ?? []);
        WebScans::finish($place, $unclear ? 'unclear' : 'ok', null, $r['lang'], count($boxes));
        $kept = $this->keep($r);
        $left = WebScans::left($visitor);
        if (! $unclear && WebScans::usedUp($visitor)) {
            WebScans::count('limit');
        }

        return response()->json([
            'ok' => true,
            'text' => (string) $r['text'],
            'braille' => (string) $r['braille'],
            'boxes' => $boxes,
            'turn' => (int) ($r['turn'] ?? 0) & 3,
            'code' => $r['lang'],
            'lang' => self::LANGS[$r['lang']],
            'unclear' => $unclear,
            'left' => $left,
            // For this visitor to read the same cells in another language; null when there is nothing kept to read.
            'again' => $kept === null ? null : Crypt::encryptString(json_encode(['r' => $kept->id, 'v' => $visitor, 'e' => now()->addHours(self::AGAIN_HOURS)->timestamp])),
        ] + ($left === 0 ? ['back' => $this->day($visitor, $locale)] : []))->header('Cache-Control', 'no-store');
    }

    /**
     * The visitor's own reading again, in the language they picked: the cells
     * kept with it are read, so there is no photo, no check and no count. The
     * kept reading takes the new language and text, as in the app.
     */
    public function again(Request $request): JsonResponse
    {
        if (! WebScans::on()) {
            return $this->no('off', 503);
        }
        $lang = $request->input('lang');
        if (! is_string($lang) || ! isset(self::LANGS[$lang])) {
            return $this->no('error', 422);
        }
        $t = $this->open($request->input('again'), $this->visitor($request));
        $scan = isset($t['r']) ? Translation::whereNull('user_id')->find($t['r']) : null;
        $meta = $scan ? json_decode((string) $scan->result_json, true) : null;
        if (! is_array($meta['cells'] ?? null)) {
            return $this->no('expired', 419);
        }

        try {
            $r = Http::timeout(25)->connectTimeout(3)->withHeaders(['X-Ocr-Secret' => config('web_scan.service_secret')])
                ->post(rtrim(config('web_scan.service_url'), '/').'/text?lang='.$lang, [
                    'cells' => array_map(fn ($c) => array_slice($c, 0, 5), $meta['cells']), 'width' => $meta['width'], 'height' => $meta['height'],
                ])->json();
        } catch (Throwable $e) {
            $r = null;
            Log::error('Photo translator: the recognition service did not answer', ['type' => $e::class]);
        }
        if (($r['ok'] ?? false) !== true) {
            return $this->no('error', 502);
        }

        $scan->update(['lang' => $lang, 'result' => (string) $r['text'], 'result_braille' => (string) $r['braille'],
            'result_json' => json_encode(['lang_source' => 'picked'] + $meta)]);

        return response()->json([
            'ok' => true,
            'text' => (string) $r['text'],
            'braille' => (string) $r['braille'],
            // What each cell reads as now, in the order of the reading's boxes.
            'letters' => array_map(fn ($c) => $c === null ? null : (string) $c, $r['chars']),
            'code' => $lang,
            'lang' => self::LANGS[$lang],
        ])->header('Cache-Control', 'no-store');
    }

    /**
     * Keeps the reading. The visitor gets their text whether or not it could be kept.
     *
     * @param  array<string, mixed>  $r
     */
    private function keep(array $r): ?Translation
    {
        $jpeg = base64_decode((string) ($r['keep']['photo'] ?? ''), true);
        if (! $jpeg || ! is_array($r['keep']['scan'] ?? null)) {
            return null;
        }
        try {
            return Translation::keepWebReading($jpeg, $r['keep']['scan'], $r['lang'], (string) $r['text'], (string) $r['braille']);
        } catch (Throwable $e) {
            // The type only: a database error's message would carry the text.
            Log::error('Photo translator: a reading could not be kept', ['type' => $e::class]);

            return null;
        }
    }

    /** @param array<string, mixed> $more */
    private function no(string $reason, int $status, array $more = []): JsonResponse
    {
        return response()->json(['ok' => false, 'reason' => $reason] + $more, $status)->header('Cache-Control', 'no-store');
    }

    private function visitor(Request $request): ?string
    {
        $v = $request->cookie(self::COOKIE);

        return is_string($v) && preg_match('/^[A-Za-z0-9]{40}$/', $v) ? $v : null;
    }

    /** The visitor a token was made for, when it is theirs, in time and not used before. */
    private function spend(mixed $token, ?string $visitor): ?string
    {
        $t = $this->open($token, $visitor);

        return isset($t['n']) && Cache::add('web-scan-token:'.$t['n'], 1, (self::TOKEN_MINUTES + 1) * 60) ? $visitor : null;
    }

    /** @return array<string, mixed>|null what one of our tokens says, when it is this visitor's and in time */
    private function open(mixed $token, ?string $visitor): ?array
    {
        try {
            $t = json_decode(Crypt::decryptString(is_string($token) ? $token : ''), true);
        } catch (Throwable) {
            return null;
        }

        return $visitor !== null && hash_equals((string) ($t['v'] ?? ''), $visitor) && ($t['e'] ?? 0) >= now()->timestamp ? $t : null;
    }

    private function human(Request $request): bool
    {
        $answer = $request->input('check');
        if (! is_string($answer) || $answer === '' || strlen($answer) > 2048) {
            return false;
        }
        try {
            $r = Http::asForm()->timeout(8)->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                'secret' => config('web_scan.turnstile_secret'), 'response' => $answer, 'remoteip' => VisitorIp::of($request),
            ])->json();
        } catch (Throwable) {
            return false;
        }

        return ($r['success'] ?? false) === true
            && (! config('web_scan.turnstile_strict') || (($r['hostname'] ?? '') === config('site.host') && ($r['action'] ?? '') === 'photo'));
    }

    private function day(string $visitor, ?string $locale = null): string
    {
        // Russian dates end in "г."; the sentence brings its own full stop.
        return preg_replace('/ г\.$/u', '', WebScans::backOn($visitor)->locale($locale ?? app()->getLocale())->isoFormat('LL'));
    }
}

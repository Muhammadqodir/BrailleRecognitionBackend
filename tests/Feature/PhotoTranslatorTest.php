<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\LabelPage;
use App\Models\Translation;
use App\Support\Period;
use App\Support\Site;
use App\Support\VisitorIp;
use App\Support\WebScans;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class PhotoTranslatorTest extends TestCase
{
    use RefreshDatabase;

    private const IPHONE = 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_1 like Mac OS X) AppleWebKit/605.1.15 Mobile/15E148 Safari/604.1';

    private const MAC = 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 Chrome/131.0 Safari/537.36';

    /** What the recognition service answers; a test may change it, or give a closure. */
    private mixed $service;

    private bool $human = true;

    private ?string $visitor = null;

    protected function setUp(): void
    {
        parent::setUp();
        // Made-up limits: the real ones are only in .env.
        config(['web_scan' => [
            'enabled' => true, 'service_url' => 'http://127.0.0.1:9999', 'service_secret' => 'service-secret', 'service_timeout' => 5,
            'turnstile_site_key' => 'site-key', 'turnstile_secret' => 'turnstile-secret', 'turnstile_strict' => true,
            'per_visitor' => 4, 'visitor_days' => 20, 'per_ip' => 5, 'attempts' => 50, 'attempts_minutes' => 7,
            'daily_total' => 100, 'flag_after' => 2, 'max_mb' => 10, 'appstore_provider' => null,
        ]]);
        // More than the browser may see, to prove the extra is dropped.
        $this->service = ['ok' => true, 'unclear' => false, 'lang' => 'EN2', 'text' => 'hello', 'braille' => '⠓⠑⠇⠇⠕',
            'boxes' => [[0.12345, 0.2, 0.03, 0.04, 'h', 19, 0.987], [0.2, 0.2, 0.03, 0.04, null, 5]], 'turn' => 1, 'scores' => [0.9], 'model' => 'h8', 'ms' => 900,
            'keep' => ['photo' => base64_encode(self::jpeg()), 'scan' => ['engine' => 'web', 'model' => 'h8', 'width' => 60, 'height' => 40, 'turn' => 90, 'unclear' => false,
                'lang_guess' => ['best' => 'EN'], 'cells' => [[7.4, 8, 9.2, 9.6, 19, 0.987, 4.2]]]]];
        Storage::fake('public');
        Http::preventStrayRequests();
        Http::fake([
            'challenges.cloudflare.com/*' => fn () => Http::response($this->human
                ? ['success' => true, 'hostname' => config('site.host'), 'action' => 'photo'] : ['success' => false]),
            '127.0.0.1:9999/*' => fn () => is_callable($this->service) ? ($this->service)() : Http::response($this->service),
        ]);
    }

    private static function jpeg(): string
    {
        ob_start();
        imagejpeg(imagecreatetruecolor(60, 40));

        return ob_get_clean();
    }

    private function token(?string $visitor = null): string
    {
        $this->defaultCookies = []; // a new visitor unless one is named
        $r = $this->withCookies($visitor ? ['photo_visitor' => $visitor] : [])->post('/photo-translator/token')->assertOk();
        $this->visitor = $r->getCookie('photo_visitor')->getValue();

        return $r->json('token');
    }

    private function photo(): UploadedFile
    {
        return UploadedFile::fake()->image('page.jpg', 40, 60);
    }

    private function send(string $token, array $with = [], string $ip = '203.0.113.5'): TestResponse
    {
        return $this->withServerVariables(['REMOTE_ADDR' => $ip])->withCookies(['photo_visitor' => (string) $this->visitor])
            ->post('/photo-translator/read', $with + ['photo' => $this->photo(), 'token' => $token, 'check' => 'answer', 'locale' => 'en'], ['Accept' => 'application/json']);
    }

    private function read(?string $visitor = null, string $ip = '203.0.113.5'): TestResponse
    {
        return $this->send($this->token($visitor), [], $ip);
    }

    private function again(mixed $again, mixed $lang): TestResponse
    {
        return $this->withCookies(['photo_visitor' => (string) $this->visitor])->post('/photo-translator/again', compact('again', 'lang'), ['Accept' => 'application/json']);
    }

    public function test_a_reading_is_read_again_in_another_language_without_a_new_scan(): void
    {
        config(['web_scan.per_visitor' => 1]); // it works after the last reading too
        $again = $this->read()->assertOk()->json('again');
        $scan = Translation::sole();
        $before = json_decode($scan->result_json, true);
        $counted = DB::table('web_scans')->get()->toJson();
        $this->service = ['ok' => true, 'lang' => 'RU', 'text' => 'хелло', 'braille' => '⠓⠑⠇⠇⠕', 'chars' => ['х', null], 'model' => 'h8'];

        $this->again($again, 'RU')->assertOk()->assertExactJson(
            ['ok' => true, 'text' => 'хелло', 'braille' => '⠓⠑⠇⠇⠕', 'letters' => ['х', null], 'code' => 'RU', 'lang' => 'ru']);
        // Only where the cells are and their dots go to the reader.
        Http::assertSent(fn ($q) => $q->url() === 'http://127.0.0.1:9999/text?lang=RU' && $q->hasHeader('X-Ocr-Secret', 'service-secret')
            && $q->data() == ['cells' => [[7.4, 8, 9.2, 9.6, 19]], 'width' => 60, 'height' => 40]);

        $scan->refresh();
        $this->assertSame(['RU', 'хелло'], [$scan->lang, $scan->result]);
        $this->assertEquals(['lang_source' => 'picked'] + $before, json_decode($scan->result_json, true));
        $this->assertSame(1, Translation::count());
        $this->assertSame($counted, DB::table('web_scans')->get()->toJson());
    }

    public function test_only_the_visitors_own_reading_is_read_again_and_not_for_long(): void
    {
        $upload = $this->token();
        $again = $this->send($upload)->assertOk()->json('again');
        $mine = $this->visitor;
        foreach (['auto', 'XX', '', null, ['RU']] as $lang) {
            $this->again($again, $lang)->assertStatus(422);
        }
        foreach (['', 'x', null, ['x'], $upload] as $token) {
            $this->again($token, 'RU')->assertStatus(419)->assertJson(['reason' => 'expired']);
        }
        $this->send($again)->assertStatus(419); // and it does not pay for an upload
        $this->token();
        $this->again($again, 'RU')->assertStatus(419);

        $this->visitor = $mine;
        $this->service = fn () => Http::response(['ok' => false, 'reason' => 'error'], 500);
        $this->again($again, 'RU')->assertStatus(502)->assertExactJson(['ok' => false, 'reason' => 'error']);
        $this->assertSame('EN2', Translation::sole()->lang);
        $this->travel(7)->hours();
        $this->again($again, 'RU')->assertStatus(419);
        $this->travelBack();
        Translation::sole()->delete();
        $this->again($again, 'RU')->assertStatus(419);
    }

    public function test_page_in_every_language_with_its_own_words_and_links(): void
    {
        $titles = [];
        foreach (array_keys(Site::locales()) as $locale) {
            $html = $this->get(Site::path('photo', $locale))->assertOk()->getContent();
            $this->assertStringContainsString('rel="canonical" href="'.Site::url('photo', $locale).'"', $html);
            foreach (array_keys(Site::locales()) as $other) {
                $this->assertStringContainsString('hreflang="'.$other.'" href="'.Site::url('photo', $other).'"', $html);
            }
            foreach (['WebApplication', 'BreadcrumbList', 'FAQPage'] as $type) {
                $this->assertStringContainsString('"@type":"'.$type.'"', $html);
            }
            $this->assertDoesNotMatchRegularExpression('/\bphoto\.[a-z_]{2,}/', strip_tags(preg_replace('~<(script|style).*?</\1>~s', '', $html)));
            preg_match('~<title>(.*?)</title>~s', $html, $m);
            $titles[] = $m[1];
            // Reachable from the pages people already find.
            foreach (['home', 'translator', 'contact'] as $from) {
                $this->get(Site::path($from, $locale))->assertSee('href="'.Site::path('photo', $locale).'"', false);
            }
        }
        $this->assertCount(count(Site::locales()), array_unique($titles));
    }

    public function test_page_never_talks_of_prices_or_things_the_app_does_not_do(): void
    {
        foreach (array_keys(Site::locales()) as $locale) {
            $words = mb_strtolower(json_encode(__('photo', [], $locale), JSON_UNESCAPED_UNICODE));
            $this->assertDoesNotMatchRegularExpression('/\bfree\b|gratis|gratuit|kostenlos|бесплатн|darmow|bezpłatn|\btrial\b|offline|aloud|\$|€/u', $words, $locale);
        }
    }

    public function test_a_photo_is_read_and_only_the_allowed_fields_come_back(): void
    {
        $r = $this->read()->assertOk()->assertHeaderMissing('Access-Control-Allow-Origin');
        $this->assertIsString($r->json('again')); // sealed: it opens nothing but this visitor's own reading
        $this->assertStringNotContainsString('"r"', base64_decode($r->json('again')));
        $this->assertSame(
            ['ok' => true, 'text' => 'hello', 'braille' => '⠓⠑⠇⠇⠕', 'boxes' => [[0.123, 0.2, 0.03, 0.04, 'h', 19], [0.2, 0.2, 0.03, 0.04, null, 5]], 'turn' => 1, 'code' => 'EN2', 'lang' => 'en', 'unclear' => false, 'left' => 3],
            array_diff_key($r->json(), ['again' => 1]));
        Http::assertSent(fn ($q) => str_starts_with($q->url(), 'http://127.0.0.1:9999/read?lang=auto&fallback=EN2') && $q->hasHeader('X-Ocr-Secret', 'service-secret'));

        $row = (array) DB::table('web_scans')->first();
        $this->assertSame(['ok', 'EN2', 2], [$row['status'], $row['lang'], $row['cells']]);
        $this->assertStringNotContainsString('203.0.113.5', json_encode($row));
        $this->assertStringNotContainsString('hello', json_encode($row));
    }

    public function test_a_reading_is_kept_for_the_dashboard_and_labeling(): void
    {
        $this->read()->assertOk();
        $scan = Translation::sole();
        $this->assertNull($scan->user_id);
        $this->assertSame(['EN2', 'hello', '⠓⠑⠇⠇⠕'], [$scan->lang, $scan->result, $scan->result_braille]);
        $this->assertSame(self::jpeg(), Storage::disk('public')->get($scan->input_file));
        // Nothing that says who sent it, where from or under what file name.
        foreach ([$this->visitor, '203.0.113.5', VisitorIp::hash(Request::create('/', server: ['REMOTE_ADDR' => '203.0.113.5'])), 'page.jpg'] as $who) {
            $this->assertStringNotContainsString($who, json_encode($scan->getAttributes()));
        }

        $admin = Admin::create(['name' => 'Admin', 'email' => 'admin@example.com', 'password' => 'secret-password']);
        $this->actingAs($admin, 'admin');
        $list = fn (array $q) => $this->get(route('admin.translations', $q))->assertOk()->viewData('page')['props']['translations'];
        $row = $list(['engine' => ['web', 'device']])['data'][0];
        $this->assertSame(['web', true, null], [$row['engine'], $row['can_tune'], $row['user']]);
        $this->assertSame(0, $list(['engine' => ['device', 'server']])['total']);
        $this->getJson(route('admin.translations.show', $scan))->assertOk()->assertJsonPath('data.engine', 'web')->assertJsonPath('data.cells.0.4', 19)
            ->assertJsonPath('data.photo_url', fn ($url) => str_ends_with($url, $scan->input_file))->assertJsonPath('data.detected_lang', 'EN')->assertJsonPath('data.unclear', false);

        // The labeling queue takes it, for training only: nobody can tell whose it is, so it is never a test page.
        $this->artisan('labels:queue')->assertSuccessful();
        $this->assertSame('train', LabelPage::sole()->split);
        $this->get(route('admin.translations.tune', $scan))->assertRedirect();

        // The app's own numbers leave it out.
        $props = $this->get(route('admin.dashboard'))->assertOk()->viewData('page')['props'];
        $this->assertSame(0, collect($props['kpis'])->firstWhere('key', 'translations')['value']);
        $this->assertSame(0, $props['translationVolume']['total']);

        $file = $scan->input_file;
        $scan->delete();
        Storage::disk('public')->assertMissing($file);
    }

    public function test_only_readings_are_kept_and_the_text_comes_even_when_keeping_fails(): void
    {
        $answer = $this->service;
        $this->service = ['ok' => false, 'reason' => 'no_braille'];
        $this->read()->assertStatus(422);
        $this->service = ['unclear' => true] + $answer;
        $this->read()->assertOk();
        $this->assertSame(1, Translation::count());

        \Schema::drop('label_pages');
        \Schema::drop('translations');
        $this->read()->assertOk()->assertJson(['text' => 'hello', 'again' => null]);
        $this->assertCount(1, Storage::disk('public')->allFiles('scans'));
    }

    public function test_page_says_photos_are_kept(): void
    {
        foreach (array_keys(Site::locales()) as $locale) {
            $this->get(Site::path('photo', $locale))->assertSee('href="'.route('privacy.policy').'"', false)->assertSee(__('home.tip1_p', [], $locale), false);
        }
        $this->get(Site::path('photo', 'en'))->assertSee('We keep the photo and its text')->assertDontSee('deleted right after');
        $this->get(route('privacy.policy'))->assertSee('we save the photo')->assertDontSee('deleted right after');
    }

    public function test_visitor_limit_then_the_way_to_the_app(): void
    {
        $this->read();
        $me = $this->visitor;
        $this->read($me);
        $this->assertSame(1, $this->read($me)->json('left'));
        $last = $this->read($me)->assertOk()->assertJson(['text' => 'hello', 'left' => 0]);
        $this->assertNotEmpty($last->json('back'));
        $this->read($me)->assertStatus(429)->assertJson(['reason' => 'limit', 'left' => 0]);

        $page = fn (string $ua) => $this->withCookies(['photo_visitor' => $me])->get(Site::path('photo', 'en'), ['User-Agent' => $ua])->assertOk();
        $page(self::MAC)->assertSee(__('photo.limit_h'))->assertSee('qr-photo.svg')->assertSee('from=photo-limit&amp;store=ios', false)
            ->assertSee('from=photo-limit&amp;store=android', false)->assertDontSee('type="file"', false)->assertSee(__('photo.how_h2'));
        $page(self::IPHONE)->assertSee('store=ios', false)->assertDontSee('store=android', false)->assertDontSee('qr-photo.svg');

        $this->travel(21)->days();
        $this->assertSame(3, $this->read($me)->assertOk()->json('left'));
    }

    public function test_a_first_visitor_gets_the_tool_and_not_the_limit(): void
    {
        $html = $this->get(Site::path('photo', 'en'))->assertSee('type="file"', false)->assertSee(__('photo.left', ['n' => 4]))->getContent();
        $this->assertStringNotContainsString(__('photo.limit_h'), preg_replace('~<template.*?</template>~s', '', $html));
        $this->assertStringNotContainsString('<script src="https://challenges', $html);
    }

    public function test_network_limit_counts_every_visitor_there(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->read()->assertOk();
        }
        $this->read()->assertStatus(429)->assertJson(['reason' => 'network']);
        $this->read(null, '198.51.100.7')->assertOk();
    }

    public function test_only_clear_readings_count(): void
    {
        $this->service = ['ok' => false, 'reason' => 'no_braille'];
        $this->read()->assertStatus(422)->assertExactJson(['ok' => false, 'reason' => 'no_braille', 'left' => 4]);
        $me = $this->visitor;
        $this->service = fn () => Http::response(['ok' => false, 'reason' => 'busy'], 503);
        $this->read($me)->assertStatus(503)->assertJson(['reason' => 'busy', 'left' => 4]);
        $this->service = fn () => throw new \Illuminate\Http\Client\ConnectionException('cannot reach /srv/private/path');
        $this->read($me)->assertStatus(502)->assertExactJson(['ok' => false, 'reason' => 'error', 'left' => 4]);
        $this->service = fn () => Http::response('Traceback (most recent call last)', 500);
        $this->read($me)->assertStatus(502)->assertExactJson(['ok' => false, 'reason' => 'error', 'left' => 4]);
        $this->service = ['ok' => true, 'unclear' => true, 'lang' => 'EN', 'text' => 'h?', 'braille' => '⠓', 'boxes' => []];
        $this->read($me)->assertOk()->assertJson(['unclear' => true, 'left' => 4]);
    }

    public function test_uploads_at_the_same_moment_cannot_share_the_last_one(): void
    {
        $this->read();
        $me = $this->visitor;
        $this->read($me);
        $this->read($me);
        [$a, $b] = [$this->token($me), $this->token($me)];
        $second = null;
        $answer = $this->service;
        // The second upload arrives while the first is still being read.
        $this->service = function () use (&$second, $b, $answer) {
            $second ??= $this->send($b);

            return Http::response($answer);
        };
        $this->send($a)->assertOk()->assertJson(['left' => 0]);
        $second->assertStatus(429)->assertJson(['reason' => 'limit']);
        $this->assertSame(4, DB::table('web_scans')->where('status', 'ok')->count());
        $this->assertSame(1, (int) DB::table('web_scan_stats')->where('name', 'limit')->sum('count'));
    }

    public function test_a_token_works_once_for_its_own_visitor_and_not_for_long(): void
    {
        $token = $this->token();
        $me = $this->visitor;
        $this->send($token)->assertOk();
        $this->send($token)->assertStatus(419)->assertJson(['reason' => 'expired']);
        $this->send('')->assertStatus(419);
        $this->send('made-up')->assertStatus(419);

        $mine = $this->token($me);
        $this->visitor = str_repeat('x', 40);
        $this->send($mine)->assertStatus(419);

        $this->visitor = $me;
        $this->travel(6)->minutes();
        $this->send($mine)->assertStatus(419);
        $this->assertSame(1, DB::table('web_scans')->count());
    }

    public function test_turnstile_is_checked_on_the_server(): void
    {
        $this->human = false;
        $this->read()->assertStatus(403)->assertExactJson(['ok' => false, 'reason' => 'check']);
        $this->human = true;
        $this->send($this->token(), ['check' => ''])->assertStatus(403);
        Http::assertNotSent(fn ($q) => str_contains($q->url(), '9999'));
    }

    public function test_turnstile_answer_from_another_site_is_refused(): void
    {
        $token = $this->token();
        config(['site.host' => 'braillescanner.com']);
        Http::swap(new \Illuminate\Http\Client\Factory);
        Http::fake(['challenges.cloudflare.com/*' => Http::response(['success' => true, 'hostname' => 'evil.example', 'action' => 'photo'])]);
        $this->send($token)->assertStatus(403);
    }

    public function test_wrong_and_oversized_files(): void
    {
        $this->send($this->token(), ['photo' => UploadedFile::fake()->create('big.jpg', 10 * 1024 + 1)])->assertStatus(422)->assertJson(['reason' => 'size']);
        $this->send($this->token(), ['photo' => 'not a file'])->assertStatus(422)->assertJson(['reason' => 'type']);
        $this->service = fn () => Http::response(['ok' => false, 'reason' => 'type'], 422);
        $this->send($this->token(), ['photo' => UploadedFile::fake()->create('a.pdf', 5)])->assertStatus(422)->assertJson(['reason' => 'type']);
        $this->assertSame(0, DB::table('web_scans')->where('status', 'ok')->count());
    }

    public function test_too_many_tries_and_the_daily_total(): void
    {
        config(['web_scan.attempts' => 2]);
        $this->read();
        $this->read();
        $this->read()->assertStatus(429)->assertJson(['reason' => 'attempts']);
        config(['web_scan.attempts' => 50, 'web_scan.daily_total' => 2]);
        $this->read(null, '198.51.100.7')->assertStatus(429)->assertJson(['reason' => 'daily']);
    }

    public function test_switched_off_or_half_set_up_keeps_the_page(): void
    {
        foreach ([['web_scan.enabled' => false], ['web_scan.enabled' => true, 'web_scan.per_ip' => 0]] as $set) {
            config($set);
            $this->get(Site::path('photo', 'en'))->assertOk()->assertSee(__('photo.err.off'))->assertSee(__('photo.how_h2'));
            $this->post('/photo-translator/token')->assertStatus(503);
            $this->send('x')->assertStatus(503)->assertJson(['reason' => 'off']);
            $this->again('x', 'DE')->assertStatus(503)->assertJson(['reason' => 'off']);
        }
    }

    public function test_uploads_need_the_csrf_token(): void
    {
        foreach (['photo.token', 'photo.read', 'photo.again'] as $name) {
            $this->assertContains('web', \Route::getRoutes()->getByName($name)->gatherMiddleware());
        }
        $this->assertStringNotContainsString('photo-translator', file_get_contents(base_path('bootstrap/app.php')));
    }

    public function test_visitor_address_comes_from_cloudflare_only(): void
    {
        $ip = fn (string $peer, ?string $header) => VisitorIp::of(Request::create('/', server: ['REMOTE_ADDR' => $peer] + ($header ? ['HTTP_CF_CONNECTING_IP' => $header] : [])));
        $this->assertSame('203.0.113.9', $ip('104.16.1.1', '203.0.113.9'));
        $this->assertSame('198.51.100.1', $ip('198.51.100.1', '203.0.113.9')); // sent straight to the server
        $this->assertSame('104.16.1.1', $ip('104.16.1.1', 'nonsense'));

        $hash = fn (string $a) => VisitorIp::hash(Request::create('/', server: ['REMOTE_ADDR' => $a]));
        $this->assertSame($hash('2001:db8:1:2::1'), $hash('2001:db8:1:2:ffff::9'));
        $this->assertNotSame($hash('2001:db8:1:2::1'), $hash('2001:db8:1:3::1'));
    }

    public function test_store_links_carry_only_our_own_campaign_names(): void
    {
        $to = fn (string $q, string $ua = self::MAC) => urldecode($this->get('/app?'.$q, ['User-Agent' => $ua])->assertStatus(302)->headers->get('Location'));
        foreach (['result', 'last', 'limit'] as $p) {
            $this->assertStringEndsWith("utm_source=braillescanner.com&utm_medium=photo_translator&utm_campaign=photo_{$p}", $to("from=photo-{$p}&store=android"));
        }
        $this->assertStringEndsWith('utm_medium=app_link', $to('from=evil%26x&store=android'));
        $this->assertSame('https://apps.apple.com/app/id1669110413', $to('from=photo-last&store=ios'));
        config(['web_scan.appstore_provider' => '123']);
        $this->assertSame('https://apps.apple.com/app/id1669110413?pt=123&ct=photo_last&mt=8', $to('from=photo-last', self::IPHONE));
        $this->assertSame(Site::url('home', 'en'), $to('from[]=x&store[]=y'));
        $this->assertSame(5, (int) DB::table('web_scan_stats')->where('name', 'store')->sum('count'));
    }

    public function test_dashboard_funnel_and_flag(): void
    {
        $this->get(Site::path('photo', 'en'), ['User-Agent' => self::MAC]);
        $this->get(Site::path('photo', 'en'), ['User-Agent' => 'Googlebot/2.1']);
        config(['web_scan.per_visitor' => 1, 'web_scan.per_ip' => 1]);
        $this->read()->assertJson(['left' => 0]);
        $this->read($this->visitor)->assertJson(['reason' => 'limit']);
        $this->read()->assertJson(['reason' => 'network']);
        $this->get('/app?from=photo-limit&store=ios', ['User-Agent' => self::IPHONE]);

        $d = WebScans::between(Period::fromRequest(Request::create('/')));
        $this->assertSame([1, 1, 1, 1, 1, 1], [$d['views'], $d['uploads'], $d['read'], $d['limit'], $d['stores'], $d['flagged']]);
        $this->assertSame(['key' => 'photo-limit', 'ios' => 1, 'android' => 0], $d['prompts'][2]);
    }

    public function test_old_tries_are_deleted(): void
    {
        $this->read()->assertOk();
        $this->travel(89)->days();
        $this->get(Site::path('photo', 'en'), ['User-Agent' => self::MAC]);
        $this->assertSame(1, DB::table('web_scans')->count());
        $this->travel(2)->days();
        $this->get(Site::path('photo', 'en'), ['User-Agent' => self::MAC]);
        $this->assertSame(0, DB::table('web_scans')->count());
    }

    public function test_a_guest_cannot_download_a_model(): void
    {
        $this->get(route('admin.labeling.classifier'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.labeling.detector'))->assertRedirect(route('admin.login'));
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(public_path(), \FilesystemIterator::SKIP_DOTS)) as $file) {
            $this->assertDoesNotMatchRegularExpression('/\.(onnx|tflite|pt|mlmodel|mlpackage)$/i', $file->getFilename());
        }
    }
}

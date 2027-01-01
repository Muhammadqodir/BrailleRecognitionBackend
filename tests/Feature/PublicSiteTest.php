<?php

namespace Tests\Feature;

use App\Support\Site;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PublicSiteTest extends TestCase
{
    use RefreshDatabase; // the home page lists stories from the database

    public function test_every_language_has_its_home_translators_and_contact_pages(): void
    {
        foreach (array_keys(Site::locales()) as $locale) {
            foreach (['home', 'translator', 'photo', 'totext', 'contact'] as $page) {
                $this->get(Site::path($page, $locale))
                    ->assertOk()
                    ->assertSee('<html lang="'.$locale.'"', false)
                    ->assertSee('<link rel="canonical" href="'.Site::url($page, $locale).'">', false)
                    ->assertSee('hreflang="x-default" href="'.Site::url($page, 'en').'"', false);
            }
        }
    }

    public function test_braille_to_text_page_has_its_own_words_and_opens_reading_braille(): void
    {
        $titles = [];
        foreach (array_keys(Site::locales()) as $locale) {
            $html = $this->get(Site::path('totext', $locale))->assertOk()->getContent();
            preg_match('~<title>(.*?)</title>~s', $html, $m);
            $titles[] = $m[1];
            $this->assertStringContainsString('let back = true,', $html);
            $this->assertMatchesRegularExpression('~<textarea id="src"[^>]*>[⠀-⣿ ]+</textarea>~u', $html);
            $this->assertStringContainsString('href="'.Site::path('photo', $locale).'"', $html);
            $this->assertDoesNotMatchRegularExpression('/\b(totext|translator|site)\.[a-z_]{2,}|:photo|:translator/', strip_tags(preg_replace('~<(script|style).*?</\1>~s', '', $html)));
            $this->assertSame(array_keys(__('totext', [], 'en')), array_keys(__('totext', [], $locale)));
            foreach (['home', 'translator', 'photo'] as $from) {
                $this->get(Site::path($from, $locale))->assertSee('href="'.Site::path('totext', $locale).'"', false);
            }
            // The text translator still opens the other way round.
            $this->get(Site::path('translator', $locale))->assertSee('let back = false,', false)->assertSee(e(__('translator.sample', [], $locale)), false);
        }
        $this->assertCount(count(Site::locales()), array_unique($titles));
    }

    public function test_old_address_forwards_pages_but_not_the_api(): void
    {
        $this->get('http://braillerecognition.alfocus.uz/privacy-policy?a=1')
            ->assertStatus(301)
            ->assertRedirect('https://braillescanner.com/privacy-policy?a=1');
        $this->get('http://www.braillescanner.com/es')
            ->assertStatus(301)
            ->assertRedirect('https://braillescanner.com/es');

        $this->get('http://braillerecognition.alfocus.uz/api/v1/no-such-route')->assertNotFound();
        $this->post('http://braillerecognition.alfocus.uz/remove-profile')->assertStatus(302);
    }

    public function test_sitemap_lists_every_language(): void
    {
        $xml = $this->get('/sitemap.xml')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=utf-8')
            ->getContent();

        $this->assertStringStartsWith('<?xml version="1.0" encoding="UTF-8"?>', $xml);
        $this->assertNotFalse(simplexml_load_string($xml));
        foreach (array_keys(Site::locales()) as $locale) {
            $this->assertStringContainsString('<loc>'.Site::url('translator', $locale).'</loc>', $xml);
            $this->assertStringContainsString('<loc>'.Site::url('photo', $locale).'</loc>', $xml);
            $this->assertStringContainsString('<loc>'.Site::url('totext', $locale).'</loc>', $xml);
            $this->assertStringContainsString('<loc>'.Site::url('contact', $locale).'</loc>', $xml);
        }
        $this->assertSame(5 * count(Site::locales()), substr_count($xml, '<lastmod>'));
    }

    public function test_indexnow_sends_every_language_page(): void
    {
        Http::fake(['api.indexnow.org/*' => Http::response('', 202)]);
        $key = config('site.indexnow_key');
        $this->assertStringEqualsFile(public_path($key.'.txt'), $key);

        $this->artisan('site:indexnow')->assertSuccessful();

        Http::assertSent(fn ($r) => $r['host'] === config('site.host')
            && $r['key'] === $key
            && count($r['urlList']) === 4 * count(Site::locales())
            && in_array(Site::url('translator', 'ru'), $r['urlList'], true));
    }

    public function test_indexnow_reports_a_refusal(): void
    {
        Http::fake(['api.indexnow.org/*' => Http::response('', 403)]);

        $this->artisan('site:indexnow')->assertFailed();
    }
}

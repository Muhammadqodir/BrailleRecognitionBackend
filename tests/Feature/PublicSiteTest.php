<?php

namespace Tests\Feature;

use App\Support\Site;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicSiteTest extends TestCase
{
    use RefreshDatabase; // the home page lists stories from the database

    public function test_every_language_has_its_home_translator_and_contact_pages(): void
    {
        foreach (array_keys(Site::locales()) as $locale) {
            foreach (['home', 'translator', 'contact'] as $page) {
                $this->get(Site::path($page, $locale))
                    ->assertOk()
                    ->assertSee('<html lang="'.$locale.'"', false)
                    ->assertSee('<link rel="canonical" href="'.Site::url($page, $locale).'">', false)
                    ->assertSee('hreflang="x-default" href="'.Site::url($page, 'en').'"', false);
            }
        }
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
            $this->assertStringContainsString('<loc>'.Site::url('contact', $locale).'</loc>', $xml);
        }
    }
}

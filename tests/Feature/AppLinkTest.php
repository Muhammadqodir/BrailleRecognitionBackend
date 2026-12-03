<?php

namespace Tests\Feature;

use Tests\TestCase;

class AppLinkTest extends TestCase
{
    private function open(string $ua)
    {
        return $this->get('/app', ['User-Agent' => $ua]);
    }

    public function test_iphone_goes_to_the_app_store(): void
    {
        $this->open('Mozilla/5.0 (iPhone; CPU iPhone OS 18_1 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.1 Mobile/15E148 Safari/604.1')
            ->assertStatus(302)
            ->assertRedirect('https://apps.apple.com/app/id1669110413')
            ->assertHeader('Cache-Control', 'no-store, private');
    }

    public function test_ipad_goes_to_the_app_store(): void
    {
        $this->open('Mozilla/5.0 (iPad; CPU OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Mobile/15E148')
            ->assertRedirect('https://apps.apple.com/app/id1669110413');
    }

    public function test_android_goes_to_google_play(): void
    {
        $r = $this->open('Mozilla/5.0 (Linux; Android 14; Pixel 8) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Mobile Safari/537.36');
        $r->assertStatus(302);
        $this->assertStringStartsWith('https://play.google.com/store/apps/details?id=uz.mq.braillerecognition&referrer=', $r->headers->get('Location'));
    }

    public function test_a_computer_goes_to_the_home_page(): void
    {
        $this->open('Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Safari/537.36')
            ->assertRedirect(\App\Support\Site::url('home', 'en'));
        $this->get('/app', ['User-Agent' => ''])->assertRedirect(\App\Support\Site::url('home', 'en'));
    }
}

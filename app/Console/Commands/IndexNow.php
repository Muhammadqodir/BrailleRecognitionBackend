<?php

namespace App\Console\Commands;

use App\Support\Site;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

/**
 * Tells Bing, Yandex and the other IndexNow search engines that the public
 * pages are new or changed. Google does not use IndexNow; it reads the sitemap.
 */
class IndexNow extends Command
{
    protected $signature = 'site:indexnow';

    protected $description = 'Submit the home and translator pages (typed, photo, braille to text) in every language to IndexNow (Bing, Yandex)';

    public function handle(): int
    {
        $urls = [];
        foreach (['home', 'translator', 'photo', 'totext'] as $page) {
            foreach (array_keys(Site::locales()) as $locale) {
                $urls[] = Site::url($page, $locale);
            }
        }

        $response = Http::timeout(20)->asJson()->post('https://api.indexnow.org/indexnow', [
            'host' => config('site.host'),
            'key' => config('site.indexnow_key'),
            'urlList' => $urls,
        ]);

        $this->line(count($urls).' pages sent, HTTP '.$response->status().' '.$response->body());

        return $response->successful() ? self::SUCCESS : self::FAILURE;
    }
}

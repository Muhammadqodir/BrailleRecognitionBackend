<?php

namespace App\Support;

/**
 * Where braillescanner.com/app sends people, with the store campaign. The
 * photo translator's buttons say which of its prompts they are (?from=...);
 * only the names below are ever passed on, never a visitor's own text.
 */
class AppLink
{
    /** Under a result, after the last translation, at the limit. */
    public const PROMPTS = ['photo-result', 'photo-last', 'photo-limit'];

    public static function prompt(mixed $from): ?string
    {
        return in_array($from, self::PROMPTS, true) ? $from : null;
    }

    /** The store asked for (?store=) or the phone's own; null on a computer. */
    public static function store(mixed $asked, string $ua): ?string
    {
        return match (true) {
            in_array($asked, ['ios', 'android'], true) => $asked,
            (bool) preg_match('/iPhone|iPad|iPod/i', $ua) => 'ios',
            stripos($ua, 'Android') !== false => 'android',
            default => null,
        };
    }

    public static function to(?string $store, ?string $prompt): string
    {
        $campaign = $prompt === null ? null : str_replace('-', '_', $prompt);
        $provider = config('web_scan.appstore_provider');

        return match ($store) {
            'ios' => 'https://apps.apple.com/app/id1669110413'
                .($campaign && $provider ? '?'.http_build_query(['pt' => $provider, 'ct' => $campaign, 'mt' => 8]) : ''),
            'android' => 'https://play.google.com/store/apps/details?id=uz.mq.braillerecognition&referrer='
                .rawurlencode('utm_source=braillescanner.com&utm_medium='.($campaign ? "photo_translator&utm_campaign={$campaign}" : 'app_link')),
            default => Site::url('home', 'en'),
        };
    }
}

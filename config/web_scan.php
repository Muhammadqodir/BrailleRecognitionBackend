<?php

/*
| The photo translator page (/braille-translator-from-image): reading a photo
| of braille on the website. Recognition runs in a private service on this
| server; nothing about it reaches the browser.
|
| This repository is public, so the limits have no defaults here: they live
| in .env only, and with any of them missing the tool is off (the page still
| works). WEB_SCAN_ENABLED=false turns the tool off by hand.
*/
return [
    'enabled' => (bool) env('WEB_SCAN_ENABLED', false),

    // The recognition service: this machine only, called with a shared secret.
    'service_url' => env('WEB_SCAN_SERVICE_URL'),
    'service_secret' => env('WEB_SCAN_SERVICE_SECRET'),
    'service_timeout' => (int) env('WEB_SCAN_SERVICE_TIMEOUT', 60),

    // Cloudflare Turnstile. Strict also checks the answer came from our own page;
    // off only for local work with Cloudflare's test keys.
    'turnstile_site_key' => env('TURNSTILE_SITE_KEY'),
    'turnstile_secret' => env('TURNSTILE_SECRET_KEY'),
    'turnstile_strict' => (bool) env('TURNSTILE_STRICT', true),

    // Readings that count: per visitor (cookie) over some days, and per address over 24 hours.
    'per_visitor' => (int) env('WEB_SCAN_PER_VISITOR', 0),
    'visitor_days' => (int) env('WEB_SCAN_VISITOR_DAYS', 0),
    'per_ip' => (int) env('WEB_SCAN_PER_IP', 0),

    // Tries, good or bad: per address, and by the whole site in a day.
    'attempts' => (int) env('WEB_SCAN_ATTEMPTS', 0),
    'attempts_minutes' => (int) env('WEB_SCAN_ATTEMPTS_MINUTES', 0),
    'daily_total' => (int) env('WEB_SCAN_DAILY_TOTAL', 0),

    // An address refused this often in 24 hours is flagged.
    'flag_after' => (int) env('WEB_SCAN_FLAG_AFTER', 0),

    'max_mb' => 10,

    // App Analytics provider token, for App Store campaign links; without it the plain store link is used.
    'appstore_provider' => env('APPSTORE_PROVIDER_TOKEN'),
];

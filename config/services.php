<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'google' => [
        'client_id'     => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect'      => env('GOOGLE_REDIRECT_URI', 'https://your-app.com/auth/google/callback'),

        // Every OAuth client an ID token may legitimately be issued for. The
        // app asks for the token with the *web* client id, so that is the
        // audience that arrives; the iOS client is listed for when the app
        // offers Google there too. A token for anything else is not a sign-in
        // here, however validly it is signed.
        'allowed_audiences' => array_filter([
            env('GOOGLE_WEB_CLIENT_ID'),
            env('GOOGLE_IOS_CLIENT_ID'),
        ]),
    ],

    // Apple Sign-In (mobile identity token flow — no OAuth redirect needed)
    'apple' => [
        'client_id' => env('APPLE_CLIENT_ID'), // App bundle ID, e.g. uz.mq.braille

        // `aud` on a native Sign in with Apple token is the bundle id.
        'allowed_audiences' => array_filter([
            env('APPLE_BUNDLE_ID', 'uz.mq.brailleRecognition'),
            env('APPLE_CLIENT_ID'),
        ]),
    ],


    // tools/rank-tracker/ranks.py posts daily store search positions with this
    // bearer token (POST /api/internal/store-ranks). Empty = endpoint closed.
    'rank_tracker' => [
        'token' => env('RANK_TRACKER_TOKEN', ''),
    ],

    'revenuecat' => [
        // Secret (sk_) key — server-side only. The app ships the public key.
        'secret_key' => env('REVENUECAT_SECRET_KEY', ''),
        'entitlement' => env('REVENUECAT_ENTITLEMENT', 'Premium'),
        // Sent by RevenueCat as the bare Authorization header value, with no
        // "Bearer " prefix. Getting that wrong silently drops every webhook.
        'webhook_auth' => env('REVENUECAT_WEBHOOK_AUTH', ''),
        // Photo translations anyone gets before the paywall, per account. A
        // scan that found no braille does not use one.
        'free_scans' => (int) env('FREE_SCANS', 5),
        // A dated window with more free scans (World Braille Day event).
        // Outside from..to, or with count 0, free_scans applies. Times are
        // ISO 8601 with an offset; see App\Support\FreeScans.
        'free_scans_promo' => [
            'count' => (int) env('FREE_SCANS_PROMO', 0),
            'from' => env('FREE_SCANS_PROMO_FROM', ''),
            'to' => env('FREE_SCANS_PROMO_TO', ''),
        ],
    ],

    /*
     * Read-only store reports for the admin dashboard's funnel, pulled by
     * `php artisan store:sync`. The key files live outside git (the repo is
     * public); leave a path empty and that store is skipped.
     */
    'app_store_connect' => [
        'key_id' => env('ASC_KEY_ID', ''),
        'issuer_id' => env('ASC_ISSUER_ID', ''),
        'private_key_path' => env('ASC_PRIVATE_KEY_PATH', ''),
        'app_id' => env('ASC_APP_ID', '1669110413'),
    ],

    'google_play' => [
        'service_account_path' => env('PLAY_SERVICE_ACCOUNT_PATH', ''),
        // Play Console → Download reports → "Cloud Storage URI", without gs://.
        'stats_bucket' => env('PLAY_STATS_BUCKET', ''),
        'package' => env('PLAY_PACKAGE', 'uz.mq.braillerecognition'),
    ],

    // Push notifications (FCM HTTP v1). Any service account of the Firebase
    // project that may send messages; the Play one can, so it is the default.
    'fcm' => [
        'service_account_path' => env('FCM_SERVICE_ACCOUNT_PATH', env('PLAY_SERVICE_ACCOUNT_PATH', '')),
        'project' => env('FCM_PROJECT', ''),
    ],

];

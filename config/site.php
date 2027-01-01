<?php

/*
| The public website (home, braille translator, Privacy, Terms, Delete account).
| braillescanner.com is the address search engines rank; the old site address
| still serves the API and the admin, and its public pages forward here.
*/
return [

    'host' => env('SITE_HOST', 'braillescanner.com'),

    // The app's social pages, linked in the footer and listed as sameAs for search engines.
    'social' => [
        'instagram' => ['name' => 'Instagram', 'url' => 'https://www.instagram.com/brailletranslator/'],
        'youtube' => ['name' => 'YouTube', 'url' => 'https://www.youtube.com/@brailletranslatorapp'],
        'facebook' => ['name' => 'Facebook', 'url' => 'https://www.facebook.com/people/Braille-Translator-Scanner/61596851107833/'],
        'x' => ['name' => 'X', 'url' => 'https://x.com/BrailleTranslat'],
        'threads' => ['name' => 'Threads', 'url' => 'https://www.threads.com/@brailletranslator'],
    ],

    // Proves to Bing, Yandex and the other IndexNow engines that we own the site.
    // Public by design; public/<key>.txt holds the same key.
    'indexnow_key' => '5a573d18f430e52fde43dc6fcff86807',

    // When each page's content last changed, for the sitemap. Bump on real changes only.
    'modified' => [
        'home' => '2026-12-30',
        'translator' => '2027-01-01',
        'photo' => '2026-12-30',
        'totext' => '2027-01-01',
        'contact' => '2026-12-03',
    ],

    // Public pages asked for on these hosts are sent to 'host' with a 301.
    'legacy_hosts' => ['braillerecognition.alfocus.uz', 'www.braillescanner.com'],

    /*
    | The languages the home page and the translator come in. English lives at
    | the root, the rest under their code (/es, /es/traductor-braille). Each
    | has its own words for the translators' addresses (typed text, photo, and braille to text), and the translator's
    | starting braille table.
    */
    'locales' => [
        'en' => ['name' => 'English', 'og' => 'en_US', 'translator' => 'braille-translator', 'photo' => 'braille-translator-from-image', 'totext' => 'braille-to-text', 'table' => 'en-g2'],
        'es' => ['name' => 'Español', 'og' => 'es_ES', 'translator' => 'traductor-braille', 'photo' => 'traductor-braille-por-foto', 'totext' => 'braille-a-texto', 'table' => 'es'],
        'fr' => ['name' => 'Français', 'og' => 'fr_FR', 'translator' => 'traducteur-braille', 'photo' => 'traducteur-braille-photo', 'totext' => 'braille-en-texte', 'table' => 'fr'],
        'pt' => ['name' => 'Português', 'og' => 'pt_BR', 'translator' => 'tradutor-braille', 'photo' => 'tradutor-braille-por-foto', 'totext' => 'braille-para-texto', 'table' => 'pt'],
        'de' => ['name' => 'Deutsch', 'og' => 'de_DE', 'translator' => 'braille-uebersetzer', 'photo' => 'blindenschrift-uebersetzer-kamera', 'totext' => 'blindenschrift-in-text', 'table' => 'de'],
        'it' => ['name' => 'Italiano', 'og' => 'it_IT', 'translator' => 'traduttore-braille', 'photo' => 'traduttore-braille-da-foto', 'totext' => 'braille-in-testo', 'table' => 'it'],
        'pl' => ['name' => 'Polski', 'og' => 'pl_PL', 'translator' => 'tlumacz-brajla', 'photo' => 'tlumacz-brajla-ze-zdjecia', 'totext' => 'brajl-na-tekst', 'table' => 'pl'],
        'ru' => ['name' => 'Русский', 'og' => 'ru_RU', 'translator' => 'perevodchik-brajlya', 'photo' => 'perevodchik-brajlya-po-foto', 'totext' => 'rasshifrovka-brajlya', 'table' => 'ru'],
    ],

];

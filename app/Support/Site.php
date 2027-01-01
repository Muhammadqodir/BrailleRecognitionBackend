<?php

namespace App\Support;

/**
 * Addresses of the public site's pages in each language (config/site.php).
 * Pages that come in every language are 'home', 'translator', 'photo', 'totext' and 'contact'.
 */
class Site
{
    public static function base(): string
    {
        return 'https://'.config('site.host');
    }

    /** @return array<string, array<string, string>> */
    public static function locales(): array
    {
        return config('site.locales');
    }

    /** The path of [page] in [locale]: '/', '/es', '/braille-translator', '/es/traductor-braille'. */
    public static function path(string $page, string $locale): string
    {
        $prefix = $locale === 'en' ? '' : '/'.$locale;

        return match ($page) {
            'translator' => $prefix.'/'.self::locales()[$locale]['translator'],
            'photo' => $prefix.'/'.self::locales()[$locale]['photo'],
            'totext' => $prefix.'/'.self::locales()[$locale]['totext'],
            'contact' => $prefix.'/contact',
            default => $prefix === '' ? '/' : $prefix,
        };
    }

    public static function url(string $page, string $locale): string
    {
        return self::base().self::path($page, $locale);
    }

    /** The page (home, translator, photo, totext or contact) the current route shows, if it comes in every language. */
    public static function currentPage(): ?string
    {
        $name = request()->route()?->getName() ?? '';

        return preg_match('/^(home|translator|photo|totext|contact)\./', $name, $m) ? $m[1] : null;
    }
}

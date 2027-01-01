@php
    use App\Support\Site;
    // Pages in every language list all their versions (hreflang), as the pages' own <head> does.
    $locales = array_keys(Site::locales());
@endphp
{{-- Split so neither Blade nor PHP with short_open_tag (as on the server) reads it as a PHP tag. --}}
{!! '<'.'?xml version="1.0" encoding="UTF-8"?'.'>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">
@foreach (['home', 'translator', 'photo', 'totext', 'contact'] as $page)
@foreach ($locales as $l)
  <url>
    <loc>{{ Site::url($page, $l) }}</loc>
    <lastmod>{{ config('site.modified')[$page] }}</lastmod>
@foreach ($locales as $alt)
    <xhtml:link rel="alternate" hreflang="{{ $alt }}" href="{{ Site::url($page, $alt) }}"/>
@endforeach
    <xhtml:link rel="alternate" hreflang="x-default" href="{{ Site::url($page, 'en') }}"/>
  </url>
@endforeach
@endforeach
  <url><loc>{{ Site::base() }}/privacy-policy</loc></url>
  <url><loc>{{ Site::base() }}/terms-of-use</loc></url>
</urlset>

{{--
    The online braille translator (text <-> braille), in every site language.
    The engine is liblouis in a web worker (public/translator/louis-worker.js);
    the page itself is plain HTML so search engines read all of its text.
--}}
@extends('layouts.site')

@php
    use App\Support\Site;
    $loc = app()->getLocale();
    $base = Site::base();
    $start = Site::locales()[$loc]['table'];
    // Dots of the letters on the alphabet chart (the Latin and the Russian alphabet).
    $dots = [
        'a' => '1', 'b' => '12', 'c' => '14', 'd' => '145', 'e' => '15', 'f' => '124', 'g' => '1245', 'h' => '125', 'i' => '24', 'j' => '245',
        'k' => '13', 'l' => '123', 'm' => '134', 'n' => '1345', 'o' => '135', 'p' => '1234', 'q' => '12345', 'r' => '1235', 's' => '234', 't' => '2345',
        'u' => '136', 'v' => '1236', 'w' => '2456', 'x' => '1346', 'y' => '13456', 'z' => '1356',
        'а' => '1', 'б' => '12', 'в' => '2456', 'г' => '1245', 'д' => '145', 'е' => '15', 'ё' => '16', 'ж' => '245', 'з' => '1356', 'и' => '24', 'й' => '12346',
        'к' => '13', 'л' => '123', 'м' => '134', 'н' => '1345', 'о' => '135', 'п' => '1234', 'р' => '1235', 'с' => '234', 'т' => '2345', 'у' => '136',
        'ф' => '124', 'х' => '125', 'ц' => '14', 'ч' => '12345', 'ш' => '156', 'щ' => '1346', 'ъ' => '12356', 'ы' => '2346', 'ь' => '23456', 'э' => '246',
        'ю' => '1256', 'я' => '1246',
    ];
    $cellChar = fn ($d) => mb_chr(0x2800 + array_sum(array_map(fn ($n) => 1 << ($n - 1), str_split($d))));
    // One cell as dots: filled where raised, faint where not.
    $cellSvg = fn ($d) => '<svg viewBox="0 0 12 18" aria-hidden="true">'.implode('', array_map(fn ($p) => sprintf('<circle cx="%d" cy="%d" r="2.3"%s/>', $p[1], $p[2], str_contains($d, (string) $p[0]) ? '' : ' class="o"'), [[1, 3, 3], [2, 3, 9], [3, 3, 15], [4, 9, 3], [5, 9, 9], [6, 9, 15]])).'</svg>';
    $plain = fn ($html) => trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($html), ENT_QUOTES)));
@endphp

@section('title', __('translator.seo_title'))
@section('description', __('translator.seo_description'))

@section('jsonld')
<script type="application/ld+json">
{!! json_encode([
    '@context' => 'https://schema.org',
    '@graph' => [
        [
            '@type' => 'WebApplication',
            'name' => __('translator.app_name'),
            'url' => Site::url('translator', $loc),
            'description' => __('translator.seo_description'),
            'applicationCategory' => 'UtilitiesApplication',
            'operatingSystem' => 'Any',
            'browserRequirements' => 'Requires JavaScript',
            'inLanguage' => $loc,
            'isAccessibleForFree' => true,
            'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'USD'],
            'publisher' => ['@id' => $base.'/#organization'],
        ],
        [
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Braille Translator & Scanner', 'item' => Site::url('home', $loc)],
                ['@type' => 'ListItem', 'position' => 2, 'name' => $plain(__('translator.h1')), 'item' => Site::url('translator', $loc)],
            ],
        ],
        [
            '@type' => 'FAQPage',
            'inLanguage' => $loc,
            'mainEntity' => array_map(fn ($qa) => [
                '@type' => 'Question',
                'name' => $plain($qa[0]),
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $plain($qa[1])],
            ], __('translator.faq', ['photo' => Site::path('photo', $loc)])),
        ],
    ],
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
</script>
@endsection

@section('head')
@include('partials.tool-style')
@include('partials.translator-style')
<style>
.abc{display:grid;grid-template-columns:repeat(auto-fill,minmax(76px,1fr));gap:10px;margin-top:22px}
.abc div{background:var(--surface);border-radius:16px;box-shadow:var(--card-shadow),inset 0 0 0 1px var(--card-line);padding:12px 2px 10px;text-align:center}
.abc svg{width:26px;height:39px;display:block;margin:0 auto 8px}
.abc circle{fill:var(--ink)}
.abc circle.o{fill:var(--line)}
.abc b{font-size:18px}
.abc span{display:block;white-space:nowrap;font-size:11px;color:var(--muted)}
</style>
@endsection

@section('content')
<section class="page-hero center">
  <div class="wrap">
    <h1>{!! __('translator.h1') !!}</h1>
    <p class="lead">{!! __('translator.lead') !!}</p>
  </div>
</section>

<section class="page-body">
  <div class="wrap">
    @include('partials.translator-tool', ['toText' => false, 'sample' => __('translator.sample')])

    <div class="card scan">
      <div>
        <h2>{!! __('translator.scan_h2') !!}</h2>
        <p>{!! __('translator.scan_p') !!}</p>
        <a class="photo-link" href="{{ Site::path('photo', $loc) }}">{!! __('translator.scan_a') !!} <span aria-hidden="true">→</span></a>
        <br><a class="photo-link" href="{{ Site::path('totext', $loc) }}">{{ __('site.nav_totext') }} <span aria-hidden="true">→</span></a>
      </div>
      @include('partials.store-badges')
    </div>
  </div>
</section>

<section class="info">
  <div class="wrap">
    <div class="block">
      <h2>{!! __('translator.how_h2') !!}</h2>
      <div class="steps3">
        @foreach (__('translator.how') as [$h, $p])
          <div class="card"><h3>{!! $h !!}</h3><p>{!! $p !!}</p></div>
        @endforeach
      </div>
    </div>

    <div class="block">
      <h2>{!! __('translator.grades_h2') !!}</h2>
      <div class="doc">{!! __('translator.grades_p') !!}</div>
    </div>

    <div class="block">
      <h2>{!! __('translator.alphabet_h2') !!}</h2>
      <p class="doc">{!! __('translator.alphabet_p') !!}</p>
      <div class="abc">
        @foreach (mb_str_split(__('translator.alphabet')) as $ch)
          @php $d = $dots[$ch] ?? null; @endphp
          @if ($d)
            <div>
              {!! $cellSvg($d) !!}
              <b>{{ mb_strtoupper($ch) }}</b>
              <span>{{ $cellChar($d) }} · {{ implode('-', str_split($d)) }}</span>
            </div>
          @endif
        @endforeach
      </div>
    </div>

    <div class="block faq2">
      <h2>{!! __('translator.faq_h2') !!}</h2>
      @foreach (__('translator.faq', ['photo' => Site::path('photo', $loc)]) as [$q, $a])
        <details><summary>{!! $q !!}</summary><div class="a">{!! $a !!}</div></details>
      @endforeach
    </div>
  </div>
</section>
@endsection

@section('scripts')
@include('partials.translator-script', ['toText' => false])
@endsection

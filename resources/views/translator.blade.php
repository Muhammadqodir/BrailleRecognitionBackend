{{--
    The braille translator: opens as Braille -> Text, for people who have braille and want to
    know what it says; the switch turns it round. Words: lang/xx/translator.php. /braille-to-text
    was this page for a day and redirects here.
--}}
@extends('layouts.site')

@php
    use App\Support\Site;
    $loc = app()->getLocale();
    $base = Site::base();
    $start = Site::locales()[$loc]['table'];
    $links = ['photo' => Site::path('photo', $loc)];
    // Unicode braille as drawn cells: filled where raised, faint where not. Spaces part the words.
    $cellSvg = function (string $ch) {
        $bits = mb_ord($ch) - 0x2800;
        $dots = '';
        foreach ([[3, 3], [3, 9], [3, 15], [9, 3], [9, 9], [9, 15]] as $i => [$x, $y]) {
            $dots .= sprintf('<circle cx="%d" cy="%d" r="2.1"%s/>', $x, $y, $bits >> $i & 1 ? '' : ' class="o"');
        }

        return '<svg viewBox="0 0 12 18" aria-hidden="true">'.$dots.'</svg>';
    };
    $draw = fn (string $s) => implode('', array_map(
        fn ($w) => '<span class="w">'.implode('', array_map($cellSvg, mb_str_split($w))).'</span>', explode(' ', $s)));
    // Braille inside a sentence is drawn too: the system's own braille letters are tiny there.
    $words = fn (string $html) => preg_replace_callback('/[⠁-⣿]+/u', fn ($m) => '<span class="cells in">'.$draw($m[0]).'</span><span class="sr">'.$m[0].'</span>', $html);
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
            'name' => $plain(__('translator.h1')),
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
            ], __('translator.faq', $links)),
        ],
    ],
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
</script>
@endsection

@section('head')
@include('partials.tool-style')
@include('partials.translator-style')
<style>
/* Braille on paper comes first: most people with braille in hand cannot type it. */
.page-body .card.paper{max-width:none;display:flex;align-items:center;justify-content:space-between;gap:16px 24px;flex-wrap:wrap;padding:20px 22px;margin-bottom:20px}
.paper p{font-size:17px;max-width:640px}
.paper b{display:block}
.paper span{color:var(--muted)}
.exs{display:grid;grid-template-columns:1fr 1fr;gap:18px}
.exs .card{padding:24px 26px;display:flex;flex-direction:column;align-items:flex-start;gap:14px}
.cells{display:flex;flex-wrap:wrap;gap:10px 18px}
.cells .w{display:inline-flex;flex-wrap:wrap;gap:6px 5px}
.cells svg{width:18px;height:27px;flex:none}
.cells circle{fill:var(--ink)}
.cells circle.o{opacity:.12}
.cells.in{display:inline-flex;gap:0;vertical-align:-5px}
.cells.in svg{width:13px;height:20px}
.cells.in .w{gap:3px}
.cells.in circle.o{opacity:.18}
.exs b{font-size:20px}
.exs .where{color:var(--muted);font-size:15px;margin-top:-10px}
.exs .chipbtn{height:44px;margin-top:auto}
.signs{display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:10px;margin-top:22px}
.signs div{background:var(--surface);border-radius:16px;box-shadow:var(--card-shadow),inset 0 0 0 1px var(--card-line);padding:14px 12px 14px 14px;display:flex;align-items:center;gap:10px}
.signs b{font-size:17px}
.why{display:grid;grid-template-columns:1fr 1fr;gap:18px}
.why .card{padding:24px 26px}
.why h3{font-size:18px;margin-bottom:6px}
.why p{color:var(--muted);font-size:16px}
.steps3 a{color:var(--brand-ink);font-weight:600;text-decoration:underline}
@media(max-width:760px){.exs,.why{grid-template-columns:1fr}.signs{grid-template-columns:repeat(auto-fill,minmax(138px,1fr))}.signs div{padding:12px}.paper .btn{width:100%;justify-content:center}}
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
    <div class="card paper">
      <p><b>{!! __('translator.paper_t') !!}</b> <span>{!! __('translator.paper_p') !!}</span></p>
      <a class="btn" href="{{ $links['photo'] }}">{!! __('translator.paper_a') !!}</a>
    </div>
    @include('partials.translator-tool', ['toText' => true, 'sample' => __('translator.sample')])

    <div class="card scan">
      <div>
        <h2>Braille Translator &amp; Scanner</h2>
        <p>{!! __('photo.app_line') !!}</p>
      </div>
      @include('partials.store-badges')
    </div>
  </div>
</section>

<section class="info">
  <div class="wrap">
    <div class="block">
      <h2>{!! __('translator.ways_h2') !!}</h2>
      <div class="steps3">
        @foreach (__('translator.ways', $links) as [$h, $p])
          <div class="card"><h3>{!! $h !!}</h3><p>{!! $words($p) !!}</p></div>
        @endforeach
      </div>
    </div>

    <div class="block">
      <h2>{!! __('translator.ex_h2') !!}</h2>
      <div class="exs">
        @foreach (__('translator.examples') as [$cells, $text, $where])
          <div class="card">
            <div class="cells">{!! $draw($cells) !!}</div>
            <b>{{ $text }}</b>
            <span class="where">{!! $where !!}</span>
            <button type="button" class="chipbtn" data-try="{{ $cells }}" aria-label="{{ __('translator.ex_try') }}: {{ $text }}">{{ __('translator.ex_try') }}</button>
          </div>
        @endforeach
      </div>
    </div>

    <div class="block">
      <h2>{!! __('translator.signs_h2') !!}</h2>
      <p class="doc">{!! $words(__('translator.signs_p')) !!}</p>
      <div class="signs">
        @foreach (__('translator.signs') as [$label, $cells])
          <div><span class="cells">{!! $draw($cells) !!}</span><b>{{ $label }}</b></div>
        @endforeach
      </div>
    </div>

    <div class="block">
      <h2>{!! __('translator.why_h2') !!}</h2>
      <div class="why">
        @foreach (__('translator.why') as [$h, $p])
          <div class="card"><h3>{!! $h !!}</h3><p>{!! $words($p) !!}</p></div>
        @endforeach
      </div>
    </div>

    <div class="block faq2">
      <h2>{!! __('translator.faq_h2') !!}</h2>
      @foreach (__('translator.faq', $links) as [$q, $a])
        <details><summary>{!! $q !!}</summary><div class="a">{!! $words($a) !!}</div></details>
      @endforeach
    </div>
  </div>
</section>
@endsection

@section('scripts')
@include('partials.translator-script', ['toText' => true])
@endsection

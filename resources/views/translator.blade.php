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
    // Braille codes: liblouis table list (unicode.dis first, so cells come out as Unicode braille)
    // and, where this liblouis build cannot read braille back itself, the alphabet the worker
    // derives its reading map from.
    $marks = ".,;:?!()\"'-";
    $tables = [
        "en-g2" => ["t" => "unicode.dis,en-ueb-g2.ctb"],
        "en-g1" => ["t" => "unicode.dis,en-ueb-g1.ctb"],
        "es" => ["t" => "unicode.dis,es-g1.ctb", "a" => ["letters" => "abcdefghijklmnopqrstuvwxyzáéíóúüñ", "marks" => $marks."¿¡", "opening" => ["?" => "¿", "!" => "¡"]]],
        "fr" => ["t" => "unicode.dis,fr-bfu-comp6.utb"],
        "pt" => ["t" => "unicode.dis,pt-pt-g1.utb", "a" => ["letters" => "abcdefghijklmnopqrstuvwxyzáàâãçéêíóôõúü", "marks" => $marks]],
        "de" => ["t" => "unicode.dis,de-de-g1.ctb", "a" => ["cells" => ["346" => "ie", "16" => "au", "126" => "eu", "146" => "ei", "1456" => "ch", "156" => "sch", "34" => "äu", "23456" => "st"], "groups" => ["sch", "äu", "au", "eu", "ei", "ie", "ch", "st"], "letters" => "abcdefghijklmnopqrstuvwxyzäöüß", "marks" => $marks]],
        "it" => ["t" => "unicode.dis,it-it-comp6.utb", "a" => ["letters" => "abcdefghijklmnopqrstuvwxyzàèéìíòóùú", "marks" => $marks]],
        "nl" => ["t" => "unicode.dis,nl-NL-g0.utb", "a" => ["letters" => "abcdefghijklmnopqrstuvwxyzëïéèäöü", "marks" => $marks]],
        "pl" => ["t" => "unicode.dis,Pl-Pl-g1.utb", "a" => ["letters" => "abcdefghijklmnopqrstuvwxyząćęłńóśźż", "marks" => $marks]],
        "lv" => ["t" => "unicode.dis,Lv-Lv-g1.utb", "a" => ["letters" => "abcdefghijklmnopqrstuvwxyzāčēģīķļņšūž", "marks" => $marks]],
        "el" => ["t" => "unicode.dis,el.ctb", "a" => ["letters" => "αβγδεζηθικλμνξοπρστυφχψωάέήίόύώϊϋΐΰς", "marks" => $marks]],
        "ru" => ["t" => "unicode.dis,ru-ru-g1.utb", "a" => ["letters" => "абвгдеёжзийклмнопрстуфхцчшщъыьэюя", "marks" => $marks]],
        "ar" => ["t" => "unicode.dis,ar-ar-g1.utb", "a" => ["letters" => "ابتثجحخدذرزسشصضطظعغفقكلمنهويءآأإؤئىة", "marks" => $marks]],
    ];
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
<style>
.tool{max-width:1040px;margin:0 auto;padding:22px}
.bar{display:flex;flex-wrap:wrap;gap:12px;align-items:center;margin-bottom:18px}
.bar select{appearance:none;-webkit-appearance:none;height:46px;padding:0 44px 0 16px;border-radius:14px;border:1px solid var(--line);background:var(--field) url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%2355687A' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m6 9 6 6 6-6'/%3E%3C/svg%3E") no-repeat right 14px center/18px;color:var(--ink);font:inherit;font-size:15px;font-weight:500;cursor:pointer;max-width:100%}
.seg{display:inline-flex;padding:4px;border-radius:14px;background:var(--alt);gap:4px}
.seg button{height:38px;padding:0 16px;border:0;border-radius:10px;background:transparent;color:var(--muted);font:inherit;font-size:15px;font-weight:600;cursor:pointer}
.seg button[aria-pressed="true"]{background:var(--surface);color:var(--ink);box-shadow:0 1px 4px rgba(0,0,0,.12)}
.icon-btn{width:40px;height:40px;border-radius:12px;border:0;background:var(--alt);color:var(--ink);display:grid;place-items:center;cursor:pointer}
.icon-btn svg{width:20px;height:20px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
.panes{display:grid;grid-template-columns:1fr 1fr;gap:16px}
.pane{position:relative;border-radius:18px;background:var(--field);box-shadow:inset 0 0 0 1px var(--line);display:flex;flex-direction:column;min-height:260px}
.pane.out{background:var(--alt);box-shadow:none}
.pane label,.pane .lab{display:block;padding:14px 18px 0;font-size:13px;font-weight:600;color:var(--muted);letter-spacing:.02em;text-transform:uppercase}
.pane textarea,.pane output{flex:1;width:100%;border:0;background:transparent;color:var(--ink);font:inherit;font-size:19px;line-height:1.55;padding:10px 18px 56px;resize:none;outline:none;white-space:pre-wrap;overflow-wrap:anywhere;min-height:200px}
.pane:focus-within{box-shadow:inset 0 0 0 2px var(--brand)}
.pane.out:focus-within{box-shadow:none}
.braille-font{font-family:"Apple Braille","Segoe UI Symbol","Noto Sans Symbols 2","DejaVu Sans",sans-serif;font-size:30px!important;line-height:1.45!important;letter-spacing:.06em}
#out.dots-view{display:block}
#out .w{display:inline-flex;align-items:flex-start;margin:0 18px 14px 0}
#out .c{width:18px;height:27px;margin-right:5px;flex:none}
#out .c circle{fill:var(--ink)}
#out .c circle.o{fill:var(--ink);opacity:.12}
#out .t{font-size:19px;line-height:27px}
.sr{position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0);white-space:nowrap}
.pane .acts{position:absolute;right:12px;bottom:12px;display:flex;gap:8px}
.chipbtn{height:34px;padding:0 14px;border-radius:999px;border:0;background:var(--surface);color:var(--ink);font:inherit;font-size:14px;font-weight:600;cursor:pointer;box-shadow:var(--card-shadow),inset 0 0 0 1px var(--card-line)}
.status{min-height:22px;margin-top:10px;font-size:14px;color:var(--muted)}
.pad{display:none;margin-top:16px;padding:16px;border-radius:18px;background:var(--alt);align-items:center;gap:20px;flex-wrap:wrap}
.pad.on{display:flex}
.dots{display:grid;grid-template-columns:repeat(2,52px);grid-template-rows:repeat(3,52px);grid-auto-flow:column;gap:8px}
.dots button{border-radius:50%;border:2px solid var(--line);background:var(--surface);color:var(--muted);font:inherit;font-weight:700;font-size:15px;cursor:pointer}
.dots button[aria-pressed="true"]{background:var(--brand);border-color:var(--brand);color:#fff}
.pad .keys{display:flex;flex-wrap:wrap;gap:8px}
.pad .keys .btn{height:44px}
.pad p{flex-basis:100%;font-size:14px;color:var(--muted)}
.page-body .card.scan{margin-top:32px}
.scan{max-width:1040px;margin:28px auto 0;padding:28px 30px;display:flex;gap:24px;align-items:center;justify-content:space-between;flex-wrap:wrap}
.scan h2{font-size:24px;margin-bottom:6px}
.scan p{color:var(--muted);max-width:560px}
.scan .photo-link{display:inline-flex;align-items:center;min-height:44px;font-weight:600;color:var(--brand-ink)}
.faq2 .a a{color:var(--brand-ink);text-decoration:underline}
.info{padding:30px 0 100px}
.info .block{max-width:820px;margin:0 auto 70px}
.info h2{font-size:clamp(26px,3.4vw,36px);margin-bottom:22px}
.info .doc p{margin-bottom:14px}
.steps3{display:grid;gap:14px;counter-reset:s}
.steps3 .card{padding:22px 24px 22px 70px;position:relative}
.steps3 .card:before{counter-increment:s;content:counter(s);position:absolute;left:22px;top:22px;width:32px;height:32px;border-radius:50%;background:var(--grad);color:#fff;display:grid;place-items:center;font-family:Poppins,system-ui,sans-serif;font-weight:700;font-size:15px}
.steps3 h3{font-size:18px;margin-bottom:6px}
.steps3 p{color:var(--muted);font-size:16px}
.abc{display:grid;grid-template-columns:repeat(auto-fill,minmax(76px,1fr));gap:10px;margin-top:22px}
.abc div{background:var(--surface);border-radius:16px;box-shadow:var(--card-shadow),inset 0 0 0 1px var(--card-line);padding:12px 8px 10px;text-align:center}
.abc svg{width:26px;height:39px;display:block;margin:0 auto 8px}
.abc circle{fill:var(--ink)}
.abc circle.o{fill:var(--line)}
.abc b{font-size:18px}
.abc span{display:block;font-size:12px;color:var(--muted)}
.faq2 details{background:var(--surface);border-radius:var(--r-md);box-shadow:var(--card-shadow),inset 0 0 0 1px var(--card-line);margin-bottom:12px}
.faq2 summary{list-style:none;cursor:pointer;padding:20px 24px;font-weight:600;font-size:17px;display:flex;justify-content:space-between;gap:16px;align-items:center}
.faq2 summary::-webkit-details-marker{display:none}
.faq2 summary:after{content:"+";flex:none;width:28px;height:28px;border-radius:50%;display:grid;place-items:center;background:var(--brand-soft);color:var(--brand-ink);font-size:19px}
.faq2 details[open] summary:after{content:"–"}
.faq2 .a{padding:0 24px 20px;color:var(--muted)}
.stores{display:flex;gap:10px;flex-wrap:wrap}
.store{display:inline-flex;align-items:center;gap:9px;height:50px;padding:0 18px 0 14px;border-radius:13px;background:#000;color:#fff;box-shadow:inset 0 0 0 1px rgba(255,255,255,.14)}
@media(prefers-color-scheme:dark){.store{background:#fff;color:#000;box-shadow:none}}
.store svg{width:23px;height:23px;fill:currentColor;flex:none}
.store small{display:block;font-size:10px;opacity:.8;line-height:1.1}
.store b{display:block;font-size:17px;font-weight:600;line-height:1.15}
@media(max-width:760px){
  .tool{padding:14px}
  .panes{grid-template-columns:1fr}
  .pane{min-height:180px}.pane textarea,.pane output{min-height:140px}
  .bar select{flex:1 1 100%}
  .scan{padding:24px 22px}
}
</style>
@endsection

@section('content')
<section class="page-hero center">
  <div class="wrap">
    <h1>{!! __('translator.h1') !!}</h1>
    <p class="lead">{!! __('translator.lead') !!}</p>
  </div>
</section>

<section class="page-body" style="padding-bottom:40px">
  <div class="wrap">
    <div class="card tool" id="tool" data-start="{{ $start }}">
      <div class="bar">
        <label class="sr" for="table" style="position:absolute;left:-9999px">{{ __('translator.language') }}</label>
        <select id="table">
          @foreach (__('translator.tables') as $id => $name)
            <option value="{{ $id }}" @selected($id === $start)>{{ $name }}</option>
          @endforeach
        </select>
        <div class="seg" role="group">
          <button type="button" id="toB" aria-pressed="true">{!! __('translator.to_braille') !!}</button>
          <button type="button" id="toT" aria-pressed="false">{!! __('translator.to_text') !!}</button>
        </div>
        <button type="button" class="icon-btn" id="swap" aria-label="{{ __('translator.swap') }}" title="{{ __('translator.swap') }}"><svg viewBox="0 0 24 24"><path d="M7 4 3 8l4 4M3 8h14M17 20l4-4-4-4M21 16H7"/></svg></button>
      </div>
      <div class="panes">
        <div class="pane">
          <label for="src" id="srcLab">{{ __('translator.text') }}</label>
          <textarea id="src" spellcheck="false" placeholder="{{ __('translator.text_placeholder') }}">{{ __('translator.sample') }}</textarea>
          <div class="acts"><button type="button" class="chipbtn" id="clear">{{ __('translator.clear') }}</button></div>
        </div>
        <div class="pane out">
          <span class="lab" id="outLab">{{ __('translator.braille') }}</span>
          <output id="out" class="braille-font" for="src" aria-live="polite"></output>
          <div class="acts"><button type="button" class="chipbtn" id="copy">{{ __('translator.copy') }}</button></div>
        </div>
      </div>
      <div class="status" id="status" role="status">{{ __('translator.loading') }}</div>
      <div class="pad" id="pad">
        <div class="dots" id="dots">
          @foreach ([1, 2, 3, 4, 5, 6] as $d)
            <button type="button" data-d="{{ $d }}" aria-pressed="false" aria-label="{{ __('translator.dot') }} {{ $d }}">{{ $d }}</button>
          @endforeach
        </div>
        <div class="keys">
          <button type="button" class="btn" id="padAdd">{{ __('translator.pad_add') }}</button>
          <button type="button" class="chipbtn" id="padSpace" style="height:44px">{{ __('translator.pad_space') }}</button>
          <button type="button" class="chipbtn" id="padDel" style="height:44px">{{ __('translator.pad_delete') }}</button>
        </div>
        <p>{{ __('translator.pad_hint') }}</p>
      </div>
    </div>

    <div class="card scan">
      <div>
        <h2>{!! __('translator.scan_h2') !!}</h2>
        <p>{!! __('translator.scan_p') !!}</p>
        <a class="photo-link" href="{{ Site::path('photo', $loc) }}">{!! __('translator.scan_a') !!} <span aria-hidden="true">→</span></a>
      </div>
      <div class="stores">
        <a class="store" href="https://apps.apple.com/app/id1669110413" target="_blank"><svg viewBox="0 0 24 24"><path d="M18.71 19.5c-.83 1.24-1.71 2.45-3.05 2.47-1.34.03-1.77-.79-3.29-.79-1.53 0-2 .77-3.27.82-1.31.05-2.3-1.32-3.14-2.53C4.25 17 2.94 12.45 4.7 9.39c.87-1.52 2.43-2.48 4.12-2.51 1.28-.02 2.5.87 3.29.87.78 0 2.26-1.07 3.81-.91.65.03 2.47.26 3.64 1.98-.09.06-2.17 1.28-2.15 3.81.03 3.02 2.65 4.03 2.68 4.04-.03.07-.42 1.44-1.38 2.83M13 3.5c.73-.83 1.94-1.46 2.94-1.5.13 1.17-.34 2.35-1.04 3.19-.69.85-1.83 1.51-2.95 1.42-.15-1.15.41-2.35 1.05-3.11z"/></svg><span><small>{!! __('site.appstore_small') !!}</small><b>{!! __('site.appstore') !!}</b></span></a>
        <a class="store" href="https://play.google.com/store/apps/details?id=uz.mq.braillerecognition" target="_blank"><svg viewBox="0 0 24 24"><path d="M3.6 1.8 13.8 12 3.6 22.2c-.4-.2-.6-.6-.6-1.1V2.9c0-.5.2-.9.6-1.1zm11.6 11.6 2.5 2.5-11.3 6.4 8.8-8.9zm3.9-3.9 3 1.7c.8.5.8 1.6 0 2.1l-3 1.7-2.7-2.7 2.7-2.8zM6.4 1.7l11.3 6.4-2.5 2.5-8.8-8.9z"/></svg><span><small>{!! __('site.play_small') !!}</small><b>{!! __('site.play') !!}</b></span></a>
      </div>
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
<script>
(() => {
  const TABLES = {!! json_encode($tables, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS) !!};
  const L = {!! json_encode(['text' => __('translator.text'), 'braille' => __('translator.braille'), 'tp' => __('translator.text_placeholder'), 'bp' => __('translator.braille_placeholder'), 'copied' => __('translator.copied'), 'copy' => __('translator.copy'), 'error' => __('translator.error'), 'loading' => __('translator.loading')], JSON_UNESCAPED_UNICODE) !!};
  const $ = id => document.getElementById(id);
  const src = $('src'), out = $('out'), sel = $('table'), status = $('status'), pad = $('pad');
  let back = false, worker = null, ready = false, seq = 0, latest = 0, timer = 0;

  try { const t = localStorage.getItem('brailleTable'); if (t && TABLES[t]) sel.value = t; } catch (e) {}

  function start() {
    if (worker) return;
    worker = new Worker('/translator/louis-worker.js');
    worker.onmessage = e => {
      const m = e.data;
      if (m.ready) { ready = true; status.textContent = ''; run(); return; }
      if (m.dead) { worker.terminate(); worker = null; ready = false; }
      if (m.id !== latest) return;
      if (m.out === null) { status.textContent = L.error; return; }
      status.textContent = '';
      show(m.out);
    };
    worker.onerror = () => { status.textContent = L.error; };
  }
  // Braille output is drawn as dot cells (system braille glyphs are small and faint). The cells
  // also stay on the page as text, for copying and for screen readers.
  const POS = [[5, 5], [5, 15], [5, 25], [15, 5], [15, 15], [15, 25]];
  const esc = s => s.replace(/&/g, '&amp;').replace(/</g, '&lt;');
  const svgCell = ch => {
    const b = ch.codePointAt(0) - 0x2800;
    return '<svg class="c" viewBox="0 0 20 30" aria-hidden="true">' +
      POS.map(([x, y], i) => `<circle cx="${x}" cy="${y}" r="3.4"${b >> i & 1 ? '' : ' class="o"'}/>`).join('') + '</svg>';
  };
  let last = '';
  function show(s) {
    last = s;
    if (back || !s) { out.classList.remove('dots-view'); out.textContent = s; return; }
    out.classList.add('dots-view');
    const words = s.split(/\s+/).filter(Boolean).map(w =>
      '<span class="w">' + [...w].map(ch => /[⠀-⣿]/.test(ch) ? svgCell(ch) : `<span class="t">${esc(ch)}</span>`).join('') + '</span>');
    out.innerHTML = words.join('') + `<span class="sr">${esc(s)}</span>`;
  }
  function run() {
    if (!src.value) { show(''); return; }
    if (!ready) { start(); status.textContent = L.loading; return; }
    latest = ++seq;
    const c = TABLES[sel.value];
    worker.postMessage({ id: latest, back, table: c.t, alphabet: back ? (c.a || null) : null, text: src.value });
  }
  const soon = () => { clearTimeout(timer); timer = setTimeout(run, 120); };

  function setMode(toText) {
    back = toText;
    $('toB').setAttribute('aria-pressed', String(!back));
    $('toT').setAttribute('aria-pressed', String(back));
    $('srcLab').textContent = back ? L.braille : L.text;
    $('outLab').textContent = back ? L.text : L.braille;
    src.placeholder = back ? L.bp : L.tp;
    src.classList.toggle('braille-font', back);
    out.classList.toggle('braille-font', !back);
    pad.classList.toggle('on', back);
  }
  $('toB').onclick = () => { if (back) { setMode(false); src.value = ''; show(''); src.focus(); } };
  $('toT').onclick = () => { if (!back) { setMode(true); src.value = ''; show(''); src.focus(); } };
  $('swap').onclick = () => { const o = last; setMode(!back); src.value = o; run(); };
  $('clear').onclick = () => { src.value = ''; show(''); src.focus(); };
  $('copy').onclick = async e => {
    try { await navigator.clipboard.writeText(last); e.target.textContent = L.copied; setTimeout(() => e.target.textContent = L.copy, 1400); } catch (err) {}
  };
  sel.onchange = () => { try { localStorage.setItem('brailleTable', sel.value); } catch (e) {} run(); };
  src.addEventListener('input', soon);

  // Writing braille: tap the six dots, or press F D S J K L together (dots 1-6), like a braille keyboard.
  const dotBtns = [...document.querySelectorAll('#dots button')];
  const cellOf = ds => String.fromCharCode(0x2800 + ds.reduce((m, d) => m | (1 << (d - 1)), 0));
  function insert(s) {
    const a = src.selectionStart ?? src.value.length, b = src.selectionEnd ?? a;
    src.value = src.value.slice(0, a) + s + src.value.slice(b);
    src.selectionStart = src.selectionEnd = a + s.length;
    soon();
  }
  dotBtns.forEach(b => b.onclick = () => b.setAttribute('aria-pressed', String(b.getAttribute('aria-pressed') !== 'true')));
  $('padAdd').onclick = () => {
    const ds = dotBtns.filter(b => b.getAttribute('aria-pressed') === 'true').map(b => +b.dataset.d);
    if (!ds.length) return;
    insert(cellOf(ds)); dotBtns.forEach(b => b.setAttribute('aria-pressed', 'false'));
  };
  $('padSpace').onclick = () => insert(' ');
  $('padDel').onclick = () => { const a = src.selectionStart; if (a > 0) { src.value = src.value.slice(0, a - 1) + src.value.slice(a); src.selectionStart = src.selectionEnd = a - 1; soon(); } };
  const KEY = { f: 1, d: 2, s: 3, j: 4, k: 5, l: 6 };
  let held = new Set(), chord = new Set();
  src.addEventListener('keydown', e => {
    if (!back || e.ctrlKey || e.metaKey || e.altKey) return;
    const d = KEY[e.key.toLowerCase()];
    if (d) { e.preventDefault(); held.add(d); chord.add(d); }
  });
  src.addEventListener('keyup', e => {
    const d = KEY[e.key.toLowerCase()];
    if (!back || !d) return;
    held.delete(d);
    if (!held.size && chord.size) { insert(cellOf([...chord])); chord = new Set(); }
  });

  // The engine loads once the page is idle, or at the first keystroke.
  (window.requestIdleCallback || (f => setTimeout(f, 800)))(start);
  run();
})();
</script>
@endsection

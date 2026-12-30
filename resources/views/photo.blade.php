{{--
    The photo translator: a photo of braille -> text, in every site language.
    Reading happens on the server (PhotoTranslatorController); this page only
    ever gets the text, the braille and where each letter sits. All of the
    page's text is plain HTML, whatever the visitor's limit.
--}}
@extends('layouts.site')

@php
    use App\Support\Site;
    $loc = app()->getLocale();
    $base = Site::base();
    $links = ['translator' => Site::path('translator', $loc), 'privacy' => route('privacy.policy')];
    $plain = fn ($html) => trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($html), ENT_QUOTES)));
    $errors = __('photo.err');
    // The real example, when there is one: a photo we own and the service's own answer for it.
    $example = is_file(resource_path('data/photo-example.json')) ? json_decode(file_get_contents(resource_path('data/photo-example.json')), true) : null;
    $codeCell = '<svg viewBox="0 0 12 18" aria-hidden="true"><circle cx="3" cy="3" r="2.3"/><circle cx="9" cy="3" r="2.3"/><circle cx="3" cy="9" r="2.3"/><circle cx="9" cy="9" r="2.3" opacity=".25"/><circle cx="3" cy="15" r="2.3" opacity=".25"/><circle cx="9" cy="15" r="2.3"/></svg>';
@endphp

@section('title', __('photo.seo_title'))
@section('description', __('photo.seo_description'))

@section('jsonld')
<script type="application/ld+json">
{!! json_encode([
    '@context' => 'https://schema.org',
    '@graph' => [
        [
            '@type' => 'WebApplication',
            'name' => __('photo.app_name'),
            'url' => Site::url('photo', $loc),
            'description' => __('photo.seo_description'),
            'applicationCategory' => 'UtilitiesApplication',
            'operatingSystem' => 'Any',
            'browserRequirements' => 'Requires JavaScript',
            'inLanguage' => $loc,
            'publisher' => ['@id' => $base.'/#organization'],
        ],
        [
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Braille Translator & Scanner', 'item' => Site::url('home', $loc)],
                ['@type' => 'ListItem', 'position' => 2, 'name' => $plain(__('photo.h1')), 'item' => Site::url('photo', $loc)],
            ],
        ],
        [
            '@type' => 'FAQPage',
            'inLanguage' => $loc,
            'mainEntity' => array_map(fn ($qa) => [
                '@type' => 'Question',
                'name' => $plain($qa[0]),
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $plain($qa[1])],
            ], __('photo.faq', $links)),
        ],
    ],
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}
</script>
@endsection

@section('head')
@include('partials.tool-style')
<style>
@include('partials.tips-style')[hidden]{display:none!important}
.page-hero h1{max-width:900px;margin-left:auto;margin-right:auto}
.tool{scroll-margin-top:80px}
.bar{justify-content:space-between}
.bar select{min-width:min(300px,100%)}
#left{display:inline-flex;align-items:center;min-height:46px;padding:0 18px;border-radius:14px;background:var(--alt);font-size:15px;font-weight:600}
.pane{min-height:400px;min-width:0}
.pane .lab{letter-spacing:.02em;line-height:1.5}
.pane .lab:focus{outline:none}
#drop{box-shadow:none;border:2px dashed color-mix(in srgb,var(--muted) 55%,transparent);transition:background .15s,border-color .15s}
#drop.has{border:2px solid var(--line)}
#drop.over{border-color:var(--brand-ink);background:var(--brand-soft)}
#drop:focus-within{box-shadow:none}
.up{flex:1;display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;padding:14px 26px 26px}
.up .ico{width:72px;height:72px;margin-bottom:20px;border-radius:22px;background:var(--brand-soft);color:var(--brand-ink);display:grid;place-items:center}
.up .ico svg{width:36px;height:36px}
.line{fill:none;stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}
.picks{display:flex;flex-wrap:wrap;gap:12px;justify-content:center}
.picks .btn{height:auto;min-height:50px;padding:10px 26px;font-size:16px;white-space:normal;background:linear-gradient(90deg,#007AA7,#005F83)}
.picks .btn.second{background:var(--surface);color:var(--ink);box-shadow:var(--card-shadow),inset 0 0 0 1px var(--muted)}
.up p{margin-top:14px;font-size:14px;color:var(--muted)}
#cam-pick{display:none}
@media(pointer:coarse){#cam-pick{display:inline-flex}.up .mouse{display:none}}
.shot{padding:12px 16px 20px}
@media(min-width:761px){.shot{position:sticky;top:72px}}
.ph{position:relative;margin:0 auto;border-radius:16px;overflow:hidden;background:var(--alt)}
.busy .ph{box-shadow:0 8px 20px rgba(0,0,0,.12)}
.busy .ph:after{content:"";position:absolute;inset:0;border:2px solid #009AD1;border-radius:16px;pointer-events:none}
.ph img{display:block;width:100%;height:100%}
.ph canvas{position:absolute;inset:0;width:100%;height:100%}
#zoom{position:absolute;inset:0;width:100%;height:100%;padding:0;border:0;border-radius:16px;background:none;color:#fff;cursor:zoom-in}
#zoom span{position:absolute;right:10px;bottom:10px;width:44px;height:44px;border-radius:50%;display:grid;place-items:center;background:rgba(11,26,36,.78);transition:background .15s}
#zoom:hover span{background:#007AA7}
.tool #zoom:focus-visible{outline-offset:-3px}
#zoom svg,.viewer svg{width:22px;height:22px}
.viewer{position:fixed;inset:0;width:100vw;width:100dvw;height:100vh;height:100dvh;max-width:none;max-height:none;margin:0;padding:0;border:0;overflow:hidden;background:#0B1A24;color:#fff}
.viewer::backdrop{background:#0B1A24}
.viewer .area{position:absolute;inset:0;overflow:hidden;touch-action:none;user-select:none;-webkit-user-select:none;cursor:zoom-in}
.viewer .area.in{cursor:grab}.viewer .area.in:active{cursor:grabbing}
.viewer img{position:absolute;left:0;top:0;max-width:none;pointer-events:none}
.viewer canvas{position:absolute;inset:0;width:100%;height:100%;pointer-events:none}
.viewer .ctl{position:absolute;right:max(16px,env(safe-area-inset-right));display:flex;gap:10px}
.viewer .top{top:max(16px,env(safe-area-inset-top))}
.viewer .bot{bottom:max(16px,env(safe-area-inset-bottom))}
.viewer button{width:48px;height:48px;padding:0;border:0;border-radius:50%;display:grid;place-items:center;background:#fff;color:#0B1B2B;box-shadow:0 4px 16px rgba(0,0,0,.35);cursor:pointer}
.viewer button:disabled{background:#8A98A3;cursor:default}
.viewer button:focus-visible{outline:3px solid #6CC5EC;outline-offset:3px}
.shot figcaption{margin-top:10px;font-size:14px;color:var(--muted);overflow-wrap:anywhere;text-align:center}
.stage{display:flex;flex-direction:column;align-items:center;margin-top:24px;font-size:15px;text-align:center}
.stage p{display:flex;align-items:center;gap:10px;min-height:22px}
.stage svg{width:18px;height:18px;flex:none}
.stage .spin{animation:spin 1.1s linear infinite}
@keyframes spin{to{transform:rotate(1turn)}}
@media(prefers-reduced-motion:reduce){.stage .spin{animation-duration:4s}}
.stage .track{width:160px;height:3px;margin-top:12px;border-radius:2px;overflow:hidden;background:rgba(0,154,209,.12)}
.stage .track i{display:block;height:100%;background:#009AD1;transform-origin:0 0;transform:scaleX(0)}
.head{display:flex;flex-wrap:wrap;gap:8px 12px;align-items:center;justify-content:space-between;padding:14px 16px 0 18px}
.pane .head .lab{padding:0}
.how .seg{background:var(--surface)}
.how .seg button{min-height:44px;padding:0 14px;font-size:14px}
.how .seg button[aria-pressed="true"]{background:var(--brand-soft);color:var(--ink);box-shadow:none}
.wait{flex:1;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:16px;padding:18px;text-align:center;color:var(--muted)}
.wait .dotcell{width:44px;height:66px}
.wait .dotcell circle{fill:var(--ink);opacity:.14}
.wait .alert{margin:0;text-align:left}
.res{flex:1;display:flex;flex-direction:column;padding:0 18px 16px}
.how{display:flex;flex-wrap:wrap;gap:8px 12px;align-items:center;justify-content:space-between;margin-top:8px}
.how .meta{flex:1 1 230px;display:flex;flex-wrap:wrap;align-items:center;gap:4px 10px;min-width:0;font-size:14px;color:var(--muted)}
.how .meta label{flex:none}
.how select{flex:1 1 190px;min-width:0;max-width:320px;height:44px;padding:0 38px 0 14px;appearance:none;-webkit-appearance:none;border:1px solid var(--line);border-radius:14px;background:var(--surface) url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%2355687A' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m6 9 6 6 6-6'/%3E%3C/svg%3E") no-repeat right 12px center/16px;color:var(--ink);font:inherit;font-size:15px;font-weight:600;text-overflow:ellipsis;cursor:pointer}
.how select:disabled{opacity:1;background-image:none;padding-right:14px;cursor:default}
#text,#brl{transition:opacity .15s}
.rereading #text,.rereading #brl{opacity:.45}
.res .alert{margin:14px 0 0;font-size:15px;background:var(--warn-bg);color:var(--warn-ink)}
.txt{white-space:pre-wrap;overflow-wrap:anywhere;font-size:19px;line-height:1.6;padding:14px 0 18px}
.dots-view{padding:16px 0 4px}
.res .acts{position:static;margin-top:auto;flex-wrap:wrap;justify-content:flex-end}
.chipbtn{min-height:44px;padding:0 18px}
.scan .app p{margin:0}
.appbox{display:flex;gap:28px;align-items:center;justify-content:space-between;flex-wrap:wrap}
.appbox>div:first-child{flex:1 1 320px}
.appbox h2{font-size:28px;margin-bottom:12px}
.appbox h2:focus{outline:none}
.appbox p{margin-bottom:14px;color:var(--muted)}
.appbox p strong{color:var(--ink)}
.appbox .stores{margin-top:22px}
.appbox .qr{text-align:center;font-size:14px;color:var(--muted);max-width:190px}
.appbox .qr img{background:#fff;padding:12px;border-radius:18px;margin:0 auto 10px;width:170px;height:170px;box-shadow:var(--card-shadow)}
@media(pointer:coarse){.appbox .qr{display:none}}
.codes{display:grid;grid-template-columns:repeat(auto-fill,minmax(230px,1fr));gap:10px;list-style:none;padding:0;margin-top:22px}
.codes li{overflow-wrap:anywhere;min-width:0;display:flex;align-items:center;gap:12px;padding:14px 16px;border-radius:16px;background:var(--surface);box-shadow:var(--card-shadow),inset 0 0 0 1px var(--card-line);font-size:15px;font-weight:500;line-height:1.35}
.codes svg{width:14px;height:21px;flex:none;fill:var(--brand-ink)}
.ex{display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-top:18px;align-items:start}
.ex img{width:100%;height:auto;border-radius:18px}
.ex .txt{padding:14px 18px;border-radius:18px;background:var(--alt)}
input:focus-visible+.btn,.tool button:focus-visible,.tool select:focus-visible,.store:focus-visible,.faq2 summary:focus-visible{outline:3px solid var(--brand-ink);outline-offset:3px}
@media(max-width:760px){
  .page-hero{padding:30px 0 22px}
  .page-hero h1{font-size:clamp(28px,8vw,40px);margin-bottom:12px}
  .page-body .tool{padding:14px}
  .bar{margin-bottom:14px}#codeBox{flex:1 1 100%;min-width:0}.bar select{width:100%;min-width:0;text-overflow:ellipsis}
  #left{flex:1 1 100%;justify-content:center;min-height:40px}
  .pane{min-height:0}#outPane{min-height:200px;scroll-margin-top:76px}
  .up{padding:10px 16px 20px}.up .ico{width:56px;height:56px;border-radius:18px;margin-bottom:14px}.up .ico svg{width:28px;height:28px}
  .picks,.picks span,.picks .btn{width:100%}
  .res .acts .chipbtn{flex:1 1 auto}
  .how .meta{flex:1 1 100%}.how select{max-width:none}
  .page-body .appbox{padding:10px 8px}
  .codes{grid-template-columns:repeat(auto-fill,minmax(150px,1fr))}.codes li{padding:12px;font-size:14px}
  .ex{grid-template-columns:1fr}
}
</style>
@endsection

@section('content')
<main>
<section class="page-hero center">
  <div class="wrap">
    <h1>{!! __('photo.h1') !!}</h1>
    <p class="lead">{!! __('photo.lead') !!}</p>
  </div>
</section>

<section class="page-body">
  <div class="wrap">
    <div class="card tool" id="tool">
      @if ($on && $left > 0)
      <div id="work">
        <div class="bar">
          <div id="codeBox"><label class="sr" for="code">{!! __('photo.code') !!}</label><select id="code">
            <option value="auto">{{ __('photo.code') }}: {{ __('photo.auto') }}</option>
            @foreach (__('photo.langs') as $id => $name)
              <option value="{{ $id }}">{{ $name }}</option>
            @endforeach
          </select></div>
          <div id="left">{!! __('photo.left', ['n' => $left]) !!}</div>
        </div>
        <div class="panes">
          <div class="pane" id="drop">
            <span class="lab">{!! __('photo.photo') !!}</span>
            <div class="up" id="up">
              <span class="ico"><svg class="line" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="3.5"/><circle cx="8.6" cy="9.4" r="1.7"/><path d="m4 17.5 4.6-4.4 3.3 3 3.6-4 5 5"/></svg></span>
              <div class="picks">
                <span><input class="sr" type="file" id="file" accept="image/jpeg,image/png,image/webp,image/heic,image/heif" aria-describedby="types left"><label class="btn" for="file">{!! __('photo.pick') !!}</label></span>
                <span id="cam-pick"><input class="sr" type="file" id="cam" accept="image/*" capture="environment" aria-describedby="left"><label class="btn second" for="cam">{!! __('photo.camera') !!}</label></span>
              </div>
              <p><span class="mouse">{!! __('photo.drop') !!} · </span><span id="types">{!! __('photo.types') !!}</span></p>
            </div>
            <figure class="shot" id="mark" hidden>
              <div class="ph"><img id="shot" alt="{{ __('photo.marked') }}"><canvas id="cells" aria-hidden="true"></canvas><button type="button" id="zoom" aria-label="{{ __('photo.open') }}" title="{{ __('photo.open') }}" hidden><span><svg class="line" viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m15.5 15.5 5 5M10.5 7.8v5.4M7.8 10.5h5.4"/></svg></span></button></div>
              <figcaption id="cap" hidden></figcaption>
              <div class="stage" id="stage" hidden>
                <p><svg id="spin" class="spin" viewBox="0 0 18 18" aria-hidden="true"><circle cx="9" cy="9" r="6" fill="none" stroke="#009AD1" stroke-width="2" stroke-linecap="round" stroke-dasharray="26 12"/></svg><svg id="tickd" viewBox="0 0 24 24" aria-hidden="true" hidden><path fill="#009AD1" d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zM9.29 16.29 5.7 12.7a.996.996 0 1 1 1.41-1.41L10 14.17l6.88-6.88a.996.996 0 1 1 1.41 1.41l-7.59 7.59a.996.996 0 0 1-1.41 0z"/></svg><span id="stageT" role="status"></span></p>
                <div class="track" aria-hidden="true"><i id="bar"></i></div>
              </div>
            </figure>
          </div>

          <div class="pane out" id="outPane">
            <div class="head">
              <h2 class="lab" id="resH" tabindex="-1">{!! __('photo.result') !!}</h2>
            </div>
            <div class="wait" id="wait">
              <svg class="dotcell" id="cell" viewBox="0 0 20 30" aria-hidden="true"><circle cx="5" cy="5" r="3.4"/><circle cx="5" cy="15" r="3.4"/><circle cx="5" cy="25" r="3.4"/><circle cx="15" cy="5" r="3.4"/><circle cx="15" cy="15" r="3.4"/><circle cx="15" cy="25" r="3.4"/></svg>
              <p id="empty">{!! __('photo.empty') !!}</p>
              <p id="status" role="status"></p>
              <div id="check"></div>
              <div id="error" role="alert"></div>
            </div>
            <div class="res" id="res" hidden>
              <div class="how">
                <div class="meta"><label for="readAs">{{ trim(str_replace(':code', '', __('photo.read_as'))) }}</label>
                  <select id="readAs">@foreach (__('photo.langs') as $id => $name)<option value="{{ $id }}">{{ $name }}</option>@endforeach</select></div>
                <div class="seg" id="view" role="group" aria-labelledby="resH">
                  <button type="button" id="asText" aria-pressed="true">{!! __('translator.text') !!}</button>
                  <button type="button" id="asBrl" aria-pressed="false">{!! __('photo.braille') !!}</button>
                </div>
              </div>
              <div id="againErr" role="alert"></div>
              <div class="alert" id="unclear" hidden>{!! __('photo.unclear') !!}</div>
              <div class="txt" id="text" dir="auto"></div>
              <div class="dots-view" id="brl" hidden></div>
              <div class="acts">
                <button type="button" class="chipbtn" id="again">{!! __('photo.another') !!}</button>
                <button type="button" class="chipbtn" id="copy">{!! __('translator.copy') !!}</button>
              </div>
            </div>
          </div>
        </div>
        <p class="sr" id="done" role="status"></p>
      </div>
      <dialog class="viewer" id="viewer" aria-label="{{ __('photo.marked') }}">
        <div class="area"><img alt="{{ __('photo.marked') }}"><canvas aria-hidden="true"></canvas></div>
        <div class="ctl top"><button type="button" data-close aria-label="{{ __('photo.close') }}" title="{{ __('photo.close') }}"><svg class="line" viewBox="0 0 24 24" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg></button></div>
        <div class="ctl bot">
          <button type="button" data-out aria-label="{{ __('photo.zoom_out') }}" title="{{ __('photo.zoom_out') }}"><svg class="line" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14"/></svg></button>
          <button type="button" data-in aria-label="{{ __('photo.zoom_in') }}" title="{{ __('photo.zoom_in') }}"><svg class="line" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg></button>
        </div>
      </dialog>
      <template id="limitPanel">@include('partials.photo-limit', ['back' => null])</template>
      @elseif ($on)
        @include('partials.photo-limit', ['back' => $backOn])
      @else
        <div class="appbox">
          <div><p>{!! $errors['off'] !!}</p>@include('partials.photo-stores', ['prompt' => 'photo-limit', 'only' => $phone])</div>
        </div>
      @endif
    </div>

    @if ($on && $left > 0)
    <div class="card scan" id="moreResult" hidden>
      <div>
        <h2>Braille Translator &amp; Scanner</h2>
        <p>{!! __('photo.app_line') !!}</p>
      </div>
      @include('partials.photo-stores', ['prompt' => 'photo-result', 'only' => $phone])
    </div>
    <div class="card scan" id="moreLast" hidden>
      <div>
        <h2>{!! __('photo.last_h') !!}</h2>
        <p>{!! __('photo.last_p', ['date' => '<span data-back></span>']) !!}</p>
      </div>
      @include('partials.photo-stores', ['prompt' => 'photo-last', 'only' => $phone])
    </div>
    @endif
  </div>
</section>

<section class="info">
  <div class="wrap">
    <div class="block">
      <h2>{!! __('photo.how_h2') !!}</h2>
      <div class="steps3">
        @foreach (__('photo.how') as [$h, $p])
          <div class="card"><h3>{!! $h !!}</h3><p>{!! $p !!}</p></div>
        @endforeach
      </div>
    </div>

    @if ($example)
    <div class="block">
      <h2>{!! __('photo.example_h2') !!}</h2>
      <p class="doc">{!! __('photo.example_p') !!}</p>
      <div class="ex">
        <img src="{{ $example['image'] }}" width="{{ $example['width'] }}" height="{{ $example['height'] }}" alt="{{ __('photo.example_alt') }}" loading="lazy">
        <div><h3>{!! __('photo.example_out') !!}</h3><div class="txt" lang="{{ $example['lang'] }}">{{ trim($example['text']) }}</div></div>
      </div>
    </div>
    @endif

  </div>
</section>

@include('partials.tips', ['plainHeading' => true])

<section class="info">
  <div class="wrap">
    <div class="block">
      <h2>{!! __('photo.codes_h2') !!}</h2>
      <p class="doc">{!! __('photo.codes_p') !!}</p>
      <ul class="codes">
        @foreach (__('photo.langs') as $name)<li>{!! $codeCell !!}{{ $name }}</li>@endforeach
      </ul>
    </div>

    <div class="block faq2">
      <h2>{!! __('photo.faq_h2') !!}</h2>
      @foreach (__('photo.faq', $links) as [$q, $a])
        <details><summary>{!! $q !!}</summary><div class="a">{!! $a !!}</div></details>
      @endforeach
    </div>
  </div>
</section>
</main>
@endsection

@if ($on && $left > 0)
@section('scripts')
<script>
(() => {
  const L = {!! json_encode(['err' => $errors, 'langs' => __('photo.langs'), 'readAs' => __('photo.read_as'), 'left' => __('photo.left'), 'looking' => __('photo.looking'), 'found' => __('photo.found'), 'scanned' => __('photo.scanned'), 'ready' => __('photo.ready'), 'copy' => __('translator.copy'), 'copied' => __('photo.copied'), 'tick' => __('photo.tick')], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!};
  const CSRF = {!! json_encode(csrf_token()) !!}, KEY = {!! json_encode(config('web_scan.turnstile_site_key')) !!}, LOCALE = {!! json_encode($loc) !!};
  const MAX = {{ config('web_scan.max_mb') }} * 1048576;
  const $ = id => document.getElementById(id);
  let busy = false, shot = null, last = '', braille = '', again = null, code = '', want = null, asking = false;

  @include('partials.dot-cells')
@include('partials.app-scan')
@include('partials.photo-viewer')
  const scan = AppScan($('cells')), plural = new Intl.PluralRules(LOCALE);
  const open = Viewer($('viewer'), (g, w, h) => scan.paint(g, w, h, $('text').hidden));
  $('zoom').onclick = () => open($('shot').src);
  let count = 0, said = '';
  scan.onstage = (s, progress) => {
    $('bar').style.transform = `scaleX(${progress})`;
    if (said === s) return;
    said = s;
    $('stageT').textContent = s === 'looking' ? L.looking : s === 'done' ? L.scanned : (L.found[plural.select(count)] || L.found.other).replace(':n', count);
    $('spin').toggleAttribute('hidden', s === 'done'); $('tickd').toggleAttribute('hidden', s !== 'done');
  };
  const say = s => { $('status').textContent = s; $('empty').hidden = !!s; };
  // 'up': choose a photo, 'busy': it is being read, 'done': the text is there.
  function stage(s) {
    $('tool').classList.toggle('busy', s === 'busy');
    $('drop').classList.toggle('has', s !== 'up');
    $('up').hidden = s !== 'up';
    $('mark').hidden = s === 'up';
    $('stage').hidden = s !== 'busy';
    $('zoom').hidden = s !== 'done';
    if (s === 'up') scan.stop();
    $('wait').hidden = s === 'done';
    $('res').hidden = s !== 'done';
    // The menu above is for the next photo; a finished one has its own, by the text.
    $('codeBox').hidden = s === 'done';
    $('againErr').replaceChildren();
    again = want = null; $('res').classList.remove('rereading');
    $('moreResult').hidden = $('moreLast').hidden = true;
    $('error').replaceChildren();
    $('cell').style.display = '';
    $('done').textContent = '';
    say('');
  }
  function fail(reason, back) {
    stage('up');
    if (reason === 'limit') { limit(back); return; }
    const p = document.createElement('div');
    p.className = 'alert alert-error';
    p.textContent = L.err[reason] || L.err.error;
    $('error').replaceChildren(p);
    $('empty').hidden = true;
    $('cell').style.display = 'none';
    $('outPane').scrollIntoView({ block: 'nearest' });
  }
  function limit(back) {
    const panel = $('limitPanel').content.cloneNode(true);
    panel.querySelectorAll('[data-back]').forEach(e => e.textContent = back || '');
    $('work').hidden = true;
    $('tool').append(panel);
    $('tool').querySelector('.appbox h2').focus();
  }

  // Cloudflare's check that this is a person, loaded with the first upload. No puzzle: at most a box to tick.
  let script;
  const turnstileReady = () => script ||= new Promise((ok, no) => {
    const s = document.createElement('script');
    s.src = 'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit';
    s.onload = ok; s.onerror = () => { script = null; no(Error('check')); };
    document.head.append(s);
  });
  let widget = null;
  async function check() {
    await turnstileReady();
    if (widget !== null) turnstile.remove(widget);
    return new Promise((ok, no) => {
      const stop = () => no(Error('check'));
      widget = turnstile.render('#check', { sitekey: KEY, action: 'photo', appearance: 'interaction-only', language: LOCALE, size: innerWidth < 360 ? 'compact' : 'flexible',
        'before-interactive-callback': () => { say(L.tick); $('outPane').scrollIntoView({ block: 'nearest' }); },
        'after-interactive-callback': () => { say(''); $('mark').scrollIntoView({ block: 'nearest' }); },
        callback: ok, 'error-callback': stop, 'timeout-callback': stop, 'unsupported-callback': stop });
    });
  }

  const send = async (url, body) => {
    const r = await fetch(url, { method: 'POST', body, headers: { 'X-CSRF-TOKEN': CSRF, Accept: 'application/json' }, credentials: 'same-origin' });
    const j = await r.json().catch(() => ({}));
    if (r.status === 419) throw Error('expired');
    if (r.status === 429 && !j.reason) throw Error('attempts');
    if (r.status === 413) throw Error('size');
    if (!r.ok) throw Object.assign(Error(j.reason || 'error'), { back: j.back });
    return j;
  };

  async function go(file) {
    if (busy || !file) return;
    if (file.size > MAX) return fail('size');
    busy = true;
    stage('busy');
    picture(file);
    $('tool').setAttribute('aria-busy', 'true');
    said = ''; scan.look();
    try {
      const { token } = await send('/photo-translator/token', new FormData());
      const f = new FormData();
      f.append('check', await check());
      f.append('token', token); f.append('photo', file); f.append('lang', $('code').value); f.append('locale', LOCALE);
      const r = await send('/photo-translator/read', f);
      await turn(r.turn);
      await document.fonts.load('400 12px Poppins', r.text || 'a').catch(() => {});
      count = r.boxes.length;
      await scan.reveal(r.boxes);
      show(r);
    } catch (e) { fail(L.err[e.message] || e.message === 'limit' ? e.message : 'error', e.back); }
    busy = false;
    $('tool').removeAttribute('aria-busy');
    $('file').value = $('cam').value = '';
  }

  function show(r) {
    const left = L.left.replace(':n', r.left), done = r.left === 0;
    stage('done');
    write(r);
    view(false);
    again = r.again; $('readAs').disabled = !again;
    $('unclear').hidden = !r.unclear;
    $('left').textContent = left;
    $('again').hidden = $('moreResult').hidden = done;
    $('moreLast').hidden = !done;
    document.querySelectorAll('#moreLast [data-back]').forEach(e => e.textContent = r.back || '');
    $('done').textContent = L.ready + ' ' + left;
    $('resH').focus({ preventScroll: true });
    // Side by side the whole tool fits; stacked, go straight to the text.
    (matchMedia('(max-width:760px)').matches ? $('outPane') : $('tool')).scrollIntoView({ block: 'start' });
  }
  function write(r) {
    last = r.text.trim(); braille = r.braille.trimEnd(); code = r.code;
    $('text').textContent = last; $('text').lang = r.lang;
    $('brl').innerHTML = braille.split('\n').map(l => `<div>${drawCells(l.replace(/⠀/g, ' '))}</div>`).join('') + `<span class="sr">${esc(braille)}</span>`;
    $('readAs').value = r.code;
  }
  // The same cells in the language picked: no new scan, and not counted. One request at a time, so the last pick is the one kept.
  async function reread() {
    want = $('readAs').value;
    if (asking) return;
    asking = true;
    while (want) {
      const f = new FormData(), of = again, lang = want;
      want = null;
      f.append('again', of); f.append('lang', lang);
      $('againErr').replaceChildren(); $('done').textContent = '';
      $('res').classList.add('rereading');
      let r = null, why = '';
      try {
        r = await send('/photo-translator/again', f);
        await document.fonts.load('400 12px Poppins', r.text || 'a').catch(() => {});
      } catch (e) { why = e.message; r = null; }
      if (want || of !== again) continue; // another language, or another photo, since
      $('res').classList.remove('rereading');
      if (r) {
        write(r);
        scan.letters(r.letters);
        $('done').textContent = L.readAs.replace(':code', L.langs[r.code]);
      } else {
        $('readAs').value = code;
        const p = document.createElement('div');
        p.className = 'alert alert-error';
        p.textContent = L.err[why] || L.err.error;
        $('againErr').replaceChildren(p);
      }
    }
    asking = false;
  }
  function view(asBraille) {
    $('asText').setAttribute('aria-pressed', String(!asBraille));
    $('asBrl').setAttribute('aria-pressed', String(asBraille));
    $('text').hidden = asBraille; $('brl').hidden = !asBraille;
    scan.marks(asBraille);
  }

  // The visitor's own copy of the photo. A browser that cannot show the file (HEIC) shows its name instead.
  let loaded = Promise.resolve(false);
  function picture(file) {
    if (shot) URL.revokeObjectURL(shot);
    $('cap').textContent = file.name;
    loaded = put(shot = URL.createObjectURL(file));
  }
  function put(url) {
    const img = $('shot'), box = img.parentElement;
    box.hidden = $('cap').hidden = true;
    return new Promise(ok => {
      img.onload = () => {
        const ratio = img.naturalWidth / img.naturalHeight;
        box.style.aspectRatio = ratio;
        // The whole photo and the line under it fit the screen, as in the app.
        box.style.width = `min(100%, max(280px, (100vh - 250px) * ${ratio}))`;
        box.hidden = false;
        ok(true);
      };
      img.onerror = () => { $('cap').hidden = false; ok(false); };
      img.src = url;
    });
  }
  // A photo taken sideways is shown the way up it was read, by quarter turns clockwise.
  async function turn(q) {
    const img = $('shot');
    if (!await loaded || !q) return;
    const k = Math.min(1, 2400 / Math.max(img.naturalWidth, img.naturalHeight)), w = img.naturalWidth * k, h = img.naturalHeight * k;
    const c = document.createElement('canvas'), g = c.getContext('2d');
    [c.width, c.height] = q % 2 ? [h, w] : [w, h];
    g.translate(c.width / 2, c.height / 2); g.rotate(q * Math.PI / 2); g.drawImage(img, -w / 2, -h / 2, w, h);
    const blob = await new Promise(ok => c.toBlob(ok, 'image/jpeg', .9));
    if (!blob) return;
    URL.revokeObjectURL(shot);
    await put(shot = URL.createObjectURL(blob));
  }

  $('file').onchange = e => go(e.target.files[0]);
  $('cam').onchange = e => go(e.target.files[0]);
  $('again').onclick = () => { stage('up'); $('file').focus(); $('tool').scrollIntoView({ block: 'start' }); };
  $('readAs').onchange = reread;
  $('asText').onclick = () => view(false);
  $('asBrl').onclick = () => view(true);
  $('copy').onclick = async () => {
    const asBraille = $('text').hidden;
    try { await navigator.clipboard.writeText(asBraille ? braille : last); $('done').textContent = $('copy').textContent = L.copied; setTimeout(() => $('copy').textContent = L.copy, 1500); }
    catch (e) { if (!asBraille) getSelection().selectAllChildren($('text')); }
  };
  const drop = $('drop');
  for (const n of ['dragenter', 'dragover']) drop.addEventListener(n, e => { e.preventDefault(); drop.classList.add('over'); });
  for (const n of ['dragleave', 'drop']) drop.addEventListener(n, () => drop.classList.remove('over'));
  drop.addEventListener('drop', e => { e.preventDefault(); go(e.dataTransfer.files[0]); });
  // A photo dropped just beside the box should not replace the page.
  for (const n of ['dragover', 'drop']) addEventListener(n, e => e.preventDefault());
})();
</script>
@endsection
@endif

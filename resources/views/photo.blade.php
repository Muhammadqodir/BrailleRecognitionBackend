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
    $links = ['translator' => Site::path('translator', $loc)];
    $plain = fn ($html) => trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($html), ENT_QUOTES)));
    $errors = __('photo.err');
    // The real example, when there is one: a photo we own and the service's own answer for it.
    $example = is_file(resource_path('data/photo-example.json')) ? json_decode(file_get_contents(resource_path('data/photo-example.json')), true) : null;
    // Drawings for the three tips: light from the page's top edge, a flat page under the phone, the whole page in frame.
    $dotsAt = fn ($x, $y, $cols, $rows, $step) => implode('', array_map(fn ($n) => sprintf('<circle class="pt" cx="%s" cy="%s" r="1.7"/>', $x + ($n % $cols) * $step, $y + intdiv($n, $cols) * $step), array_filter(range(0, $cols * $rows - 1), fn ($n) => $n % 5 !== 3)));
    $tipArt = [
        '<rect x="52" y="40" width="56" height="58" rx="5"/>'.$dotsAt(62, 52, 5, 5, 9).'<path class="hi fl" d="M66 10h28l6 13H60z"/><path class="hi" d="M68 29l-5 7M80 29v7M92 29l5 7"/>',
        '<path d="M22 92h116"/><path d="M38 86h84l5 6H33z"/><rect class="hi fl" x="50" y="26" width="60" height="9" rx="4"/><path class="hi" stroke-dasharray="3 5" d="M56 43 44 78M104 43l12 35M80 43v35"/>',
        '<rect x="54" y="20" width="52" height="70" rx="5"/>'.$dotsAt(63, 31, 5, 6, 9).'<path class="hi" d="M40 28V14a6 6 0 0 1 6-6h12M102 8h12a6 6 0 0 1 6 6v14M120 82v14a6 6 0 0 1-6 6h-12M58 102H46a6 6 0 0 1-6-6V82"/>',
    ];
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
[hidden]{display:none!important}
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
.up p.keep{display:flex;gap:9px;text-align:left;max-width:340px;margin-top:20px;font-size:14px;line-height:1.5;color:var(--ink)}
.up p.keep svg{width:19px;height:19px;flex:none;margin-top:1px;color:var(--brand-ink)}
#cam-pick{display:none}
@media(pointer:coarse){#cam-pick{display:inline-flex}.up .mouse{display:none}}
.shot{padding:12px 16px 16px}
@media(min-width:761px){.shot{position:sticky;top:72px}}
.shot div{position:relative;overflow:hidden;border-radius:12px;background:var(--alt)}
.shot img{display:block;width:100%;height:auto}
.shot svg{position:absolute;inset:0;width:100%;height:100%}
.shot figcaption{margin-top:10px;font-size:14px;color:var(--muted);overflow-wrap:anywhere}
.busy .shot div:after{content:"";position:absolute;left:0;right:0;top:0;height:28%;background:linear-gradient(180deg,transparent,rgba(31,167,219,.38));border-bottom:2px solid #1FA7DB;animation:scan 2.2s ease-in-out infinite alternate}
@keyframes scan{from{transform:translateY(-90%)}to{transform:translateY(257%)}}
.head{display:flex;flex-wrap:wrap;gap:8px 12px;align-items:center;justify-content:space-between;padding:14px 16px 0 18px}
.pane .head .lab{padding:0}
.how .seg{background:var(--surface)}
.how .seg button{min-height:44px;padding:0 14px;font-size:14px}
.how .seg button[aria-pressed="true"]{background:var(--brand-soft);color:var(--ink);box-shadow:none}
.wait{flex:1;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:16px;padding:18px;text-align:center;color:var(--muted)}
.wait .dotcell{width:44px;height:66px}
.wait .dotcell circle{fill:var(--ink);opacity:.14}
.busy .wait .dotcell circle{fill:var(--brand-ink);animation:dot 1.5s ease-in-out infinite}
.busy .wait .dotcell circle:nth-child(2){animation-delay:.15s}.busy .wait .dotcell circle:nth-child(3){animation-delay:.3s}
.busy .wait .dotcell circle:nth-child(4){animation-delay:.45s}.busy .wait .dotcell circle:nth-child(5){animation-delay:.6s}.busy .wait .dotcell circle:nth-child(6){animation-delay:.75s}
@keyframes dot{0%,60%,100%{opacity:.14}25%{opacity:1}}
@media(prefers-reduced-motion:reduce){.busy .shot div:after{display:none}.busy .wait .dotcell circle{animation:none;opacity:.7}}
.busy .wait{color:var(--ink)}
.wait .alert{margin:0;text-align:left}
.res{flex:1;display:flex;flex-direction:column;padding:0 18px 16px}
.how{display:flex;flex-wrap:wrap;gap:8px 12px;align-items:center;justify-content:space-between;margin-top:8px}
.how .meta{flex:1 1 120px;font-size:14px;color:var(--muted)}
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
.tips{display:grid;grid-template-columns:repeat(3,1fr);gap:14px}
.page-hero~.info .tips .card{padding:22px}
.tips svg{display:block;width:100%;height:auto;margin-bottom:18px;border-radius:16px;background:var(--alt);color:var(--muted)}
.tips .hi{stroke:var(--brand-ink)}.tips .fl{fill:var(--brand-soft)}.tips .pt{fill:currentColor;stroke:none}
.tips .card,.codes li{overflow-wrap:anywhere;min-width:0}
.tips h3{font-size:18px;margin-bottom:6px}
.tips p{color:var(--muted);font-size:16px}
.codes{display:grid;grid-template-columns:repeat(auto-fill,minmax(190px,1fr));gap:10px;list-style:none;padding:0;margin-top:22px}
.codes li{display:flex;align-items:center;gap:12px;padding:14px 16px;border-radius:16px;background:var(--surface);box-shadow:var(--card-shadow),inset 0 0 0 1px var(--card-line);font-size:15px;font-weight:500;line-height:1.35}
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
  .page-body .appbox{padding:10px 8px}
  .tips{grid-template-columns:1fr}.page-hero~.info .tips .card{display:grid;grid-template-columns:minmax(72px,28%) minmax(0,1fr);column-gap:16px;padding:16px}.tips svg{grid-row:1/3;margin:0;align-self:start}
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

<section class="page-body" style="padding-bottom:40px">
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
                <span><input class="sr" type="file" id="file" accept="image/jpeg,image/png,image/webp,image/heic,image/heif" aria-describedby="types keep left"><label class="btn" for="file">{!! __('photo.pick') !!}</label></span>
                <span id="cam-pick"><input class="sr" type="file" id="cam" accept="image/*" capture="environment" aria-describedby="keep left"><label class="btn second" for="cam">{!! __('photo.camera') !!}</label></span>
              </div>
              <p><span class="mouse">{!! __('photo.drop') !!} · </span><span id="types">{!! __('photo.types') !!}</span></p>
              <p class="keep"><svg class="line" viewBox="0 0 24 24" aria-hidden="true"><rect x="5" y="10.5" width="14" height="9.5" rx="2.5"/><path d="M8 10.5V8a4 4 0 0 1 8 0v2.5"/></svg><span id="keep">{!! __('photo.privacy') !!}</span></p>
            </div>
            <figure class="shot" id="mark" hidden>
              <div><img id="shot" alt="{{ __('photo.marked') }}"><svg id="cells" aria-hidden="true"></svg></div>
              <figcaption id="cap"></figcaption>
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
                <p class="meta" id="readAs"></p>
                <div class="seg" id="view" role="group" aria-labelledby="resH">
                  <button type="button" id="asText" aria-pressed="true">{!! __('translator.text') !!}</button>
                  <button type="button" id="asBrl" aria-pressed="false">{!! __('photo.braille') !!}</button>
                </div>
              </div>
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

    <div class="block">
      <h2>{!! __('photo.tips_h2') !!}</h2>
      <div class="tips">
        @foreach (__('photo.tips') as $i => [$h, $p])
          <div class="card">
            <svg class="line" viewBox="0 0 160 110" aria-hidden="true">{!! $tipArt[$i] !!}</svg>
            <h3>{!! $h !!}</h3><p>{!! $p !!}</p>
          </div>
        @endforeach
      </div>
    </div>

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
  const L = {!! json_encode(['err' => $errors, 'langs' => __('photo.langs'), 'readAs' => __('photo.read_as'), 'left' => __('photo.left'), 'checking' => __('photo.checking'), 'reading' => __('photo.reading'), 'ready' => __('photo.ready'), 'copy' => __('translator.copy'), 'copied' => __('photo.copied'), 'tick' => __('photo.tick'), 'marked' => __('photo.marked')], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!};
  const CSRF = {!! json_encode(csrf_token()) !!}, KEY = {!! json_encode(config('web_scan.turnstile_site_key')) !!}, LOCALE = {!! json_encode($loc) !!};
  const MAX = {{ config('web_scan.max_mb') }} * 1048576;
  const $ = id => document.getElementById(id);
  let busy = false, shot = null, last = '', braille = '';

  @include('partials.dot-cells')
  const say = s => { $('status').textContent = s; $('empty').hidden = !!s; };
  // 'up': choose a photo, 'busy': it is being read, 'done': the text is there.
  function stage(s) {
    $('tool').classList.toggle('busy', s === 'busy');
    $('drop').classList.toggle('has', s !== 'up');
    $('up').hidden = s !== 'up';
    $('mark').hidden = s === 'up';
    $('wait').hidden = s === 'done';
    $('res').hidden = s !== 'done';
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
        'after-interactive-callback': () => say(L.checking),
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
    say(L.checking);
    try {
      const { token } = await send('/photo-translator/token', new FormData());
      const f = new FormData();
      f.append('check', await check());
      f.append('token', token); f.append('photo', file); f.append('lang', $('code').value); f.append('locale', LOCALE);
      say(L.reading);
      show(await send('/photo-translator/read', f));
    } catch (e) { fail(L.err[e.message] || e.message === 'limit' ? e.message : 'error', e.back); }
    busy = false;
    $('tool').removeAttribute('aria-busy');
    $('file').value = $('cam').value = '';
  }

  function show(r) {
    const left = L.left.replace(':n', r.left), done = r.left === 0;
    stage('done');
    last = r.text.trim(); braille = r.braille.trimEnd();
    $('text').textContent = last; $('text').lang = r.lang;
    $('brl').innerHTML = braille.split('\n').map(l => `<div>${drawCells(l.replace(/⠀/g, ' '))}</div>`).join('') + `<span class="sr">${esc(braille)}</span>`;
    view(false);
    $('readAs').textContent = L.readAs.replace(':code', L.langs[r.code] || '');
    $('unclear').hidden = !r.unclear;
    $('left').textContent = left;
    $('again').hidden = $('codeBox').hidden = $('moreResult').hidden = done;
    $('moreLast').hidden = !done;
    document.querySelectorAll('#moreLast [data-back]').forEach(e => e.textContent = r.back || '');
    $('done').textContent = L.ready + ' ' + left;
    letters(r.boxes);
    $('resH').focus({ preventScroll: true });
    // Side by side the whole tool fits; stacked, go straight to the text.
    (matchMedia('(max-width:760px)').matches ? $('outPane') : $('tool')).scrollIntoView({ block: 'start' });
  }
  function view(asBraille) {
    $('asText').setAttribute('aria-pressed', String(!asBraille));
    $('asBrl').setAttribute('aria-pressed', String(asBraille));
    $('text').hidden = asBraille; $('brl').hidden = !asBraille;
  }

  // The visitor's own copy of the photo. A browser that cannot show the file (HEIC) shows its name instead.
  let loaded = Promise.resolve(false);
  function picture(file) {
    if (shot) URL.revokeObjectURL(shot);
    const img = $('shot'), box = img.parentElement;
    $('cells').replaceChildren();
    $('cap').textContent = file.name;
    box.hidden = true;
    loaded = new Promise(ok => { img.onload = () => { box.hidden = false; ok(true); }; img.onerror = () => ok(false); });
    img.src = shot = URL.createObjectURL(file);
  }
  // The letters, each on its own cell of the photo.
  async function letters(boxes) {
    if (!await loaded) return;
    const W = $('shot').naturalWidth, H = $('shot').naturalHeight, NS = 'http://www.w3.org/2000/svg';
    $('cells').setAttribute('viewBox', `0 0 ${W} ${H}`);
    $('cells').replaceChildren(...boxes.flatMap(([x, y, w, h, ch]) => {
      const b = document.createElementNS(NS, 'rect'), t = document.createElementNS(NS, 'text');
      const a = { x: x * W, y: y * H, width: w * W, height: h * H, rx: w * W * .2, fill: '#fff', 'fill-opacity': .78, stroke: '#00719B', 'stroke-width': Math.max(1, w * W * .05) };
      for (const k in a) b.setAttribute(k, a[k]);
      const s = Math.min(h * H * .8, w * W * 1.25 / Math.max(1, ch.length * .62));
      const c = { x: (x + w / 2) * W, y: (y + h / 2) * H, 'font-size': s, 'text-anchor': 'middle', 'dominant-baseline': 'central', fill: '#003A52', 'font-weight': 600 };
      for (const k in c) t.setAttribute(k, c[k]);
      t.textContent = ch;
      return [b, t];
    }));
    $('cap').textContent = L.marked;
  }

  $('file').onchange = e => go(e.target.files[0]);
  $('cam').onchange = e => go(e.target.files[0]);
  $('again').onclick = () => { stage('up'); $('file').focus(); $('tool').scrollIntoView({ block: 'start' }); };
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

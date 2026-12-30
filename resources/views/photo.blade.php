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
<style>
.page-hero.photo{padding:40px 0 24px}
.page-hero.photo h1{font-size:clamp(28px,4.4vw,46px);margin-bottom:12px}
.ptool.card{scroll-margin-top:80px;max-width:860px;padding:28px}
.vh{position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0);white-space:nowrap}
[hidden]{display:none!important}
.drop{border:2px dashed var(--muted);border-radius:18px;padding:26px 20px;text-align:center}
.drop.over{border-color:var(--brand-ink);background:var(--brand-soft)}
.picks{display:flex;flex-wrap:wrap;gap:12px;justify-content:center}
.pbtn{display:inline-flex;align-items:center;justify-content:center;min-height:52px;padding:10px 28px;border:2px solid transparent;border-radius:26px;background:#00719B;color:#fff;font:inherit;font-weight:600;font-size:17px;cursor:pointer}
.pbtn.second{background:var(--surface);color:var(--ink);border-color:var(--muted)}
.pbtn:hover{filter:brightness(1.08)}
input:focus-visible+.pbtn,.pbtn:focus-visible,.ptool a:focus-visible,.ptool select:focus-visible,.ptool h2:focus-visible{outline:3px solid var(--brand-ink);outline-offset:3px}
.drop p{margin-top:12px;color:var(--muted);font-size:15px}
.drop p.keep{color:var(--ink);font-size:16px}
#camera-pick{display:none}
@media(pointer:coarse){#camera-pick{display:inline-flex}.drop .mouse{display:none}}
.prow{display:flex;flex-wrap:wrap;gap:12px 20px;align-items:center;justify-content:space-between;margin-top:18px}
.prow label{font-weight:600;font-size:15px;margin-right:10px}
.prow select{min-height:48px;max-width:100%;padding:0 14px;border-radius:14px;border:1px solid var(--muted);background:var(--field);color:var(--ink);font:inherit;font-size:16px}
.pstate{display:flex;align-items:center;justify-content:center;gap:12px;min-height:28px;margin:16px 0;text-align:center}
.spin{width:22px;height:22px;flex:none;border-radius:50%;border:3px solid var(--line);border-top-color:var(--brand-ink);animation:spin 1s linear infinite}
@keyframes spin{to{transform:rotate(1turn)}}
@media(prefers-reduced-motion:reduce){.spin{animation:none}}
#check{display:flex;justify-content:center}
.ptool .alert{margin:16px 0 0}
.ptool h2{font-size:24px;margin-bottom:12px}
.ptool h2.err{font-size:inherit}
.out{white-space:pre-wrap;overflow-wrap:anywhere;font-size:19px;line-height:1.6;padding:18px 20px;border-radius:18px;background:var(--alt)}
.out.brl{font-family:"Apple Braille","Segoe UI Symbol","Noto Sans Symbols 2","DejaVu Sans",sans-serif;font-size:24px}
.ptool .meta{color:var(--muted);font-size:15px;margin-bottom:12px}
.ptool .row{display:flex;flex-wrap:wrap;gap:12px;margin:16px 0}
.ptool details{margin-top:14px}
.ptool summary{min-height:44px;display:flex;align-items:center;cursor:pointer;font-weight:600}
.ptool summary::before{content:"▸";margin-right:10px}
.ptool details[open] summary::before{content:"▾"}
.mark{position:relative;margin-top:18px}
.mark img{width:100%;height:auto;border-radius:14px}
.mark svg{position:absolute;inset:0;width:100%;height:100%}
.mark figcaption{margin-top:8px;font-size:14px;color:var(--muted)}
.more{margin-top:22px;padding-top:20px;border-top:1px solid var(--line)}
.more p{margin-bottom:14px}
.appbox{display:flex;gap:28px;align-items:center;justify-content:space-between;flex-wrap:wrap}
.appbox>div:first-child{flex:1 1 320px}
.appbox p{margin-bottom:14px}
.appbox .qr{text-align:center;font-size:14px;color:var(--muted);max-width:170px}
.appbox .qr img{background:#fff;padding:10px;border-radius:14px;margin:0 auto 8px;width:150px;height:150px}
@media(pointer:coarse){.appbox .qr{display:none}}
.codes{display:flex;flex-wrap:wrap;gap:10px;list-style:none;margin-top:18px}
.codes li{padding:8px 16px;border-radius:999px;background:var(--alt);font-size:15px}
.ex{display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-top:18px;align-items:start}
.ex img{width:100%;height:auto;border-radius:18px}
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
.store:focus-visible,.faq2 summary:focus-visible{outline:3px solid var(--brand-ink);outline-offset:3px}
@media(max-width:600px){
  .page-hero.photo{padding:22px 0 16px}
  .page-body .ptool.card{padding:18px}
  .drop{padding:18px 12px}.picks .pbtn{width:100%}
  .ex{grid-template-columns:1fr}
}
</style>
@endsection

@section('content')
<main>
<section class="page-hero photo center">
  <div class="wrap">
    <h1>{!! __('photo.h1') !!}</h1>
    <p class="lead">{!! __('photo.lead') !!}</p>
  </div>
</section>

<section class="page-body" style="padding-bottom:40px">
  <div class="wrap">
    <div class="card ptool" id="tool">
      @if (! $on || $left > 0)
      <div id="up" @if (! $on) hidden @endif>
        <div class="drop" id="drop">
          <div class="picks">
            <span><input class="vh" type="file" id="file" accept="image/jpeg,image/png,image/webp,image/heic,image/heif" aria-describedby="types keep left"><label class="pbtn" for="file">{!! __('photo.pick') !!}</label></span>
            <span id="camera-pick"><input class="vh" type="file" id="cam" accept="image/*" capture="environment" aria-describedby="keep left"><label class="pbtn second" for="cam">{!! __('photo.camera') !!}</label></span>
          </div>
          <p><span class="mouse">{!! __('photo.drop') !!} · </span><span id="types">{!! __('photo.types') !!}</span></p>
          <p class="keep" id="keep">{!! __('photo.privacy') !!}</p>
        </div>
        <div class="prow">
          <div><label for="code">{!! __('photo.code') !!}</label><select id="code">
            <option value="auto">{{ __('photo.auto') }}</option>
            @foreach (__('photo.langs') as $id => $name)
              <option value="{{ $id }}">{{ $name }}</option>
            @endforeach
          </select></div>
          <div id="left">{!! __('photo.left', ['n' => $left]) !!}</div>
        </div>
      </div>
      <div class="pstate"><span class="spin" id="spin" hidden></span><span id="status" role="status"></span></div>
      <div id="check"></div>
      <div id="error" role="alert"></div>

      <div id="res" hidden>
        <h2 id="resH" tabindex="-1">{!! __('photo.result') !!}</h2>
        <p class="meta" id="readAs"></p>
        <div class="alert" id="unclear" style="background:var(--warn-bg);color:var(--warn-ink);margin:0 0 14px" hidden>{!! __('photo.unclear') !!}</div>
        <div class="out" id="text" dir="auto"></div>
        <div class="row">
          <button type="button" class="pbtn" id="copy">{!! __('photo.copy') !!}</button>
          <button type="button" class="pbtn second" id="again">{!! __('photo.another') !!}</button>
        </div>
        <div class="more" id="moreResult">
          <p>{!! __('photo.app_line') !!}</p>
          @include('partials.photo-stores', ['prompt' => 'photo-result', 'only' => $phone])
        </div>
        <div class="more" id="moreLast" hidden>
          <h2>{!! __('photo.last_h') !!}</h2>
          <p>{!! __('photo.last_p', ['date' => '<span data-back></span>']) !!}</p>
          @include('partials.photo-stores', ['prompt' => 'photo-last', 'only' => $phone])
        </div>
        <figure class="mark" id="mark" hidden>
          <img id="shot" alt="{{ __('photo.marked') }}"><svg id="cells" aria-hidden="true"></svg>
          <figcaption>{!! __('photo.marked') !!}</figcaption>
        </figure>
        <details><summary>{!! __('photo.braille') !!}</summary><div class="out brl" id="brl"></div></details>
      </div>
      @endif

      @if (! $on)
        <div class="appbox">
          <div><p>{!! $errors['off'] !!}</p>@include('partials.photo-stores', ['prompt' => 'photo-limit', 'only' => $phone])</div>
        </div>
      @elseif ($left > 0)
        <template id="limitPanel">@include('partials.photo-limit', ['back' => null])</template>
      @else
        @include('partials.photo-limit', ['back' => $backOn])
      @endif
    </div>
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
        <div><h3>{!! __('photo.example_out') !!}</h3><div class="out" lang="{{ $example['lang'] }}">{{ trim($example['text']) }}</div></div>
      </div>
    </div>
    @endif

    <div class="block">
      <h2>{!! __('photo.tips_h2') !!}</h2>
      <div class="steps3">
        @foreach (__('photo.tips') as [$h, $p])
          <div class="card"><h3>{!! $h !!}</h3><p>{!! $p !!}</p></div>
        @endforeach
      </div>
    </div>

    <div class="block">
      <h2>{!! __('photo.codes_h2') !!}</h2>
      <p class="doc">{!! __('photo.codes_p') !!}</p>
      <ul class="codes">
        @foreach (__('photo.langs') as $name)<li>{{ $name }}</li>@endforeach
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
  const L = {!! json_encode(['err' => $errors, 'langs' => __('photo.langs'), 'readAs' => __('photo.read_as'), 'left' => __('photo.left'), 'checking' => __('photo.checking'), 'reading' => __('photo.reading'), 'ready' => __('photo.ready'), 'copy' => __('photo.copy'), 'copied' => __('photo.copied')], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!};
  const CSRF = {!! json_encode(csrf_token()) !!}, KEY = {!! json_encode(config('web_scan.turnstile_site_key')) !!}, LOCALE = {!! json_encode($loc) !!};
  const MAX = {{ config('web_scan.max_mb') }} * 1048576;
  const $ = id => document.getElementById(id);
  let busy = false, shot = null, last = '';

  const say = (s, spin) => { $('status').textContent = s; $('spin').hidden = !spin; };
  function fail(reason, back) {
    say('');
    if (reason === 'limit') { limit(back); return; }
    const p = document.createElement('div');
    p.className = 'alert alert-error';
    p.textContent = L.err[reason] || L.err.error;
    $('error').replaceChildren(p);
  }
  function limit(back) {
    const panel = $('limitPanel').content.cloneNode(true);
    panel.querySelectorAll('[data-back]').forEach(e => e.textContent = back || '');
    $('up').hidden = $('res').hidden = true;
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
      widget = turnstile.render('#check', { sitekey: KEY, action: 'photo', appearance: 'interaction-only', language: LOCALE,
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
    $('error').replaceChildren();
    $('res').hidden = true;
    if (file.size > MAX) return fail('size');
    busy = true;
    $('tool').setAttribute('aria-busy', 'true');
    say(L.checking, true);
    try {
      const { token } = await send('/photo-translator/token', new FormData());
      const f = new FormData();
      f.append('check', await check());
      f.append('token', token); f.append('photo', file); f.append('lang', $('code').value); f.append('locale', LOCALE);
      say(L.reading, true);
      show(await send('/photo-translator/read', f), file);
    } catch (e) { fail(L.err[e.message] || e.message === 'limit' ? e.message : 'error', e.back); }
    busy = false;
    $('tool').removeAttribute('aria-busy');
    $('file').value = $('cam').value = '';
  }

  function show(r, file) {
    last = r.text.trim();
    $('text').textContent = last; $('text').lang = r.lang;
    $('brl').textContent = r.braille.trimEnd();
    $('readAs').textContent = L.readAs.replace(':code', L.langs[r.code] || '');
    $('unclear').hidden = !r.unclear;
    const left = L.left.replace(':n', r.left), done = r.left === 0;
    $('left').textContent = left;
    $('up').hidden = true;
    $('again').hidden = $('moreResult').hidden = done;
    $('moreLast').hidden = !done;
    document.querySelectorAll('#moreLast [data-back]').forEach(e => e.textContent = r.back || '');
    $('res').hidden = false;
    say(L.ready + ' ' + left);
    mark(file, r.boxes);
    $('resH').focus({ preventScroll: true });
    $('tool').scrollIntoView({ block: 'start' });
  }

  // The letters on the visitor's own copy of the photo. A browser that cannot show the file (HEIC) just has no picture.
  function mark(file, boxes) {
    if (shot) URL.revokeObjectURL(shot);
    const img = $('shot'), svg = $('cells');
    $('mark').hidden = true;
    img.onload = () => {
      const W = img.naturalWidth, H = img.naturalHeight, NS = 'http://www.w3.org/2000/svg';
      img.width = W; img.height = H;
      svg.setAttribute('viewBox', `0 0 ${W} ${H}`);
      svg.replaceChildren(...boxes.flatMap(([x, y, w, h, ch]) => {
        const b = document.createElementNS(NS, 'rect'), t = document.createElementNS(NS, 'text');
        const a = { x: x * W, y: y * H, width: w * W, height: h * H, rx: w * W * .2, fill: '#fff', 'fill-opacity': .78, stroke: '#00719B', 'stroke-width': Math.max(1, w * W * .05) };
        for (const k in a) b.setAttribute(k, a[k]);
        const s = Math.min(h * H * .8, w * W * 1.25 / Math.max(1, ch.length * .62));
        const c = { x: (x + w / 2) * W, y: (y + h / 2) * H, 'font-size': s, 'text-anchor': 'middle', 'dominant-baseline': 'central', fill: '#003A52', 'font-weight': 600 };
        for (const k in c) t.setAttribute(k, c[k]);
        t.textContent = ch;
        return [b, t];
      }));
      $('mark').hidden = false;
    };
    img.src = shot = URL.createObjectURL(file);
  }

  $('file').onchange = e => go(e.target.files[0]);
  $('cam').onchange = e => go(e.target.files[0]);
  $('again').onclick = () => { $('res').hidden = true; $('up').hidden = false; say(''); $('file').focus(); $('tool').scrollIntoView({ block: 'start' }); };
  $('copy').onclick = async () => {
    try { await navigator.clipboard.writeText(last); say(L.copied); $('copy').textContent = L.copied; setTimeout(() => $('copy').textContent = L.copy, 1500); }
    catch (e) { getSelection().selectAllChildren($('text')); }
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

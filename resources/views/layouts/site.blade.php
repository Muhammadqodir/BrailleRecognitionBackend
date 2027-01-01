{{--
    The public site's one layout: home, Privacy, Terms, Delete account and the error pages.
    Design source: BrailleRecognitionFlutter/smm/landing/final.html. Colours follow the app's
    theme (themes.dart) and switch light/dark with the visitor's system setting; there is no
    switch on the page. Pages add their own CSS with @section('head') and scripts with
    @section('scripts').
--}}
<!DOCTYPE html>
@php
    use App\Support\Site;
    $loc = app()->getLocale();
    $page = Site::currentPage();   // 'home' or 'translator' when the page comes in every language
    $home = Site::path('home', $loc);
    // @section('title', ...) arrives HTML-escaped; decode it so {{ }} escapes it only once.
    $seoTitle = html_entity_decode(trim($__env->yieldContent('title')), ENT_QUOTES) ?: __('site.seo_title');
    $seoDescription = html_entity_decode(trim($__env->yieldContent('description')), ENT_QUOTES) ?: __('site.seo_description');
    // One address for search engines (braillescanner.com), whatever host or scheme the visit used.
    $seoUrl = Site::base() . (request()->path() === '/' ? '/' : '/' . request()->path());
    $seoImage = Site::base() . '/landing/og.png';
@endphp
<html lang="{{ $loc }}">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $seoTitle }}</title>
<meta name="description" content="{{ $seoDescription }}">
<meta name="robots" content="@yield('robots', 'index, follow, max-image-preview:large')">
<link rel="canonical" href="{{ $seoUrl }}">
@if ($page)
@foreach (Site::locales() as $l => $cfg)
<link rel="alternate" hreflang="{{ $l }}" href="{{ Site::url($page, $l) }}">
@endforeach
<link rel="alternate" hreflang="x-default" href="{{ Site::url($page, 'en') }}">
@endif
<meta name="color-scheme" content="light dark">
<meta name="theme-color" content="#FFFFFF" media="(prefers-color-scheme: light)">
<meta name="theme-color" content="#111418" media="(prefers-color-scheme: dark)">
<meta property="og:type" content="website">
<meta property="og:site_name" content="Braille Translator & Scanner">
<meta property="og:locale" content="{{ Site::locales()[$loc]['og'] }}">
<meta property="og:url" content="{{ $seoUrl }}">
<meta property="og:title" content="{{ $seoTitle }}">
<meta property="og:description" content="{{ $seoDescription }}">
<meta property="og:image" content="{{ $seoImage }}">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta property="og:image:alt" content="{{ __('site.og_alt') }}">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ $seoTitle }}">
<meta name="twitter:description" content="{{ $seoDescription }}">
<meta name="twitter:image" content="{{ $seoImage }}">
<link rel="icon" href="/landing/icon.png">
<link rel="apple-touch-icon" href="/landing/icon.png">
@yield('jsonld')
<link rel="preload" href="/fonts/poppins-regular-{{ app()->getLocale() === 'ru' ? 'cyrillic' : 'latin' }}.woff2" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="/fonts/poppins-semibold-{{ app()->getLocale() === 'ru' ? 'cyrillic' : 'latin' }}.woff2" as="font" type="font/woff2" crossorigin>
<style>
/* The app's own font: Poppins with Montserrat's Cyrillic letters (braille_recognition/fonts in the app repo),
   self-hosted and split so pages without Cyrillic never fetch it. SemiBold also serves the 700/800 weights. */
@font-face{font-family:Poppins;font-style:normal;font-weight:300;font-display:swap;src:url(/fonts/poppins-light-latin.woff2) format('woff2');unicode-range:U+0000-03FF,U+1E00-1EFF,U+2000-22FF,U+25A0-25FF,U+FB00-FB06}
@font-face{font-family:Poppins;font-style:normal;font-weight:300;font-display:swap;src:url(/fonts/poppins-light-cyrillic.woff2) format('woff2');unicode-range:U+0400-052F,U+1C80-1C88,U+2116}
@font-face{font-family:Poppins;font-style:normal;font-weight:400;font-display:swap;src:url(/fonts/poppins-regular-latin.woff2) format('woff2');unicode-range:U+0000-03FF,U+1E00-1EFF,U+2000-22FF,U+25A0-25FF,U+FB00-FB06}
@font-face{font-family:Poppins;font-style:normal;font-weight:400;font-display:swap;src:url(/fonts/poppins-regular-cyrillic.woff2) format('woff2');unicode-range:U+0400-052F,U+1C80-1C88,U+2116}
@font-face{font-family:Poppins;font-style:normal;font-weight:600;font-display:swap;src:url(/fonts/poppins-semibold-latin.woff2) format('woff2');unicode-range:U+0000-03FF,U+1E00-1EFF,U+2000-22FF,U+25A0-25FF,U+FB00-FB06}
@font-face{font-family:Poppins;font-style:normal;font-weight:600;font-display:swap;src:url(/fonts/poppins-semibold-cyrillic.woff2) format('woff2');unicode-range:U+0400-052F,U+1C80-1C88,U+2116}
/* Colours follow the app's own theme (themes.dart), light or dark with the system. */
:root{
  --bg:#fff; --alt:#F3F7FA; --surface:#fff; --ink:#0B1B2B; --muted:#55687A; --line:#E3EAF0;
  --brand:#009AD1; --brand-ink:#0079A6; --brand-soft:#E5F5FB;
  --grad:linear-gradient(90deg,#95DBF6 0%,#11B1EE 66%,#11B1EE 100%);
  --btn-shadow:0 4px 20px 1px rgba(0,154,209,.4);
  --card-shadow:0 4px 20px 1px rgba(158,158,158,.15);
  --card-line:transparent;
  --nav:rgba(255,255,255,.82); --screen:#f4f6f8;
  --field:#fff;
  --ok-bg:#E6F6EC; --ok-ink:#17663A; --bad-bg:#FDECEC; --bad-ink:#A12626; --warn-bg:#FFF5DC; --warn-ink:#7A5200;
  --r-lg:32px; --r-md:24px; --max:1160px;
  color-scheme:light;
}
@media (prefers-color-scheme:dark){
  :root{
    --bg:#111418; --alt:#0C0F12; --surface:#1B1F24; --ink:#E8EAED; --muted:#A3AAB2; --line:#2A3037;
    --brand:#1FA7DB; --brand-ink:#8BD8F5; --brand-soft:#16323F;
    --grad:linear-gradient(90deg,#1592C8 0%,#0A6C9C 66%,#0A6C9C 100%);
    --btn-shadow:0 4px 20px 1px rgba(21,146,200,.35);
    --card-shadow:0 4px 20px 1px rgba(0,0,0,.3);
    --card-line:rgba(255,255,255,.05);
    --nav:rgba(17,20,24,.8); --screen:#1B1F24;
    --field:#14181C;
    --ok-bg:#13291D; --ok-ink:#7FD8A1; --bad-bg:#2E1718; --bad-ink:#F29B9B; --warn-bg:#2B2413; --warn-ink:#F2C46B;
    color-scheme:dark;
  }
}
*{box-sizing:border-box;margin:0;padding:0}
html{scroll-behavior:smooth}
body{font-family:Poppins,system-ui,-apple-system,sans-serif;color:var(--ink);background:var(--bg);-webkit-font-smoothing:antialiased;line-height:1.55;font-size:17px}
img,video{display:block;max-width:100%}
a{color:inherit;text-decoration:none}
.wrap{max-width:var(--max);margin:0 auto;padding:0 24px}
h1,h2,h3{letter-spacing:-.025em;line-height:1.12;text-wrap:balance}
h2{font-size:clamp(32px,4.6vw,52px);font-weight:800}
h3{font-size:22px;font-weight:700;letter-spacing:-.015em}
.lead{font-size:clamp(17px,1.6vw,20px);color:var(--muted);max-width:620px}
.eyebrow{font-size:14px;font-weight:600;color:var(--brand-ink);letter-spacing:.02em;margin-bottom:14px}
.center{text-align:center}.center .lead{margin-left:auto;margin-right:auto}
section{padding:110px 0}
.alt{background:var(--alt)}

/* the app's card: white, round, soft grey shadow, no border */
.card,.tip,.post,.fc,.faq details{background:var(--surface);border-radius:var(--r-md);box-shadow:var(--card-shadow),inset 0 0 0 1px var(--card-line)}

/* the app's primary button: brand gradient, held at its strong end, blue glow */
.btn{white-space:nowrap;display:inline-flex;align-items:center;justify-content:center;gap:8px;height:44px;padding:0 24px;border:0;cursor:pointer;border-radius:24px;font-family:Poppins,system-ui,sans-serif;font-weight:700;font-size:15px;color:#fff;background:var(--grad);box-shadow:var(--btn-shadow);transition:transform .15s,opacity .15s,filter .2s}
.btn:hover{filter:brightness(1.05)}
.btn:active{transform:scale(.95);opacity:.85}

/* nav */
.nav{position:sticky;top:0;z-index:50;background:var(--nav);backdrop-filter:saturate(180%) blur(18px);-webkit-backdrop-filter:saturate(180%) blur(18px);border-bottom:1px solid var(--line)}
.nav .wrap{display:flex;align-items:center;height:64px;gap:28px}
.brand{display:flex;align-items:center;gap:10px;font-weight:700;font-size:16px;letter-spacing:-.01em}
.brand img{width:32px;height:32px;border-radius:8px}
.nav-links{display:flex;gap:26px;margin-left:auto;font-size:15px;color:var(--muted);white-space:nowrap}
.brand{white-space:nowrap}
/* Long nav words (ru, pl, de): keep the translator and contact links, drop the page anchors first. */
@media(max-width:1140px){.nav-links .sec{display:none}}
.nav-links a:hover{color:var(--ink)}
@media(max-width:860px){.nav-links{display:none}.nav .btn{margin-left:auto}.nav .wrap{gap:12px}}
@media(max-width:480px){.brand span{display:none}}

/* inner pages (Privacy, Terms, Delete account, errors): a short hero, then one card */
.page-hero{padding:72px 0 44px;background:radial-gradient(70% 90% at 50% 0%,var(--brand-soft),transparent 70%)}
.page-hero .icon{width:64px;height:64px;border-radius:16px;margin:0 auto 26px;box-shadow:0 10px 30px rgba(0,154,209,.22)}
.page-hero h1{font-size:clamp(36px,5.4vw,60px);font-weight:800;letter-spacing:-.035em;margin-bottom:18px}
.page-hero .chip{display:inline-block;margin-top:24px;padding:7px 14px;border-radius:999px;background:var(--surface);box-shadow:var(--card-shadow),inset 0 0 0 1px var(--card-line);color:var(--muted);font-size:14px;font-weight:500}
.page-body{padding:8px 0 110px}
.page-body .card{max-width:820px;margin:0 auto;padding:56px 60px}
.page-body .card.narrow{max-width:640px;padding:44px 44px}
/* forms: contact, delete account */
.field{margin-bottom:22px}
.field label{display:block;margin-bottom:8px;font-weight:600;font-size:15px}
.field input,.field select,.field textarea{width:100%;padding:14px 18px;border-radius:16px;border:1px solid var(--line);background:var(--field);color:var(--ink);font:inherit;font-size:16px;transition:border-color .2s,box-shadow .2s}
.field input,.field select{height:54px}
.field textarea{resize:vertical;min-height:128px;line-height:1.5}
.field select{appearance:none;-webkit-appearance:none;padding-right:48px;cursor:pointer;
  background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%2355687A' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m6 9 6 6 6-6'/%3E%3C/svg%3E");
  background-repeat:no-repeat;background-position:right 16px center;background-size:20px}
.field input::placeholder,.field textarea::placeholder{color:var(--muted);opacity:.7}
.field input:focus,.field select:focus,.field textarea:focus{outline:none;border-color:var(--brand);box-shadow:0 0 0 4px var(--brand-soft)}
.field small{display:block;margin-top:8px;color:var(--muted);font-size:14px}
.alert{padding:16px 20px;border-radius:16px;margin-bottom:24px;font-size:16px}
.alert ul{margin:0;padding-left:20px}
.alert-success{background:var(--ok-bg);color:var(--ok-ink)}
.alert-error{background:var(--bad-bg);color:var(--bad-ink)}

/* long text: policy and terms */
.doc{color:var(--muted);font-size:17px;line-height:1.7}
.doc h2{font-size:24px;font-weight:700;letter-spacing:-.02em;color:var(--ink);margin:44px 0 14px}
.doc h2:first-child{margin-top:0}
.doc p,.doc ul,.doc table{margin-bottom:16px}
.doc ul{padding-left:22px}
.doc li{margin-bottom:10px;padding-left:4px}
.doc li::marker{color:var(--brand)}
.doc strong{color:var(--ink);font-weight:600}
.doc a{color:var(--brand-ink);font-weight:500;text-decoration:underline;text-decoration-color:color-mix(in srgb,currentColor 35%,transparent);text-underline-offset:3px;overflow-wrap:anywhere}
.doc a:hover{text-decoration-color:currentColor}

/* footer: light or dark with the page, a faint pattern of real braille behind it */
footer{position:relative;overflow:hidden;background:var(--alt);border-top:1px solid var(--line);padding:56px 0 64px;font-size:15px;color:var(--muted)}
footer .pat{position:absolute;inset:0;pointer-events:none;color:var(--ink);opacity:.06;font-size:22px;line-height:1.75;padding:14px 20px;overflow:hidden;word-break:break-all;
  -webkit-mask-image:linear-gradient(180deg,transparent 0%,#000 60%);mask-image:linear-gradient(180deg,transparent 0%,#000 60%)}
@media(prefers-color-scheme:dark){footer .pat{opacity:.08}}
footer .wrap{position:relative}
footer .row{display:flex;justify-content:space-between;gap:30px;flex-wrap:wrap;align-items:center}
footer nav{display:flex;gap:24px;flex-wrap:wrap}
footer nav a:hover,footer nav a[aria-current]{color:var(--ink)}
footer .langs{display:flex;flex-wrap:wrap;gap:6px 18px;margin-top:26px;font-size:14px}
footer .langs a:hover,footer .langs a[aria-current]{color:var(--ink)}
footer .langs a[aria-current]{font-weight:600}
footer .base{display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap;margin-top:18px}
footer .copy{font-size:13px}
footer .social{display:flex;gap:10px}
footer .social a{width:40px;height:40px;border-radius:50%;display:grid;place-items:center;background:var(--bg);border:1px solid var(--line);color:var(--muted);transition:color .15s,border-color .15s}
footer .social a:hover{color:var(--brand);border-color:var(--brand)}
footer .social svg{width:20px;height:20px;fill:none;stroke:currentColor;stroke-width:1.6;stroke-linecap:round;stroke-linejoin:round}
.cell{height:1em;width:.667em;margin-right:.28em;fill:currentColor;display:inline-block;vertical-align:top}
.cell .o{opacity:.2}
@media(max-width:600px){
  section{padding:76px 0}.wrap{padding:0 16px}
  .page-hero{padding:52px 0 32px}.page-body{padding:0 0 76px}
  .page-body .card,.page-body .card.narrow{padding:30px 22px}
}
@media(prefers-reduced-motion:reduce){*{transition:none!important}html{scroll-behavior:auto}}
</style>
@yield('head')
</head>
<body>

<header class="nav">
  <div class="wrap">
    <a class="brand" href="{{ $home }}"><img src="/landing/icon.png" alt=""><span>{{ __('site.brand_short') }}</span></a>
    <nav class="nav-links">
      <a class="sec" href="{{ $home }}#how">{{ __('site.nav_how') }}</a><a class="sec" href="{{ $home }}#features">{{ __('site.nav_features') }}</a><a class="sec" href="{{ $home }}#languages">{{ __('site.nav_languages') }}</a><a class="sec" href="{{ $home }}#faq">{{ __('site.nav_faq') }}</a><a href="{{ Site::path('translator', $loc) }}" @if ($page === 'translator') aria-current="page" @endif>{{ __('site.nav_translator') }}</a><a href="{{ Site::path('contact', $loc) }}" @if ($page === 'contact') aria-current="page" @endif>{{ __('site.nav_contact') }}</a>
    </nav>
    <a class="btn" href="https://onelink.to/vjyqau" target="_blank">{{ __('site.get_app') }}</a>
  </div>
</header>

@yield('content')

<footer>
  <div class="pat" aria-hidden="true"></div>
  <div class="wrap">
    <div class="row">
      <a class="brand" href="{{ $home }}"><img src="/landing/icon.png" alt="">Braille Translator &amp; Scanner</a>
      <nav>
        <a href="{{ Site::path('translator', $loc) }}">{{ __('site.nav_translator') }}</a>
        <a href="{{ Site::path('photo', $loc) }}">{{ __('site.nav_photo') }}</a>
        <a href="{{ Site::path('totext', $loc) }}">{{ __('site.nav_totext') }}</a>
        <a href="https://buymeacoffee.com/braillerecognition">{{ __('site.donate') }}</a>
        <a href="{{ Site::path('contact', $loc) }}">{{ __('site.contact_us') }}</a>
        <a href="/privacy-policy" @if (request()->is('privacy-policy')) aria-current="page" @endif>{{ __('site.privacy') }}</a>
        <a href="/terms-of-use" @if (request()->is('terms-of-use')) aria-current="page" @endif>{{ __('site.terms') }}</a>
        <a href="/remove-profile" @if (request()->is('remove-profile')) aria-current="page" @endif>{{ __('site.delete_account') }}</a>
      </nav>
    </div>
    <div class="langs" aria-label="{{ __('site.language') }}">
      @foreach (Site::locales() as $l => $cfg)
        <a href="{{ Site::path($page ?? 'home', $l) }}" hreflang="{{ $l }}" lang="{{ $l }}" @if ($l === $loc) aria-current="true" @endif>{{ $cfg['name'] }}</a>
      @endforeach
    </div>
    <div class="base">
      <div class="copy">© 2026 <a href="https://alfocus.uz" target="_blank">AL-FOCUS TECH LLC</a>. {{ __('site.rights') }}</div>
      @include('partials.social')
    </div>
  </div>
</footer>

<script>
// Braille drawn as real dot cells (unicode braille renders faint and tiny).
const POS = [[0,0],[0,1],[0,2],[1,0],[1,1],[1,2]];
const cells = s => [...s].map(ch => { const b = ch.codePointAt(0) - 0x2800; if (b < 0 || b > 63) return ch;
  const dots = POS.map(([x,y],i) => `<circle cx="${3+x*6}" cy="${3+y*6}" r="2.1" ${b>>i&1 ? '' : 'class="o"'}/>`).join('');
  return `<svg class="cell" viewBox="0 0 12 18" aria-hidden="true">${b ? dots : ""}</svg>`; }).join('');
// The faint pattern behind the footer is real braille: the page's own line, over and over.
const ABC = '⠁⠃⠉⠙⠑⠋⠛⠓⠊⠚⠅⠇⠍⠝⠕⠏⠟⠗⠎⠞⠥⠧⠺⠭⠽⠵';
const line = 'point your phone at braille read it as text ';
document.querySelector('.pat').innerHTML = cells([...line.repeat(12)].map(c => c === ' ' ? '⠀' : ABC[c.charCodeAt(0) - 97]).join(''));
</script>
@yield('scripts')
</body>
</html>

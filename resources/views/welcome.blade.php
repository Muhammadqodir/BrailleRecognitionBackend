{{-- Landing page (rebuilt 2026-12): standalone, does not use layouts.base. Design source: BrailleRecognitionFlutter/smm/landing/final.html; media in public/landing. --}}
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
@php
    $seoTitle = 'Braille Translator & Scanner – Braille to Text App';
    $seoDescription = 'Take a photo of braille and read it as text in seconds. Braille translator app for iPhone and Android: 16 braille codes in 14 languages, detected automatically.';
    // Canonical host is fixed so http://, www. or IP visits never compete with the real URL.
    $seoUrl = 'https://braillerecognition.alfocus.uz/';
    $seoImage = 'https://braillerecognition.alfocus.uz/images/banner_2.png';
@endphp
<title>{{ $seoTitle }}</title>
<meta name="description" content="{{ $seoDescription }}">
<meta name="robots" content="index, follow, max-image-preview:large">
<link rel="canonical" href="{{ $seoUrl }}">
<meta name="theme-color" content="#009AD1">
<meta property="og:type" content="website">
<meta property="og:site_name" content="Braille Recognition">
<meta property="og:locale" content="en_US">
<meta property="og:url" content="{{ $seoUrl }}">
<meta property="og:title" content="{{ $seoTitle }}">
<meta property="og:description" content="{{ $seoDescription }}">
<meta property="og:image" content="{{ $seoImage }}">
<meta property="og:image:alt" content="Braille Translator & Scanner app turning a photo of braille into text">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ $seoTitle }}">
<meta name="twitter:description" content="{{ $seoDescription }}">
<meta name="twitter:image" content="{{ $seoImage }}">
<link rel="icon" href="/landing/icon.png">
<link rel="apple-touch-icon" href="/landing/icon.png">
{{-- Structured data. The FAQ answers mirror the FAQ section on the page. --}}
<script type="application/ld+json">
{!! json_encode([
    '@context' => 'https://schema.org',
    '@graph' => [
        [
            '@type' => 'Organization',
            '@id' => 'https://braillerecognition.alfocus.uz/#organization',
            'name' => 'AL-FOCUS TECH LLC',
            'url' => 'https://alfocus.uz',
            'logo' => 'https://braillerecognition.alfocus.uz/images/logo_new.png',
        ],
        [
            '@type' => 'MobileApplication',
            'name' => 'Braille Translator & Scanner',
            'alternateName' => 'BrailleRecognition',
            'operatingSystem' => 'iOS, Android',
            'applicationCategory' => 'EducationalApplication',
            'description' => 'AI braille translator app: take a photo of braille and read it as text. 16 braille codes in 14 languages, detected automatically.',
            'image' => 'https://braillerecognition.alfocus.uz/images/banner_2.png',
            'url' => 'https://braillerecognition.alfocus.uz/',
            'downloadUrl' => ['https://apps.apple.com/app/id1669110413', 'https://play.google.com/store/apps/details?id=uz.mq.braillerecognition'],
            'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'USD'],
            'publisher' => ['@id' => 'https://braillerecognition.alfocus.uz/#organization'],
        ],
        [
            '@type' => 'FAQPage',
            'mainEntity' => array_map(fn ($qa) => [
                '@type' => 'Question',
                'name' => $qa[0],
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $qa[1]],
            ], [
                    ['What is Braille Translator & Scanner?', 'An AI-powered mobile app (formerly BrailleRecognition) that translates braille into readable plain text. It makes braille accessible to people who don\'t know it, so educators, parents and caregivers can work with visually impaired people more easily.'],
                    ['Who is this app for?', 'Anyone who needs to understand braille but doesn\'t read it: educators helping students with assignments or learning materials; parents and caregivers checking homework or reading braille notes; volunteers and social workers supporting visually impaired communities.'],
                    ['Which braille languages can it read?', '16 braille codes: English grade 1 and grade 2, Spanish, French, Portuguese, German, Italian, Dutch, Polish, Latvian, Greek, Russian, Uzbek (Cyrillic and Latin), Arabic and Indonesian. Auto-detect picks the right one for each page.'],
                    ['Can visually impaired people use the app directly?', 'The app is designed for people who support visually impaired individuals, such as teachers or family members. It is not optimised for direct use by blind users, but they benefit through the translations.'],
                    ['How do I take a picture for the best accuracy?', 'Make sure the image is clear and has good contrast, the light falls at a low angle from the top of the page, and you photograph the page straight from above.'],
                    ['Does it work on iPhone and Android?', 'Yes. Get it on the App Store for iPhone and iPad, or on Google Play for Android phones.']
            ]),
        ],
    ],
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
</script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Poppins:wght@600;700&display=swap" rel="stylesheet">
<script>
// Saved theme first, so the page never flashes the wrong one.
try { const t = localStorage.getItem('theme'); if (t) document.documentElement.dataset.theme = t; } catch (e) {}
</script>
<style>
/* Colours follow the app's own theme (themes.dart): light and dark. */
:root{
  --bg:#fff; --alt:#F3F7FA; --surface:#fff; --ink:#0B1B2B; --muted:#55687A; --line:#E3EAF0;
  --brand:#009AD1; --brand-ink:#0079A6; --brand-soft:#E5F5FB;
  --grad:linear-gradient(90deg,#95DBF6 0%,#11B1EE 66%,#11B1EE 100%);
  --btn-shadow:0 4px 20px 1px rgba(0,154,209,.4);
  --card-shadow:0 4px 20px 1px rgba(158,158,158,.15);
  --card-line:transparent;
  --nav:rgba(255,255,255,.82); --screen:#f4f6f8;
  --r-lg:32px; --r-md:24px; --max:1160px;
  color-scheme:light;
}
@media (prefers-color-scheme:dark){
  :root:not([data-theme="light"]){
    --bg:#111418; --alt:#0C0F12; --surface:#1B1F24; --ink:#E8EAED; --muted:#A3AAB2; --line:#2A3037;
    --brand:#1FA7DB; --brand-ink:#8BD8F5; --brand-soft:#16323F;
    --grad:linear-gradient(90deg,#1592C8 0%,#0A6C9C 66%,#0A6C9C 100%);
    --btn-shadow:0 4px 20px 1px rgba(21,146,200,.35);
    --card-shadow:0 4px 20px 1px rgba(0,0,0,.3);
    --card-line:rgba(255,255,255,.05);
    --nav:rgba(17,20,24,.8); --screen:#1B1F24;
    color-scheme:dark;
  }
}
:root[data-theme="dark"]{
  --bg:#111418; --alt:#0C0F12; --surface:#1B1F24; --ink:#E8EAED; --muted:#A3AAB2; --line:#2A3037;
  --brand:#1FA7DB; --brand-ink:#8BD8F5; --brand-soft:#16323F;
  --grad:linear-gradient(90deg,#1592C8 0%,#0A6C9C 66%,#0A6C9C 100%);
  --btn-shadow:0 4px 20px 1px rgba(21,146,200,.35);
  --card-shadow:0 4px 20px 1px rgba(0,0,0,.3);
  --card-line:rgba(255,255,255,.05);
  --nav:rgba(17,20,24,.8); --screen:#1B1F24;
  color-scheme:dark;
}
*{box-sizing:border-box;margin:0;padding:0}
html{scroll-behavior:smooth}
body{font-family:Inter,system-ui,-apple-system,sans-serif;color:var(--ink);background:var(--bg);-webkit-font-smoothing:antialiased;line-height:1.55;font-size:17px;transition:background .3s,color .3s}
img,video{display:block;max-width:100%}
a{color:inherit;text-decoration:none}
.wrap{max-width:var(--max);margin:0 auto;padding:0 24px}
h1,h2,h3{letter-spacing:-.025em;line-height:1.08}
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
.btn{white-space:nowrap;display:inline-flex;align-items:center;justify-content:center;gap:8px;height:44px;padding:0 24px;border-radius:24px;font-family:Poppins,Inter,sans-serif;font-weight:700;font-size:15px;color:#fff;background:var(--grad);box-shadow:var(--btn-shadow);transition:transform .15s,opacity .15s,filter .2s}
.btn:hover{filter:brightness(1.05)}
.btn:active{transform:scale(.95);opacity:.85}

/* nav */
.nav{position:sticky;top:0;z-index:50;background:var(--nav);backdrop-filter:saturate(180%) blur(18px);-webkit-backdrop-filter:saturate(180%) blur(18px);border-bottom:1px solid var(--line)}
.nav .wrap{display:flex;align-items:center;height:64px;gap:28px}
.brand{display:flex;align-items:center;gap:10px;font-weight:700;font-size:16px;letter-spacing:-.01em}
.brand img{width:32px;height:32px;border-radius:8px}
.nav-links{display:flex;gap:26px;margin-left:auto;font-size:15px;color:var(--muted)}
.nav-links a:hover{color:var(--ink)}
.theme{flex:none;width:40px;height:40px;border-radius:50%;border:0;cursor:pointer;display:grid;place-items:center;background:var(--alt);color:var(--ink);transition:background .2s}
.theme:hover{background:var(--line)}
.theme svg{width:19px;height:19px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
.theme .sun{display:none}
html[data-dark] .theme .sun{display:block}
html[data-dark] .theme .moon{display:none}
.nav .theme{margin-left:-10px}
@media(max-width:860px){.nav-links{display:none}.nav .theme{margin-left:auto}.nav .wrap{gap:12px}}
@media(max-width:480px){.brand span{display:none}}

/* store badges */
.stores{display:flex;gap:12px;flex-wrap:wrap}
.center .stores{justify-content:center}
.store{display:inline-flex;align-items:center;gap:10px;height:56px;padding:0 20px 0 16px;border-radius:14px;background:#000;color:#fff;transition:transform .2s;box-shadow:inset 0 0 0 1px rgba(255,255,255,.14)}
.store:hover{transform:translateY(-2px)}
html[data-dark] .store{background:#fff;color:#000;box-shadow:none}
.store svg{width:26px;height:26px;fill:currentColor;flex:none}
.store small{display:block;font-size:11px;opacity:.8;line-height:1.1}
.store b{display:block;font-size:19px;font-weight:600;line-height:1.15;letter-spacing:-.01em}

/* phone */
.phone{position:relative;width:300px;aspect-ratio:1412/2960}
.phone:before{content:"";position:absolute;inset:.6%;border-radius:15.5%/7.4%;box-shadow:0 40px 80px -30px rgba(11,27,43,.45),0 18px 36px -18px rgba(11,27,43,.3)}
.phone video,.phone img{position:absolute;left:3.258%;top:1.554%;width:93.484%;height:96.892%;object-fit:cover;background:var(--screen);
  -webkit-mask:url(/landing/phone_mask.png) 0 0/100% 100% no-repeat;mask:url(/landing/phone_mask.png) 0 0/100% 100% no-repeat}
.phone:after{content:"";position:absolute;inset:0;background:url(/landing/phone_frame.png) 0 0/100% 100% no-repeat;pointer-events:none}
html[data-dark] .phone:before{box-shadow:0 40px 80px -30px rgba(0,0,0,.7),0 0 0 1px rgba(255,255,255,.06)}

/* hero */
.hero{padding:76px 0 0;overflow:hidden;background:linear-gradient(180deg,var(--bg) 0%,var(--bg) 55%,var(--alt) 100%)}
.pill{display:inline-flex;gap:8px;align-items:center;padding:6px 14px 6px 6px;border-radius:999px;background:var(--brand-soft);color:var(--brand-ink);font-size:14px;font-weight:600;margin-bottom:26px}
.pill span{background:var(--grad);color:#fff;border-radius:999px;padding:2px 10px;font-size:12px;font-family:Poppins,Inter,sans-serif}
.hero h1{font-size:clamp(40px,7vw,84px);font-weight:800;letter-spacing:-.04em;max-width:900px;margin:0 auto 22px}
.hero h1 em{font-style:normal;color:var(--brand)}
.hero .lead{margin-bottom:34px}
.trust{display:flex;justify-content:center;gap:28px;flex-wrap:wrap;margin-top:26px;font-size:14px;color:var(--muted)}
.trust b{color:var(--ink)}
.stage{position:relative;display:flex;justify-content:center;align-items:flex-end;margin-top:64px;height:560px}
.stage .phone{flex:none}
.stage .side{width:250px;margin-bottom:-40px;opacity:.97}
.stage .side.l{transform:translateX(40px) rotate(-6deg);z-index:1}
.stage .side.r{transform:translateX(-40px) rotate(6deg);z-index:1}
.stage .main{z-index:2;width:310px;margin-bottom:-80px}
.float{position:absolute;z-index:3;background:var(--surface);border-radius:18px;padding:12px 16px;font-size:14px;box-shadow:0 14px 34px -12px rgba(11,27,43,.28),inset 0 0 0 1px var(--card-line);display:flex;gap:10px;align-items:center;font-weight:600;text-align:left}
.float i{font-style:normal;width:30px;height:30px;border-radius:9px;display:grid;place-items:center;background:var(--brand-soft);color:var(--brand-ink);font-size:16px}
.float small{display:block;font-weight:500;color:var(--muted);font-size:12px}
.f1{left:calc(50% - 420px);top:120px}.f2{right:calc(50% - 430px);top:210px}
@media(max-width:860px){.stage{height:520px}.stage .side,.float{display:none}.stage .main{width:270px}}

/* logos */
.logos{padding:56px 0;border-bottom:1px solid var(--line);background:var(--alt)}
.logos p{text-align:center;font-size:14px;color:var(--muted);margin-bottom:24px}
.logos .row{display:flex;justify-content:center;align-items:center;gap:52px;flex-wrap:wrap}
.logos img{height:34px;width:auto;filter:grayscale(1);opacity:.6;transition:.25s}
.logos a:hover img{filter:none;opacity:1}
html[data-dark] .logos img{filter:brightness(0) invert(1);opacity:.5}
html[data-dark] .logos a:hover img{opacity:.9}

/* steps */
.how{display:grid;grid-template-columns:1fr 380px;gap:80px;align-items:center;margin-top:60px}
.steps{display:grid;gap:10px}
.step{display:grid;grid-template-columns:44px 1fr;gap:16px;padding:22px 24px;border-radius:var(--r-md);cursor:pointer;transition:background .25s,box-shadow .25s;text-align:left;background:none;border:0;font:inherit;color:inherit}
.step:hover{background:var(--alt)}
.step .n{width:44px;height:44px;border-radius:50%;display:grid;place-items:center;font-weight:700;font-family:Poppins,Inter,sans-serif;background:var(--alt);color:var(--muted);transition:.25s}
.step h3{font-size:20px;margin:8px 0 4px}
.step p{color:var(--muted);font-size:16px;display:none}
.step .bar{grid-column:2;height:3px;border-radius:3px;background:var(--line);margin-top:14px;overflow:hidden;display:none}
.step .bar i{display:block;height:100%;width:0;background:var(--grad)}
.step.on{background:var(--surface);box-shadow:var(--card-shadow),inset 0 0 0 1px var(--card-line)}
.step.on .n{background:var(--grad);color:#fff;box-shadow:var(--btn-shadow)}
.step.on p,.step.on .bar{display:block}
.how .phone{width:330px;justify-self:center}
@media(max-width:900px){.how{grid-template-columns:1fr;gap:40px}.how .phone{order:-1;width:270px}}

/* features: one section, four app cards, each with its phone peeking up */
.bento{display:grid;grid-template-columns:repeat(2,1fr);gap:22px;margin-top:56px;text-align:left}
.fc{display:flex;flex-direction:column;overflow:hidden;padding:36px 36px 0}
.fc .eyebrow{margin-bottom:10px}
.fc h3{font-size:clamp(24px,2.4vw,30px);font-weight:800;letter-spacing:-.025em;margin-bottom:10px}
.fc p{color:var(--muted);font-size:16px;max-width:440px}
.tags{display:flex;flex-wrap:wrap;gap:8px;margin-top:16px}
.tags span{font-size:13px;font-weight:600;padding:6px 12px;border-radius:999px;background:var(--brand-soft);color:var(--brand-ink)}
.peek{margin-top:auto;padding-top:34px;height:440px;display:flex;justify-content:center;align-items:flex-start;gap:18px;overflow:hidden}
.peek .phone{width:270px;flex:none}
.peek.two .phone{width:220px}
.peek.two .phone:last-child{margin-top:46px}
@media(max-width:900px){.bento{grid-template-columns:1fr}.fc{padding:28px 24px 0}.peek{height:380px}.peek .phone{width:240px}.peek.two .phone{width:46%;max-width:210px}}

.cards{display:grid;grid-template-columns:repeat(4,1fr);gap:18px;margin-top:22px;text-align:left}
.card{padding:28px}
.ic,.who .em{display:grid;place-items:center;background:var(--brand-soft);border-radius:16px}
.ic svg,.who .em svg{fill:none;stroke:url(#appG);stroke-width:1.5;stroke-linecap:round;stroke-linejoin:round}
.ic svg .f,.who .em svg .f{fill:url(#appG);stroke:none}
.card .ic{width:52px;height:52px;margin-bottom:20px}
.card .ic svg{width:28px;height:28px}
.card h3{font-size:19px;margin-bottom:8px}
.card p{color:var(--muted);font-size:15.5px}
@media(max-width:1000px){.cards{grid-template-columns:1fr 1fr}}
@media(max-width:560px){.cards{grid-template-columns:1fr}}

/* languages */
.chips{display:flex;flex-wrap:wrap;justify-content:center;gap:10px;margin-top:44px;max-width:900px;margin-left:auto;margin-right:auto}
.chip{padding:11px 18px;border-radius:999px;background:var(--surface);box-shadow:var(--card-shadow),inset 0 0 0 1px var(--card-line);font-weight:500;font-size:15.5px}
.chip small{color:var(--muted);font-weight:500;margin-left:4px}
.chip.auto{background:var(--grad);color:#fff;font-weight:600;box-shadow:var(--btn-shadow)}

/* who */
.who{display:grid;grid-template-columns:repeat(3,1fr);gap:18px;margin-top:50px}
.who .card{padding:36px 34px 34px;position:relative;overflow:hidden}
.who .em{width:72px;height:72px;border-radius:20px;margin-bottom:24px}
.who .em svg{width:40px;height:40px}
.who h3{font-size:22px;margin-bottom:8px}
.who p{color:var(--muted)}
/* a faint braille cell in the corner of each card, like the footer */
.who .card:after{content:"";position:absolute;right:-6px;top:22px;width:92px;height:132px;opacity:.07;
  background:radial-gradient(circle,var(--ink) 9px,transparent 10px) 0 0/46px 44px}
@media(max-width:900px){.who{grid-template-columns:1fr}}

/* tips */
.tips{display:grid;grid-template-columns:repeat(3,1fr);gap:18px;margin-top:50px}
.tip{overflow:hidden}
.tip .art{height:210px;background:var(--brand-soft);display:grid;place-items:center;margin:10px 10px 0;border-radius:18px}
.tip .art svg{width:86%;max-width:270px;height:auto}
.tip .t{padding:22px 24px 26px}
.tip h3{font-size:18px;margin-bottom:6px}
.tip p{color:var(--muted);font-size:15.5px}
@media(max-width:900px){.tips{grid-template-columns:1fr}}

/* demo */
.demo{margin-top:50px;position:relative;border-radius:var(--r-lg);overflow:hidden;background:#000;aspect-ratio:16/9;box-shadow:0 40px 80px -40px rgba(11,27,43,.5)}
.demo video{width:100%;height:100%}
.demo button{position:absolute;inset:0;border:0;cursor:pointer;background:center/cover;display:grid;place-items:center}
.demo button span{width:88px;height:88px;border-radius:50%;background:var(--grad);display:grid;place-items:center;box-shadow:0 10px 30px rgba(0,0,0,.3),var(--btn-shadow);transition:transform .2s}
.demo button:hover span{transform:scale(1.07)}
.demo button svg{width:30px;margin-left:5px;fill:#fff}

/* news */
.news{display:grid;grid-template-columns:repeat(4,1fr);gap:18px;margin-top:50px}
.post{display:flex;flex-direction:column;overflow:hidden;transition:transform .25s}
.post:hover{transform:translateY(-4px)}
.post .im{aspect-ratio:16/10;background:var(--brand) center/cover}
.post .im.plain{display:grid;place-items:center;color:#fff;font-weight:800;font-size:22px;letter-spacing:-.02em;background:linear-gradient(135deg,#11B1EE,#0A6C9C)}
.post .t{padding:20px;display:flex;flex-direction:column;gap:8px;flex:1}
.post time{font-size:13px;color:var(--muted)}
.post h3{font-size:17px;line-height:1.3}
@media(max-width:1000px){.news{grid-template-columns:1fr 1fr}}
@media(max-width:560px){.news{grid-template-columns:1fr}}

/* faq */
.faq{max-width:820px;margin:50px auto 0;display:grid;gap:12px}
.faq summary{list-style:none;cursor:pointer;padding:22px 26px;font-weight:600;font-size:18px;display:flex;justify-content:space-between;gap:20px;align-items:center}
.faq summary::-webkit-details-marker{display:none}
.faq summary:after{content:"+";flex:none;width:30px;height:30px;border-radius:50%;display:grid;place-items:center;background:var(--brand-soft);color:var(--brand-ink);font-size:20px;font-weight:500;line-height:1;transition:transform .25s}
.faq details[open] summary:after{transform:rotate(45deg)}
.faq .a{padding:0 26px 24px;color:var(--muted);max-width:720px}
.faq .a ul{margin:10px 0 0 20px}

/* get the app: C's camera card, in its own section */
.get{padding:110px 0}
.cta{position:relative;border-radius:36px;padding:80px 70px;background:radial-gradient(120% 140% at 85% 0%,rgba(17,177,238,.32),transparent 55%),#1B1F24;color:#E8EAED;box-shadow:inset 0 0 0 1px rgba(255,255,255,.08),0 40px 80px -40px rgba(11,27,43,.55);display:grid;grid-template-columns:1fr auto;gap:60px;align-items:center}
.cta .icon{width:72px;height:72px;border-radius:18px;margin-bottom:26px;box-shadow:0 10px 30px rgba(0,0,0,.35)}
.cta h2{margin-bottom:16px;color:#fff}
.cta h2 span{background:linear-gradient(90deg,#95DBF6,#11B1EE);-webkit-background-clip:text;background-clip:text;color:transparent}
.cta p{color:#A3AAB2;font-size:19px;margin-bottom:34px}
.cta .store{background:#fff;color:#000;box-shadow:none}
.cta .store.dark{background:transparent;color:#fff;box-shadow:inset 0 0 0 1px rgba(255,255,255,.25)}
.qr{background:#fff;border-radius:22px;padding:18px;text-align:center;color:#0B1B2B;font-size:13px;font-weight:600;width:204px}
.qr img{width:168px;height:168px;margin-bottom:8px}
@media(max-width:860px){.cta{grid-template-columns:1fr;padding:46px 26px}.qr{display:none}}

/* footer: light or dark with the page, a faint pattern of real braille behind it */
footer{position:relative;overflow:hidden;background:var(--alt);border-top:1px solid var(--line);padding:56px 0 64px;font-size:15px;color:var(--muted)}
footer .pat{position:absolute;inset:0;pointer-events:none;color:var(--ink);opacity:.06;font-size:22px;line-height:1.75;padding:14px 20px;overflow:hidden;word-break:break-all;
  -webkit-mask-image:linear-gradient(180deg,transparent 0%,#000 60%);mask-image:linear-gradient(180deg,transparent 0%,#000 60%)}
html[data-dark] footer .pat{opacity:.08}
footer .wrap{position:relative}
footer .row{display:flex;justify-content:space-between;gap:30px;flex-wrap:wrap;align-items:center}
footer nav{display:flex;gap:24px;flex-wrap:wrap}
footer nav a:hover{color:var(--ink)}
footer .copy{margin-top:26px;font-size:13px}
.cell{height:1em;width:.667em;margin-right:.28em;fill:currentColor;display:inline-block;vertical-align:top}
.cell .o{opacity:.2}
@media(max-width:600px){section,.get{padding:76px 0}.wrap{padding:0 16px}}
@media(prefers-reduced-motion:reduce){*{transition:none!important}html{scroll-behavior:auto}}
</style>
</head>
<body>

<svg width="0" height="0" style="position:absolute" aria-hidden="true"><defs>
  <linearGradient id="tBeam" x1="0" y1="0" x2="1" y2=".55"><stop offset="0" stop-color="#FFD66B" stop-opacity=".45"/><stop offset="1" stop-color="#FFD66B" stop-opacity="0"/></linearGradient>
  <radialGradient id="tGlow"><stop offset="0" stop-color="#FFE08A"/><stop offset="1" stop-color="#FFE08A" stop-opacity="0"/></radialGradient>
  <linearGradient id="appG" gradientUnits="userSpaceOnUse" x1="22" y1="16" x2="1" y2="13"><stop offset="0" stop-color="#0AB0EF"/><stop offset=".45" stop-color="#4AB7E0"/><stop offset=".88" stop-color="#B3EAFF"/></linearGradient>
  <filter id="tSoft"><feGaussianBlur stdDeviation="3"/></filter><filter id="tBlur"><feGaussianBlur stdDeviation="1.8"/></filter>
</defs></svg>

<header class="nav">
  <div class="wrap">
    <a class="brand" href="/"><img src="/landing/icon.png" alt=""><span>Braille Translator</span></a>
    <nav class="nav-links">
      <a href="#how">How it works</a><a href="#features">Features</a><a href="#languages">Languages</a><a href="#faq">FAQ</a><a href="https://buymeacoffee.com/braillerecognition">Donate</a><a href="mailto:mqodir777@gmail.com">Contact</a>
    </nav>
    <button class="theme" id="theme" aria-label="Switch light or dark mode">
      <svg class="moon" viewBox="0 0 24 24"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg>
      <svg class="sun" viewBox="0 0 24 24"><circle cx="12" cy="12" r="4.5"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
    </button>
    <a class="btn" href="https://onelink.to/vjyqau" target="_blank">Get the app</a>
  </div>
</header>

<section class="hero center">
  <div class="wrap">
    <div class="pill"><span>New</span> Auto-detects 16 braille codes</div>
    <h1>Point your phone at braille. <em>Read it as text.</em></h1>
    <p class="lead">An AI braille translator for teachers, parents and caregivers. Snap a page from a book, a worksheet or a label, and read it in plain text in seconds.</p>
    <div class="stores">
      <a class="store" href="https://apps.apple.com/app/id1669110413" target="_blank"><svg viewBox="0 0 24 24"><path d="M18.71 19.5c-.83 1.24-1.71 2.45-3.05 2.47-1.34.03-1.77-.79-3.29-.79-1.53 0-2 .77-3.27.82-1.31.05-2.3-1.32-3.14-2.53C4.25 17 2.94 12.45 4.7 9.39c.87-1.52 2.43-2.48 4.12-2.51 1.28-.02 2.5.87 3.29.87.78 0 2.26-1.07 3.81-.91.65.03 2.47.26 3.64 1.98-.09.06-2.17 1.28-2.15 3.81.03 3.02 2.65 4.03 2.68 4.04-.03.07-.42 1.44-1.38 2.83M13 3.5c.73-.83 1.94-1.46 2.94-1.5.13 1.17-.34 2.35-1.04 3.19-.69.85-1.83 1.51-2.95 1.42-.15-1.15.41-2.35 1.05-3.11z"/></svg><span><small>Download on the</small><b>App Store</b></span></a>
      <a class="store" href="https://play.google.com/store/apps/details?id=uz.mq.braillerecognition" target="_blank"><svg viewBox="0 0 24 24"><path d="M3.6 1.8 13.8 12 3.6 22.2c-.4-.2-.6-.6-.6-1.1V2.9c0-.5.2-.9.6-1.1zm11.6 11.6 2.5 2.5-11.3 6.4 8.8-8.9zm3.9-3.9 3 1.7c.8.5.8 1.6 0 2.1l-3 1.7-2.7-2.7 2.7-2.8zM6.4 1.7l11.3 6.4-2.5 2.5-8.8-8.9z"/></svg><span><small>Get it on</small><b>Google Play</b></span></a>
    </div>
    <div class="trust"><span><b>50,000+</b> installs</span><span><b>16</b> braille codes</span><span><b>iPhone</b> &amp; <b>Android</b></span></div>
    <div class="stage">
      <div class="float f1"><i>⠿</i><span>Every cell read<small>Letters shown on the photo</small></span></div>
      <div class="float f2"><i>✦</i><span>French detected<small>No setup needed</small></span></div>
      <div class="phone side l"><video data-src="/landing/marked.mp4" poster="/landing/marked.jpg" muted loop playsinline></video></div>
      <div class="phone main"><video data-src="/landing/scan.mp4" poster="/landing/scan.jpg" muted loop playsinline></video></div>
      <div class="phone side r"><video data-src="/landing/auto.mp4" poster="/landing/auto.jpg" muted loop playsinline></video></div>
    </div>
  </div>
</section>

<div class="logos">
  <div class="wrap">
    <p>Backed by industry leaders and innovators</p>
    <div class="row">
      <a href="https://yandex.cloud/" target="_blank"><img src="/landing/yandex.png" alt="Yandex"></a>
      <a href="https://astanahub.com/" target="_blank"><img src="/landing/astana_hub.png" alt="Astana Hub"></a>
      <a href="https://it-park.uz/" target="_blank"><img src="/landing/it_park.png" alt="IT Park"></a>
      <a href="https://www.hse.ru/en/" target="_blank"><img src="/landing/hse.png" alt="HSE University"></a>
      <a href="https://verdi.uz/" target="_blank"><img src="/landing/verdi.png" alt="Verdi"></a>
    </div>
  </div>
</div>

<section id="how">
  <div class="wrap">
    <div class="eyebrow">How it works</div>
    <h2>From a braille page to text<br>in four steps.</h2>
    <div class="how">
      <div class="steps" id="steps">
        <button class="step on" data-v="/landing/scan.mp4"><span class="n">1</span><span><h3>Take a picture</h3><p>Open the camera over a braille page. The app waits until every cell is sharp, then takes the photo by itself.</p></span><span class="bar"><i></i></span></button>
        <button class="step" data-v="/landing/marked.mp4"><span class="n">2</span><span><h3>AI finds every cell</h3><p>The app's AI analyses the photo and recognises each braille character, then shows every letter right on its cell so you can check it.</p></span><span class="bar"><i></i></span></button>
        <button class="step" data-v="/landing/auto.mp4"><span class="n">3</span><span><h3>Read it as plain text</h3><p>Braille is converted into text in its own language, detected automatically. Not right? Pick another language without a new photo.</p></span><span class="bar"><i></i></span></button>
        <button class="step" data-v="/landing/history.mp4"><span class="n">4</span><span><h3>Save or share</h3><p>Every scan is kept in your history. Star the ones you need again, copy the text or share it to email and messaging apps.</p></span><span class="bar"><i></i></span></button>
      </div>
      <div class="phone"><video id="stepVideo" src="/landing/scan.mp4" poster="/landing/scan.jpg" muted playsinline autoplay></video></div>
    </div>
  </div>
</section>

<section id="features" class="alt">
  <div class="wrap center">
    <div class="eyebrow">Features</div>
    <h2>Everything you need,<br>in one app.</h2>
    <div class="bento">
      <div class="fc">
        <div class="eyebrow">Auto-detect</div>
        <h3>It knows which braille it's reading.</h3>
        <p>Leave it on Auto-detect and the app works out the braille code from the page itself, whether it's French, Russian or Spanish.</p>
        <div class="tags"><span>16 braille codes</span><span>English grade 1 &amp; 2</span><span>Best matches first</span></div>
        <div class="peek"><div class="phone"><video data-src="/landing/auto.mp4" poster="/landing/auto.jpg" muted loop playsinline></video></div></div>
      </div>
      <div class="fc">
        <div class="eyebrow">Check every letter</div>
        <h3>See the text right on the braille.</h3>
        <p>Every cell on the photo carries its letter. Zoom in to check a word, or flip to see the dots, so you always know what the app read.</p>
        <div class="tags"><span>Letters on the photo</span><span>Text or braille view</span></div>
        <div class="peek"><div class="phone"><video data-src="/landing/marked.mp4" poster="/landing/marked.jpg" muted loop playsinline></video></div></div>
      </div>
    </div>

    <div class="cards">
      <div class="card"><div class="ic"><svg viewBox="0 0 24 24"><path d="M10.6 4.6l1.35 3.55c.15.4.47.72.88.87l3.52 1.33-3.52 1.33c-.4.15-.73.47-.88.87L10.6 16.1l-1.35-3.55a1.5 1.5 0 0 0-.88-.87L4.85 10.35l3.52-1.33c.41-.15.73-.47.88-.87L10.6 4.6z"/><path d="M18 14.6l.6 1.55 1.55.6-1.55.6-.6 1.55-.6-1.55-1.55-.6 1.55-.6.6-1.55z"/><path d="M17.5 3.25v2.5M18.75 4.5h-2.5"/></svg></div><h3>AI recognition</h3><p>No need to type braille by hand. Just scan and let the app do the work.</p></div>
      <div class="card"><div class="ic"><svg viewBox="0 0 24 24"><path d="M13.45 2.95L5.6 12.6c-.45.55-.06 1.38.65 1.38h4.95l-.85 6.1c-.1.75.84 1.15 1.3.56l7.75-9.6c.45-.55.06-1.38-.65-1.38h-4.85l.85-6.1c.1-.76-.85-1.15-1.3-.56z"/></svg></div><h3>Fast and accurate</h3><p>Converts braille into text in seconds, trained on thousands of real phone photos.</p></div>
      <div class="card"><div class="ic"><svg viewBox="0 0 24 24"><path d="M8.95 2.75h6.1c2.2 0 3.45 1.25 3.45 3.45v11.6c0 2.2-1.25 3.45-3.45 3.45h-6.1c-2.2 0-3.45-1.25-3.45-3.45V6.2c0-2.2 1.25-3.45 3.45-3.45z"/><path d="M10.6 18.05h2.8"/><path d="M10.4 5.7h3.2"/></svg></div><h3>Runs on your phone</h3><p>Recognition happens on the device itself, so results appear quickly.</p></div>
      <div class="card"><div class="ic"><svg viewBox="0 0 24 24"><path d="M12 21.25c6.17 0 9.25-3.08 9.25-9.25S18.17 2.75 12 2.75 2.75 5.83 2.75 12 5.83 21.25 12 21.25z"/><path d="M8.5 14.2c.85 1.25 2.05 1.9 3.5 1.9s2.65-.65 3.5-1.9"/><path d="M9.1 9.6v.4M14.9 9.6v.4"/></svg></div><h3>User-friendly</h3><p>Built for people who don't read braille, with a simple interface anyone can use.</p></div>
    </div>
  </div>
</section>

<section id="languages" class="center">
  <div class="wrap">
    <div class="eyebrow">Languages</div>
    <h2>16 braille codes. One tap.</h2>
    <p class="lead" style="margin-top:18px">Or no tap at all: Auto-detect picks the right one for each page.</p>
    <div class="chips">
      <span class="chip auto">✦ Auto-detect</span>
      <span class="chip">English <small>grade 1</small></span><span class="chip">English <small>grade 2</small></span><span class="chip">Spanish</span><span class="chip">French</span><span class="chip">Portuguese</span><span class="chip">German</span><span class="chip">Italian</span><span class="chip">Dutch</span><span class="chip">Polish</span><span class="chip">Latvian</span><span class="chip">Greek</span><span class="chip">Russian</span><span class="chip">Uzbek <small>Cyrillic</small></span><span class="chip">Uzbek <small>Latin</small></span><span class="chip">Arabic</span><span class="chip">Indonesian</span>
    </div>
  </div>
</section>

<section class="alt">
  <div class="wrap center">
    <div class="eyebrow">Who it's for</div>
    <h2>For everyone who supports<br>a braille reader.</h2>
    <div class="who" style="text-align:left">
      <div class="card"><div class="em"><svg viewBox="0 0 24 24"><path d="M6.4 3.75h11.2c1.95 0 3.15 1.2 3.15 3.15v5.95c0 1.95-1.2 3.15-3.15 3.15H6.4c-1.95 0-3.15-1.2-3.15-3.15V6.9c0-1.95 1.2-3.15 3.15-3.15z"/><path d="M8.6 16.1l-1.9 4.15M15.4 16.1l1.9 4.15"/><g class="f"><circle cx="7.9" cy="8.2" r=".95"/><circle cx="7.9" cy="11.2" r=".95"/><circle cx="10.4" cy="8.2" r=".95"/><circle cx="14" cy="8.2" r=".95"/><circle cx="16.5" cy="11.2" r=".95"/><circle cx="14" cy="11.2" r=".95"/></g></svg></div><h3>Teachers</h3><p>Check students' assignments and learning materials without learning braille first.</p></div>
      <div class="card"><div class="em"><svg viewBox="0 0 24 24"><path d="M9.2 14.6c-3.05 0-5.65.46-5.65 2.3 0 1.85 2.58 2.32 5.65 2.32 3.04 0 5.64-.45 5.64-2.3 0-1.84-2.58-2.32-5.64-2.32z"/><path d="M9.2 11.98a3.62 3.62 0 1 0-3.62-3.62 3.6 3.6 0 0 0 3.6 3.62h.02z"/><path d="M17.4 12.6a2.45 2.45 0 1 0 0-4.9 2.45 2.45 0 0 0 0 4.9z"/><path d="M16.9 15.1c2.25-.1 3.95.5 3.95 1.65 0 .7-.6 1.12-1.6 1.35"/></svg></div><h3>Parents &amp; caregivers</h3><p>Read homework and braille notes, and stay involved in your child's learning.</p></div>
      <div class="card"><div class="em"><svg viewBox="0 0 24 24"><path d="M8.3 7.05c-.6-1.88.1-4.02 2.07-4.66a3.37 3.37 0 0 1 3.03.5 3.4 3.4 0 0 1 3.04-.5c1.97.64 2.68 2.78 2.08 4.66-.94 2.98-5.12 5.27-5.12 5.27S9.27 10.06 8.3 7.05z"/><path d="M2.75 14.75h2.6l3.35 2h3.55a1.35 1.35 0 0 1 0 2.7H8.6"/><path d="M12.25 19.45h3.35l4.95-2.75a1.4 1.4 0 0 0-1.3-2.47l-4.1 1.95"/></svg></div><h3>Volunteers &amp; social workers</h3><p>Support visually impaired communities with labels, letters and documents.</p></div>
    </div>
  </div>
</section>

<section>
  <div class="wrap center">
    <div class="eyebrow">Tips</div>
    <h2>Three tips for the best result.</h2>
    <div class="tips" style="text-align:left">
      <div class="tip"><div class="art"><svg viewBox="0 0 240 160"><ellipse cx="120" cy="144" rx="112" ry="8" fill="#0B1B2B" opacity=".12" filter="url(#tSoft)"/><polygon points="46,72 194,72 224,138 16,138" fill="#fff"/><polygon points="16,138 224,138 224,141 16,141" fill="#D5E0E8"/><polygon points="20,22 34,10 214,104 150,138 40,110" fill="url(#tBeam)"/><ellipse cx="58.3" cy="88.2" rx="3.8" ry="2.4" fill="#0B1B2B" opacity=".4"/><circle cx="55.5" cy="86.5" r="3.1" fill="#fff" stroke="#E3EAF0" stroke-width=".6"/><circle cx="54.6" cy="85.6" r="1.1" fill="#FFF3C4"/><ellipse cx="54.4" cy="99.6" rx="4.2" ry="2.7" fill="#0B1B2B" opacity=".4"/><circle cx="51.4" cy="97.7" r="3.3" fill="#fff" stroke="#E3EAF0" stroke-width=".6"/><circle cx="50.4" cy="96.7" r="1.2" fill="#FFF3C4"/><ellipse cx="77.6" cy="88.2" rx="3.8" ry="2.4" fill="#0B1B2B" opacity=".4"/><circle cx="74.9" cy="86.5" r="3.1" fill="#fff" stroke="#E3EAF0" stroke-width=".6"/><circle cx="73.9" cy="85.6" r="1.1" fill="#FFF3C4"/><ellipse cx="75.0" cy="99.6" rx="4.2" ry="2.7" fill="#0B1B2B" opacity=".4"/><circle cx="72.0" cy="97.7" r="3.3" fill="#fff" stroke="#E3EAF0" stroke-width=".6"/><circle cx="71.0" cy="96.7" r="1.2" fill="#FFF3C4"/><ellipse cx="72.4" cy="110.9" rx="4.5" ry="2.9" fill="#0B1B2B" opacity=".4"/><circle cx="69.2" cy="109.0" r="3.6" fill="#fff" stroke="#E3EAF0" stroke-width=".6"/><circle cx="68.1" cy="107.9" r="1.3" fill="#FFF3C4"/><ellipse cx="82.7" cy="99.6" rx="4.2" ry="2.7" fill="#0B1B2B" opacity=".4"/><circle cx="79.7" cy="97.7" r="3.3" fill="#fff" stroke="#E3EAF0" stroke-width=".6"/><circle cx="78.7" cy="96.7" r="1.2" fill="#FFF3C4"/><ellipse cx="97.0" cy="88.2" rx="3.8" ry="2.4" fill="#0B1B2B" opacity=".4"/><circle cx="94.2" cy="86.5" r="3.1" fill="#fff" stroke="#E3EAF0" stroke-width=".6"/><circle cx="93.3" cy="85.6" r="1.1" fill="#FFF3C4"/><ellipse cx="116.1" cy="99.6" rx="4.2" ry="2.7" fill="#0B1B2B" opacity=".4"/><circle cx="113.1" cy="97.7" r="3.3" fill="#fff" stroke="#E3EAF0" stroke-width=".6"/><circle cx="112.1" cy="96.7" r="1.2" fill="#FFF3C4"/><ellipse cx="123.6" cy="88.2" rx="3.8" ry="2.4" fill="#0B1B2B" opacity=".4"/><circle cx="120.8" cy="86.5" r="3.1" fill="#fff" stroke="#E3EAF0" stroke-width=".6"/><circle cx="119.9" cy="85.6" r="1.1" fill="#FFF3C4"/><ellipse cx="135.6" cy="88.2" rx="3.8" ry="2.4" fill="#0B1B2B" opacity=".4"/><circle cx="132.9" cy="86.5" r="3.1" fill="#fff" stroke="#E3EAF0" stroke-width=".6"/><circle cx="132.0" cy="85.6" r="1.1" fill="#FFF3C4"/><ellipse cx="136.7" cy="99.6" rx="4.2" ry="2.7" fill="#0B1B2B" opacity=".4"/><circle cx="133.7" cy="97.7" r="3.3" fill="#fff" stroke="#E3EAF0" stroke-width=".6"/><circle cx="132.7" cy="96.7" r="1.2" fill="#FFF3C4"/><ellipse cx="137.8" cy="110.9" rx="4.5" ry="2.9" fill="#0B1B2B" opacity=".4"/><circle cx="134.5" cy="109.0" r="3.6" fill="#fff" stroke="#E3EAF0" stroke-width=".6"/><circle cx="133.4" cy="107.9" r="1.3" fill="#FFF3C4"/><ellipse cx="155.0" cy="88.2" rx="3.8" ry="2.4" fill="#0B1B2B" opacity=".4"/><circle cx="152.2" cy="86.5" r="3.1" fill="#fff" stroke="#E3EAF0" stroke-width=".6"/><circle cx="151.3" cy="85.6" r="1.1" fill="#FFF3C4"/><ellipse cx="157.3" cy="99.6" rx="4.2" ry="2.7" fill="#0B1B2B" opacity=".4"/><circle cx="154.3" cy="97.7" r="3.3" fill="#fff" stroke="#E3EAF0" stroke-width=".6"/><circle cx="153.3" cy="96.7" r="1.2" fill="#FFF3C4"/><ellipse cx="159.6" cy="110.9" rx="4.5" ry="2.9" fill="#0B1B2B" opacity=".4"/><circle cx="156.3" cy="109.0" r="3.6" fill="#fff" stroke="#E3EAF0" stroke-width=".6"/><circle cx="155.2" cy="107.9" r="1.3" fill="#FFF3C4"/><ellipse cx="174.3" cy="88.2" rx="3.8" ry="2.4" fill="#0B1B2B" opacity=".4"/><circle cx="171.6" cy="86.5" r="3.1" fill="#fff" stroke="#E3EAF0" stroke-width=".6"/><circle cx="170.7" cy="85.6" r="1.1" fill="#FFF3C4"/><ellipse cx="185.6" cy="99.6" rx="4.2" ry="2.7" fill="#0B1B2B" opacity=".4"/><circle cx="182.6" cy="97.7" r="3.3" fill="#fff" stroke="#E3EAF0" stroke-width=".6"/><circle cx="181.6" cy="96.7" r="1.2" fill="#FFF3C4"/><circle cx="24" cy="18" r="26" fill="url(#tGlow)"/><circle cx="24" cy="18" r="9" fill="#FFC53D"/></svg></div><div class="t"><h3>Light from the side</h3><p>Let light fall at a low angle from the top of the page, so every dot casts a small shadow.</p></div></div>
      <div class="tip"><div class="art"><svg viewBox="0 0 240 160"><rect x="18" y="32" width="88" height="84" rx="8" fill="#fff" stroke="#D5E0E8"/><g fill="#0B1B2B" filter="url(#tBlur)" opacity=".75"><circle cx="32.0" cy="46.0" r="2.1"/><circle cx="32.0" cy="51.0" r="2.1"/><circle cx="32.0" cy="56.0" r="2.1"/><circle cx="37.0" cy="51.0" r="2.1"/><circle cx="44.0" cy="46.0" r="2.1"/><circle cx="49.0" cy="51.0" r="2.1"/><circle cx="56.0" cy="46.0" r="2.1"/><circle cx="68.0" cy="46.0" r="2.1"/><circle cx="73.0" cy="46.0" r="2.1"/><circle cx="73.0" cy="51.0" r="2.1"/><circle cx="32.0" cy="73.0" r="2.1"/><circle cx="37.0" cy="68.0" r="2.1"/><circle cx="44.0" cy="73.0" r="2.1"/><circle cx="44.0" cy="78.0" r="2.1"/><circle cx="49.0" cy="68.0" r="2.1"/><circle cx="49.0" cy="73.0" r="2.1"/><circle cx="32.0" cy="90.0" r="2.1"/><circle cx="32.0" cy="100.0" r="2.1"/><circle cx="37.0" cy="90.0" r="2.1"/><circle cx="37.0" cy="95.0" r="2.1"/><circle cx="44.0" cy="90.0" r="2.1"/><circle cx="44.0" cy="100.0" r="2.1"/><circle cx="49.0" cy="95.0" r="2.1"/><circle cx="56.0" cy="95.0" r="2.1"/><circle cx="61.0" cy="90.0" r="2.1"/><circle cx="61.0" cy="95.0" r="2.1"/><circle cx="61.0" cy="100.0" r="2.1"/></g><rect x="128" y="32" width="88" height="84" rx="8" fill="#fff" stroke="#D5E0E8"/><g fill="#0B1B2B"><circle cx="142.0" cy="46.0" r="2.1"/><circle cx="142.0" cy="51.0" r="2.1"/><circle cx="142.0" cy="56.0" r="2.1"/><circle cx="147.0" cy="51.0" r="2.1"/><circle cx="154.0" cy="46.0" r="2.1"/><circle cx="159.0" cy="51.0" r="2.1"/><circle cx="166.0" cy="46.0" r="2.1"/><circle cx="178.0" cy="46.0" r="2.1"/><circle cx="183.0" cy="46.0" r="2.1"/><circle cx="183.0" cy="51.0" r="2.1"/><circle cx="142.0" cy="73.0" r="2.1"/><circle cx="147.0" cy="68.0" r="2.1"/><circle cx="154.0" cy="73.0" r="2.1"/><circle cx="154.0" cy="78.0" r="2.1"/><circle cx="159.0" cy="68.0" r="2.1"/><circle cx="159.0" cy="73.0" r="2.1"/><circle cx="142.0" cy="90.0" r="2.1"/><circle cx="142.0" cy="100.0" r="2.1"/><circle cx="147.0" cy="90.0" r="2.1"/><circle cx="147.0" cy="95.0" r="2.1"/><circle cx="154.0" cy="90.0" r="2.1"/><circle cx="154.0" cy="100.0" r="2.1"/><circle cx="159.0" cy="95.0" r="2.1"/><circle cx="166.0" cy="95.0" r="2.1"/><circle cx="171.0" cy="90.0" r="2.1"/><circle cx="171.0" cy="95.0" r="2.1"/><circle cx="171.0" cy="100.0" r="2.1"/></g><g fill="none" stroke="#11B1EE" stroke-width="3.5" stroke-linecap="round"><path d="M122 26h12M122 26v12"/><path d="M222 26h-12M222 26v12"/><path d="M122 122h12M122 122v-12"/><path d="M222 122h-12M222 122v-12"/></g><circle cx="62" cy="140" r="12" fill="#FF6B6B"/><path d="M57 135l10 10M67 135l-10 10" stroke="#fff" stroke-width="3" stroke-linecap="round"/><circle cx="172" cy="140" r="12" fill="#2BC48A"/><path d="M166 140l4 4 8-8" stroke="#fff" stroke-width="3" fill="none" stroke-linecap="round" stroke-linejoin="round"/></svg></div><div class="t"><h3>Clear and sharp</h3><p>Hold still and keep good contrast. The camera takes the photo itself once the dots are sharp.</p></div></div>
      <div class="tip"><div class="art"><svg viewBox="0 0 240 160"><polygon points="120,40 44,128 196,128" fill="#11B1EE" opacity=".14"/><path d="M120 40L44 128M120 40l76 88" stroke="#11B1EE" stroke-width="2" stroke-dasharray="5 5"/><path d="M120 46v78" stroke="#11B1EE" stroke-width="2" stroke-dasharray="2 5" stroke-linecap="round"/><path d="M120 118h8v8" fill="none" stroke="#11B1EE" stroke-width="2"/><rect x="18" y="134" width="204" height="5" rx="2.5" fill="#C9D6E0"/><rect x="56" y="126" width="128" height="8" rx="2" fill="#fff" stroke="#D5E0E8"/><rect x="74" y="24" width="92" height="14" rx="6" fill="#1D2329" stroke="#5B6B78"/><rect x="113" y="36" width="14" height="5" rx="2" fill="#1D2329"/><circle cx="120" cy="40" r="3" fill="#11B1EE"/><path d="M194 20v26M188 40l6 7 6-7" stroke="#11B1EE" stroke-width="3" fill="none" stroke-linecap="round" stroke-linejoin="round"/></svg></div><div class="t"><h3>Straight from above</h3><p>Photograph the page from the top, with the whole sheet inside the frame.</p></div></div>
    </div>
  </div>
</section>

<section class="alt">
  <div class="wrap center">
    <div class="eyebrow">See it in action</div>
    <h2>Watch the 90-second demo.</h2>
    <div class="demo">
      <video id="demo" preload="none" controls playsinline poster="/landing/demo.jpg"><source src="/landing/demo.mp4" type="video/mp4"></video>
      <button id="demoPlay" aria-label="Play demo" style="background-image:url(/landing/demo.jpg)"><span><svg viewBox="0 0 24 24"><path d="M6 4l15 8-15 8z"/></svg></span></button>
    </div>
  </div>
</section>

<section>
  <div class="wrap">
    <div class="eyebrow">News</div>
    <h2>Stories and updates.</h2>
    <div class="news">
      <a class="post" href="https://awards.gov.uz/news/22/show" target="_blank"><div class="im plain">President Tech Awards</div><div class="t"><time>4 October 2024</time><h3>We are in the final of the President Tech Awards</h3></div></a>
      <a class="post" href="https://astanahub.com/ru/article/astana-hub-battle-bitva-tekhnologicheskikh-startapov-vpervye-sostoialas-v-almaty" target="_blank"><div class="im" style="background-image:url(https://alfocus.uz/uploads/Astana_Hub_Battle:_bitva_tehnologiceskih_startapov_vpervie_sostoyalasy_v_Almati_cover.png)"></div><div class="t"><time>3 February 2023</time><h3>We won a grant from Yandex for 6 million tenge</h3></div></a>
      <a class="post" href="https://alfocus.uz/post/nash-proekt-braille-recognition-byl-vybran-v-final-prestizhnoy-premii-mgovawards" target="_blank"><div class="im" style="background-image:url(https://it-park.uz/storage/images/news/normal/5dtooBZTKzIa3a6rwpbPhB9ln2sRHUUpaajpGpqP.png)"></div><div class="t"><time>20 May 2022</time><h3>mGovAward finalists determined</h3></div></a>
      <a class="post" href="https://fest.hse.ru/top50" target="_blank"><div class="im" style="background-image:url(https://optim.tildacdn.com/tild6138-3165-4332-a530-663165613138/-/format/webp/-50.jpg)"></div><div class="t"><time>10 March 2021</time><h3>We are in the final of HSE Fest 2021</h3></div></a>
    </div>
  </div>
</section>

<section id="faq" class="alt">
  <div class="wrap center">
    <div class="eyebrow">FAQ</div>
    <h2>Questions, answered.</h2>
    <div class="faq" style="text-align:left">
      <details><summary>What is Braille Translator &amp; Scanner?</summary><div class="a">An AI-powered mobile app (formerly BrailleRecognition) that translates braille into readable plain text. It makes braille accessible to people who don't know it, so educators, parents and caregivers can work with visually impaired people more easily.</div></details>
      <details><summary>Who is this app for?</summary><div class="a">Anyone who needs to understand braille but doesn't read it:<ul><li>Educators helping students with assignments or learning materials.</li><li>Parents and caregivers checking homework or reading braille notes.</li><li>Volunteers and social workers supporting visually impaired communities.</li></ul></div></details>
      <details><summary>Which braille languages can it read?</summary><div class="a">16 braille codes: English grade 1 and grade 2, Spanish, French, Portuguese, German, Italian, Dutch, Polish, Latvian, Greek, Russian, Uzbek (Cyrillic and Latin), Arabic and Indonesian. Auto-detect picks the right one for each page.</div></details>
      <details><summary>Can visually impaired people use the app directly?</summary><div class="a">The app is designed for people who support visually impaired individuals, such as teachers or family members. It is not optimised for direct use by blind users, but they benefit through the translations.</div></details>
      <details><summary>How do I take a picture for the best accuracy?</summary><div class="a">Make sure the image is clear and has good contrast, the light falls at a low angle from the top of the page, and you photograph the page straight from above.</div></details>
      <details><summary>Does it work on iPhone and Android?</summary><div class="a">Yes. Get it on the App Store for iPhone and iPad, or on Google Play for Android phones.</div></details>
    </div>
  </div>
</section>

<section class="get">
  <div class="wrap">
    <div class="cta">
      <div>
        <img class="icon" src="/landing/icon.png" alt="">
        <h2>Translate braille<br><span>with your phone camera.</span></h2>
        <p>Braille Translator &amp; Scanner for iPhone and Android.</p>
        <div class="stores">
          <a class="store" href="https://apps.apple.com/app/id1669110413" target="_blank"><svg viewBox="0 0 24 24"><path d="M18.71 19.5c-.83 1.24-1.71 2.45-3.05 2.47-1.34.03-1.77-.79-3.29-.79-1.53 0-2 .77-3.27.82-1.31.05-2.3-1.32-3.14-2.53C4.25 17 2.94 12.45 4.7 9.39c.87-1.52 2.43-2.48 4.12-2.51 1.28-.02 2.5.87 3.29.87.78 0 2.26-1.07 3.81-.91.65.03 2.47.26 3.64 1.98-.09.06-2.17 1.28-2.15 3.81.03 3.02 2.65 4.03 2.68 4.04-.03.07-.42 1.44-1.38 2.83M13 3.5c.73-.83 1.94-1.46 2.94-1.5.13 1.17-.34 2.35-1.04 3.19-.69.85-1.83 1.51-2.95 1.42-.15-1.15.41-2.35 1.05-3.11z"/></svg><span><small>Download on the</small><b>App Store</b></span></a>
          <a class="store dark" href="https://play.google.com/store/apps/details?id=uz.mq.braillerecognition" target="_blank"><svg viewBox="0 0 24 24"><path d="M3.6 1.8 13.8 12 3.6 22.2c-.4-.2-.6-.6-.6-1.1V2.9c0-.5.2-.9.6-1.1zm11.6 11.6 2.5 2.5-11.3 6.4 8.8-8.9zm3.9-3.9 3 1.7c.8.5.8 1.6 0 2.1l-3 1.7-2.7-2.7 2.7-2.8zM6.4 1.7l11.3 6.4-2.5 2.5-8.8-8.9z"/></svg><span><small>Get it on</small><b>Google Play</b></span></a>
        </div>
      </div>
      <div class="qr"><img src="/landing/qr.svg" alt="QR code to get the app">Scan to get the app</div>
    </div>
  </div>
</section>

<footer>
  <div class="pat" aria-hidden="true"></div>
  <div class="wrap">
    <div class="row">
      <a class="brand" href="/"><img src="/landing/icon.png" alt="">Braille Translator &amp; Scanner</a>
      <nav><a href="https://buymeacoffee.com/braillerecognition">Donate</a><a href="mailto:mqodir777@gmail.com">Contact us</a><a href="/privacy-policy">Privacy policy</a><a href="/terms-of-use">Terms of use</a><a href="/remove-profile">Delete account</a></nav>
    </div>
    <div class="copy">© 2026 <a href="https://alfocus.uz" target="_blank">AL-FOCUS TECH LLC</a>. All rights reserved.</div>
  </div>
</footer>

<script>
// Light / dark: follows the phone or computer, and the moon/sun button overrides it.
const root = document.documentElement, mq = matchMedia('(prefers-color-scheme: dark)');
const isDark = () => root.dataset.theme ? root.dataset.theme === 'dark' : mq.matches;
const paint = () => { root.toggleAttribute('data-dark', isDark()); document.querySelector('meta[name=theme-color]').content = isDark() ? '#111418' : '#009AD1'; };
paint(); mq.addEventListener('change', paint);
document.getElementById('theme').onclick = () => {
  root.dataset.theme = isDark() ? 'light' : 'dark'; paint();
  try { localStorage.setItem('theme', root.dataset.theme); } catch (e) {}
};

// Braille drawn as real dot cells (unicode braille renders faint and tiny).
const POS = [[0,0],[0,1],[0,2],[1,0],[1,1],[1,2]];
const cells = s => [...s].map(ch => { const b = ch.codePointAt(0) - 0x2800; if (b < 0 || b > 63) return ch;
  const dots = POS.map(([x,y],i) => `<circle cx="${3+x*6}" cy="${3+y*6}" r="2.1" ${b>>i&1 ? '' : 'class="o"'}/>`).join('');
  return `<svg class="cell" viewBox="0 0 12 18" aria-hidden="true">${b ? dots : ""}</svg>`; }).join('');
// The faint pattern behind the footer is real braille: the page's own line, over and over.
const ABC = '⠁⠃⠉⠙⠑⠋⠛⠓⠊⠚⠅⠇⠍⠝⠕⠏⠟⠗⠎⠞⠥⠧⠺⠭⠽⠵';
const line = 'point your phone at braille read it as text ';
document.querySelector('.pat').innerHTML = cells([...line.repeat(12)].map(c => c === ' ' ? '\u2800' : ABC[c.charCodeAt(0) - 97]).join(''));

// Videos load and play only while on screen.
const io = new IntersectionObserver(es => es.forEach(e => {
  const v = e.target;
  if (e.isIntersecting) { if (!v.src && v.dataset.src) v.src = v.dataset.src; v.play().catch(()=>{}); }
  else v.pause();
}), {rootMargin: '120px'});
document.querySelectorAll('video[data-src]').forEach(v => io.observe(v));

// How it works: each step plays its clip, then moves on.
const steps = [...document.querySelectorAll('.step')], sv = document.getElementById('stepVideo');
let cur = 0;
function go(i){ cur = i; steps.forEach((s,k)=>s.classList.toggle('on',k===i)); sv.src = steps[i].dataset.v; sv.poster = steps[i].dataset.v.replace('.mp4','.jpg'); sv.play().catch(()=>{}); }
steps.forEach((s,i)=>s.addEventListener('click',()=>go(i)));
sv.addEventListener('timeupdate',()=>{ const b = steps[cur].querySelector('.bar i'); if (sv.duration) b.style.width = (sv.currentTime/sv.duration*100)+'%'; });
sv.addEventListener('ended',()=>go((cur+1)%steps.length));

// Demo: poster button starts the video with sound.
document.getElementById('demoPlay').onclick = e => { e.currentTarget.remove(); document.getElementById('demo').play(); };
</script>
</body>
</html>

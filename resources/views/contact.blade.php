@extends('layouts.site')

@php
    use App\Support\Site;
    $loc = app()->getLocale();
    $plain = fn ($html) => trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($html), ENT_QUOTES)));
@endphp

@section('title', __('contact.seo_title'))
@section('description', __('contact.seo_description'))

@section('head')
<script type="application/ld+json">
{!! json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'ContactPage',
    'name' => $plain(__('contact.h1')),
    'url' => Site::url('contact', $loc),
    'inLanguage' => $loc,
    'mainEntity' => [
        '@type' => 'Organization',
        'name' => 'AL-FOCUS TECH LLC',
        'url' => Site::base().'/',
        'contactPoint' => [
            '@type' => 'ContactPoint',
            'contactType' => 'customer support',
            'email' => 'mqodir777@gmail.com',
            'url' => Site::url('contact', $loc),
            'availableLanguage' => ['English', 'Russian', 'Uzbek'],
        ],
    ],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}
</script>
<style>
.contact{display:grid;grid-template-columns:minmax(0,1.55fr) minmax(0,1fr);gap:24px;max-width:1040px;margin:0 auto;align-items:start}
.page-body .contact .card{max-width:none;margin:0}
.contact .form{padding:44px}
.contact h2{font-size:24px;font-weight:700;letter-spacing:-.02em;margin-bottom:24px}
.contact .submit{width:100%;height:54px;font-size:16px}
.contact .hp{position:absolute;left:-9999px;width:1px;height:1px;overflow:hidden}
.contact .sent{text-align:center;padding:24px 0 8px}
.contact .sent .ok{width:64px;height:64px;border-radius:50%;margin:0 auto 20px;display:grid;place-items:center;background:var(--brand-soft)}
.contact .sent .ok svg{width:30px;height:30px;stroke:var(--brand);fill:none;stroke-width:2.2;stroke-linecap:round;stroke-linejoin:round}
.contact .sent h2{margin-bottom:10px}
.contact .sent p{color:var(--muted);margin-bottom:24px}
.contact .sent a{color:var(--brand-ink);font-weight:600}
.side{display:grid;gap:16px}
.page-body .side .card{padding:26px 26px}
.side h3{font-size:17px;font-weight:700;margin-bottom:12px}
.side p{color:var(--muted);font-size:15px;margin-bottom:12px}
.side .more{color:var(--brand-ink);font-weight:600;font-size:15px}
.side .row{display:flex;align-items:center;gap:14px;padding:10px 0}
.side .row + .row{border-top:1px solid var(--line)}
.side .ic{flex:none;width:44px;height:44px;border-radius:14px;background:var(--brand-soft);display:grid;place-items:center}
.side .ic svg{width:22px;height:22px;stroke:var(--brand);fill:none;stroke-width:1.6;stroke-linecap:round;stroke-linejoin:round}
.side .row small{display:block;color:var(--muted);font-size:13px}
.side .row a{font-weight:600;overflow-wrap:anywhere}
.side .follow{display:flex;flex-wrap:wrap;gap:10px}
.side .follow a{width:44px;height:44px;border-radius:14px;background:var(--brand-soft);display:grid;place-items:center;color:var(--brand);transition:transform .15s}
.side .follow a:hover{transform:translateY(-2px)}
.side .follow svg{width:22px;height:22px;fill:none;stroke:currentColor;stroke-width:1.6;stroke-linecap:round;stroke-linejoin:round}
@media(max-width:900px){.contact{grid-template-columns:1fr}}
@media(max-width:600px){.contact .form{padding:30px 22px}}
</style>
@endsection

@section('content')
<section class="page-hero center">
  <div class="wrap">
    <img class="icon" src="/landing/icon.png" alt="">
    <h1>{!! __('contact.h1') !!}</h1>
    <p class="lead">{!! __('contact.lead') !!}</p>
  </div>
</section>

<section class="page-body">
  <div class="wrap">
    <div class="contact">
      <div class="card form" id="form">
        @if (session('sent'))
          <div class="sent" role="status">
            <div class="ok"><svg viewBox="0 0 24 24"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg></div>
            <h2>{!! __('contact.sent_h') !!}</h2>
            <p>{!! __('contact.sent_p') !!}</p>
            <a href="{{ Site::path('contact', $loc) }}#form">{!! __('contact.send_another') !!}</a>
          </div>
        @else
          <h2>{!! __('contact.form_h2') !!}</h2>

          @if (session('error'))
            <div class="alert alert-error" role="alert">{{ session('error') }}</div>
          @endif
          @if ($errors->any())
            <div class="alert alert-error" role="alert">
              <ul>
                @foreach ($errors->all() as $error)
                  <li>{{ $error }}</li>
                @endforeach
              </ul>
            </div>
          @endif

          <form method="POST" action="{{ route('contact.send') }}">
            @csrf
            <input type="hidden" name="locale" value="{{ $loc }}">
            <div class="hp" aria-hidden="true">
              <label for="website">Website</label>
              <input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
            </div>

            <div class="field">
              <label for="name">{!! __('contact.name') !!}</label>
              <input type="text" id="name" name="name" required maxlength="120" autocomplete="name" value="{{ old('name') }}">
            </div>

            <div class="field">
              <label for="email">{!! __('contact.email') !!}</label>
              <input type="email" id="email" name="email" required maxlength="255" autocomplete="email" value="{{ old('email') }}">
              <small>{!! __('contact.email_hint') !!}</small>
            </div>

            <div class="field">
              <label for="topic">{!! __('contact.topic') !!}</label>
              <select id="topic" name="topic" required>
                @foreach ($topics as $topic)
                  <option value="{{ $topic }}" @selected(old('topic', request('topic')) === $topic)>{{ __('contact.topics.'.$topic) }}</option>
                @endforeach
              </select>
            </div>

            <div class="field">
              <label for="message">{!! __('contact.message') !!}</label>
              <textarea id="message" name="message" required minlength="10" maxlength="5000" rows="6" placeholder="{{ __('contact.message_placeholder') }}">{{ old('message') }}</textarea>
            </div>

            <button type="submit" class="btn submit">{!! __('contact.send') !!}</button>
          </form>
        @endif
      </div>

      <div class="side">
        <div class="card">
          <h3>{!! __('contact.direct_h') !!}</h3>
          <div class="row">
            <span class="ic"><svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="3"/><path d="m4 7 8 6 8-6"/></svg></span>
            <span><small>{!! __('contact.email_us') !!}</small><a href="mailto:mqodir777@gmail.com">mqodir777@gmail.com</a></span>
          </div>
          <div class="row">
            <span class="ic"><svg viewBox="0 0 24 24"><path d="M21 4 3 11l6 2.2L18 7l-7 7.6V20l3.4-3.6L18.5 19z"/></svg></span>
            <span><small>{!! __('contact.telegram') !!}</small><a href="https://t.me/m_qodir" target="_blank" rel="noopener">@m_qodir</a></span>
          </div>
        </div>
        <div class="card">
          <h3>{!! __('site.follow_us') !!}</h3>
          @include('partials.social', ['class' => 'follow'])
        </div>
        <div class="card">
          <h3>{!! __('contact.faq_h') !!}</h3>
          <p>{!! __('contact.faq_p') !!}</p>
          <a class="more" href="{{ Site::path('home', $loc) }}#faq">{!! __('contact.faq_link') !!} →</a>
        </div>
        <div class="card">
          <h3>{!! __('contact.delete_h') !!}</h3>
          <p>{!! __('contact.delete_p') !!}</p>
          <a class="more" href="/remove-profile">{!! __('contact.delete_link') !!} →</a>
        </div>
      </div>
    </div>
  </div>
</section>
@endsection

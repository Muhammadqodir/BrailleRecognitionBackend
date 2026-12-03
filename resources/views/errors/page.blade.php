{{-- Shared body of the error pages (404, 419, 500, 503): same look as the rest of the site. --}}
@extends('layouts.site')

@section('title', $title . ' | Braille Recognition')
@section('robots', 'noindex, follow')

@section('head')
<style>
.err .code{font-family:Poppins,system-ui,sans-serif;font-weight:700;font-size:clamp(72px,14vw,128px);line-height:1;letter-spacing:-.04em;background:var(--grad);-webkit-background-clip:text;background-clip:text;color:transparent;margin-bottom:18px}
.err .lead{margin-bottom:34px}
body{min-height:100vh;display:flex;flex-direction:column}
.err{flex:1;padding-bottom:120px}
</style>
@endsection

@section('content')
<section class="page-hero center err">
  <div class="wrap">
    <div class="code">{{ $code }}</div>
    <h1>{{ $title }}</h1>
    <p class="lead">{{ $text }}</p>
    <a class="btn" href="/">Back to home</a>
  </div>
</section>
@endsection

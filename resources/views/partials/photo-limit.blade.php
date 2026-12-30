{{-- Shown instead of the upload box when a visitor's online translations are used up.
     $back: the day they come back (null: the page's script fills it in). --}}
<div class="appbox">
  <div>
    <h2 tabindex="-1">{!! __('photo.limit_h') !!}</h2>
    <p>{!! __('photo.limit_p') !!}</p>
    <p>{!! __('photo.limit_back', ['date' => '<strong data-back>'.e($back).'</strong>']) !!}</p>
    @include('partials.photo-stores', ['prompt' => 'photo-limit', 'only' => $phone])
  </div>
  @if (! $phone)
  <div class="qr"><img src="/landing/qr-photo.svg" width="150" height="150" alt="{{ __('site.qr_alt') }}">{!! __('photo.qr') !!}</div>
  @endif
</div>

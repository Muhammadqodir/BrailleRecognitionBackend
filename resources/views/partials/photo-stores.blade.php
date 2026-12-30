{{-- Store buttons of the photo translator. $prompt: which of its prompts this is (App\Support\AppLink::PROMPTS);
     $only: 'ios' or 'android' to show one store. They go through /app, which counts them. --}}
<div class="stores">
  @if (($only ?? null) !== 'android')
  <a class="store" href="/app?from={{ $prompt }}&amp;store=ios" target="_blank" rel="nofollow noopener"><svg aria-hidden="true" viewBox="0 0 24 24"><path d="M18.71 19.5c-.83 1.24-1.71 2.45-3.05 2.47-1.34.03-1.77-.79-3.29-.79-1.53 0-2 .77-3.27.82-1.31.05-2.3-1.32-3.14-2.53C4.25 17 2.94 12.45 4.7 9.39c.87-1.52 2.43-2.48 4.12-2.51 1.28-.02 2.5.87 3.29.87.78 0 2.26-1.07 3.81-.91.65.03 2.47.26 3.64 1.98-.09.06-2.17 1.28-2.15 3.81.03 3.02 2.65 4.03 2.68 4.04-.03.07-.42 1.44-1.38 2.83M13 3.5c.73-.83 1.94-1.46 2.94-1.5.13 1.17-.34 2.35-1.04 3.19-.69.85-1.83 1.51-2.95 1.42-.15-1.15.41-2.35 1.05-3.11z"/></svg><span><small>{!! __('site.appstore_small') !!}</small> <b>{!! __('site.appstore') !!}</b></span></a>
  @endif
  @if (($only ?? null) !== 'ios')
  <a class="store" href="/app?from={{ $prompt }}&amp;store=android" target="_blank" rel="nofollow noopener"><svg aria-hidden="true" viewBox="0 0 24 24"><path d="M3.6 1.8 13.8 12 3.6 22.2c-.4-.2-.6-.6-.6-1.1V2.9c0-.5.2-.9.6-1.1zm11.6 11.6 2.5 2.5-11.3 6.4 8.8-8.9zm3.9-3.9 3 1.7c.8.5.8 1.6 0 2.1l-3 1.7-2.7-2.7 2.7-2.8zM6.4 1.7l11.3 6.4-2.5 2.5-8.8-8.9z"/></svg><span><small>{!! __('site.play_small') !!}</small> <b>{!! __('site.play') !!}</b></span></a>
  @endif
</div>

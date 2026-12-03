{{-- The app's social pages (config site.social) as outline icon links. Pass 'class' for the nav. --}}
@php
    // Outline icons in the site's line style, one per config('site.social') entry.
    $socialIcons = [
        'instagram' => '<rect x="3.5" y="3.5" width="17" height="17" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.2" cy="6.8" r=".6" fill="currentColor"/>',
        'youtube' => '<rect x="2.5" y="5.5" width="19" height="13" rx="4"/><path d="M10.2 9.3v5.4l4.6-2.7z"/>',
        'facebook' => '<circle cx="12" cy="12" r="9"/><path d="M15.2 8h-1.5a2.4 2.4 0 0 0-2.4 2.4V21M8.8 13h5.6"/>',
        'x' => '<path d="M4 4h4.6L20 20h-4.6z"/><path d="M19.6 4l-6.5 7.4M4.4 20l6.5-7.4"/>',
        'threads' => '<path d="M15.5 9v4.3c0 1.5.9 2.2 2 2.2 1.6 0 2.9-1.5 2.9-4.1 0-4.7-3.7-8-8.4-8-4.9 0-8.6 3.8-8.6 8.6 0 4.7 3.7 8.5 8.5 8.5 1.8 0 3.3-.4 4.7-1.2"/><circle cx="12" cy="12" r="3.5"/>',
    ];
@endphp
<nav class="{{ $class ?? 'social' }}" aria-label="{{ __('site.follow_us') }}">
  @foreach (config('site.social') as $key => $social)
    <a href="{{ $social['url'] }}" target="_blank" rel="noopener me" aria-label="{{ $social['name'] }}" title="{{ $social['name'] }}"><svg viewBox="0 0 24 24" aria-hidden="true">{!! $socialIcons[$key] !!}</svg></a>
  @endforeach
</nav>

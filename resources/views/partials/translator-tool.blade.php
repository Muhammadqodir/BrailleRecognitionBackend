{{--
    The typed translator: braille code, direction, the two panes and the six-dot pad.
    Used by the text translator page and the "braille to text" page, with partials/translator-script.
    $start: braille code; $toText: opens as Braille -> Text; $sample: what is in it at first.
--}}
    <div class="card tool" id="tool" data-start="{{ $start }}">
      <div class="bar">
        <label class="sr" for="table" style="position:absolute;left:-9999px">{{ __('translator.language') }}</label>
        <select id="table">
          @foreach (__('translator.tables') as $id => $name)
            <option value="{{ $id }}" @selected($id === $start)>{{ $name }}</option>
          @endforeach
        </select>
        <div class="seg" role="group">
          <button type="button" id="toB" aria-pressed="{{ $toText ? 'false' : 'true' }}">{!! __('translator.to_braille') !!}</button>
          <button type="button" id="toT" aria-pressed="{{ $toText ? 'true' : 'false' }}">{!! __('translator.to_text') !!}</button>
        </div>
        <button type="button" class="icon-btn" id="swap" aria-label="{{ __('translator.swap') }}" title="{{ __('translator.swap') }}"><svg viewBox="0 0 24 24"><path d="M7 4 3 8l4 4M3 8h14M17 20l4-4-4-4M21 16H7"/></svg></button>
      </div>
      <div class="panes">
        <div class="pane">
          <label for="src" id="srcLab">{{ $toText ? __('translator.braille') : __('translator.text') }}</label>
          <textarea id="src" @class(['braille-font' => $toText]) spellcheck="false" placeholder="{{ $toText ? __('translator.braille_placeholder') : __('translator.text_placeholder') }}">{{ $sample }}</textarea>
          <div class="acts"><button type="button" class="chipbtn" id="clear">{{ __('translator.clear') }}</button></div>
        </div>
        <div class="pane out">
          <span class="lab" id="outLab">{{ $toText ? __('translator.text') : __('translator.braille') }}</span>
          <output id="out" @class(['braille-font' => ! $toText]) for="src" aria-live="polite"></output>
          <div class="acts"><button type="button" class="chipbtn" id="copy">{{ __('translator.copy') }}</button></div>
        </div>
      </div>
      <div class="status" id="status" role="status">{{ __('translator.loading') }}</div>
      <div @class(['pad', 'on' => $toText]) id="pad">
        <div class="dots" id="dots">
          @foreach ([1, 2, 3, 4, 5, 6] as $d)
            <button type="button" data-d="{{ $d }}" aria-pressed="false" aria-label="{{ __('translator.dot') }} {{ $d }}">{{ $d }}</button>
          @endforeach
        </div>
        <div class="keys">
          <button type="button" class="btn" id="padAdd">{{ __('translator.pad_add') }}</button>
          <button type="button" class="chipbtn" id="padSpace" style="height:44px">{{ __('translator.pad_space') }}</button>
          <button type="button" class="chipbtn" id="padDel" style="height:44px">{{ __('translator.pad_delete') }}</button>
        </div>
        <p>{{ __('translator.pad_hint') }}</p>
      </div>
    </div>

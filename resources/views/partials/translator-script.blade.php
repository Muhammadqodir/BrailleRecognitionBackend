{{-- Runs partials/translator-tool. $toText: opens as Braille -> Text. --}}
<script>
(() => {
  const TABLES = {!! json_encode(config('translator.tables'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS) !!};
  const L = {!! json_encode(['text' => __('translator.text'), 'braille' => __('translator.braille'), 'tp' => __('translator.text_placeholder'), 'bp' => __('translator.braille_placeholder'), 'copied' => __('translator.copied'), 'copy' => __('translator.copy'), 'error' => __('translator.error'), 'loading' => __('translator.loading')], JSON_UNESCAPED_UNICODE) !!};
  const $ = id => document.getElementById(id);
  const src = $('src'), out = $('out'), sel = $('table'), status = $('status'), pad = $('pad');
  let back = {{ $toText ? 'true' : 'false' }}, worker = null, ready = false, seq = 0, latest = 0, timer = 0;

  // The braille to text page opens with an example in its own language, so it keeps its own code.
  if (!back) try { const t = localStorage.getItem('brailleTable'); if (t && TABLES[t]) sel.value = t; } catch (e) {}

  function start() {
    if (worker) return;
    worker = new Worker('/translator/louis-worker.js?v={{ substr(md5_file(public_path('translator/louis-worker.js')), 0, 8) }}');
    worker.onmessage = e => {
      const m = e.data;
      if (m.ready) { ready = true; status.textContent = ''; run(); return; }
      if (m.dead) { worker.terminate(); worker = null; ready = false; }
      if (m.id !== latest) return;
      if (m.out === null) { status.textContent = L.error; return; }
      status.textContent = '';
      show(m.out);
    };
    worker.onerror = () => { status.textContent = L.error; };
  }
  @include('partials.dot-cells')
  let last = '';
  function show(s) {
    last = s;
    if (back || !s) { out.classList.remove('dots-view'); out.textContent = s; return; }
    out.classList.add('dots-view');
    out.innerHTML = drawCells(s) + `<span class="sr">${esc(s)}</span>`;
  }
  function run() {
    if (!src.value) { show(''); return; }
    if (!ready) { start(); status.textContent = L.loading; return; }
    latest = ++seq;
    const c = TABLES[sel.value];
    worker.postMessage({ id: latest, back, table: c.t, alphabet: back ? (c.a || null) : null, text: !back && c.swap ? src.value.replace(/[!]/g, ch => c.swap[ch] || ch) : src.value });
  }
  const soon = () => { clearTimeout(timer); timer = setTimeout(run, 120); };

  function setMode(toText) {
    back = toText;
    $('toB').setAttribute('aria-pressed', String(!back));
    $('toT').setAttribute('aria-pressed', String(back));
    $('srcLab').textContent = back ? L.braille : L.text;
    $('outLab').textContent = back ? L.text : L.braille;
    src.placeholder = back ? L.bp : L.tp;
    src.classList.toggle('braille-font', back);
    out.classList.toggle('braille-font', !back);
    pad.classList.toggle('on', back);
  }
  $('toB').onclick = () => { if (back) { setMode(false); src.value = ''; show(''); src.focus(); } };
  $('toT').onclick = () => { if (!back) { setMode(true); src.value = ''; show(''); src.focus(); } };
  $('swap').onclick = () => { const o = last; setMode(!back); src.value = o; run(); };
  $('clear').onclick = () => { src.value = ''; show(''); src.focus(); };
  $('copy').onclick = async e => {
    try { await navigator.clipboard.writeText(last); e.target.textContent = L.copied; setTimeout(() => e.target.textContent = L.copy, 1400); } catch (err) {}
  };
  // Examples on the braille to text page: open one in the translator.
  document.querySelectorAll('[data-try]').forEach(b => b.onclick = () => {
    sel.value = $('tool').dataset.start; setMode(true); src.value = b.dataset.try; run();
    $('tool').scrollIntoView({ behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth', block: 'center' });
    src.focus({ preventScroll: true });
  });
  sel.onchange = () => { try { localStorage.setItem('brailleTable', sel.value); } catch (e) {} run(); };
  src.addEventListener('input', soon);

  // Writing braille: tap the six dots, or press F D S J K L together (dots 1-6), like a braille keyboard.
  const dotBtns = [...document.querySelectorAll('#dots button')];
  const cellOf = ds => String.fromCharCode(0x2800 + ds.reduce((m, d) => m | (1 << (d - 1)), 0));
  function insert(s) {
    const a = src.selectionStart ?? src.value.length, b = src.selectionEnd ?? a;
    src.value = src.value.slice(0, a) + s + src.value.slice(b);
    src.selectionStart = src.selectionEnd = a + s.length;
    soon();
  }
  dotBtns.forEach(b => b.onclick = () => b.setAttribute('aria-pressed', String(b.getAttribute('aria-pressed') !== 'true')));
  $('padAdd').onclick = () => {
    const ds = dotBtns.filter(b => b.getAttribute('aria-pressed') === 'true').map(b => +b.dataset.d);
    if (!ds.length) return;
    insert(cellOf(ds)); dotBtns.forEach(b => b.setAttribute('aria-pressed', 'false'));
  };
  $('padSpace').onclick = () => insert(' ');
  $('padDel').onclick = () => { const a = src.selectionStart; if (a > 0) { src.value = src.value.slice(0, a - 1) + src.value.slice(a); src.selectionStart = src.selectionEnd = a - 1; soon(); } };
  const KEY = { f: 1, d: 2, s: 3, j: 4, k: 5, l: 6 };
  let held = new Set(), chord = new Set();
  src.addEventListener('keydown', e => {
    if (!back || e.ctrlKey || e.metaKey || e.altKey) return;
    const d = KEY[e.key.toLowerCase()];
    if (d) { e.preventDefault(); held.add(d); chord.add(d); }
  });
  src.addEventListener('keyup', e => {
    const d = KEY[e.key.toLowerCase()];
    if (!back || !d) return;
    held.delete(d);
    if (!held.size && chord.size) { insert(cellOf([...chord])); chord = new Set(); }
  });

  // The engine loads once the page is idle, or at the first keystroke.
  (window.requestIdleCallback || (f => setTimeout(f, 800)))(start);
  run();
})();
</script>

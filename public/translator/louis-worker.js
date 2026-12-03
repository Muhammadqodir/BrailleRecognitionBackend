/*
 * The online braille translator's engine: liblouis, the open-source braille
 * library the app also uses, compiled to JavaScript (liblouis/js-build 3.2.0,
 * LGPL-2.1+). It runs in this worker so typing never blocks the page.
 *
 * Two things here work around that old build:
 *  - Tables are downloaded whole (its lazy loader truncates compressed files),
 *    once each, the first time liblouis asks for them.
 *  - Strings go in and out with correct buffer sizes (its easy-api wrapper
 *    passes byte counts where liblouis expects characters).
 *
 * Braille -> text: liblouis's own back-translation is used where it is
 * reliable in this build (English and French). For the other codes the
 * reading is derived from the same table: every letter, letter group, digit
 * and mark is translated forward once, and cells are read back through that
 * map, with the table's own capital and number signs.
 *
 * In:  {id, back, table, alphabet?}   alphabet = {letters, groups, marks} for derived reading
 * Out: {id, out}                      out is null when it cannot translate
 */
var CDN = 'https://cdn.jsdelivr.net/npm/liblouis-build@3.2.0-rc/';
importScripts(CDN + 'build-no-tables-utf16.js');

var M = liblouisBuild, FS = M.FS, lookup = FS.lookup, files = {};
FS.lookup = function dyn(parent, name) {
  FS.lookup = lookup;
  try {
    return lookup.apply(this, arguments);
  } catch (e) {
    if (!/\.(cti|ctb|utb|dis|uti|tbl|dic)$/.test(name)) throw e;
    if (!(name in files)) {
      var x = new XMLHttpRequest();
      x.open('GET', CDN + 'tables/' + name, false);
      x.responseType = 'arraybuffer';
      x.send();
      files[name] = x.status === 200 ? new Uint8Array(x.response) : null;
    }
    if (!files[name]) throw e;
    return FS.createDataFile(parent, name, files[name], true, true);
  } finally {
    FS.lookup = dyn;
  }
};

function louis(table, text, back) {
  var n = text.length, cap = Math.max(256, n * 10);
  var inP = M._malloc((n + 1) * 2), outP = M._malloc(cap * 2), inL = M._malloc(4), outL = M._malloc(4);
  try {
    for (var i = 0; i < n; i++) M.HEAPU16[(inP >> 1) + i] = text.charCodeAt(i);
    M.setValue(inL, n, 'i32');
    M.setValue(outL, cap, 'i32');
    var ok = M.ccall(back ? 'lou_backTranslateString' : 'lou_translateString', 'number',
      ['string', 'number', 'number', 'number', 'number', 'number', 'number', 'number'],
      [table, inP, inL, outP, outL, 0, 0, 0]);
    if (!ok) return null;
    var len = M.getValue(outL, 'i32'), s = '';
    for (var j = 0; j < len; j++) s += String.fromCharCode(M.HEAPU16[(outP >> 1) + j]);
    return s;
  } finally {
    M._free(inP); M._free(outP); M._free(inL); M._free(outL);
  }
}

var isCells = function (s) { return !!s && /^[⠀-⣿]+$/.test(s); };

// Reading map for one table, built from forward translation.
var readers = {};
function reader(table, a) {
  if (readers[table]) return readers[table];
  var map = {}, longest = 1;
  function add(text) {
    var c = louis(table, text, false);
    if (!isCells(c) || map[c] !== undefined) return;
    map[c] = text;
    longest = Math.max(longest, c.length);
  }
  // Known contraction cells (dot numbers -> text) first, then letter groups, then letters.
  Object.keys(a.cells || {}).forEach(function (dots) {
    var c = String.fromCharCode(0x2800 + dots.split('').reduce(function (m, d) { return m | (1 << (d - 1)); }, 0));
    if (map[c] === undefined) map[c] = a.cells[dots];
  });
  (a.groups || []).forEach(add);
  var letters = Array.from(a.letters);
  letters.forEach(add);
  // Marks are read after a letter, as they appear in text (some tables write a lone mark differently).
  var first = letters[0], firstCells = louis(table, first, false) || '';
  Array.from(a.marks || '').forEach(function (mk) {
    var c = louis(table, first + mk, false);
    if (!isCells(c) || c.slice(0, firstCells.length) !== firstCells) return;
    c = c.slice(firstCells.length);
    if (c && map[c] === undefined) { map[c] = mk; longest = Math.max(longest, c.length); }
  });

  var lower = firstCells, upper = louis(table, first.toUpperCase(), false) || '';
  var caps = upper.length > lower.length && upper.slice(-lower.length) === lower ? upper.slice(0, upper.length - lower.length) : '';
  var one = louis(table, '1', false) || '', digits = {};
  var numSign = '';
  if (isCells(one)) {
    numSign = one.slice(0, -1);
    for (var d = 0; d <= 9; d++) {
      var c = louis(table, String(d), false);
      if (isCells(c) && c.slice(0, numSign.length) === numSign) digits[c.slice(numSign.length)] = String(d);
    }
  }
  return (readers[table] = { map: map, longest: longest, caps: caps, numSign: numSign, digits: digits });
}

function read(table, a, cells) {
  var r = reader(table, a), out = '', i = 0, capNext = false, capWord = false, num = false;
  var s = Array.from(cells);
  while (i < s.length) {
    var ch = s[i];
    if (ch === ' ' || ch === '⠀' || ch === '\n') {
      out += ch === '\n' ? '\n' : ' ';
      capNext = capWord = num = false; i++; continue;
    }
    if (r.numSign && s.slice(i, i + r.numSign.length).join('') === r.numSign) { num = true; i += r.numSign.length; continue; }
    if (num) {
      if (r.digits[ch] !== undefined) { out += r.digits[ch]; i++; continue; }
      num = false;
    }
    if (r.caps && s.slice(i, i + r.caps.length).join('') === r.caps) {
      i += r.caps.length;
      if (s.slice(i, i + r.caps.length).join('') === r.caps) { capWord = true; i += r.caps.length; } else { capNext = true; }
      continue;
    }
    var hit = null, w = 0;
    for (var k = Math.min(r.longest, s.length - i); k >= 1; k--) {
      var t = r.map[s.slice(i, i + k).join('')];
      if (t !== undefined) { hit = t; w = k; break; }
    }
    if (hit === null) { out += ch; i++; continue; }
    // Spanish opens questions and exclamations with the same cell: at a word start it is ¿ / ¡.
    if (a.opening && a.opening[hit] && (out === '' || /\s$/.test(out))) hit = a.opening[hit];
    if (capWord) hit = hit.toUpperCase();
    else if (capNext) hit = hit.charAt(0).toUpperCase() + hit.slice(1);
    capNext = false;
    out += hit; i += w;
  }
  return out;
}

onmessage = function (e) {
  var m = e.data, out = null;
  // Line by line, so a long text never needs one huge buffer; any failed line fails the whole.
  function byLine(back) {
    var res = [], parts = m.text.split('\n');
    for (var i = 0; i < parts.length; i++) {
      if (!parts[i]) { res.push(''); continue; }
      var r = louis(m.table, parts[i], back);
      if (r === null) return null;
      res.push(r);
    }
    return res.join('\n');
  }
  try {
    out = !m.back ? byLine(false) : m.alphabet ? read(m.table, m.alphabet, m.text) : byLine(true);
  } catch (err) {
    // An abort() leaves liblouis unusable: the page starts a new worker.
    postMessage({ id: m.id, out: null, dead: /abort/i.test(String(err)) });
    return;
  }
  postMessage({ id: m.id, out: out });
};
postMessage({ ready: true });

  // Braille output is drawn as dot cells (system braille glyphs are small and faint). The cells
  // also stay on the page as text, for copying and for screen readers.
  const POS = [[5, 5], [5, 15], [5, 25], [15, 5], [15, 15], [15, 25]];
  const esc = s => s.replace(/&/g, '&amp;').replace(/</g, '&lt;');
  const svgCell = ch => {
    const b = ch.codePointAt(0) - 0x2800;
    return '<svg class="c" viewBox="0 0 20 30" aria-hidden="true">' +
      POS.map(([x, y], i) => `<circle cx="${x}" cy="${y}" r="3.4"${b >> i & 1 ? '' : ' class="o"'}/>`).join('') + '</svg>';
  };
  const drawCells = s => s.split(/\s+/).filter(Boolean).map(w =>
    '<span class="w">' + [...w].map(ch => /[⠀-⣿]/.test(ch) ? svgCell(ch) : `<span class="t">${esc(ch)}</span>`).join('') + '</span>').join('');

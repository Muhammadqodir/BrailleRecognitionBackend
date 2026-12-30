{{-- The app's scan animation and marked photo, drawn on a canvas over the photo. A port of the app's
     lib/widgets/magic_scan.dart (the live scan), lib/ocr/cells_overlay.dart and lib/ocr/cell_tags.dart;
     keep the numbers the same as there. Cells are [x, y, w, h, text, dots], 0..1 of the photo: text null
     is not part of the text, '' is a sign without a letter of its own. --}}
  const AppScan = canvas => {
    let g = canvas.getContext('2d');
    const box = canvas.parentElement;
    const BLUE = a => `rgba(0,154,209,${a})`, VEIL = a => `rgba(11,26,36,${a})`, WHITE = a => `rgba(255,255,255,${a})`;
    const cl = v => v < 0 ? 0 : v > 1 ? 1 : v, easeOut = x => 1 - (1 - x) ** 3, back = x => 1 + 2.7 * (x - 1) ** 3 + 1.7 * (x - 1) ** 2;
    const RATIO = 1.15, still = matchMedia('(prefers-reduced-motion:reduce)').matches;
    const unread = ch => ch !== null && /^[\u2800-\u28FF]$/.test(ch), letter = ch => ch !== null && ch.trim() !== '' && !unread(ch);
    const sweepY = f => (1 - Math.cos(Math.PI * f)) / 2, sweepAlpha = f => cl(f / .12) * cl((1 - f) / .15);
    let W = 0, H = 0, cells = [], tags = null, tl = null, t0 = 0, at = null, frame = 0, final = null, end = null, fromProgress = 0, late = 0;

    function size() {
      const d = devicePixelRatio || 1;
      W = box.clientWidth; H = box.clientHeight;
      canvas.width = Math.round(W * d); canvas.height = Math.round(H * d);
      g.setTransform(d, 0, 0, d, 0, 0);
    }
    // cell_tags.dart: how big the letters over the cells are, in photo heights.
    function tagSize() {
      const med = v => v.sort((a, b) => a - b)[v.length >> 1];
      const h = med(cells.map(c => c[3])), w = med(cells.map(c => c[2])), gaps = [];
      for (const a of cells) {
        let best = null;
        for (const b of cells) {
          if (a === b || Math.abs(b[0] + b[2] / 2 - a[0] - a[2] / 2) > w * .5 || b[1] < a[1] + a[3] - h * .2) continue;
          const gap = b[1] - a[1] - a[3];
          if (best === null || gap < best) best = gap;
        }
        if (best !== null) gaps.push(best);
      }
      let font = h * .42;
      if (gaps.length >= 5) font = Math.min(font, Math.max(h * .26, (med(gaps) - h * .08) / RATIO));
      return { font, h, clear: h * .04 };
    }
    // _Timeline.live: when each cell pops up and when it turns into its letter.
    function timeline(y0, alpha0) {
      const any = cells.length > 0, line = any ? .2 + .5 * (1 - y0) : .2, appear = [], read = [];
      let lastAppear = 0, lastRead = 0;
      for (const c of cells) {
        const y = cl(c[1] + c[3] / 2);
        const t = y <= y0 ? .2 * y / Math.max(y0, .05) : line * (1 - Math.sqrt(1 - (y - y0) / (1 - y0))) + .02;
        appear.push(t); read.push(t + .24);
        lastAppear = Math.max(lastAppear, t); lastRead = Math.max(lastRead, t + .46);
      }
      const reading = any ? Math.max(lastRead, line) : 0;
      return { y0, alpha0, line, appear, read, reading, total: reading + (any ? .35 : .3) };
    }
    const pill = (x, y, w, h, r) => { g.beginPath(); g.roundRect(x - w / 2, y - h / 2, w, h, r); g.fill(); };
    // The app has one weight of Poppins and asks for semibold, so Flutter thickens the outline by a 24th.
    function word(ch, x, y, fs, fit) {
      g.save(); g.lineWidth = fs / 24; g.strokeStyle = g.fillStyle; g.translate(x, y); g.scale(fit, fit);
      // Poppins in a line box as tall as the letters: how far its baseline is below the middle.
      g.fillText(ch, 0, fs * .2333); g.strokeText(ch, 0, fs * .2333);
      g.restore();
    }
    const font = fs => { g.font = `400 ${fs}px Poppins, system-ui, sans-serif`; g.lineJoin = 'round'; g.textAlign = 'center'; g.textBaseline = 'alphabetic'; };
    function dots(pattern, x, y, w, h, kx, ky, on, off, alpha) {
      for (let d = 0; d < 6; d++) {
        const up = pattern >> d & 1;
        g.fillStyle = BLUE((up ? 1 : off[1]) * alpha);
        g.beginPath(); g.arc(x + w * (kx[0] + kx[1] * (d / 3 | 0)), y + h * (ky[0] + ky[1] * (d % 3)), up ? on : on * off[0], 0, 7); g.fill();
      }
    }

    function scanLine(y, alpha) {
      if (alpha <= 0) return;
      const at = H * y, trail = 64, s = g.createLinearGradient(0, at - trail, 0, at);
      s.addColorStop(0, BLUE(0)); s.addColorStop(1, BLUE(.18 * alpha));
      g.fillStyle = s; g.fillRect(0, at - trail, W, trail);
      g.fillStyle = BLUE(.9 * alpha); g.fillRect(0, at - 1, W, 2);
    }
    // _ScanPainter: each cell pops up with its dots, then its letter rises out of it into a tag above.
    function reveal(rt) {
      const fs = Math.max(2, tags.font * H), th = fs * RATIO;
      font(fs);
      cells.forEach((c, i) => {
        const markT = cl((rt - tl.appear[i]) / .22);
        if (markT <= 0) return;
        const mark = easeOut(markT), pop = .7 + .3 * back(markT), read = easeOut(cl((rt - tl.read[i]) / .22));
        const ch = c[4], has = letter(ch), keep = has ? 1 : 1 - .6 * read;
        const bw = c[2] * W, bh = c[3] * H, cx = c[0] * W + bw / 2, cy = c[1] * H + bh / 2, w = bw * pop, h = bh * pop;
        g.beginPath(); g.roundRect(cx - w / 2, cy - h / 2, w, h, Math.min(w, h) * .2);
        g.fillStyle = WHITE(.92 * mark * keep * (1 - read)); g.fill();
        g.lineWidth = 1; g.strokeStyle = BLUE(.9 * mark * (has || !c[5] ? 1 : 1 - .55 * read)); g.stroke();
        if (mark * (1 - read) > .01) dots(c[5], cx - w / 2, cy - h / 2, w, h, [.32, .36], [.22, .28], Math.min(w, h) * .09, [.6, .15], mark * (1 - read));
        if (has && read > 0) {
          const tw = g.measureText(ch).width + fs * .5, fit = Math.min(1, Math.max(bw, fs * 1.6) / tw);
          const y = cy + (cy - bh / 2 - tags.clear * H - th / 2 - cy) * read;
          g.fillStyle = WHITE(.88 * read); pill(cx, y, Math.max(tw * fit, th), th, fs * .35);
          g.fillStyle = BLUE(read); word(ch, cx, y, fs, fit);
        }
      });
    }
    // _CellsPainter: the finished photo, every cell outlined with its letter, or its dots, in a tag above it.
    function marked(braille) {
      g.clearRect(0, 0, W, H);
      g.fillStyle = VEIL(.1); g.fillRect(0, 0, W, H);
      if (!cells.length) return;
      const fs = Math.max(2, tags.font * H), th = fs * RATIO;
      const kind = c => !braille && letter(c[4]) ? 'letter' : c[5] && (braille || unread(c[4])) ? 'dots' : '';
      g.lineWidth = Math.max(.6, tags.h * H * .05);
      for (const c of cells) {
        const w = c[2] * W, h = c[3] * H;
        g.strokeStyle = BLUE(.9 * (kind(c) || !c[5] ? 1 : .45));
        g.beginPath(); g.roundRect(c[0] * W, c[1] * H, w, h, Math.min(w, h) * .18); g.stroke();
      }
      font(fs);
      for (const c of cells) {
        const k = kind(c), w = c[2] * W, cx = c[0] * W + w / 2, cy = c[1] * H - tags.clear * H - th / 2;
        if (!k) continue;
        g.fillStyle = WHITE(.9);
        if (k === 'dots') {
          pill(cx, cy, th * .8, th, fs * .3);
          dots(c[5], cx - th * .4, cy - th / 2, th * .8, th, [.3, .4], [.19, .31], th * .115, [.5, .22], 1);
        } else {
          const tw = g.measureText(c[4]).width + fs * .5, fit = Math.min(1, Math.max(w, fs * 1.6) / tw);
          pill(cx, cy, Math.max(tw * fit, th), th, fs * .35);
          g.fillStyle = BLUE(1); word(c[4], cx, cy, fs, fit);
        }
      }
    }

    const now = () => (performance.now() - t0) / 1000;
    const waiting = t => .7 * (1 - Math.exp(-t / .6));
    function tick() {
      const t = now(), rt = at === null ? null : t - at;
      if (rt !== null && rt >= tl.total) return finish();
      if (box.clientWidth !== W || box.clientHeight !== H) size();
      g.clearRect(0, 0, W, H);
      g.fillStyle = VEIL(rt === null ? .06 : .06 + .04 * cl(rt / .3)); g.fillRect(0, 0, W, H);
      if (rt === null) {
        if (!still) scanLine(sweepY(t % 1), sweepAlpha(t % 1));
        api.onstage('looking', waiting(t));
      } else {
        const x = cl(rt / tl.line);
        scanLine(tl.y0 + (1 - tl.y0) * (1 - (1 - x) ** 2), Math.max(tl.alpha0, cl(rt / .12)) * cl((tl.line - rt) / .15));
        if (cells.length) reveal(rt);
        api.onstage(rt < tl.reading ? 'found' : 'done', fromProgress + (1 - fromProgress) * easeOut(tl.reading ? cl(rt / tl.reading) : 1));
      }
      frame = requestAnimationFrame(tick);
    }
    function finish() {
      if (!end) return;
      cancelAnimationFrame(frame); clearTimeout(late);
      const done = end; end = null; at = null;
      done();
    }
    const api = {
      onstage() {},
      /** The line sweeps down the photo until reveal() or stop(). */
      look() { api.stop(); t0 = performance.now(); tick(); },
      /** Shows what was found, carrying on from where the line is. Resolves when it is over or skipped by a tap. */
      reveal: found => new Promise(ok => {
        cells = found; tags = cells.length ? tagSize() : null; end = ok;
        if (still || document.hidden || !box.offsetParent) return finish();
        at = now(); fromProgress = waiting(at);
        tl = timeline(sweepY(at % 1), sweepAlpha(at % 1));
        late = setTimeout(finish, tl.total * 1000 + 700); // a hidden page draws nothing; the text must still come
      }),
      skip: finish,
      /** The finished photo, as letters or as braille; the two fade into each other. */
      marks(braille, changed = false) {
        const old = final !== null && (changed || final !== braille) && !still && canvas.width ? canvas.cloneNode() : null;
        if (old) {
          old.removeAttribute('id'); old.getContext('2d').drawImage(canvas, 0, 0); canvas.after(old);
          old.animate([{ opacity: 1 }, { opacity: 0 }], 250).onfinish = () => old.remove();
          canvas.animate([{ opacity: 0 }, { opacity: 1 }], 250);
        }
        final = braille; size(); marked(braille);
      },
      /** The same cells read in another language: what each one says now. */
      letters(now) { cells = cells.map((c, i) => [...c.slice(0, 4), now[i], c[5]]); api.marks(final, true); },
      /** The finished photo's marks at any size, for the large view. */
      paint(ctx, w, h, braille) {
        const own = [g, W, H];
        [g, W, H] = [ctx, w, h];
        marked(braille);
        [g, W, H] = own;
      },
      stop() { cancelAnimationFrame(frame); clearTimeout(late); end = at = final = null; cells = []; size(); },
    };
    new ResizeObserver(() => { if (final !== null) { size(); marked(final); } }).observe(box);
    box.addEventListener('click', () => { if (at !== null) finish(); });
    return api;
  };

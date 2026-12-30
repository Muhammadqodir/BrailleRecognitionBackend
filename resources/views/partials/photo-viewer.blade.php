{{-- The marked photo in a full-screen view: wheel, pinch, buttons or a tap to zoom, drag or arrow keys to move.
     The marks are drawn again at every size, so they stay sharp. paint(ctx, w, h) draws them. --}}
  const Viewer = (dialog, paint) => {
    const area = dialog.querySelector('.area'), img = dialog.querySelector('img'), canvas = dialog.querySelector('canvas'), g = canvas.getContext('2d');
    const [plus, minus] = ['[data-in]', '[data-out]'].map(s => dialog.querySelector(s));
    const MAX = 10, STEP = 1.6, fingers = new Map();
    let W = 0, H = 0, fit = { w: 1, h: 1 }, k = 1, x = 0, y = 0, frame = 0, moved = 0;

    // k: times the size at which the whole photo fits. x, y: the photo's top left corner on the screen.
    function place() {
      const w = fit.w * k, h = fit.h * k;
      x = w <= W ? (W - w) / 2 : Math.min(0, Math.max(W - w, x));
      y = h <= H ? (H - h) / 2 : Math.min(0, Math.max(H - h, y));
      plus.disabled = k >= MAX; minus.disabled = k <= 1;
      area.classList.toggle('in', k > 1);
      frame ||= requestAnimationFrame(draw);
    }
    function draw() {
      frame = 0;
      const w = fit.w * k, h = fit.h * k, d = devicePixelRatio || 1;
      img.style.cssText = `width:${w}px;height:${h}px;transform:translate(${x}px,${y}px)`;
      g.setTransform(d, 0, 0, d, 0, 0); g.clearRect(0, 0, W, H);
      g.translate(x, y); paint(g, w, h);
    }
    function size() {
      W = area.clientWidth; H = area.clientHeight;
      if (!W || !H || !img.naturalWidth) return;
      const d = devicePixelRatio || 1, s = Math.min((W - 24) / img.naturalWidth, (H - 24) / img.naturalHeight);
      canvas.width = Math.round(W * d); canvas.height = Math.round(H * d);
      fit = { w: img.naturalWidth * s, h: img.naturalHeight * s };
      place();
    }
    // Zooms so that the point (cx, cy) of the screen stays where it is.
    function zoom(to, cx = W / 2, cy = H / 2) {
      to = Math.min(MAX, Math.max(1, to));
      x = cx - (cx - x) * to / k; y = cy - (cy - y) * to / k; k = to;
      place();
    }
    const spot = e => { const r = area.getBoundingClientRect(); return [e.clientX - r.left, e.clientY - r.top]; };
    const pinch = () => { const [a, b] = [...fingers.values()]; return [Math.hypot(a[0] - b[0], a[1] - b[1]), (a[0] + b[0]) / 2, (a[1] + b[1]) / 2]; };

    area.addEventListener('wheel', e => { e.preventDefault(); zoom(k * Math.exp(-Math.max(-60, Math.min(60, e.deltaY * (e.deltaMode ? 20 : 1))) * .006), ...spot(e)); }, { passive: false });
    area.addEventListener('pointerdown', e => {
      if (e.button) return;
      if (!fingers.size) moved = 0; else moved = 99; // a second finger is a pinch, never a tap
      fingers.set(e.pointerId, spot(e)); area.setPointerCapture(e.pointerId);
    });
    area.addEventListener('pointermove', e => {
      const old = fingers.get(e.pointerId);
      if (!old) return;
      const p = spot(e);
      if (fingers.size === 2) {
        const [d0, x0, y0] = pinch();
        fingers.set(e.pointerId, p);
        const [d1, x1, y1] = pinch();
        x += x1 - x0; y += y1 - y0; zoom(k * d1 / Math.max(1, d0), x1, y1);
      } else {
        fingers.set(e.pointerId, p);
        moved += Math.hypot(p[0] - old[0], p[1] - old[1]);
        x += p[0] - old[0]; y += p[1] - old[1]; place();
      }
    });
    area.addEventListener('pointerup', e => {
      if (!fingers.delete(e.pointerId) || fingers.size || moved > 8) return;
      k > 1 ? zoom(1) : zoom(3, ...spot(e));
    });
    area.addEventListener('pointercancel', e => fingers.delete(e.pointerId));
    plus.onclick = () => zoom(k * STEP);
    minus.onclick = () => zoom(k / STEP);
    dialog.querySelector('[data-close]').onclick = () => dialog.close();
    dialog.addEventListener('keydown', e => {
      if (e.ctrlKey || e.metaKey || e.altKey) return;
      const go = { '+': () => zoom(k * STEP), '=': () => zoom(k * STEP), '-': () => zoom(k / STEP), 0: () => zoom(1),
        ArrowLeft: () => x += 80, ArrowRight: () => x -= 80, ArrowUp: () => y += 80, ArrowDown: () => y -= 80 }[e.key];
      if (!go) return;
      e.preventDefault(); go(); place();
    });
    dialog.addEventListener('close', () => { fingers.clear(); img.removeAttribute('src'); });
    new ResizeObserver(size).observe(area);
    return async src => {
      k = 1; img.src = src; dialog.showModal();
      await img.decode().catch(() => {});
      size();
    };
  };

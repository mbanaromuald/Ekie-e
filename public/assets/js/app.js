/* Ekié-e — interactions : curseur « courbe de croissance », slider-graphique, puces métiers, chat, paiement, PWA */
(() => {
  'use strict';
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => [...r.querySelectorAll(s)];
  const EK = window.EK || { base: '/', i: {} };
  const I = EK.i || {};
  const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const fine = matchMedia('(hover:hover) and (pointer:fine)').matches;
  const csrf = () => ({ name: ($('meta[name=csrf-name]') || {}).content, hash: ($('meta[name=csrf-hash]') || {}).content });

  const LOC = { fr: 'fr-FR', en: 'en-US', pt: 'pt-PT', es: 'es-ES', ar: 'ar-EG' }[EK.lang] || 'fr-FR';
  const cur = (v, c) => new Intl.NumberFormat(LOC, { style: 'currency', currency: c, minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(v);
  const ariary = xaf => (EK.fx && EK.fx.mga ? ` · ≈ ${(Math.round(xaf * EK.fx.mga / 100) * 100).toLocaleString('fr-FR').replace(/\u202f|\u00a0| /g, '\u00a0')}\u00a0Ar` : '');
  const fxLine = xaf => (EK.fx ? `≈ ${cur(xaf * EK.fx.eur, 'EUR')} · ≈ ${cur(xaf * EK.fx.usd, 'USD')}` + ariary(xaf) : '');

  async function api(url, opts = {}) {
    const c = csrf();
    const headers = Object.assign({ 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': c.hash }, opts.headers || {});
    try {
      const r = await fetch(url, Object.assign({ credentials: 'same-origin' }, opts, { headers }));
      let data = null;
      try { data = await r.json(); } catch (e) { /* non-JSON */ }
      return { ok: r.ok, status: r.status, data };
    } catch (e) { return { ok: false, status: 0, data: null }; }
  }
  const snd = n => { if (window.EKSound) window.EKSound.play(n); };
  function toast(msg, type = 'info', link = '', silent = false) {
    let box = $('.toasts');
    if (!box) { box = document.createElement('div'); box.className = 'toasts'; document.body.append(box); }
    const t = document.createElement('div'); t.className = 'toast ' + type;
    if (!silent) snd(type === 'notify' ? 'notify' : type === 'alert' ? 'alert' : type === 'error' ? 'error' : type === 'success' ? 'success' : 'info');
    const s = document.createElement('span');
    if (link) { const a = document.createElement('a'); a.href = link; a.textContent = msg; a.style.color = 'inherit'; s.append(a); } else s.textContent = msg;
    const b = document.createElement('button'); b.type = 'button'; b.textContent = '×'; b.setAttribute('aria-label', 'OK');
    t.append(s, b); box.append(t); b.onclick = () => t.remove(); setTimeout(() => t.remove(), 6000);
  }

  /* ---------- Menus, toasts serveur ---------- */
  function initMenus() {
    $$('[data-menu] > button').forEach(btn => btn.addEventListener('click', e => {
      e.stopPropagation(); const w = btn.parentElement; const open = !w.classList.contains('open');
      $$('[data-menu].open').forEach(x => { x.classList.remove('open'); x.querySelector('button').setAttribute('aria-expanded', 'false'); });
      if (open) { w.classList.add('open'); btn.setAttribute('aria-expanded', 'true'); }
    }));
    document.addEventListener('click', () => $$('[data-menu].open').forEach(x => x.classList.remove('open')));
    document.addEventListener('keydown', e => { if (e.key === 'Escape') $$('[data-menu].open').forEach(x => x.classList.remove('open')); });
    const bg = $('#burger'), mm = $('#mmenu');
    if (bg && mm) {
      const close = () => { mm.hidden = true; bg.setAttribute('aria-expanded', 'false'); bg.classList.remove('on'); document.body.classList.remove('mm-open'); };
      bg.addEventListener('click', () => { const open = mm.hidden; mm.hidden = !open; bg.setAttribute('aria-expanded', String(open)); bg.classList.toggle('on', open); document.body.classList.toggle('mm-open', open); });
      mm.addEventListener('click', e => { if (e.target.closest('a,button')) close(); });
      document.addEventListener('keydown', e => { if (e.key === 'Escape') close(); });
      matchMedia('(min-width:1081px)').addEventListener('change', close);
    }
    // Son de l'opération qui vient d'être effectuée (message flash du serveur) : échec > succès > info
    const flash = $$('.toast');
    if (flash.length) snd(flash.some(t => t.classList.contains('error')) ? 'error' : flash.some(t => t.classList.contains('success')) ? 'success' : 'info');
    $$('.toast').forEach(t => { const b = $('[data-close]', t); if (b) b.onclick = () => t.remove(); if (!t.classList.contains('sticky')) setTimeout(() => t.remove(), 6500); });
  }

  /* ---------- Éclat de crayons (clic / succès) ---------- */
  function burst(x, y, n = 12) {
    if (reduce) return;
    const cols = ['#FC7438', '#D3580B', '#0B54BA', '#B7B7B7'];
    for (let i = 0; i < n; i++) {
      const el = document.createElement('i'); el.className = 'crayon'; el.style.background = cols[i % cols.length];
      el.style.left = x + 'px'; el.style.top = y + 'px'; document.body.append(el);
      const a = (Math.PI * 2 * i) / n + Math.random() * .5, d = 40 + Math.random() * 60;
      const anim = el.animate([
        { transform: 'translate(-50%,-50%) rotate(0deg)', opacity: 1 },
        { transform: `translate(${Math.cos(a) * d - 2}px,${Math.sin(a) * d - 9}px) rotate(${a * 57 + 90}deg)`, opacity: 0 }
      ], { duration: 650 + Math.random() * 250, easing: 'cubic-bezier(.2,.8,.2,1)' });
      anim.onfinish = () => el.remove();
    }
  }

  /* ---------- Curseur : 4 styles au choix (comète · courbe · crayon · aiguille), pointe précise ---------- */
  function initCursor() {
    if (!fine || reduce) return;
    const root = document.documentElement; root.classList.add('has-cursor');
    const dot = document.createElement('div'); dot.className = 'cur-dot cur-hidden';
    const ring = document.createElement('div'); ring.className = 'cur-ring cur-hidden';
    const tool = document.createElement('div'); tool.className = 'cur-tool cur-hidden';
    const cv = document.createElement('canvas'); cv.id = 'curTrail'; const ctx = cv.getContext('2d');
    document.body.append(cv, ring, dot, tool);
    const SVG = {
      pencil: '<svg width="56" height="56" viewBox="0 0 56 56"><g transform="translate(3 43) rotate(-45)"><path d="M0 0 L12 -5 L12 5 Z" fill="#F4D9B8"/><path d="M0 0 L4 -1.7 L4 1.7Z" fill="#0A1A33"/><rect x="12" y="-5" width="30" height="10" rx="1.5" fill="#FC7438"/><rect x="12" y="-5" width="30" height="3" fill="#D3580B" opacity=".55"/><rect x="42" y="-5" width="6" height="10" rx="2.5" fill="#0B54BA"/></g></svg>',
      needle: '<svg width="30" height="34" viewBox="0 0 30 34"><path d="M2 2 L2 27 L8.5 21 L13 31 L17.5 29 L13 19.5 L22 19.5 Z" fill="#0B54BA" stroke="#fff" stroke-width="2" stroke-linejoin="round"/><circle cx="2" cy="2" r="3" fill="#FC7438"/></svg>'
    };
    const TIP = { pencil: [3, 43], needle: [2, 2] };
    const storeOk = () => /(^|; )ek_consent=v1\.p1/.test(document.cookie);
    const load = () => { try { return (storeOk() ? localStorage : sessionStorage).getItem('ek_cursor') || localStorage.getItem('ek_cursor'); } catch (e) { return null; } };
    let style = ['comet', 'curve', 'pencil', 'needle'].includes(load()) ? load() : 'comet';
    function apply(st, save) {
      style = st; root.dataset.cursor = st; tool.innerHTML = SVG[st] || ''; tool.style.transformOrigin = TIP[st] ? TIP[st].join('px ') + 'px' : '0 0';
      pts.length = 0; parts.length = 0;
      if (save) { try { (storeOk() ? localStorage : sessionStorage).setItem('ek_cursor', st); } catch (e) { /* ignore */ } }
    }
    const fit = () => { const r = devicePixelRatio || 1; cv.width = innerWidth * r; cv.height = innerHeight * r; ctx.setTransform(r, 0, 0, r, 0, 0); };
    fit(); addEventListener('resize', fit);
    let mx = innerWidth / 2, my = innerHeight / 2, rx = mx, ry = my, down = false, lx = -99, ly = -99; const pts = [], parts = [];
    // Comète : notes douces de la gamme pentatonique selon la position horizontale, cadencées par la distance parcourue
    const SCALE = [523.25, 587.33, 659.25, 783.99, 880, 1046.5, 1174.66, 1318.51];
    const cs = (n, f, v) => { if (style === 'comet' && window.EKSound && window.EKSound.cursorSound) window.EKSound.cursorSound(n, f, v); };
    let travel = 0, lastNote = 0, lastTick = 0, pmx = mx, pmy = my, speed = 0;
    apply(style, false);
    window.EKX.cursor = { get: () => style, set: st => apply(st, true) };
    addEventListener('pointermove', e => { mx = e.clientX; my = e.clientY; dot.classList.remove('cur-hidden'); ring.classList.remove('cur-hidden'); tool.classList.remove('cur-hidden'); }, { passive: true });
    document.addEventListener('pointerover', e => {
      const t = e.target.closest('[data-cursor],a,button,summary,label,select,input,textarea,.shot'); ring.className = 'cur-ring'; ring.textContent = '';
      if (!t || t === root) return; // <html data-cursor="…"> porte le style choisi : ce n'est pas une étiquette
      if (t.dataset.cursor) { ring.classList.add('label'); ring.textContent = t.dataset.cursor.slice(0, 14); }
      else if (/^(INPUT|TEXTAREA)$/.test(t.tagName) && !/checkbox|radio|file|submit|button|range/.test(t.type || '')) ring.classList.add('text');
      else ring.classList.add('link');
      const nowT = performance.now(); if (nowT - lastTick > 90) { lastTick = nowT; cs('tick'); }
    });
    document.addEventListener('pointerleave', () => { dot.classList.add('cur-hidden'); ring.classList.add('cur-hidden'); tool.classList.add('cur-hidden'); });
    let sct = 0; addEventListener('scroll', () => { clearTimeout(sct); sct = setTimeout(() => { const el = document.elementFromPoint(mx, my); ring.className = 'cur-ring' + (ring.classList.contains('cur-hidden') ? ' cur-hidden' : ''); ring.textContent = ''; if (el) el.dispatchEvent(new PointerEvent('pointerover', { bubbles: true })); }, 120); }, { passive: true });
    addEventListener('pointerdown', e => { down = true; burst(e.clientX, e.clientY, 10); cs('pop'); });
    addEventListener('pointerup', () => { down = false; });
    // Traînée « Comète » : ruban dégradé bleu → orange + étincelles qui s'éteignent
    const COLS = ['11,84,186', '252,116,56', '79,163,247', '255,196,140'];
    function comet(now) {
      const d = Math.hypot(mx - pmx, my - pmy); speed = speed * .85 + d * .15; pmx = mx; pmy = my;
      if (d > 0.5) {
        pts.push({ x: mx, y: my, t: now }); travel += d;
        const n = Math.min(4, 1 + (d / 9) | 0);
        for (let i = 0; i < n && parts.length < 160; i++) {
          const a = Math.random() * 6.283, v = .2 + Math.random() * .9;
          parts.push({ x: mx, y: my, vx: Math.cos(a) * v, vy: Math.sin(a) * v - .15, r: 1.6 + Math.random() * 3.2, t: now, life: 600 + Math.random() * 600, c: COLS[(Math.random() * COLS.length) | 0] });
        }
        if (travel > 130 && now - lastNote > 120) {
          travel = 0; lastNote = now;
          cs('glide', SCALE[Math.min(SCALE.length - 1, (mx / innerWidth * SCALE.length) | 0)], Math.min(1, speed / 40));
        }
      }
      while (pts.length && (now - pts[0].t > 520 || pts.length > 36)) pts.shift();
      ctx.clearRect(0, 0, innerWidth, innerHeight);
      ctx.lineJoin = ctx.lineCap = 'round';
      for (let i = 1; i < pts.length; i++) {
        const k = i / pts.length, a = Math.max(0, 1 - (now - pts[i].t) / 520);
        ctx.strokeStyle = `rgba(${Math.round(11 + 241 * k)},${Math.round(84 + 32 * k)},${Math.round(186 - 130 * k)},${a * .8 * k})`;
        ctx.lineWidth = 1.5 + k * 11; ctx.beginPath(); ctx.moveTo(pts[i - 1].x, pts[i - 1].y); ctx.lineTo(pts[i].x, pts[i].y); ctx.stroke();
      }
      ctx.globalCompositeOperation = 'lighter';
      for (let i = parts.length - 1; i >= 0; i--) {
        const p = parts[i], age = (now - p.t) / p.life;
        if (age >= 1) { parts.splice(i, 1); continue; }
        p.x += p.vx; p.y += p.vy; p.vy += .012;
        ctx.globalAlpha = (1 - age) * .9; ctx.fillStyle = `rgb(${p.c})`;
        ctx.beginPath(); ctx.arc(p.x, p.y, p.r * (1 - age * .6), 0, 6.283); ctx.fill();
      }
      ctx.globalAlpha = 1; ctx.globalCompositeOperation = 'source-over';
    }
    (function frame(now) {
      rx += (mx - rx) * .18; ry += (my - ry) * .18;
      dot.style.transform = `translate(${mx}px,${my}px)`;
      ring.style.transform = `translate(${rx}px,${ry}px) scale(${down ? .8 : 1})`;
      if (TIP[style]) { const [tx, ty] = TIP[style]; tool.style.transform = `translate(${mx - tx}px,${my - ty}px) scale(${down ? .9 : 1})`; }
      if (style === 'comet') { comet(now); requestAnimationFrame(frame); return; }
      const step = style === 'curve' ? 14 : 3;
      if (Math.hypot(mx - lx, my - ly) > step) { pts.push({ x: mx, y: my, t: now }); lx = mx; ly = my; }
      const life = style === 'curve' ? 800 : style === 'pencil' ? 1300 : 420, max = style === 'curve' ? 11 : style === 'pencil' ? 60 : 16;
      while (pts.length && (now - pts[0].t > life || pts.length > max)) pts.shift();
      ctx.clearRect(0, 0, innerWidth, innerHeight);
      if (pts.length > 1) {
        ctx.lineJoin = ctx.lineCap = 'round';
        if (style === 'curve') {
          ctx.lineWidth = 3;
          for (let i = 1; i < pts.length; i++) { const a = Math.max(0, 1 - (now - pts[i].t) / life); ctx.strokeStyle = `rgba(160,160,160,${a * .75})`; ctx.beginPath(); ctx.moveTo(pts[i - 1].x, pts[i - 1].y); ctx.lineTo(pts[i].x, pts[i].y); ctx.stroke(); }
          for (let i = 0; i < pts.length - 1; i++) { const a = Math.max(0, 1 - (now - pts[i].t) / life); ctx.beginPath(); ctx.arc(pts[i].x, pts[i].y, 4.5, 0, 6.283); ctx.fillStyle = `rgba(255,255,255,${a})`; ctx.fill(); ctx.lineWidth = 2.5; ctx.strokeStyle = `rgba(160,160,160,${a})`; ctx.stroke(); }
        } else if (style === 'pencil') {
          for (let i = 1; i < pts.length; i++) {
            const a = Math.max(0, 1 - (now - pts[i].t) / life); ctx.strokeStyle = `rgba(252,116,56,${a * .85})`; ctx.lineWidth = 4 + (i % 2) * .8;
            ctx.beginPath(); ctx.moveTo(pts[i - 1].x, pts[i - 1].y + (i % 3 - 1) * .6); ctx.lineTo(pts[i].x, pts[i].y); ctx.stroke();
          }
        } else {
          for (let i = 1; i < pts.length; i++) { const k = i / pts.length; ctx.strokeStyle = `rgba(11,84,186,${k * .6})`; ctx.lineWidth = 1 + k * 5; ctx.beginPath(); ctx.moveTo(pts[i - 1].x, pts[i - 1].y); ctx.lineTo(pts[i].x, pts[i].y); ctx.stroke(); }
        }
      }
      requestAnimationFrame(frame);
    })(performance.now());
  }

  /* ---------- Hero : slider piloté par une courbe de croissance ---------- */
  function initHero() {
    const slider = $('#slider'); if (!slider) return;
    const slides = $$('.slide', slider), n = slides.length, svg = $('#heroChart');
    slides.forEach(s => { const h = $('.slide-title', s); let i = 0; h.innerHTML = h.textContent.trim().split(/\s+/).map(w => `<span class="w"><i style="--i:${i++}">${w.replace(/[<>&]/g, '')}</i></span> `).join(''); });
    const bar = $('#sliderBar'), interval = +slider.dataset.interval || 6500;
    let idx = 0, elapsed = 0, paused = false, last = performance.now();
    const fr = slides.map((_, i) => Math.max(.12, .7 - .56 * i / (n - 1) + (i % 3 === 1 ? .07 : i % 3 === 2 ? -.03 : 0)));
    let rb = 9, ra = 14;
    let nodes = [];
    function draw() {
      if (!svg) return; const r = svg.getBoundingClientRect(); const W = Math.max(320, r.width), H = Math.max(200, r.height);
      svg.setAttribute('viewBox', `0 0 ${W} ${H}`);
      rb = (W - 120) / (n - 1) < 40 ? 6 : 9; ra = rb + 5;
      const xs = slides.map((_, i) => 60 + i * (W - 120) / (n - 1)), ys = slides.map((_, i) => H * (fr[i] || .4));
      const d = xs.map((x, i) => (i ? 'L' : 'M') + x.toFixed(1) + ' ' + ys[i].toFixed(1)).join(' ');
      $('#heroLine').setAttribute('d', d); $('#heroArea').setAttribute('d', d + ` L${xs[n - 1]} ${H} L${xs[0]} ${H} Z`);
      const g = $('#heroNodes'); g.innerHTML = ''; nodes = [];
      xs.forEach((x, i) => {
        const ln = document.createElementNS('http://www.w3.org/2000/svg', 'line'); ln.setAttribute('class', 'drop');
        ['x1', x, 'x2', x, 'y1', ys[i], 'y2', H].reduce((a, v, k, arr) => { if (k % 2 === 0) ln.setAttribute(v, arr[k + 1]); return a; }, 0); g.append(ln);
        const c = document.createElementNS('http://www.w3.org/2000/svg', 'circle'); c.setAttribute('class', 'node'); c.setAttribute('cx', x); c.setAttribute('cy', ys[i]); c.setAttribute('r', rb);
        c.setAttribute('tabindex', '0'); c.setAttribute('role', 'button'); c.setAttribute('aria-label', (i + 1) + '/' + n);
        c.addEventListener('click', () => go(i)); c.addEventListener('keydown', e => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); go(i); } });
        g.append(c); nodes.push(c);
      });
      mark();
    }
    function mark() { nodes.forEach((c, i) => { c.classList.toggle('on', i === idx); c.setAttribute('r', i === idx ? ra : rb); }); const no = $('#slideNo'); if (no) no.textContent = idx + 1; }
    function go(i) {
      idx = (i + n) % n; elapsed = 0;
      slides.forEach((s, k) => { s.classList.toggle('is-on', k === idx); s.setAttribute('aria-hidden', k === idx ? 'false' : 'true'); });
      mark();
    }
    $('[data-prev]', slider).addEventListener('click', () => go(idx - 1));
    $('[data-next]', slider).addEventListener('click', () => go(idx + 1));
    ['pointerenter', 'focusin'].forEach(ev => slider.addEventListener(ev, () => { paused = true; }));
    ['pointerleave', 'focusout'].forEach(ev => slider.addEventListener(ev, () => { paused = false; }));
    let sx = null; slider.addEventListener('touchstart', e => { sx = e.touches[0].clientX; }, { passive: true });
    slider.addEventListener('touchend', e => { if (sx === null) return; const dx = e.changedTouches[0].clientX - sx; if (Math.abs(dx) > 40) go(idx + (dx < 0 ? 1 : -1)); sx = null; });
    addEventListener('resize', draw); draw(); go(0);
    if (!reduce) (function tick(now) {
      const dt = now - last; last = now;
      if (!paused && !document.hidden) elapsed += dt;
      if (elapsed >= interval) go(idx + 1);
      if (bar) bar.style.width = Math.min(100, elapsed / interval * 100) + '%';
      requestAnimationFrame(tick);
    })(performance.now());
    const hero = $('#hero');
    if (fine && !reduce && svg) hero.addEventListener('pointermove', e => { const r = hero.getBoundingClientRect(); svg.style.transform = `translate(${((e.clientX - r.left) / r.width - .5) * -22}px,${((e.clientY - r.top) / r.height - .5) * -10}px)`; });
  }

  /* ---------- Puces métiers : petite physique qui fuit le curseur ---------- */
  function initChips() {
    const box = $('#chips'); if (!box || reduce || matchMedia('(max-width:960px)').matches) return;
    const chips = $$('.jobchip', box).map((el, i) => ({ el, i, x: 0, y: 0, vx: 0, vy: 0, hx: 0, hy: 0, ph: i * 1.7, w: 0, h: 0 }));
    let mx = -999, my = -999;
    function layout() {
      const bw = box.clientWidth, bh = box.clientHeight;
      chips.forEach(c => {
        c.w = c.el.offsetWidth; c.h = c.el.offsetHeight; const col = c.i % 2, row = Math.floor(c.i / 2), rows = Math.ceil(chips.length / 2);
        c.hx = Math.max(0, Math.min(bw - c.w, (col ? bw * .52 : bw * .02) + (row % 2 ? 22 : 0)));
        c.hy = Math.max(0, Math.min(bh - c.h, (row + .5) / rows * bh - c.h / 2 + (col ? 18 : -10)));
        if (!c.x && !c.y) { c.x = c.hx; c.y = c.hy; }
      });
    }
    layout(); addEventListener('resize', layout);
    chips.forEach(c => {
      c.drag = false; c.moved = 0;
      c.el.addEventListener('pointerdown', e => { if (e.button !== 0) return; c.drag = true; c.moved = 0; c.gx = e.clientX - c.x; c.gy = e.clientY - c.y; c.el.setPointerCapture(e.pointerId); });
      c.el.addEventListener('pointermove', e => {
        if (!c.drag) return; const nx = e.clientX - c.gx, ny = e.clientY - c.gy; c.moved += Math.abs(nx - c.x) + Math.abs(ny - c.y);
        c.vx = nx - c.x; c.vy = ny - c.y; c.x = nx; c.y = ny;
      });
      const up = () => { c.drag = false; }; c.el.addEventListener('pointerup', up); c.el.addEventListener('pointercancel', up);
      c.el.addEventListener('click', e => { if (c.moved > 6) { e.preventDefault(); c.moved = 0; } });
    });
    box.addEventListener('pointermove', e => { const r = box.getBoundingClientRect(); mx = e.clientX - r.left; my = e.clientY - r.top; });
    box.addEventListener('pointerleave', () => { mx = my = -999; });
    (function loop(t) {
      chips.forEach(c => {
        if (c.drag) { c.el.style.transform = `translate(${c.x.toFixed(1)}px,${c.y.toFixed(1)}px) scale(1.08) rotate(${(c.vx * .5).toFixed(1)}deg)`; return; }
        const tx = c.hx + Math.sin(t / 1400 + c.ph) * 9, ty = c.hy + Math.cos(t / 1700 + c.ph) * 9;
        const cx = c.x + c.w / 2, cy = c.y + c.h / 2, dx = cx - mx, dy = cy - my, d = Math.hypot(dx, dy);
        if (d < 150 && d > 0) { const f = (150 - d) / 150 * 2.6; c.vx += dx / d * f; c.vy += dy / d * f; }
        c.vx += (tx - c.x) * .035; c.vy += (ty - c.y) * .035; c.vx *= .84; c.vy *= .84; c.x += c.vx; c.y += c.vy;
        c.el.style.transform = `translate(${c.x.toFixed(1)}px,${c.y.toFixed(1)}px) rotate(${(c.vx * .6).toFixed(1)}deg)`;
      });
      requestAnimationFrame(loop);
    })(performance.now());
  }

  /* ---------- Compteurs, échelle, tilt, aimants ---------- */
  function initReveal() {
    const fmt = (n, d = 0) => n.toLocaleString(EK.lang || 'fr', { minimumFractionDigits: d, maximumFractionDigits: d });
    const io = new IntersectionObserver(es => es.forEach(e => {
      if (!e.isIntersecting) return; io.unobserve(e.target); const el = e.target;
      if (el.classList.contains('ladder')) { el.classList.add('in'); return; }
      const end = +el.dataset.count || 0, dec = +el.dataset.dec || 0; if (reduce) { el.textContent = fmt(end, dec); return; }
      const t0 = performance.now(), D = 1400;
      (function step(now) { const p = Math.min(1, (now - t0) / D); const v = end * (1 - Math.pow(1 - p, 3)); el.textContent = fmt(dec ? v : Math.round(v), dec); if (p < 1) requestAnimationFrame(step); })(t0);
    }), { threshold: .35 });
    $$('[data-count],.ladder').forEach(el => { if (el.dataset.count !== undefined) el.textContent = '0'; io.observe(el); });
  }
  function initTilt() {
    if (!fine || reduce) return;
    $$('.tilt').forEach(el => {
      el.addEventListener('pointermove', e => { const r = el.getBoundingClientRect(), px = (e.clientX - r.left) / r.width - .5, py = (e.clientY - r.top) / r.height - .5; el.style.transform = `perspective(800px) rotateY(${px * 8}deg) rotateX(${-py * 8}deg) translateY(-3px)`; });
      el.addEventListener('pointerleave', () => { el.style.transform = ''; });
    });
    $$('.magnetic').forEach(el => {
      el.addEventListener('pointermove', e => { const r = el.getBoundingClientRect(); el.style.transform = `translate(${(e.clientX - r.left - r.width / 2) * .22}px,${(e.clientY - r.top - r.height / 2) * .3}px)`; });
      el.addEventListener('pointerleave', () => { el.style.transform = ''; });
    });
  }

  /* ---------- Pays → villes, indicatif ---------- */
  function fillCities(sel, list, selected) {
    sel.innerHTML = ''; if (sel._ph !== null) sel.add(new Option(sel._ph, ''));
    list.forEach(c => sel.add(new Option(c.name, c.id)));
    if (selected) sel.value = String(selected);
  }
  function enhanceFilter(sel) {
    const n = (sel._all || []).length;
    if (sel._flt) { sel._flt.hidden = n <= 40; sel._flt.value = ''; return; }
    if (n <= 40) return;
    const inp = document.createElement('input'); inp.type = 'search'; inp.className = 'city-filter'; inp.placeholder = '🔎 ' + (I.filter || ''); inp.setAttribute('aria-label', I.filter || 'Filter');
    sel.parentElement.insertBefore(inp, sel); sel._flt = inp;
    inp.addEventListener('keydown', e => { if (e.key === 'Enter') e.preventDefault(); });
    inp.addEventListener('input', () => {
      const q = inp.value.trim().toLowerCase(), cur = sel.value; let sub = q ? sel._all.filter(c => c.name.toLowerCase().includes(q)) : sel._all;
      if (sub.length > 400) sub = sub.slice(0, 400);
      if (cur && !sub.some(c => String(c.id) === cur)) { const k = sel._all.find(c => String(c.id) === cur); if (k) sub = [k, ...sub]; }
      fillCities(sel, sub, cur);
    });
  }
  async function loadCities(sel, countryId) {
    const direct = sel.hasAttribute('data-load-cities');
    sel._ph = direct ? null : (sel.dataset.any || (sel.options[0] ? sel.options[0].textContent : ''));
    const want = sel.dataset.selected && sel.dataset.selected !== '0' ? sel.dataset.selected : (direct ? sel.value : '');
    if (!direct) { sel.innerHTML = ''; sel.add(new Option(sel._ph, '')); }
    if (!countryId) return;
    const r = await api(EK.base + 'api/cities/' + countryId);
    if (!r.ok || !Array.isArray(r.data)) return;
    sel._all = r.data; fillCities(sel, r.data, want); sel.dataset.selected = ''; enhanceFilter(sel);
  }
  function initPlaces() {
    $$('select[data-load-cities]').forEach(sel => loadCities(sel, sel.dataset.countryId));
    $$('select[data-country]').forEach(cs => {
      const form = cs.closest('form'); if (!form) return; const city = $('select[data-city]', form); const dial = $('b[data-dial]', form);
      const upd = () => { if (city) loadCities(city, cs.value); if (dial) { const o = cs.selectedOptions[0]; dial.textContent = o && o.dataset.dial ? '+' + o.dataset.dial : '+'; } };
      cs.addEventListener('change', () => { if (city) city.dataset.selected = ''; upd(); });
      if (cs.value) upd();
    });
    const reg = $('#regForm');
    if (reg) {
      const block = $('[data-pro-only]', reg), radios = $$('input[name=role]', reg);
      const sync = () => { const pro = radios.find(r => r.checked).value === 'pro'; block.hidden = !pro; $$('select,input', block).forEach(x => { x.disabled = !pro; }); const ps = $('select[name=profession_id]', block); if (ps) ps.required = pro; };
      radios.forEach(r => r.addEventListener('change', sync)); sync();
    }
  }

  /* ---------- Sélecteur de villes (abonnement) ---------- */
  function initCityPicker() {
    const root = $('[data-citypicker]'); if (!root) return;
    const form = root.closest('form'), sel = $('[data-cp-country]', root), list = $('[data-cp-list]', root), chosen = $('[data-cp-chosen]', root), inputs = $('[data-cp-inputs]', root), filter = $('[data-cp-filter]', root);
    const picked = new Map(); let cities = [];
    const want = (root.dataset.want || '').split('|'); // « id|nom » : ville demandée par un client
    const applyWant = () => { if (want[0] && !picked.has(want[0]) && planEl() && picked.size < limit()) { picked.set(want[0], want[1] || ''); render(); summary(); } };
    const planEl = () => $('input[name=plan_id]:checked', form);
    const limit = () => { const p = planEl(); return p ? +p.dataset.limit : 0; };
    function summary() {
      const p = planEl(); $('#cityCounter').textContent = p ? `${picked.size}/${limit()} ${I.selected || ''}` : '';
      $('#payTotal').textContent = p ? (+p.dataset.price).toLocaleString('fr-FR').replace(/\u202f|\u00a0/g, ' ') + ' FCFA' : '—'; const fxEl = $('#payTotalFx'); if (fxEl) fxEl.textContent = p ? fxLine(+p.dataset.price) : '';
      chosen.innerHTML = ''; inputs.innerHTML = '';
      picked.forEach((name, id) => {
        const t = document.createElement('span'); t.className = 'tag'; t.textContent = name + ' ×'; t.style.cursor = 'pointer'; t.onclick = () => { picked.delete(id); render(); summary(); }; chosen.append(t);
        const h = document.createElement('input'); h.type = 'hidden'; h.name = 'city_ids[]'; h.value = id; inputs.append(h);
      });
    }
    function render() {
      const q = filter.value.trim().toLowerCase(); list.innerHTML = '';
      cities.filter(c => !q || c.name.toLowerCase().includes(q)).forEach(c => {
        const l = document.createElement('label'), cb = document.createElement('input'); cb.type = 'checkbox'; cb.checked = picked.has(String(c.id));
        cb.onchange = () => {
          if (cb.checked) { if (!planEl() || picked.size >= limit()) { cb.checked = false; toast(planEl() ? (I.limit || '') : '1. ↑', 'info'); return; } picked.set(String(c.id), c.name); } else picked.delete(String(c.id));
          summary();
        };
        l.append(cb, document.createTextNode(' ' + c.name)); list.append(l);
      });
    }
    async function load() { list.textContent = I.loading || '…'; const r = await api(EK.base + 'api/cities/' + sel.value); cities = r.ok && Array.isArray(r.data) ? r.data : []; render(); applyWant(); }
    sel.addEventListener('change', load); filter.addEventListener('input', render);
    $$('input[name=plan_id]', form).forEach(r => r.addEventListener('change', () => { const L = limit(); if (picked.size > L) { [...picked.keys()].slice(L).forEach(k => picked.delete(k)); toast(I.limit || '', 'info'); render(); } summary(); applyWant(); }));
    form.addEventListener('submit', e => { if (!picked.size) { e.preventDefault(); toast(I.pickCity || '', 'error'); } });
    load(); summary();
  }

  /* ---------- Messagerie (polling 3 s, compatible hébergement mutualisé) ---------- */
  function initChat() {
    const root = $('#chat'); if (!root) return;
    const id = root.dataset.id, me = +root.dataset.me, thread = $('#thread'), form = $('#composer'), ta = $('#msgBody'); let last = +root.dataset.last || 0, busy = false;
    const down = () => { thread.scrollTop = thread.scrollHeight; }; down();
    function add(m) {
      if ($(`.msg[data-id="${m.id}"]`, thread)) return; const e = $('#threadEmpty'); if (e) e.remove();
      const d = document.createElement('div'); d.className = 'msg' + (m.mine ? ' mine' : ''); d.dataset.id = m.id;
      const p = document.createElement('p'); p.textContent = m.body; const t = document.createElement('time'); t.textContent = m.time; d.append(p, t); thread.append(d); last = Math.max(last, m.id); down();
    }
    async function poll() {
      if (document.hidden) return; const r = await api(`${EK.base}messages/${id}/poll?after=${last}`);
      if (r.ok && r.data && r.data.messages) r.data.messages.forEach(add);
    }
    setInterval(poll, 3000); document.addEventListener('visibilitychange', poll);
    ta.addEventListener('input', () => { ta.style.height = 'auto'; ta.style.height = Math.min(140, ta.scrollHeight) + 'px'; });
    ta.addEventListener('keydown', e => { if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); form.requestSubmit(); } });
    form.addEventListener('submit', async e => {
      e.preventDefault(); const body = ta.value.trim(); if (!body || busy) return; busy = true;
      const fd = new FormData(); fd.append('body', body); fd.append(csrf().name, csrf().hash);
      const r = await api(`${EK.base}messages/${id}/send`, { method: 'POST', body: fd });
      busy = false;
      if (r.ok && r.data && r.data.id) { ta.value = ''; ta.style.height = 'auto'; add({ id: r.data.id, mine: true, body, time: new Date().toTimeString().slice(0, 5) }); }
      else toast((r.data && r.data.message) || I.error || 'Error', 'error');
    });
  }

  /* ---------- Pastilles + notifications sonores ---------- */
  function initBadges() {
    if (document.body.dataset.auth !== '1') return;
    const KEY = 'ek_nid';
    const get = () => { try { return sessionStorage.getItem(KEY); } catch (e) { return null; } };
    const put = v => { try { sessionStorage.setItem(KEY, String(v)); } catch (e) { /* ignore */ } };
    const run = async () => {
      const seen = get();
      const r = await api(EK.base + 'api/unread' + (seen !== null ? '?after=' + encodeURIComponent(seen) : ''));
      if (!r.ok || !r.data) return;
      $$('[data-badge]').forEach(b => { const n = +r.data[b.dataset.badge] || 0; b.hidden = n < 1; b.textContent = n > 99 ? '99+' : n; });
      if (seen === null) { put(r.data.max_id || 0); return; } // première visite de l'onglet : on repart de l'existant, sans bruit
      const fresh = r.data.fresh || [];
      if (r.data.max_id) put(r.data.max_id);
      if (!fresh.length) return;
      const last = fresh[fresh.length - 1], sec = fresh.some(x => x.type === 'security');
      const text = last.title + (last.body ? ' — ' + last.body : '') + (fresh.length > 1 ? '  (+' + (fresh.length - 1) + ')' : '');
      toast(text, sec ? 'alert' : 'notify', last.link ? EK.base + String(last.link).replace(/^\//, '') : '');
    };
    run(); setInterval(run, 15000);
    document.addEventListener('visibilitychange', () => { if (!document.hidden) run(); });
    // Notification push reçue pendant que l'application est ouverte : affichage immédiat (toast + son + vibration)
    if ('serviceWorker' in navigator) navigator.serviceWorker.addEventListener('message', e => { if (e.data && e.data.ek === 'push') run(); });
  }

  /* ---------- Notifications push sur le téléphone (son + vibration, même application fermée) ---------- */
  function initPush() {
    if (document.body.dataset.auth !== '1' || !EK.vapid || !('serviceWorker' in navigator) || !('PushManager' in window) || !('Notification' in window)) return;
    const key = Uint8Array.from(atob(EK.vapid.replace(/-/g, '+').replace(/_/g, '/') + '='.repeat((4 - EK.vapid.length % 4) % 4)), c => c.charCodeAt(0));
    const send = (sub, remove) => {
      const j = sub.toJSON(), fd = new FormData(), c = csrf();
      fd.append('endpoint', j.endpoint); fd.append('p256dh', (j.keys || {}).p256dh || ''); fd.append('auth', (j.keys || {}).auth || '');
      if (remove) fd.append('remove', '1');
      fd.append(c.name, c.hash);
      return remove && navigator.sendBeacon ? navigator.sendBeacon(EK.base + 'api/push', fd) : api(EK.base + 'api/push', { method: 'POST', body: fd });
    };
    const subscribe = async () => {
      const reg = await navigator.serviceWorker.ready;
      let sub = await reg.pushManager.getSubscription();
      if (!sub) sub = await reg.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: key });
      await send(sub);
      return sub;
    };
    // Déconnexion : ce téléphone ne reçoit plus les notifications du compte
    document.addEventListener('click', e => {
      const a = e.target.closest('a[href$="logout"]'); if (!a || Notification.permission !== 'granted') return;
      e.preventDefault(); const go = () => { location.href = a.href; }; setTimeout(go, 1500);
      navigator.serviceWorker.ready.then(r => r.pushManager.getSubscription()).then(s => (s ? send(s, true) : null)).then(go, go);
    }, true);
    if (Notification.permission === 'granted') { subscribe().catch(() => {}); return; }
    if (Notification.permission === 'denied') return;
    let later = 0; try { later = +localStorage.getItem('ek_push_later') || 0; } catch (e) { /* ignore */ }
    if (Date.now() - later < 7 * 864e5) return; // « Plus tard » : on redemande dans 7 jours
    const I = EK.i || {}, bar = document.createElement('div');
    bar.className = 'push-ask'; bar.setAttribute('role', 'dialog'); bar.setAttribute('aria-label', I.push_t || '');
    bar.innerHTML = '<span class="push-ico" aria-hidden="true">🔔</span><p></p><button type="button" class="btn btn-primary sm" data-on></button><button type="button" class="btn btn-ghost sm" data-later></button>';
    $('p', bar).textContent = I.push_t || ''; $('[data-on]', bar).textContent = I.push_on || 'OK'; $('[data-later]', bar).textContent = I.push_later || '×';
    $('[data-later]', bar).addEventListener('click', () => { try { localStorage.setItem('ek_push_later', String(Date.now())); } catch (e) { /* ignore */ } bar.remove(); });
    $('[data-on]', bar).addEventListener('click', async () => {
      bar.remove();
      const p = await Notification.requestPermission();
      if (p !== 'granted') { toast(I.push_denied || '', 'error'); return; }
      try { await subscribe(); toast(I.push_ok || '', 'success'); if (navigator.vibrate) navigator.vibrate([200, 100, 200]); } catch (e) { toast(I.error || 'Error', 'error'); }
    });
    setTimeout(() => document.body.append(bar), 2500);
  }

  /* ---------- Divers : lightbox, partage, paiement, PWA ---------- */
  function initMisc() {
    $$('[data-lightbox]').forEach(b => b.addEventListener('click', () => {
      const o = document.createElement('div'); o.className = 'lightbox'; const im = document.createElement('img'); im.src = b.dataset.lightbox; im.alt = '';
      const x = document.createElement('button'); x.type = 'button'; x.textContent = '×'; x.setAttribute('aria-label', 'Close'); o.append(im, x);
      const close = () => { o.remove(); document.removeEventListener('keydown', esc); }; const esc = e => { if (e.key === 'Escape') close(); };
      o.addEventListener('click', close); document.addEventListener('keydown', esc); document.body.append(o); x.focus();
    }));
    $$('[data-share]').forEach(b => b.addEventListener('click', async () => {
      const url = b.dataset.share;
      if (navigator.share) { try { await navigator.share({ title: b.dataset.title, url }); } catch (e) { /* annulé */ } }
      else if (navigator.clipboard) { try { await navigator.clipboard.writeText(url); toast('✔ ' + url, 'success'); } catch (e) { toast(url, 'info'); } }
    }));
    const co = $('#checkoutLink');
    if (co) { const k = 'ek_co_' + location.pathname; let done = false; try { done = sessionStorage.getItem(k) === '1'; } catch (e) { /* ignore */ } if (!done) { try { sessionStorage.setItem(k, '1'); } catch (e) { /* ignore */ } setTimeout(() => { location.href = co.href; }, 1200); } }
    const pay = $('#payBox');
    if (pay && pay.dataset.status === 'successful') { const r = pay.getBoundingClientRect(); [0, 250, 500].forEach(d => setTimeout(() => burst(r.left + r.width / 2, r.top + 60, 18), d)); }
    if (pay && pay.dataset.status === 'pending') {
      let tries = 0; const t = setInterval(async () => {
        if (++tries > 225) { clearInterval(t); return; }
        const r = await api(`${EK.base}pro-area/pay/${pay.dataset.ref}/check`);
        if (r.ok && r.data && r.data.status && r.data.status !== 'pending') { clearInterval(t); location.reload(); }
      }, 4000);
    }
  }
  function initPwa() {
    if ('serviceWorker' in navigator) addEventListener('load', () => navigator.serviceWorker.register(EK.base + 'sw.js').catch(() => {}));
    const standalone = matchMedia('(display-mode: standalone)').matches || navigator.standalone === true;
    const bar = $('#installBar'), help = $('#installHelp'); let deferred = null;
    if (standalone) { $$('[data-install],[data-install-wrap]').forEach(b => { b.hidden = true; }); return; }
    let dismissed = false; try { dismissed = localStorage.getItem('ek_install_x') === '1'; } catch (e) { /* stockage indisponible */ }
    const showOs = os => $$('.ih-steps', help).forEach(o => { o.hidden = o.dataset.os !== os; });
    function openHelp() {
      if (!help) return; const ua = navigator.userAgent, os = /iPhone|iPad|iPod/i.test(ua) ? 'ios' : (/Android/i.test(ua) ? 'android' : 'desktop');
      const r = $(`input[name=ihos][value=${os}]`, help); if (r) r.checked = true; showOs(os);
      help.hidden = false; document.body.classList.add('modal-open'); requestAnimationFrame(() => help.classList.add('show')); const x = $('[data-close-modal]', help); if (x) x.focus();
    }
    function closeHelp() { help.classList.remove('show'); setTimeout(() => { help.hidden = true; document.body.classList.remove('modal-open'); }, 250); }
    if (help) {
      $$('input[name=ihos]', help).forEach(r => r.addEventListener('change', () => showOs(r.value)));
      $$('[data-close-modal]', help).forEach(b => b.addEventListener('click', closeHelp));
      help.addEventListener('click', e => { if (e.target === help) closeHelp(); });
      document.addEventListener('keydown', e => { if (e.key === 'Escape' && !help.hidden) closeHelp(); });
    }
    addEventListener('beforeinstallprompt', e => { e.preventDefault(); deferred = e; if (bar && !dismissed) bar.hidden = false; });
    $$('[data-install]').forEach(b => b.addEventListener('click', async () => {
      if (!deferred) { openHelp(); return; }
      deferred.prompt(); const c = await deferred.userChoice; deferred = null; if (bar) bar.hidden = true;
      if (c && c.outcome === 'accepted') burst(innerWidth / 2, innerHeight / 3, 22);
    }));
    const x = $('[data-dismiss-install]'); if (x) x.addEventListener('click', () => { bar.hidden = true; try { localStorage.setItem('ek_install_x', '1'); } catch (e) { /* ignore */ } });
    addEventListener('appinstalled', () => { if (bar) bar.hidden = true; $$('[data-install],[data-install-wrap]').forEach(b => { b.hidden = true; }); toast('✔ Ekié-e', 'success'); });
  }

  document.addEventListener('DOMContentLoaded', () => {
    window.EKX = { burst, toast, api, fxLine };
    initMenus(); initCursor(); initHero(); initChips(); initReveal(); initTilt(); initPlaces(); initCityPicker(); initChat(); initBadges(); initPush(); initMisc(); initPwa();
  });
})();

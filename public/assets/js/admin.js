/* Ekié-e — graphiques du tableau de bord d'administration (SVG, sans dépendance) */
(() => {
  'use strict';
  const src = document.getElementById('dashData'); if (!src) return;
  let D = {}, I = {}; try { D = JSON.parse(src.textContent); I = JSON.parse(document.getElementById('dashI18n').textContent); } catch (e) { return; }
  const PAL = ['#0B54BA', '#F2681F', '#0E9F7E', '#8B5CF6', '#D6336C', '#4FA3F7'];
  const STATUS = { successful: '#12805C', pending: '#B7791F', failed: '#C0392B' };
  const NS = 'http://www.w3.org/2000/svg';
  const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const nf = new Intl.NumberFormat('fr-FR');
  const fmt = (v, money) => nf.format(Math.round(v)) + (money ? ' ' + (I.currency || 'FCFA') : '');
  const short = v => Math.abs(v) >= 1e6 ? (v / 1e6).toFixed(1).replace('.0', '') + ' M' : Math.abs(v) >= 1e4 ? Math.round(v / 1e3) + ' k' : nf.format(v);
  const el = (tag, a = {}, parent) => { const n = document.createElementNS(NS, tag); for (const k in a) n.setAttribute(k, a[k]); if (parent) parent.append(n); return n; };
  const h = (tag, cls, txt) => { const n = document.createElement(tag); if (cls) n.className = cls; if (txt !== undefined) n.textContent = txt; return n; };
  const label = x => (I.roles && I.roles[x]) || (I.status && I.status[x]) || x;
  function niceMax(v) { if (v <= 4) return 4; const p = Math.pow(10, Math.floor(Math.log10(v))), f = v / p; return (f <= 1 ? 1 : f <= 2 ? 2 : f <= 2.5 ? 2.5 : f <= 5 ? 5 : 10) * p; }
  function empty(box) { box.replaceChildren(h('div', 'chart-empty', I.empty || '—')); }
  function legend(box, names) { const l = h('div', 'legend'); names.forEach((n, i) => { const s = h('span'); const c = h('i'); c.style.background = PAL[i % PAL.length]; s.append(c, document.createTextNode(n)); l.append(s); }); box.append(l); }
  function tip(box) { const t = h('div', 'ctip'); box.append(t); return t; }
  function showTip(t, x, y, title, rows) {
    t.replaceChildren(h('b', '', title)); rows.forEach(([c, txt]) => { const d = h('div'); const i = h('i'); i.style.background = c; d.append(i, document.createTextNode(txt)); t.append(d); });
    t.style.left = x + 'px'; t.style.top = y + 'px'; t.classList.add('on');
  }
  /** Vue tableau repliable : les chiffres restent lisibles sans la couleur. */
  function table(box, head, rows) {
    const d = h('details'); d.append(h('summary', '', I.data || 'Données')); const tb = h('table'); const tr = h('tr'); head.forEach(x => tr.append(h('th', '', x))); tb.append(tr);
    rows.forEach(r => { const row = h('tr'); r.forEach(x => row.append(h('td', '', x))); tb.append(row); }); d.append(tb); box.append(d);
  }

  /* Axe Y + grille communs aux courbes et barres */
  function frame(svg, W, H, m, max, money) {
    const g = el('g', { class: 'gl' }, svg), ax = el('g', { class: 'axis' }, svg);
    for (let i = 0; i <= 4; i++) {
      const y = m.t + (H - m.t - m.b) * (1 - i / 4);
      el('line', { x1: m.l, x2: W - m.r, y1: y, y2: y }, g);
      el('text', { x: m.l - 8, y: y + 4, 'text-anchor': 'end' }, ax).textContent = short(max * i / 4) + (money && i === 4 ? '' : '');
    }
    return ax;
  }
  function xLabels(ax, labels, xAt, y) { const step = Math.max(1, Math.ceil(labels.length / 7)); labels.forEach((l, i) => { if (i % step === 0 || i === labels.length - 1) el('text', { x: xAt(i), y, 'text-anchor': 'middle' }, ax).textContent = l; }); }

  function line(box, d, area) {
    const all = d.series.flatMap(s => s.data); if (!all.some(v => v > 0)) return empty(box);
    const legendH = d.series.length > 1 ? 30 : 0, W = box.clientWidth, H = +box.dataset.h - legendH, m = { t: 12, r: 12, b: 26, l: 42 };
    const max = niceMax(Math.max(...all)), n = d.labels.length;
    const xAt = i => m.l + (W - m.l - m.r) * (n === 1 ? .5 : i / (n - 1)), yAt = v => m.t + (H - m.t - m.b) * (1 - v / max);
    const svg = el('svg', { viewBox: `0 0 ${W} ${H}`, height: H, role: 'img' }); box.append(svg);
    xLabels(frame(svg, W, H, m, max), d.labels, xAt, H - 6);
    d.series.forEach((s, si) => {
      const c = PAL[si % PAL.length], pts = s.data.map((v, i) => [xAt(i), yAt(v)]);
      const dl = pts.map((p, i) => (i ? 'L' : 'M') + p[0].toFixed(1) + ' ' + p[1].toFixed(1)).join(' ');
      if (area) el('path', { d: dl + ` L${xAt(n - 1)} ${yAt(0)} L${xAt(0)} ${yAt(0)} Z`, fill: c, class: 'ar' }, svg);
      const p = el('path', { d: dl, stroke: c, class: 'ln' }, svg);
      if (!reduce) { const L = p.getTotalLength(); p.style.strokeDasharray = L; p.style.strokeDashoffset = L; p.getBoundingClientRect(); p.style.transition = `stroke-dashoffset 1.1s ${si * .15}s ease-out`; p.style.strokeDashoffset = 0; }
    });
    const guide = el('line', { class: 'guide', y1: m.t, y2: H - m.b, opacity: 0 }, svg);
    const dots = d.series.map((s, si) => el('circle', { r: 4.5, fill: PAL[si % PAL.length], class: 'dot', opacity: 0 }, svg));
    const t = tip(box), hit = el('rect', { x: m.l, y: 0, width: W - m.l - m.r, height: H, fill: 'transparent' }, svg);
    hit.addEventListener('mousemove', e => {
      const r = svg.getBoundingClientRect(), x = (e.clientX - r.left) * W / r.width, i = Math.max(0, Math.min(n - 1, Math.round((x - m.l) / ((W - m.l - m.r) / Math.max(1, n - 1)))));
      guide.setAttribute('x1', xAt(i)); guide.setAttribute('x2', xAt(i)); guide.setAttribute('opacity', 1);
      dots.forEach((dt, si) => { dt.setAttribute('cx', xAt(i)); dt.setAttribute('cy', yAt(d.series[si].data[i])); dt.setAttribute('opacity', 1); });
      showTip(t, xAt(i) * r.width / W, yAt(Math.max(...d.series.map(s => s.data[i]))) * r.height / H - 8, d.labels[i], d.series.map((s, si) => [PAL[si % PAL.length], s.name + ' : ' + fmt(s.data[i], d.money)]));
    });
    hit.addEventListener('mouseleave', () => { t.classList.remove('on'); guide.setAttribute('opacity', 0); dots.forEach(dt => dt.setAttribute('opacity', 0)); });
    if (legendH) legend(box, d.series.map(s => s.name));
    table(box, [''].concat(d.series.map(s => s.name)), d.labels.map((l, i) => [l].concat(d.series.map(s => fmt(s.data[i], d.money)))));
  }

  function bars(box, d) {
    const all = d.series.flatMap(s => s.data); if (!all.some(v => v > 0)) return empty(box);
    const W = box.clientWidth, H = +box.dataset.h, m = { t: 12, r: 8, b: 26, l: 46 };
    const max = niceMax(Math.max(...all)), n = d.labels.length, slot = (W - m.l - m.r) / n, bw = Math.min(34, slot * .62);
    const yAt = v => m.t + (H - m.t - m.b) * (1 - v / max), base = yAt(0);
    const svg = el('svg', { viewBox: `0 0 ${W} ${H}`, height: H, role: 'img' }); box.append(svg);
    xLabels(frame(svg, W, H, m, max), d.labels, i => m.l + slot * (i + .5), H - 6);
    const t = tip(box), c = PAL[0];
    d.series[0].data.forEach((v, i) => {
      const x = m.l + slot * (i + .5) - bw / 2, y = yAt(v), hh = Math.max(0, base - y), r = Math.min(4, hh);
      const p = el('path', { class: 'bar', fill: c, d: hh ? `M${x} ${base} V${y + r} Q${x} ${y} ${x + r} ${y} H${x + bw - r} Q${x + bw} ${y} ${x + bw} ${y + r} V${base} Z` : '' }, svg);
      if (!reduce) { p.style.transformOrigin = `0 ${base}px`; p.style.transform = 'scaleY(0)'; p.style.transition = `transform .7s ${i * .03}s cubic-bezier(.2,.8,.2,1)`; requestAnimationFrame(() => requestAnimationFrame(() => { p.style.transform = 'scaleY(1)'; })); }
      const hit = el('rect', { x: m.l + slot * i, y: m.t, width: slot, height: H - m.t - m.b, fill: 'transparent' }, svg);
      hit.addEventListener('mousemove', () => { const r = svg.getBoundingClientRect(); showTip(t, (x + bw / 2) * r.width / W, y * r.height / H - 8, d.labels[i], [[c, fmt(v, d.money) + (d.counts ? ' · ' + d.counts[i] + ' ×' : '')]]); });
      hit.addEventListener('mouseleave', () => t.classList.remove('on'));
    });
    table(box, ['', d.series[0].name], d.labels.map((l, i) => [l, fmt(d.series[0].data[i], d.money)]));
  }

  function donut(box, items, status) {
    const tot = items.reduce((a, x) => a + +x.value, 0); if (!tot) return empty(box);
    const wrap = h('div', 'donut-wrap'), S = 150, R = 62, w = 20, C = 2 * Math.PI * R; box.append(wrap);
    const svg = el('svg', { viewBox: `0 0 ${S} ${S}`, role: 'img' }); wrap.append(svg);
    const colorOf = (x, i) => (status && STATUS[x.label]) || PAL[i % PAL.length];
    let off = 0; const t = tip(box);
    items.forEach((x, i) => {
      const frac = x.value / tot, len = Math.max(0, frac * C - (items.length > 1 ? 2 : 0));
      const ci = el('circle', { cx: S / 2, cy: S / 2, r: R, fill: 'none', stroke: colorOf(x, i), 'stroke-width': w, 'stroke-dasharray': `${reduce ? len : 0} ${C}`, 'stroke-dashoffset': -off, transform: `rotate(-90 ${S / 2} ${S / 2})` }, svg);
      if (!reduce) { ci.style.transition = `stroke-dasharray .9s ${i * .08}s ease-out`; requestAnimationFrame(() => requestAnimationFrame(() => ci.setAttribute('stroke-dasharray', `${len} ${C}`))); }
      ci.addEventListener('mousemove', e => { const r = box.getBoundingClientRect(); showTip(t, e.clientX - r.left, e.clientY - r.top - 6, label(x.label), [[colorOf(x, i), fmt(x.value) + ' · ' + Math.round(frac * 100) + ' %']]); });
      ci.addEventListener('mouseleave', () => t.classList.remove('on'));
      off += frac * C;
    });
    el('text', { x: S / 2, y: S / 2 + 4, 'text-anchor': 'middle', class: 'donut-center' }, svg).textContent = short(tot);
    el('text', { x: S / 2, y: S / 2 + 22, 'text-anchor': 'middle', class: 'donut-sub' }, svg).textContent = I.total || 'Total';
    const lg = h('div', 'legend'); items.forEach((x, i) => { const s = h('span'), a = h('span'), c = h('i'); c.style.background = colorOf(x, i); a.append(c, document.createTextNode(label(x.label))); const v = h('em', '', fmt(x.value)); v.append(h('small', '', Math.round(x.value / tot * 100) + ' %')); s.append(a, v); lg.append(s); }); wrap.append(lg);
  }

  function hbars(box, items, money, l1, l2) {
    if (!items.length) return empty(box);
    const max = Math.max(...items.map(x => Math.max(+x.value, +(x.value2 || 0)))) || 1, wrap = h('div', 'hb'); box.append(wrap);
    const amount = items.some(x => x.amount !== undefined);
    items.forEach(x => {
      const row = h('div', 'hb-row'), tr = h('div', 'hb-track'), b = h('div', 'hb-bar'); row.append(h('span', '', label(x.label)), tr); tr.append(b);
      let b2; if (x.value2 !== undefined) { b2 = h('div', 'hb-bar b2'); tr.append(b2); }
      row.append(h('b', '', fmt(x.value) + (x.value2 !== undefined ? ' / ' + fmt(x.value2) : '') + (amount ? ' · ' + short(+x.amount) : '')));
      row.title = label(x.label) + ' : ' + fmt(x.value) + (amount ? ' — ' + fmt(+x.amount, true) : '');
      wrap.append(row);
      requestAnimationFrame(() => requestAnimationFrame(() => { b.style.width = (x.value / max * 100) + '%'; if (b2) b2.style.width = (x.value2 / max * 100) + '%'; }));
    });
    if (l2) { const lg = h('div', 'legend'); [[l1, PAL[0]], [l2, PAL[1]]].forEach(([n, c]) => { const s = h('span'), i = h('i'); i.style.background = c; s.append(i, document.createTextNode(n)); lg.append(s); }); box.append(lg); }
    if (amount && money) table(box, ['', '#', I.total || 'Total'], items.map(x => [label(x.label), fmt(x.value), fmt(+x.amount, true)]));
  }

  function funnel(box, items) {
    if (!items.length || !items[0].value) return empty(box);
    const f = h('div', 'funnel'), top = items[0].value; box.append(f);
    items.forEach(x => {
      const p = x.value / top, s = h('div', 'fn-step' + (p < .35 ? ' low' : '')), fill = h('div', 'fn-fill'), t = h('p');
      t.append(h('span', '', x.label)); const v = h('span', '', fmt(x.value) + ' '); v.append(h('em', '', '(' + Math.round(p * 100) + ' %)')); t.append(v); s.append(fill, t); f.append(s);
      requestAnimationFrame(() => requestAnimationFrame(() => { fill.style.width = Math.max(2, p * 100) + '%'; }));
    });
  }

  function spark(box, data, color) {
    if (!data || data.length < 2 || !data.some(v => v > 0)) return;
    const W = 120, H = 52, max = Math.max(...data) || 1, n = data.length, pts = data.map((v, i) => [i / (n - 1) * W, H - 4 - v / max * (H - 10)]);
    const svg = el('svg', { viewBox: `0 0 ${W} ${H}`, preserveAspectRatio: 'none' }); box.replaceChildren(svg);
    const dl = pts.map((p, i) => (i ? 'L' : 'M') + p[0].toFixed(1) + ' ' + p[1].toFixed(1)).join(' ');
    el('path', { d: dl + ` L${W} ${H} L0 ${H} Z`, fill: color, opacity: .12 }, svg);
    el('path', { d: dl, fill: 'none', stroke: color, 'stroke-width': 1.8, 'vector-effect': 'non-scaling-stroke' }, svg);
  }

  function render() {
    document.querySelectorAll('[data-chart]').forEach(box => {
      box.replaceChildren(); if (!box.dataset.h) { box.dataset.h = parseInt(box.style.height, 10) || 260; box.style.height = 'auto'; } const k = box.dataset.key, d = D[k]; if (!d) return empty(box);
      ({ line: () => line(box, d, box.dataset.area === '1'), bars: () => bars(box, d), donut: () => donut(box, d, box.dataset.status === '1'), hbars: () => hbars(box, d, box.dataset.money === '1', box.dataset.l1, box.dataset.l2), funnel: () => funnel(box, d) })[box.dataset.chart]();
    });
    const sc = { users: PAL[0], rev: PAL[1], leads: PAL[4], msgs: PAL[5], convs: PAL[2] };
    document.querySelectorAll('[data-spark]').forEach(b => spark(b, D.spark && D.spark[b.dataset.spark], sc[b.dataset.spark] || PAL[0]));
  }
  render();
  let rt, lastW = innerWidth; addEventListener('resize', () => { clearTimeout(rt); rt = setTimeout(() => { if (Math.abs(innerWidth - lastW) > 40) { lastW = innerWidth; render(); } }, 200); });
})();

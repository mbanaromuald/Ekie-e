/* Ekié-e v2 — splash, consentement, statistiques animées, simulateur, contrat en direct, dépôt d'œuvres, effets ludiques */
(() => {
  'use strict';
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => [...r.querySelectorAll(s)];
  const EK = window.EK || { base: '/', i: {} }, I = EK.i || {};
  const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const fine = matchMedia('(hover:hover) and (pointer:fine)').matches;
  const X = () => window.EKX || { burst() {}, toast() {}, api: async () => ({}) };
  const NS = 'http://www.w3.org/2000/svg';
  const svg = (tag, attrs = {}, parent) => { const e = document.createElementNS(NS, tag); Object.entries(attrs).forEach(([k, v]) => e.setAttribute(k, v)); if (parent) parent.append(e); return e; };
  const cookie = n => (document.cookie.split('; ').find(c => c.startsWith(n + '=')) || '').split('=')[1] || '';
  const setCookie = (n, v) => { document.cookie = `${n}=${v}; Max-Age=31536000; Path=/; SameSite=Lax${location.protocol === 'https:' ? '; Secure' : ''}`; };
  const wait = ms => new Promise(r => setTimeout(r, ms));
  const inView = (els, cb, th = .25) => { const io = new IntersectionObserver(es => es.forEach(e => { if (e.isIntersecting) { io.unobserve(e.target); cb(e.target); } }), { threshold: th }); els.forEach(el => io.observe(el)); };

  /* ---------- 1. Écran de démarrage : le « i » crayon tombe sur la courbe ---------- */
  async function splash() {
    let seen = false; try { seen = sessionStorage.getItem('ek_splash') === '1'; } catch (e) { /* ignore */ }
    const cm = $('#consent'); if (seen || reduce || $('#payBox') || (cm && !cm.hidden) || location.pathname.includes('/install')) return;
    try { sessionStorage.setItem('ek_splash', '1'); } catch (e) { /* ignore */ }
    const sp = document.createElement('div'); sp.className = 'splash'; sp.setAttribute('aria-hidden', 'true');
    sp.innerHTML = `<div class="splash-in"><img src="${EK.base}assets/img/logo.png" alt=""><div class="splash-bar"><i></i></div></div>`;
    document.body.append(sp); document.body.classList.add('modal-open');
    await new Promise(res => { const done = () => res(); sp.addEventListener('click', done, { once: true }); setTimeout(done, 1700); });
    sp.classList.add('out'); document.body.classList.remove('modal-open'); await wait(450); sp.remove();
  }

  /* ---------- 2. Cookies + règles et conditions (bloquant tant que non accepté) ---------- */
  function consent(force) {
    const box = $('#consent'); if (!box) return;
    const terms = $('#cTerms'), prefs = $('#cPrefs'), warn = $('#cWarn'), card = $('#consentCard'), cookieEl = $('#cookie');
    const open = () => {
      const cur = cookie('ek_consent'); prefs.checked = cur.includes('p1'); terms.checked = false; warn.hidden = true;
      box.hidden = false; document.body.classList.add('modal-open'); requestAnimationFrame(() => box.classList.add('show')); setTimeout(() => terms.focus(), 250);
    };
    const accept = async withPrefs => {
      if (!terms.checked) { warn.hidden = false; card.classList.remove('shake'); void card.offsetWidth; card.classList.add('shake'); terms.focus(); return; }
      if (withPrefs !== null) prefs.checked = withPrefs;
      setCookie('ek_consent', 'v1.' + (prefs.checked ? 'p1' : 'p0'));
      const fd = new FormData(); fd.append('terms', '1'); if (prefs.checked) fd.append('prefs', '1'); X().api(EK.base + 'consent', { method: 'POST', body: fd });
      cookieEl.classList.add('bite'); const r = cookieEl.getBoundingClientRect(); X().burst(r.left + r.width / 2, r.top + r.height / 2, 18);
      await wait(750); box.classList.remove('show'); await wait(250); box.hidden = true; document.body.classList.remove('modal-open');
    };
    $('#cAll').addEventListener('click', () => accept(true)); $('#cEss').addEventListener('click', () => accept(false));
    terms.addEventListener('change', () => { if (terms.checked) warn.hidden = true; });
    box.addEventListener('keydown', e => {
      if (e.key !== 'Tab') return; const f = $$('button,input,a[href]', box).filter(x => !x.disabled && x.offsetParent !== null); if (!f.length) return;
      const a = f[0], z = f[f.length - 1]; if (e.shiftKey && document.activeElement === a) { e.preventDefault(); z.focus(); } else if (!e.shiftKey && document.activeElement === z) { e.preventDefault(); a.focus(); }
    });
    $$('[data-open-consent]').forEach(b => b.addEventListener('click', open));
    if (!box.hidden) { document.body.classList.add('modal-open'); box.classList.add('show'); setTimeout(() => terms.focus(), 300); }
    else if (!cookie('ek_consent').startsWith('v1') && !location.pathname.endsWith('/terms')) open();
  }

  /* ---------- 3. Barre de progression « courbe », en-tête, fusée ---------- */
  function scrollFx() {
    const line = $('#scrollLine'), node = $('#scrollNode'), nav = $('#nav');
    const upd = () => {
      const h = document.documentElement.scrollHeight - innerHeight, p = h > 0 ? scrollY / h : 0;
      if (line) line.style.width = (p * 100) + '%'; if (node) node.style.left = (p * 100) + '%'; if (nav) nav.classList.toggle('scrolled', scrollY > 8);
      $$('.doodle').forEach(d => { d.style.setProperty('--sy', (scrollY * (+d.dataset.depth || 1) * -.08) + 'px'); });
    };
    addEventListener('scroll', upd, { passive: true }); upd();
  }

  /* ---------- 4. Machine à écrire des métiers ---------- */
  function typer() {
    const el = $('#typer'); if (!el) return; let words = []; try { words = JSON.parse(el.dataset.words || '[]'); } catch (e) { /* ignore */ }
    if (!words.length) return; if (reduce) { el.textContent = words[0]; return; }
    let w = 0, c = 0, del = false;
    (function tick() {
      const word = words[w]; el.textContent = word.slice(0, c);
      if (!del && c < word.length) { c++; setTimeout(tick, 75); } else if (!del) { del = true; setTimeout(tick, 1300); }
      else if (c > 0) { c--; setTimeout(tick, 35); } else { del = false; w = (w + 1) % words.length; setTimeout(tick, 250); }
    })();
  }

  /* ---------- 5. Doodles qui suivent la souris ---------- */
  function doodles() {
    const hero = $('#hero'); if (!hero || !fine || reduce) return; const ds = $$('.doodle', hero);
    hero.addEventListener('pointermove', e => { const r = hero.getBoundingClientRect(), px = (e.clientX - r.left) / r.width - .5, py = (e.clientY - r.top) / r.height - .5; ds.forEach(d => { const k = +d.dataset.depth || 1; d.style.setProperty('--mx', (px * 44 * k) + 'px'); d.style.setProperty('--my', (py * 36 * k) + 'px'); }); });
  }

  /* ---------- 6. Apparitions, projecteur, ondes, aimants ---------- */
  function fxLayer() {
    if (reduce) $$('[data-reveal]').forEach(e => e.classList.add('revealed')); else inView($$('[data-reveal]'), el => el.classList.add('revealed'), .15);
    if (fine) $$('.spot').forEach(el => el.addEventListener('pointermove', e => { const r = el.getBoundingClientRect(); el.style.setProperty('--mx', (e.clientX - r.left) + 'px'); el.style.setProperty('--my', (e.clientY - r.top) + 'px'); }));
    document.addEventListener('click', e => {
      const b = e.target.closest('.ripple'); if (!b || reduce) return; const r = b.getBoundingClientRect(), s = Math.max(r.width, r.height) * 2;
      const d = document.createElement('span'); d.className = 'rip'; d.style.cssText = `width:${s}px;height:${s}px;left:${e.clientX - r.left - s / 2}px;top:${e.clientY - r.top - s / 2}px`; b.append(d); setTimeout(() => d.remove(), 650);
    });
    let n = 0, t0 = 0; const brand = $('.brand');
    if (brand) brand.addEventListener('click', e => { const now = Date.now(); if (now - t0 > 2000) n = 0; t0 = now; if (++n >= 5) { e.preventDefault(); n = 0; for (let i = 0; i < 6; i++) setTimeout(() => X().burst(innerWidth * Math.random(), innerHeight * (.2 + Math.random() * .4), 16), i * 140); X().toast('🎉 Ekié-e !', 'success'); } });
    const path = $('#stepsPath');
    if (path && !reduce) {
      const L = path.getTotalLength(); path.style.strokeDasharray = L; path.style.strokeDashoffset = L; const wrap = path.closest('.steps-wrap');
      const f = () => { const r = wrap.getBoundingClientRect(), p = Math.min(1, Math.max(0, (innerHeight * .85 - r.top) / (r.height + innerHeight * .3))); path.style.strokeDashoffset = L * (1 - p); };
      addEventListener('scroll', f, { passive: true }); f();
    }
  }

  /* ---------- 7. Graphiques de statistiques (SVG dessinés en JS) ---------- */
  function charts() {
    const root = $('#charts'); if (!root) return; const read = k => { try { return JSON.parse(root.dataset[k] || '[]'); } catch (e) { return []; } };
    const fmt = n => (+n).toLocaleString(EK.lang || 'fr');
    const bars = (host, rows, labelFn) => {
      const max = Math.max(1, ...rows.map(r => +r.n)); host.innerHTML = '';
      rows.forEach((r, i) => {
        const row = document.createElement('div'); row.className = 'hbar'; const lab = document.createElement('span'); lab.className = 'hb-l'; lab.textContent = labelFn(r);
        const tr = document.createElement('div'); tr.className = 'hb-t'; const fill = document.createElement('i'); fill.style.setProperty('--w', (+r.n / max * 100) + '%'); fill.style.transitionDelay = (i * 70) + 'ms'; tr.append(fill);
        const v = document.createElement('b'); v.textContent = fmt(r.n); row.append(lab, tr, v); host.append(row);
      });
      inView([host], h => $$('.hb-t i', h).forEach(f => { f.style.width = f.style.getPropertyValue('--w'); }), .2);
    };
    bars($('#chCats'), read('cats'), r => `${r.icon} ${r.name}`);
    bars($('#chCountries'), read('countries'), r => {
      const iso = String(r.iso || '').toUpperCase(); const fl = iso.length === 2 ? String.fromCodePoint(...[...iso].map(c => 127397 + c.charCodeAt(0))) : ''; return `${fl} ${r.name}`;
    });
    // Donut des étoiles
    const sd = read('stars'), host = $('#chStars'), total = sd.reduce((a, b) => a + b, 0);
    if (host) {
      const colors = ['#D5DAE2', '#8FB3E8', '#4F86D6', '#0B54BA', '#FC7438', '#D3580B'];
      const s = svg('svg', { viewBox: '0 0 120 120', class: 'donut', role: 'img' }); const R = 44, C = 2 * Math.PI * R; let off = 0;
      svg('circle', { cx: 60, cy: 60, r: R, fill: 'none', stroke: '#EEF2F7', 'stroke-width': 18 }, s);
      sd.forEach((n, i) => {
        if (!n) return; const len = n / Math.max(1, total) * C;
        const c = svg('circle', { cx: 60, cy: 60, r: R, fill: 'none', stroke: colors[i], 'stroke-width': 18, 'stroke-dasharray': `0 ${C}`, 'stroke-dashoffset': -off, transform: 'rotate(-90 60 60)', class: 'seg' }, s);
        c.dataset.len = len; c.dataset.c = C; off += len;
        c.addEventListener('pointerenter', () => { mid.textContent = n; sub.textContent = i + ' ★'; }); c.addEventListener('pointerleave', () => { mid.textContent = total; sub.textContent = ''; });
      });
      const mid = svg('text', { x: 60, y: 62, 'text-anchor': 'middle', class: 'd-n' }, s); mid.textContent = total; const sub = svg('text', { x: 60, y: 76, 'text-anchor': 'middle', class: 'd-s' }, s);
      host.append(s); const leg = document.createElement('ul'); leg.className = 'legend';
      sd.forEach((n, i) => { const li = document.createElement('li'); li.innerHTML = `<i style="background:${colors[i]}"></i>${i} ★ <b>${n}</b>`; leg.append(li); }); host.append(leg);
      inView([host], () => $$('.seg', host).forEach((c, k) => { c.style.transition = `stroke-dasharray 1s ${k * 120}ms cubic-bezier(.2,.8,.2,1)`; c.setAttribute('stroke-dasharray', `${c.dataset.len} ${c.dataset.c}`); }), .3);
    }
    // Courbe des demandes (même langage visuel que le logo : ligne grise + nœuds blancs)
    const ser = read('series'), sp = $('#chSeries');
    if (sp && ser.length) {
      const W = 640, H = 170, pad = 22, max = Math.max(1, ...ser.map(d => d.n)); const xs = ser.map((_, i) => pad + i * (W - 2 * pad) / (ser.length - 1)), ys = ser.map(d => H - pad - d.n / max * (H - 2 * pad));
      const s = svg('svg', { viewBox: `0 0 ${W} ${H}`, class: 'sparksvg', role: 'img' }); const d = xs.map((x, i) => (i ? 'L' : 'M') + x + ' ' + ys[i]).join(' ');
      svg('path', { d: d + ` L${xs.at(-1)} ${H - pad} L${xs[0]} ${H - pad} Z`, fill: 'rgba(11,84,186,.08)' }, s);
      const line = svg('path', { d, fill: 'none', stroke: '#B7B7B7', 'stroke-width': 4, 'stroke-linecap': 'round', 'stroke-linejoin': 'round' }, s);
      const nodes = xs.map((x, i) => { const c = svg('circle', { cx: x, cy: ys[i], r: 6, class: 'sp-node' }, s); c.dataset.i = i; return c; });
      const tip = document.createElement('div'); tip.className = 'sp-tip'; tip.hidden = true; sp.append(s, tip);
      const L = line.getTotalLength(); line.style.strokeDasharray = L; line.style.strokeDashoffset = L;
      inView([sp], () => { line.style.transition = 'stroke-dashoffset 1.6s cubic-bezier(.2,.8,.2,1)'; line.style.strokeDashoffset = 0; }, .3);
      const show = i => { nodes.forEach((n, k) => n.classList.toggle('on', k === i)); const dt = new Date(ser[i].d + 'T00:00:00'); tip.textContent = `${dt.toLocaleDateString(EK.lang || 'fr', { day: 'numeric', month: 'short' })} · ${ser[i].n}`; tip.hidden = false; tip.style.left = (xs[i] / W * 100) + '%'; tip.style.top = (ys[i] / H * 100) + '%'; };
      sp.addEventListener('pointermove', e => { const r = s.getBoundingClientRect(), x = (e.clientX - r.left) / r.width * W; let b = 0; xs.forEach((v, i) => { if (Math.abs(v - x) < Math.abs(xs[b] - x)) b = i; }); show(b); });
      sp.addEventListener('pointerleave', () => { tip.hidden = true; nodes.forEach(n => n.classList.remove('on')); });
    }
  }

  /* ---------- 8. Simulateur d'offre ---------- */
  function simulator() {
    const root = $('#sim'); if (!root) return; let plans = []; try { plans = JSON.parse(root.dataset.plans || '[]'); } catch (e) { /* ignore */ } if (!plans.length) return;
    const rg = $('#simRange'), out = $('#simOut'), pn = $('#simPlan'), pp = $('#simPrice'), fill = $('#simFill'), pins = $('#simPins'), max = +rg.max;
    plans.forEach((p, i) => { const b = document.createElement('button'); b.type = 'button'; b.className = 'pin'; b.style.top = (i % 2 ? 26 : 0) + 'px'; b.style.left = ((p.l - 1) / (max - 1) * 100) + '%'; b.textContent = p.n; b.addEventListener('click', () => { rg.value = p.l; upd(); }); pins.append(b); });
    function upd() {
      const n = +rg.value; out.textContent = n; const plan = plans.find(p => p.l >= n) || plans.at(-1);
      const sc = $('#simCities'); if (sc) sc.textContent = (I.sim_cities || '{n}').replace('{n}', plan.l);
      const fxe = $('#simFx'); if (fxe) fxe.textContent = X().fxLine ? X().fxLine(plan.p) : '';
      pn.textContent = plan.n; pp.textContent = plan.p.toLocaleString('fr-FR').replace(/\u202f|\u00a0/g, ' ') + ' FCFA'; fill.style.width = Math.min(100, n / plan.l * 100) + '%';
      rg.style.setProperty('--p', ((n - 1) / (max - 1) * 100) + '%'); $$('.pin', pins).forEach((b, i) => b.classList.toggle('on', plans[i] === plan));
      pn.classList.remove('pop'); void pn.offsetWidth; pn.classList.add('pop');
    }
    rg.addEventListener('input', upd); upd();
  }

  /* ---------- 9. Contrat : aperçu en direct, impression ---------- */
  function contract() {
    const tabs = $('#contractTabs');
    if (tabs) { const show = v => $$('[data-tab]').forEach(p => { p.hidden = p.dataset.tab !== v; }); $$('input[name=ctab]', tabs).forEach(r => r.addEventListener('change', () => show(r.value))); show('pdf'); if (location.hash === '#form') { $('input[value=form]', tabs).checked = true; show('form'); } }
    const form = $('#contractForm'); if (!form) return; const KEY = 'ek_contract_v1'; let saved = {}; try { saved = JSON.parse(localStorage.getItem(KEY) || '{}'); } catch (e) { /* ignore */ }
    const today = new Date().toISOString().slice(0, 10); if (!saved.sign_date) saved.sign_date = today;
    const fd = v => /^\d{4}-\d{2}-\d{2}$/.test(v) ? v.split('-').reverse().join('/') : v;
    const out = (k, v) => $$(`[data-out="${k}"]`).forEach(o => { const val = (v || '').trim(); o.textContent = val ? fd(val) : o.dataset.ph; o.classList.toggle('filled', !!val); });
    $$('[data-bind]', form).forEach(inp => { const k = inp.dataset.bind; if (saved[k]) inp.value = saved[k]; out(k, inp.value);
      inp.addEventListener('input', () => { out(k, inp.value); saved[k] = inp.value; try { localStorage.setItem(KEY, JSON.stringify(saved)); } catch (e) { /* ignore */ } }); });
    $('#printContract').addEventListener('click', () => print());
    $('#resetContract').addEventListener('click', () => { form.reset(); saved = { sign_date: today }; try { localStorage.removeItem(KEY); } catch (e) { /* ignore */ } $$('[data-bind]', form).forEach(i => { out(i.dataset.bind, i.value); }); });
  }

  /* ---------- 10. Dépôt d'œuvres : 5 fichiers max, vidéos ≤ 10 Mo, aperçus ---------- */
  function dropzones() {
    $$('[data-dropzone]').forEach(zone => {
      const input = $('input[type=file]', zone), list = $('[data-dz-list]', zone), max = +zone.dataset.max || 5; let files = [];
      const err = m => X().toast(m, 'error');
      function sync() { const dt = new DataTransfer(); files.forEach(f => dt.items.add(f)); input.files = dt.files; render(); }
      function render() {
        list.innerHTML = '';
        files.forEach((f, i) => {
          const it = document.createElement('div'); it.className = 'dz-item'; const isV = f.type.startsWith('video/'); const url = URL.createObjectURL(f);
          const m = document.createElement(isV ? 'video' : 'img'); m.src = url; if (isV) { m.muted = true; m.preload = 'metadata'; m.playsInline = true; } else { m.alt = ''; }
          const tag = document.createElement('span'); tag.textContent = (isV ? '🎬 ' : '🖼️ ') + (f.size / 1048576).toFixed(1) + ' Mo';
          const x = document.createElement('button'); x.type = 'button'; x.textContent = '×'; x.setAttribute('aria-label', I.remove || 'Remove'); x.addEventListener('click', e => { e.preventDefault(); files.splice(i, 1); sync(); });
          it.append(m, tag, x); list.append(it); it.animate([{ transform: 'scale(.6)', opacity: 0 }, { transform: 'scale(1)', opacity: 1 }], { duration: 280, easing: 'cubic-bezier(.2,.9,.3,1.4)' });
        });
        zone.classList.toggle('has', files.length > 0);
      }
      function add(newFiles) {
        for (const f of newFiles) {
          const ok = /^(image\/(jpeg|png|webp)|video\/(mp4|webm))$/.test(f.type);
          if (!ok) { err(I.file_type || 'Format'); continue; }
          if (f.type.startsWith('video/') && f.size > 10 * 1048576) { err(I.video_big || '10 MB'); continue; }
          if (f.type.startsWith('image/') && f.size > 8 * 1048576) { err(I.img_big || '8 MB'); continue; }
          if (files.length >= max) { err(I.files_max || 'Max 5'); break; }
          files.push(f);
        }
        sync();
      }
      input.addEventListener('change', () => { const picked = [...input.files]; files = files.filter(f => !picked.includes(f)); add(picked); });
      input.addEventListener('click', () => { /* le choix ajoute aux fichiers existants */ });
      ['dragenter', 'dragover'].forEach(ev => zone.addEventListener(ev, e => { e.preventDefault(); zone.classList.add('over'); }));
      ['dragleave', 'drop'].forEach(ev => zone.addEventListener(ev, e => { e.preventDefault(); zone.classList.remove('over'); }));
      zone.addEventListener('drop', e => add([...e.dataTransfer.files]));
      const form = zone.closest('form');
      if (form) form.addEventListener('submit', e => { if (!zone.closest('[hidden]') && !files.length && input.required) { e.preventDefault(); err(I.files_max || ''); } });
      const reg = $('#regForm'); if (reg) { const sync2 = () => { const pro = ($('input[name=role]:checked', reg) || {}).value === 'pro'; input.required = pro; }; $$('input[name=role]', reg).forEach(r => r.addEventListener('change', sync2)); sync2(); }
    });
  }

  /* ---------- 12. Téléphone : indicatif du pays obligatoire ---------- */
  function phoneGuard() {
    $$('[data-phone-guard]').forEach(inp => {
      const form = inp.closest('form'), dialEl = $('b[data-dial]', form), err = $('[data-phone-err]', inp.closest('label') || form);
      const dial = () => (dialEl ? dialEl.textContent.replace(/\D/g, '') : '');
      const check = () => {
        const v = inp.value.trim(), d = dial(); let msg = '';
        if (!d) msg = I.pickCity || '';
        else if (/^(\+|00)/.test(v) && !v.replace(/^(\+|00)/, '').replace(/\D/g, '').startsWith(d)) msg = (I.phone_dial || '').replace('{dial}', '+' + d);
        if (err) { err.textContent = msg; err.hidden = !msg; } inp.setCustomValidity(msg); return !msg;
      };
      inp.addEventListener('input', check);
      inp.addEventListener('blur', () => { const d = dial(), digits = inp.value.replace(/\D/g, ''); if (d && check() && /^(\+|00)/.test(inp.value.trim()) && digits.replace(/^00/, '').startsWith(d)) inp.value = digits.replace(/^00/, '').slice(d.length); });
      if (form) { form.addEventListener('submit', e => { if (!check()) { e.preventDefault(); inp.focus(); } }); $$('select[data-country]', form).forEach(s => s.addEventListener('change', () => setTimeout(check, 0))); }
    });
  }

  /* ---------- 13. Clause de non-responsabilité : « Oui » obligatoire pour finaliser ---------- */
  function clause() {
    const box = $('#clauseBox'); if (!box) return; const form = box.closest('form'), btn = $('#regSubmit'), warn = $('[data-clause-no]', box);
    const upd = () => { const v = ($('input[name=disclaimer]:checked', box) || {}).value; if (warn) warn.hidden = v !== 'no'; if (btn) btn.disabled = v !== 'yes'; box.classList.toggle('is-yes', v === 'yes'); };
    $$('input[name=disclaimer]', box).forEach(r => r.addEventListener('change', upd)); upd();
    if (form) form.addEventListener('submit', e => { if (!$('input[name=disclaimer][value=yes]:checked', box)) { e.preventDefault(); box.scrollIntoView({ behavior: 'smooth', block: 'center' }); box.classList.remove('shake'); void box.offsetWidth; box.classList.add('shake'); } });
  }

  /* ---------- 14. Sélecteur de curseur ---------- */
  function cursorPicker() {
    const wrap = $('#curPick'); if (!wrap || !fine || reduce || !window.EKX || !window.EKX.cursor) return;
    wrap.hidden = false; const btn = $('#curPickBtn'), panel = $('#curPickPanel'), cur = window.EKX.cursor.get();
    $$('input[name=curstyle]', wrap).forEach(r => { r.checked = r.value === window.EKX.cursor.get(); r.addEventListener('change', () => { window.EKX.cursor.set(r.value); const b = r.closest('label').getBoundingClientRect(); X().burst(b.left + 40, b.top + 24, 10); }); });
    const snd = $('#curSound', wrap), S = window.EKSound;
    if (snd && S && S.cursorEnabled) { snd.checked = S.cursorEnabled(); snd.addEventListener('change', () => { S.setCursorEnabled(snd.checked); if (snd.checked) S.cursorSound('pop'); }); } else if (snd) { snd.closest('label').hidden = true; }
    const toggle = open => { panel.hidden = !open; btn.setAttribute('aria-expanded', String(open)); wrap.classList.toggle('open', open); };
    btn.addEventListener('click', e => { e.stopPropagation(); toggle(panel.hidden); });
    document.addEventListener('click', e => { if (!wrap.contains(e.target)) toggle(false); });
    document.addEventListener('keydown', e => { if (e.key === 'Escape') toggle(false); });
    if (cur === 'comet' && !sessionStorage.getItem('ek_cur_nudge')) { try { sessionStorage.setItem('ek_cur_nudge', '1'); } catch (e) { /* ignore */ } setTimeout(() => wrap.classList.add('nudge'), 4000); setTimeout(() => wrap.classList.remove('nudge'), 9000); }
  }

  /* ---------- 15. Assistant automatique ---------- */
  function chatbot() {
    const bot = $('#bot'); if (!bot) return; const fab = $('#botFab'), panel = $('#botPanel'), log = $('#botLog'), chips = $('#botChips'), form = $('#botForm'), input = $('#botInput'), dot = $('#botDot');
    const KEY = 'ek_bot_v1'; let hist = []; try { hist = JSON.parse(sessionStorage.getItem(KEY) || '[]'); } catch (e) { hist = []; }
    const save = () => { try { sessionStorage.setItem(KEY, JSON.stringify(hist.slice(-40))); } catch (e) { /* ignore */ } };
    const down = () => { log.scrollTop = log.scrollHeight; };
    function bubble(role, text, data) {
      const d = document.createElement('div'); d.className = 'bmsg ' + role; const p = document.createElement('p'); p.textContent = text; d.append(p);
      if (data && data.pros && data.pros.length) { const l = document.createElement('div'); l.className = 'bpros'; data.pros.forEach(x => { const a = document.createElement('a'); a.href = x.url; const b = document.createElement('b'); b.textContent = x.name; const sp = document.createElement('span'); sp.textContent = `${x.city} · ${'★'.repeat(x.stars) || '☆'}${x.rating ? ' ' + x.rating.toFixed(1) : ''}`; a.append(b, sp); l.append(a); }); d.append(l); }
      if (data && data.link) { const a = document.createElement('a'); a.className = 'blink'; a.href = data.link.url; a.textContent = data.link.label + ' →'; d.append(a); }
      if (data && data.action === 'install') { const b = document.createElement('button'); b.type = 'button'; b.className = 'blink'; b.textContent = '📲 →'; b.addEventListener('click', () => { const t = $('[data-install]'); if (t) t.click(); }); d.append(b); }
      log.append(d); down(); return d;
    }
    function showChips(list) { chips.innerHTML = ''; (list || []).forEach(label => { const b = document.createElement('button'); b.type = 'button'; b.textContent = label; b.addEventListener('click', () => ask(label)); chips.append(b); }); }
    function typing() { const d = document.createElement('div'); d.className = 'bmsg bot typing'; d.innerHTML = '<i></i><i></i><i></i>'; log.append(d); down(); return d; }
    async function reply(q) {
      const h = q ? JSON.stringify(hist.slice(0, -1).slice(-6).map(m => ({ r: m.role, t: String(m.text || '').slice(0, 240) }))) : '';
      const t = typing(); const [r] = await Promise.all([X().api(EK.base + 'api/assistant' + (q ? '?q=' + encodeURIComponent(q) + '&h=' + encodeURIComponent(h) : '')), new Promise(res => setTimeout(res, 450))]); t.remove();
      const d = r && r.data && r.data.reply ? r.data : { reply: I.bot_err || 'Error', chips: [] };
      bubble('bot', d.reply, d); hist.push({ role: 'bot', text: d.reply, data: { pros: d.pros, link: d.link, action: d.action }, chips: d.chips }); save(); showChips(d.chips);
    }
    function ask(q) { q = q.trim(); if (!q) return; bubble('me', q); hist.push({ role: 'me', text: q }); save(); chips.innerHTML = ''; input.value = ''; reply(q); }
    function open() {
      panel.hidden = false; fab.setAttribute('aria-expanded', 'true'); bot.classList.add('open'); if (dot) dot.hidden = true;
      if (!log.children.length) { if (hist.length) { hist.forEach(m => bubble(m.role, m.text, m.data)); const last = [...hist].reverse().find(m => m.chips); showChips(last && last.chips); } else reply(''); }
      setTimeout(() => input.focus(), 200); down();
    }
    const close = () => { panel.hidden = true; fab.setAttribute('aria-expanded', 'false'); bot.classList.remove('open'); };
    fab.addEventListener('click', () => (panel.hidden ? open() : close())); $('#botClose').addEventListener('click', close);
    document.addEventListener('keydown', e => { if (e.key === 'Escape' && !panel.hidden) close(); });
    form.addEventListener('submit', e => { e.preventDefault(); ask(input.value); });
    setTimeout(() => { if (panel.hidden) bot.classList.add('tip'); }, 6000); setTimeout(() => bot.classList.remove('tip'), 14000);
  }

  /* ---------- 16. Métier absent de la liste ---------- */
  function otherProfession() {
    $$('select').forEach(sel => {
      if (!$('option[value=other]', sel)) return; const form = sel.closest('form'), box = $('[data-other-box]', form); if (!box) return;
      const name = $('input[name=custom_profession]', box), cat = $('select[name=custom_category]', box);
      const nb = $('[data-newcat-box]', box), nin = nb ? $('input', nb) : null;
      const upd = () => { const on = sel.value === 'other'; box.hidden = !on; if (name) { name.disabled = !on; name.required = on; } if (cat) { cat.disabled = !on; cat.required = on; } if (on && name) setTimeout(() => name.focus(), 50);
        const nc = on && cat && cat.value === 'none'; if (nb) nb.hidden = !nc; if (nin) { nin.disabled = !nc; nin.required = nc; } };
      sel.addEventListener('change', upd); if (cat) cat.addEventListener('change', () => { upd(); const x = nin && !nin.disabled ? nin : null; if (x) setTimeout(() => x.focus(), 50); }); upd();
      const reg = $('#regForm'); if (reg) $$('input[name=role]', reg).forEach(r => r.addEventListener('change', () => setTimeout(upd, 0)));
    });
  }

  /* ---------- 17. Modes de paiement : mise en avant selon le pays du compte Mobile Money ---------- */
  function payMethods() {
    const box = $('#pmPick'); if (!box) return; const sel = $('select[data-paycountry]'); if (!sel) return;
    /* Aucun mode n'est jamais masqué : les modes hors du pays du compte sont seulement estompés, les opérateurs du pays sont ouverts en premier. */
    const upd = () => {
      const o = sel.selectedOptions[0], iso = o ? (o.dataset.iso || '') : '';
      $$('.pm-card:not(.pm-op)', box).forEach(c => {
        const list = (c.dataset.countries || '').split(',').filter(Boolean), ok = !list.length || list.includes(iso);
        c.classList.toggle('dim', !ok);
        const r = $('.pm-reco', c); if (r) r.hidden = !(list.length && list.includes(iso));
      });
      $$('[data-opgrp]', box).forEach(g => {
        const mine = g.dataset.iso === iso; g.classList.toggle('mine', mine); g.classList.toggle('dim', !mine);
        const r = $('.pm-reco', g); if (r) r.hidden = !mine; if (mine) g.open = true;
      });
      if (!$('input[name=pay_method]:checked', box)) { const first = $('.pm-card input', box); if (first) first.checked = true; }
    };
    sel.addEventListener('change', upd); upd();
  }

  /* ---------- 11. Newsletter (AJAX), envoi par lots côté admin, boutons occupés ---------- */
  function newsletter() {
    $$('[data-newsletter]').forEach(form => form.addEventListener('submit', async e => {
      e.preventDefault(); const btn = $('button[type=submit]', form), email = $('input[type=email]', form);
      if (!email.value.trim() || !email.checkValidity()) { email.focus(); email.classList.add('shake'); setTimeout(() => email.classList.remove('shake'), 500); return; }
      btn.disabled = true; const r = await X().api(EK.base + 'newsletter', { method: 'POST', body: new FormData(form) }); btn.disabled = false;
      const msg = (r.data && r.data.message) || I.error || 'Error';
      if (r.ok && r.data && r.data.ok) { const b = btn.getBoundingClientRect(); X().burst(b.left + b.width / 2, b.top, 16); X().toast('✉️ ' + msg, 'success'); form.reset(); } else X().toast(msg, 'error');
    }));
  }
  function adminSend() {
    const box = $('#nlRun'); if (!box) return; const id = box.dataset.id, bar = $('#nlBar'), txt = $('#nlTxt');
    (async function loop() {
      const r = await X().api(EK.base + 'admin/newsletter/' + id + '/send', { method: 'POST' });
      if (!r.ok || !r.data) { txt.textContent = I.error || 'Error'; return; }
      const d = r.data, pct = d.total ? Math.min(100, Math.round((d.sent + d.failed) / d.total * 100)) : 100;
      bar.style.width = pct + '%'; txt.textContent = `${d.sent + d.failed}/${d.total} — ✔ ${d.sent} · ✘ ${d.failed}`;
      if (d.done) { txt.textContent += ' · ' + (I.done || 'OK'); const b = bar.getBoundingClientRect(); X().burst(b.left + b.width / 2, b.top, 20); } else loop();
    })();
  }
  function busyButtons() {
    $$('form').forEach(f => f.addEventListener('submit', () => { const b = $('button[data-busy]', f); if (b) setTimeout(() => { b.disabled = true; b.textContent = '⏳ ' + b.dataset.busy; }, 0); }));
  }

  document.addEventListener('DOMContentLoaded', async () => {
    otherProfession(); payMethods(); newsletter(); adminSend(); busyButtons(); phoneGuard(); clause(); cursorPicker(); chatbot();
    scrollFx(); typer(); doodles(); fxLayer(); charts(); simulator(); contract(); dropzones();
    await splash(); consent();
  });
  /* ---------- Contact : puces de message rapide ---------- */
  (() => {
    const f = $('#contactForm'); if (!f) return; const ta = $('textarea[name=message]', f);
    $$('[data-fill]', f).forEach(b => b.addEventListener('click', () => { const t = b.dataset.fill; ta.value = ta.value.trim() ? ta.value.trim() + ' ' + t : t; ta.focus(); }));
  })();
  /* ---------- Mots de passe : bouton « œil » pour afficher / masquer la saisie ---------- */
  (() => {
    const L = { fr: ['Afficher le mot de passe', 'Masquer le mot de passe'], en: ['Show password', 'Hide password'], pt: ['Mostrar palavra-passe', 'Ocultar palavra-passe'], es: ['Mostrar contraseña', 'Ocultar contraseña'], ar: ['إظهار كلمة المرور', 'إخفاء كلمة المرور'], mg: ['Asehoy ny tenimiafina', 'Afeno ny tenimiafina'] };
    const lab = L[(document.documentElement.lang || 'fr').slice(0, 2)] || L.fr;
    const svg = p => '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>' + p + '</svg>';
    const eye = svg(''), off = svg('<path d="M4 4l16 16"/>');
    $$('input[type=password]').forEach(inp => {
      const w = document.createElement('span'); w.className = 'pw-wrap'; inp.parentNode.insertBefore(w, inp); w.append(inp);
      const b = document.createElement('button'); b.type = 'button'; b.className = 'pw-eye'; b.innerHTML = eye; b.setAttribute('aria-label', lab[0]); b.setAttribute('aria-pressed', 'false'); w.append(b);
      b.addEventListener('click', e => {
        e.preventDefault(); const show = inp.type === 'password';
        inp.type = show ? 'text' : 'password'; b.innerHTML = show ? off : eye; b.setAttribute('aria-label', lab[show ? 1 : 0]); b.setAttribute('aria-pressed', String(show));
        inp.focus({ preventScroll: true });
      });
    });
  })();
  /* ---------- Thème clair / sombre (choix mémorisé dans le navigateur) ---------- */
  (() => {
    const root = document.documentElement, meta = $('meta[name=theme-color]');
    const sync = () => {
      const dark = root.getAttribute('data-theme') === 'dark';
      if (meta) meta.setAttribute('content', dark ? '#0E1626' : '#0B54BA');
      $$('[data-theme-toggle]').forEach(b => { const l = dark ? b.dataset.light : b.dataset.dark; b.setAttribute('aria-pressed', String(dark)); b.setAttribute('aria-label', l); b.title = l; });
    };
    $$('[data-theme-toggle]').forEach(b => b.addEventListener('click', () => {
      const next = root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
      root.setAttribute('data-theme', next);
      try { localStorage.setItem('ek-theme', next); } catch (e) { /* navigation privée : choix valable pour la page seulement */ }
      sync();
    }));
    sync();
  })();
})();
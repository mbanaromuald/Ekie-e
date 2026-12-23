/* Ekié-e — sons de notification (synthétisés avec WebAudio : aucun fichier audio, aucun téléchargement).
   Sons : success (opération réussie), error (échec), info, notify (nouvelle notification reçue), alert (sécurité). */
(() => {
  'use strict';
  const KEY = 'ek_sound';
  const AC = window.AudioContext || window.webkitAudioContext;
  let ctx = null, enabled = true, pending = null;
  try { enabled = localStorage.getItem(KEY) !== 'off'; } catch (e) { /* stockage indisponible : sons activés */ }

  function ensure() {
    if (!AC) return null;
    if (!ctx) { try { ctx = new AC(); } catch (e) { return null; } }
    return ctx;
  }
  function tone(c, t0, freq, dur, o = {}) {
    const osc = c.createOscillator(), g = c.createGain(), peak = o.gain || 0.18;
    osc.type = o.type || 'sine'; osc.frequency.setValueAtTime(freq, t0);
    g.gain.setValueAtTime(0.0001, t0); g.gain.exponentialRampToValueAtTime(peak, t0 + 0.012); g.gain.exponentialRampToValueAtTime(0.0001, t0 + dur);
    osc.connect(g); g.connect(c.destination); osc.start(t0); osc.stop(t0 + dur + 0.03);
  }
  const SOUNDS = {
    success: c => { const t = c.currentTime; tone(c, t, 523.25, .16); tone(c, t + .11, 659.25, .16); tone(c, t + .22, 783.99, .32, { gain: .2 }); },
    error: c => { const t = c.currentTime; tone(c, t, 233.08, .2, { type: 'square', gain: .08 }); tone(c, t + .19, 174.61, .34, { type: 'square', gain: .08 }); },
    info: c => { const t = c.currentTime; tone(c, t, 659.25, .16, { gain: .14 }); },
    notify: c => { const t = c.currentTime; tone(c, t, 880, .5, { gain: .2 }); tone(c, t, 1318.5, .35, { gain: .07 }); tone(c, t + .2, 1174.66, .55, { gain: .17 }); },
    alert: c => { const t = c.currentTime; [0, .2, .4].forEach(d => tone(c, t + d, 740, .14, { type: 'triangle', gain: .2 })); }
  };

  function play(name) {
    if (!SOUNDS[name]) return;
    // Le téléphone vibre à chaque notification, même si le son du site est coupé
    try { if (navigator.vibrate && (name === 'notify' || name === 'alert')) navigator.vibrate(name === 'alert' ? [250, 100, 250, 100, 250] : [200, 100, 200]); } catch (e) { /* ignore */ }
    if (!enabled) return;
    const c = ensure(); if (!c) return;
    const go = () => { if (c.state === 'running') { SOUNDS[name](c); pending = null; } else pending = { name, at: Date.now() }; };
    if (c.state === 'running') go(); else c.resume().then(go, () => { pending = { name, at: Date.now() }; });
  }

  // Les navigateurs n'autorisent le son qu'après un geste de l'utilisateur : on « débloque » au premier clic / toucher / touche,
  // et on rejoue alors le son resté en attente (s'il date de moins de 30 s).
  function unlock() {
    const c = ensure(); if (!c) return;
    const done = () => {
      if (c.state !== 'running') return;
      ['pointerdown', 'touchstart', 'keydown'].forEach(ev => removeEventListener(ev, unlock, true));
      if (pending && Date.now() - pending.at < 30000) { const n = pending.name; pending = null; play(n); }
    };
    if (c.state === 'running') done(); else c.resume().then(done, () => {});
  }
  ['pointerdown', 'touchstart', 'keydown'].forEach(ev => addEventListener(ev, unlock, true));

  function paint() {
    document.querySelectorAll('[data-sound-toggle]').forEach(b => {
      b.setAttribute('aria-pressed', String(enabled));
      const ico = b.querySelector('[data-sound-ico]'), lab = b.querySelector('[data-sound-label]');
      if (ico) ico.textContent = enabled ? '🔔' : '🔕';
      if (lab) lab.textContent = (enabled ? b.dataset.on : b.dataset.off) || '';
    });
  }
  function setEnabled(v) {
    enabled = !!v; try { localStorage.setItem(KEY, enabled ? 'on' : 'off'); } catch (e) { /* ignore */ }
    paint(); if (enabled) play('info');
  }
  document.addEventListener('click', e => { const b = e.target.closest('[data-sound-toggle]'); if (b) { e.preventDefault(); setEnabled(!enabled); } });
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', paint); else paint();

  // Sons du curseur « Comète » : très doux, joués seulement si le son est déjà débloqué (jamais mis en attente),
  // avec un interrupteur séparé (ek_cursor_sound) en plus de l'interrupteur général.
  const CKEY = 'ek_cursor_sound';
  let cursorOn = true;
  try { cursorOn = localStorage.getItem(CKEY) !== 'off'; } catch (e) { /* stockage indisponible : activé */ }
  const CURSOR = {
    glide: (c, f, v) => { const t = c.currentTime; tone(c, t, f, .42, { gain: .025 + .035 * v }); tone(c, t, f * 2, .22, { gain: .008 + .01 * v, type: 'triangle' }); },
    tick: c => { tone(c, c.currentTime, 1567.98, .07, { gain: .03, type: 'triangle' }); },
    pop: c => { const t = c.currentTime; tone(c, t, 392, .12, { gain: .07 }); tone(c, t + .04, 784, .16, { gain: .05 }); }
  };
  function cursorSound(name, f, v) {
    if (!enabled || !cursorOn || !CURSOR[name] || !ctx || ctx.state !== 'running') return;
    try { CURSOR[name](ctx, f, v); } catch (e) { /* ignore */ }
  }
  function setCursorEnabled(v) { cursorOn = !!v; try { localStorage.setItem(CKEY, cursorOn ? 'on' : 'off'); } catch (e) { /* ignore */ } }

  window.EKSound = { play, isEnabled: () => enabled, setEnabled, cursorSound, cursorEnabled: () => cursorOn, setCursorEnabled };
})();

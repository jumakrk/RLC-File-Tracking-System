/* In-app scanner: camera (html5-qrcode) plus keyboard-wedge barcode guns. */
(function () {
  'use strict';
  const { post, toast, esc, BASE } = window.RLC;
  const vf = document.getElementById('viewfinder');
  const log = document.querySelector('[data-scan-log]');
  const countEl = document.querySelector('[data-scan-count]');
  const manual = document.querySelector('[data-manual-scan]');
  let mode = 'take', count = 0, busy = false, lastCode = '', lastAt = 0, scanner = null;

  document.querySelectorAll('[data-scan-mode] button').forEach((b) => b.addEventListener('click', () => {
    document.querySelectorAll('[data-scan-mode] button').forEach((x) => x.classList.toggle('is-on', x === b));
    mode = b.dataset.mode;
  }));

  function beep(ok) {
    try {
      const ctx = new (window.AudioContext || window.webkitAudioContext)();
      const o = ctx.createOscillator(), g = ctx.createGain();
      o.frequency.value = ok ? 880 : 220; o.connect(g); g.connect(ctx.destination);
      g.gain.setValueAtTime(0.15, ctx.currentTime); g.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.18);
      o.start(); o.stop(ctx.currentTime + 0.2);
    } catch (e) {}
    if (navigator.vibrate) navigator.vibrate(ok ? 60 : [60, 60, 60]);
  }

  function flash(ok) {
    vf.classList.remove('flash', 'flash-bad');
    void vf.offsetWidth;
    vf.classList.add(ok ? 'flash' : 'flash-bad');
  }

  async function handle(code) {
    code = (code || '').trim();
    if (!code || busy) return;
    const now = Date.now();
    if (code === lastCode && now - lastAt < 4000) return; // same label still in view
    lastCode = code; lastAt = now; busy = true;
    try {
      const r = await post(BASE + '/api/scan', { code, mode });
      const ok = r.ok && ['taken', 'returned', 'already', 'lookup', 'noop', 'found'].includes(r.state);
      beep(ok); flash(ok);
      add(r, ok);
      if (!r.ok) toast(r.error || r.message || 'Scan failed.', { bad: true });
    } catch (e) {
      toast('Could not reach the server. Check the connection.', { bad: true });
    } finally {
      busy = false;
    }
  }

  function add(r, ok) {
    const empty = log.querySelector('[data-empty]');
    if (empty) empty.remove();
    count++;
    countEl.textContent = count + (count === 1 ? ' scan' : ' scans');
    const tone = !ok ? 'bad' : (r.state === 'taken' || r.state === 'returned' || r.state === 'found') ? 'ok' : 'info';
    const li = document.createElement('li');
    li.className = 'scan-entry ' + tone;
    const w = r.where || {};
    li.innerHTML = `<span class="se-icon">${tone === 'bad' ? '!' : '✓'}</span>
      <div>
        <div class="row">${r.file ? `<a class="file-no" href="${esc(r.file.url)}">${esc(r.file.label)}</a>` : '<strong>Unknown label</strong>'}<small class="muted">${new Date().toLocaleTimeString('en-GB', { hour: '2-digit', minute: '2-digit' })}</small></div>
        <p>${esc(r.message || r.error || '')}</p>
        ${r.file ? `<small class="muted">${esc(r.file.title || '')}${w.text ? ' · now: ' + esc(w.text) : ''}</small>` : ''}
      </div>`;
    log.prepend(li);
  }

  // Camera
  const startBtn = document.querySelector('[data-start-camera]');
  if (startBtn) startBtn.addEventListener('click', async () => {
    if (!window.Html5Qrcode) return toast('Scanner library did not load. Check your connection.', { bad: true });
    document.querySelector('[data-vf-idle]').hidden = true;
    scanner = new Html5Qrcode('reader', { verbose: false });
    try {
      await scanner.start({ facingMode: 'environment' }, { fps: 12, qrbox: (w, h) => { const s = Math.floor(Math.min(w, h) * 0.7); return { width: s, height: s }; } }, handle, () => {});
    } catch (e) {
      document.querySelector('[data-vf-idle]').hidden = false;
      toast('Camera unavailable. Allow camera access, or use the box below.', { bad: true });
    }
  });
  document.addEventListener('visibilitychange', () => { if (document.hidden && scanner && scanner.isScanning) scanner.pause(true); else if (scanner && scanner.getState && scanner.getState() === 3) scanner.resume(); });

  // USB / Bluetooth scanners type the URL and press Enter
  manual.addEventListener('submit', (e) => {
    e.preventDefault();
    const i = manual.querySelector('input');
    lastCode = '';
    handle(i.value);
    i.value = '';
    i.focus();
  });
})();

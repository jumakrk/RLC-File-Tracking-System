/* RLC File Tracker: UI behaviour. No framework, no build step. */
(function () {
  'use strict';
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));
  const meta = (n) => (document.querySelector(`meta[name="${n}"]`) || {}).content || '';
  const BASE = meta('base').replace(/\/$/, '');
  const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const ICON = {
    check: '<svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>',
    alert: '<svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 8v4M12 16h.01"/></svg>',
    pin: '<svg class="ic ic-xs" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0"/><circle cx="12" cy="10" r="3"/></svg>',
    user: '<svg class="ic ic-xs" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>',
  };

  /* ---------- HTTP (errors come back as { ok: false, error } and are shown as toasts) ---------- */
  const STATUS_MESSAGES = {
    403: 'Your role does not allow this. Ask the Super Admin if you need it.',
    404: 'That record no longer exists.',
    419: 'Your session expired. Reload the page and try again.',
    429: 'Too many attempts. Wait a moment and try again.',
    500: 'Something went wrong on the server. It has been logged.',
  };
  async function request(url, init) {
    let res;
    try {
      res = await fetch(url, Object.assign({ headers: { Accept: 'application/json', 'X-Requested-With': 'fetch' }, credentials: 'same-origin' }, init));
    } catch (e) {
      return { ok: false, error: 'Could not reach the File Tracker. Check your connection and try again.' };
    }
    if (res.status === 401) { location.href = BASE + '/login'; return { ok: false, error: 'Please sign in again.' }; }
    const json = await res.json().catch(() => null);
    if (json) return json;
    return { ok: false, error: STATUS_MESSAGES[res.status] || ('Unexpected response from the server (' + res.status + ').') };
  }
  function post(url, data = {}) {
    const body = new URLSearchParams(data);
    body.set('_csrf', meta('csrf'));
    return request(url, { method: 'POST', body });
  }
  function getJSON(url) { return request(url, {}); }

  /* ---------- Toasts ---------- */
  const TOAST_ICON = {
    success: ICON.check,
    error: ICON.alert,
    warning: ICON.alert,
    info: '<svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 16v-4M12 8h.01"/></svg>',
  };
  function toast(msg, opts = {}) {
    const type = opts.type || (opts.bad ? 'error' : 'success');
    let host = $('#toasts');
    if (!host) { host = document.createElement('div'); host.id = 'toasts'; host.className = 'toasts'; document.body.appendChild(host); }
    while (host.children.length >= 4) host.firstElementChild.remove();
    const el = document.createElement('div');
    el.className = 'toast toast-' + type;
    el.setAttribute('role', type === 'error' ? 'alert' : 'status');
    el.innerHTML = `<span class="toast-icon">${TOAST_ICON[type] || TOAST_ICON.info}</span><div class="toast-msg">${esc(msg)}</div>`
      + (opts.action ? `<button class="toast-action">${esc(opts.action.label)}</button>` : '')
      + '<button class="toast-close" aria-label="Dismiss">&times;</button>';
    const dismiss = () => { if (el.classList.contains('is-leaving')) return; el.classList.add('is-leaving'); setTimeout(() => el.remove(), 300); };
    if (opts.action) el.querySelector('.toast-action').onclick = () => { opts.action.run(); dismiss(); };
    el.querySelector('.toast-close').onclick = dismiss;
    host.appendChild(el);
    // Errors stay longer; hovering pauses the countdown so long messages can be read.
    let left = opts.ms || (type === 'error' ? 8000 : type === 'warning' ? 6500 : 4500), started = Date.now(), timer = setTimeout(dismiss, left);
    el.addEventListener('mouseenter', () => { clearTimeout(timer); left -= Date.now() - started; });
    el.addEventListener('mouseleave', () => { started = Date.now(); timer = setTimeout(dismiss, Math.max(1500, left)); });
    return el;
  }

  /* ---------- Confirmation modal (replaces the browser's confirm()) ---------- */
  let confirmEl;
  function confirmDialog({ message, title = 'Please confirm', ok = 'Confirm', cancel = 'Cancel', danger = false }) {
    if (!confirmEl) {
      confirmEl = document.createElement('dialog');
      confirmEl.className = 'dialog confirm-dialog';
      confirmEl.innerHTML = '<form method="dialog" class="stack"><div class="cd-head"><span class="cd-icon"></span><h2 class="cd-title"></h2></div><p class="cd-msg muted"></p>'
        + '<div class="btn-row end"><button value="cancel" class="btn btn-ghost cd-cancel"></button><button value="ok" class="btn cd-ok"></button></div></form>';
      document.body.appendChild(confirmEl);
      confirmEl.addEventListener('click', (e) => { if (e.target === confirmEl) confirmEl.close('cancel'); });
    }
    const d = confirmEl;
    d.classList.toggle('is-danger', !!danger);
    $('.cd-icon', d).innerHTML = danger ? TOAST_ICON.warning : TOAST_ICON.info;
    $('.cd-title', d).textContent = title;
    $('.cd-msg', d).textContent = message;
    $('.cd-cancel', d).textContent = cancel;
    const okBtn = $('.cd-ok', d);
    okBtn.textContent = ok;
    okBtn.className = 'btn cd-ok ' + (danger ? 'btn-danger-solid' : 'btn-primary');
    d.returnValue = 'cancel';
    return new Promise((resolve) => {
      d.addEventListener('close', () => resolve(d.returnValue === 'ok'), { once: true });
      d.showModal();
      (danger ? $('.cd-cancel', d) : okBtn).focus();
    });
  }
  const confirmFrom = (el) => confirmDialog({
    message: el.dataset.confirm,
    title: el.dataset.confirmTitle || 'Please confirm',
    ok: el.dataset.confirmOk || 'Confirm',
    cancel: el.dataset.confirmCancel || 'Cancel',
    danger: 'confirmDanger' in el.dataset,
  });

  window.RLC = { post, getJSON, toast, confirm: confirmDialog, esc, BASE };

  /* ---------- Server messages (flash) arrive as toasts ---------- */
  try {
    const f = $('#flash-data');
    if (f) JSON.parse(f.textContent || '[]').forEach((m, i) => setTimeout(() => toast(m.msg, { type: m.type }), 150 + i * 120));
  } catch (e) {}

  /* ---------- Anything unexpected in the browser ---------- */
  window.addEventListener('unhandledrejection', () => toast('Something went wrong. Please try again.', { type: 'error' }));

  /* ---------- Theme ---------- */
  function currentTheme() {
    const t = document.documentElement.getAttribute('data-theme');
    if (t) return t;
    return matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
  }
  const reduceMotion = matchMedia('(prefers-reduced-motion: reduce)').matches;
  $$('[data-theme-toggle]').forEach((b) => b.addEventListener('click', () => {
    const next = currentTheme() === 'dark' ? 'light' : 'dark';
    const apply = () => {
      document.documentElement.setAttribute('data-theme', next);
      document.querySelectorAll('meta[name="theme-color"]').forEach((m) => (m.content = next === 'dark' ? '#0D1D1F' : '#F3F5F8'));
    };
    try { localStorage.setItem('rlcft-theme', next); } catch (e) {}
    if (meta('csrf')) post(BASE + '/profile/theme', { theme: next });
    // Gentle cross-fade into the new theme, where the browser supports view transitions.
    if (!document.startViewTransition || reduceMotion) return apply();
    const root = document.documentElement;
    root.classList.add('theme-vt');
    document.startViewTransition(apply).finished.finally(() => root.classList.remove('theme-vt'));
  }));

  /* ---------- Button ripple ---------- */
  if (!reduceMotion) document.addEventListener('pointerdown', (e) => {
    const b = e.target.closest('.btn');
    if (!b || b.disabled) return;
    const r = b.getBoundingClientRect(), s = Math.max(r.width, r.height);
    const dot = document.createElement('span');
    dot.className = 'ripple';
    dot.style.cssText = `width:${s}px;height:${s}px;left:${e.clientX - r.left - s / 2}px;top:${e.clientY - r.top - s / 2}px`;
    b.appendChild(dot);
    setTimeout(() => dot.remove(), 650);
  });

  /* ---------- Sidebar (mobile) ---------- */
  $$('[data-open-sidebar]').forEach((b) => b.addEventListener('click', () => document.body.classList.add('nav-open')));
  $$('[data-close-sidebar]').forEach((b) => b.addEventListener('click', () => document.body.classList.remove('nav-open')));

  /* ---------- Dropdowns ---------- */
  document.addEventListener('click', (e) => {
    const trigger = e.target.closest('[data-dropdown]');
    $$('.dropdown.is-open').forEach((d) => { if (!trigger || d !== trigger.closest('.dropdown')) { if (!d.contains(e.target) || trigger) d.classList.remove('is-open'); } });
    if (trigger) {
      const dd = trigger.closest('.dropdown');
      dd.classList.toggle('is-open');
      if (dd.matches('[data-notifications]') && dd.classList.contains('is-open')) loadNotifications(true);
    }
  });

  /* ---------- Notifications ---------- */
  const notifBox = $('[data-notifications]');
  let lastUnread = null;
  async function loadNotifications(render) {
    if (!notifBox) return;
    try {
      const d = await getJSON(BASE + '/api/notifications');
      if (!d.ok) return;
      const dot = $('.dot', notifBox);
      dot.hidden = !d.unread;
      if (lastUnread !== null && d.unread > lastUnread && d.items[0]) {
        toast(d.items[0].title);
        const bell = $('[data-dropdown]', notifBox);
        bell.classList.remove('ring'); void bell.offsetWidth; bell.classList.add('ring');
      }
      lastUnread = d.unread;
      if (render) {
        const list = $('.notif-list', notifBox);
        list.innerHTML = d.items.length ? d.items.map((n) => `
          <a class="notif ${n.read_at ? '' : 'unread'}" href="${esc(n.link || '#')}" data-nid="${n.id}">
            <i></i><div><strong>${esc(n.title)}</strong>${n.body ? `<span>${esc(n.body)}</span><br>` : ''}<small>${esc(n.ago)}</small></div>
          </a>`).join('') : '<div class="empty-sm">You are all caught up.</div>';
      }
    } catch (e) { /* offline: try again later */ }
  }
  if (notifBox) {
    loadNotifications(false);
    setInterval(() => { if (!document.hidden) loadNotifications(notifBox.classList.contains('is-open')); }, 45000);
    notifBox.addEventListener('click', (e) => {
      const a = e.target.closest('[data-nid]');
      if (a) post(BASE + '/api/notifications/read', { id: a.dataset.nid });
      if (e.target.closest('[data-mark-all]')) { post(BASE + '/api/notifications/read').then(() => loadNotifications(true)); }
    });
  }

  /* ---------- Action buttons (take / return / watch / nudge) ---------- */
  document.addEventListener('click', async (e) => {
    const btn = e.target.closest('[data-action]');
    if (!btn) return;
    e.preventDefault();
    if (btn.classList.contains('is-busy')) return;
    if (btn.dataset.confirm && !(await confirmFrom(btn))) return;
    btn.classList.add('is-busy');
    const res = await post(btn.dataset.action);
    btn.classList.remove('is-busy');
    if (!res.ok) return toast(res.error || 'That did not work.', { type: 'error' });
    if ('watching' in res) {
      const span = btn.querySelector('span');
      if (span) span.textContent = res.watching ? 'Watching' : 'Watch';
      return toast(res.watching ? 'You will be notified when this file moves.' : 'Stopped watching.');
    }
    // Reload to show the new state, and carry the toast (with Undo) across the reload.
    reloadWithToast(res.message || 'Done.', 'success', !!res.movement_id);
  });
  function reloadWithToast(msg, type, canUndo) {
    try { sessionStorage.setItem('rlcft-toast', JSON.stringify({ msg, type, undo: canUndo })); } catch (e) { toast(msg, { type }); }
    location.reload();
  }
  try {
    const pending = JSON.parse(sessionStorage.getItem('rlcft-toast') || 'null');
    sessionStorage.removeItem('rlcft-toast');
    if (pending) setTimeout(() => toast(pending.msg, { type: pending.type, ms: pending.undo ? 9000 : undefined, action: pending.undo ? { label: 'Undo', run: undo } : null }), 150);
  } catch (e) {}
  async function undo() {
    const r = await post(BASE + '/scan/undo');
    if (!r.ok) return toast(r.error || 'Could not undo.', { type: 'error' });
    reloadWithToast(r.message || 'Undone.', 'info', false);
  }

  /* ---------- Confirm on forms ---------- */
  document.addEventListener('submit', (e) => {
    const f = e.target;
    if (f.dataset.confirm && f.dataset.confirmed !== '1') {
      e.preventDefault();
      const submitter = e.submitter;
      confirmFrom(f).then((ok) => {
        if (!ok) return;
        f.dataset.confirmed = '1';
        submitter && submitter.form === f ? f.requestSubmit(submitter) : f.requestSubmit();
      });
      return;
    }
    const busy = e.submitter && e.submitter.dataset.busy;
    if (busy) {
      const btn = e.submitter;
      btn.classList.add('is-busy');
      const text = [...btn.childNodes].find((n) => n.nodeType === 3 && n.textContent.trim());
      if (text) text.textContent = busy + ' ';
      btn.querySelectorAll('.ic').forEach((i) => (i.style.display = 'none'));
    }
  });

  /* ---------- Dialogs ---------- */
  document.addEventListener('click', (e) => {
    const open = e.target.closest('[data-open]');
    if (open) { const d = $(open.dataset.open); if (d && d.showModal) d.showModal(); }
    const close = e.target.closest('[data-close]');
    if (close) close.closest('dialog').close();
  });
  $$('dialog').forEach((d) => d.addEventListener('click', (e) => { if (e.target === d) d.close(); }));

  /* ---------- Filters auto-submit ---------- */
  $$('form[data-autosubmit]').forEach((f) => {
    let t;
    f.addEventListener('change', () => f.requestSubmit());
    $$('input[type=search]', f).forEach((i) => i.addEventListener('input', () => { clearTimeout(t); t = setTimeout(() => f.requestSubmit(), 450); }));
  });

  /* ---------- Alerts ---------- */
  $$('[data-autodismiss]').forEach((a) => setTimeout(() => { a.classList.add('is-leaving'); setTimeout(() => a.remove(), 400); }, 6000));

  /* ---------- Count-up numbers ---------- */
  const counters = $$('[data-count]');
  if (counters.length && !matchMedia('(prefers-reduced-motion: reduce)').matches) {
    counters.forEach((el) => {
      const target = parseInt(el.dataset.count, 10) || 0;
      if (target < 2) return;
      const start = performance.now(), dur = 900;
      const tick = (now) => {
        const p = Math.min(1, (now - start) / dur), eased = 1 - Math.pow(1 - p, 3);
        el.textContent = Math.round(target * eased).toLocaleString('en-GB');
        if (p < 1) requestAnimationFrame(tick);
      };
      requestAnimationFrame(tick);
    });
  }

  /* ---------- QR rendering ---------- */
  window.addEventListener('load', () => {
    if (!window.QRCode) return;
    $$('.qr[data-qr]').forEach((el) => new QRCode(el, { text: el.dataset.qr, width: 240, height: 240, colorDark: '#0A1628', colorLight: '#ffffff', correctLevel: QRCode.CorrectLevel.M }));
  });

  /* ---------- Password strength hint ---------- */
  $$('[data-pw-input]').forEach((i) => {
    const bar = $('[data-pw-bar]'), hint = $('[data-pw-hint]');
    i.addEventListener('input', () => {
      const v = i.value;
      let s = 0;
      if (v.length >= 10) s++;
      if (v.length >= 14) s++;
      if (/[a-z]/i.test(v) && /\d/.test(v)) s++;
      if (/[^A-Za-z0-9]/.test(v)) s++;
      const ok = v.length >= 10 && /[a-z]/i.test(v) && /\d/.test(v);
      bar.style.width = (s / 4 * 100) + '%';
      bar.style.background = !ok ? 'var(--red)' : s >= 3 ? 'var(--green)' : 'var(--amber)';
      hint.textContent = !ok ? 'At least 10 characters, with letters and numbers.' : s >= 3 ? 'Strong password.' : 'Good. Longer is stronger.';
    });
  });

  /* ---------- Password eye, copy ---------- */
  $$('[data-toggle-pw]').forEach((b) => b.addEventListener('click', () => { const i = b.parentElement.querySelector('input'); i.type = i.type === 'password' ? 'text' : 'password'; }));
  $$('[data-copy]').forEach((c) => c.addEventListener('click', () => { navigator.clipboard && navigator.clipboard.writeText(c.textContent.trim()).then(() => toast('Copied.')); }));

  /* ---------- Label picker ---------- */
  const lf = $('[data-label-form]');
  if (lf) {
    const picks = () => $$('[data-pick]', lf);
    const sync = () => {
      const ids = picks().filter((p) => p.checked).map((p) => p.value);
      lf.querySelector('[name=ids]').value = ids.join(',');
      $('[data-selected-count]', lf).textContent = ids.length + ' selected';
      $('[data-print-btn]', lf).disabled = !ids.length;
    };
    lf.addEventListener('change', (e) => {
      if (e.target.matches('[data-check-all]')) picks().forEach((p) => (p.checked = e.target.checked));
      sync();
    });
    lf.addEventListener('submit', () => setTimeout(() => location.reload(), 1500));
  }

  /* ---------- Drag and drop upload ---------- */
  $$('[data-dropzone]').forEach((z) => {
    const input = $('input[type=file]', z);
    ['dragenter', 'dragover'].forEach((ev) => z.addEventListener(ev, (e) => { e.preventDefault(); z.classList.add('is-over'); }));
    ['dragleave', 'drop'].forEach((ev) => z.addEventListener(ev, (e) => { e.preventDefault(); z.classList.remove('is-over'); }));
    z.addEventListener('drop', (e) => { if (e.dataTransfer.files.length) { input.files = e.dataTransfer.files; z.requestSubmit(); } });
    input.addEventListener('change', () => { if (input.files.length) z.requestSubmit(); });
  });

  /* ---------- Command palette: instant "where is it?" search ---------- */
  const pal = $('#palette');
  if (pal) {
    const input = $('input', pal), results = $('.palette-results', pal);
    let items = [], active = 0, timer, seq = 0;
    const open = () => { pal.hidden = false; input.value = ''; render(null); setTimeout(() => input.focus(), 10); document.body.classList.remove('nav-open'); };
    const close = () => { pal.hidden = true; };
    $$('[data-palette]').forEach((b) => b.addEventListener('click', open));
    pal.addEventListener('click', (e) => { if (e.target === pal) close(); });
    document.addEventListener('keydown', (e) => {
      const typing = /input|textarea|select/i.test(document.activeElement.tagName);
      if ((e.key === 'k' && (e.ctrlKey || e.metaKey)) || (e.key === '/' && !typing)) { e.preventDefault(); pal.hidden ? open() : close(); }
      if (pal.hidden) return;
      if (e.key === 'Escape') close();
      if (e.key === 'ArrowDown') { e.preventDefault(); move(1); }
      if (e.key === 'ArrowUp') { e.preventDefault(); move(-1); }
      if (e.key === 'Enter' && items[active]) { e.preventDefault(); location.href = items[active].url; }
    });
    const move = (d) => { active = (active + d + items.length) % Math.max(items.length, 1); paint(); };
    const paint = () => $$('.palette-item', results).forEach((el, i) => { el.classList.toggle('is-active', i === active); if (i === active) el.scrollIntoView({ block: 'nearest' }); });
    const hl = (text, q) => {
      const s = esc(text || '');
      const terms = q.trim().split(/\s+/).filter((t) => t.length > 1).map((t) => t.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'));
      return terms.length ? s.replace(new RegExp('(' + terms.join('|') + ')', 'gi'), '<mark>$1</mark>') : s;
    };
    function render(data, q = '') {
      if (!data) { items = []; results.innerHTML = '<div class="palette-hint">Type at least 2 characters. Try a file number like <b>83/1</b> or a client name.</div>'; return; }
      items = [];
      let html = '';
      if (data.files.length) {
        html += '<div class="palette-section">Files</div>';
        data.files.forEach((f) => {
          items.push(f);
          const w = f.where;
          html += `<a class="palette-item" href="${esc(f.url)}">
            <span class="pi-main"><span class="file-no">${hl(f.label, q)}</span><span class="pi-title">${hl(f.title, q)}${f.client ? ' · ' + hl(f.client, q) : ''}</span></span>
            <span class="pi-where"><strong class="${w.kind === 'missing' ? 'text-red' : ''}">${w.kind === 'person' ? ICON.user : w.kind === 'missing' ? ICON.alert : ICON.pin}${esc(w.text)}</strong><small>${w.overdue ? '<b class="text-orange">Overdue</b> · ' : ''}${esc(w.sub || '')}</small></span>
          </a>`;
        });
      }
      if (data.people.length) {
        html += '<div class="palette-section">People</div>';
        data.people.forEach((p) => {
          items.push(p);
          html += `<a class="palette-item" href="${esc(p.url)}"><span class="pi-main"><strong>${hl(p.name, q)}</strong><span class="pi-title">${esc(p.sub)}</span></span><span class="pi-where"><strong>${p.holding}</strong><small>file${p.holding === 1 ? '' : 's'} held</small></span></a>`;
        });
      }
      results.innerHTML = html || `<div class="palette-hint">No matches for “${esc(q)}”. Try fewer words or part of the file number.</div>`;
      active = 0; paint();
      $$('.palette-item', results).forEach((el, i) => el.addEventListener('mouseenter', () => { active = i; paint(); }));
    }
    input.addEventListener('input', () => {
      clearTimeout(timer);
      const q = input.value.trim();
      if (q.length < 2) return render(null);
      timer = setTimeout(async () => {
        const my = ++seq;
        const d = await getJSON(BASE + '/api/search?q=' + encodeURIComponent(q));
        if (my !== seq) return;
        if (d.ok) render(d, q);
        else results.innerHTML = `<div class="palette-hint">${esc(d.error || 'Search is unavailable right now.')}</div>`;
      }, 160);
    });
  }
})();

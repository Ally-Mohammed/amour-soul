/* Amour & Soul — front-end behaviour (vanilla JS, no build step) */
(() => {
  const B = document.body, BASE = B.dataset.base || '', CSRF = B.dataset.csrf, UID = +B.dataset.uid || 0;
  const $ = (s, r = document) => r.querySelector(s), $$ = (s, r = document) => [...r.querySelectorAll(s)];
  const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

  /* If the icon font could not load (offline), blank the icons instead of showing ligature words */
  (function () {
    function probe() { const t = document.createElement('span'); t.className = 'material-symbols-outlined'; t.style.cssText = 'position:absolute;visibility:hidden;font-size:20px'; t.textContent = 'arrow_forward'; document.body.append(t); const bad = t.scrollWidth > t.clientWidth + 2; t.remove(); document.documentElement.classList.toggle('no-icons', bad); }
    (document.fonts && document.fonts.ready ? Promise.race([document.fonts.ready, new Promise(r => setTimeout(r, 4000))]) : Promise.resolve()).then(() => setTimeout(probe, 300));
  })();
  async function api(action, data = {}) {
    const fd = data instanceof FormData ? data : Object.entries(data).reduce((f, [k, v]) => (f.append(k, v), f), new FormData());
    fd.set('action', action);
    try {
      const r = await fetch(BASE + '/api.php', { method: 'POST', body: fd, headers: { 'X-CSRF': CSRF }, credentials: 'same-origin' });
      const j = await r.json().catch(() => ({ error: 'Something went wrong.' }));
      if (!r.ok && !j.error) j.error = 'Something went wrong.';
      return j;
    } catch (e) { return { error: 'You look offline. Check your connection.' }; }
  }
  window.AS = { api, esc };
  /* ---- Toasts: stacked, typed, auto-dismiss ---- */
  const TI = { success: 'check_circle', info: 'info', error: 'error', welcome: 'favorite', warn: 'warning' };
  function toast(msg, type = 'success', o = {}) {
    let box = $('#toasts'); if (!box) { box = document.createElement('div'); box.id = 'toasts'; box.setAttribute('aria-live', 'polite'); box.setAttribute('role', 'status'); document.body.append(box); }
    $$('.toast-i', box).forEach(x => { if (x.dataset.msg === msg) x.remove(); });
    while (box.children.length >= 3) box.firstChild.remove();
    const t = document.createElement('div'); t.className = 'toast-i ' + type; t.dataset.msg = msg;
    t.innerHTML = `<span class="ti"><span class="material-symbols-outlined" style="font-variation-settings:'FILL' 1">${TI[type] || 'info'}</span></span><div class="tb">${o.title ? `<b>${esc(o.title)}</b>` : ''}<span>${esc(msg)}</span></div><button class="tx" aria-label="Dismiss"><span class="material-symbols-outlined">close</span></button><i class="tp"></i>`;
    box.append(t); requestAnimationFrame(() => t.classList.add('in'));
    const dur = o.duration || 4500; t.querySelector('.tp').style.animationDuration = dur + 'ms'; let timer;
    const kill = () => { clearTimeout(timer); t.classList.remove('in'); setTimeout(() => t.remove(), 320); };
    timer = setTimeout(kill, dur);
    t.addEventListener('mouseenter', () => { clearTimeout(timer); t.classList.add('pause'); });
    t.addEventListener('mouseleave', () => { t.classList.remove('pause'); timer = setTimeout(kill, 1800); });
    t.querySelector('.tx').addEventListener('click', kill);
  }
  window.AS.toast = toast;
  if (B.dataset.flush === '1') setTimeout(() => api('outbox_flush'), 1500);   // quietly deliver any waiting email
  /* Show a toast on the next page load (use before a redirect or reload) */
  function later(msg, type = 'success', title = '') { try { sessionStorage.setItem('as-later', JSON.stringify([msg, type, title])); } catch (e) {} }
  window.AS.later = later;
  setTimeout(() => {
    try { const l = sessionStorage.getItem('as-later'); if (l) { sessionStorage.removeItem('as-later'); const [m, t, ti] = JSON.parse(l); toast(m, t, { title: ti }); } } catch (e) {}
    if (window.__flash) { const [t, m, ti] = window.__flash; if (m) toast(m, t === 'err' ? 'error' : t === 'welcome' ? 'welcome' : 'success', { title: ti, duration: t === 'welcome' ? 7000 : 4500 }); window.__flash = null; }
  }, 450);

  /* ---- Branded dialogs (replace alert / confirm / prompt) ---- */
  let dlgOpen = false;
  function dialog(o) {
    return new Promise(resolve => {
      const prev = document.activeElement, w = document.createElement('div');
      w.className = 'dlgwrap'; w.setAttribute('role', 'dialog'); w.setAttribute('aria-modal', 'true'); w.setAttribute('aria-labelledby', 'dlgT');
      const btns = o.buttons || [{ label: 'OK', value: true, cls: 'btn-primary' }];
      w.innerHTML = `<div class="card dlg-card"><div class="dlg-ic ${o.danger ? 'danger' : o.ok ? 'ok' : ''}"><span class="material-symbols-outlined" style="font-variation-settings:'FILL' 1">${esc(o.icon || (o.danger ? 'warning' : o.ok ? 'check_circle' : 'info'))}</span></div>
        <h2 id="dlgT" class="serif">${esc(o.title || '')}</h2>${o.text ? `<p class="muted">${esc(o.text)}</p>` : ''}
        ${o.input ? `<input class="input dlg-in" type="${esc(o.inputType || 'text')}" maxlength="${+o.maxlength || 80}" placeholder="${esc(o.placeholder || '')}" value="${esc(o.value || '')}" aria-label="${esc(o.title || '')}">` : ''}
        <div class="dlg-actions">${btns.map((b, i) => `<button type="button" class="btn ${esc(b.cls || 'btn-glass')}" data-i="${i}">${b.icon ? `<span class="material-symbols-outlined">${esc(b.icon)}</span>` : ''}${esc(b.label)}</button>`).join('')}</div></div>`;
      document.body.append(w); dlgOpen = true; requestAnimationFrame(() => w.classList.add('open'));
      const inp = $('.dlg-in', w), primary = $$('.btn', w).find(b => /btn-primary|danger/.test(b.className)) || $('.btn', w);
      (inp || primary).focus();
      const done = v => { w.classList.remove('open'); dlgOpen = false; document.removeEventListener('keydown', key, true); setTimeout(() => w.remove(), 180); prev && prev.focus && prev.focus(); resolve(v); };
      const pick = i => { const b = btns[i]; done(o.input && b.value === true ? inp.value.trim() : b.value); };
      const key = e => { if (e.key === 'Escape') { e.stopPropagation(); done(o.input ? null : (o.cancelValue ?? null)); } else if (e.key === 'Enter' && inp && document.activeElement === inp) { e.preventDefault(); const i = btns.findIndex(b => b.value === true); pick(i < 0 ? 0 : i); } else if (e.key === 'Tab') { const f = $$('button,input', w); if (!f.length) return; const a = f.indexOf(document.activeElement); if (e.shiftKey && a <= 0) { e.preventDefault(); f[f.length - 1].focus(); } else if (!e.shiftKey && a === f.length - 1) { e.preventDefault(); f[0].focus(); } } };
      document.addEventListener('keydown', key, true);
      w.addEventListener('click', e => { const b = e.target.closest('[data-i]'); if (b) return pick(+b.dataset.i); if (e.target === w) done(o.input ? null : (o.cancelValue ?? null)); });
    });
  }
  const AlertD = o => dialog({ ...o, buttons: o.buttons || [{ label: o.btn || 'Got it', value: true, cls: 'btn-primary' }] });
  const confirmD = o => dialog({ ...o, cancelValue: false, buttons: [{ label: o.cancelText || 'Cancel', value: false, cls: 'btn-glass' }, { label: o.confirmText || 'Confirm', value: true, cls: o.danger ? 'btn-danger' : 'btn-primary' }] });
  const promptD = o => dialog({ ...o, input: true, icon: o.icon || 'edit', buttons: [{ label: 'Cancel', value: null, cls: 'btn-glass' }, { label: o.confirmText || 'Save', value: true, cls: 'btn-primary' }] });
  function fail(r) {
    const msg = (r && r.error) || 'Something went wrong. Please try again.';
    if (r && r.vip) return AlertD({ title: 'A VIP feature', text: msg, icon: 'workspace_premium', buttons: [{ label: 'Not now', value: false, cls: 'btn-glass' }, { label: 'See VIP', value: true, cls: 'btn-primary', icon: 'workspace_premium' }] }).then(v => { if (v) location.href = BASE + '/vip.php'; });
    return AlertD({ title: 'Please check this', text: msg, icon: 'error', btn: 'OK' });
  }
  async function blockFlow(id, name) {
    const v = await dialog({ title: 'Block ' + (name || 'this person') + '?', text: 'You will no longer see each other, and any match or chat is removed. You can also report them so our team can review.', icon: 'flag', danger: true, cancelValue: null,
      buttons: [{ label: 'Cancel', value: null, cls: 'btn-glass' }, { label: 'Block only', value: 'block', cls: 'btn-glass' }, { label: 'Report & block', value: 'report', cls: 'btn-danger' }] });
    if (!v) return false;
    const r = await api('block', { user: id, report: v === 'report' ? 1 : '', reason: v === 'report' ? 'Reported by member' : '' });
    if (r.error) { fail(r); return false; } later((name || 'This person') + ' has been blocked' + (v === 'report' ? ' and reported to our team' : '') + '.', 'success', 'Done'); return true;
  }
  Object.assign(window.AS, { dialog, alert: AlertD, confirm: confirmD, prompt: promptD, fail, blockFlow });
  document.addEventListener('click', async e => {
    const dp = e.target.closest('[data-delpost]');
    if (dp && await confirmD({ title: 'Delete this moment?', text: 'It will be removed from the feed for everyone, along with its comments and reactions.', confirmText: 'Delete moment', danger: true, icon: 'delete' })) {
      const r = await api('post_delete', { post: dp.dataset.delpost }); if (r.error) return fail(r);
      const c = dp.closest('.post'); c.style.transition = 'opacity .3s, transform .3s'; c.style.opacity = 0; c.style.transform = 'scale(.97)'; setTimeout(() => c.remove(), 300); toast('Your moment has been deleted.', 'success', 'Deleted');
    }
    const da = e.target.closest('[data-del-account]');
    if (da) {
      if (!await confirmD({ title: 'Delete your account?', text: 'This permanently removes your profile, photos, matches and messages. It cannot be undone.', confirmText: 'Continue', danger: true, icon: 'person_remove' })) return;
      const pw = await promptD({ title: 'Confirm your password', text: 'Enter your password to finish deleting your account.', inputType: 'password', placeholder: 'Password', maxlength: 100, icon: 'lock', confirmText: 'Delete my account' });
      if (!pw) return; const r = await api('delete_account', { password: pw }); if (r.error) return fail(r); location.href = BASE + '/login.php';
    }
  });
  /* Any button or link with data-confirm asks first */
  document.addEventListener('click', async e => {
    const el = e.target.closest('[data-confirm]'); if (!el || el.dataset.ok) return; e.preventDefault(); e.stopPropagation();
    const ok = await confirmD({ title: el.dataset.confirmTitle || 'Are you sure?', text: el.dataset.confirm, confirmText: el.dataset.confirmBtn || 'Yes, continue', danger: el.hasAttribute('data-danger'), icon: el.dataset.confirmIcon });
    if (ok) { el.dataset.ok = 1; el.click(); delete el.dataset.ok; }
  }, true);

  /* ---- Theme ---- */
  const syncTheme = () => { const d = document.documentElement.dataset.theme === 'dark'; $$('[data-theme-toggle] .ti-ic').forEach(i => i.textContent = d ? 'light_mode' : 'dark_mode'); };
  syncTheme();
  $$('[data-theme-toggle]').forEach(tb => tb.addEventListener('click', () => {
    const n = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark';
    document.documentElement.dataset.theme = n; try { localStorage.setItem('as-theme', n); } catch (e) {}
    syncTheme(); if (UID) api('theme', { theme: n });
  }));

  /* ---- Popover menus ---- */
  function pop(btn, menu, onOpen) {
    if (!btn || !menu) return;
    btn.addEventListener('click', e => {
      e.stopPropagation();
      const willOpen = !menu.classList.contains('open');
      $$('.menu.open').forEach(m => { if (m !== menu) m.classList.remove('open'); });
      menu.classList.toggle('open', willOpen);
      if (willOpen && onOpen) onOpen();
    });
    document.addEventListener('click', e => { if (!menu.contains(e.target)) menu.classList.remove('open'); });
  }
  pop($('#meBtn'), $('#meMenu'));
  pop($('#burgerBtn'), $('#burgerMenu'));
  pop($('#bellBtn'), $('#bellMenu'), async () => {
    const m = $('#bellMenu');
    const list = $('.notif-list', m) || m;
    const closeBtn = $('.notif-close', m);
    const markBtn = $('#notifMarkRead', m);
    if (closeBtn && !closeBtn.dataset.bound) {
      closeBtn.dataset.bound = '1';
      closeBtn.addEventListener('click', e => { e.stopPropagation(); m.classList.remove('open'); });
    }
    if (markBtn && !markBtn.dataset.bound) {
      markBtn.dataset.bound = '1';
      markBtn.addEventListener('click', async e => {
        e.stopPropagation();
        await api('notifs', { mark: 1 });
        $$('.notif-item.unread', list).forEach(el => el.classList.remove('unread'));
        markBtn.hidden = true;
        const d = $('.dot', $('#bellBtn')); if (d) d.remove();
        toast('All notifications marked as read.', 'info');
      });
    }
    const r = await api('notifs');
    const items = r.items || [];
    const hasUnread = items.some(n => n.unread);
    if (markBtn) markBtn.hidden = !hasUnread;
    if (!hasUnread) { const d = $('.dot', $('#bellBtn')); if (d) d.remove(); }
    list.innerHTML = items.length
      ? items.map(n => {
          const ic = n.type === 'match' ? 'favorite' : n.type === 'wa' ? 'chat' : 'notifications';
          return `<a class="notif-item${n.unread ? ' unread' : ''}" data-nid="${n.id}" href="${esc(n.link || '#')}"><span class="notif-ic"><span class="material-symbols-outlined">${ic}</span></span><span class="notif-body"><span class="notif-txt">${esc(n.text)}</span><span class="notif-time">${esc(n.time)}</span></span><span class="notif-udot" aria-hidden="true"></span></a>`;
        }).join('')
      : '<div class="muted small" style="padding:1.25rem;text-align:center">No notifications yet. Go spark something.</div>';
    if (!list.dataset.boundOpen) {
      list.dataset.boundOpen = '1';
      list.addEventListener('click', e => {
        const a = e.target.closest('.notif-item');
        if (!a) return;
        const nid = a.dataset.nid;
        const href = a.getAttribute('href');
        if (nid) {
          const fd = new FormData();
          fd.append('action', 'notif_open');
          fd.append('id', nid);
          try { fetch(BASE + '/api.php', { method: 'POST', body: fd, headers: { 'X-CSRF': CSRF }, credentials: 'same-origin', keepalive: true }); } catch (err) {}
        }
        a.remove();
        if (!$$('.notif-item', list).length) {
          list.innerHTML = '<div class="muted small" style="padding:1.25rem;text-align:center">No notifications yet. Go spark something.</div>';
          if (markBtn) markBtn.hidden = true;
        }
        if (!$$('.notif-item.unread', list).length) {
          if (markBtn) markBtn.hidden = true;
          const d = $('.dot', $('#bellBtn')); if (d) d.remove();
        }
        if (!href || href === '#') { e.preventDefault(); }
      });
    }
  });

  /* ---- Modal ---- */
  document.addEventListener('click', e => { if (e.target.closest('[data-close]') || e.target.classList.contains('modal')) e.target.closest('.modal').classList.remove('open'); });

  /* ---- Register steps ---- */
  const form = $('#regForm');
  if (form) {
    const steps = $$('.step', form), bars = $$('#steps i'); let cur = 0;
    const show = i => { cur = i; steps.forEach((s, k) => s.hidden = k !== i); bars.forEach((b, k) => b.classList.toggle('on', k <= i)); };
    form.addEventListener('click', e => {
      if (e.target.closest('[data-next]')) {
        const bad = $$('input[required],select[required]', steps[cur]).find(i => !i.checkValidity());
        if (bad) { bad.reportValidity(); return; } show(cur + 1);
      }
      if (e.target.closest('[data-prev]')) show(cur - 1);
    });
    form.addEventListener('change', e => { if (e.target.name === 'tags[]' && $$('[name="tags[]"]:checked', form).length > 8) { e.target.checked = false; toast('You can pick up to 8.'); } });
  }

  /* ---- Voice cards (real audio or demo animation) ---- */
  let currentAudio = null;
  document.addEventListener('click', e => {
    const v = e.target.closest('[data-voice] .pl'); if (!v) return;
    const card = v.closest('[data-voice]'), src = card.dataset.src, icon = v.firstElementChild;
    if (card.classList.contains('playing')) { card.classList.remove('playing'); icon.textContent = 'play_arrow'; currentAudio && currentAudio.pause(); return; }
    $$('[data-voice].playing').forEach(c => { c.classList.remove('playing'); c.querySelector('.pl span').textContent = 'play_arrow'; });
    currentAudio && currentAudio.pause();
    card.classList.add('playing'); icon.textContent = 'pause';
    if (src) { currentAudio = new Audio(src); currentAudio.play().catch(() => AlertD({ title: 'Could not play this note', text: 'The audio file is unavailable or your browser blocked playback.', icon: 'volume_off' })); currentAudio.onended = () => { card.classList.remove('playing'); icon.textContent = 'play_arrow'; }; }
    else setTimeout(() => { card.classList.remove('playing'); icon.textContent = 'play_arrow'; }, 4000);
  });

  /* ---- Swipe actions (discover + matches dock) ---- */
  async function swipe(id, act, card, note) {
    const r = await api('swipe', { to: id, act, note: note || '' });
    if (r.error) { fail(r); return r; }
    if (card) { card.classList.add(act === 'pass' ? 'passed' : 'gone'); setTimeout(() => card.remove(), 380); }
    if (r.matched) {
      $('#matchTxt').textContent = 'You and ' + r.name + ' liked each other. The first hello is yours.';
      $('#matchGo').href = BASE + '/messages.php?with=' + r.id; $('#matchModal').classList.add('open');
    } else if (act !== 'pass') toast(act === 'super' ? 'Super spark sent.' : 'Spark sent. Fingers crossed.', 'success', act === 'super' ? 'Super spark' : '');
    return r;
  }
  window.AS.swipe = swipe;
  document.addEventListener('click', e => {
    const b = e.target.closest('.dcard [data-act]'); if (!b || document.getElementById('deckApp')) return;
    const c = b.closest('.dcard'); swipe(+c.dataset.id, b.dataset.act, c);
  });

  /* ---- Animate bars on load ---- */
  requestAnimationFrame(() => $$('.bar i[data-w]').forEach(i => i.style.width = i.dataset.w + '%'));

  /* ---- Feed interactions (react delegates to feed-enhancements.js when loaded) ---- */
  document.addEventListener('click', async e => {
    const lk = e.target.closest('[data-react]');
    if (lk) {
      if (window.__feedEnhanced) return;
      const r = await api('react', { post: lk.dataset.react, reaction: lk.dataset.reaction || 'heart' }); if (r.error) return fail(r); $$('.emo', lk.closest('.react-bar')).forEach(b => b.classList.toggle('on', !!r.mine && b.dataset.reaction === r.reaction));
      const main = lk.classList.contains('like-btn') ? lk : lk.closest('.react-bar').querySelector('.like-btn');
      main.querySelector('.n').textContent = r.count; main.classList.toggle('on', r.mine);
    }
    const ev = e.target.closest('[data-rsvp]');
    if (ev) { const r = await api('rsvp', { event: ev.dataset.rsvp }); if (r.error) return fail(r); ev.textContent = r.going ? 'Going' : 'RSVP'; ev.classList.toggle('btn-primary', r.going); $('#rc' + ev.dataset.rsvp).textContent = r.count; toast(r.going ? 'See you there.' : 'RSVP removed.'); }
    const po = e.target.closest('[data-vote]');
    if (po) { const r = await api('vote', { poll: po.dataset.poll, choice: po.dataset.vote }); if (r.error) return fail(r); const t = r.a + r.b || 1; const p = $('#poll' + po.dataset.poll); $$('.poll-opt', p).forEach((o, i) => { const v = i ? r.b : r.a; o.querySelector('i').style.width = Math.round(100 * v / t) + '%'; o.querySelector('em').textContent = Math.round(100 * v / t) + '%'; }); $('#pollN').textContent = t.toLocaleString(); toast('Your vote is counted.'); }
  });
  document.addEventListener('submit', async e => {
    const f = e.target.closest('[data-ajax]'); if (!f) return; e.preventDefault();
    const btn = $('button[type=submit],button:not([type])', f); btn && (btn.disabled = true);
    const r = await api(f.dataset.ajax, new FormData(f)); btn && (btn.disabled = false);
    if (r.error) return fail(r);
    if (f.dataset.ajax === 'comment') {
      const box = f.previousElementSibling; box.insertAdjacentHTML('beforeend', `<div class="comment"><div><b>${esc(r.name)}</b> ${esc(r.body)}</div></div>`); f.reset(); toast('Comment posted.'); return;
    }
    if (f.dataset.ajax === 'daily') { $('#dqList').insertAdjacentHTML('afterbegin', `<div class="comment" style="margin:.4rem 0"><div><b>${esc(r.name)}</b> ${esc(r.answer)}</div></div>`); f.remove(); toast('Shared. Matches can now see your answer.'); return; }
    if (f.dataset.ajax === 'vip_submit') {
      const plan = f.plan.value, amt = plan === 'year' ? f.dataset.year : f.dataset.month, code = f.code.value.toUpperCase().trim();
      const msg = `Hello Amour & Soul,\nI have paid for VIP (${plan === 'year' ? 'Yearly' : 'Monthly'}).\nAmount: KES ${amt}\nM-Pesa code: ${code}\nName: ${f.dataset.name}\nEmail: ${f.dataset.email}`;
      const link = 'https://wa.me/' + f.dataset.wa + '?text=' + encodeURIComponent(msg);
      const v = await dialog({ title: 'One last step', text: 'Your code ' + code + ' is saved. Send it to our WhatsApp so we can confirm your payment and switch on VIP quickly.', icon: 'chat', ok: true, cancelValue: false,
        buttons: [{ label: 'Later', value: false, cls: 'btn-glass' }, { label: 'Send on WhatsApp', value: true, cls: 'btn-wa', icon: 'send' }] });
      if (v) window.open(link, '_blank', 'noopener'); setTimeout(() => location.reload(), 400); return;
    }
    later(({ post: 'Your moment is now live.', story: 'Your aura is live for 24 hours.' })[f.dataset.ajax] || 'Saved.', 'success', f.dataset.ajax === 'post' ? 'Published' : ''); location.reload();
  });

  /* Messages: mobile — show list when no thread */
  /* ============================================================
     Voice Intro Studio
     ============================================================ */
  (function () {
    const voiceRecBtn = $('#voiceRec');
    if (!voiceRecBtn) return; // only on profile page

    const modal      = $('#voiceStudioModal');
    const closeBtn   = $('#vsCloseBtn');
    const reRecBtn   = $('#vsReRecordBtn');
    const cancelBtn  = $('#vsCancelBtn');
    const saveBtn    = $('#vsSaveBtn');
    const voiceFile  = $('#voiceFile');
    const voiceSt    = $('#voiceStatus');

    // Tab switching
    const tabs  = $$('.vs-tab');
    const panes = { record: $('#vsPaneRecord'), playback: $('#vsPanePlayback'), effects: $('#vsPaneEffects') };
    function showTab(name) {
      tabs.forEach(t => { t.classList.toggle('on', t.dataset.vstab === name); t.setAttribute('aria-selected', t.dataset.vstab === name); });
      Object.entries(panes).forEach(([k, p]) => { if (p) p.style.display = k === name ? '' : 'none'; });
      if (name === 'playback' && vsBlob) refreshPlayback();
    }
    tabs.forEach(t => t.addEventListener('click', () => showTab(t.dataset.vstab)));

    // ---- State ----
    let vsBlob = null;         // raw recorded blob
    let vsAudio = null;        // HTMLAudioElement for playback
    let vsStream = null;       // live mic stream
    let vsMR = null;           // MediaRecorder
    let vsChunks = [];
    let vsTimerTk = null;
    let vsRecSeconds = 0;
    let vsAudioCtx = null;     // Web Audio context for effects
    let vsSourceNode = null;
    let vsGain = null;
    let vsLowShelf = null;     // warmth
    let vsDelay = null;        // echo
    let vsConvolver = null;    // reverb
    let vsDryGain = null;
    let vsWetGain = null;
    let vsAnimRAF = null;
    let vsAnalyser = null;
    let vsLiveSrc = null;      // live analyser source

    // Effect values
    let vsSpeedV  = 1.0;
    let vsPitchV  = 0;        // detune cents
    let vsWarmthOn = false;
    let vsEchoOn  = false;
    let vsReverbOn = false;

    // ---- Open / Close ----
    function openStudio() {
      modal.style.display = 'flex';
      document.body.style.overflow = 'hidden';
      showTab('record');
      resetRecordUI();
    }
    function closeStudio() {
      modal.style.display = 'none';
      document.body.style.overflow = '';
      stopLiveStream();
      cancelAnimationFrame(vsAnimRAF);
    }

    voiceRecBtn.addEventListener('click', openStudio);
    closeBtn.addEventListener('click', closeStudio);
    cancelBtn.addEventListener('click', closeStudio);
    modal.addEventListener('click', e => { if (e.target === modal) closeStudio(); });

    // ---- Record UI ----
    const recBtn   = $('#vsRecordBtn');
    const recLabel = $('#vsRecordLabel');
    const recStatus= $('#vsRecStatus');
    const timerEl  = $('#vsTimer');
    const canvas   = $('#vsWaveform');
    const ctx2d    = canvas ? canvas.getContext('2d') : null;

    function drawIdleWave() {
      if (!ctx2d) return;
      const W = canvas.width, H = canvas.height;
      ctx2d.clearRect(0, 0, W, H);
      ctx2d.strokeStyle = 'rgba(120,18,50,.22)';
      ctx2d.lineWidth = 1.5;
      ctx2d.beginPath();
      ctx2d.moveTo(16, H / 2);
      ctx2d.lineTo(W - 16, H / 2);
      ctx2d.stroke();
    }

    function resetRecordUI() {
      recLabel.textContent = 'Record';
      recBtn.classList.remove('recording');
      setRecIcon(false);
      recStatus.textContent = '';
      timerEl.textContent = '0:00 / 0:30';
      clearInterval(vsTimerTk);
      vsRecSeconds = 0;
      drawIdleWave();
    }

    function fmtTime(s) {
      return Math.floor(s / 60) + ':' + String(Math.floor(s % 60)).padStart(2, '0');
    }

    function drawLiveWave() {
      if (!vsAnalyser || !ctx2d) return;
      vsAnimRAF = requestAnimationFrame(drawLiveWave);
      const buf = new Uint8Array(vsAnalyser.frequencyBinCount);
      vsAnalyser.getByteTimeDomainData(buf);
      const W = canvas.width, H = canvas.height;
      ctx2d.clearRect(0, 0, W, H);
      ctx2d.beginPath();
      ctx2d.strokeStyle = getComputedStyle(document.documentElement).getPropertyValue('--primary').trim() || '#781232';
      ctx2d.lineWidth = 2.5;
      const slice = W / buf.length;
      let x = 0;
      buf.forEach((v, i) => {
        const y = (v / 128) * H / 2;
        i === 0 ? ctx2d.moveTo(x, y) : ctx2d.lineTo(x, y);
        x += slice;
      });
      ctx2d.stroke();
    }

    function stopLiveStream() {
      if (vsStream) { vsStream.getTracks().forEach(t => t.stop()); vsStream = null; }
      if (vsLiveSrc) { try { vsLiveSrc.disconnect(); } catch(e){} vsLiveSrc = null; }
      cancelAnimationFrame(vsAnimRAF);
    }

    if (recBtn) {
      recBtn.addEventListener('click', async () => {
        if (vsMR && vsMR.state === 'recording') {
          vsMR.stop(); return;
        }
        if (!navigator.mediaDevices || !window.MediaRecorder) {
          return AlertD({ title: 'Recording not available', text: 'Voice recording needs a modern browser and microphone access.', icon: 'mic_off' });
        }
        try {
          vsChunks = []; vsBlob = null;
          vsStream = await navigator.mediaDevices.getUserMedia({ audio: true });

          // Live waveform via Web Audio analyser
          if (!vsAudioCtx || vsAudioCtx.state === 'closed') vsAudioCtx = new (window.AudioContext || window.webkitAudioContext)();
          vsAnalyser = vsAudioCtx.createAnalyser(); vsAnalyser.fftSize = 512;
          vsLiveSrc = vsAudioCtx.createMediaStreamSource(vsStream);
          vsLiveSrc.connect(vsAnalyser);
          drawLiveWave();

          vsMR = new MediaRecorder(vsStream);
          vsMR.ondataavailable = e => vsChunks.push(e.data);
          vsMR.onstop = () => {
            clearInterval(vsTimerTk);
            stopLiveStream();
            cancelAnimationFrame(vsAnimRAF);
            const mime = vsMR.mimeType || 'audio/webm';
            vsBlob = new Blob(vsChunks, { type: mime });
            recBtn.classList.remove('recording');
            setRecIcon(false);
            recLabel.textContent = 'Record again';
            recStatus.textContent = 'Recorded ' + fmtTime(vsRecSeconds) + ' — listen back or apply effects below.';
            saveBtn.disabled = false;
            showTab('playback');
          };
          vsMR.start();
          vsRecSeconds = 0;
          recBtn.classList.add('recording');
          setRecIcon(true);
          recLabel.textContent = 'Stop';
          recStatus.textContent = '';
          vsTimerTk = setInterval(() => {
            vsRecSeconds++;
            timerEl.textContent = fmtTime(vsRecSeconds) + ' / 0:30';
            if (vsRecSeconds >= 30) vsMR.stop();
          }, 1000);
        } catch(err) {
          AlertD({ title: 'Microphone access needed', text: 'Please allow microphone access, then try again.', icon: 'mic_off' });
        }
      });
    }

    // ---- Playback ----
    const playBtn   = $('#vsPlayBtn');
    const seekBack  = $('#vsSeekBackBtn');
    const seekFwd   = $('#vsSeekFwdBtn');
    const fillEl    = $('#vsPlayFill');
    const thumbEl   = $('#vsPlayThumb');
    const curEl     = $('#vsCurrentTime');
    const durEl     = $('#vsDuration');
    const pbBar     = $('#vsPlaybackBar');

    function refreshPlayback() {
      if (!vsBlob) return;
      if (vsAudio) { vsAudio.pause(); vsAudio.src = ''; }
      vsSourceNode = null;
      setPlayIcon(false);
      const url = URL.createObjectURL(vsBlob);
      vsAudio = new Audio(url);
      vsAudio.preservesPitch = false; // allows pitch shift via detune trick
      applySpeed();
      applyPitch();
      vsAudio.onloadedmetadata = () => { durEl.textContent = fmtTime(vsAudio.duration); };
      vsAudio.ontimeupdate = updateProgress;
      vsAudio.onended = () => {
        if (playBtn) setPlayIcon(false);
        updateProgress();
      };
    }

    // Helper: toggle pre-rendered play/pause icons using display
    function setPlayIcon(playing) {
      if (!playBtn) return;
      const icPlay  = playBtn.querySelector('.vs-ic-play');
      const icPause = playBtn.querySelector('.vs-ic-pause');
      if (icPlay)  icPlay.style.display  = playing ? 'none' : '';
      if (icPause) icPause.style.display = playing ? '' : 'none';
    }
    // Helper: toggle record mic/stop icons
    function setRecIcon(recording) {
      if (!recBtn) return;
      recBtn.querySelectorAll('.vs-rec-icon').forEach((s, i) => { s.style.display = (i === 0) !== recording ? 'none' : ''; });
    }

    function updateProgress() {
      if (!vsAudio) return;
      const pct = vsAudio.duration ? (vsAudio.currentTime / vsAudio.duration) * 100 : 0;
      if (fillEl) fillEl.style.width = pct + '%';
      if (thumbEl) thumbEl.style.left = pct + '%';
      if (curEl) curEl.textContent = fmtTime(vsAudio.currentTime);
    }

    if (playBtn) {
      playBtn.addEventListener('click', () => {
        if (!vsAudio) return;
        if (vsAudio.paused) {
          applyEffectsOnPlay();
          vsAudio.play();
          setPlayIcon(true);
        } else {
          vsAudio.pause();
          setPlayIcon(false);
        }
      });
    }
    if (seekBack) seekBack.addEventListener('click', () => { if (vsAudio) vsAudio.currentTime = Math.max(0, vsAudio.currentTime - 5); });
    if (seekFwd)  seekFwd.addEventListener('click',  () => { if (vsAudio) vsAudio.currentTime = Math.min(vsAudio.duration || 0, vsAudio.currentTime + 5); });

    // Click-to-seek on progress bar
    if (pbBar) {
      pbBar.addEventListener('click', e => {
        if (!vsAudio || !vsAudio.duration) return;
        const rect = pbBar.getBoundingClientRect();
        const pct  = (e.clientX - rect.left) / rect.width;
        vsAudio.currentTime = pct * vsAudio.duration;
      });
    }

    // ---- Effects ----
    const speedRange = $('#vsSpeed');
    const pitchRange = $('#vsPitch');
    const speedVal   = $('#vsSpeedVal');
    const pitchVal   = $('#vsPitchVal');
    const warmthChk  = $('#vsWarmth');
    const echoChk    = $('#vsEcho');
    const reverbChk  = $('#vsReverb');

    function applySpeed() {
      if (vsAudio) vsAudio.playbackRate = vsSpeedV;
    }
    function applyPitch() {
      // Pitch via detune: requires AudioBufferSourceNode which we approximate by
      // setting playbackRate combined with preservesPitch=false for most browsers
      // Real detune needs AudioWorklet; here we use a simple rate + pitch label
      if (vsAudio) {
        // Crude approximation: each semitone ~6% playback rate shift layered
        const semitones = vsPitchV / 100;
        const pitchFactor = Math.pow(2, semitones / 12);
        vsAudio.playbackRate = vsSpeedV * pitchFactor;
      }
    }

    function applyEffectsOnPlay() {
      // For simple browser-compatible effects we use HTMLAudioElement + Web Audio
      if (!vsAudio) return;
      try {
        if (!vsAudioCtx || vsAudioCtx.state === 'closed') vsAudioCtx = new (window.AudioContext || window.webkitAudioContext)();
        if (vsAudioCtx.state === 'suspended') vsAudioCtx.resume();
        // Build chain: source → lowShelf (warmth) → gain → delay (echo) → convolver (reverb) → dest
        if (!vsSourceNode) {
          vsSourceNode = vsAudioCtx.createMediaElementSource(vsAudio);
          vsGain       = vsAudioCtx.createGain(); vsGain.gain.value = 1;
          vsLowShelf   = vsAudioCtx.createBiquadFilter(); vsLowShelf.type = 'lowshelf'; vsLowShelf.frequency.value = 320;
          vsDelay      = vsAudioCtx.createDelay(0.6);     vsDelay.delayTime.value = 0.3;
          vsDryGain    = vsAudioCtx.createGain();          vsDryGain.gain.value = 1;
          vsWetGain    = vsAudioCtx.createGain();          vsWetGain.gain.value = 0;

          // Create a simple reverb impulse
          vsConvolver  = vsAudioCtx.createConvolver();
          const impLen = vsAudioCtx.sampleRate * 2;
          const impBuf = vsAudioCtx.createBuffer(2, impLen, vsAudioCtx.sampleRate);
          for (let ch = 0; ch < 2; ch++) {
            const d = impBuf.getChannelData(ch);
            for (let i = 0; i < impLen; i++) d[i] = (Math.random() * 2 - 1) * Math.pow(1 - i / impLen, 2.5);
          }
          vsConvolver.buffer = impBuf;

          // Wire: src → lowShelf → vsDryGain → dest (dry path)
          //                      → vsDelay  → vsWetGain → dest (echo path)
          //                      → vsConvolver → vsWetGain (reverb shares wet gain)
          vsSourceNode.connect(vsLowShelf);
          vsLowShelf.connect(vsDryGain);
          vsDryGain.connect(vsAudioCtx.destination);
          vsLowShelf.connect(vsDelay);
          vsDelay.connect(vsWetGain);
          vsLowShelf.connect(vsConvolver);
          vsConvolver.connect(vsWetGain);
          vsWetGain.connect(vsAudioCtx.destination);
        }
        // Apply current toggles
        vsLowShelf.gain.value = vsWarmthOn ? 8 : 0;
        vsWetGain.gain.value  = (vsEchoOn || vsReverbOn) ? 0.45 : 0;
        vsDryGain.gain.value  = (vsEchoOn || vsReverbOn) ? 0.6 : 1;
        vsDelay.delayTime.value = vsEchoOn ? 0.28 : 0;
      } catch(e) { /* graceful degrade */ }
    }

    if (speedRange) {
      speedRange.addEventListener('input', () => {
        vsSpeedV = speedRange.value / 100;
        speedVal.textContent = vsSpeedV.toFixed(1) + '×';
        applySpeed();
      });
    }
    if (pitchRange) {
      pitchRange.addEventListener('input', () => {
        vsPitchV = parseInt(pitchRange.value, 10);
        const st = (vsPitchV / 100).toFixed(1);
        pitchVal.textContent = (vsPitchV >= 0 ? '+' : '') + st + ' st';
        applyPitch();
      });
    }
    if (warmthChk) warmthChk.addEventListener('change', () => { vsWarmthOn = warmthChk.checked; applyEffectsOnPlay(); });
    if (echoChk)   echoChk.addEventListener('change',   () => { vsEchoOn   = echoChk.checked;   applyEffectsOnPlay(); });
    if (reverbChk) reverbChk.addEventListener('change', () => { vsReverbOn = reverbChk.checked;  applyEffectsOnPlay(); });

    // Vocal presets
    $$('.vs-preset').forEach(btn => {
      btn.addEventListener('click', () => {
        $$('.vs-preset').forEach(b => b.classList.remove('on'));
        btn.classList.add('on');
        const p = btn.dataset.preset;
        const presets = {
          natural: { speed: 100, pitch: 0,    warmth: false, echo: false, reverb: false },
          warm:    { speed: 95,  pitch: -50,  warmth: true,  echo: false, reverb: false },
          echo:    { speed: 100, pitch: 0,    warmth: false, echo: true,  reverb: false },
          studio:  { speed: 100, pitch: 0,    warmth: true,  echo: false, reverb: true  },
          phone:   { speed: 100, pitch: 200,  warmth: false, echo: false, reverb: false }
        };
        const cfg = presets[p] || presets.natural;
        speedRange.value = cfg.speed;   vsSpeedV = cfg.speed / 100;  speedVal.textContent = vsSpeedV.toFixed(1) + '×';
        pitchRange.value = cfg.pitch;   vsPitchV = cfg.pitch;        pitchVal.textContent = (vsPitchV >= 0 ? '+' : '') + (vsPitchV / 100).toFixed(1) + ' st';
        warmthChk.checked = cfg.warmth; vsWarmthOn = cfg.warmth;
        echoChk.checked   = cfg.echo;   vsEchoOn   = cfg.echo;
        reverbChk.checked = cfg.reverb; vsReverbOn = cfg.reverb;
        applySpeed(); applyPitch(); applyEffectsOnPlay();
      });
    });

    // ---- Re-record ----
    if (reRecBtn) {
      reRecBtn.addEventListener('click', () => {
        if (vsAudio) { vsAudio.pause(); vsAudio = null; }
        vsBlob = null; vsSourceNode = null; // force new audio graph
        saveBtn.disabled = true;
        showTab('record');
        resetRecordUI();
      });
    }

    // ---- Save intro ----
    if (saveBtn) {
      saveBtn.addEventListener('click', () => {
        if (!vsBlob || !voiceFile) return;
        const ext  = (vsBlob.type || '').includes('mp4') ? 'mp4' : (vsBlob.type || '').includes('ogg') ? 'ogg' : 'webm';
        const dt   = new DataTransfer();
        dt.items.add(new File([vsBlob], 'intro.' + ext, { type: vsBlob.type }));
        voiceFile.files = dt.files;
        if (voiceSt) voiceSt.textContent = 'Voice intro ready — save your profile to keep it.';
        voiceRecBtn.textContent = 'Re-record voice intro';
        later('Voice intro ready! Save your profile below.', 'success');
        closeStudio();
      });
    }
  })();

  /* ============================================================
     Responsive Custom Select Picker (replaces native OS dropdowns)
     ============================================================ */
  (function () {
    const selects = $$('select.input');
    if (!selects.length) return;

    let activeClose = null;
    function closeAll() { if (activeClose) { activeClose(); activeClose = null; } }
    document.addEventListener('keydown', e => { if (e.key === 'Escape') closeAll(); });

    selects.forEach(sel => {
      if (sel.dataset.csInit) return;
      sel.dataset.csInit = '1';

      const wrap = document.createElement('div');
      wrap.className = 'cs-wrap' + (sel.style.width === 'auto' ? ' cs-auto' : '');
      sel.parentNode.insertBefore(wrap, sel);
      wrap.appendChild(sel);
      sel.classList.add('cs-native');
      sel.tabIndex = -1;

      const trig = document.createElement('button');
      trig.type = 'button';
      trig.className = 'input cs-trigger';
      if (sel.style.padding) trig.style.padding = sel.style.padding;
      if (sel.style.fontSize) trig.style.fontSize = sel.style.fontSize;
      trig.setAttribute('aria-haspopup', 'listbox');
      trig.setAttribute('aria-expanded', 'false');
      trig.innerHTML = '<span class="cs-val"></span><span class="material-symbols-outlined cs-chev" aria-hidden="true">expand_more</span>';
      wrap.appendChild(trig);

      const valSpan = trig.querySelector('.cs-val');
      const syncLabel = () => {
        const opt = sel.options[sel.selectedIndex];
        valSpan.textContent = opt ? opt.textContent : '';
      };
      syncLabel();

      sel.addEventListener('change', () => setTimeout(syncLabel, 50));
      sel.addEventListener('sync-cs', syncLabel);
      sel.form?.addEventListener('reset', () => setTimeout(syncLabel, 0));
      new MutationObserver(syncLabel).observe(sel, { childList: true });

      trig.addEventListener('click', e => {
        e.stopPropagation();
        if (wrap.classList.contains('open')) { closeAll(); return; }
        closeAll();

        const isMobile = window.innerWidth <= 768;
        const fieldLabel = sel.closest('.field, .fld, .df-sec')?.querySelector('.f, label, .df-t')?.textContent?.trim() || sel.getAttribute('aria-label') || 'Select an option';

        if (isMobile) {
          const back = document.createElement('div');
          back.className = 'cs-sheet-back';
          const sheet = document.createElement('div');
          sheet.className = 'cs-sheet';
          sheet.setAttribute('role', 'listbox');
          sheet.innerHTML = `<div class="cs-sheet-head"><b>${esc(fieldLabel)}</b><button type="button" class="icon-btn cs-sheet-x" aria-label="Close"><span class="material-symbols-outlined">close</span></button></div><div class="cs-sheet-list"></div>`;
          const list = sheet.querySelector('.cs-sheet-list');
          [...sel.options].forEach((opt, idx) => {
            if (opt.disabled) return;
            const item = document.createElement('button');
            item.type = 'button';
            item.className = 'cs-opt' + (idx === sel.selectedIndex ? ' sel' : '');
            item.setAttribute('role', 'option');
            item.innerHTML = `<span>${esc(opt.textContent)}</span>${idx === sel.selectedIndex ? '<span class="material-symbols-outlined cs-chk">check</span>' : ''}`;
            item.addEventListener('click', () => {
              sel.selectedIndex = idx;
              syncLabel();
              sel.dispatchEvent(new Event('change', { bubbles: true }));
              closeAll();
            });
            list.appendChild(item);
          });
          back.appendChild(sheet);
          document.body.appendChild(back);
          const selEl = list.querySelector('.cs-opt.sel');
          if (selEl) selEl.scrollIntoView({ block: 'nearest' });
          requestAnimationFrame(() => back.classList.add('open'));
          trig.setAttribute('aria-expanded', 'true');
          wrap.classList.add('open');

          const cleanup = () => {
            back.classList.remove('open');
            wrap.classList.remove('open');
            trig.setAttribute('aria-expanded', 'false');
            setTimeout(() => back.remove(), 180);
          };
          back.addEventListener('click', ev => { if (ev.target === back || ev.target.closest('.cs-sheet-x')) closeAll(); });
          activeClose = cleanup;
        } else {
          const menu = document.createElement('div');
          menu.className = 'cs-menu';
          menu.setAttribute('role', 'listbox');
          [...sel.options].forEach((opt, idx) => {
            if (opt.disabled) return;
            const item = document.createElement('button');
            item.type = 'button';
            item.className = 'cs-opt' + (idx === sel.selectedIndex ? ' sel' : '');
            item.setAttribute('role', 'option');
            item.innerHTML = `<span>${esc(opt.textContent)}</span>${idx === sel.selectedIndex ? '<span class="material-symbols-outlined cs-chk">check</span>' : ''}`;
            item.addEventListener('click', () => {
              sel.selectedIndex = idx;
              syncLabel();
              sel.dispatchEvent(new Event('change', { bubbles: true }));
              closeAll();
            });
            menu.appendChild(item);
          });
          wrap.appendChild(menu);
          wrap.classList.add('open');
          trig.setAttribute('aria-expanded', 'true');
          const selEl = menu.querySelector('.cs-opt.sel');
          if (selEl) selEl.scrollIntoView({ block: 'nearest' });

          const onDoc = ev => { if (!wrap.contains(ev.target)) closeAll(); };
          setTimeout(() => document.addEventListener('click', onDoc), 0);
          activeClose = () => {
            document.removeEventListener('click', onDoc);
            wrap.classList.remove('open');
            trig.setAttribute('aria-expanded', 'false');
            menu.remove();
          };
        }
      });
    });
  })();
})();

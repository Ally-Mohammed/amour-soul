/* Amour & Soul: messenger. Polling chat with grouping, day separators, voice notes, search and details panel. */
(() => {
  const mx = document.getElementById('mx'); if (!mx) return;
  const AS = window.AS, BASE = document.body.dataset.base || '', esc = AS.esc;
  const $ = (s, r = document) => r.querySelector(s), $$ = (s, r = document) => [...r.querySelectorAll(s)];

  /* ---------- conversation list: search, unread filter, open latest on desktop ---------- */
  const list = $('#threadList'), none = $('#threadNone'); let filter = 'all', term = '';
  function applyFilter() {
    const items = $$('.mx-thread', list); let shown = 0;
    items.forEach(t => { const ok = (!term || t.dataset.name.includes(term)) && (filter === 'all' || t.dataset.unread === '1'); t.hidden = !ok; if (ok) shown++; });
    if (none) none.hidden = shown > 0 || !items.length;
  }
  $('#threadSearch')?.addEventListener('input', e => { term = e.target.value.trim().toLowerCase(); applyFilter(); });
  $$('.mx-tabs button').forEach(b => b.addEventListener('click', () => { filter = b.dataset.f; $$('.mx-tabs button').forEach(x => x.classList.toggle('on', x === b)); applyFilter(); }));
  if (mx.classList.contains('no-cur') && innerWidth >= 900 && !new URL(location.href).searchParams.get('with')) { const f = $('.mx-thread', list); if (f) { location.replace(f.href); return; } }

  /* ---------- details panel ---------- */
  const aside = $('#chatAside'), back = $('#sheetBack');
  async function refreshDetails() {
    if (!aside) return;
    const chatEl = $('#msgs');
    const withId = chatEl ? +chatEl.dataset.with : 0;
    if (!withId) return;
    const d = await AS.api('chat_partner_details', { with: withId });
    if (!d || d.error) return;
    const ph = $('#infoPhoto');
    if (ph) {
      if (d.photo) {
        ph.style.background = `url('${d.photo}') center/cover no-repeat`;
        ph.textContent = '';
      } else {
        ph.style.background = `linear-gradient(150deg,${d.tone[0]},${d.tone[1]})`;
        ph.textContent = d.initial || '';
      }
    }
    const nm = $('#infoName');
    if (nm) nm.innerHTML = `${esc(d.name)}, ${d.age}${d.verified ? ' <span class="material-symbols-outlined vf" style="font-variation-settings:\'FILL\' 1">verified</span>' : ''}`;
    const sub = $('#infoSub');
    if (sub) sub.textContent = d.occupation || d.city || '';
    const meta = $('#infoMeta');
    if (meta) meta.textContent = `${d.active_text} · ${d.city}${d.area ? ', ' + d.area : ''}`;
    const vibe = $('#infoVibe');
    if (vibe) { vibe.textContent = d.vibe || ''; vibe.hidden = !d.vibe; }
    const bio = $('#infoBio');
    if (bio) { bio.innerHTML = d.bio ? `&ldquo;${esc(d.bio)}&rdquo;` : ''; bio.hidden = !d.bio; }
    const comp = $('#infoCompat');
    if (comp && d.compat) {
      const rows = [['Core values', d.compat.values], ['Chemistry', d.compat.comm], ['Future', d.compat.goals]]
        .map(([l, v]) => `<div class="row between small"><span>${l}</span><b>${v}%</b></div><div class="bar"><i data-w="${v}" style="width:${v}%"></i></div>`).join('');
      const chips = d.compat.shared && d.compat.shared.length
        ? `<div class="row" style="flex-wrap:wrap;gap:.3rem;margin-top:.6rem">${d.compat.shared.map(s => `<span class="chip sel">${esc(s)}</span>`).join('')}</div>` : '';
      comp.innerHTML = `<div class="info-t">Compatibility</div>${rows}${chips}`;
    }
    const waBox = $('#infoWa');
    if (waBox && d.wa) {
      const fn = esc((d.name || '').split(' ')[0]);
      let waHtml = '<div class="info-t">WhatsApp</div>';
      if (d.wa.me && d.wa.them) waHtml += '<p class="small muted">Connected. Either of you can stop sharing at any time.</p><button class="btn btn-glass btn-sm btn-block" data-wa-revoke>Stop sharing numbers</button>';
      else if (d.wa.me) waHtml += `<p class="small muted">Request sent. Numbers unlock only when ${fn} agrees.</p><button class="btn btn-glass btn-sm btn-block" disabled>Waiting for their yes</button>`;
      else if (d.wa.them) waHtml += `<p class="small muted">${fn} asked to continue on WhatsApp.</p><button class="btn btn-wa btn-sm btn-block" data-wa>Agree to share numbers</button>`;
      else waHtml += '<p class="small muted">Numbers are shared only when both of you say yes.</p><button class="btn btn-wa btn-sm btn-block" data-wa>Continue on WhatsApp</button>';
      waBox.innerHTML = waHtml;
    }
    const pinBtn = $('#pinBtn');
    if (pinBtn) { pinBtn.dataset.pinned = d.is_pinned ? '1' : '0'; }
    const muteBtn = $('#muteBtn');
    if (muteBtn) { muteBtn.dataset.muted = d.is_muted ? '1' : '0'; }
  }
  const setInfo = on => { aside?.classList.toggle('open', on); back?.classList.toggle('open', on); if (on) refreshDetails(); };
  $('#infoBtn')?.addEventListener('click', () => setInfo(!aside.classList.contains('open')));
  $('#infoClose')?.addEventListener('click', () => setInfo(false)); back?.addEventListener('click', () => setInfo(false));
  document.addEventListener('keydown', e => { if (e.key === 'Escape' && !document.querySelector('.dlgwrap.open,.modal.open')) setInfo(false); });
  requestAnimationFrame(() => $$('.bar i[data-w]', aside || document).forEach(i => i.style.width = i.dataset.w + '%'));

  /* ---------- thread ---------- */
  const chat = $('#msgs'); if (!chat) return;
  const WITH = +chat.dataset.with, typing = $('#typing'), inp = $('#msgIn');
  let last = +chat.dataset.last || 0, lastDay = chat.dataset.day || '', lastFrom = +chat.dataset.from || 0, lastTs = +chat.dataset.ts || 0, tTimer;
  const near = () => chat.scrollHeight - chat.scrollTop - chat.clientHeight < 160;
  const bottom = smooth => chat.scrollTo({ top: chat.scrollHeight, behavior: smooth ? 'smooth' : 'auto' });
  bottom(false); setTimeout(() => bottom(false), 250);
  function dayLabel(d) {
    const t = new Date(d + 'T00:00:00'), now = new Date(), y = new Date(now.getFullYear(), now.getMonth(), now.getDate() - 1), td = new Date(now.getFullYear(), now.getMonth(), now.getDate());
    if (+t === +td) return 'Today'; if (+t === +y) return 'Yesterday'; return t.toLocaleDateString(undefined, { weekday: 'long', day: 'numeric', month: 'long' });
  }
  function bubble(m, first) {
    if (m.kind === 'system') return `<div class="sys" data-id="${m.id}">${esc(m.body)}</div>`;
    if (m.kind === 'date') return `<div class="dwrap" data-id="${m.id}">${m.card || ''}</div>`;
    let inner;
    const mediaSrc = (dir, v) => (!v ? '' : (/^(https?:|\/\/|data:)/i.test(v) ? v : `${BASE}/uploads/${dir}/${v}`));
    if (m.kind === 'voice') inner = `<div class="voice" data-voice data-src="${esc(mediaSrc('voice', m.media))}" style="background:rgba(255,255,255,.55);color:var(--text)"><button class="pl"><span class="material-symbols-outlined" style="font-variation-settings:'FILL' 1">play_arrow</span></button><div class="tx"><b>Voice note</b><span>${m.duration || 0}s</span></div><span class="wave">${Array.from({ length: 12 }, (_, i) => `<i style="--h:${6 + (i * 7) % 15}px;--i:${i}"></i>`).join('')}</span></div>`;
    else if (m.kind === 'image') inner = `<img class="pic" src="${esc(mediaSrc('chat', m.media))}" alt="Photo">`;
    else inner = esc(m.body).replace(/\n/g, '<br>');
    return `<div class="bub ${m.mine ? 'out' : 'in'}${first ? ' first' : ''}" data-id="${m.id}">${m.mine ? `<button class="unsend" data-unsend="${m.id}" title="Unsend" aria-label="Unsend"><span class="material-symbols-outlined">close</span></button>` : ''}${inner}<div class="meta">${esc(m.time)}${m.mine ? '<span class="material-symbols-outlined rd" style="font-size:14px">done</span>' : ''}</div></div>`;
  }
  function append(m) {
    if ($(`[data-id="${m.id}"]`, chat)) return;
    $('.mx-hello', chat)?.remove();
    let html = '';
    if (m.day && m.day !== lastDay) { html += `<div class="day-sep">${esc(dayLabel(m.day))}</div>`; lastFrom = 0; lastDay = m.day; }
    const isChat = ['text', 'voice', 'image'].includes(m.kind), grouped = isChat && m.from === lastFrom && (m.ts - lastTs) < 300;
    html += bubble(m, !grouped); lastFrom = isChat ? m.from : 0; lastTs = m.ts; typing.insertAdjacentHTML('beforebegin', html);
  }
  let polling = false;
  async function poll() {
    if (polling || document.hidden) return; polling = true;
    const r = await AS.api('poll', { with: WITH, after: last }); polling = false; if (r.error) return;
    const stick = near(); let mineNew = false;
    r.messages.forEach(m => { append(m); last = Math.max(last, m.id); if (m.mine) mineNew = true; });
    if (r.messages.length && (stick || mineNew)) bottom(true);
    typing.classList.toggle('on', r.typing); if (r.typing && stick) bottom(true);
    (r.read || []).forEach(id => { const b = $(`.bub[data-id="${id}"] .rd`, chat); if (b) { b.textContent = 'done_all'; b.style.color = 'var(--blush)'; } });
  }
  setInterval(poll, 2500); document.addEventListener('visibilitychange', poll); poll();

  async function send(text) {
    text = (text ?? inp.value).trim(); if (!text) return; inp.value = '';
    const r = await AS.api('send', { to: WITH, body: text }); if (r.error) return AS.fail(r); poll();
  }
  $('#sendBtn').addEventListener('click', () => send());
  inp.addEventListener('keydown', e => { if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); send(); } else { clearTimeout(tTimer); tTimer = setTimeout(() => AS.api('typing', { to: WITH }), 300); } });
  $$('.quick button[data-say]').forEach(b => b.addEventListener('click', () => send(b.dataset.say)));
  $('#imgBtn').addEventListener('click', () => $('#imgIn').click());
  $('#imgIn').addEventListener('change', async e => {
    const f = e.target.files[0]; if (!f) return;
    e.target.value = '';

    /* If Photo Studio is available, open it before sending */
    if (window.openPhotoStudio) {
      window.openPhotoStudio(f, async ({ blob }) => {
        const editedFile = new File([blob], f.name, { type: blob.type || 'image/jpeg' });
        const fd = new FormData(); fd.append('to', WITH); fd.append('kind', 'image'); fd.append('file', editedFile);
        const r = await AS.api('send_media', fd); if (r.error) AS.fail(r); else AS.toast('Photo sent.'); poll();
      });
    } else {
      /* Fallback: send directly */
      const fd = new FormData(); fd.append('to', WITH); fd.append('kind', 'image'); fd.append('file', f);
      const r = await AS.api('send_media', fd); if (r.error) AS.fail(r); else AS.toast('Photo sent.'); poll();
    }
  });

  /* ---------- voice notes ---------- */
  let rec, chunks = [], t0, tick; const mic = $('#micBtn');
  mic.addEventListener('click', async () => {
    if (rec && rec.state === 'recording') return rec.stop();
    if (!navigator.mediaDevices || !window.MediaRecorder) return AS.alert({ title: 'Recording is not available', text: 'Voice recording needs a modern browser and a secure connection (HTTPS, or localhost while testing).', icon: 'mic_off' });
    try {
      const s = await navigator.mediaDevices.getUserMedia({ audio: true }); rec = new MediaRecorder(s); chunks = []; t0 = Date.now();
      rec.ondataavailable = e => chunks.push(e.data);
      rec.onstop = async () => {
        clearInterval(tick); mic.classList.remove('rec'); mic.innerHTML = '<span class="material-symbols-outlined">mic</span>'; s.getTracks().forEach(t => t.stop());
        const dur = Math.round((Date.now() - t0) / 1000); if (dur < 1) return;
        const ext = (rec.mimeType || '').includes('mp4') ? 'mp4' : (rec.mimeType || '').includes('ogg') ? 'ogg' : 'webm';
        const fd = new FormData(); fd.append('to', WITH); fd.append('kind', 'voice'); fd.append('duration', dur); fd.append('file', new File([new Blob(chunks, { type: rec.mimeType })], 'v.' + ext));
        const r = await AS.api('send_media', fd); if (r.error) AS.fail(r); else AS.toast('Voice note sent.'); poll();
      };
      rec.start(); mic.classList.add('rec');
      tick = setInterval(() => { const sec = Math.round((Date.now() - t0) / 1000); mic.textContent = sec + 's'; if (sec >= 60) rec.stop(); }, 500);
    } catch (e) { AS.alert({ title: 'Microphone access needed', text: 'Please allow microphone access in your browser to record, then try again.', icon: 'mic_off' }); }
  });

  /* ---------- WhatsApp consent, pin, mute, privacy, delete, block ---------- */
  const moreBtn = $('#chatMoreBtn'), moreMenu = $('#chatMoreMenu');
  if (moreBtn && moreMenu) {
    moreBtn.addEventListener('click', e => {
      e.stopPropagation();
      $$('.menu.open').forEach(m => { if (m !== moreMenu) m.classList.remove('open'); });
      moreMenu.classList.toggle('open');
    });
    document.addEventListener('click', e => { if (!moreMenu.contains(e.target)) moreMenu.classList.remove('open'); });
  }

  document.addEventListener('click', async e => {
    const wa = e.target.closest('[data-wa]');
    if (wa) {
      const r = await AS.api('wa_consent', { partner: WITH }); if (r.error) return AS.fail(r);
      if (r.both && r.link) { window.open(r.link, '_blank', 'noopener'); AS.later('Both agreed. WhatsApp is unlocked.', 'success', 'Connected'); location.reload(); }
      else if (r.both) AS.alert({ title: 'Almost there', text: 'You both agreed, but this person has not added a WhatsApp number yet.', icon: 'info' });
      else { AS.later('Request sent. The number unlocks when they agree.', 'info'); location.reload(); }
    }
    if (e.target.closest('[data-wa-revoke]')) {
      if (!await AS.confirm({ title: 'Stop sharing on WhatsApp?', text: 'Your number will no longer be available to this person. You can start again any time.', confirmText: 'Stop sharing', danger: true, icon: 'link_off' })) return;
      await AS.api('wa_revoke', { partner: WITH }); AS.later('WhatsApp sharing has been revoked.', 'info'); location.reload();
    }
    const pinEl = e.target.closest('[data-pin-chat]');
    if (pinEl) {
      moreMenu?.classList.remove('open');
      const on = pinEl.dataset.pinned !== '1';
      if (!await AS.confirm({ title: on ? 'Pin this conversation?' : 'Unpin this conversation?', text: on ? 'This chat will stay pinned at the top of your inbox.' : 'This chat will return to its normal chronological position.', confirmText: on ? 'Pin chat' : 'Unpin chat', icon: 'push_pin' })) return;
      const r = await AS.api('pin', { partner: WITH, on: on ? 1 : '' }); if (r.error) return AS.fail(r);
      AS.later(on ? 'Conversation pinned to top.' : 'Conversation unpinned.', 'info'); location.reload();
    }
    const muteEl = e.target.closest('[data-mute-chat]');
    if (muteEl) {
      moreMenu?.classList.remove('open');
      const on = muteEl.dataset.muted !== '1';
      if (!await AS.confirm({ title: on ? 'Mute this conversation?' : 'Unmute this conversation?', text: on ? 'You will stop seeing unread badges for this chat. You will still receive their messages and can unmute any time.' : 'Unread badges and notifications for this conversation will resume.', confirmText: on ? 'Mute' : 'Unmute', icon: on ? 'notifications_off' : 'notifications_active' })) return;
      const r = await AS.api('mute', { partner: WITH, on: on ? 1 : '' }); if (r.error) return AS.fail(r);
      AS.later(on ? 'Conversation muted.' : 'Conversation unmuted.', 'info'); location.reload();
    }
    if (e.target.closest('[data-block-chat]')) {
      moreMenu?.classList.remove('open');
      if (await AS.blockFlow(WITH, ($('.mx-head .who b') || {}).textContent?.trim())) location.href = BASE + '/messages.php';
    }
    if (e.target.closest('[data-delete-chat]')) {
      moreMenu?.classList.remove('open');
      const partnerName = ($('.mx-head .who b') || {}).textContent?.trim() || 'this person';
      if (!await AS.confirm({ title: 'Delete conversation?', text: `This clears your chat history with ${partnerName} and removes it from your inbox until a new message arrives.`, confirmText: 'Delete chat', danger: true, icon: 'delete' })) return;
      const r = await AS.api('delete_chat', { partner: WITH }); if (r.error) return AS.fail(r);
      AS.later('Conversation deleted.', 'info'); location.href = BASE + '/messages.php';
    }
  });
  const inc = $('#incog'); inc?.addEventListener('change', async () => { const r = await AS.api('incognito', { on: inc.checked ? 1 : '' }); if (r.error) { inc.checked = false; AS.fail(r); } else AS.toast(inc.checked ? 'Incognito read receipts are on.' : 'Read receipts are visible again.', 'info'); });

  /* ---------- Chat Window Customization Studio ---------- */
  const mxMain = $('#mxMain'), ccModal = $('#chatCustomModal');
  if (mxMain && ccModal && window.__CHAT_PREFS) {
    let savedPrefs = { ...window.__CHAT_PREFS };
    let draft = { ...savedPrefs };
    let pendingFile = null, removeWall = false, previewObjUrl = null;

    const dimRange = $('#ccDim'), dimVal = $('#ccDimVal');
    const wallFile = $('#ccWallFile'), customChip = $('#ccCustomWallChip'), remWallBtn = $('#ccRemoveWall');

    function applyPrefs(p, previewUrl = null) {
      mxMain.dataset.ctheme = p.theme || 'default';
      mxMain.dataset.wall   = p.wallpaper || 'none';
      mxMain.dataset.bubble = p.bubble || 'rounded';
      mxMain.dataset.btn    = p.button || 'pill';
      mxMain.style.setProperty('--chat-dim', ((p.dim ?? 15) / 100).toFixed(2));
      const u = previewUrl || p.wallpaper_url || '';
      if (p.wallpaper === 'custom' && u) mxMain.style.setProperty('--chat-wall', `url('${u}')`);
      else mxMain.style.removeProperty('--chat-wall');
    }

    function syncStudioUI() {
      $$('#ccThemes .cc-sw').forEach(b => b.classList.toggle('on', b.dataset.val === draft.theme));
      $$('#ccWalls .cc-chip').forEach(b => b.classList.toggle('on', b.dataset.val === draft.wallpaper));
      $$('#ccBubbles .cc-chip').forEach(b => b.classList.toggle('on', b.dataset.val === draft.bubble));
      $$('#ccButtons .cc-chip').forEach(b => b.classList.toggle('on', b.dataset.val === draft.button));
      if (dimRange) dimRange.value = draft.dim;
      if (dimVal) dimVal.textContent = draft.dim + '%';
      const hasCustom = !!(previewObjUrl || (!removeWall && savedPrefs.wallpaper_url));
      if (customChip) customChip.hidden = !hasCustom;
      if (remWallBtn) remWallBtn.hidden = !hasCustom;
    }

    function revertDraft() {
      if (previewObjUrl) { URL.revokeObjectURL(previewObjUrl); previewObjUrl = null; }
      pendingFile = null; removeWall = false;
      draft = { ...savedPrefs };
      applyPrefs(savedPrefs);
    }

    document.addEventListener('click', e => {
      if (e.target.closest('[data-open-chat-custom]')) {
        moreMenu?.classList.remove('open');
        setInfo(false);
        draft = { ...savedPrefs }; pendingFile = null; removeWall = false;
        syncStudioUI();
        ccModal.classList.add('open');
      }
      if (ccModal.classList.contains('open') && (e.target === ccModal || e.target.closest('[data-close]'))) {
        ccModal.classList.remove('open');
        revertDraft();
      }
    });
    document.addEventListener('keydown', e => {
      if (e.key === 'Escape' && ccModal.classList.contains('open')) {
        ccModal.classList.remove('open');
        revertDraft();
      }
    });

    $('#ccThemes')?.addEventListener('click', e => {
      const b = e.target.closest('.cc-sw'); if (!b) return;
      draft.theme = b.dataset.val; syncStudioUI(); applyPrefs(draft, previewObjUrl);
    });
    $('#ccWalls')?.addEventListener('click', e => {
      const b = e.target.closest('.cc-chip'); if (!b) return;
      draft.wallpaper = b.dataset.val; syncStudioUI(); applyPrefs(draft, previewObjUrl);
    });
    $('#ccBubbles')?.addEventListener('click', e => {
      const b = e.target.closest('.cc-chip'); if (!b) return;
      draft.bubble = b.dataset.val; syncStudioUI(); applyPrefs(draft, previewObjUrl);
    });
    $('#ccButtons')?.addEventListener('click', e => {
      const b = e.target.closest('.cc-chip'); if (!b) return;
      draft.button = b.dataset.val; syncStudioUI(); applyPrefs(draft, previewObjUrl);
    });
    dimRange?.addEventListener('input', () => {
      draft.dim = parseInt(dimRange.value, 10) || 0;
      if (dimVal) dimVal.textContent = draft.dim + '%';
      applyPrefs(draft, previewObjUrl);
    });

    $('#ccUploadWall')?.addEventListener('click', () => wallFile?.click());
    wallFile?.addEventListener('change', () => {
      const f = wallFile.files[0]; if (!f) return;
      wallFile.value = '';
      if (previewObjUrl) URL.revokeObjectURL(previewObjUrl);
      pendingFile = f; removeWall = false;
      previewObjUrl = URL.createObjectURL(f);
      draft.wallpaper = 'custom';
      syncStudioUI();
      applyPrefs(draft, previewObjUrl);
    });
    remWallBtn?.addEventListener('click', async () => {
      if (!await AS.confirm({ title: 'Remove custom wallpaper?', text: 'Your uploaded wallpaper image will be cleared when you save.', confirmText: 'Remove', danger: true, icon: 'delete' })) return;
      if (previewObjUrl) { URL.revokeObjectURL(previewObjUrl); previewObjUrl = null; }
      pendingFile = null; removeWall = true;
      if (draft.wallpaper === 'custom') draft.wallpaper = 'none';
      syncStudioUI();
      applyPrefs(draft);
    });

    $('#ccSave')?.addEventListener('click', async () => {
      const fd = new FormData();
      fd.append('theme', draft.theme);
      fd.append('wallpaper', draft.wallpaper);
      fd.append('bubble', draft.bubble);
      fd.append('button', draft.button);
      fd.append('dim', draft.dim);
      if (pendingFile) fd.append('wallpaper_file', pendingFile);
      if (removeWall) fd.append('remove_wallpaper', '1');
      const r = await AS.api('chat_prefs_save', fd);
      if (r.error) return AS.fail(r);
      if (previewObjUrl) { URL.revokeObjectURL(previewObjUrl); previewObjUrl = null; }
      pendingFile = null; removeWall = false;
      savedPrefs = r.prefs; draft = { ...savedPrefs };
      applyPrefs(savedPrefs);
      ccModal.classList.remove('open');
      AS.toast('Chat style saved permanently.');
    });

    $('#ccReset')?.addEventListener('click', async () => {
      if (!await AS.confirm({ title: 'Reset chat appearance?', text: 'This will restore the default theme, bubbles, buttons and delete any saved wallpaper image.', confirmText: 'Reset to default', danger: true, icon: 'restart_alt' })) return;
      const r = await AS.api('chat_prefs_reset');
      if (r.error) return AS.fail(r);
      if (previewObjUrl) { URL.revokeObjectURL(previewObjUrl); previewObjUrl = null; }
      pendingFile = null; removeWall = false;
      savedPrefs = r.prefs; draft = { ...savedPrefs };
      syncStudioUI(); applyPrefs(savedPrefs);
      ccModal.classList.remove('open');
      AS.toast('Chat style reset to default.', 'info');
    });
  }
})();

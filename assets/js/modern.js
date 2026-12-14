/* Amour & Soul — v2 interactions: swipe deck, confetti, search, chat extras, PWA */
(() => {
  const B = document.body, BASE = B.dataset.base || '';
  const $ = (s, r = document) => r.querySelector(s), $$ = (s, r = document) => [...r.querySelectorAll(s)];
  const AS = window.AS; if (!AS) return;
  const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;

  /* ---------- Confetti on match ---------- */
  function confetti() {
    if (reduce) return;
    const c = document.createElement('canvas'); c.style.cssText = 'position:fixed;inset:0;z-index:300;pointer-events:none'; document.body.append(c);
    const x = c.getContext('2d'); c.width = innerWidth; c.height = innerHeight;
    const cols = ['#ff85a2', '#e07a5f', '#781232', '#ffd9de', '#e0b15c'];
    const ps = Array.from({ length: 140 }, () => ({ x: innerWidth / 2, y: innerHeight * .55, vx: (Math.random() - .5) * 16, vy: -Math.random() * 16 - 4, s: 5 + Math.random() * 6, r: Math.random() * 6, vr: (Math.random() - .5) * .3, c: cols[(Math.random() * 5) | 0] }));
    let f = 0; (function tick() { x.clearRect(0, 0, c.width, c.height); ps.forEach(p => { p.vy += .35; p.x += p.vx; p.y += p.vy; p.r += p.vr; x.save(); x.translate(p.x, p.y); x.rotate(p.r); x.fillStyle = p.c; x.fillRect(-p.s / 2, -p.s / 2, p.s, p.s * .6); x.restore(); }); if (++f < 120) requestAnimationFrame(tick); else c.remove(); })();
  }
  const mm = $('#matchModal');
  if (mm) new MutationObserver(() => { if (mm.classList.contains('open')) confetti(); }).observe(mm, { attributes: true, attributeFilter: ['class'] });

  /* ---------- Modals opened by [data-open] ---------- */
  document.addEventListener('click', e => { const o = e.target.closest('[data-open]'); if (o) $('#' + o.dataset.open)?.classList.add('open'); });

  /* ---------- App sidebar (drawer on small screens) ---------- */
  const side = $('#side'), sideBack = $('#sideBack');
  if (side) {
    const open = on => { side.classList.toggle('open', on); sideBack.classList.toggle('open', on); document.body.classList.toggle('no-scroll', on); };
    document.addEventListener('click', e => { if (e.target.closest('[data-side-toggle]')) open(!side.classList.contains('open')); else if (e.target === sideBack || (e.target.closest('.side-link') && innerWidth < 900)) open(false); });
    document.addEventListener('keydown', e => { if (e.key === 'Escape' && side.classList.contains('open')) open(false); });
  }

  /* ---------- Search palette ---------- */
  const sm = $('#searchModal'), si = $('#searchIn'), sr = $('#searchRes'), sc = $('#searchClear'); let sT, active = -1;
  const items = () => $$('.pal-item', sr);
  const setActive = i => { const l = items(); if (!l.length) return; active = (i + l.length) % l.length; l.forEach((x, k) => x.classList.toggle('active', k === active)); l[active].scrollIntoView({ block: 'nearest' }); };
  function showDefault() { sr.innerHTML = ''; sr.append($('#palDefault').content.cloneNode(true)); active = -1; }
  const openS = () => { sm.classList.add('open'); si.value = ''; sc.hidden = true; showDefault(); setTimeout(() => si.focus(), 60); };
  $$('[data-search]').forEach(b => b.addEventListener('click', openS));
  document.addEventListener('keydown', e => {
    if (!sm) return;
    if ((e.key === 'k' && (e.ctrlKey || e.metaKey)) || (e.key === '/' && !/input|textarea|select/i.test(e.target.tagName) && !document.querySelector('.modal.open,.dlgwrap.open'))) { e.preventDefault(); openS(); }
    if (!sm.classList.contains('open')) return;
    if (e.key === 'ArrowDown') { e.preventDefault(); setActive(active + 1); }
    if (e.key === 'ArrowUp') { e.preventDefault(); setActive(active - 1); }
    if (e.key === 'Enter' && items()[active]) { e.preventDefault(); location.href = items()[active].href; }
    if (e.key === 'Escape') $$('.modal.open').forEach(x => x.classList.remove('open'));
  });
  sc?.addEventListener('click', () => { si.value = ''; sc.hidden = true; showDefault(); si.focus(); });
  si?.addEventListener('input', () => {
    clearTimeout(sT); const v = si.value.trim(); sc.hidden = !v;
    if (v.length < 2) { showDefault(); return; }
    sT = setTimeout(async () => {
      const r = await AS.api('search', { q: v }); const it = r.items || []; if (si.value.trim() !== v) return;
      sr.innerHTML = it.length ? '<div class="pal-sec">Members</div>' + it.map(x => `<a class="pal-item row-item" href="${AS.esc(x.url)}">${x.photo ? `<img class="av" style="width:42px;height:42px" src="${AS.esc(x.photo)}" alt="">` : `<span class="av av-init" style="width:42px;height:42px;background:linear-gradient(135deg,#781232,#ff85a2)">${AS.esc(x.initial)}</span>`}<span class="grow"><b>${AS.esc(x.name)}, ${x.age}</b><small>${AS.esc(x.city)}</small></span><span class="material-symbols-outlined go">north_east</span></a>`).join('')
        : `<div class="pal-empty"><span class="material-symbols-outlined">search_off</span><b>No members found for "${AS.esc(v)}"</b><small>Try a city, a job or an interest like Coastal Walks.</small></div>`;
      active = -1; if (it.length) setActive(0);
    }, 200);
  });

  /* ---------- Profile gallery ---------- */
  function initGallery(root = document) {
    const gal = $('#gal', root);
    if (!gal || gal.__init) return;
    gal.__init = true;
    const imgs = $$('img', gal), dots = $$('.gal-dots i', gal); let i = 0;
    const go = n => { if (imgs.length < 2) return; i = (n + imgs.length) % imgs.length; imgs.forEach((m, k) => m.classList.toggle('on', k === i)); dots.forEach((d, k) => d.classList.toggle('on', k === i)); };
    $('.gal-nav.l', gal)?.addEventListener('click', e => { e.stopPropagation(); go(i - 1); });
    $('.gal-nav.r', gal)?.addEventListener('click', e => { e.stopPropagation(); go(i + 1); });
    gal.addEventListener('click', e => { if (e.target.closest('.gal-nav')) return; const r = gal.getBoundingClientRect(); go(e.clientX - r.left > r.width / 2 ? i + 1 : i - 1); });
  }
  initGallery();

  /* ---------- Global Profile Preview Drawer ([data-profile]) ---------- */
  const drawer = $('#drawer'), dBody = $('#drawerBody'), dBack = $('#drawerBack'); let openProfileId = 0;
  window.openProfile = async function(id) {
    id = parseInt(id, 10);
    if (!id) return;
    if (!drawer || !dBody || !dBack) {
      location.href = BASE + '/user.php?id=' + id;
      return;
    }
    openProfileId = id;
    drawer.classList.add('open');
    dBack.classList.add('open');
    drawer.setAttribute('aria-hidden', 'false');
    document.body.classList.add('no-scroll');
    dBody.innerHTML = '<div class="skel" style="height:65vh;margin:1rem;border-radius:1.2rem"></div>';
    try {
      const r = await fetch(BASE + '/user.php?id=' + id + '&partial=1', { credentials: 'same-origin' });
      if (!r.ok) throw new Error('Not found');
      dBody.innerHTML = await r.text();
      initGallery(dBody);
      requestAnimationFrame(() => $$('.bar i[data-w]', dBody).forEach(i => i.style.width = i.dataset.w + '%'));
    } catch (e) {
      dBody.innerHTML = '<div class="card empty" style="margin:2rem 1rem;padding:2.5rem 1rem;text-align:center">Could not load this profile preview.<br><br><a class="btn btn-primary btn-sm" href="' + BASE + '/user.php?id=' + id + '">View full profile</a></div>';
    }
  };

  const closeProfileDrawer = () => {
    if (!drawer) return;
    drawer.classList.remove('open');
    dBack?.classList.remove('open');
    drawer.setAttribute('aria-hidden', 'true');
    document.body.classList.remove('no-scroll');
  };

  if (dBack) dBack.addEventListener('click', closeProfileDrawer);
  document.addEventListener('keydown', e => {
    if (e.key === 'Escape' && drawer?.classList.contains('open') && !document.querySelector('.dlgwrap.open')) {
      closeProfileDrawer();
    }
  });

  if (drawer) {
    drawer.addEventListener('click', async e => {
      if (e.target.closest('[data-drawer-close]')) return closeProfileDrawer();
      const d = e.target.closest('[data-d]'), ice = e.target.closest('[data-ice]'), rep = e.target.closest('[data-report]');
      if (d || ice) {
        const act = ice ? 'like' : d.dataset.d, note = ice ? ice.dataset.ice : ($('#note', drawer) || {}).value || '';
        closeProfileDrawer();
        const r = await AS.api('swipe', { to: openProfileId, act, note });
        if (r.error) AS.fail(r);
        else if (r.matched) confetti();
      }
      if (rep && await AS.blockFlow(openProfileId, rep.dataset.report)) {
        closeProfileDrawer();
        location.reload();
      }
    });
  }

  // Global click delegator for any [data-profile]
  document.addEventListener('click', e => {
    const el = e.target.closest('[data-profile]');
    if (!el) return;
    const stage = $('#stage');
    if (!stage || !stage.contains(el)) {
      e.preventDefault();
      const uid = parseInt(el.dataset.profile, 10);
      if (uid) window.openProfile(uid);
    }
  });

  /* ---------- Chat extras ---------- */
  const chat = $('#msgs');
  if (chat) {
    const WITH = +chat.dataset.with;
    document.addEventListener('click', async e => {
      const pl = e.target.closest('[data-plan]'); if (pl) $('#dateModal').classList.add('open');
      const rs = e.target.closest('[data-date-resp]');
      if (rs) { const r = await AS.api('date_respond', { id: rs.dataset.id, resp: rs.dataset.dateResp }); if (r.error) return AS.fail(r); AS.later(r.accepted ? 'Date accepted. Add it to your calendar.' : 'You declined politely.', r.accepted ? 'success' : 'info', r.accepted ? 'Date confirmed' : ''); location.reload(); }
      const un = e.target.closest('[data-unsend]');
      if (un && await AS.confirm({ title: 'Unsend this message?', text: 'It will disappear for both of you.', confirmText: 'Unsend', danger: true, icon: 'undo' })) { const r = await AS.api('unsend', { id: un.dataset.unsend }); if (r.ok) { const b = un.closest('.bub'); b.outerHTML = '<div class="sys">Message unsent</div>'; } }
    });
    $('#dateForm')?.addEventListener('submit', async e => { e.preventDefault(); const fd = new FormData(e.target); fd.append('to', WITH); const r = await AS.api('date_propose', fd); if (r.error) return AS.fail(r); $('#dateModal').classList.remove('open'); e.target.reset(); AS.toast('Your date proposal has been sent.', 'success', 'Proposal sent'); });
    /* Emoji picker */
    const pop = $('#emoPop'), inp = $('#msgIn');
    $('#emoBtn')?.addEventListener('click', e => { e.stopPropagation(); pop.hidden = !pop.hidden; });
    pop?.addEventListener('click', e => { const b = e.target.closest('button'); if (b) { inp.value += b.textContent; inp.focus(); } });
    document.addEventListener('click', e => { if (pop && !pop.contains(e.target) && e.target.id !== 'emoBtn') pop.hidden = true; });
    /* Safe share */
    let tok = '';
    $('#safeForm')?.addEventListener('submit', async e => {
      e.preventDefault(); const r = await AS.api('safe_share', new FormData(e.target)); if (r.error) return AS.fail(r);
      tok = r.token; $('#safeUrl').value = r.url; $('#safeOut').hidden = false; $('#safeMake').hidden = true;
      $('#safeWa').href = 'https://wa.me/?text=' + encodeURIComponent("I'm going on a date. Here's my safe check-in link: " + r.url);
    });
    $('#safeCopy')?.addEventListener('click', () => { navigator.clipboard?.writeText($('#safeUrl').value); AS.toast('Link copied'); });
    $('#safeIn')?.addEventListener('click', async () => { const r = await AS.api('safe_checkin', { token: tok }); r.error ? AS.fail(r) : AS.toast('Checked in. Your friend can see you are safe.', 'success', 'You are safe'); });
  }

  /* ---------- Profile page extras ---------- */
  $('#vibeSel')?.addEventListener('change', async e => {
    let v = e.target.value;
    if (v === '__custom') { v = await AS.prompt({ title: 'Write your vibe', text: 'A short line that shows on your card, like “Chai and a long walk”.', placeholder: 'Your vibe…', maxlength: 60, icon: 'mood', confirmText: 'Save vibe' }); if (!v) { e.target.value = ''; e.target.dispatchEvent(new Event('sync-cs')); return; } e.target.add(new Option(v, v, true, true)); }
    await AS.api('vibe', { vibe: v }); AS.toast('Vibe updated'); });

  /* ---------- Landing slideshow (autoplay, swipe, dots, progress bar) ---------- */
  const sl = $('#slider');
  if (sl) {
    const slides = $$('.slide', sl), dots = $$('.sl-dots button', sl), prog = $('.sl-progress i', sl);
    const DUR = 5500, FADE = 1200; // 5.5 s display, 1.2 s cross-fade
    let i = 0, timer, paused = false, x0 = null;

    function resetProg() {
      if (!prog) return;
      prog.style.transition = 'none';
      prog.style.transform = 'scaleX(0)';
      requestAnimationFrame(() => requestAnimationFrame(() => {
        prog.style.transition = `transform ${DUR}ms linear`;
        prog.style.transform = 'scaleX(1)';
      }));
    }

    function syncDots(idx) {
      dots.forEach((d, k) => d.classList.toggle('on', k === idx));
    }

    function queue() {
      clearTimeout(timer);
      if (!paused && !reduce && !document.hidden && slides.length > 1)
        timer = setTimeout(() => show(i + 1), DUR);
    }

    function show(n) {
      const prev = i;
      i = (n + slides.length) % slides.length;
      slides.forEach((s, k) => {
        s.classList.toggle('on', k === i);
        s.setAttribute('aria-hidden', String(k !== i));
      });
      syncDots(i);
      resetProg();
      queue();
    }

    sl.addEventListener('mouseenter', () => { paused = true; clearTimeout(timer); if (prog) { prog.style.transition = 'none'; } });
    sl.addEventListener('mouseleave', () => { paused = false; resetProg(); queue(); });
    sl.addEventListener('focusin',    () => { paused = true; clearTimeout(timer); });
    sl.addEventListener('focusout',   () => { paused = false; queue(); });
    sl.addEventListener('keydown', e => { if (e.key === 'ArrowRight') show(i + 1); if (e.key === 'ArrowLeft') show(i - 1); });
    sl.addEventListener('pointerdown', e => { if (e.target.closest('a,button')) return; x0 = e.clientX; });
    sl.addEventListener('pointerup',   e => { if (x0 === null) return; const dx = e.clientX - x0; x0 = null; if (Math.abs(dx) > 50) show(dx < 0 ? i + 1 : i - 1); });
    dots.forEach((d, k) => d.addEventListener('click', () => show(k)));
    document.addEventListener('visibilitychange', queue);

    if (!reduce && matchMedia('(hover:hover) and (min-width:720px)').matches) {
      let raf = 0;
      sl.addEventListener('pointermove', e => {
        if (raf) return;
        raf = requestAnimationFrame(() => {
          raf = 0;
          const r = sl.getBoundingClientRect();
          sl.style.setProperty('--mx', ((e.clientX - r.left) / r.width  - .5).toFixed(3));
          sl.style.setProperty('--my', ((e.clientY - r.top)  / r.height - .5).toFixed(3));
        });
      });
      sl.addEventListener('pointerleave', () => { sl.style.setProperty('--mx', 0); sl.style.setProperty('--my', 0); });
    }

    $$('.slide-bg', sl).forEach(el => { const u = (el.style.backgroundImage.match(/url\(["']?(.*?)["']?\)/) || [])[1]; if (u) { const im = new Image(); im.src = u; } });
    syncDots(0);
    resetProg();
    queue();
  }

  /* ---------- PWA ---------- */
  if ('serviceWorker' in navigator && location.protocol.startsWith('http')) navigator.serviceWorker.register(BASE + '/sw.js').catch(() => {});
})();

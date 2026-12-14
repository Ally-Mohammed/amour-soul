/* Amour & Soul: swipe deck engine. No page reloads. Pointer physics, optimistic saves, infinite batches. */
(() => {
  const app = document.getElementById('deckApp'); if (!app) return;
  const AS = window.AS, BASE = document.body.dataset.base || '';
  const $ = (s, r = document) => r.querySelector(s), $$ = (s, r = document) => [...r.querySelectorAll(s)];
  const stage = $('#deck'), emptyEl = $('#deckEmpty'), leftEl = $('#deckLeft'), skel = $('#deckSkel'), actions = $('#deckActions'), hint = $('#deckHint');
  const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const F0 = JSON.parse(app.dataset.f || '{}');
  const f = { intent: F0.intent || '', city: F0.city || '', seeking: F0.seeking || '', tag: F0.tag || '', amin: +F0.amin || 18, amax: +F0.amax || 60, verified: !!F0.verified, online: !!F0.online };
  const S = { total: +app.dataset.total || 0, loading: false, exhausted: (+app.dataset.initial || 0) < 8, history: [], sent: new Set(), gen: 0, mode: stage.classList.contains('deck') ? 'deck' : 'grid', chain: Promise.resolve() };
  const cards = () => $$('.dcard', stage).filter(c => !c.classList.contains('leaving'));
  const queue = fn => (S.chain = S.chain.then(fn, fn));          // keep swipe/undo requests in order

  /* ---------- layout ---------- */
  function layout() {
    const cs = cards();
    if (S.mode === 'deck') cs.forEach((c, i) => {
      if (c.dataset.drag) return;
      c.style.transition = ''; c.style.zIndex = 30 - i; c.style.pointerEvents = i === 0 ? 'auto' : 'none'; c.style.opacity = i > 2 ? 0 : 1;
      c.style.transform = `translate3d(0,${i * 12}px,0) scale(${1 - i * .045})`;
      ['--l', '--n', '--s'].forEach(v => c.style.removeProperty(v));
    });
    else cs.forEach(c => { c.style.transform = c.style.opacity = c.style.zIndex = c.style.pointerEvents = c.style.transition = ''; });
    leftEl.textContent = Math.max(0, S.total); const rc = $('#resultCount'); if (rc) rc.lastChild.textContent = ' ' + (S.total === 1 ? 'person matches' : 'people match') + ' your preferences';
    stage.style.display = (cs.length || S.loading) ? '' : 'none';
    const empty = !cs.length && !S.loading;
    emptyEl.hidden = !empty; if (hint) hint.hidden = !cs.length || S.mode !== 'deck';
    actions.hidden = !(S.mode === 'deck' && cs.length);
    if (cs.length < 4 && !S.exhausted) load();
  }
  const tpl = document.createElement('template');
  const toEl = html => { tpl.innerHTML = html.trim(); return tpl.content.firstElementChild; };

  /* ---------- loading batches ---------- */
  async function load(reset = false) {
    if (reset) { S.gen++; S.loading = false; S.exhausted = false; S.history = []; cards().forEach(c => c.remove()); $$('.dcard', stage).forEach(c => c.remove()); }
    if (S.loading || S.exhausted) return;
    S.loading = true; const gen = S.gen;
    if (reset) { skel.hidden = false; emptyEl.hidden = true; actions.hidden = true; }
    const have = cards().map(c => c.dataset.id).concat([...S.sent]);
    const r = await AS.api('deck', { ...f, verified: f.verified ? 1 : '', online: f.online ? 1 : '', exclude: have.join(','), limit: 8 });
    if (gen !== S.gen) return;
    S.loading = false; skel.hidden = true;
    if (r.error) { layout(); return AS.fail(r); }
    stage.style.display = '';
    r.cards.forEach(h => { const el = toEl(h); el.style.opacity = 0; stage.append(el); });
    S.total = r.total - 0; if (r.cards.length < 8) S.exhausted = true;
    layout();
  }
  function syncUrl() {
    const u = new URL(location.href); u.search = '';
    Object.entries({ intent: f.intent, city: f.city, amin: f.amin != 18 ? f.amin : '', amax: f.amax != 60 ? f.amax : '', verified: f.verified ? 1 : '', online: f.online ? 1 : '', seeking: f.seeking, tag: f.tag, mode: S.mode === 'grid' ? 'grid' : '' }).forEach(([k, v]) => v && u.searchParams.set(k, v));
    history.replaceState(null, '', u);
  }
  const refresh = () => { syncUrl(); load(true); };

  /* ---------- committing a swipe ---------- */
  function showMatch(r) {
    $('#matchTxt').textContent = 'You and ' + r.name + ' liked each other. The first hello is yours.';
    $('#matchGo').href = BASE + '/messages.php?with=' + r.id; $('#matchModal').classList.add('open');
  }
  function commit(el, act, o = {}) {
    if (!el || el.classList.contains('leaving')) return;
    const id = +el.dataset.id, vx = o.vx || 0; el.classList.add('leaving'); delete el.dataset.drag; S.total = Math.max(0, S.total - 1); S.sent.add(String(id));
    const w = innerWidth, h = innerHeight;
    const to = act === 'like' ? [w * 1.15, (o.dy || 0) * .6, 22] : act === 'pass' ? [-w * 1.15, (o.dy || 0) * .6, -22] : [0, -h * 1.05, 0];
    const cur = getComputedStyle(el).transform;
    el.style.transition = 'none'; el.style.pointerEvents = 'none';
    if (S.mode === 'deck') {
      const a = el.animate([{ transform: cur === 'none' ? 'translate3d(0,0,0)' : cur, opacity: 1 }, { transform: `translate3d(${to[0]}px,${to[1]}px,0) rotate(${to[2]}deg)`, opacity: 0 }],
        { duration: reduce ? 1 : Math.round(Math.max(240, Math.min(440, 480 - Math.abs(vx) * 200))), easing: 'cubic-bezier(.3,.6,.35,1)', fill: 'forwards' });
      a.onfinish = () => { a.cancel(); el.remove(); };
    } else {
      const a = el.animate([{ opacity: 1, transform: 'scale(1)' }, { opacity: 0, transform: 'scale(.92)' }], { duration: 220, fill: 'forwards' });
      a.onfinish = () => { a.cancel(); el.remove(); layout(); };
    }
    S.history.push({ el, id, act }); if (S.history.length > 12) S.history.shift();
    layout();                                                   // next cards rise while this one flies out
    queue(async () => {
      const r = await AS.api('swipe', { to: id, act, note: o.note || '' });
      if (r.error) { S.sent.delete(String(id)); restore(el, true); S.total++; layout(); AS.fail(r); }
      else if (r.matched) showMatch(r);
      else if (act !== 'pass') AS.toast(act === 'super' ? 'Super spark sent.' : 'Spark sent.', 'success');
    });
  }
  function restore(el, silent) {
    S.history = S.history.filter(h => h.el !== el); el.getAnimations().forEach(a => a.cancel());
    el.classList.remove('leaving'); el.style.cssText = ''; el.querySelectorAll('.stamp').forEach(s => s.remove());
    stage.prepend(el); layout();
    if (!silent && !reduce) el.animate([{ transform: 'translate3d(0,-26px,0) scale(.96)', opacity: 0 }, { transform: 'translate3d(0,0,0) scale(1)', opacity: 1 }], { duration: 320, easing: 'cubic-bezier(.2,.8,.2,1)' });
  }
  $('#rewindBtn').addEventListener('click', () => {
    const h = S.history[S.history.length - 1]; if (!h) return AS.toast('Nothing to rewind in this session.', 'info');
    queue(async () => { const r = await AS.api('undo', { to: h.id }); if (r.error) return AS.fail(r); S.sent.delete(String(h.id)); S.total++; restore(h.el); AS.toast('Last swipe rewound.', 'info'); });
  });

  /* ---------- drag ---------- */
  let drag = null;
  const stamps = el => { if (!el.querySelector('.stamp')) el.insertAdjacentHTML('beforeend', '<span class="stamp like">LIKE</span><span class="stamp nope">PASS</span><span class="stamp sup">SUPER</span>'); };
  stage.addEventListener('pointerdown', e => {
    if (S.mode !== 'deck' || e.button > 0) return; const top = cards()[0];
    if (!top || !top.contains(e.target) || e.target.closest('button,a,input,.voice')) return;
    drag = { el: top, x: e.clientX, y: e.clientY, dx: 0, dy: 0, pts: [[performance.now(), e.clientX, e.clientY]], raf: 0 };
    top.dataset.drag = 1; top.style.transition = 'none'; try { top.setPointerCapture(e.pointerId); } catch (x) {} stamps(top);
  });
  function paint() {
    if (!drag) return; drag.raf = 0; const { el, dx, dy } = drag;
    el.style.transform = `translate3d(${dx}px,${dy * .55}px,0) rotate(${Math.max(-16, Math.min(16, dx / 18))}deg)`;
    el.style.setProperty('--l', Math.max(0, Math.min(1, dx / 110))); el.style.setProperty('--n', Math.max(0, Math.min(1, -dx / 110))); el.style.setProperty('--s', Math.max(0, Math.min(1, -dy / 110)));
    const k = Math.min(1, Math.hypot(dx, dy) / 170), nx = cards()[1];
    if (nx) { nx.style.transition = 'none'; nx.style.transform = `translate3d(0,${12 - 12 * k}px,0) scale(${.955 + .045 * k})`; }
  }
  stage.addEventListener('pointermove', e => {
    if (!drag) return; drag.dx = e.clientX - drag.x; drag.dy = e.clientY - drag.y;
    drag.pts.push([performance.now(), e.clientX, e.clientY]); if (drag.pts.length > 6) drag.pts.shift();
    if (!drag.raf) drag.raf = requestAnimationFrame(paint);
  });
  function release() {
    if (!drag) return; const d = drag; drag = null; cancelAnimationFrame(d.raf); const el = d.el;
    const a = d.pts[0], b = d.pts[d.pts.length - 1], dt = Math.max(1, b[0] - a[0]), vx = (b[1] - a[1]) / dt, vy = (b[2] - a[2]) / dt;
    let act = null;
    if (d.dx > 110 || (vx > .55 && d.dx > 30)) act = 'like'; else if (d.dx < -110 || (vx < -.55 && d.dx < -30)) act = 'pass'; else if (d.dy < -120 || (vy < -.6 && d.dy < -40)) act = 'super';
    if (act) return commit(el, act, { vx, dy: d.dy });
    delete el.dataset.drag; el.style.transition = 'transform .5s cubic-bezier(.2,1.25,.4,1)'; layout();
  }
  stage.addEventListener('pointerup', release); stage.addEventListener('pointercancel', release);

  /* ---------- buttons, keys ---------- */
  stage.addEventListener('click', e => {
    const b = e.target.closest('[data-act]'); if (b) return commit(b.closest('.dcard'), b.dataset.act);
    const i = e.target.closest('[data-profile]'); if (i) { e.preventDefault(); openProfile(+i.dataset.profile); }
  });
  actions.addEventListener('click', e => { const b = e.target.closest('[data-top]'); if (b) commit(cards()[0], b.dataset.top); });
  document.addEventListener('keydown', e => {
    if (/input|textarea|select/i.test(e.target.tagName) || document.querySelector('.modal.open,.dlgwrap.open') || drawer.classList.contains('open') || S.mode !== 'deck') return;
    const k = { ArrowRight: 'like', ArrowLeft: 'pass', ArrowUp: 'super' }[e.key]; if (k) { e.preventDefault(); commit(cards()[0], k); }
  });

  /* ---------- filters (no reload) ---------- */
  const fCity = $('#fCity'), fMin = $('#fMin'), fMax = $('#fMax'), fVer = $('#fVer'), fOn = $('#fOn'), activeEl = $('#activeFilters'), fCount = $('#fCount'), panel = $('#discFilters'), fBack = $('#filtersBack');
  const INTENT = Object.fromEntries($$('[data-intent]').map(b => [b.dataset.intent, (b.querySelector('span:not(.material-symbols-outlined)') || b).textContent.trim()]));
  const DEFAULTS = { intent: '', city: '', seeking: '', tag: '', amin: 18, amax: 60, verified: false, online: false };
  function paint() {
    $$('[data-intent]').forEach(b => b.classList.toggle('on', b.dataset.intent === f.intent));
    $$('[data-seek]').forEach(b => b.classList.toggle('on', b.dataset.seek === f.seeking));
    $$('[data-tag]').forEach(b => b.classList.toggle('on', b.dataset.tag === f.tag));
    fCity.value = f.city; fMin.value = f.amin; fMax.value = f.amax; fVer.checked = f.verified; fOn.checked = f.online; $('#ageLbl').textContent = f.amin + ' to ' + f.amax;
    const chips = [];
    if (f.seeking) chips.push(['seeking', f.seeking === 'woman' ? 'Women' : 'Men']); if (f.intent) chips.push(['intent', INTENT[f.intent]]); if (f.city) chips.push(['city', f.city]);
    if (f.amin != 18 || f.amax != 60) chips.push(['age', 'Age ' + f.amin + ' to ' + f.amax]); if (f.verified) chips.push(['verified', 'Verified']); if (f.online) chips.push(['online', 'Online now']); if (f.tag) chips.push(['tag', f.tag]);
    activeEl.innerHTML = chips.map(([k, l]) => `<button type="button" class="chip on" data-clear="${k}">${AS.esc(l)}<span class="material-symbols-outlined">close</span></button>`).join('') + (chips.length > 1 ? '<button type="button" class="btn-link" data-clear="all">Clear all</button>' : '');
    fCount.textContent = chips.length; fCount.hidden = !chips.length;
    try { localStorage.setItem('as-filters', JSON.stringify(f)); } catch (x) {}
  }
  const apply = () => { paint(); refresh(); };
  let t; const later = () => { clearTimeout(t); t = setTimeout(apply, 280); };
  const reset = () => { Object.assign(f, DEFAULTS); apply(); };
  panel.addEventListener('click', e => {
    const i = e.target.closest('[data-intent]'), s = e.target.closest('[data-seek]'), g = e.target.closest('[data-tag]');
    if (i) { f.intent = i.dataset.intent; apply(); } if (s) { f.seeking = s.dataset.seek; apply(); } if (g) { f.tag = f.tag === g.dataset.tag ? '' : g.dataset.tag; apply(); }
  });
  fCity.addEventListener('change', () => { f.city = fCity.value; apply(); });
  fVer.addEventListener('change', () => { f.verified = fVer.checked; apply(); }); fOn.addEventListener('change', () => { f.online = fOn.checked; apply(); });
  const ages = e => { let a = +fMin.value, b = +fMax.value; if (a > b) { if (e.target === fMin) b = a; else a = b; } f.amin = a; f.amax = b; fMin.value = a; fMax.value = b; $('#ageLbl').textContent = a + ' to ' + b; later(); };
  fMin.addEventListener('input', ages); fMax.addEventListener('input', ages);
  activeEl.addEventListener('click', e => { const b = e.target.closest('[data-clear]'); if (!b) return; const k = b.dataset.clear; if (k === 'all') return reset(); if (k === 'age') { f.amin = 18; f.amax = 60; } else f[k] = DEFAULTS[k]; apply(); });
  $('#fReset').addEventListener('click', reset); $('#emptyReset').addEventListener('click', reset);
  const sheet = on => { panel.classList.toggle('open', on); fBack.classList.toggle('open', on); document.body.classList.toggle('no-scroll', on && innerWidth < 1100); };
  $('#filtersToggle').addEventListener('click', () => sheet(!panel.classList.contains('open'))); $('#filtersClose').addEventListener('click', () => sheet(false)); fBack.addEventListener('click', () => sheet(false));
  document.addEventListener('keydown', e => { if (e.key === 'Escape' && panel.classList.contains('open') && !document.querySelector('.dlgwrap.open')) sheet(false); });
  $$('[data-mode]').forEach(b => b.addEventListener('click', () => {
    S.mode = b.dataset.mode; $$('[data-mode]').forEach(x => x.classList.toggle('on', x === b)); stage.classList.toggle('deck', S.mode === 'deck'); stage.classList.toggle('grid-cards', S.mode === 'grid');
    try { localStorage.setItem('as-mode', S.mode); } catch (x) {} syncUrl(); layout();
  }));
  try { const m = localStorage.getItem('as-mode'); if (m && m !== S.mode && !new URL(location.href).searchParams.get('mode')) $(`[data-mode="${m}"]`)?.click(); } catch (x) {}
  paint();
  /* remember the last filters when arriving without any in the address */
  try { const saved = JSON.parse(localStorage.getItem('as-filters') || 'null'); if (saved && !location.search && JSON.stringify({ ...DEFAULTS, ...saved }) !== JSON.stringify(f)) { Object.assign(f, DEFAULTS, saved); apply(); } } catch (x) {}
  /* first-visit coach card */
  const coach = $('#coach'); try { if (!localStorage.getItem('as-coach') && S.mode === 'deck') coach.hidden = false; } catch (x) {}
  const hideCoach = () => { coach.hidden = true; try { localStorage.setItem('as-coach', '1'); } catch (x) {} };
  $('#coachOk').addEventListener('click', hideCoach); stage.addEventListener('pointerdown', () => { if (!coach.hidden) hideCoach(); }, { once: true });

  /* ---------- profile drawer (deck-aware: actions commit to current card) ---------- */
  let openId = 0;
  // Use the global openProfile from modern.js, but wrap it to track openId for deck actions
  const _origOpenProfile = window.openProfile;
  window.openProfile = async function(id) {
    id = parseInt(id, 10);
    openId = id;
    if (_origOpenProfile) return _origOpenProfile(id);
  };

  const drawer = $('#drawer');
  if (drawer) {
    drawer.addEventListener('click', async e => {
      if (e.target.closest('[data-drawer-close]')) return;
      const d = e.target.closest('[data-d]'), ice = e.target.closest('[data-ice]'), rep = e.target.closest('[data-report]');
      const card = $(`.dcard[data-id="${openId}"]`, stage);
      if (d || ice) {
        const act = ice ? 'like' : d.dataset.d, note = ice ? ice.dataset.ice : ($('#note', drawer) || {}).value || '';
        if (window.openProfile) {
          const dBack = $('#drawerBack');
          drawer.classList.remove('open'); dBack?.classList.remove('open');
          drawer.setAttribute('aria-hidden', 'true'); document.body.classList.remove('no-scroll');
        }
        if (card) commit(card, act, { note });
        else { const r = await AS.api('swipe', { to: openId, act, note }); if (r.error) AS.fail(r); else if (r.matched) showMatch(r); }
      }
      if (rep && await AS.blockFlow(openId, rep.dataset.report)) {
        if (window.openProfile) {
          const dBack = $('#drawerBack');
          drawer.classList.remove('open'); dBack?.classList.remove('open');
          drawer.setAttribute('aria-hidden', 'true'); document.body.classList.remove('no-scroll');
        }
        if (card) { card.remove(); S.total = Math.max(0, S.total - 1); layout(); }
      }
    });
  }

  document.addEventListener('click', e => {
    const el = e.target.closest('[data-profile]');
    if (el && stage && stage.contains(el)) {
      // Inside the deck stage — open profile from within deck
      e.preventDefault();
      openId = parseInt(el.dataset.profile, 10);
      if (window.openProfile) window.openProfile(openId);
    }
  });

  layout();
})();

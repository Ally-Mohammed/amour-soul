/* Matches: switch profile, like, pass and block without reloading the page. */
(() => {
  const main = document.getElementById('matchMain'); if (!main) return;
  const AS = window.AS, BASE = document.body.dataset.base || '';
  const $ = (s, r = document) => r.querySelector(s), $$ = (s, r = document) => [...r.querySelectorAll(s)];
  const tab = new URL(location.href).searchParams.get('tab') === 'likes' ? 'likes' : 'mutual';
  const items = () => $$('.stack-list a[data-view]');
  let busy = false;

  async function show(id, push = true) {
    if (busy) return; busy = true; main.classList.add('swap-out');
    try {
      const url = BASE + '/matches.php?partial=1&tab=' + tab + (id ? '&view=' + id : '');
      const [html] = await Promise.all([fetch(url, { credentials: 'same-origin' }).then(r => r.text()), new Promise(r => setTimeout(r, 160))]);
      main.innerHTML = html; main.scrollTop = 0; $('.app-main')?.scrollTo?.({ top: 0 });
      requestAnimationFrame(() => $$('.bar i[data-w]', main).forEach(i => i.style.width = i.dataset.w + '%'));
      items().forEach(a => { const on = id && +a.dataset.view === +id; a.classList.toggle('on', !!on); a.style.background = on ? 'var(--tint3)' : ''; });
      if (push) history.replaceState(null, '', '?tab=' + tab + (id ? '&view=' + id : ''));
    } catch (e) { AS.alert({ title: 'Could not load this profile', text: 'Please check your connection and try again.', icon: 'wifi_off' }); }
    main.classList.remove('swap-out'); busy = false;
  }
  function nextAfter(id) { const l = items(), i = l.findIndex(a => +a.dataset.view === +id); return (l[i + 1] || l[i - 1] || {}).dataset?.view; }
  function dropFromList(id) { const a = items().find(x => +x.dataset.view === +id); if (a) a.remove(); const n = $('.stack-count'); if (n) n.textContent = items().length; }

  document.addEventListener('click', async e => {
    const a = e.target.closest('.stack-list a[data-view]');
    if (a) { e.preventDefault(); return show(+a.dataset.view); }
    const dock = e.target.closest('.dock[data-id]'); if (!dock || !main.contains(dock)) return;
    const id = +dock.dataset.id, d = e.target.closest('[data-d]'), blk = e.target.closest('#blkBtn');
    if (d) {
      const note = ($('#note', dock) || {}).value || ''; const nxt = nextAfter(id);
      const r = await AS.api('swipe', { to: id, act: d.dataset.d, note }); if (r.error) return AS.fail(r);
      if (r.matched) { $('#matchTxt').textContent = 'You and ' + r.name + ' liked each other. The first hello is yours.'; $('#matchGo').href = BASE + '/messages.php?with=' + r.id; $('#matchModal').classList.add('open'); }
      else AS.toast(d.dataset.d === 'pass' ? 'Passed.' : 'Spark sent.', d.dataset.d === 'pass' ? 'info' : 'success');
      if (tab === 'likes' || d.dataset.d === 'pass') dropFromList(id);
      if (tab === 'likes' || d.dataset.d === 'pass') show(nxt || 0); else show(id);
    }
    if (blk && await AS.blockFlow(id, ($('.cap h2', main) || {}).textContent?.split(',')[0])) { const nxt = nextAfter(id); dropFromList(id); show(nxt || 0); }
  });
})();

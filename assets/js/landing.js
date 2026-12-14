/* Amour & Soul: landing page. Scroll reveals and the auto-playing members carousel. */
(() => {
  const $ = (s, r = document) => r.querySelector(s), $$ = (s, r = document) => [...r.querySelectorAll(s)];
  const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;

  /* ---------- reveal on scroll ---------- */
  const els = $$('.reveal');
  if ('IntersectionObserver' in window && !reduce) {
    const io = new IntersectionObserver(es => es.forEach(e => { if (e.isIntersecting) { e.target.classList.add('in-view'); io.unobserve(e.target); } }), { threshold: .12, rootMargin: '0px 0px -6% 0px' });
    els.forEach(el => io.observe(el));
  } else els.forEach(el => el.classList.add('in-view'));

  /* ---------- members carousel: seamless loop, autoplay, drag, hover-pause ---------- */
  const car = $('#memberCarousel'); if (!car) return;
  const track = $('.car-track', car), originals = $$('.mcard', track), N = originals.length;
  originals.forEach(c => { const k = c.cloneNode(true); k.setAttribute('aria-hidden', 'true'); $$('a', k).forEach(a => a.tabIndex = -1); track.append(k); });
  const all = () => $$('.mcard', track); let idx = 0, step = 0, timer = null, paused = false, inView = true, drag = null, moved = 0;
  const per = () => parseFloat(getComputedStyle(car).getPropertyValue('--per')) || 4;
  const can = () => N > Math.ceil(per());
  function measure() { const c = all()[0], gap = parseFloat(getComputedStyle(track).columnGap) || 0; step = c.getBoundingClientRect().width + gap; }
  function mark(i) { const p = Math.ceil(per()); all().forEach((c, k) => c.classList.toggle('in', k >= i && k < i + p)); }
  function setX(i, anim, extra = 0) { track.style.transition = anim && !reduce ? 'transform .95s cubic-bezier(.65,0,.35,1)' : 'none'; track.style.transform = `translate3d(${-i * step + extra}px,0,0)`; mark(i); }
  function go(d) { if (!can()) return; if (idx + d < 0) { idx += N; setX(idx, false); void track.offsetWidth; } idx += d; setX(idx, true); }
  track.addEventListener('transitionend', e => { if (e.target === track && idx >= N) { idx -= N; setX(idx, false); } });
  function queue() { clearTimeout(timer); if (!paused && inView && !reduce && can() && !document.hidden) timer = setTimeout(() => { go(1); queue(); }, 3400); }
  function layout() { measure(); setX(idx, false); car.classList.toggle('static', !can()); queue(); }
  addEventListener('resize', layout); layout();
  car.addEventListener('mouseenter', () => { paused = true; clearTimeout(timer); }); car.addEventListener('mouseleave', () => { paused = false; queue(); });
  car.addEventListener('focusin', () => { paused = true; clearTimeout(timer); }); car.addEventListener('focusout', () => { paused = false; queue(); });
  document.addEventListener('visibilitychange', queue);
  if ('IntersectionObserver' in window) new IntersectionObserver(es => { inView = es[0].isIntersecting; queue(); }, { threshold: .15 }).observe(car);
  /* drag or swipe */
  car.addEventListener('pointerdown', e => { if (e.button > 0 || !can()) return; drag = { x: e.clientX, id: e.pointerId }; moved = 0; paused = true; clearTimeout(timer); });
  car.addEventListener('pointermove', e => { if (!drag) return; moved = e.clientX - drag.x; if (Math.abs(moved) > 6) { try { car.setPointerCapture(drag.id); } catch (x) {} setX(idx, false, moved); } });
  const end = () => { if (!drag) return; const d = moved; drag = null; paused = false; if (Math.abs(d) > step * .22) go(d < 0 ? 1 : -1); else setX(idx, true); queue(); };
  car.addEventListener('pointerup', end); car.addEventListener('pointercancel', end);
  car.addEventListener('click', e => { if (Math.abs(moved) > 6) { e.preventDefault(); e.stopPropagation(); moved = 0; } }, true);
})();

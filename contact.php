<?php
require_once __DIR__ . '/includes/bootstrap.php';
$user = me(); $page = 'contact'; $title = 'Contact us';
require __DIR__ . '/includes/header.php'; ?>
<div class="<?= $shell ? '' : 'wrap' ?> contact-wrap">
  <div class="sec-title" style="margin-bottom:1.8rem"><div class="eyebrow">We read every message</div><h1 class="h-lg">Contact Amour &amp; Soul</h1><p class="muted">Questions, feedback, a safety concern or a partnership idea. Send us a note and we will reply by email.</p></div>
  <div class="contact-grid">
    <form class="card pad-lg cform2" id="contactForm" novalidate autocomplete="on">
      <input type="text" name="_honey" class="hp" tabindex="-1" autocomplete="off" aria-hidden="true">
      <div class="fld" data-f="name"><label class="f" for="cn">Your name</label><input class="input" id="cn" name="name" required maxlength="80" autocomplete="name" value="<?= e($user['name'] ?? '') ?>" placeholder="e.g. Amina Hassan"><p class="ferr" id="e_name" role="alert"></p></div>
      <div class="fld" data-f="email"><label class="f" for="ce">Email</label><input class="input" id="ce" name="email" type="email" required maxlength="160" autocomplete="email" value="<?= e($user['email'] ?? '') ?>" placeholder="name@example.com"><p class="ferr" id="e_email" role="alert"></p></div>
      <div class="fld"><label class="f" for="ct">Topic</label><select class="input" id="ct" name="topic"><option>General question</option><option>Safety or report</option><option>VIP and payments</option><option>Account help</option><option>Partnership</option></select></div>
      <div class="fld" data-f="message"><label class="f" for="cm">Message</label><textarea class="input" id="cm" name="message" required maxlength="2000" placeholder="How can we help?"></textarea>
        <div class="row between"><p class="ferr" id="e_message" role="alert"></p><span class="counter" id="cnt">0 / 2000</span></div></div>
      <p class="ferr form-err" id="e_form" role="alert"></p>
      <button class="btn btn-primary btn-block" id="contactBtn" type="submit"><?= icon('send') ?> Send message</button>
      <p class="muted small" style="text-align:center;margin-top:.8rem">We only use your details to reply to you.</p>
    </form>
    <div class="contact-side">
      <div class="card pad"><div class="row"><span class="orb"><?= icon('mail') ?></span><div><b>Email</b><div class="muted small"><a href="mailto:<?= e(CONTACT_EMAIL) ?>" style="color:var(--primary);font-weight:700"><?= e(CONTACT_EMAIL) ?></a></div></div></div></div>
      <div class="card pad"><div class="row"><span class="orb" style="background:var(--wa);color:#fff"><?= icon('chat', true) ?></span><div><b>WhatsApp</b><div class="muted small"><a target="_blank" rel="noopener" href="https://wa.me/<?= e(MPESA_WHATSAPP) ?>" style="color:var(--primary);font-weight:700">0797 948 640</a> &middot; fastest for VIP help</div></div></div></div>
      <div class="card pad" style="background:var(--tint)"><div class="row"><span class="orb"><?= icon('shield_with_heart') ?></span><div><b>Feeling unsafe?</b><div class="muted small">Use Report on any profile or chat, and read our <a href="<?= url('safety.php') ?>" style="color:var(--primary);font-weight:700">safety guidelines</a>.</div></div></div></div>
    </div>
  </div>
</div>
<script>
(() => {
  const f = document.getElementById('contactForm'), btn = document.getElementById('contactBtn'), cm = document.getElementById('cm'), cnt = document.getElementById('cnt');
  const MAIL = <?= json_encode(CONTACT_EMAIL) ?>;
  const clean = (s, multi) => { s = String(s || '').replace(/<[^>]*>/g, '').replace(/[<>]/g, '').replace(/[\u0000-\u0008\u000B\u000C\u000E-\u001F\u007F]/g, ''); s = multi ? s.replace(/\r\n?/g, '\n').replace(/[ \t]+/g, ' ').replace(/ ?\n ?/g, '\n').replace(/\n{3,}/g, '\n\n') : s.replace(/\s+/g, ' '); return s.trim(); };
  const validate = () => {
    const e = {}, n = clean(f.name.value), m = clean(f.message.value, true), em = f.email.value.trim().toLowerCase();
    if (n.length < 2) e.name = 'Please enter your name.'; else if (!/\p{L}/u.test(n)) e.name = 'Your name should contain letters.';
    if (!/^[^\s@,;<>]+@[^\s@,;<>]+\.[^\s@,;<>]{2,}$/.test(em)) e.email = 'Enter a valid email address, like name@example.com.';
    if (m.length < 5) e.message = 'Please write at least 5 characters' + (m ? ' (you wrote ' + m.length + ')' : '') + '.';
    return e;
  };
  const show = e => { ['name', 'email', 'message'].forEach(k => { const el = f[k], p = document.getElementById('e_' + k); p.textContent = e[k] || ''; el.classList.toggle('invalid', !!e[k]); el.setAttribute('aria-invalid', !!e[k]); }); document.getElementById('e_form').textContent = e.form || ''; const first = ['name', 'email', 'message'].find(k => e[k]); if (first) f[first].focus(); };
  cm.addEventListener('input', () => { cnt.textContent = cm.value.length + ' / 2000'; });
  f.addEventListener('input', ev => { if (ev.target.classList.contains('invalid')) { const e = validate(); const k = ev.target.name; if (!e[k]) { ev.target.classList.remove('invalid'); document.getElementById('e_' + k).textContent = ''; } } });
  async function direct(payload) {                         // browser-side delivery to FormSubmit (fallback)
    const ac = new AbortController();
    const timer = setTimeout(() => ac.abort(), 20000);
    try {
      const fd = new FormData();
      Object.entries(payload || {}).forEach(([k, v]) => { if (v !== undefined && v !== null) fd.append(k, String(v)); });
      const r = await fetch('https://formsubmit.co/ajax/' + MAIL, { method: 'POST', headers: { 'Accept': 'application/json' }, body: fd, signal: ac.signal });
      const j = await r.json().catch(() => ({})); const msg = String(j.message || '');
      if (/activat/i.test(msg)) return ['needs_activation', msg];
      return (r.ok && (j.success === true || j.success === 'true')) ? ['sent', msg] : ['failed', msg || 'HTTP ' + r.status];
    } catch (x) {
      if (x && x.name === 'AbortError') return ['sent', 'Submitted (FormSubmit response took longer than 20s)'];
      return ['failed', 'Network problem'];
    } finally {
      clearTimeout(timer);
    }
  }
  f.addEventListener('submit', async ev => {
    ev.preventDefault(); const e = validate(); show(e); if (Object.keys(e).length) return;
    btn.disabled = true; btn.innerHTML = '<span class="spin"></span> Sending...';
    try {
      f.name.value = clean(f.name.value); f.message.value = clean(f.message.value, true); f.email.value = f.email.value.trim().toLowerCase();
      const r = await AS.api('contact', new FormData(f));
      if (r.errors) { show(r.errors); }
      else if (r.ok) {
        f.reset(); cnt.textContent = '0 / 2000'; show({});
        AS.alert({ title: 'Message sent', text: 'Thank you. We have your message and will reply to your email soon.', icon: 'mark_email_read', ok: true });
        if (r.status !== 'sent' && r.payload) {
          direct(r.payload).then(([st, msg]) => {
            AS.api('outbox_mark', { id: r.id, status: st, msg });
            if (st === 'needs_activation') {
              AS.alert({ title: 'FormSubmit activation needed', text: 'FormSubmit sent an activation email to ' + MAIL + '. Open that email and click "Activate Form" once.', icon: 'mark_email_unread' });
            }
          });
        }
      } else AS.fail(r);
    } catch (err) {
      AS.alert({ title: 'Could not send', text: 'A network or browser error interrupted sending. Please try again.', icon: 'error' });
    } finally {
      btn.disabled = false; btn.innerHTML = '<span class="material-symbols-outlined">send</span> Send message';
    }
  });
})();
</script>
<?php require __DIR__ . '/includes/footer.php';

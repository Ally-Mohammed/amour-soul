<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/cards.php';
$me = require_login(); $page = 'discover';
$id = (int)($_GET['id'] ?? 0);
if ($id === $me['id']) redirect('profile.php');
$u = q('SELECT * FROM users WHERE id=? AND role="member"', [$id])->fetch();
if (!$u || in_array($id, blocked_ids($me['id']))) { http_response_code(404); $title = 'Not found'; require __DIR__ . '/includes/header.php'; echo '<div class="wrap"><div class="card empty" style="margin-top:2rem">This profile is not available.</div></div>'; require __DIR__ . '/includes/footer.php'; exit; }
record_view($me['id'], $id);
$title = $u['name']; $c = compat($me, $u); $tags = user_tags($id); $pics = gallery($id);
$isMutual = mutual_match($me['id'], $id);
$iLiked = (bool)q("SELECT 1 FROM swipes WHERE from_id=? AND to_id=? AND action<>'pass'", [$me['id'], $id])->fetch();
$first = explode(' ', $u['name'])[0];
$ice = [];
foreach (array_slice($c['shared'], 0, 2) as $t) $ice[] = "We both love $t. What's your favourite memory of it?";
if ($u['heart_compass']) $ice[] = "You said the key to your heart is something special. Tell me the story behind it?";
$ice[] = "What does a perfect slow Sunday look like for you?"; $ice[] = "Coffee, chai or something stronger on a first date?";
$ice = array_slice($ice, 0, 4);
$photos = []; if ($p = photo_url($u)) $photos[] = $p; foreach ($pics as $g) $photos[] = url('uploads/gallery/' . $g['file']);
[$g1, $g2] = AVATAR_TONES[$u['id'] % 6];
$partial = !empty($_GET['partial']);
if ($partial) { ?>
<div class="prof-partial"><?php /* drawer content */ ?>
<div class="prof-wrap"><a class="muted small row hide-in-drawer" href="javascript:history.back()" style="margin-bottom:1rem"><?= icon('arrow_back') ?> Back</a>
<div class="profile-grid">
  <div>
    <div class="gal" id="gal" data-n="<?= max(1, count($photos)) ?>" style="background:linear-gradient(150deg,<?= $g1 ?>,<?= $g2 ?>)">
      <?php if ($photos): foreach ($photos as $i => $ph): ?><img src="<?= e($ph) ?>" alt="<?= e($u['name']) ?> photo <?= $i + 1 ?>" class="<?= $i ? '' : 'on' ?>"><?php endforeach; else: ?><span class="mono"><?= e(mb_substr($u['name'], 0, 1)) ?></span><?php endif; ?>
      <div class="gal-dots"><?php foreach ($photos as $i => $_): ?><i class="<?= $i ? '' : 'on' ?>"></i><?php endforeach; ?></div>
      <?php if (count($photos) > 1): ?><button class="gal-nav l" aria-label="Previous photo"><?= icon('chevron_left') ?></button><button class="gal-nav r" aria-label="Next photo"><?= icon('chevron_right') ?></button><?php endif; ?>
      <div class="gal-cap"><h1 class="serif"><?= e($first) ?>, <?= age($u['dob']) ?></h1><div class="small"><?= icon('location_on') ?> <?= e(trim($u['city'] . ', ' . $u['area'], ', ')) ?> · <?= e($u['occupation']) ?></div></div>
    </div>
    <div class="row" style="flex-wrap:wrap;margin-top:1rem">
      <?php if ($u['verified']): ?><span class="chip sel"><?= icon('verified') ?> ID verified</span><?php endif; ?>
      <span class="chip"><?= e(intent_label($u['intent'])) ?></span><?php if (is_online($u['last_active'])): ?><span class="chip"><span class="online"></span> Active now</span><?php endif; ?>
      <?php if ($u['vibe']): ?><span class="vibe"><?= icon('auto_awesome', true) ?> <?= e($u['vibe']) ?></span><?php endif; ?></div>
  </div>
  <div style="display:grid;gap:1.1rem;align-content:start">
    <div class="card pad-lg"><div class="row between"><div><div class="eyebrow">Soul resonance</div><div class="serif" style="font-size:44px;line-height:1;color:var(--primary)"><?= $c['total'] ?>%</div></div>
      <div class="ring" style="--p:<?= $c['total'] ?>;width:76px;height:76px"><b style="width:62px;height:62px;font-size:17px"><?= $c['total'] ?></b></div></div>
      <div style="display:grid;gap:.7rem;margin-top:1rem"><?php foreach ([['Values', $c['values']], ['Communication', $c['comm']], ['Life goals', $c['goals']]] as [$l, $v]): ?><div><div class="row between small"><span><?= $l ?></span><b><?= $v ?>%</b></div><div class="bar"><i data-w="<?= $v ?>"></i></div></div><?php endforeach; ?></div>
      <?php if ($c['quiz'] === null): ?><a class="chip chip-btn" style="margin-top:1rem" href="<?= url('quiz.php') ?>"><?= icon('psychology') ?> Take the 2-minute quiz to sharpen this</a><?php else: ?><div class="muted small" style="margin-top:1rem"><?= icon('psychology') ?> You agree on <b><?= $c['quiz'] ?>%</b> of quiz answers.</div><?php endif; ?></div>
    <?php if ($u['bio']): ?><div class="card pad-lg"><p class="serif" style="font-size:20px;font-style:italic;line-height:1.5">“<?= e($u['bio']) ?>”</p></div><?php endif; ?>
    <?= voice_card($u) ?>
    <?php if ($u['heart_compass'] || $u['dream_canvas']): ?><div style="display:grid;gap:1rem;grid-template-columns:repeat(auto-fit,minmax(min(240px,100%),1fr))">
      <?php if ($u['heart_compass']): ?><div class="prompt"><span class="eyebrow"><?= icon('format_quote', true) ?> Heart compass</span><h3>The key to my heart is…</h3><p><?= e($u['heart_compass']) ?></p></div><?php endif; ?>
      <?php if ($u['dream_canvas']): ?><div class="prompt"><span class="eyebrow"><?= icon('format_quote', true) ?> Dream canvas</span><h3>Together we could…</h3><p><?= e($u['dream_canvas']) ?></p></div><?php endif; ?></div><?php endif; ?>
    <?php if ($tags): ?><div class="row" style="flex-wrap:wrap;gap:.4rem"><?php foreach ($tags as $t): ?><span class="chip <?= in_array($t, $c['shared']) ? 'sel' : '' ?>"><?= e($t) ?></span><?php endforeach; ?></div><?php endif; ?>
    <?php if (!$isMutual): ?><div class="card pad"><b><?= icon('ice_skating') ?> Icebreakers for <?= e($first) ?></b><p class="muted small" style="margin:.2rem 0 .7rem">Tap one to send it with your spark.</p>
      <div style="display:grid;gap:.5rem"><?php foreach ($ice as $i): ?><button class="ice" data-ice="<?= e($i) ?>"><?= e($i) ?></button><?php endforeach; ?></div></div><?php endif; ?>
  </div>
</div>
<div class="dock pdock" data-id="<?= $id ?>">
  <?php if ($isMutual): ?><a class="btn btn-primary grow" href="<?= url('messages.php?with=' . $id) ?>"><?= icon('chat_bubble') ?> Message <?= e($first) ?></a>
  <?php else: ?><button class="orb" data-d="pass" title="Pass"><?= icon('close') ?></button><button class="orb gold" data-d="super" title="Super spark"><?= icon('star', true) ?></button><button class="orb big" data-d="like" title="Like"><?= icon('favorite', true) ?></button><input class="input grow" id="note" maxlength="200" placeholder="Add a note with your spark…" aria-label="Note"><?php endif; ?>
  <button class="orb" id="reportBtn" data-report="<?= e($first) ?>" title="Block or report" aria-label="Block or report"><?= icon('flag') ?></button>
</div></div>
</div>
<?php exit; }
$scripts = [];
require __DIR__ . '/includes/header.php'; ?>
<div class="wrap prof-wrap"><a class="muted small row hide-in-drawer" href="javascript:history.back()" style="margin-bottom:1rem"><?= icon('arrow_back') ?> Back</a>
<div class="profile-grid">
  <div>
    <div class="gal" id="gal" data-n="<?= max(1, count($photos)) ?>" style="background:linear-gradient(150deg,<?= $g1 ?>,<?= $g2 ?>)">
      <?php if ($photos): foreach ($photos as $i => $ph): ?><img src="<?= e($ph) ?>" alt="<?= e($u['name']) ?> photo <?= $i + 1 ?>" class="<?= $i ? '' : 'on' ?>"><?php endforeach; else: ?><span class="mono"><?= e(mb_substr($u['name'], 0, 1)) ?></span><?php endif; ?>
      <div class="gal-dots"><?php foreach ($photos as $i => $_): ?><i class="<?= $i ? '' : 'on' ?>"></i><?php endforeach; ?></div>
      <?php if (count($photos) > 1): ?><button class="gal-nav l" aria-label="Previous photo"><?= icon('chevron_left') ?></button><button class="gal-nav r" aria-label="Next photo"><?= icon('chevron_right') ?></button><?php endif; ?>
      <div class="gal-cap"><h1 class="serif"><?= e($first) ?>, <?= age($u['dob']) ?></h1><div class="small"><?= icon('location_on') ?> <?= e(trim($u['city'] . ', ' . $u['area'], ', ')) ?> · <?= e($u['occupation']) ?></div></div>
    </div>
    <div class="row" style="flex-wrap:wrap;margin-top:1rem">
      <?php if ($u['verified']): ?><span class="chip sel"><?= icon('verified') ?> ID verified</span><?php endif; ?>
      <span class="chip"><?= e(intent_label($u['intent'])) ?></span><?php if (is_online($u['last_active'])): ?><span class="chip"><span class="online"></span> Active now</span><?php endif; ?>
      <?php if ($u['vibe']): ?><span class="vibe"><?= icon('auto_awesome', true) ?> <?= e($u['vibe']) ?></span><?php endif; ?></div>
  </div>
  <div style="display:grid;gap:1.1rem;align-content:start">
    <div class="card pad-lg"><div class="row between"><div><div class="eyebrow">Soul resonance</div><div class="serif" style="font-size:44px;line-height:1;color:var(--primary)"><?= $c['total'] ?>%</div></div>
      <div class="ring" style="--p:<?= $c['total'] ?>;width:76px;height:76px"><b style="width:62px;height:62px;font-size:17px"><?= $c['total'] ?></b></div></div>
      <div style="display:grid;gap:.7rem;margin-top:1rem"><?php foreach ([['Values', $c['values']], ['Communication', $c['comm']], ['Life goals', $c['goals']]] as [$l, $v]): ?><div><div class="row between small"><span><?= $l ?></span><b><?= $v ?>%</b></div><div class="bar"><i data-w="<?= $v ?>"></i></div></div><?php endforeach; ?></div>
      <?php if ($c['quiz'] === null): ?><a class="chip chip-btn" style="margin-top:1rem" href="<?= url('quiz.php') ?>"><?= icon('psychology') ?> Take the 2-minute quiz to sharpen this</a><?php else: ?><div class="muted small" style="margin-top:1rem"><?= icon('psychology') ?> You agree on <b><?= $c['quiz'] ?>%</b> of quiz answers.</div><?php endif; ?></div>
    <?php if ($u['bio']): ?><div class="card pad-lg"><p class="serif" style="font-size:20px;font-style:italic;line-height:1.5">“<?= e($u['bio']) ?>”</p></div><?php endif; ?>
    <?= voice_card($u) ?>
    <?php if ($u['heart_compass'] || $u['dream_canvas']): ?><div style="display:grid;gap:1rem;grid-template-columns:repeat(auto-fit,minmax(min(240px,100%),1fr))">
      <?php if ($u['heart_compass']): ?><div class="prompt"><span class="eyebrow"><?= icon('format_quote', true) ?> Heart compass</span><h3>The key to my heart is…</h3><p><?= e($u['heart_compass']) ?></p></div><?php endif; ?>
      <?php if ($u['dream_canvas']): ?><div class="prompt"><span class="eyebrow"><?= icon('format_quote', true) ?> Dream canvas</span><h3>Together we could…</h3><p><?= e($u['dream_canvas']) ?></p></div><?php endif; ?></div><?php endif; ?>
    <?php if ($tags): ?><div class="row" style="flex-wrap:wrap;gap:.4rem"><?php foreach ($tags as $t): ?><span class="chip <?= in_array($t, $c['shared']) ? 'sel' : '' ?>"><?= e($t) ?></span><?php endforeach; ?></div><?php endif; ?>
    <?php if (!$isMutual): ?><div class="card pad"><b><?= icon('ice_skating') ?> Icebreakers for <?= e($first) ?></b><p class="muted small" style="margin:.2rem 0 .7rem">Tap one to send it with your spark.</p>
      <div style="display:grid;gap:.5rem"><?php foreach ($ice as $i): ?><button class="ice" data-ice="<?= e($i) ?>"><?= e($i) ?></button><?php endforeach; ?></div></div><?php endif; ?>
  </div>
</div>
<div class="dock pdock" data-id="<?= $id ?>">
  <?php if ($isMutual): ?><a class="btn btn-primary grow" href="<?= url('messages.php?with=' . $id) ?>"><?= icon('chat_bubble') ?> Message <?= e($first) ?></a>
  <?php else: ?><button class="orb" data-d="pass" title="Pass"><?= icon('close') ?></button><button class="orb gold" data-d="super" title="Super spark"><?= icon('star', true) ?></button><button class="orb big" data-d="like" title="Like"><?= icon('favorite', true) ?></button><input class="input grow" id="note" maxlength="200" placeholder="Add a note with your spark…" aria-label="Note"><?php endif; ?>
  <button class="orb" id="reportBtn" data-report="<?= e($first) ?>" title="Block or report" aria-label="Block or report"><?= icon('flag') ?></button>
</div></div>
<script>
document.addEventListener('DOMContentLoaded',()=>{
  const d=document.querySelector('.dock'),id=+d.dataset.id;
  d.addEventListener('click',async e=>{const b=e.target.closest('[data-d]');if(!b)return;const r=await AS.swipe(id,b.dataset.d,null,document.getElementById('note')?.value);if(r&&!r.error&&!r.matched)setTimeout(()=>location.href='<?= url('discover.php') ?>',900);});
  document.querySelectorAll('[data-ice]').forEach(b=>b.addEventListener('click',async()=>{const r=await AS.swipe(id,'like',null,b.dataset.ice);if(r&&!r.error&&!r.matched)setTimeout(()=>location.href='<?= url('discover.php') ?>',900);}));
  document.getElementById('reportBtn').addEventListener('click',async()=>{if(await AS.blockFlow(id,'<?= e($first) ?>'))location.href='<?= url('discover.php') ?>';});
});
</script>
<?php require __DIR__ . '/includes/footer.php';

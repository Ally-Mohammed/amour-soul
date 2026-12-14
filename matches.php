<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/cards.php';
$me = require_login(); $page = 'matches'; $title = 'Matches';
$tab = ($_GET['tab'] ?? 'mutual') === 'likes' ? 'likes' : 'mutual';
$bl = blocked_ids($me['id']); $blSql = $bl ? ' AND u.id NOT IN (' . implode(',', $bl) . ') ' : '';
$mutual = q("SELECT u.* FROM users u JOIN swipes a ON a.from_id=? AND a.to_id=u.id AND a.action<>'pass' JOIN swipes b ON b.from_id=u.id AND b.to_id=? AND b.action<>'pass' WHERE 1 $blSql ORDER BY GREATEST(a.created_at,b.created_at) DESC", [$me['id'], $me['id']])->fetchAll();
$likes = q("SELECT u.*,s.action FROM users u JOIN swipes s ON s.from_id=u.id AND s.to_id=? AND s.action<>'pass' WHERE u.id NOT IN (SELECT to_id FROM swipes WHERE from_id=?) $blSql ORDER BY s.action='super' DESC, s.created_at DESC", [$me['id'], $me['id']])->fetchAll();
$list = $tab === 'mutual' ? $mutual : $likes;
$locked = $tab === 'likes' && !$me['is_vip'];
$vid = (int)($_GET['view'] ?? 0);
$sel = null;
if (!$locked) {
    foreach (array_merge($mutual, $likes) as $x) if ($x['id'] === $vid) $sel = $x;
    if (!$sel && $vid && !in_array($vid, $bl, true)) { $sel = q('SELECT * FROM users WHERE id=? AND role="member"', [$vid])->fetch() ?: null; }
    if (!$sel && $list) $sel = $list[0];
}
$c = $sel ? compat($me, $sel) : null;
$isMutual = $sel ? mutual_match($me['id'], $sel['id']) : false;
$likedMe = $sel ? (bool)q("SELECT 1 FROM swipes WHERE from_id=? AND to_id=? AND action<>'pass'", [$sel['id'], $me['id']])->fetch() : false;
ob_start(); ?>
<?php if (!$sel): ?>
  <div class="card empty pad-lg"><?= icon('favorite', true, '') ?><h2 class="h-md" style="margin:.5rem 0">Your matches will appear here</h2><p>Send sparks in Discover. When it's mutual, you'll unlock the full compatibility breakdown and chat.</p><a class="btn btn-primary" style="margin-top:1rem" href="<?= url('discover.php') ?>">Go to Discover</a></div>
<?php else: $ph = photo_url($sel); [$g1, $g2] = AVATAR_TONES[$sel['id'] % 6]; ?>
  <article class="bigcard">
    <div class="ph" style="background:linear-gradient(150deg,<?= $g1 ?>,<?= $g2 ?>)"><?php if ($ph): ?><img class="cover" src="<?= e($ph) ?>" alt=""><?php else: ?><span class="mono"><?= e(mb_substr($sel['name'], 0, 1)) ?></span><?php endif; ?>
      <div style="position:absolute;top:1rem;left:1rem;z-index:2;display:flex;gap:.5rem;flex-wrap:wrap"><span class="gl"><?= icon('auto_awesome') ?> <?= $c['total'] ?>% soul resonance</span><?php if ($sel['verified']): ?><span class="gl"><?= icon('verified') ?> Verified ID</span><?php endif; ?></div>
      <div class="cap"><div class="row between" style="flex-wrap:wrap"><div><h2><?= e($sel['name']) ?>, <?= age($sel['dob']) ?></h2><div class="small" style="opacity:.92;margin-top:.3rem"><?= icon('location_on') ?> <?= e(trim($sel['city'] . ', ' . $sel['area'], ', ')) ?> &nbsp;•&nbsp; <?= e($sel['occupation']) ?></div></div><?php if (is_online($sel['last_active'])): ?><span class="gl"><span class="online"></span> Active now</span><?php endif; ?></div></div></div>
    <div class="body">
      <?php if ($sel['bio']): ?><p class="serif" style="font-size:19px;font-style:italic;color:var(--text-2)">“<?= e($sel['bio']) ?>”</p><?php endif; ?>
      <div class="row between card" style="padding:.9rem 1.1rem;background:var(--tint);flex-wrap:wrap"><div class="row"><?= icon('volunteer_activism') ?><div><div class="tiny muted">RELATIONAL INTENT</div><b><?= e(INTENTS[$sel['intent']]) ?></b></div></div><span class="chip chip-dark"><?= e($sel['city'] === $me['city'] ? 'Same city' : $sel['city']) ?></span></div>
      <div><h3 class="h-sm" style="font-size:18px;margin-bottom:.7rem"><?= icon('psychology') ?> Compatibility breakdown</h3>
        <div style="display:grid;gap:.9rem;grid-template-columns:repeat(auto-fit,minmax(min(160px,100%),1fr))">
        <?php foreach ([['Values alignment', $c['values']], ['Communication style', $c['comm']], ['Shared life goals', $c['goals']]] as [$l, $v]): ?><div><div class="row between small"><span><?= $l ?></span><b><?= $v ?>%</b></div><div class="bar"><i data-w="<?= $v ?>"></i></div></div><?php endforeach; ?></div></div>
      <?= voice_card($sel) ?>
      <div style="display:grid;gap:1rem;grid-template-columns:repeat(auto-fit,minmax(min(260px,100%),1fr))">
        <?php if ($sel['heart_compass']): ?><div class="prompt"><span class="eyebrow"><?= icon('format_quote', true) ?> Heart compass</span><h3>The key to my heart is…</h3><p><?= e($sel['heart_compass']) ?></p></div><?php endif; ?>
        <?php if ($sel['dream_canvas']): ?><div class="prompt"><span class="eyebrow"><?= icon('format_quote', true) ?> Dream canvas</span><h3>Together we could…</h3><p><?= e($sel['dream_canvas']) ?></p></div><?php endif; ?>
      </div>
      <?php $allTags = user_tags($sel['id']); if ($allTags): ?><div><div class="tiny muted" style="margin-bottom:.5rem">SHARED HARMONIES</div><div class="row" style="flex-wrap:wrap;gap:.4rem"><?php foreach ($allTags as $t): ?><span class="chip <?= in_array($t, $c['shared']) ? 'sel' : '' ?>"><?= e($t) ?></span><?php endforeach; ?></div></div><?php endif; ?>
    </div>
  </article>
  <div class="dock glass" data-id="<?= $sel['id'] ?>">
    <?php if ($isMutual): ?>
      <a class="btn btn-primary grow" href="<?= url('messages.php?with=' . $sel['id']) ?>"><?= icon('chat_bubble') ?> Message <?= e(explode(' ', $sel['name'])[0]) ?></a>
      <button class="orb" id="blkBtn" title="Block or report"><?= icon('flag') ?></button>
    <?php else: ?>
      <button class="orb" data-d="pass" title="Pass"><?= icon('close') ?></button>
      <button class="orb gold" data-d="super" title="Super spark"><?= icon('star', true) ?></button>
      <button class="orb big" data-d="like" title="Like"><?= icon('favorite', true) ?></button>
      <input class="input grow" id="note" maxlength="200" placeholder="Send a thoughtful compliment…" aria-label="Compliment">
    <?php endif; ?>
  </div>
<?php endif; ?>
<?php $mainHtml = ob_get_clean();
if (!empty($_GET['partial'])) { echo $mainHtml; exit; }
$scripts = ['matches.js'];
require __DIR__ . '/includes/header.php'; ?>
<div class="wrap" style="padding-top:1.5rem"><div class="m-layout">
<aside class="aside">
  <div class="card pad"><div class="row between"><h2 class="h-sm">Curated affinities</h2><span class="chip"><?= count($mutual) + count($likes) ?> potential</span></div>
    <div class="seg" style="margin-top:.9rem"><a class="<?= $tab === 'mutual' ? 'on' : '' ?>" href="?tab=mutual">Mutual (<?= count($mutual) ?>)</a><a class="<?= $tab === 'likes' ? 'on' : '' ?>" href="?tab=likes">Likes you <span class="badge"><?= count($likes) ?></span></a></div></div>
  <div class="card pad"><div class="row between"><h3 class="h-sm" style="font-size:18px"><?= $tab === 'mutual' ? 'Mutual match stack' : 'Admirers' ?></h3><span class="muted tiny">VERIFIED SINGLES</span></div>
    <div class="stack-list" style="margin-top:.8rem">
    <?php if (!$list): ?><div class="empty small"><?= $tab === 'mutual' ? 'No mutual matches yet. Send a few sparks from Discover.' : 'No new admirers right now.' ?></div>
    <?php else: foreach ($list as $u): $cc = compat($me, $u); $blur = $locked; ?>
      <a class="rowitem <?= $sel && $sel['id'] === $u['id'] ? 'on' : '' ?>" style="<?= $sel && $sel['id'] === $u['id'] ? 'background:var(--tint3)' : '' ?>" href="<?= $blur ? url('vip.php') : '?tab=' . $tab . '&view=' . $u['id'] ?>" <?= $blur ? '' : 'data-view="' . $u['id'] . '"' ?>>
        <span style="<?= $blur ? 'filter:blur(6px)' : '' ?>"><?= avatar($u, 46) ?></span>
        <div class="grow"><b class="small" style="<?= $blur ? 'filter:blur(5px)' : '' ?>"><?= e(explode(' ', $u['name'])[0]) ?>, <?= age($u['dob']) ?></b><div class="muted" style="font-size:11px"><?= e($u['city']) ?> · <?= e(intent_label($u['intent'])) ?></div></div>
        <span class="spark"><?= $cc['total'] ?>%</span></a>
    <?php endforeach; endif; ?></div>
    <?php if ($locked && $likes): ?><a class="btn btn-primary btn-block btn-sm" href="<?= url('vip.php') ?>"><?= icon('lock_open') ?> See who likes you</a><?php endif; ?></div>
</aside>

<section id="matchMain"><?= $mainHtml ?></section></div></div>
<?php require __DIR__ . '/includes/footer.php';

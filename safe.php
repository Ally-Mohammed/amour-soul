<?php
/** Public, tokenised "safe date" page for a trusted friend. No login. */
require_once __DIR__ . '/includes/bootstrap.php';
$s = q('SELECT s.*,u.name uname FROM safe_shares s JOIN users u ON u.id=s.user_id WHERE token=?', [preg_replace('/[^a-f0-9]/', '', $_GET['t'] ?? '')])->fetch();
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta http-equiv="refresh" content="30"><meta name="robots" content="noindex">
<title>Safe date check-in · Amour &amp; Soul</title><link rel="stylesheet" href="<?= url('assets/css/style.css') ?>"><link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600&family=Plus+Jakarta+Sans:wght@400..800&family=Material+Symbols+Outlined" rel="stylesheet"></head>
<body><div class="auth"><div class="card pad-lg" style="text-align:center"><img src="<?= url('assets/img/logo.svg') ?>" width="52" height="52" alt="Amour &amp; Soul" style="margin:0 auto .8rem">
<?php if (!$s): ?><h1 class="h-md">Link not found</h1><p class="muted" style="margin-top:.6rem">This safe-date link is invalid or was removed.</p>
<?php else: $safe = (bool)$s['checked_in_at']; $past = strtotime($s['starts_at']) < time(); ?>
  <div class="orb big" style="margin:0 auto 1rem;<?= $safe ? 'background:var(--ok)' : '' ?>"><?= $safe ? '<span class="material-symbols-outlined" style="font-variation-settings:\'FILL\' 1">verified_user</span>' : '<span class="material-symbols-outlined" style="font-variation-settings:\'FILL\' 1">shield</span>' ?></div>
  <div class="eyebrow">Safe date check-in</div>
  <h1 class="h-md" style="margin:.4rem 0"><?= e($s['uname']) ?> is meeting <?= e($s['partner_name']) ?></h1>
  <p class="muted"><?= e($s['place']) ?><br><?= date('l j M, g:i a', strtotime($s['starts_at'])) ?></p>
  <div class="flash" style="margin:1.2rem 0 0;<?= $safe ? '' : ($past ? 'background:#ffdad6;color:#93000a' : '') ?>"><?= $safe ? e($s['uname']) . ' checked in safe at ' . date('g:i a', strtotime($s['checked_in_at'])) : ($past ? 'The date has started and there is no check-in yet. Please call or message ' . e($s['uname']) . '.' : 'The date has not started yet. This page refreshes every 30 seconds.') ?></div>
<?php endif; ?></div></div></body></html>

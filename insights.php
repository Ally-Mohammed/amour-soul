<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/cards.php';
$me = require_login(); $page = 'insights'; $title = 'Insights'; $uid = $me['id'];
$days = []; for ($i = 6; $i >= 0; $i--) $days[date('Y-m-d', strtotime("-$i day"))] = ['v' => 0, 'l' => 0];
foreach (q('SELECT day, COUNT(*) n FROM profile_views WHERE viewed_id=? AND day>=DATE_SUB(CURDATE(),INTERVAL 6 DAY) GROUP BY day', [$uid])->fetchAll() as $r) if (isset($days[$r['day']])) $days[$r['day']]['v'] = (int)$r['n'];
foreach (q("SELECT DATE(created_at) d, COUNT(*) n FROM swipes WHERE to_id=? AND action<>'pass' AND created_at>=DATE_SUB(CURDATE(),INTERVAL 6 DAY) GROUP BY d", [$uid])->fetchAll() as $r) if (isset($days[$r['d']])) $days[$r['d']]['l'] = (int)$r['n'];
$tv = array_sum(array_column($days, 'v')); $tl = array_sum(array_column($days, 'l'));
$matches = (int)q("SELECT COUNT(*) FROM swipes a JOIN swipes b ON a.from_id=b.to_id AND a.to_id=b.from_id WHERE a.from_id=? AND a.action<>'pass' AND b.action<>'pass'", [$uid])->fetchColumn();
$bl = blocked_ids($uid); $blSql = $bl ? ' AND u.id NOT IN (' . implode(',', $bl) . ')' : '';
$viewers = q("SELECT u.*,MAX(v.created_at) at FROM profile_views v JOIN users u ON u.id=v.viewer_id WHERE v.viewed_id=? $blSql GROUP BY u.id ORDER BY at DESC LIMIT 12", [$uid])->fetchAll();
$max = max(1, ...array_values(array_map(fn($d) => max($d["v"], $d["l"]), $days))); $boost = is_boosted($me);
require __DIR__ . '/includes/header.php'; ?>
<div class="wrap" style="padding-top:1.5rem;max-width:1000px">
  <div class="sec-head"><div><div class="eyebrow">Your week on Amour &amp; Soul</div><h1 class="h-lg">Insights</h1></div>
    <button class="btn <?= $boost ? 'btn-glass' : 'btn-primary' ?>" id="boostBtn" <?= $boost ? 'disabled' : '' ?>><?= icon('rocket_launch') ?> <?= $boost ? 'Boost live until ' . date('g:i a', strtotime($me['boost_until'])) : 'Boost my profile (30 min)' ?></button></div>
  <div class="bento">
    <div class="card pad-lg b-chart"><div class="row between"><b>Profile views &amp; likes, last 7 days</b><span class="row small"><span class="key v"></span>Views <span class="key l"></span>Likes</span></div>
      <svg viewBox="0 0 420 170" style="width:100%;margin-top:.8rem" role="img" aria-label="Chart of views and likes">
        <?php $i = 0; foreach ($days as $d => $x): $bx = 20 + $i * 57; $hv = 120 * $x['v'] / $max; $hl = 120 * $x['l'] / $max; ?>
          <rect class="bar-v" x="<?= $bx ?>" y="<?= 130 - $hv ?>" width="20" height="<?= max(2, $hv) ?>" rx="6" style="--d:<?= $i ?>"/><rect class="bar-l" x="<?= $bx + 24 ?>" y="<?= 130 - $hl ?>" width="20" height="<?= max(2, $hl) ?>" rx="6" style="--d:<?= $i ?>"/>
          <text x="<?= $bx + 22 ?>" y="152" text-anchor="middle" font-size="11" fill="var(--text-2)"><?= date('D', strtotime($d)) ?></text><?php $i++; endforeach; ?></svg></div>
    <div class="card pad-lg b-stat"><div class="muted small">Views</div><div class="serif big"><?= $tv ?></div></div>
    <div class="card pad-lg b-stat"><div class="muted small">Likes received</div><div class="serif big"><?= $tl ?></div></div>
    <div class="card pad-lg b-stat"><div class="muted small">Mutual matches</div><div class="serif big"><?= $matches ?></div></div>
    <div class="card pad-lg b-view"><div class="row between"><b><?= icon('visibility') ?> Who viewed you</b><?php if (!$me['is_vip']): ?><a class="chip chip-dark" href="<?= url('vip.php') ?>">VIP</a><?php endif; ?></div>
      <div style="margin-top:.8rem"><?php foreach ($viewers as $v): ?><a class="rowitem" href="<?= $me['is_vip'] ? url('user.php?id=' . $v['id']) : url('vip.php') ?>"><span style="<?= $me['is_vip'] ? '' : 'filter:blur(6px)' ?>"><?= avatar($v, 40) ?></span><div class="grow small"><b style="<?= $me['is_vip'] ? '' : 'filter:blur(5px)' ?>"><?= e(explode(' ', $v['name'])[0]) ?>, <?= age($v['dob']) ?></b><div class="muted" style="font-size:11px"><?= time_ago($v['at']) ?></div></div></a><?php endforeach; ?>
      <?php if (!$viewers): ?><div class="muted small">No views yet. Add photos and a voice intro to get noticed.</div><?php endif; ?></div></div>
  </div></div>
<script>document.getElementById('boostBtn')?.addEventListener('click',async()=>{const r=await AS.api('boost');if(r.error){AS.fail(r);return}AS.later('Your profile is boosted and first in line for 30 minutes.','success','Boost is live');location.reload()});</script>
<?php require __DIR__ . '/includes/footer.php';

<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/cards.php';
$me = require_login(); $page = 'dashboard'; $title = 'Dashboard'; $uid = (int)$me['id'];
$first = explode(' ', $me['name'])[0];
$h = (int)date('G'); $greet = $h < 12 ? 'Good morning' : ($h < 17 ? 'Good afternoon' : 'Good evening');

/* Key numbers */
$bl = blocked_ids($uid); $blSql = $bl ? ' AND u.id NOT IN (' . implode(',', array_map('intval', $bl)) . ')' : '';
$blFromSql = $bl ? ' AND from_id NOT IN (' . implode(',', array_map('intval', $bl)) . ')' : '';
$likes = (int)q("SELECT COUNT(*) FROM swipes WHERE to_id=? AND action<>'pass' $blFromSql AND from_id NOT IN (SELECT to_id FROM swipes WHERE from_id=?)", [$uid, $uid])->fetchColumn();
$matches = (int)q("SELECT COUNT(*) FROM swipes a JOIN swipes b ON a.from_id=b.to_id AND a.to_id=b.from_id WHERE a.from_id=? AND a.action<>'pass' AND b.action<>'pass'", [$uid])->fetchColumn();
$unread = unread_messages($uid);
$views = (int)q('SELECT COUNT(*) FROM profile_views WHERE viewed_id=? AND day>=DATE_SUB(CURDATE(),INTERVAL 6 DAY)', [$uid])->fetchColumn();

/* Top matches for today */
$top = deck_candidates($me, parse_filters([]), 5)['items'];

/* Recent conversations */
$chats = q("SELECT u.*, m.body last_body, m.kind last_kind, m.created_at last_at,
    (SELECT COUNT(*) FROM messages x WHERE x.from_id=u.id AND x.to_id=? AND x.read_at IS NULL) unread
  FROM messages m JOIN users u ON u.id = IF(m.from_id=?, m.to_id, m.from_id)
  WHERE m.id IN (SELECT MAX(id) FROM messages WHERE (from_id=? OR to_id=?) AND kind<>'system' GROUP BY IF(from_id=?, to_id, from_id)) $blSql
  ORDER BY m.id DESC LIMIT 5", [$uid, $uid, $uid, $uid, $uid])->fetchAll();

/* Upcoming dates and salons */
$dates = q("SELECT d.*, u.name pname, u.id pid, u.photo, u.verified FROM date_proposals d JOIN users u ON u.id = IF(d.from_id=?, d.to_id, d.from_id)
  WHERE d.status='accepted' AND d.starts_at>NOW() AND (d.from_id=? OR d.to_id=?) $blSql ORDER BY d.starts_at LIMIT 3", [$uid, $uid, $uid])->fetchAll();
$events = q('SELECT e.*,(SELECT COUNT(*) FROM event_rsvps r WHERE r.event_id=e.id AND r.user_id=?) going FROM events e WHERE starts_at>NOW() ORDER BY (city=?) DESC, starts_at LIMIT 2', [$uid, $me['city']])->fetchAll();

/* Profile strength */
$tags = user_tags($uid);
$checks = [
  ['Add a profile photo', !empty($me['photo']), 'profile.php', 'add_a_photo'],
  ['Write a short bio', !empty($me['bio']), 'profile.php', 'edit_note'],
  ['Record a voice intro', !empty($me['voice_intro']), 'profile.php', 'mic'],
  ['Pick at least 5 interests', count($tags) >= 5, 'profile.php', 'interests'],
  ['Take the compatibility quiz', count(quiz_answers($uid)) >= 8, 'quiz.php', 'psychology'],
  ['Get your photo verified', (bool)$me['verified'], 'profile.php', 'verified'],
];
$done = count(array_filter($checks, fn($c) => $c[1])); $strength = (int)round(100 * $done / count($checks));
require __DIR__ . '/includes/header.php'; ?>
<div class="dash">
  <div class="dash-head">
    <div><h1 class="serif"><?= $greet ?>, <?= e($first) ?></h1><p class="muted"><?= date('l, j F') ?><?= $unread || $likes ? ' · ' . ($likes ? $likes . ' new like' . ($likes > 1 ? 's' : '') : '') . ($likes && $unread ? ' and ' : '') . ($unread ? $unread . ' unread message' . ($unread > 1 ? 's' : '') : '') : '' ?></p></div>
    <div class="row" style="flex-wrap:wrap;gap:.5rem">
      <button type="button" class="btn btn-glass btn-sm" data-open-photo-studio><?= icon('add_a_photo') ?> Set photo</button>
      <a class="btn btn-glass btn-sm" href="<?= url('profile.php') ?>"><?= icon('edit') ?> Edit profile</a>
      <a class="btn btn-primary btn-sm" href="<?= url('discover.php') ?>"><?= icon('explore') ?> Start discovering</a>
    </div>
  </div>

  <div class="kpis">
    <a class="kpi" href="<?= url('matches.php?tab=likes') ?>"><span class="ic"><?= icon('favorite', true) ?></span><div><b><?= $likes ?></b><span>New likes</span></div></a>
    <a class="kpi" href="<?= url('matches.php') ?>"><span class="ic"><?= icon('diversity_1', true) ?></span><div><b><?= $matches ?></b><span>Matches</span></div></a>
    <a class="kpi" href="<?= url('messages.php') ?>"><span class="ic"><?= icon('chat_bubble', true) ?></span><div><b><?= $unread ?></b><span>Unread messages</span></div></a>
    <a class="kpi" href="<?= url('insights.php') ?>"><span class="ic"><?= icon('visibility', true) ?></span><div><b><?= $views ?></b><span>Profile views, 7 days</span></div></a>
  </div>

  <div class="dash-grid">
    <div class="dash-col">
      <section class="panel"><div class="panel-h"><h2>Top matches for you</h2><a href="<?= url('discover.php') ?>">See all</a></div>
        <?php if (!$top): ?><div class="empty small">No new people right now. Widen your filters in Discover or check back soon.</div><?php endif; ?>
        <div class="mini-list"><?php foreach ($top as [$u, $c]): ?>
          <a class="mini" href="<?= url("user.php?id=" . $u["id"]) ?>" data-profile="<?= (int)$u['id'] ?>"><?= avatar($u, 48) ?><div class="grow"><b><?= e(explode(' ', $u['name'])[0]) ?>, <?= age($u['dob']) ?><?php if ($u['verified']): ?> <?= icon('verified', true, 'ok') ?><?php endif; ?></b><small><?= e($u['city']) ?> · <?= e(intent_label($u['intent'])) ?></small></div><span class="pct"><?= $c['total'] ?>%</span></a>
        <?php endforeach; ?></div></section>

      <section class="panel"><div class="panel-h"><h2>Recent conversations</h2><a href="<?= url('messages.php') ?>">Open messages</a></div>
        <?php if (!$chats): ?><div class="empty small">No conversations yet. Match with someone to start chatting.</div><?php endif; ?>
        <div class="mini-list"><?php foreach ($chats as $t): ?>
          <a class="mini" href="<?= url('messages.php?with=' . $t['id']) ?>"><?= avatar($t, 44) ?><div class="grow"><b><?= e($t['name']) ?></b><small class="clip"><?= $t['last_kind'] === 'voice' ? 'Voice note' : ($t['last_kind'] === 'image' ? 'Photo' : ($t['last_kind'] === 'date' ? 'Date proposal' : e(mb_strimwidth((string)$t['last_body'], 0, 60, '...')))) ?></small></div><div class="meta"><small><?= time_ago($t['last_at']) ?></small><?php if ($t['unread']): ?><span class="badge"><?= $t['unread'] ?></span><?php endif; ?></div></a>
        <?php endforeach; ?></div></section>
    </div>

    <div class="dash-col">
      <section class="panel"><div class="panel-h"><h2>Profile strength</h2><span class="muted small"><?= $done ?> of <?= count($checks) ?> done</span></div>
        <div class="row" style="gap:1rem;margin-bottom:.8rem"><div class="ring" style="--p:<?= $strength ?>;width:68px;height:68px"><b style="width:54px;height:54px"><?= $strength ?>%</b></div><p class="muted small" style="line-height:1.5"><?= $strength >= 100 ? 'Your profile is complete. Great work.' : 'Complete profiles get noticeably more sparks.' ?></p></div>
        <ul class="checklist">
          <?php foreach ($checks as [$l, $ok, $href, $ic]): ?>
            <li class="<?= $ok ? 'ok' : '' ?>">
              <?php if ($l === 'Add a profile photo'): ?>
                <a href="#" data-open-photo-studio><?= icon($ok ? 'check_circle' : $ic, $ok) ?><span><?= e($l) ?></span><?php if (!$ok): ?><span class="chip" style="font-size:11px;padding:.2rem .5rem">Studio</span><?= icon('chevron_right') ?><?php endif; ?></a>
              <?php else: ?>
                <a href="<?= url($href) ?>"><?= icon($ok ? 'check_circle' : $ic, $ok) ?><span><?= e($l) ?></span><?php if (!$ok): ?><?= icon('chevron_right') ?><?php endif; ?></a>
              <?php endif; ?>
            </li>
          <?php endforeach; ?>
        </ul></section>

      <section class="panel"><div class="panel-h"><h2>Coming up</h2><a href="<?= url('feed.php') ?>">Salons</a></div>
        <?php foreach ($dates as $d): ?><a class="mini" href="<?= url('messages.php?with=' . $d['pid']) ?>"><span class="ic-box"><?= icon('event_available', true) ?></span><div class="grow"><b><?= e($d['title']) ?></b><small>with <?= e(explode(' ', $d['pname'])[0]) ?> · <?= date('D j M, g:i a', strtotime($d['starts_at'])) ?></small></div></a><?php endforeach; ?>
        <?php foreach ($events as $ev): ?><a class="mini" href="<?= url('feed.php') ?>"><span class="ic-box"><?= icon(preg_match('/^[a-z_]+$/', (string)$ev['emoji']) ? $ev['emoji'] : 'event') ?></span><div class="grow"><b><?= e($ev['title']) ?></b><small><?= date('D j M, g:i a', strtotime($ev['starts_at'])) ?> · <?= e($ev['city']) ?></small></div><?php if ($ev['going']): ?><span class="chip sel">Going</span><?php endif; ?></a><?php endforeach; ?>
        <?php if (!$dates && !$events): ?><div class="empty small">Nothing scheduled. Plan a date from any chat.</div><?php endif; ?></section>

      <?php if (!$me['is_vip']): ?><a class="promo" href="<?= url('vip.php') ?>"><?= icon('workspace_premium', true) ?><div><b>Upgrade to VIP</b><small>See who likes you, boost your profile and rewind a swipe.</small></div><?= icon('chevron_right') ?></a>
      <?php elseif (!is_boosted($me)): ?><a class="promo" href="<?= url('insights.php') ?>"><?= icon('rocket_launch', true) ?><div><b>Boost your profile</b><small>Be first in line for 30 minutes.</small></div><?= icon('chevron_right') ?></a><?php endif; ?>
    </div>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php';

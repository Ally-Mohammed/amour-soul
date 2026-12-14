<?php
const INTERESTS = ['Coastal Walks','Swahili Poetry','Taarab Nights','Nyama Choma','Afrobeats','Jazz Nights','Film Photography','Sunset Hikes','Pottery','Book Club','Travel','Faith & Gratitude','Football','Gym & Wellness','Cooking','Gardening','Art Galleries','Road Trips'];
const CITIES = ['Mombasa','Nairobi','Nyeri','Kisumu','Nakuru','Eldoret','Malindi','Kilifi','Thika','Machakos','Nanyuki','Kisii'];
const VIBES = ['Open to coffee','Sunset walk?','Book and chai','Weekend road trip','Cooking tonight','Taarab mood','Gym buddy wanted','Just here for good vibes'];
const QUIZ = [
  ['Your ideal Saturday is…', ['Sunrise on the beach','Cosy day at home','A spontaneous trip','Out with friends']],
  ['When we disagree, I…', ['Talk it out right away','Cool off, then talk','Write what I feel','Use humour to soften it']],
  ['I feel most loved through…', ['Words of affirmation','Quality time','Acts of service','Thoughtful gifts & touch']],
  ['Faith and values in my life are…', ['Central to everything','Important to me','Private and personal','Flexible and evolving']],
  ['My money mindset is…', ['Save first','A healthy balance','Invest and build','Enjoy the moment']],
  ['Family and children…', ['Want them soon','Someday, not yet','Still figuring it out','Not for me']],
  ['My social energy is…', ['Happiest at home','A small close circle','Social butterfly','Depends on the week']],
  ['I fall in love…', ['Slowly and surely','Steadily','Fast, when I know','Wherever life leads']],
];
const INTENTS = ['marriage'=>'Marriage & long-term','serious'=>'Serious romance','casual'=>'Casual to serious','friendship'=>'Soulful friendship','new_in_town'=>'New in town'];

function wave_bars(int $seed = 7, int $n = 14): string {
    $o = '<span class="wave">';
    for ($i = 0; $i < $n; $i++) { $h = 6 + (($seed * ($i + 3) * 7) % 16); $o .= '<i style="--h:' . $h . 'px;--i:' . $i . '"></i>'; }
    return $o . '</span>';
}
function voice_card(array $u): string {
    if (empty($u['voice_intro'])) return '';
    $src = $u['voice_intro'] === 'demo' ? '' : url('uploads/voice/' . $u['voice_intro']);
    return '<div class="voice" data-voice data-src="' . e($src) . '"><button class="pl" aria-label="Play voice intro">' . icon('play_arrow', true) . '</button>
      <div class="tx"><b>Voice intro</b><span>' . e($u['voice_caption'] ?: 'Say hello with my voice…') . '</span></div>' . wave_bars($u['id']) . '</div>';
}
/** Discovery card with like / star / pass orbs. */
function dcard(array $u, array $me, ?array $c = null): string {
    $c ??= compat($me, $u);
    $tags = array_slice(user_tags($u['id']), 0, 3);
    $ph = photo_url($u);
    [$g1, $g2] = AVATAR_TONES[$u['id'] % count(AVATAR_TONES)];
    ob_start(); ?>
    <article class="dcard" data-id="<?= $u['id'] ?>">
      <div class="ph" style="background:linear-gradient(150deg,<?= $g1 ?>,<?= $g2 ?>)">
        <?php if ($ph): ?><img class="cover" src="<?= e($ph) ?>" alt="<?= e($u['name']) ?>" loading="lazy"><?php else: ?><span class="mono"><?= e(mb_substr($u['name'], 0, 1)) ?></span><?php endif; ?>
        <a class="info-btn" href="<?= url('user.php?id=' . $u['id']) ?>" data-profile="<?= $u['id'] ?>" aria-label="View full profile"><?= icon('info') ?></a>
        <div class="top"><span class="gl"><?= icon($u['verified'] ? 'verified' : 'person') ?> <?= $u['verified'] ? 'Verified' : 'New' ?><?= is_boosted($u) ? ' ' . icon('rocket_launch') : '' ?></span><span class="gl gl-match"><?= icon('favorite', true) ?> <?= $c['total'] ?>% match</span></div>
        <div class="cap"><h3><?= e(explode(' ', $u['name'])[0]) ?>, <?= age($u['dob']) ?><small><?= e($u['area'] ?: $u['city']) ?></small></h3>
          <div class="row" style="margin-top:.4rem;flex-wrap:wrap"><span class="gl"><?= e(intent_label($u['intent'])) ?></span><span class="small" style="opacity:.9"><?= e($u['occupation']) ?></span></div></div>
      </div>
      <div class="bd">
        <?php if (!empty($u['vibe'])): ?><span class="vibe"><?= icon('auto_awesome', true) ?> <?= e($u['vibe']) ?></span><?php endif; ?>
        <?php if (!empty($u['bio'])): ?><p class="bio-s"><?= e(mb_strimwidth($u['bio'], 0, 110, '…')) ?></p><?php endif; ?>
        <?= voice_card($u) ?>
        <div class="row" style="flex-wrap:wrap;gap:.4rem"><?php foreach ($tags as $t): ?><span class="chip"><?= e($t) ?></span><?php endforeach; ?></div>
        <div class="actions">
          <button class="orb" data-act="pass" title="Pass"><?= icon('close') ?></button>
          <button class="orb gold" data-act="super" title="Super spark"><?= icon('star', true) ?></button>
          <button class="orb big" data-act="like" title="Like"><?= icon('favorite', true) ?></button>
        </div>
      </div>
    </article>
    <?php return ob_get_clean();
}
function eligible_sql(array $me): array {
    // Returns [sql fragment, params] for gender preference + not blocked + not already swiped
    $w = ' u.id<>? AND u.role="member" ';
    $p = [$me['id']];
    if ($me['seeking'] !== 'everyone') { $w .= ' AND u.gender=? '; $p[] = $me['seeking']; }
    $w .= ' AND (u.seeking="everyone" OR u.seeking=?) '; $p[] = $me['gender'];
    $bl = blocked_ids($me['id']);
    if ($bl) { $w .= ' AND u.id NOT IN (' . implode(',', array_map('intval', $bl)) . ') '; }
    return [$w, $p];
}

/** Chat card for a date proposal. */
function date_card_html(int $pid, int $uid): string {
    $d = q('SELECT d.*,u.name fname FROM date_proposals d JOIN users u ON u.id=d.from_id WHERE d.id=?', [$pid])->fetch();
    if (!$d) return '<div class="sys">Date proposal removed</div>';
    $mine = (int)$d['from_id'] === $uid; $st = $d['status'];
    $badge = $st === 'accepted' ? '<span class="spark">Accepted by both</span>' : ($st === 'declined' ? '<span class="chip">Declined</span>' : '<span class="chip">Awaiting reply</span>');
    $act = '';
    if ($st === 'pending' && !$mine) $act = '<div class="row" style="margin-top:.8rem"><button class="btn btn-primary btn-sm" data-date-resp="accept" data-id="' . $pid . '">Accept</button><button class="btn btn-glass btn-sm" data-date-resp="decline" data-id="' . $pid . '">Not this time</button></div>';
    if ($st === 'accepted') $act = '<div class="row" style="margin-top:.8rem;flex-wrap:wrap"><a class="btn btn-glass btn-sm" href="' . url('ics.php?id=' . $pid) . '">' . icon('event') . ' Add to calendar</a><a class="btn btn-glass btn-sm" target="_blank" rel="noopener" href="https://www.google.com/maps/search/?api=1&query=' . rawurlencode($d['place']) . '">' . icon('map') . ' Map</a></div>';
    return '<div class="date-card"><div class="row between"><b class="small">' . icon('event_available') . ' Date proposal</b>' . $badge . '</div><h3 class="serif" style="font-size:22px;margin:.5rem 0 .2rem">' . e($d['title']) . '</h3><div class="muted small">' . e($d['place']) . '<br>' . date('l j M, g:i a', strtotime($d['starts_at'])) . ($mine ? ' · you proposed' : ' · from ' . e(explode(' ', $d['fname'])[0])) . '</div>' . $act . '</div>';
}

/** Read discovery filters from GET/POST input. */
function parse_filters(array $src): array {
    $f = ['intent' => $src['intent'] ?? '', 'city' => $src['city'] ?? '', 'seeking' => $src['seeking'] ?? '', 'tag' => $src['tag'] ?? '',
          'amin' => max(18, min(80, (int)($src['amin'] ?? 18))), 'amax' => max(18, min(80, (int)($src['amax'] ?? 60))),
          'verified' => !empty($src['verified']), 'online' => !empty($src['online'])];
    if (!array_key_exists($f['intent'], INTENTS)) $f['intent'] = '';
    if (!in_array($f['city'], CITIES, true)) $f['city'] = '';
    if (!in_array($f['seeking'], ['woman', 'man'], true)) $f['seeking'] = '';
    if (!in_array($f['tag'], INTERESTS, true)) $f['tag'] = '';
    if ($f['amax'] < $f['amin']) $f['amax'] = $f['amin'];
    return $f;
}
/** Ranked, filtered list of people the member has not swiped yet. Returns ['items'=>[[user,compat],...],'total'=>n]. */
function deck_candidates(array $me, array $f, int $limit = 8, array $exclude = []): array {
    [$w, $p] = eligible_sql($me);
    $w .= ' AND u.id NOT IN (SELECT to_id FROM swipes WHERE from_id=?) '; $p[] = $me['id'];
    if ($f['seeking']) { $w .= ' AND u.gender=? '; $p[] = $f['seeking']; }
    if ($f['tag']) { $w .= ' AND u.id IN (SELECT user_id FROM user_interests WHERE tag=?) '; $p[] = $f['tag']; }
    if ($f['intent']) { $w .= ' AND u.intent=? '; $p[] = $f['intent']; }
    if ($f['city']) { $w .= ' AND u.city=? '; $p[] = $f['city']; }
    $w .= ' AND TIMESTAMPDIFF(YEAR,u.dob,CURDATE()) BETWEEN ? AND ? '; array_push($p, $f['amin'], $f['amax']);
    if ($f['verified']) $w .= ' AND u.verified=1 ';
    if ($f['online']) $w .= ' AND u.last_active > DATE_SUB(NOW(), INTERVAL 15 MINUTE) ';
    $rows = q("SELECT u.* FROM users u WHERE $w ORDER BY (u.boost_until>NOW()) DESC, u.is_vip DESC, (u.city=?) DESC, u.last_active DESC LIMIT 200", array_merge($p, [$me['city']]))->fetchAll();
    $scored = array_map(fn($u) => [$u, compat($me, $u)], $rows);
    usort($scored, fn($a, $b) => [is_boosted($b[0]), $b[1]['total']] <=> [is_boosted($a[0]), $a[1]['total']]);
    $total = count($scored);
    if ($exclude) $scored = array_values(array_filter($scored, fn($x) => !in_array((int)$x[0]['id'], $exclude, true)));
    return ['items' => array_slice($scored, 0, $limit), 'total' => $total];
}

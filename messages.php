<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/cards.php';
$me = require_login(); $page = 'messages'; $title = 'Messages'; $uid = $me['id'];
ensure_chat_tables();
$bl = blocked_ids($uid); $blSql = $bl ? ' AND u.id NOT IN (' . implode(',', $bl) . ') ' : '';
$threads = q("SELECT u.*,
   (pc.partner_id IS NOT NULL) is_pinned,
   COALESCE(cc.cleared_before_id, 0) cleared_before_id,
   (SELECT COALESCE(NULLIF(m.body,''),CONCAT('[',m.kind,']')) FROM messages m WHERE ((m.from_id=u.id AND m.to_id=?) OR (m.from_id=? AND m.to_id=u.id)) AND m.id > COALESCE(cc.cleared_before_id,0) ORDER BY m.id DESC LIMIT 1) last_body,
   (SELECT m.kind FROM messages m WHERE ((m.from_id=u.id AND m.to_id=?) OR (m.from_id=? AND m.to_id=u.id)) AND m.id > COALESCE(cc.cleared_before_id,0) ORDER BY m.id DESC LIMIT 1) last_kind,
   (SELECT m.created_at FROM messages m WHERE ((m.from_id=u.id AND m.to_id=?) OR (m.from_id=? AND m.to_id=u.id)) AND m.id > COALESCE(cc.cleared_before_id,0) ORDER BY m.id DESC LIMIT 1) last_at,
   (SELECT COUNT(*) FROM messages m WHERE m.from_id=u.id AND m.to_id=? AND m.read_at IS NULL AND m.id > COALESCE(cc.cleared_before_id,0)) unread
   FROM users u
   JOIN swipes a ON a.from_id=? AND a.to_id=u.id AND a.action<>'pass'
   JOIN swipes b ON b.from_id=u.id AND b.to_id=? AND b.action<>'pass'
   LEFT JOIN pinned_chats pc ON pc.user_id=? AND pc.partner_id=u.id
   LEFT JOIN chat_clears cc ON cc.user_id=? AND cc.partner_id=u.id
   WHERE 1 $blSql
     AND (cc.cleared_before_id IS NULL OR EXISTS (SELECT 1 FROM messages m WHERE ((m.from_id=u.id AND m.to_id=?) OR (m.from_id=? AND m.to_id=u.id)) AND m.id > cc.cleared_before_id))
   ORDER BY is_pinned DESC, (last_at IS NULL), last_at DESC",
   [$uid, $uid, $uid, $uid, $uid, $uid, $uid, $uid, $uid, $uid, $uid, $uid, $uid])->fetchAll();
$with = (int)($_GET['with'] ?? 0); $cur = null; $mutedIds = muted_ids($uid); $chatPrefs = get_chat_prefs($uid);
foreach ($threads as $t) if ($t['id'] === $with) $cur = $t;
if (!$cur && $threads && !$with && !empty($_GET['open'])) $cur = $threads[0];
$msgs = []; $c = null; $wa = ['me' => false, 'them' => false];
if ($cur) {
    $with = (int)$cur['id'];
    $cb = (int)($cur['cleared_before_id'] ?? 0);
    if (!$me['incognito']) q('UPDATE messages SET read_at=NOW() WHERE to_id=? AND from_id=? AND read_at IS NULL', [$uid, $with]);
    $msgs = q('SELECT * FROM messages WHERE ((from_id=? AND to_id=?) OR (from_id=? AND to_id=?)) AND id>? ORDER BY id', [$uid, $with, $with, $uid, $cb])->fetchAll();
    $c = compat($me, $cur);
    $wa['me'] = (bool)q('SELECT 1 FROM whatsapp_consent WHERE user_id=? AND partner_id=?', [$uid, $with])->fetch();
    $wa['them'] = (bool)q('SELECT 1 FROM whatsapp_consent WHERE user_id=? AND partner_id=?', [$with, $uid])->fetch();
}
function day_label(string $d): string { $t = strtotime($d); return date('Y-m-d') === $d ? 'Today' : (date('Y-m-d', strtotime('-1 day')) === $d ? 'Yesterday' : date('l, j F', $t)); }
function render_msg(array $m, int $uid, bool $first = true): string {
    if ($m['kind'] === 'date') return '<div class="dwrap" data-id="' . $m['id'] . '">' . date_card_html((int)$m['body'], $uid) . '</div>';
    if ($m['kind'] === 'system') return '<div class="sys" data-id="' . $m['id'] . '">' . e($m['body']) . '</div>';
    $mine = (int)$m['from_id'] === $uid; $in = '';
    if ($m['kind'] === 'voice') $in = '<div class="voice" data-voice data-src="' . e(media_url($m['media'], 'voice') ?? '') . '" style="background:rgba(255,255,255,.55);color:var(--text)"><button class="pl">' . icon('play_arrow', true) . '</button><div class="tx"><b>Voice note</b><span>' . (int)$m['duration'] . 's</span></div>' . wave_bars((int)$m['id'], 12) . '</div>';
    elseif ($m['kind'] === 'image') $in = '<img class="pic" src="' . e(media_url($m['media'], 'chat') ?? '') . '" alt="Photo">';
    else $in = nl2br(e($m['body']));
    $tick = $mine ? '<span class="material-symbols-outlined rd" style="font-size:14px;' . ($m['read_at'] ? 'color:var(--blush)' : '') . '">' . ($m['read_at'] ? 'done_all' : 'done') . '</span>' : '';
    return '<div class="bub ' . ($mine ? 'out' : 'in') . ($first ? ' first' : '') . '" data-id="' . $m['id'] . '">' . ($mine ? '<button class="unsend" data-unsend="' . $m['id'] . '" title="Unsend" aria-label="Unsend">' . icon('close') . '</button>' : '') . $in . '<div class="meta">' . date('g:i a', strtotime($m['created_at'])) . $tick . '</div></div>';
}
function preview(array $t): string {
    return $t['last_kind'] === 'voice' ? icon('mic') . ' Voice note' : ($t['last_kind'] === 'image' ? icon('photo_camera') . ' Photo' : ($t['last_kind'] === 'date' ? icon('event') . ' Date proposal' : ($t['last_body'] === null ? 'Say hello' : e(mb_strimwidth($t['last_body'], 0, 70, '...')))));
}
$unreadThreads = count(array_filter($threads, fn($t) => $t['unread'] && !in_array($t['id'], $mutedIds)));
$scripts = ['chat.js'];
require __DIR__ . '/includes/header.php'; ?>
<div class="mx <?= $cur ? 'has-cur' : 'no-cur' ?>" id="mx">
  <aside class="mx-list">
    <div class="mx-list-h">
      <div class="row between"><h1 class="serif">Messages</h1><span class="chip"><?= count($threads) ?></span></div>
      <label class="mx-search"><?= icon('search') ?><input type="search" id="threadSearch" placeholder="Search conversations" autocomplete="off" aria-label="Search conversations"></label>
      <div class="mx-tabs" role="tablist"><button class="on" data-f="all" role="tab">All</button><button data-f="unread" role="tab">Unread<?php if ($unreadThreads): ?> <span class="badge"><?= $unreadThreads ?></span><?php endif; ?></button></div>
    </div>
    <div class="mx-threads" id="threadList">
      <?php foreach ($threads as $t): $muted = in_array($t['id'], $mutedIds); ?>
        <a class="mx-thread <?= $cur && $cur['id'] === $t['id'] ? 'on' : '' ?>" href="<?= url('messages.php?with=' . $t['id']) ?>" data-name="<?= e(mb_strtolower($t['name'])) ?>" data-unread="<?= $t['unread'] && !$muted ? 1 : 0 ?>">
          <span class="av-wrap"><?= avatar($t, 48) ?><?php if (is_online($t['last_active'])): ?><i class="dot-on"></i><?php endif; ?></span>
          <span class="mx-t-body"><span class="mx-t-top"><b><?= e($t['name']) ?></b><span class="row" style="gap:.25rem"><?php if (!empty($t['is_pinned'])): ?><span class="mx-pin-ic" title="Pinned"><?= icon('push_pin') ?></span><?php endif; ?><time><?= $t['last_at'] ? time_ago($t['last_at']) : 'New' ?></time></span></span>
            <span class="mx-t-bot"><span class="clip"><?= preview($t) ?></span><?php if ($muted): ?><span class="muted" title="Muted"><?= icon('notifications_off') ?></span><?php elseif ($t['unread']): ?><span class="badge"><?= $t['unread'] ?></span><?php endif; ?></span></span>
        </a>
      <?php endforeach; ?>
      <div class="mx-none" id="threadNone" hidden>No conversations match.</div>
      <?php if (!$threads): ?><div class="mx-none">No conversations yet.<br><a href="<?= url('discover.php') ?>">Find someone to match with</a></div><?php endif; ?>
    </div>
  </aside>

<?php if (!$cur): ?>
  <section class="mx-main mx-empty"><div><span class="ic"><?= icon('forum', true) ?></span><h2 class="serif"><?= $threads ? 'Pick a conversation' : 'Your inbox is waiting' ?></h2><p class="muted"><?= $threads ? 'Choose someone from the list to continue chatting.' : 'When you and someone like each other, your chat appears here.' ?></p><a class="btn btn-primary" href="<?= url($threads ? 'matches.php' : 'discover.php') ?>"><?= $threads ? 'View matches' : 'Start discovering' ?></a></div></section>
<?php else: $first = explode(' ', $cur['name'])[0]; $isPinned = !empty($cur['is_pinned']); $isMuted = in_array($cur['id'], $mutedIds); ?>
  <section class="mx-main" id="mxMain" data-ctheme="<?= e($chatPrefs['theme']) ?>" data-wall="<?= e($chatPrefs['wallpaper']) ?>" data-bubble="<?= e($chatPrefs['bubble']) ?>" data-btn="<?= e($chatPrefs['button']) ?>" style="--chat-dim:<?= round($chatPrefs['dim'] / 100, 2) ?>;<?= $chatPrefs['wallpaper_url'] ? '--chat-wall:url(\'' . e($chatPrefs['wallpaper_url']) . '\');' : '' ?>">
    <header class="mx-head">
      <a class="icon-btn mx-back" href="<?= url('messages.php') ?>" aria-label="Back to conversations"><?= icon('arrow_back') ?></a>
      <span class="av-wrap"><?= avatar($cur, 44) ?><?php if (is_online($cur['last_active'])): ?><i class="dot-on"></i><?php endif; ?></span>
      <div class="who"><b><?= e($cur['name']) ?><?php if ($cur['verified']): ?> <?= icon('verified', true, 'vf') ?><?php endif; ?></b>
        <small><?= is_online($cur['last_active']) ? 'Active now' : 'Active ' . time_ago($cur['last_active']) ?> &middot; <?= e($cur['city']) ?> &middot; <?= $c['total'] ?>% match</small></div>
      <div class="mx-actions">
        <button class="icon-btn" data-plan title="Plan a date" aria-label="Plan a date"><?= icon('event') ?></button>
        <button class="icon-btn" id="chatCustomBtn" data-open-chat-custom title="Customize chat" aria-label="Customize chat"><?= icon('palette') ?></button>
        <button class="icon-btn" id="infoBtn" title="Details and safety" aria-label="Details and safety"><?= icon('info') ?></button>
        <div class="pop">
          <button class="icon-btn" id="chatMoreBtn" title="More options" aria-label="More options"><?= icon('more_vert') ?></button>
          <div class="menu" id="chatMoreMenu">
            <button type="button" data-pin-chat data-pinned="<?= $isPinned ? 1 : 0 ?>"><?= icon('push_pin') ?><span><?= $isPinned ? 'Unpin conversation' : 'Pin conversation' ?></span></button>
            <button type="button" data-mute-chat data-muted="<?= $isMuted ? 1 : 0 ?>"><?= icon($isMuted ? 'notifications_active' : 'notifications_off') ?><span><?= $isMuted ? 'Unmute conversation' : 'Mute conversation' ?></span></button>
            <button type="button" data-open-chat-custom><?= icon('palette') ?><span>Customize chat</span></button>
            <button type="button" data-block-chat style="color:#ba1a1a"><?= icon('block') ?><span>Block or report</span></button>
            <button type="button" data-delete-chat style="color:#ba1a1a"><?= icon('delete') ?><span>Delete conversation</span></button>
          </div>
        </div>
      </div>
    </header>
    <?php if ($wa['me'] && $wa['them']): ?>
      <div class="mx-banner ok"><?= icon('chat', true) ?><span class="grow"><b>WhatsApp unlocked.</b> You both agreed to share numbers.</span><?php if ($cur['whatsapp']): ?><a class="btn btn-wa btn-sm" target="_blank" rel="noopener" href="https://wa.me/<?= e($cur['whatsapp']) ?>">Open WhatsApp</a><?php endif; ?></div>
    <?php elseif ($wa['them']): ?>
      <div class="mx-banner"><?= icon('chat', true) ?><span class="grow"><b><?= e($first) ?></b> would like to continue on WhatsApp.</span><button class="btn btn-wa btn-sm" data-wa>Agree to share</button></div>
    <?php endif; ?>
    <div class="mx-msgs" id="msgs" data-with="<?= $with ?>" data-last="<?= $msgs ? end($msgs)['id'] : 0 ?>" data-day="<?= $msgs ? date('Y-m-d', strtotime(end($msgs)['created_at'])) : '' ?>" data-from="<?= $msgs && in_array(end($msgs)['kind'], ['text', 'voice', 'image']) ? (int)end($msgs)['from_id'] : 0 ?>" data-ts="<?= $msgs ? strtotime(end($msgs)['created_at']) : 0 ?>" data-name="<?= e($first) ?>">
      <?php
        $pd = null; $pf = 0; $pt = 0;
        foreach ($msgs as $m) {
            $d = date('Y-m-d', strtotime($m['created_at'])); $ts = strtotime($m['created_at']);
            if ($d !== $pd) { echo '<div class="day-sep">' . e(day_label($d)) . '</div>'; $pf = 0; $pd = $d; }
            $chat = in_array($m['kind'], ['text', 'voice', 'image']);
            $grp = $chat && (int)$m['from_id'] === $pf && ($ts - $pt) < 300;
            echo render_msg($m, $uid, !$grp);
            $pf = $chat ? (int)$m['from_id'] : 0; $pt = $ts;
        }
        if (!$msgs): ?><div class="mx-hello"><span class="ic"><?= icon('waving_hand', true) ?></span><b>You matched with <?= e($first) ?>.</b><span class="muted small">Start with something only you would say.</span></div><?php endif; ?>
      <div class="typing" id="typing"><?= e($first) ?> is typing...</div>
    </div>
    <div class="mx-composer">
      <div class="mx-quick quick"><button data-say="Deep question: what is one small thing that made you smile today?"><?= icon('psychology_alt') ?> Deep question</button><button data-plan><?= icon('event') ?> Plan a date</button><button data-say="Just wanted to say, talking to you has been the best part of my day."><?= icon('mail') ?> Love note</button><button data-say="Share a track: what song is on repeat for you right now?"><?= icon('music_note') ?> Share a track</button></div>
      <div class="mx-bar"><button class="icon-btn" id="imgBtn" aria-label="Send a photo" title="Send a photo"><?= icon('photo_camera') ?></button><input type="file" id="imgIn" accept="image/*" hidden>
        <input type="text" id="msgIn" placeholder="Write a message to <?= e($first) ?>" maxlength="2000" autocomplete="off" aria-label="Message">
        <button class="icon-btn" id="micBtn" aria-label="Record a voice note" title="Voice note"><?= icon('mic') ?></button><button class="send" id="sendBtn" aria-label="Send"><?= icon('send', true) ?></button></div>
    </div>
  </section>

  <aside class="mx-info" id="chatAside" aria-label="Conversation details">
    <div class="mx-info-h"><b>Details</b><button class="icon-btn" id="infoClose" aria-label="Close details"><?= icon('close') ?></button></div>
    <div class="mx-info-body">
      <div class="info-card">
        <div class="info-photo" id="infoPhoto" style="background:<?= photo_url($cur) ? 'url(\'' . e(photo_url($cur)) . '\') center/cover no-repeat' : 'linear-gradient(150deg,' . AVATAR_TONES[$cur['id'] % 6][0] . ',' . AVATAR_TONES[$cur['id'] % 6][1] . ')' ?>"><?= photo_url($cur) ? '' : e(mb_substr($cur['name'], 0, 1)) ?></div>
        <h3 class="serif" id="infoName"><?= e($cur['name']) ?>, <?= age($cur['dob']) ?><?php if ($cur['verified']): ?> <?= icon('verified', true, 'vf') ?><?php endif; ?></h3>
        <div class="muted small" id="infoSub"><?= e($cur['occupation'] ?: $cur['city']) ?></div>
        <div class="muted small" id="infoMeta" style="font-size:12px;margin-top:.2rem"><?= is_online($cur['last_active']) ? 'Active now' : 'Active ' . time_ago($cur['last_active']) ?> &middot; <?= e($cur['city']) ?><?= $cur['area'] ? ', ' . e($cur['area']) : '' ?></div>
        <?php if ($cur['vibe']): ?><div class="chip sel" id="infoVibe" style="margin-top:.45rem"><?= e($cur['vibe']) ?></div><?php else: ?><div class="chip sel" id="infoVibe" style="margin-top:.45rem" hidden></div><?php endif; ?>
        <p class="info-bio" id="infoBio" <?= $cur['bio'] ? '' : 'hidden' ?>><?= $cur['bio'] ? '&ldquo;' . e($cur['bio']) . '&rdquo;' : '' ?></p>
        <a class="btn btn-glass btn-sm btn-block" href="<?= url('user.php?id=' . $cur['id']) ?>">View full profile</a>
      </div>
      <div class="info-sec" id="infoCompat"><div class="info-t">Compatibility</div>
        <?php foreach ([['Core values', $c['values']], ['Chemistry', $c['comm']], ['Future', $c['goals']]] as [$l, $v]): ?><div class="row between small"><span><?= $l ?></span><b><?= $v ?>%</b></div><div class="bar"><i data-w="<?= $v ?>"></i></div><?php endforeach; ?>
        <?php if ($c['shared']): ?><div class="row" style="flex-wrap:wrap;gap:.3rem;margin-top:.6rem"><?php foreach ($c['shared'] as $s): ?><span class="chip sel"><?= e($s) ?></span><?php endforeach; ?></div><?php endif; ?></div>
      <div class="info-sec" id="infoWa"><div class="info-t">WhatsApp</div>
        <?php if ($wa['me'] && $wa['them']): ?><p class="small muted">Connected. Either of you can stop sharing at any time.</p><button class="btn btn-glass btn-sm btn-block" data-wa-revoke>Stop sharing numbers</button>
        <?php elseif ($wa['me']): ?><p class="small muted">Request sent. Numbers unlock only when <?= e($first) ?> agrees.</p><button class="btn btn-glass btn-sm btn-block" disabled>Waiting for their yes</button>
        <?php elseif ($wa['them']): ?><p class="small muted"><?= e($first) ?> asked to continue on WhatsApp.</p><button class="btn btn-wa btn-sm btn-block" data-wa>Agree to share numbers</button>
        <?php else: ?><p class="small muted">Numbers are shared only when both of you say yes.</p><button class="btn btn-wa btn-sm btn-block" data-wa>Continue on WhatsApp</button><?php endif; ?></div>
      <div class="info-sec"><div class="info-t">Safe date share</div><p class="small muted">Send a live check-in link to a friend before you meet.</p><button class="btn btn-primary btn-sm btn-block" data-open="safeModal">Create a share link</button></div>
      <div class="info-sec"><div class="info-t">Chat controls &amp; safety</div>
        <label class="row small between" style="padding:.3rem 0"><span>Incognito read receipts <?= $me['is_vip'] ? '' : '<span class="chip chip-dark" style="font-size:10px">VIP</span>' ?></span><input type="checkbox" id="incog" <?= $me['incognito'] ? 'checked' : '' ?>></label>
        <button class="btn btn-glass btn-sm btn-block" id="pinBtn" data-pin-chat data-pinned="<?= $isPinned ? 1 : 0 ?>" style="margin-top:.5rem"><?= icon('push_pin') ?> <?= $isPinned ? 'Unpin conversation' : 'Pin conversation' ?></button>
        <button class="btn btn-glass btn-sm btn-block" id="muteBtn" data-mute-chat data-muted="<?= $isMuted ? 1 : 0 ?>" style="margin-top:.5rem"><?= icon($isMuted ? 'notifications_active' : 'notifications_off') ?> <?= $isMuted ? 'Unmute conversation' : 'Mute conversation' ?></button>
        <button class="btn btn-glass btn-sm btn-block" data-open-chat-custom style="margin-top:.5rem"><?= icon('palette') ?> Customize chat window</button>
        <button class="btn btn-glass btn-sm btn-block" id="delChatBtn" data-delete-chat style="margin-top:.5rem;color:#ba1a1a"><?= icon('delete') ?> Delete conversation</button>
        <button class="btn btn-glass btn-sm btn-block" id="blockBtn" data-block-chat style="margin-top:.5rem;color:#ba1a1a"><?= icon('flag') ?> Unmatch, block or report</button></div>
    </div>
  </aside>
  <div class="sheet-back" id="sheetBack"></div>
<?php endif; ?>
</div>
<?php if ($cur): ?>
<div class="modal" id="dateModal"><form class="card pad-lg" id="dateForm"><h2 class="h-sm"><?= icon('event') ?> Plan a date with <?= e(explode(' ', $cur['name'])[0]) ?></h2><p class="muted small" style="margin:.3rem 0 1rem">Pick something low-pressure. Public places first.</p>
  <div class="field"><label class="f">What</label><input class="input" name="title" required maxlength="100" placeholder="Coffee &amp; a slow walk"></div>
  <div class="field"><label class="f">Where</label><input class="input" name="place" required maxlength="160" placeholder="Fort Jesus, Mombasa"></div>
  <div class="field"><label class="f">When</label><input class="input" type="datetime-local" name="starts_at" required min="<?= date('Y-m-d\TH:i') ?>"></div>
  <div class="row"><button type="button" class="btn btn-glass" data-close>Cancel</button><button class="btn btn-primary grow">Send proposal</button></div></form></div>
<div class="modal" id="safeModal"><form class="card pad-lg" id="safeForm"><h2 class="h-sm"><?= icon('shield_with_heart') ?> Safe date share</h2><p class="muted small" style="margin:.3rem 0 1rem">Share the link with someone you trust. It stops working only when you delete it.</p>
  <input type="hidden" name="partner" value="<?= e(explode(' ', $cur['name'])[0]) ?>">
  <div class="field"><label class="f">Where are you meeting?</label><input class="input" name="place" required maxlength="160" placeholder="Café name, area"></div>
  <div class="field"><label class="f">When</label><input class="input" type="datetime-local" name="starts_at" required></div>
  <div id="safeOut" hidden style="margin-bottom:1rem"><input class="input" id="safeUrl" readonly><div class="row" style="margin-top:.6rem;flex-wrap:wrap"><button type="button" class="btn btn-glass btn-sm" id="safeCopy">Copy link</button><a class="btn btn-wa btn-sm" id="safeWa" target="_blank" rel="noopener">Send on WhatsApp</a><button type="button" class="btn btn-primary btn-sm" id="safeIn"><?= icon('check') ?> I'm safe</button></div></div>
  <div class="row"><button type="button" class="btn btn-glass" data-close>Close</button><button class="btn btn-primary grow" id="safeMake">Create link</button></div></form></div>

<div class="modal" id="chatCustomModal" role="dialog" aria-modal="true" aria-label="Customize chat window">
  <div class="card cc-card">
    <div class="cc-head">
      <div class="row" style="gap:.5rem"><?= icon('palette') ?><b>Customize Chat Window</b></div>
      <button type="button" class="icon-btn" data-close aria-label="Close"><?= icon('close') ?></button>
    </div>
    <div class="cc-body">
      <div class="cc-sec">
        <div class="cc-lbl">Color Theme</div>
        <div class="cc-swatches" id="ccThemes">
          <button type="button" class="cc-sw" data-val="default" style="--sw:#781232;--sw2:#fff0f4"><i></i><span>Amour</span></button>
          <button type="button" class="cc-sw" data-val="midnight" style="--sw:#8b5cf6;--sw2:#161024"><i></i><span>Midnight</span></button>
          <button type="button" class="cc-sw" data-val="ocean" style="--sw:#0e7490;--sw2:#ecfeff"><i></i><span>Ocean</span></button>
          <button type="button" class="cc-sw" data-val="emerald" style="--sw:#047857;--sw2:#ecfdf5"><i></i><span>Emerald</span></button>
          <button type="button" class="cc-sw" data-val="sunset" style="--sw:#c2410c;--sw2:#fff7ed"><i></i><span>Sunset</span></button>
          <button type="button" class="cc-sw" data-val="lavender" style="--sw:#6d28d9;--sw2:#f5f3ff"><i></i><span>Lavender</span></button>
        </div>
      </div>

      <div class="cc-sec">
        <div class="cc-lbl">Wallpaper</div>
        <div class="cc-chips" id="ccWalls">
          <button type="button" class="cc-chip" data-val="none">None</button>
          <button type="button" class="cc-chip" data-val="hearts">Soft Hearts</button>
          <button type="button" class="cc-chip" data-val="silk">Silk</button>
          <button type="button" class="cc-chip" data-val="stars">Starry</button>
          <button type="button" class="cc-chip" data-val="sand">Warm Sand</button>
          <button type="button" class="cc-chip" data-val="custom" id="ccCustomWallChip" <?= $chatPrefs['wallpaper_url'] ? '' : 'hidden' ?>>My Photo</button>
        </div>
        <div class="row" style="gap:.5rem;margin-top:.6rem;flex-wrap:wrap">
          <button type="button" class="btn btn-glass btn-sm" id="ccUploadWall"><?= icon('add_photo_alternate') ?> Choose image from PC</button>
          <button type="button" class="btn btn-glass btn-sm" id="ccRemoveWall" style="color:#ba1a1a" <?= $chatPrefs['wallpaper_url'] ? '' : 'hidden' ?>><?= icon('delete') ?> Remove photo</button>
          <input type="file" id="ccWallFile" accept="image/*" hidden>
        </div>
        <div class="row between" style="margin-top:.65rem;font-size:12px;color:var(--text-2)">
          <span>Wallpaper overlay dim</span><span id="ccDimVal"><?= (int)$chatPrefs['dim'] ?>%</span>
        </div>
        <input type="range" id="ccDim" min="0" max="70" step="5" value="<?= (int)$chatPrefs['dim'] ?>">
      </div>

      <div class="cc-sec">
        <div class="cc-lbl">Bubble Style</div>
        <div class="cc-chips" id="ccBubbles">
          <button type="button" class="cc-chip" data-val="rounded">Rounded</button>
          <button type="button" class="cc-chip" data-val="modern">Modern</button>
          <button type="button" class="cc-chip" data-val="sharp">Sharp</button>
          <button type="button" class="cc-chip" data-val="glass">Glass</button>
        </div>
      </div>

      <div class="cc-sec">
        <div class="cc-lbl">Button Style</div>
        <div class="cc-chips" id="ccButtons">
          <button type="button" class="cc-chip" data-val="pill">Pill</button>
          <button type="button" class="cc-chip" data-val="soft">Soft Square</button>
          <button type="button" class="cc-chip" data-val="outline">Outline</button>
          <button type="button" class="cc-chip" data-val="gradient">Gradient</button>
        </div>
      </div>
    </div>
    <div class="cc-foot">
      <button type="button" class="btn btn-glass btn-sm" id="ccReset">Reset default</button>
      <div class="row" style="gap:.5rem">
        <button type="button" class="btn btn-glass btn-sm" data-close>Cancel</button>
        <button type="button" class="btn btn-primary btn-sm" id="ccSave"><?= icon('check') ?> Save permanently</button>
      </div>
    </div>
  </div>
</div>
<script>window.__CHAT_PREFS = <?= json_encode($chatPrefs) ?>;</script>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php';

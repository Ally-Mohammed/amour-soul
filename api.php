<?php
/** Single JSON endpoint for all interactive actions. POST only, CSRF protected. */
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/cards.php';
header('Content-Type: application/json; charset=utf-8');
function out(array $d, int $code = 200): never { http_response_code($code); echo json_encode($d, JSON_UNESCAPED_UNICODE); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') out(['error' => 'POST only'], 405);
$t = $_POST['csrf'] ?? ($_SERVER['HTTP_X_CSRF'] ?? '');
if (!hash_equals(csrf(), (string)$t)) out(['error' => 'Session expired. Refresh the page.'], 419);
$act = $_POST['action'] ?? '';
if ($act === 'theme') { $me = me(); $th = ($_POST['theme'] ?? '') === 'dark' ? 'dark' : 'light'; if ($me) q('UPDATE users SET theme=? WHERE id=?', [$th, $me['id']]); out(['ok' => true]); }
/* ----- actions that guests may use ----- */
if ($act === 'contact') {
    if (!empty($_POST['_honey'])) out(['ok' => true, 'status' => 'sent']);            // bots fill the hidden field
    $topics = ['General question', 'Safety or report', 'VIP and payments', 'Account help', 'Partnership'];
    $name = clean_text($_POST['name'] ?? '', 80); $email = clean_email($_POST['email'] ?? ''); $msg = clean_text($_POST['message'] ?? '', 2000, true);
    $topic = in_array($_POST['topic'] ?? '', $topics, true) ? $_POST['topic'] : 'General question';
    $err = [];
    if (mb_strlen($name) < 2) $err['name'] = 'Please enter your name.';
    elseif (!preg_match('/\p{L}/u', $name)) $err['name'] = 'Your name should contain letters.';
    if ($email === '') $err['email'] = 'Enter a valid email address, like name@example.com.';
    if (mb_strlen($msg) < 5) $err['message'] = 'Please write at least 5 characters' . ($msg !== '' ? ' (you wrote ' . mb_strlen($msg) . ')' : '') . '.';
    ensure_outbox_table();
    if (!$err && (int)q("SELECT COUNT(*) FROM outbox WHERE kind='contact' AND ip=? AND created_at>DATE_SUB(NOW(),INTERVAL 1 HOUR)", [client_ip()])->fetchColumn() >= 5) $err['form'] = 'You have sent several messages recently. Please try again in a little while.';
    if ($err) out(['ok' => false, 'errors' => $err], 422);
    $r = queue_email('contact', 'New message from Amour & Soul: ' . $topic, ['Name' => $name, 'Email' => $email, 'Topic' => $topic, 'Message' => $msg, '_replyto' => $email], false);
    out(['ok' => true, 'status' => $r['status'], 'id' => (int)$r['id'], 'payload' => $r['payload'], 'note' => $r['response']]);
}
if ($act === 'outbox_flush') { flush_outbox(3); out(['ok' => true]); }
if ($act === 'outbox_mark') {                                                      // the browser reports a direct FormSubmit result
    $id = (int)($_POST['id'] ?? 0); $mine = in_array($id, $_SESSION['outbox_ids'] ?? [], true); $adm = ($m0 = me()) && $m0['role'] === 'admin';
    if (!$mine && !$adm) out(['error' => 'Not allowed.'], 403);
    $st = in_array($_POST['status'] ?? '', ['sent', 'failed', 'needs_activation'], true) ? $_POST['status'] : 'failed';
    q('UPDATE outbox SET status=?, response=?, attempts=attempts+1, last_try=NOW(), sent_at=IF(?="sent",NOW(),sent_at) WHERE id=? AND status<>"sent"', [$st, clean_text($_POST['msg'] ?? '', 480), $st, $id]);
    out(['ok' => true]);
}
$me = me(); if (!$me) out(['error' => 'Log in first.'], 401);
$uid = (int)$me['id'];
$int = fn($k) => (int)($_POST[$k] ?? 0);

function can_chat(int $a, int $b): bool { return mutual_match($a, $b); }

switch ($act) {

case 'swipe': {
    $to = $int('to'); $a = $_POST['act'] ?? 'like';
    if ($to <= 0 || !in_array($a, ['like', 'super', 'pass']) || $to === $uid || in_array($to, blocked_ids($uid), true)) out(['error' => 'Bad request'], 400);
    if ($a === 'super' && !$me['is_vip']) {
        $used = (int)q("SELECT COUNT(*) FROM swipes WHERE from_id=? AND action='super' AND created_at>DATE_SUB(NOW(),INTERVAL 1 DAY)", [$uid])->fetchColumn();
        if ($used >= 1) out(['error' => 'Free members get 1 super spark a day. VIP unlocks unlimited.', 'vip' => true], 403);
    }
    $target = q('SELECT * FROM users WHERE id=? AND role="member"', [$to])->fetch(); if (!$target) out(['error' => 'Not found'], 404);
    $note = mb_substr(trim($_POST['note'] ?? ''), 0, 200) ?: null;
    q('REPLACE INTO swipes (from_id,to_id,action,note) VALUES (?,?,?,?)', [$uid, $to, $a, $note]);
    $matched = false;
    if ($a !== 'pass' && mutual_match($uid, $to)) {
        $matched = true;
        notify($to, 'match', "It's a match! You and {$me['name']} liked each other.", 'messages.php?with=' . $uid);
        notify($uid, 'match', "It's a match! You and {$target['name']} liked each other.", 'messages.php?with=' . $to);
        q("INSERT INTO messages (from_id,to_id,kind,body) VALUES (?,?,'system',?)", [$uid, $to, 'You matched. Say something that only you would say.']);
    } elseif ($a !== 'pass') {
        notify($to, 'like', ($a === 'super' ? "{$me['name']} sent you a Super Spark" : "{$me['name']} sent you a Chemistry Spark."), 'matches.php?tab=likes');
    }
    out(['ok' => true, 'matched' => $matched, 'name' => $target['name'], 'id' => $to]);
}

case 'send': {
    $to = $int('to'); $body = trim($_POST['body'] ?? '');
    if (!can_chat($uid, $to)) out(['error' => 'You can chat once you both like each other.'], 403);
    if ($body === '' || mb_strlen($body) > 2000) out(['error' => 'Write something first.'], 400);
    q("INSERT INTO messages (from_id,to_id,kind,body) VALUES (?,?,'text',?)", [$uid, $to, $body]);
    out(['ok' => true, 'id' => (int)db()->lastInsertId()]);
}

case 'send_media': {
    $to = $int('to'); $kind = ($_POST['kind'] ?? '') === 'voice' ? 'voice' : 'image';
    if (!can_chat($uid, $to)) out(['error' => 'You can chat once you both like each other.'], 403);
    $file = $kind === 'voice' ? save_upload('file', 'voice', ['webm', 'ogg', 'mp3', 'm4a', 'wav', 'mp4']) : save_upload('file', 'chat');
    if (!$file) out(['error' => 'Upload failed. Max ' . UPLOAD_MAX_MB . 'MB.'], 400);
    q('INSERT INTO messages (from_id,to_id,kind,media,duration,body) VALUES (?,?,?,?,?,?)', [$uid, $to, $kind, $file, min(120, $int('duration')), mb_substr($_POST['body'] ?? '', 0, 200)]);
    out(['ok' => true]);
}

case 'poll': {   // chat long-poll: new messages, typing and read state
    $with = $int('with'); $after = $int('after');
    if (!can_chat($uid, $with)) out(['error' => 'Locked'], 403);
    $clears = chat_clear_map($uid);
    if (!empty($clears[$with])) $after = max($after, $clears[$with]);
    $rows = q('SELECT * FROM messages WHERE ((from_id=? AND to_id=?) OR (from_id=? AND to_id=?)) AND id>? ORDER BY id', [$uid, $with, $with, $uid, $after])->fetchAll();
    if (!$me['incognito']) q('UPDATE messages SET read_at=NOW() WHERE to_id=? AND from_id=? AND read_at IS NULL', [$uid, $with]);
    $typing = (bool)q('SELECT 1 FROM typing WHERE from_id=? AND to_id=? AND at>DATE_SUB(NOW(),INTERVAL 4 SECOND)', [$with, $uid])->fetch();
    $reads = q('SELECT id FROM messages WHERE from_id=? AND to_id=? AND read_at IS NOT NULL ORDER BY id DESC LIMIT 30', [$uid, $with])->fetchAll(PDO::FETCH_COLUMN);
    out(['messages' => array_map(fn($m) => ['id' => (int)$m['id'], 'mine' => (int)$m['from_id'] === $uid, 'kind' => $m['kind'], 'body' => $m['body'], 'media' => $m['media'], 'duration' => $m['duration'], 'time' => date('g:i a', strtotime($m['created_at'])), 'ts' => strtotime($m['created_at']), 'day' => date('Y-m-d', strtotime($m['created_at'])), 'from' => (int)$m['from_id'], 'card' => $m['kind'] === 'date' ? date_card_html((int)$m['body'], $uid) : null], $rows), 'typing' => $typing, 'read' => array_map('intval', $reads)]);
}

case 'typing': {
    $to = $int('to');
    if (can_chat($uid, $to)) q('REPLACE INTO typing (from_id,to_id,at) VALUES (?,?,NOW())', [$uid, $to]);
    out(['ok' => true]);
}

case 'wa_consent': {
    $p = $int('partner'); if (!can_chat($uid, $p)) out(['error' => 'Match first.'], 403);
    q('INSERT IGNORE INTO whatsapp_consent (user_id,partner_id) VALUES (?,?)', [$uid, $p]);
    $both = (bool)q('SELECT 1 FROM whatsapp_consent WHERE user_id=? AND partner_id=?', [$p, $uid])->fetch();
    $partner = q('SELECT name,whatsapp FROM users WHERE id=?', [$p])->fetch();
    if ($both) {
        q("INSERT INTO messages (from_id,to_id,kind,body) VALUES (?,?,'system','Both of you agreed to exchange numbers. Open WhatsApp from the handoff card.')", [$uid, $p]);
        out(['ok' => true, 'both' => true, 'link' => $partner['whatsapp'] ? 'https://wa.me/' . $partner['whatsapp'] : null]);
    }
    notify($p, 'wa', "{$me['name']} would like to continue on WhatsApp. Agree to exchange?", 'messages.php?with=' . $uid);
    out(['ok' => true, 'both' => false]);
}

case 'wa_revoke': q('DELETE FROM whatsapp_consent WHERE (user_id=? AND partner_id=?) OR (user_id=? AND partner_id=?)', [$uid, $int('partner'), $int('partner'), $uid]); out(['ok' => true]);

case 'post': {
    $body = trim($_POST['body'] ?? ''); if ($body === '') out(['error' => 'Write a few words first.'], 400);
    $media = null;
    $b64 = $_POST['photo_base64'] ?? '';
    if ($b64 && preg_match('#^data:image/([a-zA-Z0-9]+);base64,#', $b64, $m)) {
        $ext = strtolower($m[1]) === 'jpeg' ? 'jpg' : strtolower($m[1]);
        if (!in_array($ext, ['jpg', 'png', 'webp'])) $ext = 'jpg';
        $decoded = base64_decode(substr($b64, strpos($b64, ',') + 1), true);
        if ($decoded && strlen($decoded) <= UPLOAD_MAX_MB * 1048576 && ($info = @getimagesizefromstring($decoded)) && in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
            $pdir = __DIR__ . '/uploads/posts';
            if (!is_dir($pdir)) @mkdir($pdir, 0755, true);
            $name = bin2hex(random_bytes(10)) . '.' . $ext;
            if (file_put_contents($pdir . '/' . $name, $decoded)) {
                $media = $name;
            }
        }
    }
    if (!$media) {
        $media = save_upload('photo', 'posts', ['jpg','jpeg','png','webp','gif','mp4','webm','mov']);
    }
    $aud = ($_POST['audience'] ?? '') === 'matches' ? 'matches' : 'everyone';
    q('INSERT INTO posts (user_id,body,media,mood,audience) VALUES (?,?,?,?,?)', [$uid, mb_substr($body, 0, 1000), $media, mb_substr(strip_emoji($_POST['mood'] ?? ''), 0, 40) ?: null, $aud]);
    out(['ok' => true]);
}

case 'react': {
    $pid = $int('post'); $em = $_POST['reaction'] ?? 'heart'; if (!in_array($em, ['heart', 'dislike', 'rose', 'fire', 'spark', 'toast'], true)) $em = 'heart';
    $has = q('SELECT emoji FROM post_reactions WHERE post_id=? AND user_id=?', [$pid, $uid])->fetchColumn();
    $mine = !($has !== false && $has === $em);
    if (!$mine) q('DELETE FROM post_reactions WHERE post_id=? AND user_id=?', [$pid, $uid]);
    else {
        q('REPLACE INTO post_reactions (post_id,user_id,emoji) VALUES (?,?,?)', [$pid, $uid, $em]);
        $owner = q('SELECT user_id FROM posts WHERE id=?', [$pid])->fetchColumn();
        if ($owner && (int)$owner !== $uid && $has === false) notify((int)$owner, 'react', "{$me['name']} reacted to your moment.", 'feed.php');
    }
    $likes = (int)q("SELECT COUNT(*) FROM post_reactions WHERE post_id=? AND emoji<>'dislike'", [$pid])->fetchColumn();
    $dislikes = (int)q("SELECT COUNT(*) FROM post_reactions WHERE post_id=? AND emoji='dislike'", [$pid])->fetchColumn();
    out([
        'ok' => true,
        'count' => $likes,
        'likes' => $likes,
        'dislikes' => $dislikes,
        'mine' => $mine ? $em : null,
        'reaction' => $mine ? $em : null
    ]);
}

case 'comment': {
    $pid = $int('post'); $b = clean_text($_POST['body'] ?? '', 400); if ($b === '') out(['error' => 'Empty'], 400);
    $owner = q('SELECT user_id FROM posts WHERE id=?', [$pid])->fetchColumn();
    if ($owner === false) out(['error' => 'Post not found'], 404);
    q('INSERT INTO comments (post_id,user_id,body) VALUES (?,?,?)', [$pid, $uid, $b]);
    $cid = (int)db()->lastInsertId();
    if ($owner && (int)$owner !== $uid) notify((int)$owner, 'comment', "{$me['name']} commented on your moment.", 'feed.php');
    $ccount = (int)q('SELECT COUNT(*) FROM comments WHERE post_id=?', [$pid])->fetchColumn();
    out([
        'ok' => true,
        'id' => $cid,
        'post_id' => $pid,
        'name' => $me['name'],
        'photo' => photo_url($me),
        'body' => $b,
        'time' => 'Just now',
        'ccount' => $ccount
    ]);
}

case 'feed_sync': {
    $pids = array_values(array_filter(array_map('intval', explode(',', (string)($_POST['posts'] ?? ''))), fn($v) => $v > 0));
    if (!$pids) out(['ok' => true, 'posts' => []]);
    $in = implode(',', $pids);
    $data = [];
    $rows = q("SELECT p.id,
        (SELECT COUNT(*) FROM post_reactions r WHERE r.post_id=p.id AND r.emoji<>'dislike') likes,
        (SELECT COUNT(*) FROM post_reactions r WHERE r.post_id=p.id AND r.emoji='dislike') dislikes,
        (SELECT emoji FROM post_reactions r WHERE r.post_id=p.id AND r.user_id=?) mine,
        (SELECT COUNT(*) FROM comments c WHERE c.post_id=p.id) ccount
        FROM posts p WHERE p.id IN ($in)", [$uid])->fetchAll();
    foreach ($rows as $r) {
        $cm = q('SELECT c.id, c.body, c.created_at, u.name, u.photo, u.id uid FROM comments c JOIN users u ON u.id=c.user_id WHERE c.post_id=? ORDER BY c.id DESC LIMIT 4', [$r['id']])->fetchAll();
        $r['comments'] = array_map(function ($c) {
            $c['photo'] = photo_url(['id' => $c['uid'], 'photo' => $c['photo']]);
            return $c;
        }, array_reverse($cm));
        $data[$r['id']] = $r;
    }
    out(['ok' => true, 'posts' => $data]);
}

case 'update_avatar': {
    $rmOld = function () use ($me) {
        if (!empty($me['photo']) && !str_starts_with($me['photo'], 'http')) {
            $old = __DIR__ . '/uploads/avatars/' . basename($me['photo']);
            if (is_file($old)) @unlink($old);
        }
    };
    $dir = __DIR__ . '/uploads/avatars';
    if (!is_dir($dir)) @mkdir($dir, 0755, true);
    $data = $_POST['image'] ?? '';
    if (empty($data)) {
        if (!empty($_FILES['photo'])) {
            $fn = save_upload('photo', 'avatars');
            if ($fn) {
                $rmOld();
                q('UPDATE users SET photo=? WHERE id=?', [$fn, $uid]);
                out(['ok' => true, 'photo' => url('uploads/avatars/' . $fn)]);
            }
        }
        out(['error' => 'No image provided'], 400);
    }
    if (preg_match('/^data:image\/(\w+);base64,(.+)$/', $data, $matches)) {
        $ext = strtolower($matches[1]);
        if ($ext === 'jpeg') $ext = 'jpg';
        if (!in_array($ext, ['jpg', 'png', 'webp'])) $ext = 'jpg';
        $decoded = base64_decode($matches[2], true);
        if ($decoded && strlen($decoded) <= UPLOAD_MAX_MB * 1048576 && ($info = @getimagesizefromstring($decoded)) && in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
            $name = bin2hex(random_bytes(10)) . '.' . $ext;
            if (file_put_contents($dir . '/' . $name, $decoded)) {
                $rmOld();
                q('UPDATE users SET photo=? WHERE id=?', [$name, $uid]);
                out(['ok' => true, 'photo' => url('uploads/avatars/' . $name)]);
            }
        }
    }
    out(['error' => 'Could not save edited photo.'], 400);
}

case 'remove_avatar': {
    if (!empty($me['photo']) && !str_starts_with($me['photo'], 'http')) {
        $old = __DIR__ . '/uploads/avatars/' . basename($me['photo']);
        if (is_file($old)) @unlink($old);
    }
    q('UPDATE users SET photo=NULL WHERE id=?', [$uid]);
    [$a, $b] = AVATAR_TONES[$uid % count(AVATAR_TONES)];
    $ini = mb_strtoupper(mb_substr($me['name'], 0, 1));
    out(['ok' => true, 'initial' => $ini, 'bg' => "linear-gradient(135deg,$a,$b)"]);
}

case 'story': {
    $c = trim($_POST['caption'] ?? ''); if ($c === '') out(['error' => 'Add a caption'], 400);
    q('INSERT INTO stories (user_id,caption,media,expires_at) VALUES (?,?,?,DATE_ADD(NOW(),INTERVAL 24 HOUR))', [$uid, mb_substr($c, 0, 80), save_upload('photo', 'stories')]);
    out(['ok' => true]);
}

case 'vote': {
    $pid = $int('poll'); $ch = ($_POST['choice'] ?? '') === 'b' ? 'b' : 'a';
    q('REPLACE INTO poll_votes (poll_id,user_id,choice) VALUES (?,?,?)', [$pid, $uid, $ch]);
    $r = q("SELECT SUM(choice='a') a, SUM(choice='b') b FROM poll_votes WHERE poll_id=?", [$pid])->fetch();
    out(['ok' => true, 'a' => (int)$r['a'], 'b' => (int)$r['b']]);
}

case 'daily': {
    $a = trim($_POST['answer'] ?? ''); if ($a === '') out(['error' => 'Share a few words'], 400);
    q('REPLACE INTO daily_answers (question_id,user_id,answer) VALUES (?,?,?)', [$int('qid'), $uid, mb_substr($a, 0, 400)]);
    out(['ok' => true, 'name' => $me['name'], 'answer' => mb_substr($a, 0, 400)]);
}

case 'rsvp': {
    $eid = $int('event');
    $has = q('SELECT 1 FROM event_rsvps WHERE event_id=? AND user_id=?', [$eid, $uid])->fetch();
    if ($has) q('DELETE FROM event_rsvps WHERE event_id=? AND user_id=?', [$eid, $uid]);
    else {
        $e = q('SELECT capacity,(SELECT COUNT(*) FROM event_rsvps WHERE event_id=events.id) n FROM events WHERE id=?', [$eid])->fetch();
        if (!$e || $e['n'] >= $e['capacity']) out(['error' => 'This salon is full.'], 400);
        q('INSERT IGNORE INTO event_rsvps VALUES (?,?)', [$eid, $uid]);
    }
    out(['ok' => true, 'going' => !$has, 'count' => (int)q('SELECT COUNT(*) FROM event_rsvps WHERE event_id=?', [$eid])->fetchColumn()]);
}

case 'notifs': {
    $rows = q('SELECT * FROM notifications WHERE user_id=? ORDER BY id DESC LIMIT 12', [$uid])->fetchAll();
    if (($_POST['mark'] ?? '') === '1') q('UPDATE notifications SET is_read=1 WHERE user_id=?', [$uid]);
    out(['items' => array_map(fn($n) => ['id' => (int)$n['id'], 'text' => $n['text'], 'link' => $n['link'] ? url($n['link']) : null, 'type' => $n['type'], 'time' => time_ago($n['created_at']), 'unread' => !$n['is_read']], $rows)]);
}

case 'notif_open': {
    $nid = $int('id');
    if ($nid > 0) q('DELETE FROM notifications WHERE id=? AND user_id=?', [$nid, $uid]);
    out(['ok' => true, 'unread' => unread_notifs($uid)]);
}

case 'chat_partner_details': {
    $with = $int('with');
    if (!can_chat($uid, $with)) out(['error' => 'Not matched'], 403);
    $u = q('SELECT * FROM users WHERE id=?', [$with])->fetch();
    if (!$u) out(['error' => 'User not found'], 404);
    $c = compat($me, $u);
    $waMe = (bool)q('SELECT 1 FROM whatsapp_consent WHERE user_id=? AND partner_id=?', [$uid, $with])->fetch();
    $waThem = (bool)q('SELECT 1 FROM whatsapp_consent WHERE user_id=? AND partner_id=?', [$with, $uid])->fetch();
    ensure_chat_tables();
    $isPinned = (bool)q('SELECT 1 FROM pinned_chats WHERE user_id=? AND partner_id=?', [$uid, $with])->fetch();
    $isMuted = (bool)q('SELECT 1 FROM muted_chats WHERE user_id=? AND partner_id=?', [$uid, $with])->fetch();
    out([
        'id' => (int)$u['id'],
        'name' => $u['name'],
        'age' => age($u['dob']),
        'city' => $u['city'],
        'area' => $u['area'],
        'occupation' => $u['occupation'],
        'bio' => $u['bio'],
        'vibe' => $u['vibe'],
        'verified' => (bool)$u['verified'],
        'online' => is_online($u['last_active']),
        'active_text' => is_online($u['last_active']) ? 'Active now' : 'Active ' . time_ago($u['last_active']),
        'photo' => photo_url($u),
        'initial' => mb_strtoupper(mb_substr($u['name'], 0, 1)),
        'tone' => AVATAR_TONES[$u['id'] % count(AVATAR_TONES)],
        'compat' => $c,
        'wa' => ['me' => $waMe, 'them' => $waThem, 'has_number' => !empty($u['whatsapp'])],
        'is_pinned' => $isPinned,
        'is_muted' => $isMuted,
    ]);
}

case 'block': {
    $b = $int('user'); if ($b <= 0 || $b === $uid) out(['error' => 'No'], 400);
    q('REPLACE INTO blocks (blocker_id,blocked_id,reason,is_report) VALUES (?,?,?,?)', [$uid, $b, clean_text($_POST['reason'] ?? '', 200) ?: null, empty($_POST['report']) ? 0 : 1]);
    if (!empty($_POST['report'])) { $tu = q('SELECT name FROM users WHERE id=?', [$b])->fetchColumn(); queue_email('report', 'Member report: ' . $tu, ['reporter' => $me['name'] . ' (' . $me['email'] . ')', 'reported_member' => $tu . ' (id ' . $b . ')', 'reason' => clean_text($_POST['reason'] ?? '', 200) ?: 'Reported from the app']); }
    out(['ok' => true]);
}

case 'incognito':
    if (!$me['is_vip']) out(['error' => 'Incognito read receipts are a VIP perk.', 'vip' => true], 403);
    q('UPDATE users SET incognito=? WHERE id=?', [empty($_POST['on']) ? 0 : 1, $uid]); out(['ok' => true]);

case 'vip_submit': {
    $plan = ($_POST['plan'] ?? '') === 'year' ? 'year' : 'month';
    $code = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $_POST['code'] ?? ''));
    if (strlen($code) < 8 || strlen($code) > 12) out(['error' => 'M-Pesa codes have 10 characters, like SJK3L9ABCD.'], 400);
    if (q('SELECT 1 FROM payments WHERE mpesa_code=?', [$code])->fetch()) out(['error' => 'That code was already submitted.'], 400);
    q('INSERT INTO payments (user_id,plan,amount,mpesa_code) VALUES (?,?,?,?)', [$uid, $plan, $plan === 'year' ? VIP_PRICE_KES_YEAR : VIP_PRICE_KES, $code]);
    queue_email('vip', 'VIP payment code from ' . $me['name'], ['name' => $me['name'], 'email' => $me['email'], 'plan' => $plan === 'year' ? 'Yearly' : 'Monthly', 'amount_kes' => $plan === 'year' ? VIP_PRICE_KES_YEAR : VIP_PRICE_KES, 'mpesa_code' => $code]);
    out(['ok' => true]);
}

case 'undo': {
    if (!$me['is_vip']) out(['error' => 'Rewind is a VIP perk.', 'vip' => true], 403);
    $tgt = $int('to');
    $l = $tgt ? q("SELECT to_id FROM swipes WHERE from_id=? AND to_id=? AND created_at>DATE_SUB(NOW(),INTERVAL 1 DAY)", [$uid, $tgt])->fetch()
              : q("SELECT to_id FROM swipes WHERE from_id=? AND created_at>DATE_SUB(NOW(),INTERVAL 1 DAY) ORDER BY created_at DESC LIMIT 1", [$uid])->fetch();
    if (!$l) out(['error' => 'Nothing to rewind.'], 400);
    if (mutual_match($uid, (int)$l['to_id'])) out(['error' => 'You already matched with that person.'], 400);
    q('DELETE FROM swipes WHERE from_id=? AND to_id=?', [$uid, $l['to_id']]);
    out(['ok' => true]);
}

case 'search': {
    $term = trim($_POST['q'] ?? ''); if (mb_strlen($term) < 2) out(['items' => []]);
    $like = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $term) . '%';
    $bl = blocked_ids($uid) ?: [0];
    $rows = q('SELECT DISTINCT u.id,u.name,u.dob,u.city,u.photo,u.vibe FROM users u LEFT JOIN user_interests t ON t.user_id=u.id
        WHERE u.role="member" AND u.id<>? AND u.id NOT IN (' . implode(',', array_map('intval', $bl)) . ') AND (u.name LIKE ? OR u.city LIKE ? OR u.occupation LIKE ? OR t.tag LIKE ?) LIMIT 6', [$uid, $like, $like, $like, $like])->fetchAll();
    out(['items' => array_map(fn($r) => ['url' => url('user.php?id=' . $r['id']), 'name' => $r['name'], 'age' => age($r['dob']), 'city' => $r['city'], 'photo' => $r['photo'] ? url('uploads/avatars/' . $r['photo']) : null, 'initial' => mb_strtoupper(mb_substr($r['name'], 0, 1))], $rows)]);
}

case 'date_propose': {
    $to = $int('to'); if (!can_chat($uid, $to)) out(['error' => 'Match first.'], 403);
    $title = mb_substr(trim($_POST['title'] ?? ''), 0, 100); $place = mb_substr(trim($_POST['place'] ?? ''), 0, 160);
    $at = strtotime($_POST['starts_at'] ?? '');
    if ($title === '' || $place === '' || !$at || $at < time()) out(['error' => 'Add a title, a place and a time in the future.'], 400);
    q('INSERT INTO date_proposals (from_id,to_id,title,place,starts_at) VALUES (?,?,?,?,?)', [$uid, $to, $title, $place, date('Y-m-d H:i:s', $at)]);
    $pid = (int)db()->lastInsertId();
    q("INSERT INTO messages (from_id,to_id,kind,body) VALUES (?,?,'date',?)", [$uid, $to, (string)$pid]);
    notify($to, 'date', "{$me['name']} proposed a date: $title", 'messages.php?with=' . $uid);
    out(['ok' => true]);
}

case 'date_respond': {
    $d = q('SELECT * FROM date_proposals WHERE id=? AND to_id=? AND status="pending"', [$int('id'), $uid])->fetch();
    if (!$d) out(['error' => 'Already answered.'], 400);
    $ok = ($_POST['resp'] ?? '') === 'accept';
    q('UPDATE date_proposals SET status=? WHERE id=?', [$ok ? 'accepted' : 'declined', $d['id']]);
    q("INSERT INTO messages (from_id,to_id,kind,body) VALUES (?,?,'system',?)", [$uid, $d['from_id'], $ok ? "{$me['name']} accepted your date: {$d['title']}. Add it to your calendar." : "{$me['name']} can't make that one. Suggest another time?"]);
    notify((int)$d['from_id'], 'date', $ok ? "{$me['name']} said yes to your date!" : "{$me['name']} declined the date.", 'messages.php?with=' . $uid);
    out(['ok' => true, 'accepted' => $ok]);
}

case 'safe_share': {
    $name = mb_substr(trim($_POST['partner'] ?? ''), 0, 80); $place = mb_substr(trim($_POST['place'] ?? ''), 0, 160); $at = strtotime($_POST['starts_at'] ?? '');
    if ($name === '' || $place === '' || !$at) out(['error' => 'Add the place and time of your date.'], 400);
    $tok = bin2hex(random_bytes(12));
    q('INSERT INTO safe_shares (token,user_id,partner_name,place,starts_at) VALUES (?,?,?,?,?)', [$tok, $uid, $name, $place, date('Y-m-d H:i:s', $at)]);
    out(['ok' => true, 'url' => site_origin() . url('safe.php?t=' . $tok), 'token' => $tok]);
}

case 'safe_checkin': {
    $n = q('UPDATE safe_shares SET checked_in_at=NOW() WHERE token=? AND user_id=?', [preg_replace('/[^a-f0-9]/', '', $_POST['token'] ?? ''), $uid])->rowCount();
    out($n ? ['ok' => true] : ['error' => 'Share link not found.'], $n ? 200 : 404);
}

case 'boost': {
    if (!$me['is_vip']) out(['error' => 'Profile boost is a VIP perk.', 'vip' => true], 403);
    if (is_boosted($me)) out(['error' => 'Your boost is already live.'], 400);
    q('UPDATE users SET boost_until=DATE_ADD(NOW(),INTERVAL 30 MINUTE) WHERE id=?', [$uid]); out(['ok' => true]);
}

case 'vibe': {
    $v = mb_substr(strip_emoji(trim($_POST['vibe'] ?? '')), 0, 60) ?: null;
    q('UPDATE users SET vibe=? WHERE id=?', [$v, $uid]); out(['ok' => true]);
}

case 'unsend': {
    $n = q("UPDATE messages SET kind='system', body='Message unsent', media=NULL WHERE id=? AND from_id=? AND kind IN ('text','voice','image')", [$int('id'), $uid])->rowCount();
    out(['ok' => (bool)$n]);
}


case 'deck': {   // next batch of cards for the swipe deck (no page reload)
    $f = parse_filters($_POST);
    $ex = array_values(array_filter(array_map('intval', explode(',', (string)($_POST['exclude'] ?? ''))), fn($v) => $v > 0));
    $r = deck_candidates($me, $f, min(12, max(1, $int('limit') ?: 8)), $ex);
    out(['cards' => array_map(fn($x) => dcard($x[0], $me, $x[1]), $r['items']), 'ids' => array_map(fn($x) => (int)$x[0]['id'], $r['items']), 'total' => $r['total']]);
}

case 'mute': {
    $p = $int('partner'); if (!can_chat($uid, $p)) out(['error' => 'You can mute a conversation once you have matched.'], 403);
    if (!empty($_POST['on'])) q('INSERT IGNORE INTO muted_chats (user_id,partner_id) VALUES (?,?)', [$uid, $p]);
    else q('DELETE FROM muted_chats WHERE user_id=? AND partner_id=?', [$uid, $p]);
    out(['ok' => true]);
}

case 'pin': {
    $p = $int('partner'); if (!can_chat($uid, $p)) out(['error' => 'You can pin a conversation once you have matched.'], 403);
    ensure_chat_tables();
    if (!empty($_POST['on'])) q('INSERT IGNORE INTO pinned_chats (user_id,partner_id) VALUES (?,?)', [$uid, $p]);
    else q('DELETE FROM pinned_chats WHERE user_id=? AND partner_id=?', [$uid, $p]);
    out(['ok' => true]);
}

case 'delete_chat': {
    $p = $int('partner'); if ($p <= 0 || $p === $uid) out(['error' => 'Invalid conversation.'], 400);
    ensure_chat_tables();
    $maxId = (int)q('SELECT COALESCE(MAX(id),0) FROM messages WHERE (from_id=? AND to_id=?) OR (from_id=? AND to_id=?)', [$uid, $p, $p, $uid])->fetchColumn();
    q('REPLACE INTO chat_clears (user_id,partner_id,cleared_before_id) VALUES (?,?,?)', [$uid, $p, $maxId]);
    q('UPDATE messages SET read_at=NOW() WHERE to_id=? AND from_id=? AND read_at IS NULL', [$uid, $p]);
    q('DELETE FROM pinned_chats WHERE user_id=? AND partner_id=?', [$uid, $p]);
    out(['ok' => true]);
}

case 'chat_prefs_save': {
    ensure_chat_tables();
    $curRow = q('SELECT prefs_json, wallpaper_file FROM chat_prefs WHERE user_id=?', [$uid])->fetch();
    $oldFile = $curRow ? basename((string)($curRow['wallpaper_file'] ?? '')) : '';
    $newFile = $oldFile;
    if (!empty($_POST['remove_wallpaper'])) {
        if ($oldFile !== '') @unlink(__DIR__ . '/uploads/wallpapers/' . $oldFile);
        $newFile = '';
    }
    if (!empty($_FILES['wallpaper_file']) && ($_FILES['wallpaper_file']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
        $up = save_upload('wallpaper_file', 'wallpapers');
        if (!$up) out(['error' => 'Wallpaper image failed validation (max ' . UPLOAD_MAX_MB . 'MB).'], 400);
        if ($oldFile !== '' && $oldFile !== $up) @unlink(__DIR__ . '/uploads/wallpapers/' . $oldFile);
        $newFile = $up;
    }
    $themes = ['default', 'midnight', 'ocean', 'emerald', 'sunset', 'lavender'];
    $walls  = ['none', 'hearts', 'silk', 'stars', 'sand', 'custom'];
    $bubs   = ['rounded', 'modern', 'sharp', 'glass'];
    $btns   = ['pill', 'soft', 'outline', 'gradient'];
    $theme = in_array($_POST['theme'] ?? '', $themes, true) ? $_POST['theme'] : 'default';
    $wall  = in_array($_POST['wallpaper'] ?? '', $walls, true) ? $_POST['wallpaper'] : 'none';
    if ($newFile !== '' && !empty($_FILES['wallpaper_file']) && ($_FILES['wallpaper_file']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) $wall = 'custom';
    if ($wall === 'custom' && $newFile === '') $wall = 'none';
    $payload = json_encode([
        'theme' => $theme,
        'wallpaper' => $wall,
        'bubble' => in_array($_POST['bubble'] ?? '', $bubs, true) ? $_POST['bubble'] : 'rounded',
        'button' => in_array($_POST['button'] ?? '', $btns, true) ? $_POST['button'] : 'pill',
        'dim' => max(0, min(70, (int)($_POST['dim'] ?? 15))),
    ]);
    q('REPLACE INTO chat_prefs (user_id,prefs_json,wallpaper_file) VALUES (?,?,?)', [$uid, $payload, $newFile ?: null]);
    out(['ok' => true, 'prefs' => get_chat_prefs($uid)]);
}

case 'chat_prefs_reset': {
    ensure_chat_tables();
    $old = q('SELECT wallpaper_file FROM chat_prefs WHERE user_id=?', [$uid])->fetchColumn();
    if ($old) @unlink(__DIR__ . '/uploads/wallpapers/' . basename((string)$old));
    q('DELETE FROM chat_prefs WHERE user_id=?', [$uid]);
    out(['ok' => true, 'prefs' => get_chat_prefs($uid)]);
}

case 'post_delete': {
    $r = q('SELECT media FROM posts WHERE id=? AND user_id=?', [$int('post'), $uid])->fetch();
    if (!$r) out(['error' => 'You can only delete your own moments.'], 403);
    if ($r['media']) @unlink(__DIR__ . '/uploads/posts/' . basename($r['media']));
    q('DELETE FROM posts WHERE id=?', [$int('post')]); out(['ok' => true]);
}

case 'delete_account': {
    if ($me['role'] === 'admin') out(['error' => 'Admin accounts cannot be deleted here.'], 403);
    if (!password_verify($_POST['password'] ?? '', $me['password_hash'])) out(['error' => 'That password is not correct.'], 403);
    $rm = function ($dir, $f) { if ($f) @unlink(__DIR__ . '/uploads/' . $dir . '/' . basename($f)); };
    $rm('avatars', $me['photo']); $rm('voice', $me['voice_intro']); $rm('verify', $me['verify_selfie']);
    foreach (gallery($uid) as $g) $rm('gallery', $g['file']);
    foreach (q("SELECT media,kind FROM messages WHERE from_id=? AND media IS NOT NULL", [$uid])->fetchAll() as $m) $rm($m['kind'] === 'voice' ? 'voice' : 'chat', $m['media']);
    foreach (q('SELECT media FROM posts WHERE user_id=? AND media IS NOT NULL', [$uid])->fetchAll() as $m) $rm('posts', $m['media']);
    q('DELETE FROM users WHERE id=?', [$uid]);
    $_SESSION = []; session_destroy(); session_start(); session_regenerate_id(true);
    $_SESSION['flash'] = ['ok', 'Your account and data have been deleted. We are sorry to see you go.', 'Account deleted'];
    out(['ok' => true]);
}

default: out(['error' => 'Unknown action'], 400);
}

<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$me = require_admin(); $page = 'admin'; $title = 'Admin';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $a = $_POST['do'] ?? ''; $id = (int)($_POST['id'] ?? 0); $msgs = ['verify' => 'Verification status updated.', 'delete' => 'Member deleted.', 'selfie_ok' => 'Member verified.', 'selfie_no' => 'Selfie rejected.', 'approve' => 'Payment approved and VIP activated.', 'reject' => 'Payment rejected.', 'question' => 'Daily question scheduled.']; $msg = $msgs[$a] ?? null;
    if ($a === 'email_test') { $r = queue_email('test', 'FormSubmit test from Amour & Soul', ['name' => $me['name'], 'email' => $me['email'], 'message' => 'This is a test email sent from your admin dashboard.'], true); $msg = 'Test email: ' . str_replace('_', ' ', $r['status']) . '. ' . ($r['response'] ?? ''); }
    if ($a === 'email_resend') { q('UPDATE outbox SET attempts=0 WHERE id=?', [$id]); $msg = 'Resend result: ' . str_replace('_', ' ', send_outbox($id)) . '.'; }
    if ($a === 'email_retry') { q("UPDATE outbox SET attempts=0, last_try=NULL WHERE status<>'sent'"); flush_outbox(10); $msg = 'Retried all waiting messages.'; }
    if ($a === 'slide_upload' || $a === 'slide_remove') {
        $slot = max(1, min(6, (int)($_POST['slot'] ?? 0))); $dir = __DIR__ . '/../uploads/slides'; if (!is_dir($dir)) @mkdir($dir, 0775, true);
        foreach (['jpg', 'jpeg', 'webp', 'png'] as $x) if ($a === 'slide_remove' || !empty($_FILES['img']['tmp_name'])) { if (is_file("$dir/$slot.$x")) @unlink("$dir/$slot.$x"); }
        if ($a === 'slide_remove') $msg = 'Slide ' . $slot . ' is back to the default artwork.';
        else {
            $f = $_FILES['img'] ?? null; $ok = false;
            if ($f && $f['error'] === UPLOAD_ERR_OK && $f['size'] <= 8 * 1048576 && ($info = @getimagesize($f['tmp_name'])) && in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
                $ext = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'][$info[2]]; $dest = "$dir/$slot.$ext";
                if ($info[0] > 2200 && function_exists('imagecreatefromstring') && function_exists('imagejpeg')) {   // keep the page fast: shrink huge photos
                    $im = @imagecreatefromstring(file_get_contents($f['tmp_name']));
                    if ($im) { $nw = 2200; $nh = (int)round($info[1] * $nw / $info[0]); $rs = imagecreatetruecolor($nw, $nh); imagecopyresampled($rs, $im, 0, 0, 0, 0, $nw, $nh, $info[0], $info[1]); $dest = "$dir/$slot.jpg"; $ok = imagejpeg($rs, $dest, 84); }
                } else $ok = move_uploaded_file($f['tmp_name'], $dest);
            }
            $msg = $ok ? 'Slide ' . $slot . ' photo updated. It is live on the landing page.' : 'That file could not be used. Upload a JPG, PNG or WebP photo under 8MB.';
        }
    }
    if ($a === 'verify') q('UPDATE users SET verified=1-verified WHERE id=?', [$id]);
    if ($a === 'selfie_ok') { q("UPDATE users SET verified=1, verify_status='approved' WHERE id=?", [$id]); notify($id, 'verify', 'You are verified. Your profile now carries the verified tick.', 'profile.php'); }
    if ($a === 'selfie_no') { q("UPDATE users SET verify_status='rejected' WHERE id=?", [$id]); notify($id, 'verify', 'We could not verify your selfie. Please try a clearer photo.', 'profile.php'); }
    if ($a === 'delete' && $id !== $me['id']) q('DELETE FROM users WHERE id=? AND role="member"', [$id]);
    if ($a === 'approve' || $a === 'reject') {
        $p = q('SELECT * FROM payments WHERE id=? AND status="pending"', [$id])->fetch();
        if ($p) {
            q('UPDATE payments SET status=? WHERE id=?', [$a === 'approve' ? 'approved' : 'rejected', $id]);
            if ($a === 'approve') {
                $days = $p['plan'] === 'year' ? 365 : 30;
                q('UPDATE users SET is_vip=1, vip_until=DATE_ADD(GREATEST(NOW(),COALESCE(vip_until,NOW())),INTERVAL ? DAY) WHERE id=?', [$days, $p['user_id']]);
                notify((int)$p['user_id'], 'vip', 'Your VIP membership is active. Enjoy the sanctuary.', 'vip.php');
            } else notify((int)$p['user_id'], 'vip', 'We could not confirm your M-Pesa code. Please check it and try again.', 'vip.php');
        }
    }
    if ($a === 'event') { $ic = in_array($_POST['icon'] ?? '', ['music_note', 'local_fire_department', 'wine_bar', 'restaurant', 'palette', 'event', 'menu_book', 'surfing']) ? $_POST['icon'] : 'event'; q('INSERT INTO events (title,venue,city,starts_at,capacity,emoji) VALUES (?,?,?,?,?,?)', [trim($_POST['title']), trim($_POST['venue']), trim($_POST['city']), $_POST['starts_at'], (int)$_POST['capacity'] ?: 30, $ic]); $msg = 'Salon published.'; }
    if ($a === 'question') q('INSERT INTO daily_questions (question,subtitle,active_on) VALUES (?,?,?)', [trim($_POST['question']), trim($_POST['subtitle']), $_POST['active_on']]);
    $_SESSION['flash'] = ['ok', $msg ?? 'Your change has been saved.', 'Admin']; header('Location: index.php'); exit;
}
$n = fn($s) => (int)q($s)->fetchColumn();
$stats = ['Members' => $n('SELECT COUNT(*) FROM users WHERE role="member"'), 'VIP' => $n('SELECT COUNT(*) FROM users WHERE is_vip=1'), 'Matches' => $n("SELECT COUNT(*) FROM swipes a JOIN swipes b ON a.from_id=b.to_id AND a.to_id=b.from_id WHERE a.from_id<a.to_id AND a.action<>'pass' AND b.action<>'pass'"), 'Messages' => $n('SELECT COUNT(*) FROM messages'), 'Reports' => $n('SELECT COUNT(*) FROM blocks WHERE is_report=1')];
$pay = q("SELECT p.*,u.name,u.email FROM payments p JOIN users u ON u.id=p.user_id ORDER BY p.status='pending' DESC, p.id DESC LIMIT 20")->fetchAll();
$box = q('SELECT * FROM outbox ORDER BY id DESC LIMIT 25')->fetchAll();
$boxStat = q('SELECT status, COUNT(*) FROM outbox GROUP BY status')->fetchAll(PDO::FETCH_KEY_PAIR);
$selfies = q("SELECT * FROM users WHERE verify_status='pending' ORDER BY id DESC LIMIT 20")->fetchAll();
$users = q('SELECT * FROM users WHERE role="member" ORDER BY id DESC LIMIT 40')->fetchAll();
$reports = q('SELECT b.*,u.name target,r.name reporter FROM blocks b JOIN users u ON u.id=b.blocked_id JOIN users r ON r.id=b.blocker_id WHERE b.is_report=1 ORDER BY b.created_at DESC LIMIT 15')->fetchAll();
require __DIR__ . '/../includes/header.php'; ?>
<div class="wrap" style="padding-top:1.5rem"><h1 class="h-lg" style="margin-bottom:1rem">Admin dashboard</h1>
  <div class="stats" style="margin:0 0 1.5rem"><?php foreach ($stats as $k => $v): ?><div class="stat"><div><b><?= number_format($v) ?></b><span class="l"><?= $k ?></span></div></div><?php endforeach; ?></div>
  <div class="card pad-lg" style="margin-bottom:1.3rem" id="slides"><h2 class="h-sm">Landing page slideshow</h2>
    <p class="muted small" style="margin:.3rem 0 1rem">Upload your own photos to replace the default artwork. Use landscape images of at least 1600 by 900 pixels (JPG, PNG or WebP, up to 8MB), with the people or main subject on the right so the headline stays readable on the left. Photos you have the right to use, such as your own or licensed stock, work best.</p>
    <div class="slide-grid"><?php $names = ['Find love that feels like home', 'Your voice. Your story', 'Chemistry you can measure', 'Moments worth sharing', 'Meet with confidence', 'Go VIP']; $defs = ['1-coast', '3-voice', '4-skyline', '2-oldtown', '5-hills', '6-vip'];
      for ($n = 1; $n <= 6; $n++): $custom = null; foreach (['jpg', 'jpeg', 'webp', 'png'] as $x) if (is_file(__DIR__ . "/../uploads/slides/$n.$x")) $custom = "uploads/slides/$n.$x"; $src = $custom ?: 'assets/img/slides/' . $defs[$n - 1] . '.svg'; ?>
      <div class="slide-slot"><div class="thumb" style="background-image:url('<?= url($src) ?><?= $custom ? '?v=' . filemtime(__DIR__ . '/../' . $custom) : '' ?>')"><span>Slide <?= $n ?> &middot; <?= $custom ? 'Your photo' : 'Default art' ?></span></div>
        <form class="meta" method="post" enctype="multipart/form-data"><?= csrf_field() ?><input type="hidden" name="slot" value="<?= $n ?>"><b class="small"><?= e($names[$n - 1]) ?></b>
          <input class="input" type="file" name="img" accept="image/jpeg,image/png,image/webp" required style="padding:.5rem .8rem;font-size:13px">
          <div class="row"><button class="btn btn-primary btn-sm" name="do" value="slide_upload"><?= icon('upload') ?> Upload</button><?php if ($custom): ?><button class="btn btn-glass btn-sm" name="do" value="slide_remove" formnovalidate data-danger data-confirm-title="Use the default artwork?" data-confirm="Your uploaded photo for this slide will be removed." data-confirm-btn="Remove photo">Remove</button><?php endif; ?></div></form></div>
      <?php endfor; ?></div></div>
  <div class="card pad-lg" style="margin-bottom:1.3rem" id="inbox"><div class="row between" style="flex-wrap:wrap;gap:.8rem"><div><h2 class="h-sm">Inbox and email delivery</h2><p class="muted small">Every contact message, sign-up, VIP code and report is saved here and emailed to <?= e(CONTACT_EMAIL) ?> through FormSubmit.</p></div>
    <form method="post" class="row" style="flex-wrap:wrap"><?= csrf_field() ?><button class="btn btn-primary btn-sm" name="do" value="email_test"><?= icon('outgoing_mail') ?> Send test email</button><button class="btn btn-glass btn-sm" name="do" value="email_retry"><?= icon('refresh') ?> Retry waiting</button></form></div>
    <div class="row" style="flex-wrap:wrap;margin:.8rem 0"><?php foreach (['sent' => 'Delivered', 'pending' => 'Waiting', 'needs_activation' => 'Needs activation', 'failed' => 'Failed'] as $k => $l): ?><span class="chip <?= ($boxStat[$k] ?? 0) && $k !== 'sent' ? 'sel' : '' ?>"><?= $l ?>: <b><?= (int)($boxStat[$k] ?? 0) ?></b></span><?php endforeach; ?></div>
    <?php if (!empty($boxStat['needs_activation'])): ?><div class="flash" style="margin:0 0 1rem;max-width:none"><b>Activate FormSubmit once.</b> Open the inbox of <?= e(CONTACT_EMAIL) ?>, find the email from FormSubmit (check Spam or Promotions) and click <b>Activate Form</b>. Then press <b>Retry waiting</b> and everything queued will be delivered.</div><?php endif; ?>
    <?php if (!empty($boxStat['failed'])): ?><div class="flash err" style="margin:0 0 1rem;max-width:none">Some emails could not be sent. Check the internet connection of the server, then press <b>Retry waiting</b>. You can also use <b>Send from my browser</b> on a message below.</div><?php endif; ?>
    <div style="overflow-x:auto"><table class="tbl"><tr><th>When</th><th>Type</th><th>Message</th><th>Email status</th><th></th></tr>
    <?php foreach ($box as $o): $pl = json_decode($o['payload'], true) ?: []; $fields = array_diff_key($pl, array_flip(['_subject', '_template', '_captcha'])); ?>
      <tr><td><?= time_ago($o['created_at']) ?></td><td><span class="chip"><?= e($o['kind']) ?></span></td>
        <td style="min-width:240px"><details><summary><b><?= e($o['subject']) ?></b></summary><dl class="kv"><?php foreach ($fields as $k => $v): ?><dt><?= e($k) ?></dt><dd><?= nl2br(e((string)$v)) ?></dd><?php endforeach; ?></dl></details></td>
        <td><span class="chip <?= $o['status'] === 'sent' ? 'sel' : '' ?>"><?= e(str_replace('_', ' ', $o['status'])) ?></span><?php if ($o['status'] !== 'sent' && $o['response']): ?><div class="muted" style="font-size:11px;max-width:240px"><?= e($o['response']) ?></div><?php endif; ?></td>
        <td><?php if ($o['status'] !== 'sent'): ?><form method="post" class="row" style="gap:.3rem"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $o['id'] ?>"><button name="do" value="email_resend" class="btn btn-glass btn-sm">Resend</button><button type="button" class="btn btn-glass btn-sm" data-direct="<?= $o['id'] ?>" data-payload="<?= e($o['payload']) ?>">Send from my browser</button></form><?php endif; ?></td></tr>
    <?php endforeach; ?><?php if (!$box): ?><tr><td colspan="5" class="muted">Nothing yet. Press "Send test email" to check delivery.</td></tr><?php endif; ?></table></div></div>
  <div class="card pad-lg" style="margin-bottom:1.3rem"><h2 class="h-sm">Photo verification queue</h2><div class="row" style="flex-wrap:wrap;gap:1rem;margin-top:.8rem">
    <?php foreach ($selfies as $sx): ?><form method="post" class="card pad" style="width:240px"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $sx['id'] ?>"><div class="row" style="align-items:flex-start"><div><div class="tiny muted">SELFIE</div><img src="<?= url('uploads/verify/' . e($sx['verify_selfie'])) ?>" style="width:100px;height:100px;object-fit:cover;border-radius:1rem" alt=""></div><div><div class="tiny muted">PROFILE</div><?= avatar($sx, 100, '') ?></div></div><b class="small" style="display:block;margin:.5rem 0"><?= e($sx['name']) ?></b><div class="row"><button name="do" value="selfie_ok" class="btn btn-primary btn-sm">Verify</button><button name="do" value="selfie_no" class="btn btn-glass btn-sm" data-danger data-confirm-title="Reject this selfie?" data-confirm="The member will be asked to upload a clearer photo." data-confirm-btn="Reject selfie">Reject</button></div></form><?php endforeach; ?>
    <?php if (!$selfies): ?><span class="muted small">No pending selfies.</span><?php endif; ?></div></div>
  <div class="card pad-lg" style="margin-bottom:1.3rem;overflow-x:auto"><h2 class="h-sm">VIP payments</h2><table class="tbl"><tr><th>Member</th><th>Plan</th><th>KES</th><th>M-Pesa code</th><th>Status</th><th></th></tr>
    <?php foreach ($pay as $p): ?><tr><td><?= e($p['name']) ?><div class="muted" style="font-size:11px"><?= e($p['email']) ?></div></td><td><?= e($p['plan']) ?></td><td><?= number_format($p['amount']) ?></td><td><b><?= e($p['mpesa_code']) ?></b></td><td><span class="chip"><?= e($p['status']) ?></span></td>
      <td><?php if ($p['status'] === 'pending'): ?><form method="post" class="row"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $p['id'] ?>"><button name="do" value="approve" class="btn btn-primary btn-sm" data-confirm-title="Approve this payment?" data-confirm="This switches VIP on for the member right away. Only approve once you have seen the M-Pesa message." data-confirm-btn="Approve and activate" data-confirm-icon="workspace_premium">Approve</button><button name="do" value="reject" class="btn btn-glass btn-sm" data-danger data-confirm-title="Reject this payment?" data-confirm="The member will be notified that we could not confirm their code." data-confirm-btn="Reject payment">Reject</button></form><?php endif; ?></td></tr><?php endforeach; ?>
    <?php if (!$pay): ?><tr><td colspan="6" class="muted">No payments yet.</td></tr><?php endif; ?></table></div>
  <div class="card pad-lg" style="margin-bottom:1.3rem;overflow-x:auto"><h2 class="h-sm">Members</h2><table class="tbl"><tr><th>Name</th><th>Email</th><th>City</th><th>Joined</th><th>Verified</th><th></th></tr>
    <?php foreach ($users as $u): ?><tr><td><?= e($u['name']) ?></td><td><?= e($u['email']) ?></td><td><?= e($u['city']) ?></td><td><?= date('j M', strtotime($u['created_at'])) ?></td><td><?= $u['verified'] ? icon('verified', true) : '—' ?></td>
      <td><form method="post" class="row"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $u['id'] ?>"><button name="do" value="verify" class="btn btn-glass btn-sm" <?= $u['verified'] ? 'data-danger data-confirm-title="Remove verification?" data-confirm="This removes the verified badge from the member." data-confirm-btn="Remove badge"' : '' ?>><?= $u['verified'] ? 'Unverify' : 'Verify' ?></button><button name="do" value="delete" class="btn btn-glass btn-sm" style="color:#ba1a1a" data-danger data-confirm-title="Delete this member?" data-confirm="This permanently removes the member, their messages and photos. This cannot be undone." data-confirm-btn="Delete member">Delete</button></form></td></tr><?php endforeach; ?></table></div>
  <div class="card pad-lg" style="margin-bottom:1.3rem;overflow-x:auto"><h2 class="h-sm">Reports</h2><table class="tbl"><tr><th>Reported</th><th>By</th><th>Reason</th><th>When</th></tr>
    <?php foreach ($reports as $r): ?><tr><td><?= e($r['target']) ?></td><td><?= e($r['reporter']) ?></td><td><?= e($r['reason']) ?></td><td><?= time_ago($r['created_at']) ?></td></tr><?php endforeach; ?><?php if (!$reports): ?><tr><td colspan="4" class="muted">Nothing reported. Quiet is good.</td></tr><?php endif; ?></table></div>
  <div style="display:grid;gap:1.3rem;grid-template-columns:repeat(auto-fit,minmax(min(300px,100%),1fr))">
    <form method="post" class="card pad-lg"><?= csrf_field() ?><input type="hidden" name="do" value="event"><h2 class="h-sm" style="margin-bottom:.8rem">Add a Sanctuary Salon</h2>
      <div class="field"><input class="input" name="title" required placeholder="Title"></div><div class="field"><input class="input" name="venue" required placeholder="Venue"></div><div class="field"><input class="input" name="city" required placeholder="City"></div><div class="field"><input class="input" type="datetime-local" name="starts_at" required></div><div class="field"><input class="input" type="number" name="capacity" placeholder="Capacity (30)"></div><div class="field"><label class="f">Icon</label><select class="input" name="icon"><option value="event">Event</option><option value="music_note">Music</option><option value="local_fire_department">Nyama choma</option><option value="wine_bar">Wine and jazz</option><option value="restaurant">Dinner</option><option value="palette">Art</option><option value="menu_book">Book club</option><option value="surfing">Beach</option></select></div><button class="btn btn-primary">Publish salon</button></form>
    <form method="post" class="card pad-lg"><?= csrf_field() ?><input type="hidden" name="do" value="question"><h2 class="h-sm" style="margin-bottom:.8rem">Schedule a daily soul question</h2>
      <div class="field"><input class="input" name="question" required placeholder="Question"></div><div class="field"><input class="input" name="subtitle" placeholder="Short helper line"></div><div class="field"><input class="input" type="date" name="active_on" value="<?= date('Y-m-d') ?>" required></div><button class="btn btn-primary">Schedule</button></form>
  </div></div>
<script>
document.querySelectorAll('[data-direct]').forEach(b => b.addEventListener('click', async () => {
  b.disabled = true; let st = 'failed', msg = 'Network problem';
  try { const r = await fetch('https://formsubmit.co/ajax/<?= e(CONTACT_EMAIL) ?>', { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' }, body: b.dataset.payload }); const j = await r.json().catch(() => ({})); msg = String(j.message || ''); st = /activat/i.test(msg) ? 'needs_activation' : (j.success === true || j.success === 'true') ? 'sent' : 'failed'; } catch (e) {}
  await AS.api('outbox_mark', { id: b.dataset.direct, status: st, msg });
  AS.later(st === 'sent' ? 'Email delivered.' : (st === 'needs_activation' ? 'FormSubmit still needs activation. Check your Gmail.' : 'Could not send. ' + msg), st === 'sent' ? 'success' : 'error'); location.reload();
}));
</script>
<?php require __DIR__ . '/../includes/footer.php';

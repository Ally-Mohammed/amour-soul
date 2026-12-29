<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/cards.php';
$me = require_login(); $page = 'profile'; $title = 'My profile';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $city = in_array($_POST['city'] ?? '', CITIES) ? $_POST['city'] : $me['city'];
    $intent = array_key_exists($_POST['intent'] ?? '', INTENTS) ? $_POST['intent'] : $me['intent'];
    $seek = in_array($_POST['seeking'] ?? '', ['woman', 'man', 'everyone']) ? $_POST['seeking'] : $me['seeking'];
    $photo = save_upload('photo', 'avatars') ?: (!empty($_POST['remove_photo']) ? null : $me['photo']);
    if ($photo !== $me['photo']) unlink_local_media('avatars', $me['photo'] ?? '');
    $voice = save_upload('voice', 'voice', ['webm', 'ogg', 'mp3', 'm4a', 'wav', 'mp4']) ?: $me['voice_intro'];
    if ($voice !== $me['voice_intro']) unlink_local_media('voice', $me['voice_intro'] ?? '');
    $wa = preg_replace('/\D/', '', $_POST['whatsapp'] ?? '') ?: null;
    q('UPDATE users SET name=?,city=?,area=?,occupation=?,bio=?,intent=?,seeking=?,heart_compass=?,dream_canvas=?,voice_caption=?,voice_intro=?,photo=?,whatsapp=? WHERE id=?',
      [mb_substr(trim($_POST['name'] ?? $me['name']), 0, 80) ?: $me['name'], $city, mb_substr(trim($_POST['area'] ?? ''), 0, 80) ?: null, mb_substr(trim($_POST['occupation'] ?? ''), 0, 120) ?: null,
       mb_substr(trim($_POST['bio'] ?? ''), 0, 500) ?: null, $intent, $seek, mb_substr(trim($_POST['heart_compass'] ?? ''), 0, 300) ?: null, mb_substr(trim($_POST['dream_canvas'] ?? ''), 0, 300) ?: null,
       mb_substr(trim($_POST['voice_caption'] ?? ''), 0, 160) ?: null, $voice, $photo, $wa, $me['id']]);
    if (!empty($_FILES['gallery']['name'][0])) {
        $have = count(gallery($me['id']));
        foreach ($_FILES['gallery']['name'] as $i => $nm) {
            if ($have >= 6) break;
            $_FILES['g1'] = ['name' => $nm, 'tmp_name' => $_FILES['gallery']['tmp_name'][$i], 'error' => $_FILES['gallery']['error'][$i], 'size' => $_FILES['gallery']['size'][$i], 'type' => ''];
            if ($f = save_upload('g1', 'gallery')) { q('INSERT INTO user_photos (user_id,file,sort) VALUES (?,?,?)', [$me['id'], $f, $have]); $have++; }
        }
    }
    foreach ((array)($_POST['del_photo'] ?? []) as $pid) { $r = q('SELECT file FROM user_photos WHERE id=? AND user_id=?', [(int)$pid, $me['id']])->fetch(); if ($r) { unlink_local_media('gallery', $r['file']); q('DELETE FROM user_photos WHERE id=?', [(int)$pid]); } }
    if ($sf = save_upload('selfie', 'verify')) q("UPDATE users SET verify_selfie=?, verify_status='pending' WHERE id=?", [$sf, $me['id']]);
    q('DELETE FROM user_interests WHERE user_id=?', [$me['id']]);
    foreach (array_slice((array)($_POST['tags'] ?? []), 0, 8) as $t) if (in_array($t, INTERESTS)) q('INSERT IGNORE INTO user_interests VALUES (?,?)', [$me['id'], $t]);
    $_SESSION['flash'] = ['ok', 'Your matches will reflect the changes.', 'Profile saved']; redirect('profile.php');
}
$mine = user_tags($me['id']);
$score = 0; foreach (['photo', 'bio', 'occupation', 'heart_compass', 'dream_canvas', 'voice_intro', 'whatsapp'] as $k) if (!empty($me[$k])) $score += 12; $score += min(16, count($mine) * 3); $score = min(100, $score);
require __DIR__ . '/includes/header.php'; ?>
<div class="wrap" style="padding:1.5rem 1rem 0;max-width:1000px">
  <div class="card pad-lg row between" style="margin-bottom:1.3rem;flex-wrap:wrap;background:linear-gradient(120deg,var(--tint3),var(--card))">
    <div class="row"><span class="profile-hero-av"><?= avatar($me, 72) ?></span><div><h1 class="h-md"><?= e($me['name']) ?>, <?= age($me['dob']) ?></h1><div class="muted small"><?= e($me['city']) ?> · <?= $me['is_vip'] ? 'VIP member' : 'Free member' ?> · <?= $me['verified'] ? 'Verified' : 'Verification pending' ?></div></div></div>
    <div class="row"><div class="ring" style="--p:<?= $score ?>"><b><?= $score ?>%</b></div><div class="small"><b>Profile strength</b><div class="muted">Complete profiles get more sparks.</div></div></div>
  </div>
  <form method="post" enctype="multipart/form-data" class="card pad-lg"><?= csrf_field() ?>
    <div style="display:grid;gap:0 1.2rem;grid-template-columns:repeat(auto-fit,minmax(min(260px,100%),1fr))">
      <div class="field"><label class="f" for="name">Name</label><input class="input" id="name" name="name" value="<?= e($me['name']) ?>" required></div>
      <div class="field"><label class="f" for="occupation">What you do</label><input class="input" id="occupation" name="occupation" value="<?= e($me['occupation']) ?>" placeholder="e.g. Architect &amp; Sculptor"></div>
      <div class="field"><label class="f" for="city">City</label><select class="input" id="city" name="city"><?php foreach (CITIES as $c): ?><option <?= $me['city'] === $c ? 'selected' : '' ?>><?= $c ?></option><?php endforeach; ?></select></div>
      <div class="field"><label class="f" for="area">Neighbourhood</label><input class="input" id="area" name="area" value="<?= e($me['area']) ?>" placeholder="e.g. Nyali"></div>
      <div class="field"><label class="f" for="intent">Looking for</label><select class="input" id="intent" name="intent"><?php foreach (INTENTS as $k => $l): ?><option value="<?= $k ?>" <?= $me['intent'] === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></div>
      <div class="field"><label class="f" for="seeking">Show me</label><select class="input" id="seeking" name="seeking"><?php foreach (['woman' => 'Women', 'man' => 'Men', 'everyone' => 'Everyone'] as $k => $l): ?><option value="<?= $k ?>" <?= $me['seeking'] === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></div>
    </div>
    <div class="field"><label class="f" for="bio">About you (max 500)</label><textarea class="input" id="bio" name="bio" maxlength="500"><?= e($me['bio']) ?></textarea></div>
    <div style="display:grid;gap:0 1.2rem;grid-template-columns:repeat(auto-fit,minmax(min(280px,100%),1fr))">
      <div class="field"><label class="f" for="hc">The key to my heart is…</label><textarea class="input" id="hc" name="heart_compass" maxlength="300"><?= e($me['heart_compass']) ?></textarea></div>
      <div class="field"><label class="f" for="dc">Together we could…</label><textarea class="input" id="dc" name="dream_canvas" maxlength="300"><?= e($me['dream_canvas']) ?></textarea></div>
    </div>
    <div class="field"><label class="f">Interests (pick up to 8)</label><div class="opt-grid" style="grid-template-columns:repeat(auto-fill,minmax(min(140px,100%),1fr))"><?php foreach (INTERESTS as $t): ?><label class="opt"><input type="checkbox" name="tags[]" value="<?= e($t) ?>" <?= in_array($t, $mine) ? 'checked' : '' ?>><span><?= e($t) ?></span></label><?php endforeach; ?></div></div>
    <div class="card pad" style="background:var(--tint);box-shadow:none;margin-bottom:1rem"><b><?= icon('mic') ?> Voice intro</b><p class="muted small" style="margin:.3rem 0 .8rem">A 30-second hello gets far more sparks than text alone.</p>
      <?php if ($me['voice_intro']): echo voice_card($me); endif; ?>
      <div class="row" style="flex-wrap:wrap;margin-top:.6rem"><button type="button" class="btn btn-glass btn-sm" id="voiceRec">Record voice intro</button><span class="small muted" id="voiceStatus"></span></div>
      <input type="file" id="voiceFile" name="voice" accept="audio/*" hidden>
      <div class="field" style="margin:.8rem 0 0"><input class="input" name="voice_caption" maxlength="160" value="<?= e($me['voice_caption']) ?>" placeholder="Caption, e.g. What a Sunday morning sounds like…"></div></div>
    <div style="display:grid;gap:0 1.2rem;grid-template-columns:repeat(auto-fit,minmax(min(260px,100%),1fr))">
      <div class="field"><label class="f" for="photo">Profile photo</label>
        <div class="row" style="gap:.65rem;align-items:center;margin-bottom:.55rem">
          <span id="profilePhotoPreviewWrap"><?= avatar($me, 52) ?></span>
          <div class="grow small muted" id="profilePhotoLabel"><?= photo_url($me) ? 'Current profile photo' : 'No profile photo yet' ?></div>
          <button type="button" class="btn btn-glass btn-sm" id="removePhotoBtn" data-remove-photo data-confirm="Your profile photo will be removed and replaced with your initial." data-confirm-title="Remove profile photo?" data-confirm-btn="Remove" data-danger data-confirm-icon="delete" style="color:#ba1a1a" <?= photo_url($me) ? '' : 'disabled' ?>><?= icon('delete') ?> Remove</button>
        </div>
        <div class="row" style="gap:.5rem;flex-wrap:wrap">
          <input class="input photo-file-desktop" id="photo" type="file" name="photo" accept="image/jpeg,image/png,image/webp,image/gif">
          <button type="button" class="btn btn-glass btn-sm photo-lib-mobile" id="mobilePhotoBtn"><?= icon('photo_library') ?> Photo Library</button>
          <button type="button" class="btn btn-glass btn-sm" data-open-photo-studio><?= icon('auto_fix_high') ?> Studio</button>
        </div>
      </div>
      <div class="field"><label class="f" for="wa">WhatsApp (only shared after mutual consent)</label><input class="input" id="wa" name="whatsapp" value="<?= e($me['whatsapp']) ?>" placeholder="2547XXXXXXXX"></div>
    </div>
    <div class="field"><label class="f">Vibe status (shown on your card)</label><select class="input" id="vibeSel"><option value="">None</option><?php $found = false; foreach (VIBES as $v): $sel = $me['vibe'] === $v; $found |= $sel; ?><option <?= $sel ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach; if ($me['vibe'] && !$found): ?><option selected><?= e($me['vibe']) ?></option><?php endif; ?><option value="__custom">Write my own…</option></select></div>
    <div class="card pad" style="background:var(--tint);box-shadow:none;margin-bottom:1rem"><b><?= icon('photo_library') ?> Gallery (up to 6)</b>
      <div class="gal-grid"><?php foreach (gallery($me['id']) as $g): ?><label class="gthumb"><img src="<?= e(media_url($g['file'], 'gallery')) ?>" alt=""><input type="checkbox" name="del_photo[]" value="<?= $g['id'] ?>"><span><?= icon('delete') ?> Remove</span></label><?php endforeach; ?></div>
      <input class="input photo-file-desktop" id="galleryIn" type="file" name="gallery[]" accept="image/jpeg,image/png,image/webp,image/gif" multiple style="margin-top:.6rem">
      <div class="row photo-lib-mobile" style="margin-top:.6rem;gap:.5rem">
        <button type="button" class="btn btn-glass btn-sm" id="mobileGalleryBtn"><?= icon('add_photo_alternate') ?> Add from Photo Library</button>
        <span class="small muted" id="mobileGalleryCount"></span>
      </div></div>
    <div class="card pad" style="background:var(--tint);box-shadow:none;margin-bottom:1rem"><b><?= icon('verified') ?> Photo verification</b>
      <p class="muted small" style="margin:.3rem 0 .6rem"><?php $vs = $me['verify_status']; echo $me['verified'] ? 'You are verified. Thank you for keeping the community real.' : ($vs === 'pending' ? 'Selfie received. We review within 24 hours.' : ($vs === 'rejected' ? 'We could not match your selfie. Try a clear, well-lit photo of your face.' : 'Upload a clear selfie. Our team compares it with your profile photos.')); ?></p>
      <?php if (!$me['verified']): ?><input class="input" type="file" name="selfie" accept="image/*" capture="user"><?php endif; ?></div>
    <button class="btn btn-primary">Save profile</button>
  </form>
  <div class="card pad-lg row between" style="margin-top:1.3rem;flex-wrap:wrap;border:1px solid #f0b8b4"><div><h2 class="h-sm" style="color:#ba1a1a"><?= icon('warning') ?> Delete my account</h2><p class="muted small" style="margin-top:.3rem">Permanently removes your profile, photos, matches and messages.</p></div><button type="button" class="btn btn-danger" data-del-account>Delete account</button></div>
</div>
<script>
document.getElementById('mobilePhotoBtn')?.addEventListener('click', () => document.getElementById('photo')?.click());
document.getElementById('mobileGalleryBtn')?.addEventListener('click', () => document.getElementById('galleryIn')?.click());
document.getElementById('galleryIn')?.addEventListener('change', e => {
  const lbl = document.getElementById('mobileGalleryCount');
  const n = e.target.files ? e.target.files.length : 0;
  if (lbl) lbl.textContent = n ? (n + ' photo' + (n > 1 ? 's' : '') + ' selected — tap Save profile') : '';
});
document.addEventListener('click', async e => {
  const th = e.target.closest('.gal-grid .gthumb');
  if (!th) return;
  const cb = th.querySelector('input[type="checkbox"]');
  if (!cb || cb.checked) return; // allow unchecking without modal
  e.preventDefault();
  if (window.AS && AS.confirm) {
    const ok = await AS.confirm({
      title: 'Remove gallery photo?',
      text: 'This photo will be removed from your gallery when you save your profile.',
      confirmText: 'Remove',
      danger: true,
      icon: 'delete'
    });
    if (ok) cb.checked = true;
  } else {
    cb.checked = true;
  }
});
</script>
<?php require __DIR__ . '/includes/footer.php';

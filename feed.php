<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/cards.php';
$me = require_login(); $page = 'feed'; $title = 'Social feed';
$uid = $me['id'];
$bl = blocked_ids($uid); $blSql = $bl ? ' AND p.user_id NOT IN (' . implode(',', $bl) . ') ' : '';
$stories = q('SELECT s.*,u.name,u.id uid,u.photo,u.city FROM stories s JOIN users u ON u.id=s.user_id WHERE s.expires_at>NOW() ORDER BY s.created_at DESC LIMIT 14')->fetchAll();
$posts = q("SELECT p.*,u.name,u.photo,u.city,u.id uid,u.verified,
   (SELECT COUNT(*) FROM post_reactions r WHERE r.post_id=p.id AND r.emoji<>'dislike') likes,
   (SELECT COUNT(*) FROM post_reactions r WHERE r.post_id=p.id AND r.emoji='dislike') dislikes,
   (SELECT emoji FROM post_reactions r WHERE r.post_id=p.id AND r.user_id=?) mine,
   (SELECT COUNT(*) FROM comments c WHERE c.post_id=p.id) ccount
   FROM posts p JOIN users u ON u.id=p.user_id
   WHERE (p.audience='everyone' OR p.user_id=? OR EXISTS (SELECT 1 FROM swipes a JOIN swipes b ON a.from_id=? AND a.to_id=p.user_id AND b.from_id=p.user_id AND b.to_id=? AND a.action<>'pass' AND b.action<>'pass')) $blSql
   ORDER BY p.created_at DESC LIMIT 25", [$uid, $uid, $uid, $uid])->fetchAll();
$poll = q('SELECT * FROM polls WHERE active=1 ORDER BY id DESC LIMIT 1')->fetch();
if ($poll) { $pv = q("SELECT SUM(choice='a') a, SUM(choice='b') b FROM poll_votes WHERE poll_id=?", [$poll['id']])->fetch(); $myv = q('SELECT choice FROM poll_votes WHERE poll_id=? AND user_id=?', [$poll['id'], $uid])->fetchColumn(); $pt = max(1, (int)$pv['a'] + (int)$pv['b']); }
$events = q('SELECT e.*,(SELECT COUNT(*) FROM event_rsvps r WHERE r.event_id=e.id) n,(SELECT COUNT(*) FROM event_rsvps r WHERE r.event_id=e.id AND r.user_id=?) going FROM events e WHERE starts_at>NOW() ORDER BY (city=?) DESC, starts_at LIMIT 3', [$uid, $me['city']])->fetchAll();
$dq = q('SELECT * FROM daily_questions WHERE active_on<=CURDATE() ORDER BY active_on DESC, id DESC LIMIT 1')->fetch();
if ($dq) { $dans = q('SELECT a.*,u.name FROM daily_answers a JOIN users u ON u.id=a.user_id WHERE a.question_id=? ORDER BY a.id DESC LIMIT 6', [$dq['id']])->fetchAll(); $dmine = q('SELECT 1 FROM daily_answers WHERE question_id=? AND user_id=?', [$dq['id'], $uid])->fetch(); }

$storiesData = array_map(function($s) {
    return [
        'id' => (int)$s['id'],
        'uid' => (int)$s['uid'],
        'name' => $s['name'],
        'city' => $s['city'] ?? '',
        'photo' => photo_url(['id' => $s['uid'], 'name' => $s['name'], 'photo' => $s['photo']]),
        'caption' => $s['caption'],
        'media' => $s['media'] ? url('uploads/stories/' . $s['media']) : null,
        'time' => time_ago($s['created_at'])
    ];
}, $stories);

$scripts = ['feed-enhancements.js'];
require __DIR__ . '/includes/header.php'; ?>
<script>
window.__STORIES = <?= json_encode($storiesData, JSON_UNESCAPED_UNICODE) ?>;
window.__ME_USER = { id: <?= (int)$me['id'] ?>, name: <?= json_encode($me['name']) ?>, photo: <?= json_encode(photo_url($me)) ?> };
</script>
<div class="wrap" style="padding-top:1.5rem"><div class="layout-2" style="grid-template-columns:minmax(0,1fr)" id="feedgrid">
<style>
@media(min-width:1000px){#feedgrid{grid-template-columns:minmax(0,1fr) 340px!important}}
.post .media{position:relative;cursor:pointer;overflow:hidden}
.post .media:hover img{transform:scale(1.02)}
.media-zoom-hint{position:absolute;bottom:10px;right:10px;background:rgba(0,0,0,.6);color:#fff;border-radius:50%;width:32px;height:32px;display:grid;place-items:center;opacity:0;transition:opacity .2s;pointer-events:none}
.post .media:hover .media-zoom-hint{opacity:1}
.dislike-btn{display:inline-flex;align-items:center;gap:.35rem;padding:.35rem .75rem;border-radius:99px;font-size:13px;font-weight:700;color:var(--text-2);background:var(--tint);transition:.2s}
.dislike-btn:hover{background:var(--tint3);color:#ba1a1a}
.dislike-btn.on{background:rgba(186,26,26,.15);color:#ba1a1a}
.react-bar{display:flex;align-items:center;gap:.5rem;padding:.7rem 1.2rem;border-top:1px solid rgba(255,133,162,.15);border-bottom:1px solid rgba(255,133,162,.15)}
.cform{display:flex;gap:.5rem;padding:.8rem 1.2rem}
.cform input{flex:1;border-radius:99px;border:1px solid rgba(255,133,162,.3);background:var(--card);padding:.5rem 1rem;font-size:13px;outline:0}
.comment{padding:.4rem 1.2rem;font-size:13.5px;display:flex;gap:.6rem;align-items:flex-start}
.comment .c-av{width:26px;height:26px;border-radius:50%;object-fit:cover;flex:none}
</style>
<section>
  <div class="card pad" style="margin-bottom:1.2rem">
    <div class="row between"><h2 class="h-sm"><?= icon('auto_awesome', true) ?> Moments &amp; daily auras</h2><span class="chip" style="background:linear-gradient(135deg,var(--primary),#55001e);color:#ffd59a;font-weight:700">Live 24h</span></div>
    <div class="stories" style="margin-top:.8rem">
      <button class="story add" data-open="storyModal" style="border:2px dashed var(--rosegold)"><span style="text-align:center"><?= icon('add_circle', true) ?><br><b style="font-size:11px">Share your aura</b></span></button>
      <?php foreach ($stories as $si => $s): [$g1, $g2] = AVATAR_TONES[$s['id'] % 6];
        $sBg = $s['media'] ? 'background-image:url(\'' . url('uploads/stories/' . e($s['media'])) . '\');background-size:cover;background-position:center;' : 'background:linear-gradient(160deg,' . $g1 . ',' . $g2 . ');'; ?>
        <div class="story aura-story-card" style="<?= $sBg ?>cursor:pointer" data-story-idx="<?= $si ?>" role="button" tabindex="0" title="View aura by <?= e($s['name']) ?>" onclick="window.openStory && window.openStory(<?= $si ?>)">
          <?= avatar(['id' => $s['uid'], 'name' => $s['name'], 'photo' => $s['photo']], 34, 'story-av-ring') ?>
          <span class="c" style="background:linear-gradient(0deg,rgba(0,0,0,.75) 0%,rgba(0,0,0,.1) 100%);padding:.4rem"><?= e($s['caption']) ?><br><span style="opacity:.9;font-weight:600"><?= e(explode(' ', $s['name'])[0]) ?></span></span>
        </div>
      <?php endforeach; ?>
    </div>
  </div>

  <?php if ($dq): ?><div class="dq"><div class="row between"><span class="chip chip-dark">Daily soul question</span><span class="muted small"><?= icon('schedule') ?> resets at midnight</span></div>
    <h2 class="serif">“<?= e($dq['question']) ?>”</h2><p class="muted small"><?= e($dq['subtitle']) ?></p>
    <div id="dqList" style="margin-top:1rem"><?php foreach ($dans as $a): ?><div class="comment" style="margin:.4rem 0"><div><b><?= e($a['name']) ?></b> <?= e($a['answer']) ?></div></div><?php endforeach; ?></div>
    <?php if (!$dmine): ?><form data-ajax="daily" class="row" style="margin-top:.8rem"><input type="hidden" name="qid" value="<?= $dq['id'] ?>"><input class="input" name="answer" maxlength="400" required placeholder="Your answer…"><button class="btn btn-primary btn-sm">Reveal matches</button></form><?php endif; ?></div><?php endif; ?>

  <form class="card pad" data-ajax="post" enctype="multipart/form-data" id="postComposerForm" style="margin-bottom:1.3rem">
    <div class="row" style="align-items:flex-start;gap:.8rem">
      <?= avatar($me, 44) ?>
      <div class="grow" style="min-width:0">
        <textarea class="input" name="body" id="postBodyInput" required maxlength="1000" style="min-height:64px;border-radius:1.2rem;width:100%" placeholder="Share a life moment, a romantic serendipity, or a question for your matches…"></textarea>
        
        <!-- Media Preview Card (Photos & Videos) -->
        <div id="composerPreview" class="composer-preview-card" style="display:none;margin-top:.8rem">
          <div class="composer-preview-media">
            <img id="composerPreviewImg" src="" alt="Selected photo" style="display:none">
            <video id="composerPreviewVid" controls src="" playsinline style="display:none"></video>
            <span id="composerMediaBadge" class="chip" style="position:absolute;top:8px;left:8px;background:rgba(0,0,0,.65);color:#fff;font-size:11px;font-weight:700">Photo attached</span>
          </div>
          <div class="row between" style="padding:.6rem .9rem;background:var(--card);align-items:center;flex-wrap:wrap;gap:.5rem">
            <span id="composerMediaInfo" class="muted small clip" style="max-width:220px;font-weight:600"></span>
            <div class="row" style="gap:.5rem">
              <button type="button" class="btn btn-sm btn-glass" id="composerEditBtn" style="padding:.3rem .75rem;font-size:12px">
                <?= icon('auto_fix_high') ?> Edit / Crop
              </button>
              <button type="button" class="btn btn-sm btn-glass" id="composerRemoveBtn" style="padding:.3rem .75rem;font-size:12px;color:#ba1a1a">
                <?= icon('delete') ?> Remove
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Hidden input for edited base64 image and native file input -->
    <input type="hidden" name="photo_base64" id="composerPhotoBase64">
    <input type="file" id="postFileInput" name="photo" accept="image/*,video/*" style="position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0;opacity:0">

    <div class="row between" style="margin-top:.9rem;flex-wrap:wrap;gap:.6rem;align-items:center">
      <div class="row" style="flex-wrap:wrap;gap:.5rem">
        <button type="button" class="chip chip-btn" id="composerPickBtn" style="cursor:pointer;display:inline-flex;align-items:center;gap:.4rem">
          <?= icon('add_photo_alternate') ?> Photo / Video
        </button>
        <select class="sel input" name="mood" style="width:auto;padding:.32rem 1rem;font-size:12px">
          <option value="">Mood</option>
          <option>Feeling nostalgic</option>
          <option>Date night idea</option>
          <option>Coastal escape</option>
          <option>Artisan Sunday</option>
          <option>Grateful</option>
        </select>
        <select class="input" name="audience" style="width:auto;padding:.32rem 1rem;font-size:12px">
          <option value="everyone">Everyone</option>
          <option value="matches">Matches only</option>
        </select>
      </div>
      <button class="btn btn-primary btn-sm"><?= icon('send') ?> Publish spark</button>
    </div>
  </form>

  <?php if (!$posts): ?><div class="card empty">No moments yet. Be the first to share one.</div><?php endif; ?>
  <?php foreach ($posts as $p): [$g1, $g2] = AVATAR_TONES[$p['id'] % 6];
    $cm = q('SELECT c.*,u.name,u.photo FROM comments c JOIN users u ON u.id=c.user_id WHERE c.post_id=? ORDER BY c.id DESC LIMIT 4', [$p['id']])->fetchAll(); $cm = array_reverse($cm); ?>
    <article class="card post" data-post-id="<?= $p['id'] ?>">
      <div class="row pad" style="padding:1rem 1.2rem;align-items:center">
        <a class="row grow feed-author-link" href="<?= url('user.php?id=' . (int)$p['uid']) ?>" data-profile="<?= (int)$p['uid'] ?>" style="text-decoration:none;color:inherit;gap:.75rem;align-items:center;cursor:pointer" title="View <?= e($p['name']) ?>'s profile">
          <?= avatar(['id' => $p['uid'], 'name' => $p['name'], 'photo' => $p['photo']], 42) ?>
          <div class="grow">
            <div class="row" style="gap:.35rem;align-items:center">
              <b style="font-size:15px"><?= e($p['name']) ?></b>
              <?php if ($p['verified']): ?><?= icon('verified', true, 'ok') ?><?php endif; ?>
            </div>
            <div class="muted small" style="font-size:12px"><?= e($p['city']) ?> · <?= time_ago($p['created_at']) ?><?= $p['audience'] === 'matches' ? ' · Matches only' : '' ?></div>
          </div>
        </a>
        <?php if ((int)$p['uid'] === $uid): ?><button class="icon-btn" style="width:36px;height:36px" data-delpost="<?= $p['id'] ?>" aria-label="Delete this moment" title="Delete"><?= icon('delete') ?></button><?php endif; ?>
      </div>
      
      <?php if ($p['media']): 
        $isVid = preg_match('/\.(mp4|webm|mov)$/i', $p['media']); ?>
        <div class="media" data-lightbox="<?= $p['id'] ?>" data-media="<?= url('uploads/posts/' . e($p['media'])) ?>" data-is-video="<?= $isVid ? '1' : '0' ?>" data-author="<?= e($p['name']) ?>" data-author-id="<?= (int)$p['uid'] ?>" data-author-photo="<?= e(photo_url(['id' => $p['uid'], 'name' => $p['name'], 'photo' => $p['photo']]) ?? '') ?>" data-city="<?= e($p['city']) ?>" data-caption="<?= e($p['body']) ?>" role="button" tabindex="0" title="Click to view large photo" style="cursor:pointer">
          <?php if ($isVid): ?>
            <video src="<?= url('uploads/posts/' . e($p['media'])) ?>" controls playsinline style="width:100%;max-height:420px;object-fit:cover;display:block"></video>
          <?php else: ?>
            <img src="<?= url('uploads/posts/' . e($p['media'])) ?>" alt="" loading="lazy" style="pointer-events:auto">
          <?php endif; ?>
          <?php if ($p['mood']): ?><span class="gl mood"><?= e($p['mood']) ?></span><?php endif; ?>
          <span class="media-zoom-hint"><?= icon('fullscreen') ?></span>
        </div>
        <p style="padding:1rem 1.2rem .2rem;font-size:15px;line-height:1.55"><?= nl2br(e($p['body'])) ?></p>
      <?php else: ?>
        <div class="media" style="background:linear-gradient(135deg,<?= $g1 ?>,<?= $g2 ?>)">
          <?php if ($p['mood']): ?><span class="gl mood"><?= e($p['mood']) ?></span><?php endif; ?>
          <div class="q">“<?= e($p['body']) ?>”</div>
        </div>
      <?php endif; ?>

      <div class="react-bar" data-pid="<?= $p['id'] ?>">
        <!-- Real-time Like Button -->
        <button class="like-btn <?= $p['mine'] === 'heart' ? 'on' : '' ?>" data-react="<?= $p['id'] ?>" data-reaction="heart" title="Like">
          <?= icon('favorite', $p['mine'] === 'heart') ?><span class="n likes-count"><?= $p['likes'] ?></span>
        </button>

        <!-- Real-time Dislike Button -->
        <button class="dislike-btn <?= $p['mine'] === 'dislike' ? 'on' : '' ?>" data-react="<?= $p['id'] ?>" data-reaction="dislike" title="Dislike">
          <?= icon('thumb_down', $p['mine'] === 'dislike') ?><span class="n dislikes-count"><?= (int)($p['dislikes'] ?? 0) ?></span>
        </button>

        <!-- Emojis -->
        <?php foreach (['rose' => ['local_florist', 'Rose'], 'fire' => ['local_fire_department', 'Fire'], 'spark' => ['auto_awesome', 'Sparkle'], 'toast' => ['wine_bar', 'Cheers']] as $rk => [$ri, $rl]): ?>
          <button class="emo <?= $p['mine'] === $rk ? 'on' : '' ?>" data-react="<?= $p['id'] ?>" data-reaction="<?= $rk ?>" aria-label="React: <?= $rl ?>" title="<?= $rl ?>"><?= icon($ri, $p['mine'] === $rk) ?></button>
        <?php endforeach; ?>

        <span class="muted small ccount-badge" style="margin-left:auto;font-weight:700"><?= icon('chat_bubble') ?> <span class="ccount-num"><?= $p['ccount'] ?></span></span>
      </div>

      <!-- Live Comments List -->
      <div class="comments-box" id="comments-<?= $p['id'] ?>">
        <?php foreach ($cm as $c): ?>
          <div class="comment" data-cid="<?= $c['id'] ?>">
            <?php $cph = photo_url(['id' => $c['user_id'], 'name' => $c['name'], 'photo' => $c['photo'] ?? '']); ?>
            <a href="<?= url('user.php?id=' . (int)$c['user_id']) ?>" data-profile="<?= (int)$c['user_id'] ?>" style="display:flex;align-items:center;text-decoration:none;color:inherit" title="View <?= e($c['name']) ?>'s profile">
              <?php if ($cph): ?><img class="c-av" src="<?= e($cph) ?>" alt="" style="cursor:pointer"><?php endif; ?>
            </a>
            <div>
              <a href="<?= url('user.php?id=' . (int)$c['user_id']) ?>" data-profile="<?= (int)$c['user_id'] ?>" style="text-decoration:none;color:inherit;cursor:pointer" title="View <?= e($c['name']) ?>'s profile">
                <b><?= e($c['name']) ?></b>
              </a>
              <?= e($c['body']) ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>

      <!-- Real-time Comment Form -->
      <form class="cform" data-ajax-comment data-post="<?= $p['id'] ?>">
        <input type="hidden" name="post" value="<?= $p['id'] ?>">
        <input name="body" maxlength="400" required placeholder="Add a thoughtful spark…" aria-label="Comment" autocomplete="off">
        <button class="btn btn-blush btn-sm"><?= icon('send') ?> Post</button>
      </form>
    </article>
  <?php endforeach; ?>
</section>

<aside class="aside feed-aside">
  <?php if ($poll): ?><div class="card pad"><div class="row between"><b><?= icon('monitoring') ?> Community pulse</b><span class="chip">Weekly poll</span></div>
    <div style="margin:.8rem 0 .4rem;font-weight:600" class="serif"><?= e($poll['question']) ?></div>
    <div id="poll<?= $poll['id'] ?>"><?php foreach (['a', 'b'] as $k): $v = (int)$pv[$k]; $pc = round(100 * $v / $pt); ?>
      <div class="poll-opt" data-poll="<?= $poll['id'] ?>" data-vote="<?= $k ?>"><i style="width:<?= $pc ?>%"></i><span><?= e($poll['option_' . $k]) ?></span><span><em style="font-style:normal"><?= $pc ?>%</em></span></div><?php endforeach; ?></div>
    <div class="muted small"><span id="pollN"><?= number_format($pt) ?></span> members voted</div></div><?php endif; ?>
  <div class="card pad"><b><?= icon('wine_bar') ?> Sanctuary salons</b>
    <?php foreach ($events as $ev): ?><div class="rowitem" style="display:block;margin-top:.6rem;background:var(--tint2)"><div class="small"><b><?= icon(preg_match('/^[a-z_]+$/', (string)$ev['emoji']) ? $ev['emoji'] : 'event') ?> <?= e($ev['title']) ?></b></div><div class="muted" style="font-size:11px"><?= date('D g:i a', strtotime($ev['starts_at'])) ?> · <?= e($ev['venue']) ?>, <?= e($ev['city']) ?></div>
      <div class="row between" style="margin-top:.5rem"><span class="small" style="color:var(--primary);font-weight:700"><span id="rc<?= $ev['id'] ?>"><?= $ev['n'] ?></span> going</span><button class="btn btn-sm <?= $ev['going'] ? 'btn-primary' : 'btn-glass' ?>" data-rsvp="<?= $ev['id'] ?>"><?= $ev['going'] ? 'Going' : 'RSVP' ?></button></div></div><?php endforeach; ?></div>
    <div class="rowitem"><?= icon('music_note') ?><div class="small"><b>Musical harmony</b><div class="muted" style="font-size:11px">Add Taarab or Jazz to your interests</div></div></div>
    <div class="serif" style="text-align:center;font-style:italic;font-size:18px;margin-top:.8rem;color:var(--primary)">“Depth is the true luxury.”</div></div>
</aside></div></div>

<!-- Add Story Modal -->
<div class="modal" id="storyModal">
  <form class="card pad-lg" data-ajax="story" enctype="multipart/form-data" style="width:min(440px,100%)">
    <h2 class="h-sm"><?= icon('auto_awesome', true) ?> Share a daily aura</h2>
    <p class="muted small" style="margin:.3rem 0 1rem">Auras disappear after 24 hours.</p>
    <div class="field"><label class="f">Caption or thought</label><input class="input" name="caption" maxlength="80" required placeholder="e.g. Sunset in Old Town"></div>
    <div class="field"><label class="f">Photo (optional)</label><input class="input" type="file" name="photo" accept="image/*"></div>
    <div class="row" style="margin-top:1rem"><button type="button" class="btn btn-glass" data-close>Cancel</button><button class="btn btn-primary grow"><?= icon('send') ?> Share aura</button></div>
  </form>
</div>

<!-- Social Media Story Viewer Modal -->
<div class="modal story-viewer-modal" id="storyViewerModal" role="dialog" aria-modal="true" style="padding:0;background:rgba(10,5,8,.92)">
  <div class="story-stage" style="position:relative;width:min(460px,100vw);height:min(780px,94vh);margin:auto;display:flex;flex-direction:column;background:#150a10;border-radius:var(--r-lg);overflow:hidden;box-shadow:0 25px 70px rgba(0,0,0,.85)">
    <!-- Story Segment Progress Bars -->
    <div class="story-bars" id="storyBars" style="display:flex;gap:4px;padding:12px 14px;position:absolute;top:0;left:0;right:0;z-index:20"></div>

    <!-- Story Header -->
    <div class="story-head" style="display:flex;align-items:center;justify-content:space-between;padding:24px 14px 10px;position:absolute;top:0;left:0;right:0;z-index:20;background:linear-gradient(180deg,rgba(0,0,0,.85) 0%,rgba(0,0,0,0) 100%)">
      <div class="row" style="gap:.6rem;align-items:center">
        <img id="storyUserPhoto" class="av" style="width:38px;height:38px;border:2px solid #fff;object-fit:cover" src="" alt="">
        <div>
          <b id="storyUserName" style="color:#fff;font-size:14px;display:block"></b>
          <small id="storyMeta" style="color:rgba(255,255,255,.75);font-size:11px"></small>
        </div>
      </div>
      <button class="icon-btn" id="storyCloseBtn" style="color:#fff;background:rgba(255,255,255,.2);width:34px;height:34px" aria-label="Close story"><?= icon('close') ?></button>
    </div>

    <!-- Story Visual Container -->
    <div class="story-content" id="storyContent" style="flex:1;position:relative;display:flex;align-items:center;justify-content:center;overflow:hidden">
      <img id="storyImage" src="" alt="" style="width:100%;height:100%;object-fit:cover;display:none">
      <div id="storyTextFallback" style="padding:2.5rem;text-align:center;color:#fff;font-size:24px;line-height:1.4" class="serif"></div>

      <!-- Navigation Hotspots / Buttons -->
      <button class="story-nav-btn prev" id="storyPrevBtn" style="position:absolute;left:10px;top:50%;transform:translateY(-50%);width:42px;height:42px;border-radius:50%;background:rgba(0,0,0,.45);color:#fff;border:0;display:grid;place-items:center;cursor:pointer;z-index:15"><?= icon('chevron_left') ?></button>
      <button class="story-nav-btn next" id="storyNextBtn" style="position:absolute;right:10px;top:50%;transform:translateY(-50%);width:42px;height:42px;border-radius:50%;background:rgba(0,0,0,.45);color:#fff;border:0;display:grid;place-items:center;cursor:pointer;z-index:15"><?= icon('chevron_right') ?></button>
    </div>

    <!-- Story Caption & Quick Spark -->
    <div class="story-foot" style="position:absolute;bottom:0;left:0;right:0;z-index:20;padding:2rem 1.2rem 1.2rem;background:linear-gradient(0deg,rgba(0,0,0,.9) 0%,rgba(0,0,0,0) 100%)">
      <p id="storyCaption" style="color:#fff;font-size:15px;margin:0 0 1rem;font-weight:500;text-shadow:0 2px 4px rgba(0,0,0,.7)"></p>
      <div class="row" style="gap:.5rem;justify-content:center">
        <button class="btn btn-sm btn-glass story-react" data-reaction="heart" style="color:#fff;border-color:rgba(255,255,255,.3)"><?= icon('favorite', true) ?> Send Spark</button>
        <button class="btn btn-sm btn-glass story-react" data-reaction="rose" style="color:#fff;border-color:rgba(255,255,255,.3)"><?= icon('local_florist', true) ?> Rose</button>
        <button class="btn btn-sm btn-glass story-react" data-reaction="fire" style="color:#fff;border-color:rgba(255,255,255,.3)"><?= icon('local_fire_department', true) ?> Fire</button>
      </div>
    </div>
  </div>
</div>

<!-- Social Media Post Large View / Lightbox Modal -->
<div class="modal post-lightbox-modal" id="postLightboxModal" role="dialog" aria-modal="true" style="padding:0;background:rgba(10,5,8,.94)">
  <div class="lightbox-stage" style="position:relative;width:min(1150px,96vw);height:min(860px,92vh);margin:auto;display:flex;flex-direction:row;align-items:stretch;background:var(--card);border-radius:var(--r-lg);overflow:hidden;box-shadow:0 30px 80px rgba(0,0,0,.9)">
    <!-- Large Media View (Left) -->
    <div class="lightbox-media-box" id="lightboxMediaBox" style="flex:1.6;height:100%;max-height:100%;min-width:320px;position:relative;display:flex;align-items:center;justify-content:center;background:#090407;overflow:hidden">
      <img id="lightboxImg" src="" alt="" style="width:100%!important;height:100%!important;max-width:100%!important;max-height:100%!important;object-fit:contain!important;display:none;position:relative;z-index:2">
      <video id="lightboxVid" controls autoplay playsinline style="width:100%!important;height:100%!important;max-width:100%!important;max-height:100%!important;object-fit:contain!important;display:none;position:relative;z-index:2"></video>
      <button class="icon-btn hide-d" id="lightboxMobileClose" style="position:absolute;top:12px;left:12px;background:rgba(0,0,0,.6);color:#fff;z-index:10"><?= icon('close') ?></button>
    </div>

    <!-- Post Side Details & Live Comments (Right) -->
    <div class="lightbox-side" style="flex:1;min-width:320px;max-width:420px;height:100%;max-height:100%;display:flex;flex-direction:column;background:var(--card);border-left:1px solid rgba(255,133,162,.15);overflow:hidden">
      <!-- Author Header -->
      <div class="row between" style="padding:1rem 1.2rem;border-bottom:1px solid rgba(255,133,162,.15);align-items:center">
        <a id="lightboxAuthorLink" class="row feed-author-link" href="#" data-profile="" style="text-decoration:none;color:inherit;gap:.65rem;align-items:center;cursor:pointer" title="View profile preview">
          <img id="lightboxAuthorPhoto" class="av" style="width:42px;height:42px;object-fit:cover" src="" alt="">
          <div>
            <b id="lightboxAuthorName" style="font-size:15px;display:block"></b>
            <small id="lightboxAuthorCity" class="muted small"></small>
          </div>
        </a>
        <button class="icon-btn" id="lightboxCloseBtn" aria-label="Close"><?= icon('close') ?></button>
      </div>

      <!-- Caption -->
      <div style="padding:1rem 1.2rem;border-bottom:1px solid rgba(255,133,162,.15);font-size:14.5px;line-height:1.55" id="lightboxCaption"></div>

      <!-- Live Comments Scroll -->
      <div class="lightbox-comments" id="lightboxComments" style="flex:1;overflow-y:auto;padding:.6rem 0"></div>

      <!-- Live Interactive Bar in Modal -->
      <div class="react-bar" id="lightboxReactBar" style="padding:.6rem 1.2rem;border-top:1px solid rgba(255,133,162,.15)"></div>

      <!-- Add Comment Form in Modal -->
      <form class="cform" id="lightboxCform">
        <input type="hidden" name="post" id="lightboxPostId">
        <input name="body" maxlength="400" required placeholder="Write a spark comment…" autocomplete="off">
        <button class="btn btn-blush btn-sm"><?= icon('send') ?> Post</button>
      </form>
    </div>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php';
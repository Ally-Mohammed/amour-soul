<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/cards.php';
$me = require_login(); $page = 'discover'; $title = 'Discover';
$f = parse_filters($_GET); $mode = ($_GET['mode'] ?? 'deck') === 'grid' ? 'grid' : 'deck';
$r = deck_candidates($me, $f, 8);
$scripts = ['deck.js'];
$intentIcons = ['marriage' => 'diamond', 'serious' => 'favorite', 'casual' => 'local_cafe', 'friendship' => 'diversity_3', 'new_in_town' => 'explore'];
require __DIR__ . '/includes/header.php'; ?>
<div class="disc" id="deckApp" data-total="<?= $r['total'] ?>" data-initial="<?= count($r['items']) ?>" data-f="<?= e(json_encode($f)) ?>" data-vip="<?= $me['is_vip'] ? 1 : 0 ?>">

  <aside class="disc-filters" id="discFilters" aria-label="Filters">
    <div class="df-head"><h2 class="serif">Filters</h2><button type="button" class="btn-link" id="fReset">Reset all</button><button type="button" class="icon-btn hide-d" id="filtersClose" aria-label="Close filters"><?= icon('close') ?></button></div>
    <div class="df-body">
      <div class="df-sec"><div class="df-t">I am looking for</div>
        <div class="seg-pills"><button type="button" data-seek="">Everyone</button><button type="button" data-seek="woman">Women</button><button type="button" data-seek="man">Men</button></div></div>
      <div class="df-sec"><div class="df-t">Relationship goal</div>
        <div class="df-list"><button type="button" data-intent=""><?= icon('all_inclusive') ?><span>Any goal</span></button>
          <?php foreach (INTENTS as $k => $l): ?><button type="button" data-intent="<?= $k ?>"><?= icon($intentIcons[$k]) ?><span><?= e($l) ?></span></button><?php endforeach; ?></div></div>
      <div class="df-sec"><div class="df-t">Location</div>
        <select class="input" id="fCity" aria-label="City"><option value="">All of Kenya</option><?php foreach (CITIES as $c): ?><option><?= $c ?></option><?php endforeach; ?></select></div>
      <div class="df-sec"><div class="df-t">Age <b id="ageLbl" class="age-lbl">18 to 60</b></div>
        <div class="age-sliders"><label><span>From</span><input type="range" id="fMin" min="18" max="80" value="<?= $f['amin'] ?>" aria-label="Minimum age"></label><label><span>To</span><input type="range" id="fMax" min="18" max="80" value="<?= $f['amax'] ?>" aria-label="Maximum age"></label></div></div>
      <div class="df-sec"><div class="df-t">Show only</div>
        <label class="switch"><span><?= icon('verified') ?> Verified profiles</span><input type="checkbox" id="fVer"><i></i></label>
        <label class="switch"><span><?= icon('circle', true) ?> Online now</span><input type="checkbox" id="fOn"><i></i></label></div>
      <div class="df-sec"><div class="df-t">Interests</div>
        <div class="df-tags"><?php foreach (array_slice(INTERESTS, 0, 12) as $t): ?><button type="button" class="chip chip-btn" data-tag="<?= e($t) ?>"><?= e($t) ?></button><?php endforeach; ?></div></div>
    </div>
  </aside>
  <div class="filters-back" id="filtersBack"></div>

  <section class="disc-main">
    <div class="disc-top">
      <div><h1 class="serif">Discover</h1><p class="muted" id="resultCount"><b id="deckLeft"><?= $r['total'] ?></b> people match your preferences</p></div>
      <div class="disc-tools">
        <button type="button" class="btn btn-glass btn-sm filters-toggle" id="filtersToggle" aria-controls="discFilters"><?= icon('tune') ?> Filters <span class="badge" id="fCount" hidden>0</span></button>
        <div class="seg-icons"><button type="button" data-mode="deck" class="<?= $mode === 'deck' ? 'on' : '' ?>" aria-label="Swipe view" title="Swipe view"><?= icon('style') ?></button><button type="button" data-mode="grid" class="<?= $mode === 'grid' ? 'on' : '' ?>" aria-label="Grid view" title="Grid view"><?= icon('grid_view') ?></button></div>
        <button type="button" class="icon-btn" id="rewindBtn" title="Rewind last swipe (VIP)" aria-label="Rewind last swipe"><?= icon('undo') ?></button>
      </div>
    </div>
    <div class="active-filters" id="activeFilters" aria-live="polite"></div>

    <div class="stage-wrap">
      <div class="<?= $mode === 'deck' ? 'deck' : 'grid-cards' ?>" id="deck" aria-live="polite" <?= $r['items'] ? '' : 'style="display:none"' ?>><?php foreach ($r['items'] as [$u, $c]) echo dcard($u, $me, $c); ?></div>
      <div class="coach" id="coach" hidden><span class="coach-ic"><?= icon('swipe', true) ?></span><div><b>How to swipe</b><p>Drag a card right to like, left to pass, or up for a super spark. Tap the info icon to see a full profile.</p></div><button type="button" class="btn btn-primary btn-sm" id="coachOk">Got it</button></div>
      <div class="empty-state" id="deckEmpty" <?= $r['items'] ? 'hidden' : '' ?>><span class="ic"><?= icon('travel_explore', true) ?></span><h2>No one matches these filters</h2><p class="muted">Try widening your age range or choosing a different city. New members join every day.</p><div class="row" style="justify-content:center;flex-wrap:wrap"><button class="btn btn-glass" type="button" id="emptyReset">Reset filters</button><a class="btn btn-primary" href="<?= url('matches.php') ?>">See my matches</a></div></div>
      <div class="deck-skel" id="deckSkel" hidden><div class="skel"></div></div>
      <div class="deck-actions" id="deckActions" <?= $mode === 'deck' && $r['items'] ? '' : 'hidden' ?>>
        <button type="button" class="act" data-top="pass"><span class="orb"><?= icon('close') ?></span><small>Pass</small></button>
        <button type="button" class="act" data-top="super"><span class="orb gold"><?= icon('star', true) ?></span><small>Super spark</small></button>
        <button type="button" class="act" data-top="like"><span class="orb big"><?= icon('favorite', true) ?></span><small>Like</small></button>
      </div>
      <p class="muted small deck-hint hide-s" id="deckHint">Tip: use the arrow keys. Left to pass, up for a super spark, right to like.</p>
    </div>
  </section>
</div>
<?php require __DIR__ . '/includes/footer.php';

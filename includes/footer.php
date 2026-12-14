<?php require_once __DIR__ . '/cards.php'; $user = $user ?? me(); $shell = $shell ?? false; ?>
<?php if ($shell): ?>
    </main>
    <footer class="app-foot"><span>&copy; <?= date('Y') ?> Amour &amp; Soul</span><span><a href="<?= url('privacy.php') ?>">Privacy</a><a href="<?= url('terms.php') ?>">Terms</a><a href="<?= url('safety.php') ?>">Safety</a><a href="<?= url('contact.php') ?>">Contact</a></span></footer>
  </div>
</div>
<div class="drawer-back" id="drawerBack"></div>
<aside class="drawer" id="drawer" aria-label="Member profile" aria-hidden="true"><div class="drawer-bar"><button class="icon-btn" data-drawer-close aria-label="Close profile"><?= icon('close') ?></button><b>Profile Preview</b></div><div class="drawer-body" id="drawerBody"></div></aside>
<nav class="tabbar hide-d" aria-label="Quick navigation">
  <a href="<?= url('dashboard.php') ?>" class="<?= $page === 'dashboard' ? 'on' : '' ?>"><?= icon('space_dashboard') ?>Home</a>
  <a href="<?= url('discover.php') ?>" class="<?= $page === 'discover' ? 'on' : '' ?>"><?= icon('explore') ?>Discover</a>
  <a href="<?= url('matches.php') ?>" class="<?= $page === 'matches' ? 'on' : '' ?>"><?= icon('favorite') ?>Matches<?php if (!empty($nl)): ?><span class="badge"><?= $nl ?></span><?php endif; ?></a>
  <a href="<?= url('messages.php') ?>" class="<?= $page === 'messages' ? 'on' : '' ?>"><?= icon('chat_bubble') ?>Chats<?php if (!empty($nm)): ?><span class="badge"><?= $nm ?></span><?php endif; ?></a>
  <button data-side-toggle aria-label="More"><?= icon('apps') ?>More</button>
</nav>
<?php else: ?>
</main>
<footer><div class="wrap">
  <div class="cols">
    <div class="footer-brand">
      <a class="logo" href="<?= url('index.php') ?>"><img class="logo-mark" src="<?= url('assets/img/logo.svg') ?>" alt="" width="30" height="30"><span>Amour <em class="amp">&amp;</em> Soul</span></a>
      <p class="muted small">Honest dating, verified profiles, and real conversations across Kenya.</p>
    </div>
    <div><h4>Explore</h4><ul><li><a href="<?= url('index.php#how') ?>">How it works</a></li><li><a href="<?= url('index.php#vip') ?>">VIP plans</a></li><li><a href="<?= url('register.php') ?>">Join free</a></li><li><a href="<?= url('login.php') ?>">Log in</a></li></ul></div>
    <div><h4>Safety</h4><ul><li><a href="<?= url('safety.php') ?>">Guidelines</a></li><li><a href="<?= url('wellbeing.php') ?>">Well-being</a></li><li><a href="<?= url('privacy.php') ?>">Privacy</a></li><li><a href="<?= url('consent.php') ?>">Consent</a></li></ul></div>
    <div><h4>Company</h4><ul><li><a href="<?= url('about.php') ?>">About us</a></li><li><a href="<?= url('contact.php') ?>">Contact</a></li><li><a href="<?= url('terms.php') ?>">Terms</a></li><li><a href="<?= url('conduct.php') ?>">Conduct</a></li></ul></div>
  </div>
  <div class="bot">
    <span>&copy; <?= date('Y') ?> Amour &amp; Soul &middot; Made in Kenya</span>
  </div>
</div></footer>
<?php endif; ?>
<div class="modal" id="matchModal"><div class="card matchfx"><div class="eyebrow">It's a match</div><h2 class="serif">You two sparked.</h2><p class="muted" id="matchTxt" style="margin:.6rem 0 1.4rem"></p><div class="row" style="justify-content:center"><a class="btn btn-primary" id="matchGo" href="#"><?= icon('chat_bubble') ?> Say hello</a><button class="btn btn-glass" data-close>Keep browsing</button></div></div></div>
<?php if ($user): ?>
<div class="modal pal" id="searchModal" role="dialog" aria-modal="true" aria-label="Search members">
  <div class="pal-card">
    <div class="pal-in"><?= icon('search') ?><input id="searchIn" type="text" placeholder="Search members, cities or interests" autocomplete="off" aria-label="Search members"><button type="button" id="searchClear" hidden aria-label="Clear search"><?= icon('close') ?></button><kbd class="kbd">Esc</kbd></div>
    <div class="pal-body" id="searchRes"></div>
    <div class="pal-foot"><span><kbd class="kbd"><?= icon('arrow_upward') ?></kbd><kbd class="kbd"><?= icon('arrow_downward') ?></kbd> navigate</span><span><kbd class="kbd">Enter</kbd> open</span><span><kbd class="kbd">Esc</kbd> close</span></div>
    <template id="palDefault">
      <div class="pal-sec">Browse by city</div><div class="pal-chips"><?php foreach (['Mombasa', 'Nairobi', 'Kisumu', 'Nyeri', 'Nakuru'] as $c): ?><a class="pal-item chip" href="<?= url('discover.php?city=' . $c) ?>"><?= icon('location_on') ?><?= $c ?></a><?php endforeach; ?></div>
      <div class="pal-sec">Browse by intention</div><div class="pal-chips"><?php foreach (INTENTS as $k => $l): ?><a class="pal-item chip" href="<?= url('discover.php?intent=' . $k) ?>"><?= e($l) ?></a><?php endforeach; ?></div>
      <div class="pal-sec">Browse by interest</div><div class="pal-chips"><?php foreach (array_slice(INTERESTS, 0, 8) as $t): ?><a class="pal-item chip" href="<?= url('discover.php?tag=' . urlencode($t)) ?>"><?= e($t) ?></a><?php endforeach; ?></div>
    </template>
  </div>
</div>
<?php endif; ?>
<div class="modal photo-studio-modal" id="photoStudioModal" role="dialog" aria-modal="true" style="padding:10px;background:rgba(12,6,10,.88);z-index:9999">
  <div class="ps-card" style="width:min(940px,98vw);max-height:94vh;background:var(--card);border-radius:var(--r-lg);box-shadow:var(--sh3);overflow:hidden;display:flex;flex-direction:column;border:1px solid rgba(255,133,162,.25);animation:rise .25s ease">
    <!-- Header -->
    <div class="row between" style="padding:.9rem 1.4rem;border-bottom:1px solid rgba(255,133,162,.15);align-items:center">
      <div class="row" style="gap:.6rem;align-items:center">
        <span class="orb" style="width:36px;height:36px;background:var(--tint2);color:var(--primary)"><?= icon('auto_fix_high') ?></span>
        <div><b>Photo Studio &amp; Editor</b><small class="muted" style="display:block;font-size:11.5px">Crop, filter, makeup, rotate and perfect your photo before uploading</small></div>
      </div>
      <button class="icon-btn" id="psCloseBtn" aria-label="Close"><?= icon('close') ?></button>
    </div>

    <!-- Main Workspace -->
    <div class="ps-body" style="display:flex;flex:1;min-height:0;overflow:hidden;flex-wrap:wrap">
      <!-- Canvas Stage -->
      <div class="ps-canvas-box" style="flex:1.3;min-width:300px;background:#11090d;display:flex;flex-direction:column;align-items:center;justify-content:center;padding:1.2rem;position:relative;user-select:none;overflow:hidden">
        <div style="position:relative;max-width:100%;max-height:100%;display:flex;align-items:center;justify-content:center">
          <canvas id="psCanvas" style="max-width:100%;max-height:50vh;border-radius:8px;box-shadow:0 10px 30px rgba(0,0,0,.6);cursor:grab"></canvas>
          <div id="psCropOverlay" style="position:absolute;pointer-events:none;inset:0;border:2px dashed rgba(255,255,255,.65);border-radius:50%"></div>
        </div>
        <div class="row" style="margin-top:.8rem;gap:.8rem;align-items:center;color:#fff;font-size:12px;background:rgba(0,0,0,.6);padding:.4rem 1rem;border-radius:99px">
          <?= icon('zoom_out') ?>
          <input type="range" id="psZoom" min="0.5" max="3" step="0.05" value="1" style="width:120px" aria-label="Zoom">
          <?= icon('zoom_in') ?>
          <button type="button" class="btn-link" id="psCenterBtn" style="color:#ffd59a;font-size:11.5px;margin-left:.4rem;font-weight:700">Center</button>
        </div>
      </div>

      <!-- Tools Sidebar -->
      <div class="ps-tools" style="flex:1;min-width:300px;display:flex;flex-direction:column;background:var(--card);border-left:1px solid rgba(255,133,162,.15);overflow-y:auto;max-height:58vh">
        <!-- Tabs Navigation -->
        <div class="ps-tabs" style="display:flex;border-bottom:1px solid rgba(255,133,162,.15);background:var(--tint)">
          <button class="ps-tab on" data-pst="crop" style="flex:1;padding:.75rem .4rem;font-size:12.5px;font-weight:700;display:flex;align-items:center;justify-content:center;gap:.3rem"><?= icon('crop') ?> Transform</button>
          <button class="ps-tab" data-pst="filters" style="flex:1;padding:.75rem .4rem;font-size:12.5px;font-weight:700;display:flex;align-items:center;justify-content:center;gap:.3rem"><?= icon('palette') ?> Filters</button>
          <button class="ps-tab" data-pst="beauty" style="flex:1;padding:.75rem .4rem;font-size:12.5px;font-weight:700;display:flex;align-items:center;justify-content:center;gap:.3rem"><?= icon('face_retouching_natural') ?> Makeup</button>
        </div>

        <div class="ps-tab-panes" style="padding:1.2rem">
          <!-- Crop & Transform Pane -->
          <div class="ps-pane on" id="psPaneCrop">
            <label class="f" style="font-size:12px">Crop Shape &amp; Aspect Ratio</label>
            <div class="row" style="gap:.5rem;margin-bottom:1rem">
              <button type="button" class="btn btn-sm btn-glass ps-ratio on" data-ratio="1:1"><?= icon('crop_square') ?> 1:1 Circle</button>
              <button type="button" class="btn btn-sm btn-glass ps-ratio" data-ratio="4:5"><?= icon('crop_portrait') ?> 4:5 Portrait</button>
              <button type="button" class="btn btn-sm btn-glass ps-ratio" data-ratio="free"><?= icon('crop_free') ?> Free</button>
            </div>

            <label class="f" style="font-size:12px">Rotate &amp; Flip</label>
            <div class="row" style="gap:.5rem;margin-bottom:1rem;flex-wrap:wrap">
              <button type="button" class="btn btn-sm btn-glass" id="psRotCCW"><?= icon('rotate_left') ?> 90Ã‚Â° Left</button>
              <button type="button" class="btn btn-sm btn-glass" id="psRotCW"><?= icon('rotate_right') ?> 90Ã‚Â° Right</button>
              <button type="button" class="btn btn-sm btn-glass" id="psFlipH"><?= icon('flip') ?> Flip H</button>
              <button type="button" class="btn btn-sm btn-glass" id="psFlipV"><?= icon('flip') ?> Flip V</button>
            </div>

            <div class="field" style="margin-bottom:.8rem">
              <div class="row between" style="font-size:12px"><span class="f">Fine Angle Tilt</span><span id="psAngleVal">0Ã‚Â°</span></div>
              <input type="range" class="input" id="psAngle" min="-45" max="45" value="0" style="padding:0">
            </div>
          </div>

          <!-- Filters Pane -->
          <div class="ps-pane" id="psPaneFilters" style="display:none">
            <label class="f" style="font-size:12px">Preset Color Vibes</label>
            <div class="ps-filter-grid" style="display:grid;grid-template-columns:repeat(3,1fr);gap:.6rem">
              <button type="button" class="ps-preset-btn on" data-preset="original"><span>Natural</span></button>
              <button type="button" class="ps-preset-btn" data-preset="warmth"><span>Warm Sun</span></button>
              <button type="button" class="ps-preset-btn" data-preset="rose"><span>Rose Petal</span></button>
              <button type="button" class="ps-preset-btn" data-preset="vintage"><span>Vintage 90s</span></button>
              <button type="button" class="ps-preset-btn" data-preset="noir"><span>Noir Mono</span></button>
              <button type="button" class="ps-preset-btn" data-preset="sunset"><span>Golden Hour</span></button>
              <button type="button" class="ps-preset-btn" data-preset="dream"><span>Soft Dream</span></button>
              <button type="button" class="ps-preset-btn" data-preset="cinema"><span>Cinematic</span></button>
              <button type="button" class="ps-preset-btn" data-preset="vivid"><span>Vivid Pop</span></button>
            </div>
          </div>

          <!-- Beauty & Makeup Pane -->
          <div class="ps-pane" id="psPaneBeauty" style="display:none">
            <div class="field" style="margin-bottom:.8rem">
              <div class="row between" style="font-size:12px"><span class="f"><?= icon('face') ?> Soft Skin Glow</span><span id="psSkinVal">0%</span></div>
              <input type="range" class="input" id="psSkin" min="0" max="100" value="0" style="padding:0">
            </div>
            <div class="field" style="margin-bottom:.8rem">
              <div class="row between" style="font-size:12px"><span class="f"><?= icon('favorite') ?> Rosy Cheeks / Blush</span><span id="psBlushVal">0%</span></div>
              <input type="range" class="input" id="psBlush" min="0" max="100" value="0" style="padding:0">
            </div>
            <div class="field" style="margin-bottom:.8rem">
              <div class="row between" style="font-size:12px"><span class="f"><?= icon('light_mode') ?> Brightness</span><span id="psBrightVal">0%</span></div>
              <input type="range" class="input" id="psBright" min="-50" max="50" value="0" style="padding:0">
            </div>
            <div class="field" style="margin-bottom:.8rem">
              <div class="row between" style="font-size:12px"><span class="f"><?= icon('contrast') ?> Contrast</span><span id="psContrastVal">0%</span></div>
              <input type="range" class="input" id="psContrast" min="-50" max="50" value="0" style="padding:0">
            </div>
            <div class="field" style="margin-bottom:.8rem">
              <div class="row between" style="font-size:12px"><span class="f"><?= icon('invert_colors') ?> Saturation</span><span id="psSatVal">0%</span></div>
              <input type="range" class="input" id="psSat" min="-50" max="50" value="0" style="padding:0">
            </div>
            <div class="field" style="margin-bottom:.8rem">
              <div class="row between" style="font-size:12px"><span class="f"><?= icon('lens') ?> Vignette Focus</span><span id="psVignetteVal">0%</span></div>
              <input type="range" class="input" id="psVignette" min="0" max="100" value="0" style="padding:0">
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Action Footer -->
    <div class="row between" style="padding:.9rem 1.4rem;border-top:1px solid rgba(255,133,162,.15);background:var(--tint);flex-wrap:wrap;gap:.6rem">
      <div class="row" style="gap:.5rem;flex-wrap:wrap">
        <button type="button" class="btn btn-glass btn-sm" id="psResetAllBtn"><?= icon('restart_alt') ?> Reset</button>
        <button type="button" class="btn btn-glass btn-sm" id="psChangePhotoBtn"><?= icon('add_photo_alternate') ?> Change photo</button>
      </div>
      <div class="row" style="gap:.6rem">
        <button type="button" class="btn btn-glass btn-sm" id="psCancelBtn">Cancel</button>
        <button type="button" class="btn btn-primary btn-sm" id="psApplyBtn"><?= icon('check') ?> <b>Apply &amp; Set Photo</b></button>
      </div>
    </div>
  </div>
</div>
<!-- ===== Voice Studio Modal ===== -->
<div class="modal" id="voiceStudioModal" role="dialog" aria-modal="true" aria-label="Voice Intro Studio" style="display:none;position:fixed;inset:0;z-index:9999;background:rgba(10,0,20,.72);backdrop-filter:blur(6px);-webkit-backdrop-filter:blur(6px);overflow-y:auto;padding:1rem">
  <div class="vs-card">
    <!-- Header -->
    <div class="vs-head">
      <div class="row" style="gap:.5rem;align-items:center"><?= icon('mic') ?><b>Voice Intro Studio</b></div>
      <button type="button" class="icon-btn" id="vsCloseBtn" aria-label="Close"><?= icon('close') ?></button>
    </div>

    <!-- Tab bar -->
    <div class="vs-tabs" role="tablist">
      <button class="vs-tab on" data-vstab="record" role="tab" aria-selected="true"><?= icon('fiber_manual_record') ?> Record</button>
      <button class="vs-tab" data-vstab="playback" role="tab" aria-selected="false"><?= icon('play_circle') ?> Listen</button>
      <button class="vs-tab" data-vstab="effects" role="tab" aria-selected="false"><?= icon('tune') ?> Effects</button>
    </div>

    <!-- === RECORD PANE === -->
    <div class="vs-pane" id="vsPaneRecord">
      <div class="vs-info" id="vsRecordHint">Tap <strong>Record</strong> and speak for up to 30 seconds. Tell people who you are!</div>
      <canvas class="vs-waveform" id="vsWaveform" width="600" height="80"></canvas>
      <div class="vs-timer" id="vsTimer">0:00 / 0:30</div>
      <div style="display:flex;justify-content:center;margin-top:1rem">
        <button type="button" class="vs-rec-btn" id="vsRecordBtn">
          <span class="vs-rec-icon"><?= icon('mic') ?></span>
          <span class="vs-rec-icon vs-rec-icon-stop" style="display:none"><?= icon('stop') ?></span>
          <span id="vsRecordLabel">Record</span>
        </button>
      </div>
      <div class="vs-status" id="vsRecStatus"></div>
    </div>

    <!-- === PLAYBACK PANE === -->
    <div class="vs-pane" id="vsPanePlayback" style="display:none">
      <div class="vs-player">
        <div class="vs-waveform-mini" id="vsPlaybackBar">
          <div class="vs-pb-fill" id="vsPlayFill"></div>
          <div class="vs-pb-thumb" id="vsPlayThumb"></div>
        </div>
        <div class="row between" style="font-size:12px;margin-top:.4rem;color:var(--text-2)">
          <span id="vsCurrentTime">0:00</span><span id="vsDuration">0:00</span>
        </div>
        <div style="display:flex;justify-content:center;gap:1.4rem;margin-top:1.1rem;align-items:center">
          <button type="button" class="vs-ctrl-btn" id="vsSeekBackBtn" title="Rewind 5s"><?= icon('replay_5') ?></button>
          <button type="button" class="vs-play-btn" id="vsPlayBtn" aria-label="Play"><span class="vs-ic-play"><?= icon('play_arrow') ?></span><span class="vs-ic-pause" style="display:none"><?= icon('pause') ?></span></button>
          <button type="button" class="vs-ctrl-btn" id="vsSeekFwdBtn" title="Forward 5s"><?= icon('forward_5') ?></button>
        </div>
      </div>
      <div class="vs-status" id="vsPlayStatus">Listen back &mdash; go to Effects to add warmth, echo or reverb.</div>
    </div>

    <!-- === EFFECTS PANE === -->
    <div class="vs-pane" id="vsPaneEffects" style="display:none">
      <div class="vs-effects-grid">

        <!-- Speed -->
        <div class="vs-effect-group">
          <div class="row between" style="font-size:13px"><span><?= icon('speed') ?> Speed</span><span id="vsSpeedVal">1.0&times;</span></div>
          <input type="range" class="input" id="vsSpeed" min="50" max="200" value="100" step="5" style="padding:0">
          <div class="row between" style="font-size:11px;color:var(--text-2)"><span>0.5&times;</span><span>Normal</span><span>2.0&times;</span></div>
        </div>

        <!-- Pitch -->
        <div class="vs-effect-group">
          <div class="row between" style="font-size:13px"><span><?= icon('graphic_eq') ?> Pitch</span><span id="vsPitchVal">0 st</span></div>
          <input type="range" class="input" id="vsPitch" min="-600" max="600" value="0" step="50" style="padding:0">
          <div class="row between" style="font-size:11px;color:var(--text-2)"><span>&minus;6 st</span><span>Normal</span><span>+6 st</span></div>
        </div>

        <!-- Vocal presets -->
        <div class="vs-effect-group">
          <div style="font-size:13px;margin-bottom:.5rem"><?= icon('auto_fix_high') ?> Vocal Preset</div>
          <div class="vs-preset-row">
            <button type="button" class="vs-preset on" data-preset="natural">Natural</button>
            <button type="button" class="vs-preset" data-preset="warm">Warm</button>
            <button type="button" class="vs-preset" data-preset="echo">Echo</button>
            <button type="button" class="vs-preset" data-preset="studio">Studio</button>
            <button type="button" class="vs-preset" data-preset="phone">Phone</button>
          </div>
        </div>

        <!-- Individual toggles -->
        <div class="vs-effect-group">
          <div class="vs-toggle-row">
            <label class="vs-toggle-label">
              <span><?= icon('whatshot') ?> Warmth</span>
              <div class="vs-switch"><input type="checkbox" id="vsWarmth"><span class="vs-sw-track"></span></div>
            </label>
            <label class="vs-toggle-label">
              <span><?= icon('blur_on') ?> Echo</span>
              <div class="vs-switch"><input type="checkbox" id="vsEcho"><span class="vs-sw-track"></span></div>
            </label>
            <label class="vs-toggle-label">
              <span><?= icon('waves') ?> Reverb</span>
              <div class="vs-switch"><input type="checkbox" id="vsReverb"><span class="vs-sw-track"></span></div>
            </label>
          </div>
        </div>
      </div>
      <div class="vs-status" id="vsEffectStatus">Effects apply on playback. Speed/pitch affect the saved file.</div>
    </div>

    <!-- Footer actions -->
    <div class="vs-foot">
      <button type="button" class="btn btn-glass btn-sm" id="vsReRecordBtn"><?= icon('replay') ?> Re-record</button>
      <div style="display:flex;gap:.6rem">
        <button type="button" class="btn btn-glass btn-sm" id="vsCancelBtn">Cancel</button>
        <button type="button" class="btn btn-primary btn-sm" id="vsSaveBtn" disabled><?= icon('check') ?> <b>Save intro</b></button>
      </div>
    </div>
  </div>
</div>
<!-- ===== /Voice Studio Modal ===== -->

<script src="<?= url('assets/js/app.js') ?>?v=35"></script>
<script src="<?= url('assets/js/modern.js') ?>?v=35"></script>
<script src="<?= url('assets/js/photo-studio.js') ?>?v=35"></script>
<?php foreach (($scripts ?? []) as $_js): ?><script src="<?= url('assets/js/' . $_js) ?>?v=35"></script><?php endforeach; ?>
</body></html>





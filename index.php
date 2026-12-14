<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/cards.php';
$user = me(); if ($user && !isset($_GET['home'])) redirect('dashboard.php');
$page = 'home';
$feat = q('SELECT * FROM users WHERE role="member" ORDER BY verified DESC, (photo IS NOT NULL) DESC, last_active DESC LIMIT 10')->fetchAll();
$cityRows = q('SELECT city, COUNT(*) n FROM users WHERE role="member" GROUP BY city ORDER BY n DESC')->fetchAll(PDO::FETCH_KEY_PAIR);
$topCities = [];
foreach ($cityRows as $c => $n) {
  if (count($topCities) < 6) $topCities[$c] = (int)$n;
}
foreach (['Mombasa', 'Nairobi', 'Kisumu', 'Nakuru', 'Eldoret', 'Nyeri'] as $c) {
  if (count($topCities) < 6 && !isset($topCities[$c])) $topCities[$c] = (int)($cityRows[$c] ?? 0);
}
$moreCities = array_values(array_diff(CITIES, array_keys($topCities)));
$cityArt = ['1-coast', '4-skyline', '5-hills', '2-oldtown'];
$cityPhotos = [
  'Mombasa' => 'https://images.unsplash.com/photo-1507525428034-b723cf961d3e?auto=format&fit=crop&w=800&q=80',
  'Nairobi' => 'https://images.unsplash.com/photo-1519501025264-65ba15a82390?auto=format&fit=crop&w=800&q=80',
  'Kisumu'  => 'https://images.unsplash.com/photo-1494548162494-384bba4ab999?auto=format&fit=crop&w=800&q=80',
  'Nyeri'   => 'https://images.unsplash.com/photo-1506744038136-46273834b3fb?auto=format&fit=crop&w=800&q=80',
  'Nakuru'  => 'https://images.unsplash.com/photo-1516426122078-c23e76319801?auto=format&fit=crop&w=800&q=80',
  'Eldoret' => 'https://images.unsplash.com/photo-1500530855697-b586d89ba3ee?auto=format&fit=crop&w=800&q=80',
];
$slidePhotos = [
  1 => 'https://images.unsplash.com/photo-1510414842594-a61c69b5ae57?auto=format&fit=crop&w=1600&q=80',
  2 => 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&w=1600&q=80',
  3 => 'https://images.unsplash.com/photo-1519741497674-611481863552?auto=format&fit=crop&w=1600&q=80',
  4 => 'https://images.unsplash.com/photo-1516589178581-6cd7833ae3b2?auto=format&fit=crop&w=1600&q=80',
  5 => 'https://images.unsplash.com/photo-1522673607200-164d1b6ce486?auto=format&fit=crop&w=1600&q=80',
  6 => 'https://images.unsplash.com/photo-1517841905240-472988babdf9?auto=format&fit=crop&w=1600&q=80',
];
$featPhotos = [
  'https://images.unsplash.com/photo-1487180144351-b8472da7d491?auto=format&fit=crop&w=800&q=80',
  'https://images.unsplash.com/photo-1516589178581-6cd7833ae3b2?auto=format&fit=crop&w=800&q=80',
  'https://images.unsplash.com/photo-1529156069898-49953e39b3ac?auto=format&fit=crop&w=800&q=80',
];
$slides = [
 ['1-coast',   'Find love that feels like <em>home.</em>', 'Meet verified, like-minded people across Kenya and let real conversations lead the way.', ['Start meeting people', 'register.php', 'favorite'], ['How it works', '#how', 'arrow_downward']],
 ['3-voice',   'Your voice. Your story. <em>Your person.</em>', 'Share a 30-second hello and hear theirs before you ever meet. A voice says what a photo never can.', ['Create your profile', 'register.php', 'mic'], ['See why it works', '#why', 'arrow_downward']],
 ['4-skyline', 'Chemistry you can <em>measure.</em>', 'Eight honest questions turn guesswork into a clear compatibility score, so you meet people who truly fit.', ['Get matched', 'register.php', 'psychology'], ['How it works', '#how', 'arrow_downward']],
 ['2-oldtown', 'Moments worth <em>sharing.</em>', 'Join local salons, post your moments and meet people who share your rhythm, from taarab nights to sunrise walks.', ['Join free', 'register.php', 'person_add'], ['Meet members', '#members', 'arrow_downward']],
 ['5-hills',   'Meet with <em>confidence.</em>', 'Verified profiles, private numbers and a live check-in link for a friend you trust. Safety is built in.', ['Our safety promise', 'safety.php', 'shield_with_heart'], ['Read more', '#safety', 'arrow_downward']],
 ['6-vip',     'Go VIP. Be <em>seen first.</em>', 'See who likes you, boost your profile, rewind a swipe and send unlimited super sparks.', ['Unlock VIP', '#vip', 'workspace_premium'], ['Join free', 'register.php', 'person_add']],
];
function slide_img(string $k, int $pos): string {
    global $slidePhotos;
    foreach (['uploads/slides', 'assets/img/slides'] as $dir) foreach (['jpg', 'jpeg', 'webp', 'png'] as $x) { $f = __DIR__ . "/$dir/$pos.$x"; if (is_file($f)) return url("$dir/$pos.$x") . '?v=' . filemtime($f); }
    return $slidePhotos[$pos] ?? url('assets/img/slides/' . $k . '.svg');
}
/** Wrap each word so the headline can reveal word by word. Words inside <em> get the accent style. */
function wordify(string $t): string {
    $i = 0; $o = '';
    foreach (preg_split('/(<em>.*?<\/em>)/', $t, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY) as $part) {
        $acc = str_starts_with($part, '<em>'); $txt = $acc ? strip_tags($part) : $part;
        foreach (preg_split('/\s+/', trim($txt)) as $w) { if ($w === '') continue; $o .= '<span class="w' . ($acc ? ' acc' : '') . '"><span style="--i:' . $i++ . '">' . e($w) . '</span></span> '; }
    }
    return trim($o);
}
function slide_href(string $h): string { return $h[0] === '#' ? $h : url($h); }
require __DIR__ . '/includes/header.php'; ?>

<section class="slider" id="slider" aria-roledescription="carousel" aria-label="Featured highlights" tabindex="0">
  <?php foreach ($slides as $i => [$k, $title, $text, $c1, $c2]): $tag = $i === 0 ? 'h1' : 'h2'; ?>
    <article class="slide kb<?= $i % 3 ?> <?= $i === 0 ? 'on' : '' ?>" aria-roledescription="slide" aria-label="<?= $i + 1 ?> of <?= count($slides) ?>" <?= $i ? 'aria-hidden="true"' : '' ?>>
      <div class="slide-bg" style="background-image:url('<?= e(slide_img($k, $i + 1)) ?>')"></div>
      <div class="wrap slide-in"><div class="slide-txt">
        <<?= $tag ?> class="serif" aria-label="<?= e(strip_tags($title)) ?>"><?= wordify($title) ?></<?= $tag ?>>
        <p><?= e($text) ?></p>
        <div class="slide-cta"><a class="btn btn-primary" href="<?= e(slide_href($c1[1])) ?>"><?= icon($c1[2]) ?> <?= e($c1[0]) ?></a><a class="btn btn-ghost" href="<?= e(slide_href($c2[1])) ?>"><?= icon($c2[2]) ?> <?= e($c2[0]) ?></a></div>
      </div></div>
    </article>
  <?php endforeach; ?>
</section>

<div class="wrap" style="position:relative;z-index:5">
  <form class="finder" action="<?= url('register.php') ?>" method="get">
    <select class="input" name="seeking" aria-label="Looking for"><option value="">I am looking for anyone</option><option value="woman">A woman</option><option value="man">A man</option></select>
    <select class="input" name="intent" aria-label="Intention"><option value="">Any intention</option><?php foreach (INTENTS as $k => $l): ?><option value="<?= $k ?>"><?= $l ?></option><?php endforeach; ?></select>
    <select class="input" name="city" aria-label="City"><option value="">Anywhere in Kenya</option><?php foreach (CITIES as $c): ?><option><?= $c ?></option><?php endforeach; ?></select>
    <button class="btn btn-primary">Find my match</button>
  </form>
</div>

<section class="block" id="why"><div class="wrap">
  <div class="sec-title reveal"><div class="eyebrow">Why people fall for us</div><h2 class="h-lg">Dating that feels <span class="grad">human</span> again</h2><p class="muted">No endless swiping into the void. Just real people, real chemistry and a safer way to say hello.</p></div>
  <div class="feat-cards">
    <article class="feat-card reveal" style="--d:0s;background-image:url('<?= e($featPhotos[0]) ?>')"><div class="fc-thumb" style="background-image:url('<?= e($featPhotos[0]) ?>')"></div><div class="fc-body"><span class="fc-ic"><?= icon('mic', true) ?></span><h3>Hear the person behind the profile</h3><p>Voice intros and voice notes let personality shine long before the first date.</p></div></article>
    <article class="feat-card reveal" style="--d:.12s;background-image:url('<?= e($featPhotos[1]) ?>')"><div class="fc-thumb" style="background-image:url('<?= e($featPhotos[1]) ?>')"></div><div class="fc-body"><span class="fc-ic"><?= icon('psychology', true) ?></span><h3>Chemistry you can measure</h3><p>A short quiz and a live compatibility score show who truly fits your values.</p></div></article>
    <article class="feat-card reveal" style="--d:.24s;background-image:url('<?= e($featPhotos[2]) ?>')"><div class="fc-thumb" style="background-image:url('<?= e($featPhotos[2]) ?>')"></div><div class="fc-body"><span class="fc-ic"><?= icon('shield_with_heart', true) ?></span><h3>Meet with confidence</h3><p>Verified profiles, private numbers and a live check-in link keep every date safe.</p></div></article>
  </div>
</div></section>

<section class="block alt journey" id="how"><div class="wrap">
  <div class="sec-title reveal"><div class="eyebrow">Simple by design</div><h2 class="h-lg">Four steps to your <span class="grad">first hello</span></h2><p class="muted">From sign-up to a real conversation in minutes, with safety built in at every step.</p></div>
  <ol class="jsteps reveal">
    <li class="step"><div class="s-node"><span class="s-ic"><?= icon('person_add', true) ?></span><i class="s-n">01</i></div><div class="s-card"><span class="s-tag"><?= icon('schedule') ?> About 90 seconds</span><h3>Create your profile</h3><p>Add a photo, a voice intro and what you are looking for. Verified profiles get noticed first.</p></div></li>
    <li class="step"><div class="s-node"><span class="s-ic"><?= icon('psychology', true) ?></span><i class="s-n">02</i></div><div class="s-card"><span class="s-tag"><?= icon('quiz') ?> 8 quick questions</span><h3>Take the quiz</h3><p>Tell us about your values and rhythm so every match score reflects who you really are.</p></div></li>
    <li class="step"><div class="s-node"><span class="s-ic"><?= icon('favorite', true) ?></span><i class="s-n">03</i></div><div class="s-card"><span class="s-tag"><?= icon('swipe') ?> Mutual likes only</span><h3>Spark and match</h3><p>Swipe or send a spark with a note. When you both say yes, the conversation opens.</p></div></li>
    <li class="step"><div class="s-node"><span class="s-ic"><?= icon('event_available', true) ?></span><i class="s-n">04</i></div><div class="s-card"><span class="s-tag"><?= icon('shield_with_heart') ?> Live check-in</span><h3>Meet safely</h3><p>Plan the date in chat and share a live check-in link with a friend you trust.</p></div></li>
  </ol>
  <p class="journey-cta reveal"><a class="btn btn-primary" href="<?= url('register.php') ?>"><?= icon('favorite', true) ?> Start your journey</a><span class="muted small">Free to join. No credit card needed.</span></p>
</div></section>

<?php if ($feat): ?>
<section class="block members-sec" id="members"><div class="wrap">
  <div class="sec-title reveal"><div class="eyebrow">Real people, real spark</div><h2 class="h-lg">Hearts are waiting <span class="grad">near you</span></h2><p class="muted">A few of the members you could meet today.</p></div></div>
  <div class="carousel reveal" id="memberCarousel" aria-roledescription="carousel" aria-label="Members you might meet">
    <div class="car-track">
    <?php foreach ($feat as $f): $ph = photo_url($f); [$g1, $g2] = AVATAR_TONES[$f['id'] % 6]; ?>
      <article class="mcard">
        <div class="mc-photo" style="background:linear-gradient(150deg,<?= $g1 ?>,<?= $g2 ?>)"><?php if ($ph): ?><img src="<?= e($ph) ?>" alt="<?= e(explode(' ', $f['name'])[0]) ?>" loading="lazy" draggable="false"><?php else: ?><span class="mono"><?= e(mb_substr($f['name'], 0, 1)) ?></span><?php endif; ?>
          <div class="mc-top"><?php if ($f['verified']): ?><span class="gl"><?= icon('verified') ?> Verified</span><?php else: ?><span></span><?php endif; ?><span class="gl"><?= e($f['city']) ?></span></div>
          <div class="mc-cap"><h3><?= e(explode(' ', $f['name'])[0]) ?>, <?= age($f['dob']) ?></h3><span><?= e($f['occupation']) ?></span></div></div>
        <div class="mc-body"><div class="mc-tags"><?php foreach (array_slice(user_tags($f['id']), 0, 2) as $t): ?><span class="chip"><?= e($t) ?></span><?php endforeach; ?></div>
          <a class="btn btn-primary btn-block" href="<?= url('register.php') ?>">Say hello</a></div>
      </article>
    <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<section class="block" id="cities"><div class="wrap">
  <div class="sec-title reveal"><div class="eyebrow">Nationwide · Coast to Rift Valley</div><h2 class="h-lg">Love looks good across <span class="grad">Kenya</span></h2></div>
  <div class="city-grid">
    <?php $ci = 0; foreach ($topCities as $city => $n):
      $cBg = $cityPhotos[$city] ?? url('assets/img/slides/' . $cityArt[$ci % 4] . '.svg'); ?>
      <a class="city reveal" style="--d:<?= $ci * .08 ?>s;background-image:url('<?= e($cBg) ?>')" href="<?= url('register.php?city=' . urlencode($city)) ?>"><span class="city-in"><b><?= e($city) ?></b><small><?= $n ? $n . ' member' . ($n > 1 ? 's' : '') : 'Join local singles' ?></small></span><span class="city-go"><?= icon('arrow_outward') ?></span></a>
    <?php $ci++; endforeach; ?>
  </div>
  <?php if ($moreCities): ?>
  <div class="city-more reveal">
    <span class="muted small">Also active across:</span>
    <?php foreach ($moreCities as $mc): $mcCount = (int)($cityRows[$mc] ?? 0); ?>
      <a class="chip" href="<?= url('register.php?city=' . urlencode($mc)) ?>"><?= icon('location_on') ?><?= e($mc) ?><?php if ($mcCount): ?> (<?= $mcCount ?>)<?php endif; ?></a>
    <?php endforeach; ?>
    <a class="chip on" href="<?= url('register.php') ?>">All 47 counties &rarr;</a>
  </div>
  <?php endif; ?>
</div></section>

<section class="cta-band"><div class="wrap cta-in">
  <div class="reveal"><h2 class="serif">Your next chapter starts with <em>hello.</em></h2><p>Create your free profile in about 90 seconds and meet someone who gets you.</p>
    <div class="slide-cta"><a class="btn btn-light" href="<?= url('register.php') ?>"><?= icon('favorite', true) ?> Join free</a><a class="btn btn-ghost" href="<?= url('login.php') ?>">I already have an account</a></div></div>
  <div class="cta-art reveal" style="--d:.15s;background-image:url('https://images.unsplash.com/photo-1516589178581-6cd7833ae3b2?auto=format&fit=crop&w=800&q=80')"></div>
</div></section>

<section class="sanct" id="safety"><div class="wrap">
  <h2 class="h-lg">Your safety comes first</h2>
  <p class="sanct-sub">Dating should never feel risky. These protections come with every account.</p>
  <div class="grid">
    <div class="it"><?= icon('badge') ?><h3>ID and photo verification</h3><p>Members can verify with a selfie so you know who you are talking to.</p></div>
    <div class="it"><?= icon('lock') ?><h3>Private by design</h3><p>Phone numbers stay hidden until both of you agree to share them.</p></div>
    <div class="it"><?= icon('shield_with_heart') ?><h3>Safe date check-in</h3><p>Share a live link with a friend you trust before you meet.</p></div>
    <div class="it"><?= icon('flag') ?><h3>Report and block</h3><p>One tap to block or report anyone who makes you uncomfortable.</p></div>
  </div>
  <p style="text-align:center;margin-top:1.6rem"><a class="btn btn-ghost" href="<?= url('safety.php') ?>">Read our safety guide</a></p>
</div></section>

<section class="block" id="vip"><div class="wrap cta-grid">
  <div class="vip-card reveal"><span class="chip chip-dark">VIP membership</span><h2 class="h-lg" style="margin:.8rem 0 .5rem">Get more from every spark</h2>
    <ul class="vip-list"><li><?= icon('check_circle', true) ?> See everyone who liked you</li><li><?= icon('check_circle', true) ?> Unlimited super sparks and profile boost</li><li><?= icon('check_circle', true) ?> Incognito read receipts and rewind a swipe</li></ul>
    <div class="row between" style="flex-wrap:wrap;gap:.8rem;align-items:center">
      <div>
        <div style="display:flex;align-items:center;gap:.6rem">
          <del class="muted" style="font-size:17px">KES <?= number_format(VIP_PRICE_REGULAR_KES) ?></del>
          <span class="chip" style="background:#ffd59a;color:#55001e;font-weight:700;font-size:11px">Save KES <?= VIP_DISCOUNT_KES ?></span>
        </div>
        <div><b class="serif" style="font-size:32px">KES <?= number_format(VIP_PRICE_KES) ?></b><span class="muted small"> / month</span></div>
      </div>
      <a class="btn btn-primary" href="<?= url('vip.php') ?>">See VIP</a>
    </div></div>
  <div class="card pad-lg reveal" style="--d:.12s"><h2 class="h-sm">Create your free profile</h2>
    <p class="muted small" style="margin:.4rem 0 1rem">Takes about 90 seconds. No spam.</p>
    <form action="<?= url('register.php') ?>" method="get"><div class="field"><label class="f" for="hn">First name</label><input class="input" id="hn" name="name" required placeholder="e.g. Amina"></div><div class="field"><label class="f" for="he">Email</label><input class="input" id="he" name="email" type="email" required placeholder="name@domain.com"></div>
    <button class="btn btn-primary btn-block">Continue</button></form>
    <p class="small muted" style="margin-top:1rem;text-align:center">Already a member? <a style="color:var(--primary);font-weight:700" href="<?= url('login.php') ?>">Log in</a></p></div>
</div></section>
<?php $scripts = ['landing.js']; require __DIR__ . '/includes/footer.php';

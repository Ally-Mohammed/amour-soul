<?php
require_once __DIR__ . '/includes/bootstrap.php';
$user = me(); $page = 'vip'; $title = 'VIP membership';
$pending = $user ? q("SELECT * FROM payments WHERE user_id=? AND status='pending' ORDER BY id DESC LIMIT 1", [$user['id']])->fetch() : null;
require __DIR__ . '/includes/header.php'; ?>
<div class="wrap" style="padding-top:2rem;padding-bottom:2.5rem;max-width:1080px">
  <div style="text-align:center;margin-bottom:2.5rem">
    <span class="chip chip-dark" style="background:linear-gradient(135deg,#55001e,#781232);color:#ffd59a;font-weight:700;padding:.4rem 1rem"><?= icon('workspace_premium', true) ?> The Prestige Circle</span>
    <h1 class="h-xl" style="margin:.9rem 0 .5rem">Amour <em style="font-style:italic;background:linear-gradient(135deg,var(--primary),#e07a5f);-webkit-background-clip:text;background-clip:text;color:transparent">VIP</em> Membership</h1>
    <p class="muted" style="max-width:620px;margin:0 auto;font-size:16px;line-height:1.6">Elevate your journey with priority discovery, complete discretion, unlimited sparks and exclusive access to the best of Amour &amp; Soul.</p>
  </div>

  <!-- Plan Cards Highlight -->
  <div class="vip-plans-grid" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(280px,100%),1fr));gap:1.5rem;margin-bottom:2.5rem">
    <!-- Monthly Plan -->
    <div class="card pad-lg vip-plan-card" style="position:relative;border:2px solid var(--rosegold);box-shadow:var(--sh2);background:linear-gradient(180deg,var(--card) 0%,var(--tint3) 100%)">
      <span class="chip" style="position:absolute;top:-12px;right:20px;background:linear-gradient(135deg,#e07a5f,#ff85a2);color:#fff;font-weight:700;font-size:11px;padding:.25rem .75rem">SAVE KES <?= VIP_DISCOUNT_KES ?> · SPECIAL OFFER</span>
      <div class="muted small" style="font-weight:700;letter-spacing:.08em;text-transform:uppercase">Monthly Prestige</div>
      <div style="margin:1rem 0 .4rem;display:flex;align-items:baseline;gap:.5rem">
        <del class="muted" style="font-size:18px">KES <?= number_format(VIP_PRICE_REGULAR_KES) ?></del>
        <b class="serif" style="font-size:38px;color:var(--primary);line-height:1">KES <?= number_format(VIP_PRICE_KES) ?></b>
        <span class="muted small">/ month</span>
      </div>
      <p class="small muted" style="margin-bottom:1.2rem;line-height:1.5">Enjoy full VIP privileges with relaxed, flexible monthly membership. Cancel anytime.</p>
      <ul style="list-style:none;display:grid;gap:.6rem;font-size:13.5px;font-weight:600;margin:0">
        <li><?= icon('check_circle', true, 'ok') ?> See everyone who liked you</li>
        <li><?= icon('check_circle', true, 'ok') ?> Unlimited Super Sparks</li>
        <li><?= icon('check_circle', true, 'ok') ?> 30-min profile boost</li>
      </ul>
    </div>

    <!-- Yearly Plan -->
    <div class="card pad-lg vip-plan-card" style="position:relative;border:2.5px solid var(--primary);box-shadow:var(--sh3);background:linear-gradient(180deg,var(--card) 0%,var(--tint2) 100%)">
      <span class="chip" style="position:absolute;top:-12px;right:20px;background:linear-gradient(135deg,var(--primary),#55001e);color:#ffd59a;font-weight:700;font-size:11px;padding:.25rem .75rem"><?= icon('star', true) ?> BEST VALUE · SAVE KES 1,200</span>
      <div class="muted small" style="font-weight:700;letter-spacing:.08em;text-transform:uppercase">Annual Royalty</div>
      <div style="margin:1rem 0 .4rem;display:flex;align-items:baseline;gap:.5rem">
        <del class="muted" style="font-size:18px">KES 5,400</del>
        <b class="serif" style="font-size:38px;color:var(--primary);line-height:1">KES <?= number_format(VIP_PRICE_KES_YEAR) ?></b>
        <span class="muted small">/ year</span>
      </div>
      <p class="small muted" style="margin-bottom:1.2rem;line-height:1.5">Only KES 350 / month. Best choice for serious singles ready for meaningful love.</p>
      <ul style="list-style:none;display:grid;gap:.6rem;font-size:13.5px;font-weight:600;margin:0">
        <li><?= icon('check_circle', true, 'ok') ?> All VIP perks for 12 full months</li>
        <li><?= icon('check_circle', true, 'ok') ?> Priority invitation to private salons</li>
        <li><?= icon('check_circle', true, 'ok') ?> Golden royal badge on profile</li>
      </ul>
    </div>
  </div>

  <div style="display:grid;gap:1.8rem;grid-template-columns:repeat(auto-fit,minmax(min(320px,100%),1fr));margin:0 auto">
    <!-- What You Unlock -->
    <div class="vip-card" style="display:flex;flex-direction:column;justify-content:space-between">
      <div>
        <div class="row" style="gap:.6rem;margin-bottom:.8rem">
          <span class="fc-ic" style="width:40px;height:40px;font-size:20px"><?= icon('workspace_premium', true) ?></span>
          <div>
            <h2 class="h-md" style="margin:0">What you unlock</h2>
            <span class="muted small">Full VIP perks activated immediately</span>
          </div>
        </div>
        <ul style="list-style:none;margin:1.4rem 0;display:grid;gap:.9rem;font-weight:600;font-size:14.5px">
          <li style="display:flex;align-items:center;gap:.6rem"><?= icon('check_circle', true, 'ok') ?> <span>See everyone who liked you without swiping</span></li>
          <li style="display:flex;align-items:center;gap:.6rem"><?= icon('check_circle', true, 'ok') ?> <span>Unlimited Super Sparks (Free: 1 per day)</span></li>
          <li style="display:flex;align-items:center;gap:.6rem"><?= icon('check_circle', true, 'ok') ?> <span>Incognito read receipts &amp; rewind your last swipe</span></li>
          <li style="display:flex;align-items:center;gap:.6rem"><?= icon('check_circle', true, 'ok') ?> <span>See who viewed your profile in last 7 days</span></li>
          <li style="display:flex;align-items:center;gap:.6rem"><?= icon('check_circle', true, 'ok') ?> <span>30-minute high-frequency profile boost</span></li>
          <li style="display:flex;align-items:center;gap:.6rem"><?= icon('check_circle', true, 'ok') ?> <span>Priority placement in the Discover deck</span></li>
          <li style="display:flex;align-items:center;gap:.6rem"><?= icon('check_circle', true, 'ok') ?> <span>VIP badge &amp; early RSVPs for sanctuary salons</span></li>
        </ul>
      </div>

      <div class="card pad" style="background:var(--tint);border:1px dashed var(--rosegold);display:flex;align-items:center;gap:1rem">
        <span class="material-symbols-outlined" style="font-size:32px;color:var(--primary)">shield_check</span>
        <div class="small">
          <b>Safe &amp; Discretion Guaranteed</b>
          <p class="muted" style="margin:.2rem 0 0">Billing is private and secure via official M-Pesa Till.</p>
        </div>
      </div>
    </div>

    <!-- Pay with M-Pesa -->
    <div class="card pad-lg" style="box-shadow:var(--sh2);border:1px solid rgba(255,133,162,.25)">
      <div class="row" style="gap:.6rem;margin-bottom:1rem">
        <span class="fc-ic" style="width:40px;height:40px;font-size:20px;background:linear-gradient(135deg,#00a859,#007d41)"><?= icon('payments', true) ?></span>
        <div>
          <h2 class="h-md" style="margin:0">Pay with M-Pesa</h2>
          <span class="muted small">Instant Kenyan mobile money activation</span>
        </div>
      </div>

      <?php if (!$user): ?>
        <p class="muted" style="margin:1rem 0">Create your free intentional profile first, then upgrade anytime.</p>
        <a class="btn btn-primary btn-block" href="<?= url('register.php') ?>"><?= icon('person_add') ?> Join free now</a>
      <?php elseif ($user['is_vip']): ?>
        <div class="flash ok" style="margin:1rem 0">
          <?= icon('check_circle', true) ?> <b>You are a VIP Member!</b><br>
          Your membership is active until <?= $user['vip_until'] ? date('j F Y', strtotime($user['vip_until'])) : 'further notice' ?>.
        </div>
        <p class="muted small" style="margin-bottom:1rem">Enjoy unlimited super sparks, boosts, and seeing all your admirers.</p>
        <a class="btn btn-primary btn-block" href="<?= url('discover.php') ?>"><?= icon('explore') ?> Explore with VIP perks</a>
      <?php elseif ($pending): ?>
        <div class="flash" style="margin:1rem 0">
          <?= icon('hourglass_top') ?> We received confirmation code <b style="letter-spacing:1px;font-size:15px"><?= e($pending['mpesa_code']) ?></b>.<br>
          <small>Plan: <?= $pending['plan'] === 'year' ? 'Yearly (KES ' . number_format(VIP_PRICE_KES_YEAR) . ')' : 'Monthly (KES ' . number_format(VIP_PRICE_KES) . ')' ?></small>
        </div>
        <p class="small muted" style="margin-bottom:1rem">For faster 2-minute activation, tap below to forward your code to our WhatsApp line:</p>
        <a class="btn btn-wa btn-block" target="_blank" rel="noopener" href="https://wa.me/<?= e(MPESA_WHATSAPP) ?>?text=<?= rawurlencode("Hello Amour & Soul\nI have paid for VIP (" . ($pending['plan'] === 'year' ? 'Yearly' : 'Monthly') . ").\nAmount: KES " . number_format($pending['amount']) . "\nM-Pesa code: " . $pending['mpesa_code'] . "\nName: " . $user['name'] . "\nEmail: " . $user['email']) ?>"><?= icon('send') ?> Confirm on WhatsApp (0797 948 640)</a>
      <?php else: ?>
        <!-- Till Number Copy Box -->
        <div class="card pad" style="background:linear-gradient(135deg,var(--tint2),var(--tint));border:1.5px solid var(--rosegold);margin-bottom:1.2rem">
          <div class="row between" style="align-items:center">
            <div>
              <div class="muted small" style="font-weight:700;font-size:11px;letter-spacing:.08em;text-transform:uppercase">Buy Goods / Till Number</div>
              <b class="serif" style="font-size:28px;color:var(--primary);letter-spacing:1px" id="tillNum"><?= e(MPESA_TILL) ?></b>
              <div class="small muted"><?= e(MPESA_NAME) ?></div>
            </div>
            <button type="button" class="btn btn-glass btn-sm" id="copyTillBtn" style="gap:.4rem;padding:.5rem .9rem"><?= icon('content_copy') ?> <span>Copy Till</span></button>
          </div>
        </div>

        <ol style="margin:0 0 1.2rem 1.2rem;display:grid;gap:.5rem;font-size:13.5px;line-height:1.5">
          <li>Open M-Pesa &rarr; <b>Lipa na M-Pesa</b> &rarr; <b>Buy Goods / Till</b></li>
          <li>Enter Till Number: <b><?= e(MPESA_TILL) ?></b></li>
          <li>Enter amount for your chosen plan: <b>KES <?= number_format(VIP_PRICE_KES) ?></b> (Monthly) or <b>KES <?= number_format(VIP_PRICE_KES_YEAR) ?></b> (Yearly)</li>
          <li>Enter your M-Pesa PIN and confirm payment</li>
          <li>Paste the M-Pesa confirmation SMS code below:</li>
        </ol>

        <form data-ajax="vip_submit" data-wa="<?= e(MPESA_WHATSAPP) ?>" data-name="<?= e($user['name']) ?>" data-email="<?= e($user['email']) ?>" data-month="<?= number_format(VIP_PRICE_KES) ?>" data-year="<?= number_format(VIP_PRICE_KES_YEAR) ?>">
          <div class="field">
            <label class="f">Choose your plan</label>
            <div class="opt-grid" style="grid-template-columns:1fr 1fr">
              <label class="opt">
                <input type="radio" name="plan" value="month" checked>
                <span><b>Monthly</b><br><small style="color:var(--primary);font-weight:700">KES <?= number_format(VIP_PRICE_KES) ?></small></span>
              </label>
              <label class="opt">
                <input type="radio" name="plan" value="year">
                <span><b>Yearly</b><br><small style="color:var(--primary);font-weight:700">KES <?= number_format(VIP_PRICE_KES_YEAR) ?></small></span>
              </label>
            </div>
          </div>
          <div class="field">
            <label class="f" for="code">M-Pesa confirmation code</label>
            <input class="input" id="code" name="code" maxlength="12" required placeholder="e.g. SJK3L9ABCD" style="text-transform:uppercase;font-size:16px;letter-spacing:1px;font-weight:700">
          </div>
          <button class="btn btn-primary btn-block" style="padding:.9rem;font-size:15px"><?= icon('send') ?> Submit Code &amp; Activate VIP</button>
        </form>
      <?php endif; ?>
    </div>
  </div>
</div>

<script>
document.getElementById('copyTillBtn')?.addEventListener('click', function() {
  const till = '<?= e(MPESA_TILL) ?>';
  navigator.clipboard.writeText(till).then(() => {
    if (window.AS && AS.toast) {
      AS.toast('Till Number ' + till + ' copied to clipboard!', 'success');
    }
    const btn = document.getElementById('copyTillBtn');
    const span = btn?.querySelector('span');
    if (span) span.textContent = 'Copied!';
    setTimeout(() => { if (span) span.textContent = 'Copy Till'; }, 2500);
  });
});
</script>
<?php require __DIR__ . '/includes/footer.php';
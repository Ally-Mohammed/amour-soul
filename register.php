<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/cards.php';
if (me()) redirect('dashboard.php');
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $name = clean_text($_POST['name'] ?? '', 80); $email = strtolower(trim($_POST['email'] ?? '')); $pw = $_POST['password'] ?? '';
    $dob = $_POST['dob'] ?? ''; $gender = $_POST['gender'] ?? 'woman'; $seeking = $_POST['seeking'] ?? 'everyone';
    $city = in_array($_POST['city'] ?? '', CITIES) ? $_POST['city'] : 'Mombasa'; $intent = array_key_exists($_POST['intent'] ?? '', INTENTS) ? $_POST['intent'] : 'serious';
    if (!in_array($gender, ['woman','man','nonbinary'])) $gender = 'woman';
    if (!in_array($seeking, ['woman','man','everyone'])) $seeking = 'everyone';
    $dobOk = preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $dob, $dm) && checkdate((int)$dm[2], (int)$dm[3], (int)$dm[1]);
    if (mb_strlen($name) < 2) $err = 'Enter your first name.';
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $err = 'That email address does not look right.';
    elseif (strlen($pw) < 8) $err = 'Use a password with at least 8 characters.';
    elseif (!$dobOk || age($dob) < 18 || age($dob) > 120) $err = 'You must be 18 or older to join.';
    elseif (q('SELECT 1 FROM users WHERE email=?', [$email])->fetch()) $err = 'That email already has an account. Try logging in.';
    if (!$err) {
        $photo = save_upload('photo', 'avatars');
        q('INSERT INTO users (name,email,password_hash,gender,seeking,dob,city,intent,photo,whatsapp) VALUES (?,?,?,?,?,?,?,?,?,?)',
          [$name, $email, password_hash($pw, PASSWORD_DEFAULT), $gender, $seeking, $dob, $city, $intent, $photo, preg_replace('/\D/', '', $_POST['whatsapp'] ?? '') ?: null]);
        $id = (int)db()->lastInsertId();
        foreach (array_slice((array)($_POST['tags'] ?? []), 0, 8) as $t) if (in_array($t, INTERESTS)) q('INSERT IGNORE INTO user_interests VALUES (?,?)', [$id, $t]);
        try {
            queue_email('signup', 'New member: ' . $name, ['name' => $name, 'email' => $email, 'city' => $city, 'gender' => $gender, 'looking_for' => $seeking, 'intention' => $intent, 'age' => age($dob), 'whatsapp' => preg_replace('/\\D/', '', $_POST['whatsapp'] ?? '') ?: 'not given']);
        } catch (Throwable $e) {
            error_log('queue_email signup notice: ' . $e->getMessage());
        }
        notify($id, 'welcome', 'Welcome to Amour & Soul. Add a voice intro to get 3x more sparks.', 'profile.php');
        session_regenerate_id(true); $_SESSION['uid'] = $id;
        $_SESSION['flash'] = ['welcome', 'Your profile is live. Say hello to someone special.', 'Welcome to Amour & Soul, ' . explode(' ', $name)[0]];
        redirect('dashboard.php');
    }
}
$page = 'register'; $title = 'Create your profile';
require __DIR__ . '/includes/header.php'; $v = fn($k) => e($_POST[$k] ?? ($_GET[$k] ?? '')); ?>
<style>
.reg-wrap{min-height:calc(100vh - 72px);display:flex;align-items:stretch;background:var(--bg)}
.reg-hero{flex:1 1 480px;background:linear-gradient(160deg,#55001e 0%,#781232 55%,#9b2246 100%);display:flex;flex-direction:column;justify-content:center;padding:3rem 3.5rem;position:relative;overflow:hidden}
.reg-hero::before{content:'';position:absolute;inset:0;background:url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.04'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");z-index:0}
.reg-hero *{position:relative;z-index:1}
.reg-hero .badge{display:inline-flex;align-items:center;gap:.5rem;background:rgba(255,255,255,.12);backdrop-filter:blur(8px);border:1px solid rgba(255,255,255,.2);border-radius:99px;padding:.45rem 1rem;font-size:12px;font-weight:700;color:#ffd9de;letter-spacing:.06em;text-transform:uppercase;margin-bottom:1.6rem}
.reg-hero h1{font-family:var(--serif);font-size:clamp(28px,4vw,46px);color:#fff;line-height:1.15;margin:0 0 1.2rem;font-weight:700}
.reg-hero h1 em{font-style:italic;color:#ffd59a}
.reg-hero p{color:rgba(255,255,255,.75);font-size:15px;line-height:1.65;max-width:380px;margin:0 0 2rem}
.reg-hero .pillar{display:flex;align-items:center;gap:.7rem;padding:.6rem .9rem;background:rgba(255,255,255,.1);border-radius:1rem;margin-bottom:.55rem;font-size:13px;font-weight:600;color:#fff}
.reg-hero .pillar .material-symbols-outlined{font-variation-settings:'FILL' 1;color:#ffd59a;font-size:18px}
.reg-panel{flex:1 1 480px;display:flex;align-items:center;justify-content:center;padding:2rem;background:var(--bg)}
.reg-box{width:min(480px,100%);background:var(--card);border-radius:var(--r-lg);box-shadow:var(--sh3);padding:2.2rem 2rem;border:1px solid rgba(255,133,162,.18)}
.reg-eyebrow{font-size:11.5px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:var(--primary);margin-bottom:.35rem}
.reg-box h2{font-family:var(--serif);font-size:clamp(20px,3vw,26px);margin:0 0 .25rem;line-height:1.25}
.reg-box .sub{font-size:13px;color:var(--text-2);margin-bottom:1.4rem;line-height:1.45}
.step-dots{display:flex;gap:.4rem;margin-bottom:1.3rem}
.step-dots i{flex:1;height:3.5px;border-radius:99px;background:rgba(255,133,162,.2);transition:background .3s}
.step-dots i.on{background:var(--primary)}
.step-dots i.done{background:var(--primary);opacity:.45}
.opt-pill{display:flex;flex-wrap:wrap;gap:.45rem;margin:.35rem 0}
.opt-pill label{display:flex;align-items:center;gap:.35rem;padding:.4rem .85rem;border-radius:99px;border:1.5px solid rgba(255,133,162,.25);font-size:12.5px;font-weight:600;cursor:pointer;transition:.2s;color:var(--text-2);background:var(--tint)}
.opt-pill label:has(input:checked){background:var(--primary);color:#fff;border-color:var(--primary)}
.opt-pill input{position:absolute;opacity:0;pointer-events:none}
.int-grid{display:flex;flex-wrap:wrap;gap:.35rem;max-height:130px;overflow-y:auto;padding:.2rem 0}
.int-grid label{font-size:11.5px;padding:.28rem .65rem;border-radius:99px;border:1.5px solid rgba(255,133,162,.2);cursor:pointer;transition:.2s;color:var(--text-2);background:var(--tint)}
.int-grid label:has(input:checked){background:var(--tint2);color:var(--primary);border-color:var(--primary)}
.int-grid input{position:absolute;opacity:0;pointer-events:none}
.photo-drop{border:1.5px dashed rgba(255,133,162,.35);border-radius:1rem;padding:1rem;text-align:center;cursor:pointer;transition:.2s;background:var(--tint)}
.photo-drop:hover{border-color:var(--primary);background:var(--tint2)}
.photo-drop input{display:none}
.photo-drop-preview{width:56px;height:56px;border-radius:50%;object-fit:cover;margin:0 auto .5rem;display:block;border:3px solid var(--primary)}
.auth-brand-mobile{display:none}
@media(max-width:860px){
  .reg-hero{display:none!important}
  .reg-wrap{min-height:auto;padding:1rem .85rem 3rem;justify-content:center;align-items:flex-start}
  .reg-panel{padding:0;width:100%;max-width:460px;margin:0 auto}
  .reg-box{padding:1.4rem 1.15rem;border-radius:var(--r-md);box-shadow:var(--sh2)}
  .auth-brand-mobile{display:flex;align-items:center;justify-content:center;gap:.6rem;margin-bottom:1.1rem}
  .reg-box h2{font-size:19px!important}
  .reg-box .sub{font-size:12px;margin-bottom:1rem}
  .reg-box .field{margin-bottom:.8rem!important}
  .reg-box .field>.f{font-size:12px!important;margin-bottom:.3rem!important}
  .reg-box .input{font-size:14px!important;height:40px;padding:.5rem .8rem}
  .opt-pill label{font-size:12px;padding:.35rem .75rem}
  .int-grid{max-height:115px}
  .photo-drop{padding:.8rem}
  .photo-drop-preview{width:48px;height:48px}
}
</style>
<div class="reg-wrap">
  <!-- Hero Side (Desktop only) -->
  <div class="reg-hero">
    <a class="side-logo" href="<?= url('index.php') ?>" style="display:inline-flex;align-items:center;gap:.7rem;text-decoration:none;margin-bottom:2rem">
      <img src="<?= url('assets/img/logo.svg') ?>" alt="" width="38" height="38">
      <span style="font-family:var(--serif);font-size:20px;color:#fff;font-weight:700">Amour <em style="font-style:italic;color:#ffd59a">&</em> Soul</span>
    </a>
    <div class="badge"><?= icon('favorite', true) ?> Dating that feels human</div>
    <h1>Where authentic<br>chemistry meets<br><em>soulful connection.</em></h1>
    <p>Say goodbye to empty swiping. Join verified Kenyan singles looking for meaningful conversations and genuine romance.</p>
    <div class="pillar"><?= icon('verified_user', true) ?> Verified profiles you can trust</div>
    <div class="pillar"><?= icon('lock', true) ?> Private, secure and discreet</div>
    <div class="pillar"><?= icon('favorite', true) ?> Real connections, not algorithms</div>
  </div>

  <!-- Form Side -->
  <div class="reg-panel">
    <div class="reg-box">
      <!-- Branded mobile header (clean, compact) -->
      <div class="auth-brand-mobile">
        <img src="<?= url('assets/img/logo.svg') ?>" alt="" width="32" height="32">
        <span style="font-family:var(--serif);font-size:18px;font-weight:700;color:var(--text)">Amour <em style="font-style:italic;color:var(--primary)">&amp;</em> Soul</span>
      </div>

      <div class="reg-eyebrow">Begin your journey</div>
      <h2>Create your intentional profile</h2>
      <p class="sub">Takes about 90 seconds. Free forever, no ghost towns.</p>

      <?php if ($err): ?><div class="flash err" style="margin:0 0 1rem;font-size:13px;padding:.6rem .9rem"><?= e($err) ?></div><?php endif; ?>

      <div class="step-dots" id="regDots"><i class="on"></i><i></i><i></i></div>

      <form method="post" enctype="multipart/form-data" id="regForm"><?= csrf_field() ?>

        <!-- STEP 1: Basics -->
        <div class="step" data-step="1">
          <div class="field" style="margin-bottom:.85rem">
            <label class="f" for="name">First name</label>
            <input class="input" id="name" name="name" required value="<?= $v('name') ?>" placeholder="e.g. Amina" autocomplete="given-name">
          </div>
          <div class="field" style="margin-bottom:.85rem">
            <label class="f" for="email">Email address</label>
            <input class="input" id="email" name="email" type="email" required value="<?= $v('email') ?>" placeholder="name@domain.com" autocomplete="email">
          </div>
          <div class="field" style="margin-bottom:.85rem">
            <label class="f" for="pw">Password <span class="muted small">(min 8 chars)</span></label>
            <input class="input" id="pw" name="password" type="password" minlength="8" required placeholder="At least 8 characters" autocomplete="new-password">
          </div>
          <div class="field" style="margin-bottom:.85rem">
            <label class="f" for="dob">Date of birth</label>
            <input class="input" id="dob" name="dob" type="date" required max="<?= date('Y-m-d', strtotime('-18 years')) ?>" value="<?= $v('dob') ?>">
          </div>
          <button type="button" class="btn btn-primary btn-block" data-next style="margin-top:.6rem;height:42px;font-size:14px;font-weight:700">Continue &rarr;</button>
        </div>

        <!-- STEP 2: Preferences -->
        <div class="step" data-step="2" hidden>
          <div class="field" style="margin-bottom:.85rem">
            <label class="f">I am a</label>
            <div class="opt-pill">
              <?php foreach (['woman'=>'👩 Woman','man'=>'👨 Man','nonbinary'=>'🌈 Non-binary'] as $k=>$l): ?>
                <label><input type="radio" name="gender" value="<?= $k ?>" <?= ($k === ($_GET['gender'] ?? 'woman')) ? 'checked' : '' ?>><span><?= $l ?></span></label>
              <?php endforeach; ?>
            </div>
          </div>
          <div class="field" style="margin-bottom:.85rem">
            <label class="f">I am looking for</label>
            <div class="opt-pill">
              <?php foreach (['woman'=>'Women','man'=>'Men','everyone'=>'Everyone'] as $k=>$l): ?>
                <label><input type="radio" name="seeking" value="<?= $k ?>" <?= ($k === (in_array($_GET['seeking'] ?? '', ['woman','man']) ? $_GET['seeking'] : 'everyone')) ? 'checked' : '' ?>><span><?= $l ?></span></label>
              <?php endforeach; ?>
            </div>
          </div>
          <div class="field" style="margin-bottom:.85rem">
            <label class="f" for="city">City</label>
            <select class="input" id="city" name="city">
              <?php foreach (CITIES as $c): ?><option <?= ($_GET['city'] ?? '') === $c ? 'selected' : '' ?>><?= $c ?></option><?php endforeach; ?>
            </select>
          </div>
          <div class="field" style="margin-bottom:.85rem">
            <label class="f" for="intent">What are you here for?</label>
            <select class="input" id="intent" name="intent">
              <?php foreach (INTENTS as $k=>$l): ?><option value="<?= $k ?>" <?= $k === (array_key_exists($_GET['intent'] ?? '', INTENTS) ? $_GET['intent'] : 'serious') ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?>
            </select>
          </div>
          <div class="row" style="gap:.6rem;margin-top:.6rem">
            <button type="button" class="btn btn-glass" data-prev style="height:42px;font-size:13.5px">&larr; Back</button>
            <button type="button" class="btn btn-primary grow" data-next style="height:42px;font-size:14px;font-weight:700">Continue &rarr;</button>
          </div>
        </div>

        <!-- STEP 3: Photo & Interests -->
        <div class="step" data-step="3" hidden>
          <div class="field" style="margin-bottom:.85rem">
            <label class="f">Pick up to 8 things you love</label>
            <div class="int-grid">
              <?php foreach (INTERESTS as $t): ?>
                <label><input type="checkbox" name="tags[]" value="<?= e($t) ?>"><span><?= e($t) ?></span></label>
              <?php endforeach; ?>
            </div>
          </div>
          <div class="field" style="margin-top:.85rem;margin-bottom:.85rem">
            <label class="f">Profile photo <span class="muted small">(optional)</span></label>
            <div class="photo-drop" id="photoDrop" onclick="document.getElementById('photo').click()">
              <img id="photoDropPreview" class="photo-drop-preview" src="<?= url('assets/img/logo.svg') ?>" alt="" style="opacity:.35;border:none">
              <div><?= icon('add_a_photo', true) ?> <b style="font-size:13px">Upload your best photo</b></div>
              <div class="muted small" style="margin-top:.2rem;font-size:11px">JPG, PNG up to 5MB · tap to browse</div>
              <input type="file" id="photo" name="photo" accept="image/*" onchange="
                var f=this.files[0]; if(!f) return;
                var r=new FileReader(); r.onload=function(ev){
                  var p=document.getElementById('photoDropPreview');
                  p.src=ev.target.result; p.style.opacity=1; p.style.border='3px solid var(--primary)';
                }; r.readAsDataURL(f);
              ">
            </div>
          </div>
          <div class="field" style="margin-bottom:.85rem">
            <label class="f" for="wa">WhatsApp <span class="muted small">(optional, never shown)</span></label>
            <input class="input" id="wa" name="whatsapp" placeholder="2547XXXXXXXX">
          </div>
          <label class="small muted row" style="margin:.8rem 0;align-items:flex-start;line-height:1.4;gap:.5rem;font-size:12px">
            <input type="checkbox" required style="margin-top:2px;flex:none">
            <span>I agree to be kind, honest and respectful in every conversation.</span>
          </label>
          <div class="row" style="gap:.6rem">
            <button type="button" class="btn btn-glass" data-prev style="height:42px;font-size:13.5px">&larr; Back</button>
            <button class="btn btn-primary grow" style="height:42px;font-size:14px;font-weight:700"><?= icon('check') ?> Create my profile</button>
          </div>
        </div>
      </form>

      <p class="small muted" style="margin-top:1.2rem;text-align:center;font-size:12.5px">
        Already have an account? <a href="<?= url('login.php') ?>" style="color:var(--primary);font-weight:700">Log in</a>
      </p>
    </div>
  </div>
</div>

<script>
(function(){
  const form = document.getElementById('regForm');
  const dots = document.getElementById('regDots').querySelectorAll('i');
  const steps = form.querySelectorAll('.step');
  let cur = 0;
  function goTo(n) {
    steps[cur].hidden = true; dots[cur].classList.remove('on'); dots[cur].classList.add('done');
    cur = n; steps[cur].hidden = false; dots[cur].classList.add('on'); dots[cur].classList.remove('done');
    window.scrollTo({top:0,behavior:'smooth'});
  }
  document.querySelectorAll('[data-next]').forEach(b => b.addEventListener('click', () => {
    if (!form.checkValidity()) { form.reportValidity(); return; }
    if (cur < steps.length - 1) goTo(cur + 1);
  }));
  document.querySelectorAll('[data-prev]').forEach(b => b.addEventListener('click', () => {
    if (cur > 0) { dots[cur].classList.remove('on','done'); steps[cur].hidden = true; cur--; steps[cur].hidden = false; dots[cur].classList.add('on'); dots[cur].classList.remove('done'); }
  }));
  form.addEventListener('change', e => {
    if (e.target.name === 'tags[]' && form.querySelectorAll('[name="tags[]"]:checked').length > 8) {
      e.target.checked = false;
      if (window.AS && AS.toast) AS.toast('You can pick up to 8 interests.');
    }
  });
})();
</script>
<?php require __DIR__ . '/includes/footer.php';

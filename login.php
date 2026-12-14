<?php
require_once __DIR__ . '/includes/bootstrap.php';
if (me()) redirect('dashboard.php');
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $rl = $_SESSION['login_rl'] ?? ['n' => 0, 't' => time()];
    if (time() - $rl['t'] > 600) $rl = ['n' => 0, 't' => time()];
    if ($rl['n'] >= 8) {
        $err = 'Too many login attempts. Please wait a few minutes and try again.';
    } else {
        $u = q('SELECT * FROM users WHERE email=?', [strtolower(trim($_POST['email'] ?? ''))])->fetch();
        if ($u && password_verify($_POST['password'] ?? '', $u['password_hash'])) {
            unset($_SESSION['login_rl']);
            session_regenerate_id(true); $_SESSION['uid'] = $u['id'];
            $h = (int)date('G'); $g = $h < 12 ? 'Good morning' : ($h < 17 ? 'Good afternoon' : 'Good evening');
            $first = explode(' ', $u['name'])[0]; $um = unread_messages((int)$u['id']);
            $ul = (int)q("SELECT COUNT(*) FROM swipes WHERE to_id=? AND action<>'pass' AND from_id NOT IN (SELECT to_id FROM swipes WHERE from_id=?)", [$u['id'], $u['id']])->fetchColumn();
            $bits = []; if ($um) $bits[] = $um . ' unread message' . ($um > 1 ? 's' : ''); if ($ul) $bits[] = $ul . ' new like' . ($ul > 1 ? 's' : '');
            $_SESSION['flash'] = ['welcome', 'Welcome back to Amour & Soul. ' . ($bits ? 'You have ' . implode(' and ', $bits) . ' waiting.' : 'Lovely to see you again.'), $g . ', ' . $first];
            redirect($u['role'] === 'admin' ? 'admin/index.php' : 'dashboard.php');
        }
        $rl['n']++; $_SESSION['login_rl'] = $rl;
        $err = 'That email and password do not match. Check both and try again.';
    }
}
$page = 'login'; $title = 'Log in';
require __DIR__ . '/includes/header.php'; ?>
<style>
.login-wrap{min-height:calc(100vh - 72px);display:flex;align-items:stretch;background:var(--bg)}
.login-hero{flex:1 1 480px;background:linear-gradient(160deg,#55001e 0%,#781232 55%,#9b2246 100%);display:flex;flex-direction:column;justify-content:center;padding:3rem 3.5rem;position:relative;overflow:hidden}
.login-hero::before{content:'';position:absolute;inset:0;background:url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.04'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");z-index:0}
.login-hero *{position:relative;z-index:1}
.login-hero .badge{display:inline-flex;align-items:center;gap:.5rem;background:rgba(255,255,255,.12);backdrop-filter:blur(8px);border:1px solid rgba(255,255,255,.2);border-radius:99px;padding:.45rem 1rem;font-size:12px;font-weight:700;color:#ffd9de;letter-spacing:.06em;text-transform:uppercase;margin-bottom:1.6rem}
.login-hero h1{font-family:var(--serif);font-size:clamp(28px,4vw,46px);color:#fff;line-height:1.15;margin:0 0 1.2rem;font-weight:700}
.login-hero h1 em{font-style:italic;color:#ffd59a}
.login-hero p{color:rgba(255,255,255,.75);font-size:15px;line-height:1.65;max-width:380px;margin:0 0 2rem}
.login-hero .pillar{display:flex;align-items:center;gap:.7rem;padding:.6rem .9rem;background:rgba(255,255,255,.1);border-radius:1rem;margin-bottom:.55rem;font-size:13px;font-weight:600;color:#fff}
.login-hero .pillar .material-symbols-outlined{font-variation-settings:'FILL' 1;color:#ffd59a;font-size:18px}
.login-panel{flex:1 1 480px;display:flex;align-items:center;justify-content:center;padding:2rem;background:var(--bg)}
.login-box{width:min(460px,100%);background:var(--card);border-radius:var(--r-lg);box-shadow:var(--sh3);padding:2.2rem 2rem;border:1px solid rgba(255,133,162,.18)}
.login-eyebrow{font-size:11.5px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:var(--primary);margin-bottom:.35rem}
.login-box h2{font-family:var(--serif);font-size:clamp(20px,3vw,26px);margin:0 0 .25rem;line-height:1.25}
.login-box .sub{font-size:13px;color:var(--text-2);margin-bottom:1.4rem;line-height:1.45}
.pw-wrap{position:relative;display:flex;align-items:center}
.pw-wrap input{padding-right:44px}
.pw-toggle{position:absolute;right:6px;background:none;border:none;color:var(--text-2);cursor:pointer;display:grid;place-items:center;width:32px;height:32px;border-radius:50%;transition:.2s}
.pw-toggle:hover{color:var(--primary);background:var(--tint)}
.auth-brand-mobile{display:none}
@media(max-width:860px){
  .login-hero{display:none!important}
  .login-wrap{min-height:auto;padding:1.2rem .85rem 3rem;justify-content:center;align-items:flex-start}
  .login-panel{padding:0;width:100%;max-width:440px;margin:0 auto}
  .login-box{padding:1.5rem 1.2rem;border-radius:var(--r-md);box-shadow:var(--sh2)}
  .auth-brand-mobile{display:flex;align-items:center;justify-content:center;gap:.6rem;margin-bottom:1.1rem}
  .login-box h2{font-size:20px!important}
  .login-box .sub{font-size:12.5px;margin-bottom:1.2rem}
  .login-box .field{margin-bottom:.9rem!important}
  .login-box .field>.f,.login-box .field label.f{font-size:12.5px!important;margin-bottom:.3rem!important}
  .login-box .input{font-size:14.5px!important;height:42px;padding:.55rem .85rem}
}
</style>

<div class="login-wrap">
  <!-- Hero Side (Desktop only) -->
  <div class="login-hero">
    <a class="side-logo" href="<?= url('index.php') ?>" style="display:inline-flex;align-items:center;gap:.7rem;text-decoration:none;margin-bottom:2rem">
      <img src="<?= url('assets/img/logo.svg') ?>" alt="" width="38" height="38">
      <span style="font-family:var(--serif);font-size:20px;color:#fff;font-weight:700">Amour <em style="font-style:italic;color:#ffd59a">&</em> Soul</span>
    </a>
    <div class="badge"><?= icon('favorite', true) ?> Welcome back to love</div>
    <h1>Pick up where<br>your heart left off,<br><em>beautifully.</em></h1>
    <p>Return to your sanctuary. Reconnect with sparks, heartfelt conversations, and meaningful Kenyan connections waiting for you.</p>
    <div class="pillar"><?= icon('chat_bubble', true) ?> Live conversations &amp; voice notes</div>
    <div class="pillar"><?= icon('verified_user', true) ?> Verified singles with authentic intentions</div>
    <div class="pillar"><?= icon('auto_awesome', true) ?> Fresh moments &amp; daily aura updates</div>
  </div>

  <!-- Form Side -->
  <div class="login-panel">
    <div class="login-box">
      <!-- Branded mobile header (clean, compact) -->
      <div class="auth-brand-mobile">
        <img src="<?= url('assets/img/logo.svg') ?>" alt="" width="32" height="32">
        <span style="font-family:var(--serif);font-size:18px;font-weight:700;color:var(--text)">Amour <em style="font-style:italic;color:var(--primary)">&amp;</em> Soul</span>
      </div>

      <div class="login-eyebrow">Welcome back</div>
      <h2>Log in to your profile</h2>
      <p class="sub">Enter your email and password to access your sparks.</p>

      <?php if ($err): ?><div class="flash err" style="margin:0 0 1rem;font-size:13px;padding:.6rem .9rem"><?= e($err) ?></div><?php endif; ?>

      <form method="post" id="loginForm"><?= csrf_field() ?>
        <div class="field" style="margin-bottom:1rem">
          <label class="f" for="loginEmail" style="display:block;font-size:13px;font-weight:700;margin-bottom:.4rem">Email address</label>
          <input class="input" id="loginEmail" name="email" type="email" required autocomplete="email" value="<?= e($_POST['email'] ?? '') ?>" placeholder="name@domain.com">
        </div>

        <div class="field" style="margin-bottom:1.2rem">
          <div class="row between" style="margin-bottom:.4rem">
            <label class="f" for="loginPassword" style="font-size:13px;font-weight:700;margin:0">Password</label>
            <a href="<?= url('contact.php') ?>" class="muted small" style="text-decoration:none;font-weight:600;font-size:12px">Need help?</a>
          </div>
          <div class="pw-wrap">
            <input class="input" id="loginPassword" name="password" type="password" required autocomplete="current-password" placeholder="Enter your password">
            <button type="button" class="pw-toggle" id="pwToggleBtn" aria-label="Toggle password visibility" title="Show/Hide password">
              <?= icon('visibility') ?>
            </button>
          </div>
        </div>

        <button type="submit" class="btn btn-primary btn-block" style="height:44px;font-size:14.5px;font-weight:700;display:flex;align-items:center;justify-content:center;gap:.5rem">
          Log in &rarr;
        </button>
      </form>

      <p class="small muted" style="margin-top:1.3rem;text-align:center;font-size:12.5px">
        New to Amour &amp; Soul? <a href="<?= url('register.php') ?>" style="color:var(--primary);font-weight:700">Create your profile</a>
      </p>
    </div>
  </div>
</div>

<script>
(function(){
  // Password show/hide toggle
  const pwInput = document.getElementById('loginPassword');
  const toggleBtn = document.getElementById('pwToggleBtn');
  if (pwInput && toggleBtn) {
    toggleBtn.addEventListener('click', () => {
      const isPass = pwInput.type === 'password';
      pwInput.type = isPass ? 'text' : 'password';
      toggleBtn.innerHTML = isPass ? '<?= icon('visibility_off') ?>' : '<?= icon('visibility') ?>';
    });
  }
})();
</script>

<?php require __DIR__ . '/includes/footer.php';

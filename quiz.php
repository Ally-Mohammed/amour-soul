<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/cards.php';
$me = require_login(); $page = 'quiz'; $title = 'Compatibility quiz';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach (QUIZ as $i => $_) { $a = (int)($_POST['a'][$i] ?? -1); if ($a >= 0 && $a < 4) q('REPLACE INTO quiz_answers (user_id,qid,answer) VALUES (?,?,?)', [$me['id'], $i, $a]); }
    $_SESSION['flash'] = ['ok', 'Your compatibility scores just got sharper.', 'Quiz saved']; redirect('quiz.php?done=1');
}
$mine = quiz_answers($me['id']); $done = !empty($_GET['done']) && count($mine) >= 3;
$top = [];
if ($done) {
    [$w, $p] = eligible_sql_quiz($me);
    foreach (q("SELECT u.* FROM users u WHERE $w", $p)->fetchAll() as $u) { $c = compat($me, $u); if ($c['quiz'] !== null) $top[] = [$u, $c]; }
    usort($top, fn($a, $b) => $b[1]['quiz'] <=> $a[1]['quiz']); $top = array_slice($top, 0, 4);
}
function eligible_sql_quiz(array $me): array { require_once __DIR__ . '/includes/cards.php'; return eligible_sql($me); }
require __DIR__ . '/includes/header.php'; ?>
<div class="auth" style="align-items:start;padding-top:2rem"><div style="width:min(620px,100%)">
<?php if ($done): ?>
  <div class="card pad-lg" style="text-align:center"><div class="eyebrow">Quiz complete</div><h1 class="h-lg" style="margin:.3rem 0">Your most in-sync members</h1><p class="muted">Based on how you answered the same questions.</p></div>
  <div style="margin-top:1rem"><?php foreach ($top as [$u, $c]): ?><a class="rowitem" style="padding:.9rem;background:var(--card);box-shadow:var(--sh1)" href="<?= url('user.php?id=' . $u['id']) ?>"><?= avatar($u, 52) ?><div class="grow"><b><?= e(explode(' ', $u['name'])[0]) ?>, <?= age($u['dob']) ?></b><div class="muted small"><?= e($u['city']) ?> · <?= $c['quiz'] ?>% quiz match</div></div><span class="spark"><?= $c['total'] ?>%</span></a><?php endforeach; ?>
  <?php if (!$top): ?><div class="card empty">Nobody else has taken the quiz yet. Invite friends.</div><?php endif; ?></div>
  <p style="text-align:center;margin-top:1.2rem"><a class="btn btn-primary" href="<?= url('discover.php') ?>">Back to Discover</a> <a class="btn btn-glass" href="<?= url('quiz.php') ?>">Retake</a></p>
<?php else: ?>
  <form method="post" id="quiz" class="card pad-lg"><?= csrf_field() ?>
    <div class="row between"><div class="eyebrow">Compatibility quiz</div><span class="muted small" id="qn">1 / <?= count(QUIZ) ?></span></div>
    <div class="steps" style="margin:.8rem 0"><?php foreach (QUIZ as $i => $_): ?><i class="<?= $i === 0 ? 'on' : '' ?>"></i><?php endforeach; ?></div>
    <?php foreach (QUIZ as $i => [$qq, $opts]): ?><div class="qstep" data-i="<?= $i ?>" <?= $i ? 'hidden' : '' ?>><h2 class="h-md" style="margin-bottom:1rem"><?= e($qq) ?></h2>
      <div style="display:grid;gap:.6rem"><?php foreach ($opts as $k => $o): ?><label class="opt"><input type="radio" name="a[<?= $i ?>]" value="<?= $k ?>" <?= ($mine[$i] ?? -1) === $k ? 'checked' : '' ?>><span style="text-align:left;padding:.9rem 1.2rem"><?= e($o) ?></span></label><?php endforeach; ?></div></div><?php endforeach; ?>
    <div class="row" style="margin-top:1.2rem"><button type="button" class="btn btn-glass" id="qprev" hidden>Back</button><button type="button" class="btn btn-primary grow" id="qnext">Next</button></div>
  </form>
  <script>
  (()=>{const st=[...document.querySelectorAll('.qstep')],bars=[...document.querySelectorAll('.steps i')],n=st.length;let c=0;const nx=document.getElementById('qnext'),pv=document.getElementById('qprev');
  const show=i=>{c=i;st.forEach((s,k)=>s.hidden=k!==i);bars.forEach((b,k)=>b.classList.toggle('on',k<=i));document.getElementById('qn').textContent=(i+1)+' / '+n;pv.hidden=i===0;nx.textContent=i===n-1?'Finish quiz':'Next';};
  nx.onclick=()=>{if(!st[c].querySelector('input:checked'))return AS.toast('Pick the answer closest to you.');if(c===n-1)document.getElementById('quiz').submit();else show(c+1)};
  pv.onclick=()=>show(c-1);st.forEach((s,i)=>s.addEventListener('change',()=>setTimeout(()=>{if(i<n-1)show(i+1)},220)));})();
  </script>
<?php endif; ?></div></div>
<?php require __DIR__ . '/includes/footer.php';

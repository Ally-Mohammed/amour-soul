<?php
require_once __DIR__ . '/bootstrap.php';
$user = me();
$page = $page ?? '';
$title = ($title ?? 'Where authentic chemistry meets soulful connections') . ' Â· ' . APP_NAME;
$nm = $user ? unread_messages($user['id']) : 0;
$nn = $user ? unread_notifs($user['id']) : 0;
$shell = $user && !in_array($page, ['home', 'login', 'register'], true);
$nl = $shell ? (int)q("SELECT COUNT(*) FROM swipes WHERE to_id=? AND action<>'pass' AND from_id NOT IN (SELECT to_id FROM swipes WHERE from_id=?)", [$user['id'], $user['id']])->fetchColumn() : 0;
$TITLES = ['dashboard' => 'Dashboard', 'discover' => 'Discover', 'matches' => 'Matches', 'messages' => 'Messages', 'feed' => 'Social feed', 'insights' => 'Insights', 'quiz' => 'Compatibility quiz', 'profile' => 'My profile', 'vip' => 'VIP membership', 'contact' => 'Contact us', 'info' => 'Help and policies', 'admin' => 'Admin'];
$topTitle = $topTitle ?? ($TITLES[$page] ?? '');
$NAV = [['Menu', [['dashboard.php', 'Dashboard', 'space_dashboard', 'dashboard', 0], ['discover.php', 'Discover', 'explore', 'discover', 0], ['matches.php', 'Matches', 'favorite', 'matches', $nl], ['messages.php', 'Messages', 'chat_bubble', 'messages', $nm], ['feed.php', 'Social feed', 'auto_awesome_mosaic', 'feed', 0]]],
        ['Grow', [['insights.php', 'Insights', 'monitoring', 'insights', 0], ['quiz.php', 'Compatibility quiz', 'psychology', 'quiz', 0]]],
        ['Account', [['profile.php', 'My profile', 'person', 'profile', 0], ['vip.php', 'VIP membership', 'workspace_premium', 'vip', 0], ['contact.php', 'Help and contact', 'support_agent', 'contact', 0]]]];
?><!doctype html>
<html lang="en" data-theme="<?= e($user['theme'] ?? 'light') ?>">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<script>document.documentElement.classList.add("js");try{if(!localStorage.getItem("as-visited")||/[?&]preload=1/.test(location.search))document.documentElement.classList.add("preload")}catch(e){}</script>
<title><?= e($title) ?></title>
<meta name="theme-color" content="#781232"><link rel="manifest" href="<?= url('manifest.webmanifest') ?>"><link rel="icon" href="<?= url('assets/img/logo.svg') ?>" type="image/svg+xml"><link rel="apple-touch-icon" href="<?= url('assets/img/icon.svg') ?>">
<style>@view-transition{navigation:auto}</style>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400..700;1,400..700&family=Plus+Jakarta+Sans:wght@400..800&display=swap" rel="stylesheet" media="print" onload="this.media='all'">
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@300..600,0..1&display=block" rel="stylesheet" media="print" onload="this.media='all'">
<noscript><link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400..700;1,400..700&family=Plus+Jakarta+Sans:wght@400..800&display=swap" rel="stylesheet"><link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@300..600,0..1&display=block" rel="stylesheet"></noscript>
<link rel="stylesheet" href="<?= url('assets/css/style.css') ?>?v=35">
<script>try{var t=localStorage.getItem('as-theme');if(t)document.documentElement.dataset.theme=t}catch(e){}</script>
</head>
<body class="<?= $shell ? 'has-shell' : '' ?>" data-base="<?= e(BASE_URL) ?>" data-csrf="<?= csrf() ?>" data-uid="<?= (int)($user['id'] ?? 0) ?>" data-flush="<?= !empty($_SESSION['flush']) ? 1 : 0 ?>">
<div id="preloader" role="status" aria-live="polite" aria-label="Loading Amour and Soul">
  <div class="pl-ring"><img src="<?= url('assets/img/logo.svg') ?>" alt="" width="62" height="62"></div>
  <div class="pl-name">Amour <em class="amp">&amp;</em> Soul</div>
  <div class="pl-tag">Finding your spark</div>
  <div class="pl-bar"><i></i></div>
</div>
<script>(function(){var p=document.getElementById("preloader");if(!p)return;var t0=Date.now(),fin=false;function done(){if(fin)return;fin=true;p.classList.add("hide");document.documentElement.classList.remove("preload");try{localStorage.setItem("as-visited","1")}catch(e){}setTimeout(function(){p.remove()},700)}function go(){setTimeout(done,Math.max(0,1300-(Date.now()-t0)))}function ready(){var f=document.fonts&&document.fonts.ready?Promise.race([document.fonts.ready,new Promise(function(r){setTimeout(r,3500)})]):Promise.resolve();f.then(go)}if(document.readyState==="complete")ready();else window.addEventListener("load",ready);setTimeout(done,8000)})();</script>
<?php unset($_SESSION['flush']); if (!empty($_SESSION['flash'])): $_fl = $_SESSION['flash']; unset($_SESSION['flash']); ?>
  <script>window.__flash = <?= json_encode([$_fl[0] ?? 'ok', $_fl[1] ?? '', $_fl[2] ?? ''], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>;</script>
<?php endif; ?>
<?php if ($shell): ?>
<div class="app">
  <aside class="side" id="side" aria-label="Main navigation">
    <a class="side-logo" href="<?= url('dashboard.php') ?>"><img class="logo-mark" src="<?= url('assets/img/logo.svg') ?>" alt="" width="34" height="34"><span>Amour <em class="amp">&amp;</em> Soul</span></a>
    <nav class="side-nav">
      <?php foreach ($NAV as [$_ns, $_ni]): ?>
        <div class="side-sec"><?= $_ns ?></div>
        <?php foreach ($_ni as [$_nf, $_nl, $_nic, $_nk, $_nn]): ?>
          <a href="<?= url($_nf) ?>" class="side-link <?= $page === $_nk ? 'on' : '' ?>" title="<?= e($_nl) ?>"><?= icon($_nic, $page === $_nk) ?><span class="lbl"><?= e($_nl) ?></span><?php if ($_nn): ?><span class="badge"><?= $_nn ?></span><?php endif; ?></a>
        <?php endforeach; ?>
      <?php endforeach; ?>
      <?php if ($user['role'] === 'admin'): ?><div class="side-sec">Admin</div><a href="<?= url('admin/index.php') ?>" class="side-link <?= $page === 'admin' ? 'on' : '' ?>" title="Admin"><?= icon('shield_person') ?><span class="lbl">Admin dashboard</span></a><?php endif; ?>
    </nav>
    <div class="side-foot">
      <?php if (!$user['is_vip']): ?><a class="side-upgrade" href="<?= url('vip.php') ?>"><?= icon('workspace_premium', true) ?><span class="lbl"><b>Go VIP</b><small>See who likes you</small></span></a><?php endif; ?>
      <div class="side-user"><?= avatar($user, 40) ?><div class="lbl grow"><b><?= e($user['name']) ?></b><small><?= $user['is_vip'] ? 'VIP member' : 'Free member' ?></small></div>
        <a class="side-out" href="<?= url('logout.php') ?>" title="Sign out" aria-label="Sign out" data-confirm-title="Sign out?" data-confirm="You will need to log in again to see your matches and messages." data-confirm-btn="Sign out" data-confirm-icon="logout"><?= icon('logout') ?></a></div>
    </div>
  </aside>
  <div class="side-back" id="sideBack"></div>
  <div class="app-main">
    <header class="topbar">
      <button class="icon-btn hide-d" data-side-toggle aria-label="Open menu"><?= icon('menu') ?></button>
      <div class="top-title"><?= e($topTitle) ?></div>
      <button class="search-pill hide-s" data-search aria-label="Search members, cities and interests">
        <?= icon('search', false, 'search-pill-lead') ?>
        <span class="search-pill-txt">Search members, cities, interests...</span>
        <span class="search-pill-btn">Search</span>
      </button>
      <div class="top-tools">
        <button class="icon-btn show-s-only hide-xs" data-search aria-label="Search members"><?= icon('search') ?></button>
        <button class="icon-btn hide-xs" data-theme-toggle title="Dark or light" aria-label="Toggle theme"><span class="material-symbols-outlined ti-ic">dark_mode</span></button>
        <div class="pop"><button class="icon-btn" id="bellBtn" aria-label="Notifications"><?= icon('notifications') ?><?php if ($nn): ?><span class="dot"></span><?php endif; ?></button>
          <div class="menu notif-menu" id="bellMenu"><div class="notif-head"><b>Notifications</b><div class="row" style="gap:.4rem"><button type="button" class="notif-mark" id="notifMarkRead" hidden>Mark as read</button><button type="button" class="icon-btn notif-close" aria-label="Close"><?= icon('close') ?></button></div></div><div class="notif-list"><div class="muted small" style="padding:1rem;text-align:center">Loading...</div></div></div></div>
        <div class="pop"><button id="meBtn" aria-label="Account menu"><?= avatar($user, 40) ?></button>
          <div class="menu" id="meMenu"><div style="padding:.6rem .8rem"><b><?= e($user['name']) ?></b><div class="muted small"><?= e($user['email']) ?></div></div>
            <a href="<?= url('profile.php') ?>"><?= icon('person') ?>My profile</a><a href="<?= url('vip.php') ?>"><?= icon('workspace_premium') ?>VIP membership</a><a href="<?= url('contact.php') ?>"><?= icon('support_agent') ?>Help and contact</a>
            <button class="show-xs" data-search><?= icon('search') ?>Search members</button><button class="show-xs" data-theme-toggle><span class="material-symbols-outlined ti-ic">dark_mode</span>Dark or light mode</button>
            <a href="<?= url('logout.php') ?>" data-confirm-title="Sign out?" data-confirm="You will need to log in again to see your matches and messages." data-confirm-btn="Sign out" data-confirm-icon="logout"><?= icon('logout') ?>Sign out</a></div></div>
      </div>
    </header>
    <main class="app-content">
<?php else: ?>
<header class="nav"><div class="wrap">
  <a class="logo" href="<?= url('index.php') ?>"><img class="logo-mark" src="<?= url('assets/img/logo.svg') ?>" alt="" width="34" height="34"><span>Amour <em class="amp">&amp;</em> Soul</span></a>
  <nav class="nav-links">
    <a href="<?= url('index.php') ?>" class="<?= $page === 'home' ? 'on' : '' ?>">Home</a><a href="<?= url('index.php#how') ?>">How it works</a><a href="<?= url('index.php#vip') ?>">VIP</a><a href="<?= url('safety.php') ?>">Safety</a><a href="<?= url('contact.php') ?>">Contact</a>
  </nav>
  <div class="nav-tools">
    <button class="icon-btn hide-xs" data-theme-toggle title="Dark or light" aria-label="Toggle theme"><span class="material-symbols-outlined ti-ic">dark_mode</span></button>
    <a class="btn btn-glass btn-sm" href="<?= url('login.php') ?>">Log in</a>
    <a class="btn btn-primary btn-sm hide-xs" href="<?= url('register.php') ?>">Join free</a>
    <div class="pop hide-d"><button class="icon-btn" id="burgerBtn" aria-label="Open menu" aria-haspopup="true"><?= icon('menu') ?></button>
      <div class="menu" id="burgerMenu"><a href="<?= url('index.php') ?>"><?= icon('home') ?>Home</a><a href="<?= url('index.php#how') ?>"><?= icon('route') ?>How it works</a><a href="<?= url('index.php#vip') ?>"><?= icon('workspace_premium') ?>VIP</a><a href="<?= url('safety.php') ?>"><?= icon('shield_with_heart') ?>Safety</a><a href="<?= url('contact.php') ?>"><?= icon('mail') ?>Contact us</a>
        <button data-theme-toggle><span class="material-symbols-outlined ti-ic">dark_mode</span>Dark or light mode</button><a href="<?= url('register.php') ?>" style="background:var(--primary);color:#fff;justify-content:center"><?= icon('person_add') ?>Join free</a></div></div>
  </div>
</div></header>
<main>
<?php endif; ?>





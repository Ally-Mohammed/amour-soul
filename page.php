<?php
require_once __DIR__ . '/includes/bootstrap.php';
$user = me(); $page = 'info';
$P = [
 'safety' => ['Safety guidelines', 'shield_with_heart', [
   ['Before you meet', 'Talk on Amour & Soul first. Use voice notes to get a feel for the person, and trust your instincts if something feels off. Never send money, M-Pesa codes or personal documents to someone you have not met.'],
   ['Your first date', 'Meet in a busy public place, tell a friend where you are going, and arrange your own transport. Use Safe date share in any chat to give a trusted friend a live check-in link.'],
   ['Protect your details', 'Your phone number stays hidden until both of you agree to move to WhatsApp. You can revoke that at any time.'],
   ['If something feels wrong', 'Use Report on a profile or chat. Our team reviews reports quickly. In an emergency in Kenya, call 999 or 112.']]],
 'wellbeing' => ['Emotional well-being pledge', 'self_improvement', [
   ['Kindness first', 'We ask every member to treat others with honesty, patience and respect, including when they are not interested.'],
   ['Rejection is normal', 'Not every spark becomes a match. Take breaks, mute conversations and protect your peace. You are never obliged to reply.'],
   ['No pressure', 'Pace is personal. Nobody should push you for photos, money or meetings before you are ready.']]],
 'privacy' => ['Privacy policy', 'lock', [
   ['Who we are', 'Amour & Soul is a dating community for people in Kenya. This policy explains what personal information we collect, why we collect it, and the choices you have. Last updated: ' . date('F Y') . '.'],
   ['What we collect', 'Information you give us: your name, email, date of birth, gender, city, photos, voice intros, interests, quiz answers, messages, posts and any WhatsApp number you add. Information from your use of the site: which profiles you like, pass or view, your login sessions, and basic device and browser details used to keep the service secure.'],
   ['How we use it', 'To create your profile, show you to compatible members, calculate compatibility, deliver messages and notifications, process VIP payments, prevent fraud and abuse, and improve the service. We do not sell your personal data.'],
   ['Who can see what', 'Your profile, photos and interests are visible to other members. Your email, date of birth and password are never shown. Your phone number stays private until both you and a match agree to exchange numbers, and you can revoke that at any time. Chats are visible only to the two people in them and, where a report is made, to our safety team.'],
   ['M-Pesa and WhatsApp', 'When you pay for VIP we store the M-Pesa confirmation code you submit so we can confirm your payment. If you choose to send that code on WhatsApp, WhatsApp handles that message under its own privacy policy.'],
   ['Cookies and storage', 'We use a session cookie to keep you logged in and a security token to protect forms. Your browser also stores small preferences, such as light or dark mode, on your device. We do not use advertising cookies.'],
   ['How long we keep data', 'We keep your information while your account is active. When you delete your account, your profile, photos, messages and matches are removed. Limited records may be kept where the law requires, or to handle a safety report.'],
   ['Your rights', 'You can edit your profile at any time, block or report members, mute conversations, and delete your account from your profile page. You can also contact us to ask what we hold about you or to correct it.'],
   ['Age limit', 'Amour & Soul is only for people aged 18 and over. If we learn that someone under 18 has joined, we will remove the account.'],
   ['Security', 'Passwords are stored using strong one-way hashing, forms are protected against forgery, and uploaded files are checked. No online service can promise perfect security, so please use a unique password and tell us if you notice anything suspicious.'],
   ['Contact us', 'Questions about privacy? Use the contact page and choose "Account help", or write to ' . CONTACT_EMAIL . '.']]],
 'consent' => ['Consent & verification', 'verified_user', [
   ['Photo verification', 'Members can upload a selfie that our team compares with their profile photos. Verified members get a tick.'],
   ['Consent in conversation', 'Both people must like each other before chat opens. Sharing numbers, photos and meeting plans always needs a clear yes from both sides.']]],
 'terms' => ['Terms of use', 'gavel', [
   ['Agreeing to these terms', 'By creating an account or using Amour & Soul you agree to these terms and to our privacy policy and member conduct rules.'],
   ['Who can join', 'You must be 18 or older, legally able to enter this agreement, and provide truthful information. One person may hold one account. You are responsible for keeping your password safe.'],
   ['Acceptable use', 'No harassment, hate speech, threats, scams, impersonation, fake profiles, explicit content, or commercial solicitation. Do not ask other members for money. We may warn, suspend or remove accounts that break these rules.'],
   ['Your content', 'You keep ownership of the photos and text you post, and you give us permission to display them to other members as part of the service. Only upload content you have the right to share.'],
   ['VIP membership and payments', 'VIP is paid by M-Pesa and is activated after we confirm your payment code. Memberships are not refundable once activated, except where the law requires. We may change prices with notice.'],
   ['Safety and meeting people', 'We verify photos and moderate reports, but we cannot guarantee anyone\'s identity or behaviour. Follow our safety guidelines when you meet someone in person.'],
   ['Ending your account', 'You can delete your account at any time from your profile page. We may suspend or end accounts that break these terms.'],
   ['Changes and contact', 'We may update these terms from time to time and will post the new version here. Questions? Visit the contact page.']]],
 'conduct' => ['Member conduct', 'diversity_1', [
   ['Be real', 'Use your own photos and honest details.'],['Be respectful', 'Disagree kindly. Accept a no gracefully.'],['Be safe', 'Report suspicious behaviour so we can protect everyone.']]],
 'about' => ['About Amour & Soul', 'favorite', [
   ['Our idea', 'Amour & Soul is an intentional dating space for people in Kenya who want real connection: verified profiles, voice intros, shared values and conversations that matter.'],
   ['Built locally', 'Made in Kenya, with M-Pesa payments and cities from Mombasa to Nairobi to Kisumu in mind.']]],
];
$key = $PAGE_KEY ?? ($_GET['p'] ?? 'about'); if (!isset($P[$key])) $key = 'about';
[$ttl, $ic, $secs] = $P[$key]; $title = $ttl;
require __DIR__ . '/includes/header.php'; ?>
<div class="wrap" style="padding:2rem 1rem;max-width:820px">
  <div class="row" style="flex-wrap:wrap;margin-bottom:1.2rem"><?php foreach ($P as $k => $v): ?><a class="chip chip-btn <?= $k === $key ? 'on' : '' ?>" href="<?= url($k . '.php') ?>"><?= e($v[0]) ?></a><?php endforeach; ?></div>
  <div class="card pad-lg"><div class="row"><span class="orb big"><?= icon($ic, true) ?></span><h1 class="h-lg"><?= e($ttl) ?></h1></div>
    <?php foreach ($secs as [$h, $t]): ?><h2 class="h-sm" style="margin:1.6rem 0 .4rem"><?= e($h) ?></h2><p class="muted" style="line-height:1.7"><?= e($t) ?></p><?php endforeach; ?>
    <p class="small muted" style="margin-top:2rem">Questions? <a style="color:var(--primary);font-weight:700" href="<?= url('contact.php') ?>">Contact us</a>.</p></div>
</div>
<?php require __DIR__ . '/includes/footer.php';

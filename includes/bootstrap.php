<?php
require_once __DIR__ . '/../config/config.php';
ini_set('display_errors', DEBUG ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', 'php://stderr');
error_reporting(E_ALL);
set_exception_handler(function (Throwable $ex) {
    error_log('[AmourSoul] ' . $ex::class . ': ' . $ex->getMessage() . ' in ' . $ex->getFile() . ':' . $ex->getLine());
    if (!headers_sent()) http_response_code(500);
    echo DEBUG ? ('<pre>' . htmlspecialchars((string)$ex) . '</pre>') : '<h2 style="font-family:sans-serif">Service temporarily unavailable.</h2><p style="font-family:sans-serif">Please check back shortly.</p>';
    exit;
});
date_default_timezone_set('Africa/Nairobi');
$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => $isHttps]);

function db(): PDO {
    static $pdo = null;
    if ($pdo) return $pdo;
    $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
    $opts = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];
    if (DB_SSL || (!in_array(DB_HOST, ['127.0.0.1', 'localhost', '::1'], true) && !str_starts_with(DB_HOST, '192.168.'))) {
        $ca = null;
        foreach (['/etc/ssl/certs/ca-certificates.crt', '/etc/pki/tls/certs/ca-bundle.crt', '/etc/ssl/cert.pem'] as $cand) {
            if (is_file($cand)) { $ca = $cand; break; }
        }
        $caVal = $ca ?? true;
        if (defined('Pdo\Mysql::ATTR_SSL_CA')) {
            $opts[\Pdo\Mysql::ATTR_SSL_CA] = $caVal;
            $opts[\Pdo\Mysql::ATTR_SSL_VERIFY_SERVER_CERT] = false;
        } else {
            $opts[1009] = $caVal;
            $opts[1014] = false;
        }
    }
    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $opts);
        $pdo->exec("SET time_zone = '+03:00'");
    } catch (Throwable $e) {
        error_log('[AmourSoul DB] ' . $e->getMessage());
        http_response_code(500);
        die('<h2 style="font-family:sans-serif">Service temporarily unavailable.</h2><p style="font-family:sans-serif">Please check back shortly.</p>');
    }
    return $pdo;
}

if (session_status() === PHP_SESSION_NONE && php_sapi_name() !== 'cli') {
    if (!in_array(DB_HOST, ['localhost', '127.0.0.1', '::1'], true)) {
        // Persist PHP sessions in MySQL across serverless Vercel invocations
        class DbSessionHandler implements SessionHandlerInterface {
            public function open(string $path, string $name): bool {
                try {
                    db()->exec('CREATE TABLE IF NOT EXISTS php_sessions (id VARCHAR(128) PRIMARY KEY, data MEDIUMTEXT NOT NULL, ts INT UNSIGNED NOT NULL, INDEX (ts)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
                    return true;
                } catch (Throwable $e) { return false; }
            }
            public function close(): bool { return true; }
            public function read(string $id): string|false {
                $r = q('SELECT data FROM php_sessions WHERE id=?', [$id])->fetchColumn();
                return $r !== false ? (string)$r : '';
            }
            public function write(string $id, string $data): bool {
                q('REPLACE INTO php_sessions (id,data,ts) VALUES (?,?,?)', [$id, $data, time()]);
                return true;
            }
            public function destroy(string $id): bool {
                q('DELETE FROM php_sessions WHERE id=?', [$id]);
                return true;
            }
            public function gc(int $max_lifetime): int|false {
                return q('DELETE FROM php_sessions WHERE ts < ?', [time() - $max_lifetime])->rowCount();
            }
        }
        session_set_save_handler(new DbSessionHandler(), true);
    } else {
        $sp = session_save_path();
        if (empty($sp) || !is_writable($sp)) @session_save_path(sys_get_temp_dir());
    }
    @session_start();
}
if (!headers_sent()) {
    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
}
function q(string $sql, array $p = []): PDOStatement { $s = db()->prepare($sql); $s->execute($p); return $s; }
function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function url(string $p = ''): string { return BASE_URL . '/' . ltrim($p, '/'); }
function redirect(string $p): void { header('Location: ' . url($p)); exit; }

/* ---------- CSRF ---------- */
function csrf(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(16)); }
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . csrf() . '">'; }
function csrf_check(): void {
    $t = $_POST['csrf'] ?? ($_SERVER['HTTP_X_CSRF'] ?? '');
    if (!hash_equals(csrf(), (string)$t)) { http_response_code(419); die('Session expired. Go back and refresh.'); }
}

/* ---------- Auth ---------- */
function me(): ?array {
    static $u = false;
    if ($u !== false) return $u;
    if (empty($_SESSION['uid'])) return $u = null;
    $u = q('SELECT * FROM users WHERE id=?', [$_SESSION['uid']])->fetch() ?: null;
    if ($u) {
        q('UPDATE users SET last_active=NOW() WHERE id=?', [$u['id']]);
        if ($u['is_vip'] && $u['vip_until'] && strtotime($u['vip_until']) < time()) {
            q('UPDATE users SET is_vip=0 WHERE id=?', [$u['id']]); $u['is_vip'] = 0;
        }
    }
    return $u;
}
function require_login(): array { $u = me(); if (!$u) redirect('login.php'); return $u; }
function require_admin(): array { $u = require_login(); if ($u['role'] !== 'admin') { http_response_code(403); die('Admins only.'); } return $u; }

/* ---------- Helpers ---------- */
function age(string $dob): int {
    $d = date_create($dob);
    return $d ? (int)date_diff($d, date_create('today'))->y : 0;
}
function time_ago(string $ts): string {
    $d = time() - strtotime($ts);
    if ($d < 60) return 'just now';
    if ($d < 3600) return floor($d / 60) . 'm ago';
    if ($d < 86400) return floor($d / 3600) . 'h ago';
    if ($d < 172800) return 'Yesterday';
    return date('M j', strtotime($ts));
}
function is_online(string $last): bool { return time() - strtotime($last) < 300; }
function intent_label(string $i): string {
    return ['marriage' => 'Marriage minded', 'serious' => 'Serious romance', 'casual' => 'Casual to serious', 'friendship' => 'Soulful friendship', 'new_in_town' => 'New in town'][$i] ?? $i;
}
const AVATAR_TONES = [['#781232','#ff85a2'],['#a03a57','#e07a5f'],['#55001e','#ff809a'],['#6f2410','#f58b6f'],['#851d3b','#ffb2be'],['#3c2c33','#ff85a2']];
const DEFAULT_AVATARS = [
    2 => 'https://images.unsplash.com/photo-1500648767791-00dcc994a43e?auto=format&fit=crop&w=400&q=80', // Admin
    3 => 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&w=400&q=80', // Amina Hassan
    4 => 'https://images.unsplash.com/photo-1524504388940-b1c1722653e1?auto=format&fit=crop&w=400&q=80', // Wanjiru Kamau
    5 => 'https://images.unsplash.com/photo-1517841905240-472988babdf9?auto=format&fit=crop&w=400&q=80', // Zawadi Otieno
    6 => 'https://images.unsplash.com/photo-1531746020798-e6953c6e8e04?auto=format&fit=crop&w=400&q=80', // Faith Achieng
    7 => 'https://images.unsplash.com/photo-1529626455594-4ff0802cfb7e?auto=format&fit=crop&w=400&q=80', // Neema Mwangi
    8 => 'https://images.unsplash.com/photo-1508214751196-bcfd4ca60f91?auto=format&fit=crop&w=400&q=80', // Salma Said
    9 => 'https://images.unsplash.com/photo-1506794778202-cad84cf45f1d?auto=format&fit=crop&w=400&q=80', // Brian Mutua
    10 => 'https://images.unsplash.com/photo-1519085360753-af0119f7cbe7?auto=format&fit=crop&w=400&q=80', // Hassan Bakari
    11 => 'https://images.unsplash.com/photo-1501196354995-cbb51c65aaea?auto=format&fit=crop&w=400&q=80', // Kevin Otieno
    12 => 'https://images.unsplash.com/photo-1492562080023-ab3db95bfbce?auto=format&fit=crop&w=400&q=80', // Joseph Kariuki
    13 => 'https://images.unsplash.com/photo-1522075469751-3a6694fb2f61?auto=format&fit=crop&w=400&q=80', // Idris Juma
    14 => 'https://images.unsplash.com/photo-1480429370139-e0132c086e2a?auto=format&fit=crop&w=400&q=80', // Daniel Kiprop
];
function photo_url(?array $u): ?string {
    if (!$u) return null;
    $p = trim((string)($u['photo'] ?? ''));
    if ($p !== '') {
        if (str_starts_with($p, 'http://') || str_starts_with($p, 'https://') || str_starts_with($p, '//') || str_starts_with($p, 'data:image/')) {
            return $p;
        }
        $local = __DIR__ . '/../uploads/avatars/' . $p;
        if (is_file($local)) {
            return url('uploads/avatars/' . $p);
        }
    }
    $id = (int)($u['id'] ?? 0);
    if (isset(DEFAULT_AVATARS[$id])) {
        return DEFAULT_AVATARS[$id];
    }
    return null;
}
/** Avatar: uploaded photo, otherwise a warm gradient with initials. */
function avatar(array $u, int $size = 44, string $cls = ''): string {
    $s = 'width:' . $size . 'px;height:' . $size . 'px;font-size:' . round($size * .38) . 'px';
    if ($p = photo_url($u)) return '<img class="av ' . $cls . '" style="' . $s . '" src="' . e($p) . '" alt="' . e($u['name']) . '" loading="lazy">';
    [$a, $b] = AVATAR_TONES[$u['id'] % count(AVATAR_TONES)];
    $ini = mb_strtoupper(mb_substr($u['name'], 0, 1));
    return '<span class="av av-init ' . $cls . '" style="' . $s . ';background:linear-gradient(135deg,' . $a . ',' . $b . ')">' . e($ini) . '</span>';
}
function icon(string $n, bool $fill = false, string $cls = ''): string {
    return '<span class="material-symbols-outlined ' . $cls . '"' . ($fill ? ' style="font-variation-settings:\'FILL\' 1"' : '') . '>' . $n . '</span>';
}

function quiz_answers(int $id): array {
    static $c = [];
    return $c[$id] ??= q('SELECT qid,answer FROM quiz_answers WHERE user_id=?', [$id])->fetchAll(PDO::FETCH_KEY_PAIR);
}
/** 0..1 agreement on quiz answers both people answered, or null when there is no overlap. */
function quiz_agree(int $a, int $b): ?float {
    $x = quiz_answers($a); $y = quiz_answers($b); $common = array_intersect_key($x, $y);
    if (count($common) < 3) return null;
    $s = 0; foreach ($common as $k => $v) $s += ($v == $y[$k]) ? 1 : .3;
    return $s / count($common);
}
function user_tags(int $id): array {
    static $c = [];
    return $c[$id] ??= q('SELECT tag FROM user_interests WHERE user_id=? ORDER BY tag', [$id])->fetchAll(PDO::FETCH_COLUMN);
}
/** Compatibility score 0-100 with three sub-scores. Quiz answers sharpen it when both people took the quiz. */
function compat(array $a, array $b): array {
    $ta = user_tags($a['id']); $tb = user_tags($b['id']);
    $shared = array_values(array_intersect($ta, $tb));
    $union = max(1, count(array_unique(array_merge($ta, $tb))));
    $overlap = count($shared) / $union;
    $intent = $a['intent'] === $b['intent'] ? 1
        : (in_array($a['intent'], ['marriage','serious']) && in_array($b['intent'], ['marriage','serious']) ? .8 : .4);
    $city = $a['city'] === $b['city'] ? 1 : .55;
    $ageGap = min(1, abs(age($a['dob']) - age($b['dob'])) / 20);
    $values = 55 + 45 * (.6 * $intent + .4 * $overlap);
    $comm   = 58 + 42 * (.5 * $overlap + .5 * (1 - $ageGap));
    $goals  = 52 + 48 * (.55 * $intent + .25 * $city + .2 * $overlap);
    $qa = quiz_agree($a['id'], $b['id']);
    if ($qa !== null) { $qs = 45 + 55 * $qa; $values = .65 * $values + .35 * $qs; $comm = .75 * $comm + .25 * $qs; $goals = .8 * $goals + .2 * $qs; }
    $values = (int)min(99, round($values)); $comm = (int)min(99, round($comm)); $goals = (int)min(99, round($goals));
    $total = (int)round($values * .4 + $comm * .25 + $goals * .35);
    $quiz = $qa === null ? null : (int)round($qa * 100);
    return compact('total', 'values', 'comm', 'goals', 'shared', 'quiz');
}
function is_boosted(array $u): bool { return !empty($u['boost_until']) && strtotime($u['boost_until']) > time(); }
function record_view(int $viewer, int $viewed): void {
    if ($viewer !== $viewed) q('INSERT IGNORE INTO profile_views (viewer_id,viewed_id,day) VALUES (?,?,CURDATE())', [$viewer, $viewed]);
}
function gallery(int $id): array { return q('SELECT * FROM user_photos WHERE user_id=? ORDER BY sort,id', [$id])->fetchAll(); }
function mutual_match(int $a, int $b): bool {
    return (bool)q("SELECT COUNT(*) FROM swipes s1 JOIN swipes s2 ON s1.from_id=s2.to_id AND s1.to_id=s2.from_id
        WHERE s1.from_id=? AND s1.to_id=? AND s1.action<>'pass' AND s2.action<>'pass'", [$a, $b])->fetchColumn();
}
function notify(int $uid, string $type, string $text, ?string $link = null): void {
    q('INSERT INTO notifications (user_id,type,text,link) VALUES (?,?,?,?)', [$uid, $type, $text, $link]);
}
function is_remote_url(?string $val): bool {
    $v = trim((string)$val);
    return $v !== '' && (str_starts_with($v, 'http://') || str_starts_with($v, 'https://') || str_starts_with($v, '//') || str_starts_with($v, 'data:'));
}
function media_url(?string $val, string $folder): ?string {
    $v = trim((string)$val);
    if ($v === '' || $v === 'demo') return null;
    if (is_remote_url($v)) return $v;
    return url('uploads/' . trim($folder, '/') . '/' . $v);
}
function unlink_local_media(string $dir, ?string $val): void {
    $v = trim((string)$val);
    if ($v === '' || $v === 'demo' || is_remote_url($v)) return;
    $p = __DIR__ . '/../uploads/' . basename($dir) . '/' . basename($v);
    if (is_file($p)) @unlink($p);
}
function cloudinary_enabled(): bool {
    return CLOUDINARY_CLOUD_NAME !== '' && CLOUDINARY_API_KEY !== '' && CLOUDINARY_API_SECRET !== '' && function_exists('curl_init');
}
function cloudinary_upload(string $filePath, string $folder, string $resourceType = 'auto'): ?string {
    if (!cloudinary_enabled() || !is_file($filePath)) return null;
    $ts = time();
    $sig = sha1('folder=' . $folder . '&timestamp=' . $ts . CLOUDINARY_API_SECRET);
    $url = 'https://api.cloudinary.com/v1_1/' . rawurlencode(CLOUDINARY_CLOUD_NAME) . '/' . $resourceType . '/upload';
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 25,
        CURLOPT_POSTFIELDS => [
            'file' => new CURLFile($filePath),
            'api_key' => CLOUDINARY_API_KEY,
            'timestamp' => $ts,
            'folder' => $folder,
            'signature' => $sig,
        ],
    ]);
    $res = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($code >= 200 && $code < 300 && $res) {
        $j = json_decode($res, true);
        if (!empty($j['secure_url'])) return (string)$j['secure_url'];
    }
    return null;
}
function save_raw_file(string $bytes, string $dir, string $ext = 'jpg'): ?string {
    $safeDir = basename($dir);
    $ext = preg_replace('/[^a-z0-9]/i', '', $ext) ?: 'jpg';
    if (cloudinary_enabled()) {
        $tmp = tempnam(sys_get_temp_dir(), 'as_') . '.' . $ext;
        if (@file_put_contents($tmp, $bytes) !== false) {
            $url = cloudinary_upload($tmp, 'amour-soul/' . $safeDir, 'auto');
            @unlink($tmp);
            if ($url) return $url;
        }
    }
    $targetDir = __DIR__ . '/../uploads/' . $safeDir;
    if (!is_dir($targetDir)) @mkdir($targetDir, 0755, true);
    if (!is_dir($targetDir) || !is_writable($targetDir)) {
        $targetDir = rtrim(sys_get_temp_dir(), '/\\') . '/uploads/' . $safeDir;
        if (!is_dir($targetDir)) @mkdir($targetDir, 0755, true);
    }
    $name = bin2hex(random_bytes(10)) . '.' . $ext;
    return @file_put_contents($targetDir . '/' . $name, $bytes) !== false ? $name : null;
}
function save_upload(string $field, string $dir, array $allowed = ['jpg','jpeg','png','webp','gif']): ?string {
    if (empty($_FILES[$field]) || $_FILES[$field]['error'] !== UPLOAD_ERR_OK) return null;
    $f = $_FILES[$field];
    if ($f['size'] <= 0 || $f['size'] > UPLOAD_MAX_MB * 1048576) return null;
    $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed, true)) return null;
    $imgExts = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
    if (in_array($ext, $imgExts, true)) {
        $info = @getimagesize($f['tmp_name']);
        if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP, IMAGETYPE_GIF], true)) return null;
    } elseif (function_exists('finfo_open')) {
        $fi = finfo_open(FILEINFO_MIME_TYPE);
        $mime = $fi ? finfo_file($fi, $f['tmp_name']) : '';
        if ($fi) finfo_close($fi);
        if ($mime && !str_starts_with($mime, 'audio/') && !str_starts_with($mime, 'video/') && $mime !== 'application/octet-stream') return null;
    }
    $safeDir = basename($dir);
    if (cloudinary_enabled()) {
        $url = cloudinary_upload($f['tmp_name'], 'amour-soul/' . $safeDir, 'auto');
        if ($url) return $url;
    }
    $targetDir = __DIR__ . '/../uploads/' . $safeDir;
    if (!is_dir($targetDir)) @mkdir($targetDir, 0755, true);
    if (!is_dir($targetDir) || !is_writable($targetDir)) {
        $targetDir = rtrim(sys_get_temp_dir(), '/\\') . '/uploads/' . $safeDir;
        if (!is_dir($targetDir)) @mkdir($targetDir, 0755, true);
    }
    $name = bin2hex(random_bytes(10)) . '.' . $ext;
    return @move_uploaded_file($f['tmp_name'], $targetDir . '/' . $name) ? $name : null;
}
function blocked_ids(int $uid): array {
    return array_map('intval', q('SELECT blocked_id FROM blocks WHERE blocker_id=? UNION SELECT blocker_id FROM blocks WHERE blocked_id=?', [$uid, $uid])->fetchAll(PDO::FETCH_COLUMN));
}
function unread_messages(int $uid): int { return (int)q('SELECT COUNT(*) FROM messages WHERE to_id=? AND read_at IS NULL AND from_id NOT IN (SELECT partner_id FROM muted_chats WHERE user_id=?)', [$uid, $uid])->fetchColumn(); }
function muted_ids(int $uid): array { return array_map('intval', q('SELECT partner_id FROM muted_chats WHERE user_id=?', [$uid])->fetchAll(PDO::FETCH_COLUMN)); }
function ensure_chat_tables(): void {
    static $done = false;
    if ($done) return;
    $done = true;
    db()->exec('CREATE TABLE IF NOT EXISTS pinned_chats (user_id INT NOT NULL, partner_id INT NOT NULL, pinned_at DATETIME DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY (user_id, partner_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    db()->exec('CREATE TABLE IF NOT EXISTS chat_clears (user_id INT NOT NULL, partner_id INT NOT NULL, cleared_before_id INT NOT NULL DEFAULT 0, PRIMARY KEY (user_id, partner_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    db()->exec('CREATE TABLE IF NOT EXISTS chat_prefs (user_id INT NOT NULL PRIMARY KEY, prefs_json MEDIUMTEXT NULL, wallpaper_file VARCHAR(120) NULL, updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
}
function pinned_ids(int $uid): array {
    ensure_chat_tables();
    return array_map('intval', q('SELECT partner_id FROM pinned_chats WHERE user_id=?', [$uid])->fetchAll(PDO::FETCH_COLUMN));
}
function chat_clear_map(int $uid): array {
    ensure_chat_tables();
    $out = [];
    foreach (q('SELECT partner_id, cleared_before_id FROM chat_clears WHERE user_id=?', [$uid])->fetchAll() as $r) {
        $out[(int)$r['partner_id']] = (int)$r['cleared_before_id'];
    }
    return $out;
}
function get_chat_prefs(int $uid): array {
    ensure_chat_tables();
    $def = ['theme' => 'default', 'wallpaper' => 'none', 'wallpaper_url' => '', 'bubble' => 'rounded', 'button' => 'pill', 'dim' => 15];
    $row = q('SELECT prefs_json, wallpaper_file FROM chat_prefs WHERE user_id=?', [$uid])->fetch();
    if (!$row) return $def;
    $j = json_decode((string)$row['prefs_json'], true);
    if (!is_array($j)) $j = [];
    $themes = ['default', 'midnight', 'ocean', 'emerald', 'sunset', 'lavender'];
    $walls  = ['none', 'hearts', 'silk', 'stars', 'sand', 'custom'];
    $bubs   = ['rounded', 'modern', 'sharp', 'glass'];
    $btns   = ['pill', 'soft', 'outline', 'gradient'];
    $rawWf = trim((string)($row['wallpaper_file'] ?? ''));
    if ($rawWf !== '' && is_remote_url($rawWf)) {
        $wUrl = $rawWf;
    } else {
        $wf = basename($rawWf);
        $wUrl = ($wf !== '' && is_file(__DIR__ . '/../uploads/wallpapers/' . $wf)) ? url('uploads/wallpapers/' . $wf) : '';
    }
    $theme = in_array($j['theme'] ?? '', $themes, true) ? $j['theme'] : 'default';
    $wall  = in_array($j['wallpaper'] ?? '', $walls, true) ? $j['wallpaper'] : 'none';
    if ($wall === 'custom' && $wUrl === '') $wall = 'none';
    return [
        'theme' => $theme,
        'wallpaper' => $wall,
        'wallpaper_url' => $wUrl,
        'bubble' => in_array($j['bubble'] ?? '', $bubs, true) ? $j['bubble'] : 'rounded',
        'button' => in_array($j['button'] ?? '', $btns, true) ? $j['button'] : 'pill',
        'dim' => max(0, min(70, (int)($j['dim'] ?? 15))),
    ];
}
/** Remove emoji and pictographs from short UI text (vibes, moods). */
function strip_emoji(string $s): string { return trim(preg_replace('/\s{2,}/u', ' ', preg_replace('/[\x{1F000}-\x{1FFFF}\x{2600}-\x{27BF}\x{2B00}-\x{2BFF}\x{2190}-\x{21FF}\x{2300}-\x{23FF}\x{FE0F}\x{200D}\x{2705}]/u', '', $s))); }
function unread_notifs(int $uid): int { return (int)q('SELECT COUNT(*) FROM notifications WHERE user_id=? AND is_read=0', [$uid])->fetchColumn(); }


/* ---------- Input sanitising ---------- */
/** Strip tags, control characters and angle brackets; collapse whitespace; enforce a maximum length. */
function clean_text($s, int $max, bool $multiline = false): string {
    $s = (string)$s;
    for ($i = 0; $i < 2; $i++) {                                   // remove tags, then tags that were hidden as entities
        $s = preg_replace('#<(script|style|iframe|object|embed)\b[^>]*>.*?</\1\s*>#is', '', $s) ?? '';
        $s = html_entity_decode(strip_tags($s), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
    $s = preg_replace('/[<>]/u', '', $s);
    $s = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $s) ?? '';
    if ($multiline) { $s = str_replace(["\r\n", "\r"], "\n", $s); $s = preg_replace('/[ \t]+/u', ' ', $s); $s = preg_replace("/ ?\n ?/u", "\n", $s); $s = preg_replace("/\n{3,}/", "\n\n", $s); }
    else $s = preg_replace('/\s+/u', ' ', $s);
    return mb_substr(trim((string)$s), 0, $max);
}
function clean_email($s): string {
    $s = strtolower(trim((string)$s)); if (preg_match('/[\r\n\0,;<> ]/', $s)) return '';
    return filter_var($s, FILTER_VALIDATE_EMAIL) ? mb_substr($s, 0, 160) : '';
}
function client_ip(): string { return substr(preg_replace('/[^0-9a-fA-F:.]/', '', $_SERVER['REMOTE_ADDR'] ?? ''), 0, 45); }

/* ---------- Email through FormSubmit (https://formsubmit.co) ---------- */
function site_origin(): string {
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    $host = preg_replace('/[^a-zA-Z0-9.\-:]/', '', $_SERVER['HTTP_HOST'] ?? 'localhost');
    return ($https ? 'https' : 'http') . '://' . ($host ?: 'localhost');
}
function fs_classify(?array $j, int $http, string $err = ''): array {
    if ($err !== '') return ['failed', 'Network problem: ' . $err];
    $msg = trim((string)($j['message'] ?? ''));
    if (preg_match('/activat/i', $msg)) return ['needs_activation', $msg];
    $ok = $http < 400 && isset($j['success']) && in_array($j['success'], [true, 'true', 1, '1'], true);
    return $ok ? ['sent', $msg ?: 'Delivered'] : ['failed', $msg ?: ('HTTP ' . $http)];
}
/** POST one message to FormSubmit's AJAX endpoint. Returns [status, message]. */
function fs_post(array $payload): array {
    $url = 'https://formsubmit.co/ajax/' . CONTACT_EMAIL;
    $body = http_build_query($payload, '', '&', PHP_QUERY_RFC3986);
    $hdr = ['Content-Type: application/x-www-form-urlencoded; charset=UTF-8', 'Accept: application/json', 'Origin: ' . site_origin(), 'Referer: ' . site_origin() . '/', 'User-Agent: Mozilla/5.0 (compatible; AmourSoul/1.0)'];
    if (function_exists('curl_init')) {
        $local = in_array($_SERVER['SERVER_NAME'] ?? '', ['localhost', '127.0.0.1', '::1'], true);
        foreach ([true, false] as $verify) {
            if (!$verify && !$local) break;                       // never skip TLS checks on a live site
            $ch = curl_init($url);
            curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => $body, CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_TIMEOUT => 15, CURLOPT_HTTPHEADER => $hdr, CURLOPT_SSL_VERIFYPEER => $verify, CURLOPT_SSL_VERIFYHOST => $verify ? 2 : 0]);
            $res = curl_exec($ch); $errno = curl_errno($ch); $err = curl_error($ch); $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
            if ($errno && $verify && in_array($errno, [35, 51, 58, 60, 77, 83], true)) continue;   // missing CA bundle on a local XAMPP: retry once
            return fs_classify($res ? json_decode($res, true) : null, $code, $errno ? $err : '');
        }
        return ['failed', 'Could not verify the secure connection to FormSubmit.'];
    }
    $ctx = stream_context_create(['http' => ['method' => 'POST', 'header' => implode("\r\n", $hdr), 'content' => $body, 'timeout' => 15, 'ignore_errors' => true]]);
    $res = @file_get_contents($url, false, $ctx);
    return $res === false ? ['failed', 'Network problem: could not reach FormSubmit.'] : fs_classify(json_decode($res, true), 200);
}
/** Ensure outbox table exists */
function ensure_outbox_table(): void {
    static $done = false;
    if ($done) return;
    try {
        db()->exec("CREATE TABLE IF NOT EXISTS outbox (
          id INT AUTO_INCREMENT PRIMARY KEY,
          kind VARCHAR(20) NOT NULL,
          subject VARCHAR(160) NOT NULL,
          payload MEDIUMTEXT NOT NULL,
          status ENUM('pending','sent','failed','needs_activation') NOT NULL DEFAULT 'pending',
          response VARCHAR(500) DEFAULT NULL,
          ip VARCHAR(45) DEFAULT NULL,
          attempts SMALLINT NOT NULL DEFAULT 0,
          last_try DATETIME DEFAULT NULL,
          is_read TINYINT(1) NOT NULL DEFAULT 0,
          created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
          sent_at DATETIME DEFAULT NULL,
          INDEX (status),
          INDEX (kind),
          INDEX (created_at)
        ) ENGINE=InnoDB");
        $done = true;
    } catch (Throwable $e) {}
}

/** Save an outgoing message to the outbox (your admin inbox) and optionally send it right away. */
function queue_email(string $kind, string $subject, array $fields, bool $now = false): array {
    $replyTo = $fields['_replyto'] ?? $fields['Email'] ?? $fields['email'] ?? '';
    $base = ['_subject' => mb_substr($subject, 0, 150), '_template' => 'table', '_captcha' => 'false'];
    if ($replyTo !== '') $base['_replyto'] = $replyTo;
    $payload = $base + $fields;
    try {
        ensure_outbox_table();
        q('INSERT INTO outbox (kind,subject,payload,ip) VALUES (?,?,?,?)', [$kind, mb_substr($subject, 0, 160), json_encode($payload, JSON_UNESCAPED_UNICODE), client_ip()]);
        $id = (int)db()->lastInsertId();
        $_SESSION['outbox_ids'] = array_slice(array_merge($_SESSION['outbox_ids'] ?? [], [$id]), -20);
        if ($now) send_outbox($id); else $_SESSION['flush'] = 1;
        $r = q('SELECT id,status,response FROM outbox WHERE id=?', [$id])->fetch();
        return ($r ?: []) + ['payload' => $payload];
    } catch (Throwable $e) {
        error_log('queue_email warning: ' . $e->getMessage());
        return ['status' => 'pending', 'payload' => $payload, 'id' => 0];
    }
}
function send_outbox(int $id): string {
    if (!$id) return 'failed';
    try {
        $row = q('SELECT * FROM outbox WHERE id=?', [$id])->fetch(); if (!$row) return 'failed';
        [$st, $msg] = fs_post(json_decode($row['payload'], true) ?: []);
        q('UPDATE outbox SET status=?, response=?, attempts=attempts+1, last_try=NOW(), sent_at=IF(?="sent",NOW(),sent_at) WHERE id=?', [$st, mb_substr($msg, 0, 500), $st, $id]);
        return $st;
    } catch (Throwable $e) {
        return 'failed';
    }
}
/** Try to deliver anything still waiting (called quietly after page loads). */
function flush_outbox(int $limit = 3): void {
    try {
        ensure_outbox_table();
        $ids = q("SELECT id FROM outbox WHERE ((status IN ('pending','failed') AND attempts<6 AND (last_try IS NULL OR last_try<DATE_SUB(NOW(),INTERVAL 1 MINUTE))) OR (status='needs_activation' AND (last_try IS NULL OR last_try<DATE_SUB(NOW(),INTERVAL 10 MINUTE)))) ORDER BY id LIMIT " . (int)$limit)->fetchAll(PDO::FETCH_COLUMN);
        foreach ($ids as $id) send_outbox((int)$id);
    } catch (Throwable $e) {}
}

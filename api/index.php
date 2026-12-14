<?php
/**
 * Amour & Soul - Vercel Serverless Front Controller Router
 */

$uri = $_SERVER['REQUEST_URI'] ?? '/';
$path = parse_url($uri, PHP_URL_PATH);
$path = '/' . ltrim((string)$path, '/');

// Block direct access to internal directories and dotfiles
if (preg_match('#^/(includes|config|database|\.)#i', $path)) {
    http_response_code(403);
    exit('Forbidden');
}

// Static assets & uploads fallback (including /tmp/uploads for serverless runtime)
if (str_starts_with($path, '/assets/') || str_starts_with($path, '/uploads/') || $path === '/manifest.webmanifest') {
    $candidates = [__DIR__ . '/..' . $path];
    if (str_starts_with($path, '/uploads/')) {
        $candidates[] = rtrim(sys_get_temp_dir(), '/\\') . $path;
    }
    foreach ($candidates as $file) {
        if (is_file($file)) {
            $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
            $mimes = [
                'css' => 'text/css',
                'js' => 'application/javascript',
                'svg' => 'image/svg+xml',
                'png' => 'image/png',
                'jpg' => 'image/jpeg',
                'jpeg' => 'image/jpeg',
                'webp' => 'image/webp',
                'gif' => 'image/gif',
                'ico' => 'image/x-icon',
                'json' => 'application/json',
                'webmanifest' => 'application/manifest+json',
                'webm' => 'audio/webm',
                'ogg' => 'audio/ogg',
                'mp3' => 'audio/mpeg',
                'm4a' => 'audio/mp4',
                'wav' => 'audio/wav',
                'woff' => 'font/woff',
                'woff2' => 'font/woff2',
                'ttf' => 'font/ttf',
            ];
            if (isset($mimes[$ext])) {
                header('Content-Type: ' . $mimes[$ext]);
            }
            readfile($file);
            exit;
        }
    }
}

// Root landing page
if ($path === '/' || $path === '') {
    $target = realpath(__DIR__ . '/../index.php');
    $_SERVER['SCRIPT_FILENAME'] = $target;
    $_SERVER['SCRIPT_NAME'] = '/index.php';
    chdir(__DIR__ . '/..');
    require $target;
    exit;
}

// Clean URL rewrite without .php extension (e.g. /login -> /login.php)
if (!str_ends_with($path, '.php') && !str_ends_with($path, '/')) {
    if (is_file(__DIR__ . '/..' . $path . '.php')) {
        $path .= '.php';
    }
}

// Admin index
if ($path === '/admin' || $path === '/admin/') {
    $target = realpath(__DIR__ . '/../admin/index.php');
    $_SERVER['SCRIPT_FILENAME'] = $target;
    $_SERVER['SCRIPT_NAME'] = '/admin/index.php';
    chdir(__DIR__ . '/../admin');
    require $target;
    exit;
}

// Resolve real path inside the project root
$rootDir = realpath(__DIR__ . '/..');
$target = realpath(__DIR__ . '/..' . $path);

if ($target && is_dir($target)) {
    $indexCandidate = realpath($target . '/index.php');
    if ($indexCandidate && is_file($indexCandidate)) {
        $target = $indexCandidate;
    }
}

if ($target && $rootDir && str_starts_with($target, $rootDir) && is_file($target)) {
    $_SERVER['SCRIPT_FILENAME'] = $target;
    $_SERVER['SCRIPT_NAME'] = $path;
    chdir(dirname($target));
    require $target;
    exit;
}

http_response_code(404);
echo '404 Not Found: ' . htmlspecialchars($path, ENT_QUOTES, 'UTF-8');
exit;

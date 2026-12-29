<?php
// Database credentials (supports Vercel / cloud environment variables; falls back to local XAMPP)
define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_PORT', getenv('DB_PORT') ?: '3306');
define('DB_NAME', getenv('DB_NAME') ?: 'amour_soul');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');
define('DB_SSL', getenv('DB_SSL') === 'true' || getenv('DB_SSL') === '1');

define('APP_NAME', 'Amour & Soul');
// Dynamic Base URL: uses BASE_URL env var if set, else '/amour-soul' on local XAMPP subfolder, else '' on root domain (Vercel).
$envBase = getenv('BASE_URL');
if ($envBase !== false) {
    define('BASE_URL', rtrim($envBase, '/'));
} else {
    $req = str_replace('\\', '/', $_SERVER['REQUEST_URI'] ?? '');
    $scr = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    define('BASE_URL', (stripos($scr, '/amour-soul') === 0 || stripos($req, '/amour-soul') === 0) ? '/amour-soul' : '');
}

// VIP payment (manual M-Pesa guide). Replace with your real till / paybill.
define('MPESA_TILL', '123456');
define('MPESA_NAME', 'AMOUR & SOUL LTD');
define('VIP_PRICE_REGULAR_KES', 500); // Regular monthly price
define('VIP_DISCOUNT_KES', 50);       // Discount per month
define('VIP_PRICE_KES', 450);         // Special discounted monthly price (500 - 50 = 450)
define('VIP_PRICE_KES_YEAR', 4200);   // Yearly plan (KES 350/mo, save KES 1,200)

define('UPLOAD_MAX_MB', 6);
define('DEBUG', in_array($_SERVER['SERVER_NAME'] ?? 'localhost', ['localhost', '127.0.0.1', '::1'], true)); // auto-disabled in production

// WhatsApp number that receives VIP payment codes (international format, no + or spaces).
define('MPESA_WHATSAPP', '254797948640');
// Contact form goes through FormSubmit.co to this inbox.
define('CONTACT_EMAIL', 'allymohammed30112@gmail.com');

// Cloudinary permanent media storage (configured via Vercel Environment Variables)
define('CLOUDINARY_CLOUD_NAME', getenv('CLOUDINARY_CLOUD_NAME') ?: '');
define('CLOUDINARY_API_KEY', getenv('CLOUDINARY_API_KEY') ?: '');
define('CLOUDINARY_API_SECRET', getenv('CLOUDINARY_API_SECRET') ?: '');

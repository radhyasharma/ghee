<?php
/**
 * ═══════════════════════════════════════════════════
 * PAYODHARA — Configuration
 * ═══════════════════════════════════════════════════
 */
if (defined('PAYODHARA_CONFIG_LOADED')) return;
define('PAYODHARA_CONFIG_LOADED', true);

// ─── DATABASE (Hostinger MySQL) ────────────────
define('DB_HOST', 'localhost');
define('DB_NAME', 'u770423744_foods');
define('DB_USER', 'u770423744_foods');
define('DB_PASS', 'Sumit@7805');
define('DB_CHARSET', 'utf8mb4');

// ─── SITE ──────────────────────────────────────
define('SITE_NAME', 'Payodhara');
define('SITE_TAGLINE', 'Stream of Milk · Heritage Indian Pantry');
define('SITE_URL', 'https://payodharafoods.com');
define('SITE_EMAIL', 'orders@payodharafoods.com');
define('SITE_PHONE', '+91 9876543210');

// ─── CURRENCY ──────────────────────────────────
define('CURRENCY_SYMBOL', "\u{20B9}");
define('CURRENCY_CODE', 'INR');

// ─── SHIPPING ──────────────────────────────────
define('DEFAULT_SHIPPING_CHARGE', 60);
define('FREE_SHIPPING_ABOVE', 999);

// ─── RAZORPAY ──────────────────────────────────
define('RAZORPAY_KEY_ID', 'rzp_test_YOUR_KEY_ID');
define('RAZORPAY_KEY_SECRET', 'YOUR_SECRET_HERE');
define('RAZORPAY_ENABLED', true); // flip to true after putting real keys

// ─── COD ───────────────────────────────────────
define('COD_ENABLED', true);
define('COD_EXTRA_CHARGE', 0);

// ─── TWILIO WHATSAPP (OTP) ─────────────────────
define('TWILIO_SID',            'AC1e85c66adac5ee70b01ef3cd84d12a87');
define('TWILIO_TOKEN',          '2be18954c490dcb8e24cb975f8b788c5');
define('TWILIO_WA_FROM',        'whatsapp:+14155238886');
define('TWILIO_WA_CONTENT_SID', 'HX229f5a04fd0510ce1b071852155d3e75');
define('TWILIO_ENABLED',        true);

// Default country code prefix for phone numbers without one (India = 91)
define('DEFAULT_COUNTRY_CODE', '91');

// OTP behaviour
define('OTP_LENGTH',         6);
define('OTP_EXPIRY_MINUTES', 10);
define('OTP_MAX_ATTEMPTS',   5);
define('OTP_RESEND_SECONDS', 60);

// ─── EMAIL: ORDER NOTIFICATIONS ────────────────
define('ORDER_EMAIL', 'sharma.manish53@gmail.com');
define('FROM_EMAIL',  'orders@payodharafoods.com');
define('FROM_NAME',   'Payodhara Foods');

// ─── EMAIL: SMTP ───────────────────────────────
// Leave SMTP_HOST blank to use PHP mail() instead.
// Hostinger typical SMTP: smtp.hostinger.com / port 465 (ssl) or 587 (tls)
define('SMTP_HOST',       '');               // e.g. 'smtp.hostinger.com'
define('SMTP_PORT',       587);              // 587 (tls) or 465 (ssl)
define('SMTP_USER',       '');               // mailbox username (full email)
define('SMTP_PASS',       '');               // mailbox password
define('SMTP_ENCRYPTION', 'tls');            // 'tls' | 'ssl' | ''
define('SMTP_TIMEOUT',    20);
define('SMTP_DEBUG',      false);

// ─── SESSION & SECURITY ────────────────────────
define('SESSION_NAME', 'payodhara_session');
define('APP_SECRET', 'change-this-to-a-long-random-string-in-production');

// ─── FILE UPLOADS ──────────────────────────────
define('UPLOAD_DIR', __DIR__ . '/../assets/uploads/');
define('UPLOAD_URL', '/assets/uploads/');
define('MAX_UPLOAD_SIZE', 5 * 1024 * 1024);
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/webp', 'image/gif']);

// ─── ENVIRONMENT ───────────────────────────────
define('DEBUG_MODE', true);

if (DEBUG_MODE) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
    ini_set('log_errors', 1);
    ini_set('error_log', __DIR__ . '/../error.log');
}

date_default_timezone_set('Asia/Kolkata');

if (session_status() === PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

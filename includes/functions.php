<?php
/**
 * Common helper functions used everywhere.
 */

if (function_exists('ob_get_level') && ob_get_level() === 0) {
    ob_start();
}

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/mailer.php';

// ─── Output escaping ────────────────────────────
function e($s) {
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// ─── Money formatting ──────────────────────────
function money($amount) {
    return "\u{20B9}" . number_format((float)$amount, 2, '.', ',');
}
function money_short($amount) {
    return "\u{20B9}" . number_format((float)$amount, 0, '.', ',');
}

// ─── Slug generation ───────────────────────────
function slugify($str) {
    $str = strtolower(trim($str));
    $str = preg_replace('/[^a-z0-9]+/', '-', $str);
    $str = trim($str, '-');
    return $str ?: 'item';
}

// ─── CSRF tokens ───────────────────────────────
function csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}
function csrf_field() {
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}
function csrf_verify($token) {
    return !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], (string)$token);
}
function require_csrf() {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        http_response_code(419);
        die('Security check failed. Please refresh and try again.');
    }
}

// ─── Flash messages ────────────────────────────
function flash($type, $message) {
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}
function get_flashes() {
    $flashes = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $flashes;
}
function render_flashes() {
    foreach (get_flashes() as $f) {
        echo '<div class="flash flash-' . e($f['type']) . '">' . e($f['message']) . '</div>';
    }
}

// ─── Redirect ──────────────────────────────────
function redirect($url) {
    if (!headers_sent()) {
        header('Location: ' . $url);
    } else {
        // Fallback when output has already started: JS + meta refresh
        $safe = htmlspecialchars($url, ENT_QUOTES, 'UTF-8');
        echo '<script>window.location.href="' . $safe . '";</script>';
        echo '<noscript><meta http-equiv="refresh" content="0;url=' . $safe . '"></noscript>';
    }
    exit;
}

// ─── Admin auth ────────────────────────────────
function admin_logged_in() {
    return !empty($_SESSION['admin_id']);
}
function require_admin() {
    if (!admin_logged_in()) {
        redirect('/admin/login.php');
    }
}
function current_admin() {
    if (!admin_logged_in()) return null;
    static $admin = null;
    if ($admin === null) {
        $admin = db_fetch("SELECT * FROM admin_users WHERE id = ?", [$_SESSION['admin_id']]);
    }
    return $admin;
}

// ─── Customer auth ─────────────────────────────
function customer_logged_in() {
    return !empty($_SESSION['customer_id']);
}
function current_customer() {
    if (!customer_logged_in()) return null;
    static $cust = null;
    if ($cust === null) {
        $cust = db_fetch("SELECT * FROM customers WHERE id = ?", [$_SESSION['customer_id']]);
    }
    return $cust;
}
function require_customer($return_to = null) {
    if (!customer_logged_in()) {
        if ($return_to) $_SESSION['login_return_to'] = $return_to;
        redirect('/login.php');
    }
}
function login_customer($customer_id) {
    $_SESSION['customer_id'] = (int)$customer_id;
    session_regenerate_id(true);
    db_query("UPDATE customers SET last_login_at = NOW() WHERE id = ?", [$customer_id]);
}
function logout_customer() {
    unset($_SESSION['customer_id']);
    session_regenerate_id(true);
}

// ─── Cart helpers (session-based) ──────────────
function cart() {
    return $_SESSION['cart'] ?? [];
}
function cart_count() {
    $count = 0;
    foreach (cart() as $item) $count += (int)$item['qty'];
    return $count;
}
function cart_subtotal() {
    $sub = 0;
    foreach (cart() as $item) {
        $sub += (float)$item['price'] * (int)$item['qty'];
    }
    return $sub;
}
function cart_add($product_id, $variant_id, $qty = 1) {
    $product = db_fetch("SELECT * FROM products WHERE id = ? AND is_active = 1", [$product_id]);
    if (!$product) return false;

    $variant = null;
    $price = (float)$product['price'];
    $variant_name = '';
    if ($variant_id) {
        $variant = db_fetch("SELECT * FROM product_variants WHERE id = ? AND product_id = ? AND is_active = 1",
            [$variant_id, $product_id]);
        if ($variant) {
            $price = (float)$variant['price'];
            $variant_name = $variant['name'];
        }
    }

    $key = $product_id . '_' . ($variant_id ?: '0');
    $cart = cart();
    if (isset($cart[$key])) {
        $cart[$key]['qty'] += $qty;
    } else {
        $cart[$key] = [
            'product_id'   => (int)$product_id,
            'variant_id'   => $variant_id ? (int)$variant_id : null,
            'name'         => $product['name'],
            'variant_name' => $variant_name,
            'price'        => $price,
            'compare_at_price' => $variant ? $variant['compare_at_price'] : $product['compare_at_price'],
            'image'        => $product['image'],
            'slug'         => $product['slug'],
            'qty'          => $qty,
        ];
    }
    $_SESSION['cart'] = $cart;
    return true;
}
function cart_update($key, $qty) {
    $cart = cart();
    if (isset($cart[$key])) {
        $qty = max(0, (int)$qty);
        if ($qty === 0) unset($cart[$key]);
        else $cart[$key]['qty'] = $qty;
        $_SESSION['cart'] = $cart;
    }
}
function cart_remove($key) {
    $cart = cart();
    unset($cart[$key]);
    $_SESSION['cart'] = $cart;
}
function cart_clear() {
    $_SESSION['cart'] = [];
}

// ─── Shipping calculation ──────────────────────
function shipping_for($subtotal) {
    $free_above = (float)get_setting('free_shipping_above', FREE_SHIPPING_ABOVE);
    if ($subtotal >= $free_above) return 0;
    return (float)get_setting('shipping_charge', DEFAULT_SHIPPING_CHARGE);
}

// ─── Order number generator ────────────────────
function generate_order_number() {
    return 'PYO' . date('ymd') . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
}

// ─── Image URL helper ──────────────────────────
function img_url($filename, $fallback = null) {
    if (empty($filename)) return $fallback ?: '/assets/img/placeholder.svg';
    if (strpos($filename, 'http') === 0 || strpos($filename, '//') === 0) return $filename;
    return UPLOAD_URL . ltrim($filename, '/');
}

// ─── Pagination ────────────────────────────────
function paginate($total, $per_page, $current) {
    $total_pages = max(1, (int)ceil($total / $per_page));
    $current = max(1, min($total_pages, (int)$current));
    return [
        'total' => $total,
        'per_page' => $per_page,
        'current' => $current,
        'total_pages' => $total_pages,
        'offset' => ($current - 1) * $per_page,
        'has_prev' => $current > 1,
        'has_next' => $current < $total_pages,
    ];
}

// ─── Input helpers ─────────────────────────────
function input($key, $default = '', $source = null) {
    $source = $source ?? $_REQUEST;
    return isset($source[$key]) ? trim((string)$source[$key]) : $default;
}
function input_int($key, $default = 0, $source = null) {
    return (int) input($key, $default, $source);
}

// ─── Email wrapper (uses SMTP if configured, else mail()) ──
function send_email($to, $subject, $body) {
    $res = smtp_send($to, $subject, $body);
    if (!$res['ok'] && DEBUG_MODE) error_log('send_email failed: ' . $res['message']);
    return $res['ok'];
}

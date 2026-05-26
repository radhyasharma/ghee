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
/**
 * Has the product-options migration been applied?
 * Returns false until `migration-product-options.sql` has been run, so the
 * rest of the site keeps working before the schema change is rolled out.
 */
function _product_options_available() {
    static $cached = null;
    if ($cached !== null) return $cached;
    try {
        $r = db_fetch("SHOW TABLES LIKE 'product_options'");
        $cached = !empty($r);
    } catch (Exception $e) {
        $cached = false;
    }
    return $cached;
}

/**
 * Has the order_items.options_text column been added by the migration?
 * Used by api/checkout.php to decide whether to include that column in the
 * INSERT — keeps order placement working pre-migration.
 */
function _order_items_has_options_text() {
    static $cached = null;
    if ($cached !== null) return $cached;
    try {
        $r = db_fetch("SHOW COLUMNS FROM order_items LIKE 'options_text'");
        $cached = !empty($r);
    } catch (Exception $e) {
        $cached = false;
    }
    return $cached;
}

/**
 * Fetch all option groups (and their values) that apply to a product.
 *
 * Returns options attached directly to the product PLUS options attached
 * to its category (inherited). Used by both the storefront product page
 * and the checkout / cart code path for validation.
 *
 * Each returned option has shape:
 *   ['id', 'label', 'is_required', 'scope' => 'product'|'category',
 *    'values' => [['id','label','price_modifier'], ...]]
 */
function get_product_options($product_id, $category_id = null) {
    if (!_product_options_available()) return [];
    $product_id = (int)$product_id;
    if (!$product_id) return [];
    if ($category_id === null) {
        $row = db_fetch("SELECT category_id FROM products WHERE id = ?", [$product_id]);
        $category_id = $row ? (int)$row['category_id'] : 0;
    }
    $category_id = (int)$category_id;

    $options = db_fetch_all(
        "SELECT id, label, is_required, sort_order,
                CASE WHEN product_id IS NOT NULL THEN 'product' ELSE 'category' END AS scope
         FROM product_options
         WHERE is_active = 1
           AND ( product_id = ? OR (product_id IS NULL AND category_id = ? AND ? > 0) )
         ORDER BY sort_order ASC, id ASC",
        [$product_id, $category_id, $category_id]
    );
    if (empty($options)) return [];

    $option_ids = array_map(fn($o) => (int)$o['id'], $options);
    $ph = implode(',', array_fill(0, count($option_ids), '?'));
    $values = db_fetch_all(
        "SELECT id, option_id, label, price_modifier, sort_order
         FROM product_option_values
         WHERE is_active = 1 AND option_id IN ($ph)
         ORDER BY sort_order ASC, id ASC",
        $option_ids
    );

    $by_option = [];
    foreach ($values as $v) $by_option[(int)$v['option_id']][] = $v;

    foreach ($options as &$o) {
        $o['values'] = $by_option[(int)$o['id']] ?? [];
    }
    return $options;
}

/**
 * Resolve a list of submitted option-value IDs into the full option/value
 * records that apply to a product, plus the summed price modifier and a
 * human-readable label string.
 *
 * Returns:
 *   ['valid' => bool, 'error' => string,
 *    'selections' => [['option_id','option_label','value_id','value_label','price_modifier'], ...],
 *    'modifier_total' => float,
 *    'label' => 'Bottle Type: Glass Bottle (+₹50.00)']
 */
function resolve_product_options($product_id, $category_id, $value_ids) {
    $value_ids = array_values(array_unique(array_map('intval', (array)$value_ids)));
    $options = get_product_options($product_id, $category_id);

    $selections = [];
    $modifier_total = 0.0;
    $picked_per_option = []; // option_id => value record

    // Index every legal value by id for O(1) lookup.
    $legal_value_index = [];
    foreach ($options as $o) {
        foreach ($o['values'] as $v) {
            $legal_value_index[(int)$v['id']] = ['option' => $o, 'value' => $v];
        }
    }

    foreach ($value_ids as $vid) {
        if ($vid <= 0) continue;
        if (!isset($legal_value_index[$vid])) {
            return ['valid' => false, 'error' => 'Invalid option selection.', 'selections' => [], 'modifier_total' => 0, 'label' => ''];
        }
        $entry = $legal_value_index[$vid];
        $oid = (int)$entry['option']['id'];
        // One value per option group — last one wins if duplicate ids submitted.
        $picked_per_option[$oid] = $entry;
    }

    // Required-option enforcement: every is_required option must have a pick.
    foreach ($options as $o) {
        if ((int)$o['is_required'] === 1 && !isset($picked_per_option[(int)$o['id']])) {
            return ['valid' => false, 'error' => 'Please choose ' . $o['label'] . '.', 'selections' => [], 'modifier_total' => 0, 'label' => ''];
        }
    }

    // Stable order: follow the order options were returned in.
    $label_parts = [];
    foreach ($options as $o) {
        $oid = (int)$o['id'];
        if (!isset($picked_per_option[$oid])) continue;
        $v = $picked_per_option[$oid]['value'];
        $mod = (float)$v['price_modifier'];
        $modifier_total += $mod;
        $selections[] = [
            'option_id'      => $oid,
            'option_label'   => $o['label'],
            'value_id'       => (int)$v['id'],
            'value_label'    => $v['label'],
            'price_modifier' => $mod,
        ];
        $mod_str = '';
        if ($mod > 0)      $mod_str = ' (+' . money($mod) . ')';
        else if ($mod < 0) $mod_str = ' (-' . money(abs($mod)) . ')';
        $label_parts[] = $o['label'] . ': ' . $v['label'] . $mod_str;
    }

    return [
        'valid'          => true,
        'error'          => '',
        'selections'     => $selections,
        'modifier_total' => $modifier_total,
        'label'          => implode(' • ', $label_parts),
    ];
}

/**
 * Build a stable cart key that distinguishes the same product+variant with
 * different option selections — so "Ghee 500ml Pet Bottle" and
 * "Ghee 500ml Glass Bottle" are separate cart lines.
 */
function _cart_key($product_id, $variant_id, $option_value_ids = []) {
    $ids = array_filter(array_map('intval', (array)$option_value_ids), fn($x) => $x > 0);
    sort($ids);
    $opt_part = empty($ids) ? '' : '_o-' . implode('-', $ids);
    return $product_id . '_' . ($variant_id ?: '0') . $opt_part;
}

function cart_add($product_id, $variant_id, $qty = 1, $option_value_ids = []) {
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

    // Resolve & validate any selected options. On error, bubble up so the
    // API layer can return a meaningful message instead of silently ignoring.
    $opt = resolve_product_options($product_id, (int)$product['category_id'], $option_value_ids);
    if (!$opt['valid']) {
        return ['ok' => false, 'error' => $opt['error']];
    }
    $price += (float)$opt['modifier_total'];

    $kept_value_ids = array_map(fn($s) => $s['value_id'], $opt['selections']);
    $key = _cart_key($product_id, $variant_id, $kept_value_ids);
    $cart = cart();
    if (isset($cart[$key])) {
        $cart[$key]['qty'] += $qty;
    } else {
        $cart[$key] = [
            'product_id'       => (int)$product_id,
            'variant_id'       => $variant_id ? (int)$variant_id : null,
            'name'             => $product['name'],
            'variant_name'     => $variant_name,
            'price'            => $price,
            'compare_at_price' => $variant ? $variant['compare_at_price'] : $product['compare_at_price'],
            'image'            => $product['image'],
            'slug'             => $product['slug'],
            'qty'              => $qty,
            'options'          => $opt['selections'],   // structured (for order_items)
            'options_label'    => $opt['label'],        // pretty (for UI / emails)
        ];
    }
    $_SESSION['cart'] = $cart;
    return ['ok' => true];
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

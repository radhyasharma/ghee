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
function cart_add($product_id, $variant_id, $qty = 1, $selected_options = []) {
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

    // Validate + normalize selected option values, then add their price deltas
    $options = options_validate($product_id, (int)$product['category_id'], $selected_options);
    $price += options_price_delta($options);

    // Cart key: product + variant + stable hash of selected option value-ids,
    // so the same product/variant with different bottle types stay separate lines.
    $opt_key = '';
    if (!empty($options)) {
        $ids = array_map(static fn($o) => (int)$o['value_id'], $options);
        sort($ids);
        $opt_key = '_o' . substr(md5(implode(',', $ids)), 0, 8);
    }
    $key = $product_id . '_' . ($variant_id ?: '0') . $opt_key;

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
            'options'      => $options,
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


// ─── Product Option Groups (generic variants) ────────────────────────────
//
// A "group" (e.g. Bottle Type) is attached either to a category (so all its
// products inherit it) or directly to a product. Each group has values, and
// each value carries a price_delta that adds to the chosen variant's price.
//
// Selected options on a cart line / order item are stored as:
//   [
//     ['group_id'=>3,'group_name'=>'Bottle Type','group_slug'=>'bottle-type',
//      'value_id'=>10,'value_label'=>'Glass Bottle','price_delta'=>50.00],
//     ...
//   ]
//
// Storage: cart line carries 'options' array; order_items.selected_options
// stores its JSON encoding.

/**
 * Get all option groups (with values) that apply to the given product,
 * resolved through both product-level and category-level attachments.
 * Returns an array of groups, each with a `values` sub-array.
 */
function product_option_groups($product_id, $category_id = null) {
    $product_id = (int)$product_id;
    $category_id = $category_id !== null ? (int)$category_id : null;

    $sql = "SELECT g.*, COALESCE(pog.sort_order, cog.sort_order, g.sort_order) AS attach_sort
            FROM option_groups g
            LEFT JOIN product_option_groups pog
              ON pog.group_id = g.id AND pog.product_id = ?
            LEFT JOIN category_option_groups cog
              ON cog.group_id = g.id AND cog.category_id = ?
            WHERE pog.product_id IS NOT NULL OR cog.category_id IS NOT NULL
            GROUP BY g.id
            ORDER BY attach_sort ASC, g.name ASC";

    $groups = db_fetch_all($sql, [$product_id, $category_id ?: 0]);
    if (!$groups) return [];

    $ids = array_column($groups, 'id');
    $ph = implode(',', array_fill(0, count($ids), '?'));
    $values = db_fetch_all(
        "SELECT * FROM option_values WHERE group_id IN ($ph)
         ORDER BY group_id, sort_order ASC, id ASC",
        $ids
    );
    $by_group = [];
    foreach ($values as $v) $by_group[(int)$v['group_id']][] = $v;

    foreach ($groups as &$g) {
        $g['values'] = $by_group[(int)$g['id']] ?? [];
    }
    return $groups;
}

/**
 * Bulk version: returns [product_id => [groups...]] for a list of product ids.
 * Avoids N+1 queries on shop / homepage rails.
 */
function product_option_groups_bulk(array $product_ids, array $category_ids_by_product = []) {
    $product_ids = array_values(array_unique(array_map('intval', $product_ids)));
    if (empty($product_ids)) return [];

    $cat_ids = array_values(array_unique(array_map('intval', array_filter(array_values($category_ids_by_product)))));
    if (empty($cat_ids)) $cat_ids = [0];

    $p_ph = implode(',', array_fill(0, count($product_ids), '?'));
    $c_ph = implode(',', array_fill(0, count($cat_ids), '?'));

    // 1) attachments: which (product_id, group_id) pairs apply
    $rows = db_fetch_all(
        "SELECT pog.product_id, g.id AS group_id, pog.sort_order AS sort_order, 'product' AS source
         FROM option_groups g
         INNER JOIN product_option_groups pog ON pog.group_id = g.id
         WHERE pog.product_id IN ($p_ph)
         UNION ALL
         SELECT p.id AS product_id, g.id AS group_id, cog.sort_order, 'category' AS source
         FROM option_groups g
         INNER JOIN category_option_groups cog ON cog.group_id = g.id
         INNER JOIN products p ON p.category_id = cog.category_id
         WHERE p.id IN ($p_ph) AND cog.category_id IN ($c_ph)",
        array_merge($product_ids, $product_ids, $cat_ids)
    );
    if (!$rows) return [];

    $group_ids = array_values(array_unique(array_map(fn($r) => (int)$r['group_id'], $rows)));
    $g_ph = implode(',', array_fill(0, count($group_ids), '?'));

    $groups = db_fetch_all("SELECT * FROM option_groups WHERE id IN ($g_ph) ORDER BY sort_order, name", $group_ids);
    $values = db_fetch_all(
        "SELECT * FROM option_values WHERE group_id IN ($g_ph) ORDER BY group_id, sort_order, id",
        $group_ids
    );

    $group_by_id = [];
    foreach ($groups as $g) {
        $g['values'] = [];
        $group_by_id[(int)$g['id']] = $g;
    }
    foreach ($values as $v) {
        if (isset($group_by_id[(int)$v['group_id']])) {
            $group_by_id[(int)$v['group_id']]['values'][] = $v;
        }
    }

    // 2) build product => [groups]
    $by_product = [];
    foreach ($rows as $r) {
        $pid = (int)$r['product_id'];
        $gid = (int)$r['group_id'];
        if (!isset($group_by_id[$gid])) continue;
        if (isset($by_product[$pid][$gid])) continue;  // dedupe across product/category
        $by_product[$pid][$gid] = $group_by_id[$gid];
    }
    foreach ($by_product as $pid => $gmap) {
        $by_product[$pid] = array_values($gmap);
    }
    return $by_product;
}

/**
 * Validate user-submitted selections against the option groups available for
 * a product. Accepts either:
 *   - flat map [group_id => value_id]
 *   - already-canonical array of options (passes through)
 *
 * Drops unknown groups/values, applies defaults for required-but-missing
 * groups, and returns the canonical option array used everywhere downstream.
 */
function options_validate($product_id, $category_id, $selected) {
    $groups = product_option_groups($product_id, $category_id);
    if (empty($groups)) return [];

    // Already-canonical (e.g. coming back from cart): trust value_id, re-fetch
    // current label/delta in case the admin changed pricing.
    $value_ids_in = [];
    if (is_array($selected)) {
        foreach ($selected as $k => $v) {
            if (is_array($v) && isset($v['value_id'])) {
                $value_ids_in[(int)$v['group_id']] = (int)$v['value_id'];
            } else {
                // [group_id => value_id]
                $value_ids_in[(int)$k] = (int)$v;
            }
        }
    }

    $out = [];
    foreach ($groups as $g) {
        $gid = (int)$g['id'];
        $chosen_val = null;

        if (!empty($value_ids_in[$gid])) {
            foreach ($g['values'] as $v) {
                if ((int)$v['id'] === (int)$value_ids_in[$gid]) { $chosen_val = $v; break; }
            }
        }
        if (!$chosen_val && (int)$g['is_required'] === 1) {
            // pick default, else first
            foreach ($g['values'] as $v) if ((int)$v['is_default'] === 1) { $chosen_val = $v; break; }
            if (!$chosen_val && !empty($g['values'])) $chosen_val = $g['values'][0];
        }
        if (!$chosen_val) continue;

        $out[] = [
            'group_id'    => $gid,
            'group_name'  => $g['name'],
            'group_slug'  => $g['slug'],
            'value_id'    => (int)$chosen_val['id'],
            'value_label' => $chosen_val['label'],
            'price_delta' => (float)$chosen_val['price_delta'],
        ];
    }
    return $out;
}

/** Sum of selected option price deltas. */
function options_price_delta($options) {
    $sum = 0.0;
    foreach ((array)$options as $o) $sum += (float)($o['price_delta'] ?? 0);
    return $sum;
}

/** Plain-text summary for emails / SMS, e.g. "Glass Bottle". */
function options_summary($options) {
    $bits = [];
    foreach ((array)$options as $o) {
        if (!empty($o['value_label'])) $bits[] = $o['value_label'];
    }
    return implode(', ', $bits);
}

/** Pretty HTML chip list for cart / order pages. Returns '' when empty. */
function options_labels_html($options) {
    if (empty($options)) return '';
    $out = [];
    foreach ($options as $o) {
        $delta = (float)($o['price_delta'] ?? 0);
        $delta_txt = $delta > 0 ? ' (+' . money($delta) . ')' : ($delta < 0 ? ' (' . money($delta) . ')' : '');
        $out[] = '<span class="opt-chip">'
              . e($o['group_name'] ?? '') . ': '
              . '<strong>' . e($o['value_label'] ?? '') . '</strong>'
              . e($delta_txt)
              . '</span>';
    }
    return '<span class="opt-chips">' . implode(' ', $out) . '</span>';
}

<?php
/**
 * Cart API — POST /api/cart.php
 * Actions: add, update, remove, clear, get
 */
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

$action = $_POST['action'] ?? $_GET['action'] ?? '';

// CSRF check on writes
if (in_array($action, ['add','update','remove','clear'])) {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        echo json_encode(['ok' => false, 'message' => 'Security check failed. Refresh the page.']);
        exit;
    }
}

try {
    switch ($action) {
        case 'add':
            $product_id = input_int('product_id');
            $variant_id = input_int('variant_id');
            $qty = max(1, input_int('qty', 1));
            // Option values: an array of integers, one per option group.
            $raw_opts = $_POST['option_values'] ?? $_GET['option_values'] ?? [];
            if (!is_array($raw_opts)) $raw_opts = [$raw_opts];
            $option_value_ids = array_filter(array_map('intval', $raw_opts), fn($x) => $x > 0);

            if (!$product_id) throw new Exception('Product not specified');

            // Check product exists & has stock
            $product = db_fetch("SELECT * FROM products WHERE id = ? AND is_active = 1", [$product_id]);
            if (!$product) throw new Exception('Product not found');

            if ($variant_id) {
                $variant = db_fetch("SELECT * FROM product_variants WHERE id = ? AND product_id = ? AND is_active = 1",
                    [$variant_id, $product_id]);
                if (!$variant) throw new Exception('Variant not available');
                if ($variant['stock'] !== null && $variant['stock'] < $qty) {
                    throw new Exception('Only ' . $variant['stock'] . ' left in stock');
                }
            } else {
                if ($product['stock'] !== null && $product['stock'] < $qty) {
                    throw new Exception('Only ' . $product['stock'] . ' left in stock');
                }
            }

            $result = cart_add($product_id, $variant_id ?: null, $qty, $option_value_ids);
            if (is_array($result) && empty($result['ok'])) {
                throw new Exception($result['error'] ?: 'Could not add to cart');
            }
            echo json_encode([
                'ok' => true,
                'message' => $product['name'] . ' added to cart',
                'cart_count' => cart_count(),
                'cart_subtotal' => cart_subtotal(),
            ]);
            break;

        case 'update':
            $key = input('key');
            $qty = max(0, input_int('qty'));
            cart_update($key, $qty);
            $sub = cart_subtotal();
            $ship = shipping_for($sub);
            echo json_encode([
                'ok' => true,
                'cart_count' => cart_count(),
                'cart_subtotal' => $sub,
                'shipping' => $ship,
                'total' => $sub + $ship,
            ]);
            break;

        case 'remove':
            $key = input('key');
            cart_remove($key);
            $sub = cart_subtotal();
            $ship = shipping_for($sub);
            echo json_encode([
                'ok' => true,
                'cart_count' => cart_count(),
                'cart_subtotal' => $sub,
                'shipping' => $ship,
                'total' => $sub + $ship,
            ]);
            break;

        case 'clear':
            cart_clear();
            echo json_encode(['ok' => true, 'cart_count' => 0]);
            break;

        case 'get':
        default:
            $sub = cart_subtotal();
            echo json_encode([
                'ok' => true,
                'items' => array_values(cart()),
                'cart_count' => cart_count(),
                'cart_subtotal' => $sub,
                'shipping' => shipping_for($sub),
            ]);
    }
} catch (Exception $e) {
    echo json_encode(['ok' => false, 'message' => $e->getMessage()]);
}

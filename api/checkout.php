<?php



/**
 * Checkout handler - creates order, links to customer, sends notifications.
 * Requires customer login.
 */
require_once __DIR__ . '/../includes/functions.php';

ini_set('display_errors', 0);
ini_set('display_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../checkout-error.log');

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['ok' => false, 'message' => 'Invalid request']); exit;
}
if (!csrf_verify($_POST['csrf_token'] ?? '')) {
    echo json_encode(['ok' => false, 'message' => 'Security check failed']); exit;
}

if (!customer_logged_in()) {
    echo json_encode(['ok' => false, 'message' => 'Please sign in via WhatsApp OTP to checkout.', 'redirect' => '/login.php']); exit;
}
$customer = current_customer();

$items = cart();
if (empty($items)) {
    echo json_encode(['ok' => false, 'message' => 'Cart is empty']); exit;
}

$required = ['customer_name','customer_email','customer_phone','address_line1','city','state','pincode','payment_method'];
foreach ($required as $f) {
    if (input($f) === '') {
        echo json_encode(['ok' => false, 'message' => 'Missing field: ' . $f]); exit;
    }
}
$email = filter_var(input('customer_email'), FILTER_VALIDATE_EMAIL);
if (!$email) { echo json_encode(['ok'=>false,'message'=>'Invalid email']); exit; }

$phone = preg_replace('/[^0-9+]/', '', input('customer_phone'));
if (strlen($phone) < 10) { echo json_encode(['ok'=>false,'message'=>'Invalid phone']); exit; }

$pincode = input('pincode');
if (!preg_match('/^[0-9]{6}$/', $pincode)) { echo json_encode(['ok'=>false,'message'=>'Invalid pincode']); exit; }

$method = input('payment_method');
if (!in_array($method, ['cod','razorpay'])) { echo json_encode(['ok'=>false,'message'=>'Invalid payment method']); exit; }

if ($method === 'cod' && !COD_ENABLED) { echo json_encode(['ok'=>false,'message'=>'COD not available']); exit; }
if ($method === 'razorpay' && !RAZORPAY_ENABLED) { echo json_encode(['ok'=>false,'message'=>'Online payment not available']); exit; }

$subtotal = cart_subtotal();
$shipping = shipping_for($subtotal);
$cod_fee = ($method === 'cod') ? COD_EXTRA_CHARGE : 0;
$total = $subtotal + $shipping + $cod_fee;

$_SESSION['checkout_data'] = [
    'customer_name'  => input('customer_name'),
    'customer_email' => $email,
    'customer_phone' => $phone,
    'address_line1'  => input('address_line1'),
    'address_line2'  => input('address_line2'),
    'city'           => input('city'),
    'state'          => input('state'),
    'pincode'        => $pincode,
];

// Save email + name + address back to customer profile
db_query(
    "UPDATE customers SET
        name = ?,
        email = ?,
       default_address_line1 = ?,
       default_address_line2 = ?,
       default_city = ?,
       default_state = ?,
       default_pincode = ?
     WHERE id = ?",
    [input('customer_name'), $email,
     input('address_line1'), input('address_line2'),
     input('city'), input('state'), $pincode,
     $customer['id']]
);

try {
    $pdo = db();
    $pdo->beginTransaction();

    $order_number = generate_order_number();

    $order_id = db_insert(
        "INSERT INTO orders
         (customer_id, order_number, customer_name, customer_email, customer_phone,
          address_line1, address_line2, city, state, pincode,
          subtotal, shipping_charge, total,
          payment_method, payment_status, order_status)
         VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)",
        [
            $customer['id'],
            $order_number,
            input('customer_name'), $email, $phone,
            input('address_line1'), input('address_line2'), input('city'), input('state'), $pincode,
            $subtotal, $shipping + $cod_fee, $total,
            $method, 'pending', 'placed'
        ]
    );

    $has_opts_col = _order_items_has_options_text();

    foreach ($items as $item) {
        if ($has_opts_col) {
            db_insert(
                "INSERT INTO order_items
                 (order_id, product_id, variant_id, product_name, variant_name, options_text, unit_price, quantity, line_total)
                 VALUES (?,?,?,?,?,?,?,?,?)",
                [
                    $order_id, $item['product_id'], $item['variant_id'],
                    $item['name'], $item['variant_name'] ?: null,
                    !empty($item['options_label']) ? $item['options_label'] : null,
                    $item['price'], $item['qty'], $item['price'] * $item['qty']
                ]
            );
        } else {
            db_insert(
                "INSERT INTO order_items
                 (order_id, product_id, variant_id, product_name, variant_name, unit_price, quantity, line_total)
                 VALUES (?,?,?,?,?,?,?,?)",
                [
                    $order_id, $item['product_id'], $item['variant_id'],
                    $item['name'], $item['variant_name'] ?: null,
                    $item['price'], $item['qty'], $item['price'] * $item['qty']
                ]
            );
        }
    }

    $pdo->commit();
} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo json_encode(['ok' => false, 'message' => DEBUG_MODE ? $e->getMessage() : 'Could not create order']);
    exit;
}

// Build order details HTML used by both notification emails
$details_html = build_order_email($order_number, $customer, $email, $phone, $items, $subtotal, $shipping + $cod_fee, $total, $method);

/**
 * COD: send notifications now, clear cart, return.
 * Razorpay: send admin "order initiated" only; success email goes from razorpay-verify.
 */
if ($method === 'cod') {
    cart_clear();
    send_email(ORDER_EMAIL, "New COD Order $order_number - " . money($total),
        admin_email_wrapper("New Cash-on-Delivery Order", $details_html));
    send_email($email, "Your Payodhara order $order_number is confirmed",
        customer_email_wrapper("Order Confirmed", "Thanks for your order! We will dispatch within 24-48 hours.", $details_html));
    echo json_encode(['ok' => true, 'order_number' => $order_number, 'method' => 'cod']);
    exit;
}

// Razorpay flow
$rzp_payload = [
    'amount' => (int) round($total * 100),
    'currency' => 'INR',
    'receipt' => $order_number,
    'notes' => ['customer_email' => $email, 'order_number' => $order_number]
];
$ch = curl_init('https://api.razorpay.com/v1/orders');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_USERPWD => RAZORPAY_KEY_ID . ':' . RAZORPAY_KEY_SECRET,
    CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
    CURLOPT_POSTFIELDS => json_encode($rzp_payload),
    CURLOPT_TIMEOUT => 30,
]);
$resp = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$err = curl_error($ch);
curl_close($ch);

if ($http_code !== 200 || !$resp) {
    db_query("UPDATE orders SET payment_status = 'failed', order_status = 'cancelled' WHERE id = ?", [$order_id]);
    echo json_encode([
        'ok' => false,
        'message' => 'Could not initiate payment' . (DEBUG_MODE ? ': ' . $err . ' / ' . $resp : '')
    ]);
    exit;
}

$rzp = json_decode($resp, true);
if (empty($rzp['id'])) {
    db_query("UPDATE orders SET payment_status = 'failed', order_status = 'cancelled' WHERE id = ?", [$order_id]);
    echo json_encode(['ok' => false, 'message' => 'Payment gateway error']);
    exit;
}

db_query("UPDATE orders SET razorpay_order_id = ? WHERE id = ?", [$rzp['id'], $order_id]);

echo json_encode([
    'ok' => true,
    'order_number' => $order_number,
    'razorpay_order_id' => $rzp['id'],
    'amount' => $rzp['amount'],
    'method' => 'razorpay'
]);


/* ─── Email helpers ─────────────────────────────────────────── */

function build_order_email($order_number, $customer, $email, $phone, $items, $subtotal, $shipping, $total, $method) {
    $rows = '';
    foreach ($items as $it) {
        $variant_html = $it['variant_name'] ? ' <small style="color:#888">(' . htmlspecialchars($it['variant_name']) . ')</small>' : '';
        $opts_html = !empty($it['options_label'])
            ? '<br><small style="color:#888">' . htmlspecialchars($it['options_label']) . '</small>'
            : '';
        $rows .= '<tr>'
              . '<td style="padding:8px 6px;border-bottom:1px solid #eee">' . htmlspecialchars($it['name'])
              . $variant_html . $opts_html
              . '</td>'
              . '<td style="padding:8px 6px;border-bottom:1px solid #eee;text-align:center">' . (int)$it['qty'] . '</td>'
              . '<td style="padding:8px 6px;border-bottom:1px solid #eee;text-align:right">' . money($it['price'] * $it['qty']) . '</td>'
              . '</tr>';
    }

    $cust_name = htmlspecialchars($customer['name'] ?: input('customer_name'));
    $wa = htmlspecialchars($customer['whatsapp_number']);
    $addr = htmlspecialchars(input('address_line1'));
    $addr2 = input('address_line2') ? '<br>' . htmlspecialchars(input('address_line2')) : '';
    $city = htmlspecialchars(input('city'));
    $state = htmlspecialchars(input('state'));
    $pin = htmlspecialchars(input('pincode'));

    return '
<table style="width:100%;max-width:600px;border-collapse:collapse;font-family:Arial,sans-serif;color:#2E2419">
  <tr><td style="padding:14px 0;font-size:13px;color:#555">
    <strong>Order #:</strong> ' . htmlspecialchars($order_number) . '<br>
    <strong>Payment:</strong> ' . strtoupper($method) . '<br>
    <strong>Placed:</strong> ' . date('d M Y, H:i') . '
  </td></tr>
  <tr><td>
    <table style="width:100%;border-collapse:collapse;margin-top:6px;font-size:14px">
      <thead><tr style="background:#FAF6EE">
        <th style="padding:8px 6px;text-align:left">Item</th>
        <th style="padding:8px 6px;text-align:center">Qty</th>
        <th style="padding:8px 6px;text-align:right">Total</th>
      </tr></thead>
      <tbody>' . $rows . '</tbody>
    </table>
  </td></tr>
  <tr><td style="padding-top:12px">
    <table style="width:100%;font-size:14px">
      <tr><td>Subtotal</td><td style="text-align:right">' . money($subtotal) . '</td></tr>
      <tr><td>Shipping</td><td style="text-align:right">' . ($shipping > 0 ? money($shipping) : 'FREE') . '</td></tr>
      <tr><td style="padding-top:8px;border-top:1px solid #ddd;font-weight:700">Total</td>
          <td style="padding-top:8px;border-top:1px solid #ddd;text-align:right;font-weight:700;font-size:16px">' . money($total) . '</td></tr>
    </table>
  </td></tr>
  <tr><td style="padding-top:18px;background:#FAF6EE;padding:14px;border-radius:6px;margin-top:14px">
    <strong style="color:#5C2E0E">Shipping to</strong><br>
    ' . $cust_name . '<br>
    ' . $addr . $addr2 . '<br>
    ' . $city . ', ' . $state . ' ' . $pin . '<br>
    WhatsApp: ' . $wa . '<br>
    Email: ' . htmlspecialchars($email) . '
  </td></tr>
</table>';
}

function admin_email_wrapper($title, $details_html) {
    return '<div style="font-family:Arial,sans-serif;max-width:640px;margin:0 auto;padding:20px">
        <h2 style="color:#5C2E0E;font-family:Georgia,serif;margin-bottom:8px">' . htmlspecialchars($title) . '</h2>
        <p style="color:#666;font-size:13px;margin-bottom:18px">Login to admin to update status: <a href="' . SITE_URL . '/admin/orders.php">Open Orders</a></p>
        ' . $details_html . '
    </div>';
}

function customer_email_wrapper($title, $intro, $details_html) {
    return '<div style="font-family:Arial,sans-serif;max-width:640px;margin:0 auto;padding:20px">
        <h2 style="color:#5C2E0E;font-family:Georgia,serif;margin-bottom:8px">' . htmlspecialchars($title) . '</h2>
        <p style="color:#444;font-size:14px;line-height:1.6">' . htmlspecialchars($intro) . '</p>
        ' . $details_html . '
        <p style="color:#666;font-size:13px;margin-top:20px">Track your order: <a href="' . SITE_URL . '/account.php">My Account</a></p>
        <p style="color:#888;font-size:12px;margin-top:16px">— ' . FROM_NAME . '</p>
    </div>';
}

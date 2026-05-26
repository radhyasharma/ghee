<?php
/**
 * Razorpay payment signature verification.
 * On success: update order, send admin notification + customer confirmation, clear cart.
 */
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

if (!csrf_verify($_POST['csrf_token'] ?? '')) {
    echo json_encode(['ok' => false, 'message' => 'Security check failed']); exit;
}

$order_number   = input('order_number');
$rzp_order_id   = input('razorpay_order_id');
$rzp_payment_id = input('razorpay_payment_id');
$rzp_signature  = input('razorpay_signature');

if (!$order_number || !$rzp_order_id || !$rzp_payment_id || !$rzp_signature) {
    echo json_encode(['ok' => false, 'message' => 'Missing payment details']); exit;
}

$order = db_fetch("SELECT * FROM orders WHERE order_number = ? AND razorpay_order_id = ?",
    [$order_number, $rzp_order_id]);
if (!$order) { echo json_encode(['ok' => false, 'message' => 'Order not found']); exit; }

$expected = hash_hmac('sha256', $rzp_order_id . '|' . $rzp_payment_id, RAZORPAY_KEY_SECRET);
if (!hash_equals($expected, $rzp_signature)) {
    db_query("UPDATE orders SET payment_status = 'failed' WHERE id = ?", [$order['id']]);
    echo json_encode(['ok' => false, 'message' => 'Signature verification failed']); exit;
}

db_query(
    "UPDATE orders SET razorpay_payment_id = ?, razorpay_signature = ?,
     payment_status = 'paid', order_status = 'confirmed' WHERE id = ?",
    [$rzp_payment_id, $rzp_signature, $order['id']]
);

cart_clear();

// Build details for both emails
$items = db_fetch_all("SELECT * FROM order_items WHERE order_id = ?", [$order['id']]);
$details = build_paid_details($order, $items);

send_email(ORDER_EMAIL, "New PAID Order $order_number - " . money($order['total']),
    '<div style="font-family:Arial,sans-serif;max-width:640px;margin:0 auto;padding:20px">
        <h2 style="color:#5C2E0E;font-family:Georgia,serif">New Online Order (PAID)</h2>
        <p>Payment ID: <code>' . e($rzp_payment_id) . '</code></p>'
        . $details . '
    </div>');

send_email($order['customer_email'], "Payment received - Order $order_number",
    '<div style="font-family:Arial,sans-serif;max-width:640px;margin:0 auto;padding:20px">
        <h2 style="color:#5C2E0E;font-family:Georgia,serif">Payment Received</h2>
        <p>Hi ' . e($order['customer_name']) . ',<br><br>
        Your payment of ' . money($order['total']) . ' has been received. We will dispatch within 24-48 hours.</p>'
        . $details . '
        <p style="color:#666;font-size:13px;margin-top:18px">Track your order: <a href="' . SITE_URL . '/account.php">My Account</a></p>
        <p style="color:#888;font-size:12px">— ' . FROM_NAME . '</p>
    </div>');

echo json_encode(['ok' => true]);


function build_paid_details($order, $items) {
    $rows = '';
    foreach ($items as $it) {
        $rows .= '<tr>'
              . '<td style="padding:8px 6px;border-bottom:1px solid #eee">' . e($it['product_name'])
              . ($it['variant_name'] ? ' <small style="color:#888">(' . e($it['variant_name']) . ')</small>' : '')
              . '</td>'
              . '<td style="padding:8px 6px;border-bottom:1px solid #eee;text-align:center">' . (int)$it['quantity'] . '</td>'
              . '<td style="padding:8px 6px;border-bottom:1px solid #eee;text-align:right">' . money($it['line_total']) . '</td>'
              . '</tr>';
    }
    return '
<table style="width:100%;max-width:600px;border-collapse:collapse;font-family:Arial,sans-serif;color:#2E2419">
  <tr><td style="padding:14px 0;font-size:13px;color:#555">
    <strong>Order #:</strong> ' . e($order['order_number']) . '<br>
    <strong>Placed:</strong> ' . date('d M Y, H:i', strtotime($order['created_at'])) . '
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
      <tr><td>Subtotal</td><td style="text-align:right">' . money($order['subtotal']) . '</td></tr>
      <tr><td>Shipping</td><td style="text-align:right">' . ($order['shipping_charge'] > 0 ? money($order['shipping_charge']) : 'FREE') . '</td></tr>
      <tr><td style="padding-top:8px;border-top:1px solid #ddd;font-weight:700">Total Paid</td>
          <td style="padding-top:8px;border-top:1px solid #ddd;text-align:right;font-weight:700;font-size:16px">' . money($order['total']) . '</td></tr>
    </table>
  </td></tr>
  <tr><td style="padding-top:18px;background:#FAF6EE;padding:14px;border-radius:6px">
    <strong style="color:#5C2E0E">Shipping to</strong><br>
    ' . e($order['customer_name']) . '<br>
    ' . e($order['address_line1']) . ($order['address_line2'] ? '<br>' . e($order['address_line2']) : '') . '<br>
    ' . e($order['city']) . ', ' . e($order['state']) . ' ' . e($order['pincode']) . '<br>
    Phone: ' . e($order['customer_phone']) . '
  </td></tr>
</table>';
}

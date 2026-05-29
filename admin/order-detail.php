<?php
$page_title = 'Order Detail';
$current_admin_page = 'orders';
require_once __DIR__ . '/_header.php';

$id = input_int('id');
$order = db_fetch("SELECT * FROM orders WHERE id = ?", [$id]);
if (!$order) { flash('error', 'Order not found.'); redirect('/admin/orders.php'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = input('action');

    if ($action === 'update_status') {
        $new_status = input('order_status');
        $tracking = input('tracking_number');
        $allowed = ['placed','confirmed','packed','shipped','delivered','cancelled','returned'];
        if (in_array($new_status, $allowed)) {
            db_query("UPDATE orders SET order_status = ?, tracking_number = ? WHERE id = ?",
                [$new_status, $tracking, $id]);

            $body = "<h3>Order " . e($order['order_number']) . " Update</h3>"
                  . "<p>Hi " . e($order['customer_name']) . ",</p>"
                  . "<p>Your order status has been updated to: <strong>" . e(ucfirst($new_status)) . "</strong></p>";
            if ($tracking) $body .= "<p>Tracking number: <strong>" . e($tracking) . "</strong></p>";
            $body .= "<p>Payodhara Foods</p>";
            @send_email($order['customer_email'], "Order Update - " . $order['order_number'], $body);

            flash('success', 'Order status updated and customer notified.');
        }
        redirect('/admin/order-detail.php?id=' . $id);
    }

    if ($action === 'update_payment') {
        $new_pay_status = input('payment_status');
        if (in_array($new_pay_status, ['pending','paid','failed','refunded'])) {
            db_query("UPDATE orders SET payment_status = ? WHERE id = ?", [$new_pay_status, $id]);
            flash('success', 'Payment status updated.');
        }
        redirect('/admin/order-detail.php?id=' . $id);
    }
}

$items = db_fetch_all("SELECT * FROM order_items WHERE order_id = ?", [$id]);

$status_badges = [
    'placed' => 'badge-warning', 'confirmed' => 'badge-info', 'packed' => 'badge-info',
    'shipped' => 'badge-info', 'delivered' => 'badge-success',
    'cancelled' => 'badge-danger', 'returned' => 'badge-danger',
];
?>

<div class="page-header">
  <div>
    <div class="crumb"><a href="/admin/">Dashboard</a> / <a href="/admin/orders.php">Orders</a> / <?= e($order['order_number']) ?></div>
    <h1>Order #<?= e($order['order_number']) ?></h1>
  </div>
  <div>
    <a href="/admin/orders.php" class="btn btn-outline">&larr; Back</a>
  </div>
</div>

<div class="order-detail-grid">
  <div>
    <div class="card">
      <h3 class="card-title">Items Ordered</h3>
      <table class="data-table" style="border: none;">
        <thead><tr><th>Product</th><th class="num">Qty</th><th class="num">Unit Price</th><th class="num">Line Total</th></tr></thead>
        <tbody>
        <?php foreach ($items as $item):
            $sel_opts = !empty($item['selected_options']) ? (json_decode($item['selected_options'], true) ?: []) : [];
        ?>
        <tr>
          <td>
            <strong><?= e($item['product_name']) ?></strong>
            <?php if ($item['variant_name']): ?><br><small style="color: var(--muted);"><?= e($item['variant_name']) ?></small><?php endif; ?>
            <?php if (!empty($sel_opts)): ?>
              <br><small style="color: var(--muted);"><?= e(options_summary($sel_opts)) ?></small>
            <?php endif; ?>
          </td>
          <td class="num"><?= $item['quantity'] ?></td>
          <td class="num"><?= money($item['unit_price']) ?></td>
          <td class="num"><?= money($item['line_total']) ?></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
      </table>

      <div style="padding: 16px 0 0; max-width: 320px; margin-left: auto;">
        <div class="kv-row"><span class="k">Subtotal</span><span class="v"><?= money($order['subtotal']) ?></span></div>
        <div class="kv-row"><span class="k">Shipping</span><span class="v"><?= money($order['shipping_charge']) ?></span></div>
        <?php if ($order['discount'] > 0): ?>
        <div class="kv-row"><span class="k">Discount</span><span class="v">-<?= money($order['discount']) ?></span></div>
        <?php endif; ?>
        <div class="kv-row total"><span class="k">Total</span><span class="v"><?= money($order['total']) ?></span></div>
      </div>
    </div>

    <div class="card">
      <h3 class="card-title">Update Order Status</h3>
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="update_status">
        <div class="form-row">
          <div class="form-group">
            <label>Order Status</label>
            <select name="order_status" class="form-control">
              <?php foreach (['placed','confirmed','packed','shipped','delivered','cancelled','returned'] as $s): ?>
              <option value="<?= $s ?>" <?= $order['order_status'] === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label>Tracking Number</label>
            <input type="text" name="tracking_number" class="form-control" value="<?= e($order['tracking_number']) ?>">
          </div>
        </div>
        <button type="submit" class="btn btn-primary">Update &amp; Notify Customer</button>
      </form>
    </div>

    <div class="card">
      <h3 class="card-title">Update Payment Status</h3>
      <form method="post" style="display: flex; gap: 12px; align-items: flex-end;">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="update_payment">
        <div class="form-group" style="flex: 1; margin: 0;">
          <label>Payment Status</label>
          <select name="payment_status" class="form-control">
            <?php foreach (['pending','paid','failed','refunded'] as $s): ?>
            <option value="<?= $s ?>" <?= $order['payment_status'] === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <button type="submit" class="btn btn-primary">Update</button>
      </form>
    </div>
  </div>

  <div>
    <div class="card">
      <h3 class="card-title">Status</h3>
      <div class="kv-row"><span class="k">Order</span><span class="v"><span class="badge <?= $status_badges[$order['order_status']] ?? 'badge-muted' ?>"><?= e($order['order_status']) ?></span></span></div>
      <div class="kv-row"><span class="k">Payment</span><span class="v"><?= e($order['payment_status']) ?></span></div>
      <div class="kv-row"><span class="k">Method</span><span class="v"><?= strtoupper($order['payment_method']) ?></span></div>
      <div class="kv-row"><span class="k">Placed</span><span class="v"><?= date('d M Y, H:i', strtotime($order['created_at'])) ?></span></div>
      <?php if ($order['tracking_number']): ?>
      <div class="kv-row"><span class="k">Tracking</span><span class="v"><?= e($order['tracking_number']) ?></span></div>
      <?php endif; ?>
    </div>

    <div class="card">
      <h3 class="card-title">Customer</h3>
      <div class="info-block">
        <strong>Name</strong>
        <?= e($order['customer_name']) ?>
      </div>
      <div class="info-block">
        <strong>Email</strong>
        <a href="mailto:<?= e($order['customer_email']) ?>"><?= e($order['customer_email']) ?></a>
      </div>
      <div class="info-block">
        <strong>Phone</strong>
        <a href="tel:<?= e($order['customer_phone']) ?>"><?= e($order['customer_phone']) ?></a>
      </div>
    </div>

    <div class="card">
      <h3 class="card-title">Shipping Address</h3>
      <div class="info-block">
        <?= e($order['address_line1']) ?>
        <?= $order['address_line2'] ? '<br>' . e($order['address_line2']) : '' ?><br>
        <?= e($order['city']) ?>, <?= e($order['state']) ?><br>
        <?= e($order['pincode']) ?>
      </div>
    </div>

    <?php if ($order['razorpay_order_id']): ?>
    <div class="card">
      <h3 class="card-title">Razorpay</h3>
      <div class="info-block">
        <strong>Order ID</strong>
        <?= e($order['razorpay_order_id']) ?>
      </div>
      <?php if ($order['razorpay_payment_id']): ?>
      <div class="info-block">
        <strong>Payment ID</strong>
        <?= e($order['razorpay_payment_id']) ?>
      </div>
      <?php endif; ?>
    </div>
    <?php endif; ?>
  </div>
</div>

<?php require_once __DIR__ . '/_footer.php'; ?>

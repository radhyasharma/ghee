<?php
require_once __DIR__ . '/includes/functions.php';

$current_page = '';
$page_title = 'Track Order - ' . SITE_NAME;

$order_number = input('order');
$email = input('email');
$order = null;
$items = [];
$error = '';

if ($order_number && $email) {
    $order = db_fetch(
        "SELECT * FROM orders WHERE order_number = ? AND customer_email = ?",
        [$order_number, $email]
    );
    if ($order) {
        $items = db_fetch_all("SELECT * FROM order_items WHERE order_id = ?", [$order['id']]);
    } else {
        $error = 'Order not found. Please check your order number and email.';
    }
}

include __DIR__ . '/includes/header.php';
?>

<style>
.track-wrap { max-width: 800px; margin: 0 auto; padding: 32px 24px 80px; }
.track-form {
  background: white; border: 1px solid var(--paper-line);
  border-radius: var(--r-lg); padding: 32px;
  margin-bottom: 24px;
}
.track-form h3 {
  font-family: 'Fraunces', serif;
  color: var(--primary-dark); margin-bottom: 20px;
}

.timeline {
  position: relative;
  padding-left: 32px;
  margin: 24px 0;
}
.timeline::before {
  content: ""; position: absolute;
  left: 11px; top: 8px; bottom: 8px;
  width: 2px; background: var(--paper-line);
}
.tl-step { position: relative; padding: 12px 0 12px 0; }
.tl-step::before {
  content: ""; position: absolute;
  left: -28px; top: 16px;
  width: 16px; height: 16px;
  border-radius: 50%;
  background: white;
  border: 2px solid var(--paper-line);
}
.tl-step.done::before {
  background: var(--green);
  border-color: var(--green);
}
.tl-step.current::before {
  background: var(--primary);
  border-color: var(--primary);
  box-shadow: 0 0 0 4px rgba(139, 69, 19, 0.15);
}
.tl-step h4 {
  font-family: 'Fraunces', serif;
  font-size: 1rem;
  color: var(--ink-soft);
  margin-bottom: 4px;
}
.tl-step.done h4, .tl-step.current h4 {
  color: var(--primary-dark);
}
.tl-step p {
  font-size: 0.84rem;
  color: var(--muted);
}

.order-summary-row {
  display: flex; justify-content: space-between;
  padding: 8px 0; font-size: 0.92rem;
  border-bottom: 1px solid var(--paper-line);
}
.order-summary-row:last-child { border-bottom: none; }
</style>

<div class="page-head">
  <h1>Track Your Order</h1>
  <p class="desc">Enter your order number and email to see status</p>
</div>

<div class="track-wrap">

<?php if (!$order): ?>

<?php if ($error): ?>
<div class="flash flash-error"><?= e($error) ?></div>
<?php endif; ?>

<div class="track-form">
  <h3>Find Your Order</h3>
  <form method="get">
    <div class="form-group">
      <label>Order Number <span class="required">*</span></label>
      <input type="text" class="form-control" name="order" required
             value="<?= e($order_number) ?>"
             placeholder="PYO250506ABCDE">
    </div>
    <div class="form-group">
      <label>Email Address <span class="required">*</span></label>
      <input type="email" class="form-control" name="email" required
             value="<?= e($email) ?>"
             placeholder="your@email.com">
    </div>
    <button type="submit" class="btn btn-primary btn-block">Track Order</button>
  </form>
</div>

<?php else:
$status_steps = [
    'placed' => 'Order Placed',
    'confirmed' => 'Order Confirmed',
    'packed' => 'Packed',
    'shipped' => 'Shipped',
    'delivered' => 'Delivered'
];
$status_keys = array_keys($status_steps);
$current_idx = array_search($order['order_status'], $status_keys);
if ($current_idx === false) $current_idx = 0;
?>

<div class="track-form">
  <h3>Order #<?= e($order['order_number']) ?></h3>
  <p style="color: var(--muted); margin-bottom: 20px;">
    Placed on <?= date('d M Y, h:i A', strtotime($order['created_at'])) ?>
  </p>

  <?php if (in_array($order['order_status'], ['cancelled','returned'])): ?>
    <div class="flash flash-warning">
      Order Status: <strong><?= e(ucfirst($order['order_status'])) ?></strong>
    </div>
  <?php else: ?>
  <div class="timeline">
    <?php foreach ($status_steps as $key => $label):
      $idx = array_search($key, $status_keys);
      $cls = ($idx < $current_idx) ? 'done' : (($idx === $current_idx) ? 'current' : '');
    ?>
    <div class="tl-step <?= $cls ?>">
      <h4><?= e($label) ?></h4>
      <?php if ($idx === $current_idx): ?>
        <p>Current status</p>
      <?php elseif ($idx < $current_idx): ?>
        <p>Completed</p>
      <?php endif; ?>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <?php if ($order['tracking_number']): ?>
  <div class="flash flash-info">
    Tracking Number: <strong><?= e($order['tracking_number']) ?></strong>
  </div>
  <?php endif; ?>
</div>

<div class="track-form">
  <h3>Order Items</h3>
  <?php foreach ($items as $item): ?>
  <div class="order-summary-row">
    <span><?= e($item['product_name']) ?> <?= $item['variant_name'] ? '(' . e($item['variant_name']) . ')' : '' ?> &times; <?= $item['quantity'] ?></span>
    <span><?= money($item['line_total']) ?></span>
  </div>
  <?php endforeach; ?>
  <div class="order-summary-row"><strong>Total</strong><strong><?= money($order['total']) ?></strong></div>
  <div style="margin-top: 16px; font-size: 0.88rem; color: var(--muted);">
    Payment: <?= $order['payment_method'] === 'cod' ? 'Cash on Delivery' : 'Online' ?>
    &middot; <?= e(ucfirst($order['payment_status'])) ?>
  </div>
</div>

<a href="/track-order.php" class="btn btn-outline">Track Another Order</a>

<?php endif; ?>

</div>

<?php include __DIR__ . '/includes/footer.php'; ?>

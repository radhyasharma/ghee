<?php
require_once __DIR__ . '/includes/functions.php';

$order_number = input('order');
if (!$order_number) redirect('/');

$order = db_fetch("SELECT * FROM orders WHERE order_number = ?", [$order_number]);
if (!$order) {
    flash('error', 'Order not found.');
    redirect('/');
}

$items = db_fetch_all("SELECT * FROM order_items WHERE order_id = ?", [$order['id']]);

$current_page = '';
$page_title = 'Order Confirmed - ' . $order_number;

include __DIR__ . '/includes/header.php';
?>

<style>
.ty-wrap { max-width: 800px; margin: 0 auto; padding: 60px 24px 80px; text-align: center; }
.ty-icon {
  width: 90px; height: 90px;
  background: var(--green); color: white;
  border-radius: 50%;
  display: flex; align-items: center; justify-content: center;
  margin: 0 auto 24px;
  box-shadow: 0 8px 22px rgba(63,95,59,0.3);
}
.ty-icon svg { width: 44px; height: 44px; }
.ty-wrap h1 {
  font-family: 'Fraunces', serif;
  font-style: italic;
  color: var(--primary-dark);
  margin-bottom: 12px;
}
.ty-wrap .order-num {
  font-family: 'Fraunces', serif;
  font-size: 1.4rem;
  color: var(--primary);
  margin-bottom: 8px;
}
.ty-wrap .lead {
  color: var(--muted);
  font-size: 1.05rem;
  margin-bottom: 36px;
  line-height: 1.6;
}
.ty-card {
  background: white;
  border: 1px solid var(--paper-line);
  border-radius: var(--r-lg);
  padding: 28px;
  text-align: left;
  margin-bottom: 24px;
}
.ty-card h3 {
  font-family: 'Fraunces', serif;
  color: var(--primary-dark);
  margin-bottom: 16px;
  font-size: 1.2rem;
}
.ty-row {
  display: flex; justify-content: space-between;
  padding: 8px 0;
  font-size: 0.94rem;
}
.ty-row.total {
  border-top: 1px solid var(--paper-line);
  margin-top: 8px; padding-top: 14px;
  font-family: 'Fraunces', serif;
  font-size: 1.2rem; font-weight: 700;
  color: var(--primary-dark);
}
.ty-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
@media (max-width: 600px) { .ty-grid { grid-template-columns: 1fr; } }
.ty-info-block {
  background: var(--bg-paper);
  padding: 16px 18px;
  border-radius: var(--r-md);
  font-size: 0.9rem;
  line-height: 1.6;
}
.ty-info-block strong {
  display: block;
  font-family: 'Fraunces', serif;
  color: var(--primary-dark);
  margin-bottom: 6px;
  font-size: 0.78rem;
  letter-spacing: 0.1em;
  text-transform: uppercase;
}
.ty-pay-status {
  display: inline-block;
  padding: 4px 12px;
  border-radius: 30px;
  font-size: 0.78rem;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 0.06em;
}
.ty-pay-status.paid { background: var(--green); color: white; }
.ty-pay-status.pending { background: var(--gold); color: var(--ink); }
.ty-pay-status.failed { background: #c0392b; color: white; }

.ty-actions { display: flex; gap: 12px; justify-content: center; flex-wrap: wrap; margin-top: 24px; }
</style>

<div class="ty-wrap">
  <div class="ty-icon">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
      <path d="M5 13l4 4L19 7"/>
    </svg>
  </div>

  <h1>Thank you for your order</h1>
  <p class="order-num">Order #<?= e($order_number) ?></p>
  <p class="lead">
    A confirmation email has been sent to <strong><?= e($order['customer_email']) ?></strong>.<br>
    We'll dispatch your order within 24-48 hours.
  </p>

  <div class="ty-card">
    <h3>Order Details</h3>
    <?php foreach ($items as $item): ?>
    <div class="ty-row">
      <span><?= e($item['product_name']) ?> <?= $item['variant_name'] ? '(' . e($item['variant_name']) . ')' : '' ?> &times; <?= $item['quantity'] ?></span>
      <span><?= money($item['line_total']) ?></span>
    </div>
    <?php endforeach; ?>
    <div class="ty-row"><span>Subtotal</span><span><?= money($order['subtotal']) ?></span></div>
    <div class="ty-row">
      <span>Shipping</span>
      <span><?= $order['shipping_charge'] > 0 ? money($order['shipping_charge']) : 'FREE' ?></span>
    </div>
    <div class="ty-row total"><span>Total Paid</span><span><?= money($order['total']) ?></span></div>
  </div>

  <div class="ty-card">
    <div class="ty-grid">
      <div class="ty-info-block">
        <strong>Shipping To</strong>
        <?= e($order['customer_name']) ?><br>
        <?= e($order['address_line1']) ?><?= $order['address_line2'] ? ', ' . e($order['address_line2']) : '' ?><br>
        <?= e($order['city']) ?>, <?= e($order['state']) ?> <?= e($order['pincode']) ?><br>
        <?= e($order['customer_phone']) ?>
      </div>
      <div class="ty-info-block">
        <strong>Payment</strong>
        Method: <?= $order['payment_method'] === 'cod' ? 'Cash on Delivery' : 'Online (Razorpay)' ?><br>
        Status: <span class="ty-pay-status <?= e($order['payment_status']) ?>"><?= e($order['payment_status']) ?></span><br>
        <?php if ($order['payment_method'] === 'cod'): ?>
          <em>Please keep <?= money($order['total']) ?> ready at delivery.</em>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="ty-actions">
    <a href="/track-order.php?order=<?= e($order_number) ?>&email=<?= e($order['customer_email']) ?>" class="btn btn-primary">Track Order</a>
    <a href="/shop.php" class="btn btn-outline">Continue Shopping</a>
  </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>

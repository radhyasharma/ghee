<?php
$page_title = 'Dashboard';
$current_admin_page = 'dashboard';
require_once __DIR__ . '/_header.php';

// Stats
$today = date('Y-m-d');
$week_ago = date('Y-m-d', strtotime('-7 days'));
$month_ago = date('Y-m-d', strtotime('-30 days'));

$orders_today = (int) db_fetch("SELECT COUNT(*) AS c FROM orders WHERE DATE(created_at) = ?", [$today])['c'];
$orders_week = (int) db_fetch("SELECT COUNT(*) AS c FROM orders WHERE DATE(created_at) >= ?", [$week_ago])['c'];
$orders_month = (int) db_fetch("SELECT COUNT(*) AS c FROM orders WHERE DATE(created_at) >= ?", [$month_ago])['c'];
$revenue_month = (float) db_fetch(
    "SELECT COALESCE(SUM(total), 0) AS s FROM orders
     WHERE DATE(created_at) >= ? AND payment_status IN ('paid', 'pending')
     AND order_status NOT IN ('cancelled')",
    [$month_ago]
)['s'];

$pending_orders = (int) db_fetch("SELECT COUNT(*) AS c FROM orders WHERE order_status = 'placed'")['c'];
$total_products = (int) db_fetch("SELECT COUNT(*) AS c FROM products WHERE is_active = 1")['c'];
$total_subscribers = (int) db_fetch("SELECT COUNT(*) AS c FROM newsletter_subscribers WHERE is_active = 1")['c'];

$recent_orders = db_fetch_all(
    "SELECT * FROM orders ORDER BY created_at DESC LIMIT 10"
);
$low_stock = db_fetch_all(
    "SELECT * FROM products WHERE is_active = 1 AND stock <= 10 AND stock > 0
     ORDER BY stock ASC LIMIT 8"
);

$status_badges = [
    'placed' => 'badge-warning',
    'confirmed' => 'badge-info',
    'packed' => 'badge-info',
    'shipped' => 'badge-info',
    'delivered' => 'badge-success',
    'cancelled' => 'badge-danger',
    'returned' => 'badge-danger',
];
$pay_badges = [
    'paid' => 'badge-success',
    'pending' => 'badge-warning',
    'failed' => 'badge-danger',
    'refunded' => 'badge-muted',
];
?>

<div class="page-header">
  <div>
    <div class="crumb">Welcome back</div>
    <h1>Dashboard</h1>
  </div>
  <div>
    <a href="/admin/product-edit.php" class="btn btn-primary">+ New Product</a>
  </div>
</div>

<div class="stat-grid">
  <div class="stat-card">
    <div class="label">Orders Today</div>
    <div class="value"><?= $orders_today ?></div>
    <div class="meta"><?= $orders_week ?> this week</div>
  </div>
  <div class="stat-card green">
    <div class="label">Revenue (30 days)</div>
    <div class="value"><?= money_short($revenue_month) ?></div>
    <div class="meta"><?= $orders_month ?> orders</div>
  </div>
  <div class="stat-card gold">
    <div class="label">Pending Orders</div>
    <div class="value"><?= $pending_orders ?></div>
    <div class="meta">Need confirmation</div>
  </div>
  <div class="stat-card accent">
    <div class="label">Active Products</div>
    <div class="value"><?= $total_products ?></div>
    <div class="meta"><?= $total_subscribers ?> subscribers</div>
  </div>
</div>

<div class="table-wrap" style="margin-bottom: 20px;">
  <div class="table-head">
    <h3>Recent Orders</h3>
    <a href="/admin/orders.php" class="btn btn-outline btn-sm">View All</a>
  </div>
  <?php if (empty($recent_orders)): ?>
    <div class="empty-row">No orders yet.</div>
  <?php else: ?>
  <table class="data-table">
    <thead>
      <tr>
        <th>Order #</th>
        <th>Customer</th>
        <th>Status</th>
        <th>Payment</th>
        <th class="num">Total</th>
        <th>Date</th>
        <th></th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($recent_orders as $o): ?>
      <tr>
        <td><strong><?= e($o['order_number']) ?></strong></td>
        <td><?= e($o['customer_name']) ?><br><small style="color: var(--muted);"><?= e($o['customer_email']) ?></small></td>
        <td><span class="badge <?= $status_badges[$o['order_status']] ?? 'badge-muted' ?>"><?= e($o['order_status']) ?></span></td>
        <td>
          <span class="badge <?= $pay_badges[$o['payment_status']] ?? 'badge-muted' ?>"><?= e($o['payment_status']) ?></span>
          <small style="color: var(--muted); display: block;"><?= e($o['payment_method']) ?></small>
        </td>
        <td class="num"><?= money($o['total']) ?></td>
        <td><?= date('d M, H:i', strtotime($o['created_at'])) ?></td>
        <td class="actions"><a href="/admin/order-detail.php?id=<?= $o['id'] ?>">View</a></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>
</div>

<?php if (!empty($low_stock)): ?>
<div class="table-wrap">
  <div class="table-head">
    <h3>Low Stock Alert</h3>
    <a href="/admin/products.php" class="btn btn-outline btn-sm">All Products</a>
  </div>
  <table class="data-table">
    <thead>
      <tr><th>Product</th><th class="num">Stock</th><th class="num">Price</th><th></th></tr>
    </thead>
    <tbody>
      <?php foreach ($low_stock as $p): ?>
      <tr>
        <td><?= e($p['name']) ?></td>
        <td class="num"><span class="badge badge-warning"><?= $p['stock'] ?> left</span></td>
        <td class="num"><?= money($p['price']) ?></td>
        <td class="actions"><a href="/admin/product-edit.php?id=<?= $p['id'] ?>">Edit</a></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/_footer.php'; ?>

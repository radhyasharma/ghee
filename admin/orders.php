<?php
$page_title = 'Orders';
$current_admin_page = 'orders';
require_once __DIR__ . '/_header.php';

$status = input('status');
$payment_status = input('payment_status');
$search = input('q');
$page = max(1, input_int('page', 1));
$per_page = 25;

$where = ["1=1"];
$params = [];
if ($status) { $where[] = "order_status = ?"; $params[] = $status; }
if ($payment_status) { $where[] = "payment_status = ?"; $params[] = $payment_status; }
if ($search !== '') {
    $where[] = "(order_number LIKE ? OR customer_name LIKE ? OR customer_email LIKE ? OR customer_phone LIKE ?)";
    $params[] = "%$search%"; $params[] = "%$search%"; $params[] = "%$search%"; $params[] = "%$search%";
}
$where_sql = implode(' AND ', $where);

$total = (int) db_fetch("SELECT COUNT(*) AS c FROM orders WHERE $where_sql", $params)['c'];
$pg = paginate($total, $per_page, $page);

$orders = db_fetch_all(
    "SELECT * FROM orders WHERE $where_sql ORDER BY created_at DESC LIMIT $per_page OFFSET {$pg['offset']}",
    $params
);

$status_badges = [
    'placed' => 'badge-warning', 'confirmed' => 'badge-info', 'packed' => 'badge-info',
    'shipped' => 'badge-info', 'delivered' => 'badge-success',
    'cancelled' => 'badge-danger', 'returned' => 'badge-danger',
];
$pay_badges = [
    'paid' => 'badge-success', 'pending' => 'badge-warning',
    'failed' => 'badge-danger', 'refunded' => 'badge-muted',
];

function pg_url($overrides = []) {
    $q = array_merge($_GET, $overrides);
    foreach ($q as $k => $v) if ($v === '' || $v === null) unset($q[$k]);
    return '?' . http_build_query($q);
}
?>

<div class="page-header">
  <div>
    <div class="crumb"><a href="/admin/">Dashboard</a> / Orders</div>
    <h1>Orders</h1>
  </div>
</div>

<div class="card">
  <form method="get" class="filters-bar">
    <input type="search" class="form-control" name="q" value="<?= e($search) ?>" placeholder="Search by order#, name, email, phone...">
    <select class="form-control" name="status">
      <option value="">All statuses</option>
      <?php foreach (['placed','confirmed','packed','shipped','delivered','cancelled','returned'] as $s): ?>
      <option value="<?= $s ?>" <?= $status === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
      <?php endforeach; ?>
    </select>
    <select class="form-control" name="payment_status">
      <option value="">All payments</option>
      <?php foreach (['paid','pending','failed','refunded'] as $s): ?>
      <option value="<?= $s ?>" <?= $payment_status === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
      <?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn-primary">Filter</button>
    <?php if ($status || $payment_status || $search): ?>
    <a href="/admin/orders.php" class="btn btn-outline">Clear</a>
    <?php endif; ?>
  </form>
</div>

<div class="table-wrap">
  <div class="table-head">
    <h3>All Orders</h3>
    <span style="font-size: 0.84rem; color: var(--muted);">Showing <?= count($orders) ?> of <?= $total ?></span>
  </div>
  <?php if (empty($orders)): ?>
    <div class="empty-row">No orders found.</div>
  <?php else: ?>
  <div style="overflow-x: auto;">
  <table class="data-table">
    <thead>
      <tr>
        <th>Order #</th>
        <th>Customer</th>
        <th>Items</th>
        <th>Order Status</th>
        <th>Payment</th>
        <th class="num">Total</th>
        <th>Date</th>
        <th></th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($orders as $o):
        $item_count = db_fetch("SELECT COUNT(*) AS c, SUM(quantity) AS q FROM order_items WHERE order_id = ?", [$o['id']]);
      ?>
      <tr>
        <td><strong><?= e($o['order_number']) ?></strong></td>
        <td>
          <?= e($o['customer_name']) ?>
          <br><small style="color: var(--muted);"><?= e($o['customer_email']) ?></small>
        </td>
        <td><?= (int)$item_count['c'] ?> products / <?= (int)$item_count['q'] ?> units</td>
        <td><span class="badge <?= $status_badges[$o['order_status']] ?? 'badge-muted' ?>"><?= e($o['order_status']) ?></span></td>
        <td>
          <span class="badge <?= $pay_badges[$o['payment_status']] ?? 'badge-muted' ?>"><?= e($o['payment_status']) ?></span>
          <br><small style="color: var(--muted);"><?= strtoupper($o['payment_method']) ?></small>
        </td>
        <td class="num"><?= money($o['total']) ?></td>
        <td><?= date('d M Y', strtotime($o['created_at'])) ?><br><small style="color: var(--muted);"><?= date('H:i', strtotime($o['created_at'])) ?></small></td>
        <td class="actions"><a href="/admin/order-detail.php?id=<?= $o['id'] ?>">View</a></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  </div>
  <?php endif; ?>
</div>

<?php if ($pg['total_pages'] > 1): ?>
<div class="pagination">
  <a href="<?= pg_url(['page' => max(1, $pg['current']-1)]) ?>" class="<?= !$pg['has_prev']?'disabled':'' ?>">&laquo;</a>
  <?php for ($i = max(1, $pg['current']-2); $i <= min($pg['total_pages'], $pg['current']+2); $i++): ?>
    <?php if ($i === $pg['current']): ?>
      <span class="current"><?= $i ?></span>
    <?php else: ?>
      <a href="<?= pg_url(['page' => $i]) ?>"><?= $i ?></a>
    <?php endif; ?>
  <?php endfor; ?>
  <a href="<?= pg_url(['page' => min($pg['total_pages'], $pg['current']+1)]) ?>" class="<?= !$pg['has_next']?'disabled':'' ?>">&raquo;</a>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/_footer.php'; ?>

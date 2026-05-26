<?php
$page_title = 'Customers';
$current_admin_page = 'customers';
require_once __DIR__ . '/_header.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    if (input('action') === 'delete') {
        db_query("DELETE FROM customers WHERE id = ?", [input_int('id')]);
        flash('success', 'Customer deleted.');
    }
    redirect('/admin/customers.php');
}

$search = input('q');
$page = max(1, input_int('page', 1));
$per_page = 25;

$where = ["1=1"]; $params = [];
if ($search !== '') {
    $where[] = "(whatsapp_number LIKE ? OR name LIKE ? OR email LIKE ?)";
    $params[] = "%$search%"; $params[] = "%$search%"; $params[] = "%$search%";
}
$where_sql = implode(' AND ', $where);

$total = (int) db_fetch("SELECT COUNT(*) AS c FROM customers WHERE $where_sql", $params)['c'];
$pg = paginate($total, $per_page, $page);

$customers = db_fetch_all(
    "SELECT c.*,
       (SELECT COUNT(*) FROM orders WHERE customer_id = c.id) AS order_count,
       (SELECT COALESCE(SUM(total),0) FROM orders WHERE customer_id = c.id AND payment_status IN ('paid','pending') AND order_status NOT IN ('cancelled')) AS lifetime_value
     FROM customers c WHERE $where_sql ORDER BY c.id DESC LIMIT $per_page OFFSET {$pg['offset']}",
    $params
);

function pg_url($overrides = []) {
    $q = array_merge($_GET, $overrides);
    foreach ($q as $k => $v) if ($v === '' || $v === null) unset($q[$k]);
    return '?' . http_build_query($q);
}

// CSV export
if (input('export') === 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="customers-' . date('Y-m-d') . '.csv"');
    $rows = db_fetch_all("SELECT whatsapp_number, name, email, default_city, default_state, default_pincode, created_at, last_login_at FROM customers ORDER BY id DESC");
    $out = fopen('php://output', 'w');
    fputcsv($out, ['WhatsApp','Name','Email','City','State','Pincode','Created','Last Login']);
    foreach ($rows as $r) {
        fputcsv($out, [$r['whatsapp_number'], $r['name'], $r['email'], $r['default_city'], $r['default_state'], $r['default_pincode'], $r['created_at'], $r['last_login_at']]);
    }
    fclose($out); exit;
}
?>

<div class="page-header">
  <div>
    <div class="crumb"><a href="/admin/">Dashboard</a> / Customers</div>
    <h1>Customers</h1>
  </div>
  <div>
    <a href="?export=csv" class="btn btn-outline">Export CSV</a>
  </div>
</div>

<div class="card">
  <form method="get" class="filters-bar">
    <input type="search" class="form-control" name="q" value="<?= e($search) ?>" placeholder="Search by phone, name, email...">
    <button type="submit" class="btn btn-primary">Filter</button>
    <?php if ($search): ?>
    <a href="/admin/customers.php" class="btn btn-outline">Clear</a>
    <?php endif; ?>
  </form>
</div>

<div class="table-wrap">
  <div class="table-head">
    <h3>All Customers (<?= $total ?>)</h3>
    <small style="color: var(--muted);">Authenticated via WhatsApp OTP</small>
  </div>
  <?php if (empty($customers)): ?>
    <div class="empty-row">No customers yet.</div>
  <?php else: ?>
  <div style="overflow-x: auto;">
  <table class="data-table">
    <thead>
      <tr>
        <th>Customer</th>
        <th>WhatsApp</th>
        <th>Email</th>
        <th class="num">Orders</th>
        <th class="num">Lifetime Value</th>
        <th>Joined</th>
        <th>Last Login</th>
        <th></th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($customers as $c): ?>
      <tr>
        <td><strong><?= e($c['name'] ?: '—') ?></strong></td>
        <td><a href="https://wa.me/<?= e(preg_replace('/\D/', '', $c['whatsapp_number'])) ?>" target="_blank"><?= e($c['whatsapp_number']) ?></a></td>
        <td><?= $c['email'] ? '<a href="mailto:' . e($c['email']) . '">' . e($c['email']) . '</a>' : '—' ?></td>
        <td class="num"><?= $c['order_count'] ?></td>
        <td class="num"><?= money($c['lifetime_value']) ?></td>
        <td><?= date('d M Y', strtotime($c['created_at'])) ?></td>
        <td><?= $c['last_login_at'] ? date('d M, H:i', strtotime($c['last_login_at'])) : '—' ?></td>
        <td class="actions">
          <a href="/admin/orders.php?q=<?= e($c['whatsapp_number']) ?>">Orders</a>
          <form method="post" style="display:inline;">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" value="<?= $c['id'] ?>">
            <button type="submit" class="danger" data-confirm="Delete this customer? Orders will remain but become unlinked.">Delete</button>
          </form>
        </td>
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
    <?php if ($i === $pg['current']): ?><span class="current"><?= $i ?></span>
    <?php else: ?><a href="<?= pg_url(['page' => $i]) ?>"><?= $i ?></a><?php endif; ?>
  <?php endfor; ?>
  <a href="<?= pg_url(['page' => min($pg['total_pages'], $pg['current']+1)]) ?>" class="<?= !$pg['has_next']?'disabled':'' ?>">&raquo;</a>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/_footer.php'; ?>

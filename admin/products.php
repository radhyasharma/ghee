<?php
$page_title = 'Products';
$current_admin_page = 'products';
require_once __DIR__ . '/_header.php';

// Handle bulk actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = input('bulk_action');
    $ids = $_POST['ids'] ?? [];
    if (!empty($ids) && $action) {
        $ids = array_map('intval', $ids);
        $ph = implode(',', array_fill(0, count($ids), '?'));
        if ($action === 'delete') {
            db_query("DELETE FROM products WHERE id IN ($ph)", $ids);
            flash('success', count($ids) . ' product(s) deleted.');
        } elseif ($action === 'activate') {
            db_query("UPDATE products SET is_active = 1 WHERE id IN ($ph)", $ids);
            flash('success', count($ids) . ' product(s) activated.');
        } elseif ($action === 'deactivate') {
            db_query("UPDATE products SET is_active = 0 WHERE id IN ($ph)", $ids);
            flash('success', count($ids) . ' product(s) deactivated.');
        }
        redirect('/admin/products.php');
    }
}

$search = input('q');
$cat = input_int('category', 0);
$page = max(1, input_int('page', 1));
$per_page = 25;

$where = ["1=1"]; $params = [];
if ($search !== '') { $where[] = "(p.name LIKE ? OR p.sku LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; }
if ($cat > 0) { $where[] = "p.category_id = ?"; $params[] = $cat; }
$where_sql = implode(' AND ', $where);

$total = (int) db_fetch("SELECT COUNT(*) AS c FROM products p WHERE $where_sql", $params)['c'];
$pg = paginate($total, $per_page, $page);

$products = db_fetch_all(
    "SELECT p.*, c.name AS category_name
     FROM products p LEFT JOIN categories c ON c.id = p.category_id
     WHERE $where_sql ORDER BY p.id DESC LIMIT $per_page OFFSET {$pg['offset']}",
    $params
);

$categories = db_fetch_all("SELECT * FROM categories ORDER BY sort_order, name");

function pg_url($overrides = []) {
    $q = array_merge($_GET, $overrides);
    foreach ($q as $k => $v) if ($v === '' || $v === null) unset($q[$k]);
    return '?' . http_build_query($q);
}
?>

<div class="page-header">
  <div>
    <div class="crumb"><a href="/admin/">Dashboard</a> / Products</div>
    <h1>Products</h1>
  </div>
  <div>
    <a href="/admin/product-edit.php" class="btn btn-primary">+ New Product</a>
  </div>
</div>

<div class="card">
  <form method="get" class="filters-bar">
    <input type="search" class="form-control" name="q" value="<?= e($search) ?>" placeholder="Search name or SKU...">
    <select class="form-control" name="category">
      <option value="">All categories</option>
      <?php foreach ($categories as $c): ?>
      <option value="<?= $c['id'] ?>" <?= $cat === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
      <?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn-primary">Filter</button>
    <?php if ($search || $cat): ?>
    <a href="/admin/products.php" class="btn btn-outline">Clear</a>
    <?php endif; ?>
  </form>
</div>

<form method="post" id="bulkForm">
  <?= csrf_field() ?>
  <div class="table-wrap">
    <div class="table-head">
      <h3>All Products (<?= $total ?>)</h3>
      <div style="display: flex; gap: 8px; align-items: center;">
        <select name="bulk_action" class="form-control" style="font-size: 0.84rem; padding: 7px 30px 7px 10px;">
          <option value="">Bulk action...</option>
          <option value="activate">Activate</option>
          <option value="deactivate">Deactivate</option>
          <option value="delete">Delete</option>
        </select>
        <button type="submit" class="btn btn-outline btn-sm" data-confirm="Apply selected action to checked products?">Apply</button>
      </div>
    </div>
    <?php if (empty($products)): ?>
      <div class="empty-row">No products found. <a href="/admin/product-edit.php">Add your first product</a>.</div>
    <?php else: ?>
    <div style="overflow-x: auto;">
    <table class="data-table">
      <thead>
        <tr>
          <th><input type="checkbox" id="selectAll"></th>
          <th></th>
          <th>Name</th>
          <th>Category</th>
          <th class="num">Price</th>
          <th class="num">Stock</th>
          <th class="center">Active</th>
          <th class="center">Featured</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($products as $p): ?>
        <tr>
          <td><input type="checkbox" name="ids[]" value="<?= $p['id'] ?>" class="row-check"></td>
          <td>
            <?php if ($p['image']): ?>
              <img src="<?= e(img_url($p['image'])) ?>" class="row-img" alt="">
            <?php else: ?>
              <div style="width:40px;height:40px;background:#FAF6EE;border-radius:6px;display:flex;align-items:center;justify-content:center;">🌾</div>
            <?php endif; ?>
          </td>
          <td>
            <strong><?= e($p['name']) ?></strong>
            <br><small style="color: var(--muted);"><?= e($p['sku'] ?: 'no-sku') ?></small>
          </td>
          <td><?= e($p['category_name'] ?: '—') ?></td>
          <td class="num"><?= money($p['price']) ?></td>
          <td class="num">
            <?php if ($p['stock'] > 10): ?>
              <span style="color: var(--green);"><?= $p['stock'] ?></span>
            <?php elseif ($p['stock'] > 0): ?>
              <span class="badge badge-warning"><?= $p['stock'] ?> left</span>
            <?php else: ?>
              <span class="badge badge-danger">Out</span>
            <?php endif; ?>
          </td>
          <td class="center">
            <?= $p['is_active'] ? '<span class="badge badge-success">Yes</span>' : '<span class="badge badge-muted">No</span>' ?>
          </td>
          <td class="center">
            <?= $p['is_featured'] ? '★' : '—' ?>
          </td>
          <td class="actions">
            <a href="/admin/product-edit.php?id=<?= $p['id'] ?>">Edit</a>
            <a href="/product.php?slug=<?= e($p['slug']) ?>" target="_blank">View</a>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    </div>
    <?php endif; ?>
  </div>
</form>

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

<script>
document.getElementById('selectAll').addEventListener('change', e => {
  document.querySelectorAll('.row-check').forEach(c => c.checked = e.target.checked);
});
</script>

<?php require_once __DIR__ . '/_footer.php'; ?>

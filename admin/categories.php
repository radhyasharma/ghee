<?php
$page_title = 'Categories';
$current_admin_page = 'categories';
require_once __DIR__ . '/_header.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = input('action');

    if ($action === 'save') {
        $cid = input_int('id');
        $name = input('name');
        $slug = input('slug') ?: slugify($name);
        $desc = input('description');
        $sort = input_int('sort_order');
        $active = input_int('is_active');

        if (!$name) { flash('error', 'Name required.'); redirect('/admin/categories.php'); }

        if ($cid > 0) {
            db_query("UPDATE categories SET name=?, slug=?, description=?, sort_order=?, is_active=? WHERE id=?",
                [$name, $slug, $desc, $sort, $active, $cid]);
            flash('success', 'Category updated.');
        } else {
            db_insert("INSERT INTO categories (name, slug, description, sort_order, is_active) VALUES (?,?,?,?,?)",
                [$name, $slug, $desc, $sort, $active]);
            flash('success', 'Category created.');
        }
        redirect('/admin/categories.php');
    }

    if ($action === 'delete') {
        $cid = input_int('id');
        db_query("DELETE FROM categories WHERE id = ?", [$cid]);
        flash('success', 'Category deleted.');
        redirect('/admin/categories.php');
    }
}

$edit_id = input_int('edit', 0);
$editing = $edit_id ? db_fetch("SELECT * FROM categories WHERE id = ?", [$edit_id]) : null;
if (!$editing) $editing = ['id'=>0,'name'=>'','slug'=>'','description'=>'','sort_order'=>0,'is_active'=>1];

$ocount_select = _product_options_available()
    ? "(SELECT COUNT(*) FROM product_options WHERE category_id = c.id AND product_id IS NULL)"
    : "0";

$categories = db_fetch_all(
    "SELECT c.*,
            (SELECT COUNT(*) FROM products WHERE category_id = c.id) AS pcount,
            $ocount_select AS ocount
     FROM categories c ORDER BY c.sort_order, c.name"
);
?>

<div class="page-header">
  <div>
    <div class="crumb"><a href="/admin/">Dashboard</a> / Categories</div>
    <h1>Categories</h1>
  </div>
</div>

<div style="display: grid; grid-template-columns: 1fr 2fr; gap: 20px;">

  <div class="card">
    <h3 class="card-title"><?= $editing['id'] ? 'Edit' : 'Add' ?> Category</h3>
    <form method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="save">
      <input type="hidden" name="id" value="<?= $editing['id'] ?>">
      <div class="form-group">
        <label>Name <span class="required">*</span></label>
        <input type="text" name="name" class="form-control" required value="<?= e($editing['name']) ?>">
      </div>
      <div class="form-group">
        <label>Slug</label>
        <input type="text" name="slug" class="form-control" value="<?= e($editing['slug']) ?>" data-slug-from="name">
      </div>
      <div class="form-group">
        <label>Description</label>
        <textarea name="description" class="form-control" rows="3"><?= e($editing['description']) ?></textarea>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label>Sort Order</label>
          <input type="number" name="sort_order" class="form-control" value="<?= e($editing['sort_order']) ?>">
        </div>
        <div class="form-group">
          <label>&nbsp;</label>
          <label class="checkbox-row">
            <input type="checkbox" name="is_active" value="1" <?= $editing['is_active'] ? 'checked' : '' ?>>
            Active
          </label>
        </div>
      </div>
      <div style="display: flex; gap: 8px;">
        <button type="submit" class="btn btn-primary"><?= $editing['id'] ? 'Save' : 'Create' ?></button>
        <?php if ($editing['id']): ?>
        <a href="/admin/categories.php" class="btn btn-outline">Cancel</a>
        <?php endif; ?>
      </div>
    </form>
  </div>

  <div class="table-wrap">
    <div class="table-head"><h3>All Categories (<?= count($categories) ?>)</h3></div>
    <?php if (empty($categories)): ?>
      <div class="empty-row">No categories yet.</div>
    <?php else: ?>
    <table class="data-table">
      <thead>
        <tr><th>Name</th><th>Slug</th><th class="num">Products</th><th class="num">Options</th><th>Sort</th><th>Active</th><th></th></tr>
      </thead>
      <tbody>
        <?php foreach ($categories as $c): ?>
        <tr>
          <td><strong><?= e($c['name']) ?></strong></td>
          <td><code><?= e($c['slug']) ?></code></td>
          <td class="num"><?= $c['pcount'] ?></td>
          <td class="num"><?= $c['ocount'] ?></td>
          <td><?= $c['sort_order'] ?></td>
          <td><?= $c['is_active'] ? '<span class="badge badge-success">Yes</span>' : '<span class="badge badge-muted">No</span>' ?></td>
          <td class="actions">
            <a href="?edit=<?= $c['id'] ?>">Edit</a>
            <a href="/admin/category-options.php?id=<?= $c['id'] ?>">Options</a>
            <form method="post" style="display:inline;">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?= $c['id'] ?>">
              <button type="submit" class="danger" data-confirm="Delete this category? Products in it will be uncategorized.">Delete</button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
  </div>
</div>

<?php require_once __DIR__ . '/_footer.php'; ?>

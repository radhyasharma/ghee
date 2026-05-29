<?php
/**
 * Admin: Option Groups & Values
 * Generic per-product / per-category modifiers (e.g. Bottle Type: Pet / Glass +₹50).
 */
$page_title = 'Option Groups';
$current_admin_page = 'option-groups';
require_once __DIR__ . '/_header.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = input('action');

    if ($action === 'save') {
        $gid          = input_int('id');
        $name         = input('name');
        $slug         = input('slug') ?: slugify($name);
        $display_type = input('display_type', 'radio');
        $is_required  = input_int('is_required');
        $sort_order   = input_int('sort_order');

        if (!$name) { flash('error', 'Name is required.'); redirect('/admin/option-groups.php' . ($gid ? '?edit=' . $gid : '')); }
        if (!in_array($display_type, ['radio','select'])) $display_type = 'radio';

        // Slug uniqueness
        $clash = db_fetch("SELECT id FROM option_groups WHERE slug = ? AND id != ?", [$slug, $gid]);
        if ($clash) $slug .= '-' . substr(uniqid(), -4);

        if ($gid > 0) {
            db_query(
                "UPDATE option_groups SET name=?, slug=?, display_type=?, is_required=?, sort_order=? WHERE id=?",
                [$name, $slug, $display_type, $is_required, $sort_order, $gid]
            );
        } else {
            $gid = db_insert(
                "INSERT INTO option_groups (name, slug, display_type, is_required, sort_order) VALUES (?,?,?,?,?)",
                [$name, $slug, $display_type, $is_required, $sort_order]
            );
        }

        // Save values
        $v_ids      = $_POST['value_id']     ?? [];
        $v_labels   = $_POST['value_label']  ?? [];
        $v_deltas   = $_POST['value_delta']  ?? [];
        $v_defaults = $_POST['value_default']?? [];   // checkbox by index
        $default_idx = isset($_POST['default_idx']) ? (int)$_POST['default_idx'] : -1;

        $kept = [];
        foreach ($v_labels as $idx => $label) {
            $label = trim((string)$label);
            if ($label === '') continue;
            $vid       = (int) ($v_ids[$idx] ?? 0);
            $delta     = (float) ($v_deltas[$idx] ?? 0);
            $is_def    = ($default_idx === (int)$idx) ? 1 : 0;

            if ($vid > 0) {
                db_query(
                    "UPDATE option_values SET label=?, price_delta=?, is_default=?, sort_order=? WHERE id=? AND group_id=?",
                    [$label, $delta, $is_def, $idx, $vid, $gid]
                );
                $kept[] = $vid;
            } else {
                $kept[] = db_insert(
                    "INSERT INTO option_values (group_id, label, price_delta, is_default, sort_order) VALUES (?,?,?,?,?)",
                    [$gid, $label, $delta, $is_def, $idx]
                );
            }
        }
        // Delete removed rows
        if (!empty($kept)) {
            $ph = implode(',', array_fill(0, count($kept), '?'));
            db_query("DELETE FROM option_values WHERE group_id = ? AND id NOT IN ($ph)",
                array_merge([$gid], $kept));
        } else {
            db_query("DELETE FROM option_values WHERE group_id = ?", [$gid]);
        }

        flash('success', 'Option group saved.');
        redirect('/admin/option-groups.php?edit=' . $gid);
    }

    if ($action === 'delete') {
        $gid = input_int('id');
        // FKs cascade values; pivots to product/category drop the link too.
        db_query("DELETE FROM option_groups WHERE id = ?", [$gid]);
        flash('success', 'Option group deleted.');
        redirect('/admin/option-groups.php');
    }
}

$edit_id = input_int('edit', 0);
$editing = $edit_id ? db_fetch("SELECT * FROM option_groups WHERE id = ?", [$edit_id]) : null;
if (!$editing) {
    $editing = ['id'=>0,'name'=>'','slug'=>'','display_type'=>'radio','is_required'=>1,'sort_order'=>0];
    $values  = [];
} else {
    $values = db_fetch_all(
        "SELECT * FROM option_values WHERE group_id = ? ORDER BY sort_order, id",
        [$editing['id']]
    );
}

$groups = db_fetch_all(
    "SELECT g.*,
            (SELECT COUNT(*) FROM option_values WHERE group_id = g.id) AS vcount,
            (SELECT COUNT(*) FROM category_option_groups WHERE group_id = g.id) AS ccount,
            (SELECT COUNT(*) FROM product_option_groups WHERE group_id = g.id) AS pcount
     FROM option_groups g
     ORDER BY g.sort_order, g.name"
);
?>

<div class="page-header">
  <div>
    <div class="crumb"><a href="/admin/">Dashboard</a> / Option Groups</div>
    <h1>Option Groups</h1>
    <p style="color: var(--muted); margin-top: 4px; font-size: 0.86rem;">
      Reusable variant modifiers, e.g. <em>Bottle Type</em> with <em>Pet Bottle</em> (no change) and <em>Glass Bottle</em> (+₹50).
      Attach a group to a category (so all its products inherit it) on the
      <a href="/admin/categories.php">Categories</a> page, or to a single product on its edit page.
    </p>
  </div>
</div>

<div style="display: grid; grid-template-columns: 1fr 1.4fr; gap: 20px;">

  <!-- ── EDITOR ────────────────────────────────── -->
  <div class="card">
    <h3 class="card-title"><?= $editing['id'] ? 'Edit' : 'Add' ?> Option Group</h3>
    <form method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="save">
      <input type="hidden" name="id" value="<?= (int)$editing['id'] ?>">

      <div class="form-group">
        <label>Name <span class="required">*</span></label>
        <input type="text" name="name" class="form-control" required value="<?= e($editing['name']) ?>" placeholder="e.g. Bottle Type">
      </div>
      <div class="form-row">
        <div class="form-group">
          <label>Slug</label>
          <input type="text" name="slug" class="form-control" value="<?= e($editing['slug']) ?>" data-slug-from="name" placeholder="bottle-type">
        </div>
        <div class="form-group">
          <label>Display</label>
          <select name="display_type" class="form-control">
            <option value="radio"  <?= $editing['display_type'] === 'radio'  ? 'selected' : '' ?>>Radio chips</option>
            <option value="select" <?= $editing['display_type'] === 'select' ? 'selected' : '' ?>>Dropdown</option>
          </select>
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label>Sort order</label>
          <input type="number" name="sort_order" class="form-control" value="<?= e($editing['sort_order']) ?>">
        </div>
        <div class="form-group">
          <label>&nbsp;</label>
          <label class="checkbox-row">
            <input type="checkbox" name="is_required" value="1" <?= (int)$editing['is_required'] === 1 ? 'checked' : '' ?>>
            Required (auto-pick default if user doesn't choose)
          </label>
        </div>
      </div>

      <h3 class="card-title" style="margin-top: 18px;">Values</h3>
      <p class="form-help" style="margin-bottom: 10px;">
        Each value adds its <strong>price delta</strong> to the chosen variant's price (use 0 for "no change", positive to up-charge, negative to discount).
        Pick exactly one row as the default.
      </p>

      <div class="variant-row-headers" style="grid-template-columns: 2fr 1fr 80px auto;">
        <div>Label</div><div>Price Delta (₹)</div><div class="center">Default?</div><div></div>
      </div>

      <div class="variant-editor" id="valueEditor">
        <?php foreach ($values as $idx => $v):
            $is_def = (int)$v['is_default'] === 1;
        ?>
        <div class="variant-row" style="grid-template-columns: 2fr 1fr 80px auto;">
          <input type="hidden" name="value_id[]" value="<?= (int)$v['id'] ?>">
          <input type="text" name="value_label[]" placeholder="e.g. Glass Bottle" value="<?= e($v['label']) ?>" required>
          <input type="number" step="0.01" name="value_delta[]" placeholder="0" value="<?= e($v['price_delta']) ?>" required>
          <label style="display:flex;align-items:center;justify-content:center;">
            <input type="radio" name="default_idx" value="<?= (int)$idx ?>" <?= $is_def ? 'checked' : '' ?>>
          </label>
          <button type="button" class="remove-variant" onclick="this.parentElement.remove()">&times;</button>
        </div>
        <?php endforeach; ?>
      </div>

      <button type="button" class="btn btn-outline btn-sm" onclick="addOptValue()">+ Add Value</button>

      <div style="display: flex; gap: 8px; margin-top: 18px;">
        <button type="submit" class="btn btn-primary"><?= $editing['id'] ? 'Save' : 'Create' ?></button>
        <?php if ($editing['id']): ?>
        <a href="/admin/option-groups.php" class="btn btn-outline">Cancel / new</a>
        <?php endif; ?>
      </div>
    </form>
  </div>

  <!-- ── LIST ──────────────────────────────────── -->
  <div class="table-wrap">
    <div class="table-head"><h3>All Groups (<?= count($groups) ?>)</h3></div>
    <?php if (empty($groups)): ?>
      <div class="empty-row">No option groups yet. Add one on the left to start.</div>
    <?php else: ?>
    <table class="data-table">
      <thead>
        <tr>
          <th>Name</th><th>Slug</th>
          <th class="num">Values</th><th class="num">Categories</th><th class="num">Products</th>
          <th>Sort</th><th></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($groups as $g): ?>
        <tr>
          <td><strong><?= e($g['name']) ?></strong>
              <?php if ((int)$g['is_required'] === 1): ?><br><span class="badge badge-info">Required</span><?php endif; ?>
          </td>
          <td><code><?= e($g['slug']) ?></code></td>
          <td class="num"><?= (int)$g['vcount'] ?></td>
          <td class="num"><?= (int)$g['ccount'] ?></td>
          <td class="num"><?= (int)$g['pcount'] ?></td>
          <td><?= (int)$g['sort_order'] ?></td>
          <td class="actions">
            <a href="?edit=<?= (int)$g['id'] ?>">Edit</a>
            <form method="post" style="display:inline;">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?= (int)$g['id'] ?>">
              <button type="submit" class="danger" data-confirm="Delete this group? Its values and all category/product attachments will be removed.">Delete</button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
  </div>
</div>

<script>
let __valueIdx = <?= max(count($values), 0) ?>;
function addOptValue() {
  const editor = document.getElementById('valueEditor');
  const idx = __valueIdx++;
  const row = document.createElement('div');
  row.className = 'variant-row';
  row.style.gridTemplateColumns = '2fr 1fr 80px auto';
  row.innerHTML = `
    <input type="hidden" name="value_id[]" value="0">
    <input type="text" name="value_label[]" placeholder="e.g. Glass Bottle" required>
    <input type="number" step="0.01" name="value_delta[]" placeholder="0" value="0" required>
    <label style="display:flex;align-items:center;justify-content:center;">
      <input type="radio" name="default_idx" value="${idx}">
    </label>
    <button type="button" class="remove-variant" onclick="this.parentElement.remove()">&times;</button>
  `;
  editor.appendChild(row);
}

/* Delete confirmation */
document.querySelectorAll('button[data-confirm]').forEach(b => {
  b.addEventListener('click', e => {
    if (!confirm(b.dataset.confirm)) e.preventDefault();
  });
});

/* Auto slug */
(function () {
  const slug = document.querySelector('input[data-slug-from]');
  if (!slug) return;
  const src = document.querySelector('input[name="' + slug.dataset.slugFrom + '"]');
  if (!src) return;
  src.addEventListener('input', () => {
    if (slug.dataset.userTouched) return;
    slug.value = src.value.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
  });
  slug.addEventListener('input', () => slug.dataset.userTouched = '1');
})();
</script>

<?php require_once __DIR__ . '/_footer.php'; ?>

<?php
/**
 * Category-level options manager.
 * Options defined here are inherited by EVERY product in the category.
 * Use this for things like "Bottle Type" on the Oil category.
 */
$page_title = 'Category Options';
$current_admin_page = 'categories';
require_once __DIR__ . '/_header.php';

$cid = input_int('id');
$category = $cid ? db_fetch("SELECT * FROM categories WHERE id = ?", [$cid]) : null;
if (!$category) { flash('error', 'Category not found.'); redirect('/admin/categories.php'); }

if (!_product_options_available()) {
    ?>
    <div class="page-header">
      <div>
        <div class="crumb"><a href="/admin/">Dashboard</a> / <a href="/admin/categories.php">Categories</a> / Options</div>
        <h1>Options for "<?= e($category['name']) ?>"</h1>
      </div>
    </div>
    <div class="card">
      <h3 class="card-title">Migration required</h3>
      <p style="margin-bottom: 12px;">The product-options feature needs a one-time database migration before it can be used.</p>
      <p style="margin-bottom: 12px;">Open <strong>phpMyAdmin → SQL tab</strong>, paste the contents of <code>migration-product-options.sql</code> from your repository root, and click <strong>Go</strong>. Then return to this page.</p>
      <p><a href="/admin/categories.php" class="btn btn-outline">&larr; Back to Categories</a></p>
    </div>
    <?php
    require_once __DIR__ . '/_footer.php';
    return;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    // Same payload shape as the per-product options editor.
    $opt_ids       = $_POST['opt_id'] ?? [];
    $opt_labels    = $_POST['opt_label'] ?? [];
    $opt_required  = $_POST['opt_required'] ?? [];
    $opt_v_ids     = $_POST['opt_value_id'] ?? [];
    $opt_v_labels  = $_POST['opt_value_label'] ?? [];
    $opt_v_mods    = $_POST['opt_value_mod'] ?? [];

    $kept_option_ids = [];
    $sort = 0;
    foreach ($opt_labels as $row_key => $oplabel) {
        $oplabel = trim($oplabel);
        if ($oplabel === '') continue;
        $existing_oid = (int) ($opt_ids[$row_key] ?? 0);
        $is_required = !empty($opt_required[$row_key]) ? 1 : 0;

        if ($existing_oid > 0) {
            db_query(
                "UPDATE product_options SET label=?, is_required=?, sort_order=? WHERE id=? AND category_id=?",
                [$oplabel, $is_required, $sort, $existing_oid, $cid]
            );
            $option_id = $existing_oid;
        } else {
            $option_id = db_insert(
                "INSERT INTO product_options (product_id, category_id, label, is_required, sort_order, is_active) VALUES (?,?,?,?,?,1)",
                [null, $cid, $oplabel, $is_required, $sort]
            );
        }
        $kept_option_ids[] = $option_id;

        $row_v_ids    = $opt_v_ids[$row_key]    ?? [];
        $row_v_labels = $opt_v_labels[$row_key] ?? [];
        $row_v_mods   = $opt_v_mods[$row_key]   ?? [];
        $kept_value_ids = [];
        $vsort = 0;
        foreach ($row_v_labels as $vidx => $vlabel) {
            $vlabel = trim($vlabel);
            if ($vlabel === '') continue;
            $vid = (int) ($row_v_ids[$vidx] ?? 0);
            $vmod = (float) ($row_v_mods[$vidx] ?? 0);
            if ($vid > 0) {
                db_query(
                    "UPDATE product_option_values SET label=?, price_modifier=?, sort_order=? WHERE id=? AND option_id=?",
                    [$vlabel, $vmod, $vsort, $vid, $option_id]
                );
                $kept_value_ids[] = $vid;
            } else {
                $new_vid = db_insert(
                    "INSERT INTO product_option_values (option_id, label, price_modifier, sort_order, is_active) VALUES (?,?,?,?,1)",
                    [$option_id, $vlabel, $vmod, $vsort]
                );
                $kept_value_ids[] = $new_vid;
            }
            $vsort++;
        }
        if (!empty($kept_value_ids)) {
            $ph = implode(',', array_fill(0, count($kept_value_ids), '?'));
            db_query(
                "DELETE FROM product_option_values WHERE option_id = ? AND id NOT IN ($ph)",
                array_merge([$option_id], $kept_value_ids)
            );
        } else {
            db_query("DELETE FROM product_option_values WHERE option_id = ?", [$option_id]);
        }
        $sort++;
    }
    // Delete category-level option groups that the form removed.
    if (!empty($kept_option_ids)) {
        $ph = implode(',', array_fill(0, count($kept_option_ids), '?'));
        db_query(
            "DELETE FROM product_options WHERE category_id = ? AND id NOT IN ($ph)",
            array_merge([$cid], $kept_option_ids)
        );
    } else {
        db_query("DELETE FROM product_options WHERE category_id = ?", [$cid]);
    }

    flash('success', 'Options saved. They now apply to every product in this category.');
    redirect('/admin/category-options.php?id=' . $cid);
}

// Load existing category-level options.
$options = db_fetch_all(
    "SELECT po.*,
            (SELECT GROUP_CONCAT(CONCAT(pov.id, ':', pov.label, ':', pov.price_modifier, ':', pov.sort_order) ORDER BY pov.sort_order, pov.id SEPARATOR '|')
             FROM product_option_values pov WHERE pov.option_id = po.id) AS values_blob
     FROM product_options po
     WHERE po.category_id = ? AND po.product_id IS NULL
     ORDER BY po.sort_order, po.id",
    [$cid]
);
foreach ($options as &$o) {
    $o['values'] = [];
    if (!empty($o['values_blob'])) {
        foreach (explode('|', $o['values_blob']) as $piece) {
            $parts = explode(':', $piece, 4);
            if (count($parts) === 4) {
                $o['values'][] = ['id' => (int)$parts[0], 'label' => $parts[1], 'price_modifier' => $parts[2], 'sort_order' => (int)$parts[3]];
            }
        }
    }
}
unset($o);

$product_count = (int) (db_fetch("SELECT COUNT(*) AS c FROM products WHERE category_id = ?", [$cid])['c'] ?? 0);
?>

<div class="page-header">
  <div>
    <div class="crumb"><a href="/admin/">Dashboard</a> / <a href="/admin/categories.php">Categories</a> / <?= e($category['name']) ?> / Options</div>
    <h1>Options for "<?= e($category['name']) ?>"</h1>
  </div>
  <div>
    <a href="/admin/categories.php" class="btn btn-outline">&larr; Back</a>
  </div>
</div>

<form method="post">
  <?= csrf_field() ?>

  <div class="card">
    <h3 class="card-title">Category-Wide Options</h3>
    <div class="form-help" style="margin-bottom: 14px;">
      These options will appear on every product in <strong><?= e($category['name']) ?></strong>
      (<?= $product_count ?> product<?= $product_count === 1 ? '' : 's' ?>).
      Customers pick one value per group on the storefront. The <strong>price modifier</strong>
      is added to whichever variant price they pick (e.g. <code>+50</code> for Glass Bottle).
    </div>

    <div class="option-editor" id="optionEditor">
      <?php foreach ($options as $idx => $opt): ?>
      <div class="option-group" data-row-key="<?= $idx ?>">
        <div class="option-group-head">
          <input type="hidden" name="opt_id[<?= $idx ?>]" value="<?= (int)$opt['id'] ?>">
          <input type="text" name="opt_label[<?= $idx ?>]" placeholder="e.g. Bottle Type" value="<?= e($opt['label']) ?>" required>
          <label class="checkbox-row" style="margin: 0;">
            <input type="checkbox" name="opt_required[<?= $idx ?>]" value="1" <?= $opt['is_required'] ? 'checked' : '' ?>>
            Required
          </label>
          <button type="button" class="remove-variant" onclick="removeOption(this)" title="Delete option group">&times;</button>
        </div>
        <div class="option-values">
          <?php foreach ($opt['values'] as $val): ?>
          <div class="option-value-row">
            <input type="hidden" name="opt_value_id[<?= $idx ?>][]" value="<?= (int)$val['id'] ?>">
            <input type="text" name="opt_value_label[<?= $idx ?>][]" placeholder="e.g. Glass Bottle" value="<?= e($val['label']) ?>" required>
            <input type="number" step="0.01" name="opt_value_mod[<?= $idx ?>][]" placeholder="Price +/-" value="<?= e($val['price_modifier']) ?>">
            <button type="button" class="remove-variant" onclick="this.parentElement.remove()">&times;</button>
          </div>
          <?php endforeach; ?>
        </div>
        <button type="button" class="btn btn-outline btn-sm" onclick="addOptionValue(this, <?= $idx ?>)">+ Add Value</button>
      </div>
      <?php endforeach; ?>
    </div>

    <button type="button" class="btn btn-outline btn-sm" onclick="addOption()">+ Add Option Group</button>
  </div>

  <div style="display: flex; gap: 12px; padding: 20px 0;">
    <button type="submit" class="btn btn-primary">Save Options</button>
    <a href="/admin/categories.php" class="btn btn-outline">Cancel</a>
  </div>
</form>

<script>
let _optRowKey = <?= count($options) ?>;

function addOption() {
  const k = _optRowKey++;
  const editor = document.getElementById('optionEditor');
  const group = document.createElement('div');
  group.className = 'option-group';
  group.dataset.rowKey = k;
  group.innerHTML = `
    <div class="option-group-head">
      <input type="hidden" name="opt_id[${k}]" value="0">
      <input type="text" name="opt_label[${k}]" placeholder="e.g. Bottle Type" required>
      <label class="checkbox-row" style="margin: 0;">
        <input type="checkbox" name="opt_required[${k}]" value="1" checked>
        Required
      </label>
      <button type="button" class="remove-variant" onclick="removeOption(this)" title="Delete option group">&times;</button>
    </div>
    <div class="option-values"></div>
    <button type="button" class="btn btn-outline btn-sm" onclick="addOptionValue(this, ${k})">+ Add Value</button>
  `;
  editor.appendChild(group);
  const btn = group.querySelector('button.btn-outline');
  addOptionValue(btn, k);
  addOptionValue(btn, k);
}

function addOptionValue(btn, k) {
  const valuesEl = btn.parentElement.querySelector('.option-values');
  const row = document.createElement('div');
  row.className = 'option-value-row';
  row.innerHTML = `
    <input type="hidden" name="opt_value_id[${k}][]" value="0">
    <input type="text" name="opt_value_label[${k}][]" placeholder="e.g. Glass Bottle" required>
    <input type="number" step="0.01" name="opt_value_mod[${k}][]" placeholder="Price +/-" value="0">
    <button type="button" class="remove-variant" onclick="this.parentElement.remove()">&times;</button>
  `;
  valuesEl.appendChild(row);
}

function removeOption(btn) {
  if (!confirm('Delete this option group and all its values? Products in this category will lose this option.')) return;
  btn.closest('.option-group').remove();
}
</script>

<style>
.option-editor { display: flex; flex-direction: column; gap: 14px; margin-bottom: 14px; }
.option-group {
  border: 1px solid var(--border);
  background: #FFFDF7;
  border-radius: var(--r-md);
  padding: 14px;
}
.option-group-head {
  display: grid;
  grid-template-columns: 1fr auto auto;
  gap: 10px;
  align-items: center;
  margin-bottom: 12px;
}
.option-group-head input[type="text"] {
  padding: 8px 10px;
  font-size: 0.9rem;
  font-weight: 600;
  border: 1px solid var(--border);
  border-radius: var(--r-sm);
}
.option-values { display: flex; flex-direction: column; gap: 6px; margin-bottom: 10px; }
.option-value-row {
  display: grid;
  grid-template-columns: 2fr 1fr auto;
  gap: 8px;
  background: #FAF6EE;
  border: 1px solid var(--border);
  border-radius: var(--r-sm);
  padding: 8px;
  align-items: center;
}
.option-value-row input { padding: 7px 10px; font-size: 0.84rem; }
@media (max-width: 700px) {
  .option-group-head { grid-template-columns: 1fr; }
  .option-value-row { grid-template-columns: 1fr 1fr auto; }
}
</style>

<?php require_once __DIR__ . '/_footer.php'; ?>

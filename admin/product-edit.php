<?php
$page_title = 'Edit Product';
$current_admin_page = 'product-edit';
require_once __DIR__ . '/_header.php';

$id = input_int('id', 0);
$is_new = $id === 0;

$product = $is_new
    ? ['id' => 0, 'category_id' => 0, 'name' => '', 'slug' => '', 'short_description' => '',
       'description' => '', 'price' => 0, 'compare_at_price' => 0, 'sku' => '', 'stock' => 0,
       'image' => '', 'gallery' => '', 'tag_label' => '', 'is_featured' => 0, 'is_new' => 1,
       'is_active' => 1, 'meta_title' => '', 'meta_description' => '']
    : db_fetch("SELECT * FROM products WHERE id = ?", [$id]);

if (!$product) { flash('error', 'Product not found.'); redirect('/admin/products.php'); }

$variants = $is_new ? [] : db_fetch_all("SELECT * FROM product_variants WHERE product_id = ? ORDER BY sort_order, id", [$id]);
$categories = db_fetch_all("SELECT * FROM categories WHERE is_active = 1 ORDER BY sort_order, name");
$gallery_arr = (!empty($product['gallery'])) ? (json_decode($product['gallery'], true) ?: []) : [];

// Per-product options (editable here) and per-category options (read-only here,
// edited on category-options.php). The frontend product page sees both.
// Guarded: returns [] until migration-product-options.sql has been applied.
if ($is_new || !_product_options_available()) {
    $product_only_options = [];
} else {
    $product_only_options = db_fetch_all(
    "SELECT po.*,
            (SELECT GROUP_CONCAT(CONCAT(pov.id, ':', pov.label, ':', pov.price_modifier, ':', pov.sort_order) ORDER BY pov.sort_order, pov.id SEPARATOR '|')
             FROM product_option_values pov WHERE pov.option_id = po.id) AS values_blob
     FROM product_options po
     WHERE po.product_id = ?
     ORDER BY po.sort_order, po.id",
    [$id]
    );
}
foreach ($product_only_options as &$_po) {
    $_po['values'] = [];
    if (!empty($_po['values_blob'])) {
        foreach (explode('|', $_po['values_blob']) as $piece) {
            $parts = explode(':', $piece, 4);
            if (count($parts) === 4) {
                $_po['values'][] = ['id' => (int)$parts[0], 'label' => $parts[1], 'price_modifier' => $parts[2], 'sort_order' => (int)$parts[3]];
            }
        }
    }
}
unset($_po);

$inherited_category_options = ($is_new || !$product['category_id'] || !_product_options_available()) ? [] : db_fetch_all(
    "SELECT po.id, po.label, po.is_required,
            (SELECT GROUP_CONCAT(CONCAT(pov.label, ':', pov.price_modifier) ORDER BY pov.sort_order, pov.id SEPARATOR '|')
             FROM product_option_values pov WHERE pov.option_id = po.id AND pov.is_active = 1) AS values_blob
     FROM product_options po
     WHERE po.category_id = ? AND po.product_id IS NULL AND po.is_active = 1
     ORDER BY po.sort_order, po.id",
    [$product['category_id']]
);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    $name = input('name');
    $slug = input('slug') ?: slugify($name);
    $cat_id = input_int('category_id') ?: null;
    $short_desc = input('short_description');
    $desc = input('description');
    $price = (float) input('price');
    $compare = (float) input('compare_at_price') ?: null;
    $sku = input('sku');
    $stock = input_int('stock');
    $tag = input('tag_label');
    $is_featured = input_int('is_featured');
    $is_new_flag = input_int('is_new');
    $is_active = input_int('is_active');
    $meta_title = input('meta_title');
    $meta_desc = input('meta_description');

    if (!$name) { flash('error', 'Product name is required.'); redirect($_SERVER['REQUEST_URI']); }

    // Slug uniqueness
    $existing = db_fetch("SELECT id FROM products WHERE slug = ? AND id != ?", [$slug, $product['id']]);
    if ($existing) $slug .= '-' . substr(uniqid(), -4);

    // Image upload
    $image_filename = $product['image'];
    if (!empty($_FILES['image']['tmp_name'])) {
        $up = handle_image_upload($_FILES['image']);
        if ($up['ok']) $image_filename = $up['filename'];
        else flash('warning', 'Main image: ' . $up['error']);
    }

    // Gallery uploads
    $new_gallery = $gallery_arr;
    if (!empty($_FILES['gallery_files']['name'][0])) {
        foreach ($_FILES['gallery_files']['name'] as $i => $n) {
            if (empty($_FILES['gallery_files']['tmp_name'][$i])) continue;
            $up = handle_image_upload([
                'name' => $_FILES['gallery_files']['name'][$i],
                'tmp_name' => $_FILES['gallery_files']['tmp_name'][$i],
                'size' => $_FILES['gallery_files']['size'][$i],
                'type' => $_FILES['gallery_files']['type'][$i],
                'error' => $_FILES['gallery_files']['error'][$i],
            ]);
            if ($up['ok']) $new_gallery[] = $up['filename'];
        }
    }
    // Remove gallery images marked for deletion
    $remove = $_POST['remove_gallery'] ?? [];
    if (!empty($remove)) {
        $new_gallery = array_values(array_diff($new_gallery, $remove));
    }
    $gallery_json = json_encode($new_gallery);

    if ($is_new) {
        $id = db_insert(
            "INSERT INTO products
             (category_id, name, slug, short_description, description, price, compare_at_price,
              sku, stock, image, gallery, tag_label, is_featured, is_new, is_active,
              meta_title, meta_description)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)",
            [$cat_id, $name, $slug, $short_desc, $desc, $price, $compare,
             $sku, $stock, $image_filename, $gallery_json, $tag, $is_featured, $is_new_flag, $is_active,
             $meta_title, $meta_desc]
        );
        flash('success', 'Product created.');
    } else {
        db_query(
            "UPDATE products SET
             category_id=?, name=?, slug=?, short_description=?, description=?, price=?, compare_at_price=?,
             sku=?, stock=?, image=?, gallery=?, tag_label=?, is_featured=?, is_new=?, is_active=?,
             meta_title=?, meta_description=?
             WHERE id=?",
            [$cat_id, $name, $slug, $short_desc, $desc, $price, $compare,
             $sku, $stock, $image_filename, $gallery_json, $tag, $is_featured, $is_new_flag, $is_active,
             $meta_title, $meta_desc, $id]
        );
        flash('success', 'Product saved.');
    }

    // Save variants
    $v_ids = $_POST['variant_id'] ?? [];
    $v_names = $_POST['variant_name'] ?? [];
    $v_prices = $_POST['variant_price'] ?? [];
    $v_was = $_POST['variant_was'] ?? [];
    $v_skus = $_POST['variant_sku'] ?? [];
    $v_stocks = $_POST['variant_stock'] ?? [];

    $kept_ids = [];
    foreach ($v_names as $idx => $vname) {
        $vname = trim($vname);
        if ($vname === '') continue;
        $vid = (int) ($v_ids[$idx] ?? 0);
        $vprice = (float) ($v_prices[$idx] ?? 0);
        $vw = (float) ($v_was[$idx] ?? 0) ?: null;
        $vsku = trim($v_skus[$idx] ?? '');
        $vstk = (int) ($v_stocks[$idx] ?? 0);

        if ($vid > 0) {
            db_query("UPDATE product_variants SET name=?, price=?, compare_at_price=?, sku=?, stock=?, sort_order=? WHERE id=? AND product_id=?",
                [$vname, $vprice, $vw, $vsku, $vstk, $idx, $vid, $id]);
            $kept_ids[] = $vid;
        } else {
            $new_id = db_insert("INSERT INTO product_variants (product_id, name, price, compare_at_price, sku, stock, sort_order) VALUES (?,?,?,?,?,?,?)",
                [$id, $vname, $vprice, $vw, $vsku, $vstk, $idx]);
            $kept_ids[] = $new_id;
        }
    }
    // Delete variants not in form
    if (!empty($kept_ids)) {
        $ph = implode(',', array_fill(0, count($kept_ids), '?'));
        db_query("DELETE FROM product_variants WHERE product_id = ? AND id NOT IN ($ph)",
            array_merge([$id], $kept_ids));
    } else {
        db_query("DELETE FROM product_variants WHERE product_id = ?", [$id]);
    }

    // ─── Save per-product options ──────────────────────────
    // Skip entirely if the migration hasn't been applied yet — keeps the
    // rest of the product save working until the admin runs the SQL.
    if (_product_options_available()) {
    // Form fields:
    //   opt_id[$row_key]            existing option id (0 for new)
    //   opt_label[$row_key]         option label
    //   opt_required[$row_key]      "1" if checkbox is set, missing otherwise
    //   opt_value_id[$row_key][]    array of value ids for this option (0 for new)
    //   opt_value_label[$row_key][] array of value labels
    //   opt_value_mod[$row_key][]   array of price modifiers
    // $row_key is just an arbitrary integer used to namespace values; the
    // displayed sort order = position in the submitted opt_label array.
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
                "UPDATE product_options SET label=?, is_required=?, sort_order=? WHERE id=? AND product_id=?",
                [$oplabel, $is_required, $sort, $existing_oid, $id]
            );
            $option_id = $existing_oid;
        } else {
            $option_id = db_insert(
                "INSERT INTO product_options (product_id, category_id, label, is_required, sort_order, is_active) VALUES (?,?,?,?,?,1)",
                [$id, null, $oplabel, $is_required, $sort]
            );
        }
        $kept_option_ids[] = $option_id;

        // Save its values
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
        // Delete values not in form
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
    // Delete option groups not in form (only ones that belong to THIS product)
    if (!empty($kept_option_ids)) {
        $ph = implode(',', array_fill(0, count($kept_option_ids), '?'));
        db_query(
            "DELETE FROM product_options WHERE product_id = ? AND id NOT IN ($ph)",
            array_merge([$id], $kept_option_ids)
        );
    } else {
        db_query("DELETE FROM product_options WHERE product_id = ?", [$id]);
    }
    } // end if (_product_options_available())

    redirect('/admin/product-edit.php?id=' . $id);
}

/**
 * Handle a single image upload, return ['ok'=>true,'filename'=>$f] or ['ok'=>false,'error'=>$msg].
 */
function handle_image_upload($file) {
    if (!empty($file['error']) && $file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'Upload error code ' . $file['error']];
    }
    if ($file['size'] > MAX_UPLOAD_SIZE) {
        return ['ok' => false, 'error' => 'File too large (max 5MB)'];
    }
    $mime = mime_content_type($file['tmp_name']);
    if (!in_array($mime, ALLOWED_IMAGE_TYPES)) {
        return ['ok' => false, 'error' => 'Unsupported file type'];
    }
    if (!is_dir(UPLOAD_DIR)) @mkdir(UPLOAD_DIR, 0755, true);
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg','jpeg','png','webp','gif'])) $ext = 'jpg';
    $filename = date('Ymd') . '-' . bin2hex(random_bytes(6)) . '.' . $ext;
    $dest = UPLOAD_DIR . $filename;
    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        return ['ok' => false, 'error' => 'Could not save file'];
    }
    return ['ok' => true, 'filename' => $filename];
}
?>

<div class="page-header">
  <div>
    <div class="crumb"><a href="/admin/">Dashboard</a> / <a href="/admin/products.php">Products</a> / <?= $is_new ? 'New' : 'Edit' ?></div>
    <h1><?= $is_new ? 'New Product' : 'Edit: ' . e($product['name']) ?></h1>
  </div>
  <div>
    <a href="/admin/products.php" class="btn btn-outline">&larr; Back</a>
    <?php if (!$is_new): ?>
    <a href="/product.php?slug=<?= e($product['slug']) ?>" target="_blank" class="btn btn-outline">View on site</a>
    <?php endif; ?>
  </div>
</div>

<form method="post" enctype="multipart/form-data">
  <?= csrf_field() ?>

  <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 20px;">
    <div>
      <div class="card">
        <h3 class="card-title">Basic Info</h3>
        <div class="form-group">
          <label>Product Name <span class="required">*</span></label>
          <input type="text" name="name" class="form-control" required value="<?= e($product['name']) ?>">
        </div>
        <div class="form-group">
          <label>Slug (URL)</label>
          <input type="text" name="slug" class="form-control" value="<?= e($product['slug']) ?>" data-slug-from="name">
          <div class="form-help">Auto-generated from name. Used as /product.php?slug=...</div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label>Category</label>
            <select name="category_id" class="form-control">
              <option value="0">— No category —</option>
              <?php foreach ($categories as $c): ?>
              <option value="<?= $c['id'] ?>" <?= (int)$product['category_id'] === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label>SKU</label>
            <input type="text" name="sku" class="form-control" value="<?= e($product['sku']) ?>">
          </div>
        </div>
        <div class="form-group">
          <label>Short Description</label>
          <input type="text" name="short_description" class="form-control" value="<?= e($product['short_description']) ?>" maxlength="500">
          <div class="form-help">One-liner shown on product cards.</div>
        </div>
        <div class="form-group">
          <label>Full Description</label>
          <textarea name="description" class="form-control" rows="6"><?= e($product['description']) ?></textarea>
        </div>
      </div>

      <div class="card">
        <h3 class="card-title">Pricing &amp; Stock (Defaults)</h3>
        <div class="form-help" style="margin-bottom: 12px;">
          If you add variants below, those override these defaults. Use these as fallback / single-option price.
        </div>
        <div class="form-row-3">
          <div class="form-group">
            <label>Price (₹)</label>
            <input type="number" step="0.01" name="price" class="form-control" value="<?= e($product['price']) ?>">
          </div>
          <div class="form-group">
            <label>Compare At Price (₹)</label>
            <input type="number" step="0.01" name="compare_at_price" class="form-control" value="<?= e($product['compare_at_price']) ?>">
            <div class="form-help">Shows as strikethrough for "sale" effect</div>
          </div>
          <div class="form-group">
            <label>Stock</label>
            <input type="number" name="stock" class="form-control" value="<?= e($product['stock']) ?>">
          </div>
        </div>
      </div>

      <div class="card">
        <h3 class="card-title">Variants (Sizes / Weights)</h3>
        <div class="form-help" style="margin-bottom: 12px;">
          Add size options like "500 ml", "1 ltr". Each has its own price &amp; stock.
        </div>

        <div class="variant-row-headers">
          <div>Name</div><div>Price (₹)</div><div>Compare At (₹)</div><div>SKU</div><div>Stock</div><div></div>
        </div>

        <div class="variant-editor" id="variantEditor">
          <?php foreach ($variants as $v): ?>
          <div class="variant-row">
            <input type="hidden" name="variant_id[]" value="<?= $v['id'] ?>">
            <input type="text" name="variant_name[]" placeholder="e.g. 500 ml" value="<?= e($v['name']) ?>" required>
            <input type="number" step="0.01" name="variant_price[]" placeholder="Price" value="<?= e($v['price']) ?>" required>
            <input type="number" step="0.01" name="variant_was[]" placeholder="Was" value="<?= e($v['compare_at_price']) ?>">
            <input type="text" name="variant_sku[]" placeholder="SKU" value="<?= e($v['sku']) ?>">
            <input type="number" name="variant_stock[]" placeholder="Stock" value="<?= e($v['stock']) ?>">
            <button type="button" class="remove-variant" onclick="this.parentElement.remove()">×</button>
          </div>
          <?php endforeach; ?>
        </div>
        <button type="button" class="btn btn-outline btn-sm" onclick="addVariant()">+ Add Variant</button>
      </div>

      <div class="card">
        <h3 class="card-title">Product Options (Bottle Type, Pack, etc.)</h3>
        <div class="form-help" style="margin-bottom: 12px;">
          Customers pick one value per option group on the product page. The
          <strong>price modifier</strong> is added on top of the variant price
          (e.g. +50 for Glass Bottle). For options shared across a whole category, manage them on the
          <a href="/admin/categories.php">categories</a> page instead.
        </div>

        <?php if (!empty($inherited_category_options)): ?>
        <div style="background: #FAF6EE; border-left: 3px solid var(--gold); padding: 12px 14px; border-radius: 6px; margin-bottom: 16px; font-size: 0.86rem;">
          <strong style="display: block; margin-bottom: 6px; color: var(--primary-dark);">Inherited from category</strong>
          <?php foreach ($inherited_category_options as $ico):
            $vals = [];
            if (!empty($ico['values_blob'])) {
                foreach (explode('|', $ico['values_blob']) as $piece) {
                    [$lab, $mod] = array_pad(explode(':', $piece, 2), 2, '0');
                    $mod = (float)$mod;
                    $vals[] = $lab . ($mod > 0 ? ' (+' . money($mod) . ')' : ($mod < 0 ? ' (-' . money(abs($mod)) . ')' : ''));
                }
            }
          ?>
          <div style="margin-top: 4px;">
            <strong><?= e($ico['label']) ?></strong>
            <?= $ico['is_required'] ? '<span style="color: var(--accent);">*</span>' : '' ?>
            : <?= e(implode(', ', $vals)) ?>
          </div>
          <?php endforeach; ?>
          <div style="margin-top: 10px; color: var(--muted);">These apply automatically on the storefront for every product in this category. Add product-specific options below if you need extras for this product only.</div>
        </div>
        <?php endif; ?>

        <div class="option-editor" id="optionEditor">
          <?php foreach ($product_only_options as $idx => $opt): ?>
          <div class="option-group" data-row-key="<?= $idx ?>">
            <div class="option-group-head">
              <input type="hidden" name="opt_id[<?= $idx ?>]" value="<?= (int)$opt['id'] ?>">
              <input type="text" name="opt_label[<?= $idx ?>]" placeholder="e.g. Bottle Type" value="<?= e($opt['label']) ?>" required>
              <label class="checkbox-row" style="margin: 0;">
                <input type="checkbox" name="opt_required[<?= $idx ?>]" value="1" <?= $opt['is_required'] ? 'checked' : '' ?>>
                Required
              </label>
              <button type="button" class="remove-variant" onclick="removeOption(this)" title="Delete option group">×</button>
            </div>
            <div class="option-values">
              <?php foreach ($opt['values'] as $vidx => $val): ?>
              <div class="option-value-row">
                <input type="hidden" name="opt_value_id[<?= $idx ?>][]" value="<?= (int)$val['id'] ?>">
                <input type="text" name="opt_value_label[<?= $idx ?>][]" placeholder="e.g. Glass Bottle" value="<?= e($val['label']) ?>" required>
                <input type="number" step="0.01" name="opt_value_mod[<?= $idx ?>][]" placeholder="Price +/-" value="<?= e($val['price_modifier']) ?>">
                <button type="button" class="remove-variant" onclick="this.parentElement.remove()">×</button>
              </div>
              <?php endforeach; ?>
            </div>
            <button type="button" class="btn btn-outline btn-sm" onclick="addOptionValue(this, <?= $idx ?>)">+ Add Value</button>
          </div>
          <?php endforeach; ?>
        </div>
        <button type="button" class="btn btn-outline btn-sm" onclick="addOption()">+ Add Option Group</button>
      </div>
    </div>

    <div>
      <div class="card">
        <h3 class="card-title">Publishing</h3>
        <label class="checkbox-row" style="margin-bottom: 10px;">
          <input type="checkbox" name="is_active" value="1" <?= $product['is_active'] ? 'checked' : '' ?>>
          Active (visible on site)
        </label>
        <label class="checkbox-row" style="margin-bottom: 10px;">
          <input type="checkbox" name="is_featured" value="1" <?= $product['is_featured'] ? 'checked' : '' ?>>
          Featured (homepage bestseller)
        </label>
        <label class="checkbox-row" style="margin-bottom: 10px;">
          <input type="checkbox" name="is_new" value="1" <?= $product['is_new'] ? 'checked' : '' ?>>
          New arrival
        </label>
        <div class="form-group">
          <label>Tag Label (shown on card)</label>
          <input type="text" name="tag_label" class="form-control" value="<?= e($product['tag_label']) ?>" placeholder="e.g. Bestseller, Trending">
        </div>
      </div>

      <div class="card">
        <h3 class="card-title">Main Image</h3>
        <?php if ($product['image']): ?>
        <img src="<?= e(img_url($product['image'])) ?>" alt="" style="width:100%; max-width: 200px; border-radius: 6px; margin-bottom: 10px;">
        <?php endif; ?>
        <input type="file" name="image" class="form-control" accept="image/*">
        <div class="form-help">JPG, PNG, WebP up to 5MB</div>
      </div>

      <div class="card">
        <h3 class="card-title">Gallery</h3>
        <?php if (!empty($gallery_arr)): ?>
        <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 6px; margin-bottom: 10px;">
          <?php foreach ($gallery_arr as $g): ?>
          <label style="position: relative; cursor: pointer;">
            <img src="<?= e(img_url($g)) ?>" style="width: 100%; aspect-ratio: 1; object-fit: cover; border-radius: 4px;">
            <span style="position: absolute; top: 2px; right: 2px; background: white; padding: 2px 6px; border-radius: 10px; font-size: 0.7rem;">
              <input type="checkbox" name="remove_gallery[]" value="<?= e($g) ?>"> Remove
            </span>
          </label>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
        <input type="file" name="gallery_files[]" class="form-control" accept="image/*" multiple>
        <div class="form-help">Add multiple gallery images</div>
      </div>

      <div class="card">
        <h3 class="card-title">SEO</h3>
        <div class="form-group">
          <label>Meta Title</label>
          <input type="text" name="meta_title" class="form-control" value="<?= e($product['meta_title']) ?>" maxlength="200">
        </div>
        <div class="form-group">
          <label>Meta Description</label>
          <textarea name="meta_description" class="form-control" rows="3" maxlength="500"><?= e($product['meta_description']) ?></textarea>
        </div>
      </div>
    </div>
  </div>

  <div style="display: flex; gap: 12px; padding: 20px 0;">
    <button type="submit" class="btn btn-primary"><?= $is_new ? 'Create Product' : 'Save Changes' ?></button>
    <a href="/admin/products.php" class="btn btn-outline">Cancel</a>
  </div>
</form>

<script>
function addVariant() {
  const editor = document.getElementById('variantEditor');
  const row = document.createElement('div');
  row.className = 'variant-row';
  row.innerHTML = `
    <input type="hidden" name="variant_id[]" value="0">
    <input type="text" name="variant_name[]" placeholder="e.g. 500 ml" required>
    <input type="number" step="0.01" name="variant_price[]" placeholder="Price" required>
    <input type="number" step="0.01" name="variant_was[]" placeholder="Was">
    <input type="text" name="variant_sku[]" placeholder="SKU">
    <input type="number" name="variant_stock[]" placeholder="Stock" value="0">
    <button type="button" class="remove-variant" onclick="this.parentElement.remove()">&times;</button>
  `;
  editor.appendChild(row);
}

/* ── Product Options editor ──────────────────────────── */
let _optRowKey = <?= count($product_only_options) ?>;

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
  // Seed with two empty value rows so the admin sees the shape immediately.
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
  if (!confirm('Delete this option group and all its values?')) return;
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

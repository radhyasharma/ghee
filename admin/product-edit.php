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

// Option groups: list all, mark which are attached directly and which are inherited via category
$all_option_groups = db_fetch_all("SELECT * FROM option_groups ORDER BY sort_order, name");
$attached_group_ids = [];
$inherited_group_ids = [];
if (!$is_new) {
    foreach (db_fetch_all("SELECT group_id FROM product_option_groups WHERE product_id = ?", [$id]) as $r) {
        $attached_group_ids[] = (int)$r['group_id'];
    }
}
if (!empty($product['category_id'])) {
    foreach (db_fetch_all("SELECT group_id FROM category_option_groups WHERE category_id = ?", [(int)$product['category_id']]) as $r) {
        $inherited_group_ids[] = (int)$r['group_id'];
    }
}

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

    // Save product-level option group attachments
    $group_ids = $_POST['option_group_ids'] ?? [];
    if (!is_array($group_ids)) $group_ids = [];
    $group_ids = array_values(array_unique(array_map('intval', $group_ids)));
    db_query("DELETE FROM product_option_groups WHERE product_id = ?", [$id]);
    foreach ($group_ids as $i => $gid) {
        if ($gid > 0) {
            db_query("INSERT INTO product_option_groups (product_id, group_id, sort_order) VALUES (?,?,?)",
                [$id, $gid, $i]);
        }
    }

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
        <h3 class="card-title">Option Groups</h3>
        <div class="form-help" style="margin-bottom: 10px;">
          Tick groups to attach <strong>this product</strong>.
          Groups with <em>(via category)</em> are already inherited from the chosen category and apply automatically.
          Manage groups on <a href="/admin/option-groups.php">Option Groups</a>.
        </div>
        <?php if (empty($all_option_groups)): ?>
          <div class="form-help">No option groups defined yet.</div>
        <?php else: ?>
          <div style="display: flex; flex-direction: column; gap: 6px;">
            <?php foreach ($all_option_groups as $g):
                $gid = (int)$g['id'];
                $is_attached  = in_array($gid, $attached_group_ids, true);
                $is_inherited = in_array($gid, $inherited_group_ids, true);
            ?>
              <label class="checkbox-row" style="background: #FAF6EE; padding: 6px 10px; border-radius: var(--r-sm); border: 1px solid var(--border);">
                <input type="checkbox" name="option_group_ids[]" value="<?= $gid ?>" <?= $is_attached ? 'checked' : '' ?>>
                <span><?= e($g['name']) ?>
                  <?php if ($is_inherited): ?>
                    <small style="color: var(--muted);">(via category)</small>
                  <?php endif; ?>
                </span>
              </label>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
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
</script>

<?php require_once __DIR__ . '/_footer.php'; ?>

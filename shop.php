<?php
require_once __DIR__ . '/includes/functions.php';

$current_page = 'shop';

// ── Filters from query string ─────────────────
$category_slug = input('category');
$search        = input('q');
$sort          = input('sort', 'featured');
$min_price     = input_int('min_price', 0);
$max_price     = input_int('max_price', 0);
$rating_min    = input_int('rating', 0);
$in_stock_only = (int) input('in_stock', 0);
$page          = max(1, input_int('page', 1));
$per_page      = 12;

// ── Build WHERE ───────────────────────────────
$where = ["p.is_active = 1"];
$params = [];

if ($category_slug) {
    $where[] = "c.slug = ?";
    $params[] = $category_slug;
}
if ($search !== '') {
    $where[] = "(p.name LIKE ? OR p.short_description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if ($min_price > 0) { $where[] = "p.price >= ?"; $params[] = $min_price; }
if ($max_price > 0) { $where[] = "p.price <= ?"; $params[] = $max_price; }
if ($rating_min > 0) { $where[] = "p.rating_avg >= ?"; $params[] = $rating_min; }
if ($in_stock_only) { $where[] = "p.stock > 0"; }

$where_sql = implode(' AND ', $where);

// ── Order ─────────────────────────────────────
$order_sql = match ($sort) {
    'price_asc'  => 'p.price ASC',
    'price_desc' => 'p.price DESC',
    'newest'     => 'p.created_at DESC, p.id DESC',
    'rating'     => 'p.rating_avg DESC, p.rating_count DESC',
    'name'       => 'p.name ASC',
    default      => 'p.is_featured DESC, p.id DESC',
};

// ── Count ─────────────────────────────────────
$total = (int) db_fetch(
    "SELECT COUNT(*) AS c FROM products p
     LEFT JOIN categories c ON c.id = p.category_id
     WHERE $where_sql",
    $params
)['c'];
$pg = paginate($total, $per_page, $page);

// ── Products ──────────────────────────────────
$products = db_fetch_all(
    "SELECT p.*, c.name AS category_name, c.slug AS category_slug
     FROM products p
     LEFT JOIN categories c ON c.id = p.category_id
     WHERE $where_sql
     ORDER BY $order_sql
     LIMIT $per_page OFFSET {$pg['offset']}",
    $params
);

// ── Variants for these products ───────────────
$variants_by_product = [];
$option_groups_by_product = [];
if (!empty($products)) {
    $ids = array_column($products, 'id');
    $ph = implode(',', array_fill(0, count($ids), '?'));
    $rows = db_fetch_all(
        "SELECT * FROM product_variants WHERE product_id IN ($ph) AND is_active = 1 ORDER BY sort_order ASC",
        $ids
    );
    foreach ($rows as $v) $variants_by_product[$v['product_id']][] = $v;

    // Option groups (e.g. Bottle Type) — bulk fetch
    $cats_by_product = [];
    foreach ($products as $p) $cats_by_product[(int)$p['id']] = (int)$p['category_id'];
    $option_groups_by_product = product_option_groups_bulk($ids, $cats_by_product);
}

// ── Categories for sidebar ────────────────────
$categories = db_fetch_all(
    "SELECT c.*, (SELECT COUNT(*) FROM products WHERE category_id = c.id AND is_active = 1) AS prod_count
     FROM categories c WHERE c.is_active = 1 ORDER BY c.sort_order ASC, c.name ASC"
);

// ── Page meta ─────────────────────────────────
$current_cat = null;
if ($category_slug) {
    foreach ($categories as $c) if ($c['slug'] === $category_slug) { $current_cat = $c; break; }
}
$page_title = ($current_cat ? $current_cat['name'] : 'Shop') . ' — ' . SITE_NAME;
$meta_description = $current_cat ? $current_cat['description'] : 'Shop the full Payodhara heritage pantry.';

// helper for filter URLs preserving query state
function filter_url($overrides = []) {
    $q = array_merge($_GET, $overrides);
    foreach ($q as $k => $v) if ($v === '' || $v === null || $v === 0 || $v === '0') unset($q[$k]);
    return '?' . http_build_query($q);
}

include __DIR__ . '/includes/header.php';
?>
<script>window.CSRF_TOKEN = <?= json_encode(csrf_token()) ?>;</script>

<style>
.shop-layout {
  display: grid;
  grid-template-columns: 280px 1fr;
  gap: 40px;
  max-width: var(--container);
  margin: 0 auto;
  padding: 32px 24px 80px;
}
@media (max-width: 900px) { .shop-layout { grid-template-columns: 1fr; } }

.shop-sidebar { position: sticky; top: 100px; align-self: start; }
@media (max-width: 900px) { .shop-sidebar { position: static; } }

.filter-block {
  background: white;
  border: 1px solid var(--paper-line);
  border-radius: var(--r-md);
  padding: 18px 20px;
  margin-bottom: 16px;
}
.filter-block h4 {
  font-family: 'Fraunces', serif;
  font-size: 0.92rem;
  letter-spacing: 0.12em;
  text-transform: uppercase;
  color: var(--primary-dark);
  margin-bottom: 14px;
  font-weight: 500;
}
.filter-block ul { list-style: none; }
.filter-block ul li { margin-bottom: 8px; }
.filter-block ul a {
  display: flex; justify-content: space-between; align-items: center;
  font-size: 0.9rem;
  color: var(--ink-soft);
  padding: 6px 0;
  transition: color 0.2s ease;
}
.filter-block ul a:hover { color: var(--primary); }
.filter-block ul a.active { color: var(--primary); font-weight: 600; }
.filter-block ul a .count {
  background: var(--bg-paper);
  font-size: 0.7rem;
  padding: 2px 8px;
  border-radius: 30px;
  color: var(--muted);
}
.price-row { display: flex; gap: 8px; margin-top: 8px; }
.price-row input { width: 50%; }
.checkbox-row {
  display: flex; align-items: center; gap: 10px;
  font-size: 0.9rem; color: var(--ink-soft);
}
.checkbox-row input { width: 18px; height: 18px; accent-color: var(--primary); }
.rating-options { display: flex; flex-direction: column; gap: 6px; }
.rating-options a { display: inline-flex; gap: 4px; align-items: center; }
.rating-options svg { width: 14px; height: 14px; fill: var(--gold-deep); }
.rating-options svg.dim { fill: var(--paper-line); }

.shop-main {}
.shop-bar {
  display: flex; justify-content: space-between; align-items: center;
  flex-wrap: wrap; gap: 16px;
  background: white;
  border: 1px solid var(--paper-line);
  border-radius: var(--r-md);
  padding: 14px 20px;
  margin-bottom: 24px;
}
.shop-bar .results-count {
  font-size: 0.9rem; color: var(--muted);
}
.shop-bar .results-count strong { color: var(--ink); font-weight: 600; }
.sort-row { display: flex; align-items: center; gap: 12px; }
.sort-row label { font-size: 0.84rem; color: var(--muted); }
.sort-row select {
  padding: 8px 36px 8px 12px;
  border-radius: var(--r-sm);
  border: 1px solid var(--paper-line);
  background-color: white;
  font-size: 0.86rem; cursor: pointer;
  color: var(--ink); appearance: none;
  background-image: url("data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 12 8' fill='none'><path d='M1 1.5L6 6.5L11 1.5' stroke='%238B4513' stroke-width='1.5' stroke-linecap='round'/></svg>");
  background-repeat: no-repeat;
  background-position: right 12px center;
}

.product-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
  gap: 20px;
}
@media (max-width: 600px) { .product-grid { grid-template-columns: repeat(2, 1fr); gap: 12px; } }

.swatches { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 12px; }
.swatch {
  padding: 6px 12px;
  border: 1px solid var(--paper-line);
  border-radius: 30px;
  font-size: 0.78rem;
  cursor: pointer;
  background: var(--bg-cream);
  transition: all 0.2s ease;
  color: var(--ink-soft);
  font-weight: 500;
}
.swatch:hover { border-color: var(--primary-soft); }
.swatch.active { background: var(--primary); color: white; border-color: var(--primary); }

/* Card-level option chips (bottle type, etc.) — compact, distinct from sizes */
.card-options { margin-bottom: 12px; }
.card-options .opt-row {
  display: flex; flex-wrap: wrap; align-items: center;
  gap: 4px 6px; margin-bottom: 4px;
}
.card-options .opt-label {
  font-size: 0.7rem; letter-spacing: 0.06em;
  text-transform: uppercase;
  color: var(--muted);
  font-weight: 600;
  margin-right: 2px;
}
.card-options .opt-chip {
  padding: 4px 10px;
  font-size: 0.72rem;
}

.pagination {
  display: flex; justify-content: center; gap: 8px;
  margin-top: 40px;
}
.pagination a, .pagination span {
  width: 40px; height: 40px;
  display: flex; align-items: center; justify-content: center;
  border-radius: var(--r-sm);
  background: white;
  border: 1px solid var(--paper-line);
  font-size: 0.9rem;
  color: var(--ink-soft);
  transition: all 0.2s ease;
}
.pagination a:hover { background: var(--bg-paper); color: var(--primary); }
.pagination .current {
  background: var(--primary); color: white; border-color: var(--primary);
}
.pagination .disabled { opacity: 0.4; pointer-events: none; }

.active-filters { display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 16px; }
.active-filter {
  display: inline-flex; align-items: center; gap: 6px;
  background: var(--bg-paper);
  padding: 6px 12px;
  border-radius: 30px;
  font-size: 0.78rem;
  color: var(--ink-soft);
}
.active-filter a { color: var(--accent); font-weight: 700; line-height: 1; }
.clear-all {
  font-size: 0.8rem; color: var(--accent); font-weight: 600;
  text-transform: uppercase; letter-spacing: 0.06em;
}

.search-form {
  display: flex; gap: 8px;
  background: white;
  border: 1px solid var(--paper-line);
  border-radius: var(--r-sm);
  padding: 4px;
}
.search-form input {
  flex: 1; border: none; outline: none;
  padding: 8px 12px; font-size: 0.9rem; background: transparent;
}
.search-form button {
  background: var(--primary); color: white;
  padding: 8px 16px; border-radius: var(--r-sm);
  border: none; cursor: pointer; font-size: 0.84rem;
}

.mobile-filter-toggle {
  display: none;
  width: 100%;
  padding: 12px;
  background: var(--primary);
  color: white;
  border-radius: var(--r-sm);
  margin-bottom: 16px;
  font-weight: 600;
  letter-spacing: 0.1em; text-transform: uppercase; font-size: 0.84rem;
  border: none; cursor: pointer;
}
@media (max-width: 900px) {
  .mobile-filter-toggle { display: block; }
  .shop-sidebar { display: none; }
  .shop-sidebar.open { display: block; }
}
</style>

<div class="page-head">
  <span class="eyebrow">पंडारा · the pantry</span>
  <h1><?= e($current_cat ? $current_cat['name'] : 'Our Heritage Pantry') ?></h1>
  <p class="desc"><?= e($current_cat['description'] ?? 'Every jar, every grain, every drop — chosen carefully, sourced fairly, made traditionally.') ?></p>
</div>

<div class="breadcrumbs container">
  <a href="/">Home</a>
  <span class="sep">›</span>
  <a href="/shop.php">Shop</a>
  <?php if ($current_cat): ?>
    <span class="sep">›</span>
    <span><?= e($current_cat['name']) ?></span>
  <?php endif; ?>
</div>

<div class="shop-layout">

  <button class="mobile-filter-toggle" onclick="document.querySelector('.shop-sidebar').classList.toggle('open')">
    Show / Hide Filters
  </button>

  <!-- ── SIDEBAR ─────────────────────────────────── -->
  <aside class="shop-sidebar">

    <div class="filter-block">
      <h4>Search</h4>
      <form class="search-form" method="get">
        <input type="text" name="q" value="<?= e($search) ?>" placeholder="Search products…">
        <?php if ($category_slug): ?><input type="hidden" name="category" value="<?= e($category_slug) ?>"><?php endif; ?>
        <button type="submit">Go</button>
      </form>
    </div>

    <div class="filter-block">
      <h4>Categories</h4>
      <ul>
        <li>
          <a href="<?= filter_url(['category' => null, 'page' => null]) ?>" class="<?= !$category_slug ? 'active' : '' ?>">
            All Products
          </a>
        </li>
        <?php foreach ($categories as $cat): ?>
        <li>
          <a href="<?= filter_url(['category' => $cat['slug'], 'page' => null]) ?>"
             class="<?= $category_slug === $cat['slug'] ? 'active' : '' ?>">
            <?= e($cat['name']) ?>
            <span class="count"><?= $cat['prod_count'] ?></span>
          </a>
        </li>
        <?php endforeach; ?>
      </ul>
    </div>

    <div class="filter-block">
      <h4>Price Range</h4>
      <form method="get">
        <?php foreach ($_GET as $k => $v): if (!in_array($k, ['min_price','max_price','page'])): ?>
          <input type="hidden" name="<?= e($k) ?>" value="<?= e($v) ?>">
        <?php endif; endforeach; ?>
        <div class="price-row">
          <input type="number" class="form-control" name="min_price" value="<?= $min_price ?: '' ?>" placeholder="Min ₹" min="0">
          <input type="number" class="form-control" name="max_price" value="<?= $max_price ?: '' ?>" placeholder="Max ₹" min="0">
        </div>
        <button type="submit" class="btn btn-primary btn-block" style="margin-top: 12px; padding: 10px;">Apply</button>
      </form>
    </div>

    <div class="filter-block">
      <h4>Customer Rating</h4>
      <div class="rating-options">
        <?php foreach ([4, 3, 2] as $r): ?>
        <a href="<?= filter_url(['rating' => $r, 'page' => null]) ?>" class="<?= $rating_min === $r ? 'active' : '' ?>">
          <?php for ($i = 1; $i <= 5; $i++): ?>
            <svg class="<?= $i <= $r ? '' : 'dim' ?>" viewBox="0 0 24 24"><path d="M12 2l2.4 7.4H22l-6 4.4 2.3 7.2L12 16.6l-6.3 4.4L8 14.8 2 10.4h7.6z"/></svg>
          <?php endfor; ?>
          &amp; up
        </a>
        <?php endforeach; ?>
        <?php if ($rating_min): ?>
        <a href="<?= filter_url(['rating' => null]) ?>" class="clear-all">Clear rating</a>
        <?php endif; ?>
      </div>
    </div>

    <div class="filter-block">
      <h4>Availability</h4>
      <form method="get">
        <?php foreach ($_GET as $k => $v): if (!in_array($k, ['in_stock','page'])): ?>
          <input type="hidden" name="<?= e($k) ?>" value="<?= e($v) ?>">
        <?php endif; endforeach; ?>
        <label class="checkbox-row">
          <input type="checkbox" name="in_stock" value="1" <?= $in_stock_only ? 'checked' : '' ?> onchange="this.form.submit()">
          In stock only
        </label>
      </form>
    </div>

  </aside>

  <!-- ── MAIN ────────────────────────────────────── -->
  <div class="shop-main">

    <div class="shop-bar">
      <div class="results-count">
        Showing <strong><?= count($products) ?></strong> of <strong><?= $total ?></strong> products
      </div>
      <form class="sort-row" method="get">
        <?php foreach ($_GET as $k => $v): if ($k !== 'sort' && $k !== 'page'): ?>
          <input type="hidden" name="<?= e($k) ?>" value="<?= e($v) ?>">
        <?php endif; endforeach; ?>
        <label for="sortSel">Sort by:</label>
        <select id="sortSel" name="sort" onchange="this.form.submit()">
          <option value="featured"   <?= $sort==='featured'   ? 'selected':'' ?>>Featured</option>
          <option value="newest"     <?= $sort==='newest'     ? 'selected':'' ?>>Newest</option>
          <option value="price_asc"  <?= $sort==='price_asc'  ? 'selected':'' ?>>Price: Low to High</option>
          <option value="price_desc" <?= $sort==='price_desc' ? 'selected':'' ?>>Price: High to Low</option>
          <option value="rating"     <?= $sort==='rating'     ? 'selected':'' ?>>Top Rated</option>
          <option value="name"       <?= $sort==='name'       ? 'selected':'' ?>>Name: A-Z</option>
        </select>
      </form>
    </div>

    <?php
    // Active filter chips
    $chips = [];
    if ($search !== '')      $chips[] = ['Search: "' . $search . '"', filter_url(['q' => null, 'page' => null])];
    if ($category_slug)      $chips[] = [($current_cat ? $current_cat['name'] : $category_slug), filter_url(['category' => null, 'page' => null])];
    if ($min_price > 0)      $chips[] = ['Min ₹' . $min_price, filter_url(['min_price' => null, 'page' => null])];
    if ($max_price > 0)      $chips[] = ['Max ₹' . $max_price, filter_url(['max_price' => null, 'page' => null])];
    if ($rating_min > 0)     $chips[] = [$rating_min . '★ &amp; up', filter_url(['rating' => null, 'page' => null])];
    if ($in_stock_only)      $chips[] = ['In stock only', filter_url(['in_stock' => null, 'page' => null])];
    if (!empty($chips)):
    ?>
    <div class="active-filters">
      <?php foreach ($chips as $c): ?>
        <span class="active-filter"><?= $c[0] ?> <a href="<?= e($c[1]) ?>">×</a></span>
      <?php endforeach; ?>
      <a href="/shop.php" class="active-filter clear-all" style="background: var(--accent); color: white;">Clear all ×</a>
    </div>
    <?php endif; ?>

    <?php if (empty($products)): ?>
      <div class="empty">
        <h3>No products found</h3>
        <p>Try widening your filters or browsing the full pantry.</p>
        <a href="/shop.php" class="btn btn-primary">View all products</a>
      </div>
    <?php else: ?>

    <div class="product-grid">
      <?php foreach ($products as $p):
          $variants = $variants_by_product[$p['id']] ?? [];
          $first_v = $variants[0] ?? null;
          $price = $first_v ? (float)$first_v['price'] : (float)$p['price'];
          $was   = $first_v ? (float)$first_v['compare_at_price'] : (float)$p['compare_at_price'];

          // Default option deltas (for SSR display consistency)
          $card_groups = $option_groups_by_product[$p['id']] ?? [];
          $card_default_delta = 0.0;
          foreach ($card_groups as $g) {
              $picked = null;
              foreach ($g['values'] as $v) if ((int)$v['is_default'] === 1) { $picked = $v; break; }
              if (!$picked && !empty($g['values'])) $picked = $g['values'][0];
              if ($picked) $card_default_delta += (float)$picked['price_delta'];
          }
          $price += $card_default_delta;
          if ($was) $was += $card_default_delta;
          $pct   = ($was && $was > $price) ? round(($was - $price) / $was * 100) : 0;
      ?>
      <article class="pcard">
        <a href="/product.php?slug=<?= e($p['slug']) ?>" class="pcard-image">
          <?php if ($p['tag_label']): ?><span class="pcard-badge">★ <?= e($p['tag_label']) ?></span><?php endif; ?>
          <?php if ($pct): ?><span class="pcard-discount">–<?= $pct ?>%</span><?php endif; ?>
          <?php if ($p['image']): ?>
            <img src="<?= e(img_url($p['image'])) ?>" alt="<?= e($p['name']) ?>" loading="lazy">
          <?php else: ?>
            <div class="ph-img"></div>
          <?php endif; ?>
        </a>
        <h3><a href="/product.php?slug=<?= e($p['slug']) ?>"><?= e($p['name']) ?></a></h3>
        <?php if ($p['short_description']): ?>
        <span class="pcard-tag"><?= e(mb_strimwidth($p['short_description'], 0, 40, '…')) ?></span>
        <?php endif; ?>
        <div class="stars">
          <?php for ($i = 1; $i <= 5; $i++): ?>
            <svg viewBox="0 0 24 24" style="opacity: <?= $i <= round($p['rating_avg']) ? 1 : 0.3 ?>"><path d="M12 2l2.4 7.4H22l-6 4.4 2.3 7.2L12 16.6l-6.3 4.4L8 14.8 2 10.4h7.6z"/></svg>
          <?php endfor; ?>
          <?php if ($p['rating_count'] > 0): ?>
            <span><?= number_format((float)$p['rating_avg'], 1) ?> (<?= number_format($p['rating_count']) ?>)</span>
          <?php endif; ?>
        </div>

        <?php if (count($variants) > 1): ?>
        <div class="swatches">
          <?php foreach ($variants as $i => $v): ?>
            <button type="button" class="swatch <?= $i === 0 ? 'active' : '' ?>"
                    data-variant-id="<?= $v['id'] ?>"
                    data-price="<?= $v['price'] ?>"
                    data-was="<?= $v['compare_at_price'] ?: 0 ?>">
              <?= e($v['name']) ?>
            </button>
          <?php endforeach; ?>
        </div>
        <?php elseif ($first_v): ?>
        <span class="pcard-tag" style="margin-bottom: 10px;"><?= e($first_v['name']) ?></span>
        <?php endif; ?>

        <?php if (!empty($card_groups)): ?>
        <div class="card-options">
          <?php foreach ($card_groups as $g):
              $default_id = 0;
              foreach ($g['values'] as $v) if ((int)$v['is_default'] === 1) { $default_id = (int)$v['id']; break; }
              if (!$default_id && !empty($g['values'])) $default_id = (int)$g['values'][0]['id'];
          ?>
          <div class="opt-row" data-group-id="<?= (int)$g['id'] ?>" data-group-name="<?= e($g['name']) ?>">
            <span class="opt-label"><?= e($g['name']) ?>:</span>
            <?php foreach ($g['values'] as $v):
                $delta = (float)$v['price_delta'];
                $is_active = (int)$v['id'] === $default_id;
                $delta_txt = $delta > 0 ? ' +' . money_short($delta) : ($delta < 0 ? ' ' . money_short($delta) : '');
            ?>
              <button type="button" class="swatch opt-chip <?= $is_active ? 'active' : '' ?>"
                      data-group-id="<?= (int)$g['id'] ?>"
                      data-value-id="<?= (int)$v['id'] ?>"
                      data-delta="<?= e($delta) ?>">
                <?= e($v['label']) ?><?= e($delta_txt) ?>
              </button>
            <?php endforeach; ?>
          </div>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <div class="price">
          <span class="now"><?= money($price) ?></span>
          <?php if ($was && $was > $price): ?>
            <span class="was"><?= money($was) ?></span>
            <span class="pct"><?= $pct ?>% off</span>
          <?php endif; ?>
        </div>
        <button class="btn-add"
                data-product-id="<?= $p['id'] ?>"
                data-variant-id="<?= $first_v ? $first_v['id'] : '' ?>"
                data-base-price="<?= e($first_v ? $first_v['price'] : $p['price']) ?>"
                data-base-was="<?= e($first_v ? ($first_v['compare_at_price'] ?: 0) : ($p['compare_at_price'] ?: 0)) ?>">
          Add to Cart
        </button>
      </article>
      <?php endforeach; ?>
    </div>

    <!-- Pagination -->
    <?php if ($pg['total_pages'] > 1): ?>
    <div class="pagination">
      <a href="<?= filter_url(['page' => max(1, $pg['current'] - 1)]) ?>" class="<?= !$pg['has_prev'] ? 'disabled' : '' ?>">‹</a>
      <?php
      $start = max(1, $pg['current'] - 2);
      $end = min($pg['total_pages'], $pg['current'] + 2);
      if ($start > 1): ?>
        <a href="<?= filter_url(['page' => 1]) ?>">1</a>
        <?php if ($start > 2): ?><span>…</span><?php endif; ?>
      <?php endif; ?>
      <?php for ($i = $start; $i <= $end; $i++): ?>
        <?php if ($i === $pg['current']): ?>
          <span class="current"><?= $i ?></span>
        <?php else: ?>
          <a href="<?= filter_url(['page' => $i]) ?>"><?= $i ?></a>
        <?php endif; ?>
      <?php endfor; ?>
      <?php if ($end < $pg['total_pages']): ?>
        <?php if ($end < $pg['total_pages'] - 1): ?><span>…</span><?php endif; ?>
        <a href="<?= filter_url(['page' => $pg['total_pages']]) ?>"><?= $pg['total_pages'] ?></a>
      <?php endif; ?>
      <a href="<?= filter_url(['page' => min($pg['total_pages'], $pg['current'] + 1)]) ?>" class="<?= !$pg['has_next'] ? 'disabled' : '' ?>">›</a>
    </div>
    <?php endif; ?>

    <?php endif; ?>
  </div>
</div>

<script>
/* Variant size swatches on shop cards: change selection → update base price
   on the Add-to-Cart button, then let main.js recomputeCardPrice() apply
   any active option chip deltas. Option chips themselves are handled by main.js. */
document.querySelectorAll('.pcard').forEach(card => {
  const swatches = card.querySelectorAll('.swatches .swatch:not(.opt-chip)');
  const btn = card.querySelector('.btn-add');
  if (!swatches.length || !btn) return;
  swatches.forEach(sw => {
    sw.addEventListener('click', () => {
      swatches.forEach(s => s.classList.remove('active'));
      sw.classList.add('active');
      btn.dataset.basePrice = sw.dataset.price;
      btn.dataset.baseWas   = sw.dataset.was || '0';
      btn.dataset.variantId = sw.dataset.variantId;
      if (typeof recomputeCardPrice === 'function') recomputeCardPrice(card);
    });
  });
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>

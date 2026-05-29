<?php
require_once __DIR__ . '/includes/functions.php';

$slug = input('slug');
if (!$slug) redirect('/shop.php');

$product = db_fetch(
    "SELECT p.*, c.name AS category_name, c.slug AS category_slug
     FROM products p
     LEFT JOIN categories c ON c.id = p.category_id
     WHERE p.slug = ? AND p.is_active = 1",
    [$slug]
);
if (!$product) {
    http_response_code(404);
    redirect('/shop.php');
}

$variants = db_fetch_all(
    "SELECT * FROM product_variants WHERE product_id = ? AND is_active = 1 ORDER BY sort_order ASC",
    [$product['id']]
);

// Generic option groups (e.g. Bottle Type)
$option_groups = product_option_groups($product['id'], (int)$product['category_id']);

$first_v = $variants[0] ?? null;
$display_price = $first_v ? $first_v['price'] : $product['price'];
$display_was   = $first_v ? $first_v['compare_at_price'] : $product['compare_at_price'];

// Add default option deltas to the initially-shown price
$default_delta = 0.0;
foreach ($option_groups as $g) {
    $picked = null;
    foreach ($g['values'] as $v) if ((int)$v['is_default'] === 1) { $picked = $v; break; }
    if (!$picked && !empty($g['values'])) $picked = $g['values'][0];
    if ($picked) $default_delta += (float)$picked['price_delta'];
}
$display_price = (float)$display_price + $default_delta;
if ($display_was) $display_was = (float)$display_was + $default_delta;
$display_pct   = ($display_was && $display_was > $display_price) ? round(($display_was - $display_price) / $display_was * 100) : 0;

$gallery = !empty($product['gallery']) ? json_decode($product['gallery'], true) : [];
if (!is_array($gallery)) $gallery = [];

// Related products (same category)
$related = [];
if ($product['category_id']) {
    $related = db_fetch_all(
        "SELECT p.* FROM products p
         WHERE p.category_id = ? AND p.id != ? AND p.is_active = 1
         ORDER BY p.is_featured DESC, RAND() LIMIT 4",
        [$product['category_id'], $product['id']]
    );
}

$current_page = 'shop';
$page_title = ($product['meta_title'] ?: $product['name']) . ' — ' . SITE_NAME;
$meta_description = $product['meta_description'] ?: $product['short_description'];

include __DIR__ . '/includes/header.php';
?>
<script>window.CSRF_TOKEN = <?= json_encode(csrf_token()) ?>;</script>

<style>
.product-page {
  max-width: var(--container);
  margin: 0 auto;
  padding: 24px 24px 80px;
}
.product-grid {
  display: grid;
  grid-template-columns: 1.1fr 1fr;
  gap: 56px;
  margin-top: 24px;
}
@media (max-width: 900px) { .product-grid { grid-template-columns: 1fr; gap: 32px; } }

/* Gallery */
.gallery-main {
  background: var(--bg-paper);
  border-radius: var(--r-lg);
  aspect-ratio: 1 / 1;
  overflow: hidden;
  position: relative;
  border: 1px solid var(--paper-line);
  display: flex; align-items: center; justify-content: center;
}
.gallery-main img { width: 100%; height: 100%; object-fit: cover; }
.gallery-main .ph-img {
  width: 100%; height: 100%;
  display: flex; align-items: center; justify-content: center;
  background: linear-gradient(135deg, var(--bg-paper) 0%, var(--bg-paper-deep) 100%);
  color: var(--primary); font-size: 6rem;
}
.gallery-main .ph-img::before { content: "🌾"; opacity: 0.4; }

.gallery-thumbs {
  display: grid;
  grid-template-columns: repeat(5, 1fr);
  gap: 10px;
  margin-top: 12px;
}
.gallery-thumb {
  aspect-ratio: 1/1;
  background: var(--bg-paper);
  border: 2px solid var(--paper-line);
  border-radius: var(--r-sm);
  overflow: hidden;
  cursor: pointer;
  transition: border-color 0.2s ease;
}
.gallery-thumb img { width: 100%; height: 100%; object-fit: cover; }
.gallery-thumb.active { border-color: var(--primary); }

/* Info */
.product-info {}
.product-info .crumb {
  font-size: 0.78rem; color: var(--muted);
  letter-spacing: 0.06em; text-transform: uppercase;
  margin-bottom: 12px;
}
.product-info h1 {
  font-family: 'Fraunces', serif;
  font-weight: 500;
  color: var(--primary-dark);
  font-size: clamp(1.8rem, 3.4vw, 2.6rem);
  margin-bottom: 12px; line-height: 1.15;
}
.product-info .stars { display: flex; gap: 2px; margin-bottom: 16px; align-items: center; }
.product-info .stars svg { width: 16px; height: 16px; fill: var(--gold-deep); }
.product-info .stars span { font-size: 0.86rem; color: var(--muted); margin-left: 6px; }

.short-desc {
  background: var(--bg-paper);
  padding: 16px 18px;
  border-left: 3px solid var(--accent);
  border-radius: var(--r-sm);
  margin-bottom: 24px;
  color: var(--ink-soft);
  font-size: 0.95rem;
  line-height: 1.6;
}

.price-block {
  display: flex; align-items: baseline; gap: 14px;
  margin-bottom: 28px;
}
.price-block .now {
  font-family: 'Fraunces', serif;
  font-size: 2.2rem;
  font-weight: 600;
  color: var(--ink);
}
.price-block .was {
  font-size: 1.1rem;
  color: var(--muted);
  text-decoration: line-through;
}
.price-block .pct {
  background: var(--green); color: white;
  padding: 4px 12px; border-radius: 30px;
  font-size: 0.78rem; font-weight: 700;
  letter-spacing: 0.08em;
}

.variant-section { margin-bottom: 24px; }
.variant-section h4 {
  font-family: 'Fraunces', serif;
  font-size: 0.92rem; letter-spacing: 0.12em;
  text-transform: uppercase; color: var(--primary-dark);
  margin-bottom: 12px; font-weight: 500;
}
.variant-section .swatches {
  display: flex; flex-wrap: wrap; gap: 10px;
}
.variant-section .swatch {
  padding: 12px 22px;
  border: 2px solid var(--paper-line);
  border-radius: var(--r-md);
  background: white;
  cursor: pointer;
  font-weight: 500;
  font-size: 0.9rem;
  color: var(--ink);
  transition: all 0.25s ease;
  display: flex; flex-direction: column; align-items: flex-start; min-width: 100px;
}
.variant-section .swatch:hover { border-color: var(--primary-soft); }
.variant-section .swatch.active {
  border-color: var(--primary);
  background: var(--bg-paper);
  box-shadow: 0 0 0 3px rgba(139, 69, 19, 0.1);
}
.variant-section .swatch .v-name {
  font-family: 'Fraunces', serif; font-size: 1rem;
}
.variant-section .swatch .v-price {
  font-size: 0.78rem; color: var(--muted); margin-top: 4px;
}
.variant-section .swatch.active .v-price { color: var(--primary); font-weight: 600; }

.qty-section {
  display: flex; align-items: center; gap: 12px;
  margin-bottom: 20px;
}
.qty-section h4 { margin-bottom: 0 !important; }
.qty-stepper {
  display: inline-flex; align-items: center;
  border: 2px solid var(--paper-line);
  border-radius: var(--r-md);
  background: white;
  overflow: hidden;
}
.qty-stepper button {
  width: 40px; height: 44px;
  background: var(--bg-paper); color: var(--primary);
  font-size: 1.3rem; font-weight: 600;
  border: none; cursor: pointer;
  transition: background 0.2s ease;
}
.qty-stepper button:hover { background: var(--bg-paper-deep); }
.qty-stepper input {
  width: 50px; height: 44px;
  border: none; text-align: center;
  font-size: 1rem; font-weight: 600; color: var(--ink);
  outline: none;
}

.cta-row {
  display: flex; gap: 12px; margin-bottom: 28px;
}
.cta-row .btn { flex: 1; padding: 16px 28px; }
@media (max-width: 600px) { .cta-row { flex-direction: column; } }

.bullets {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 12px 20px;
  padding: 20px;
  background: var(--bg-paper);
  border-radius: var(--r-md);
  border: 1px solid var(--paper-line);
}
.bullets > div {
  display: flex; align-items: center; gap: 10px;
  font-size: 0.86rem; color: var(--ink-soft);
}
.bullets svg { width: 22px; height: 22px; color: var(--green); flex-shrink: 0; }

/* Tabs */
.tabs {
  margin-top: 56px;
  border-bottom: 1px solid var(--paper-line);
  display: flex; gap: 32px;
  overflow-x: auto;
}
.tab-btn {
  background: none; border: none; padding: 14px 0;
  font-family: 'Fraunces', serif; font-size: 1.05rem;
  color: var(--muted); cursor: pointer;
  position: relative;
  letter-spacing: 0.02em;
  white-space: nowrap;
  transition: color 0.2s ease;
}
.tab-btn::after {
  content: ""; position: absolute;
  bottom: -1px; left: 0; right: 0;
  height: 3px; background: var(--primary);
  transform: scaleX(0); transition: transform 0.3s ease;
  transform-origin: left;
}
.tab-btn.active { color: var(--primary-dark); }
.tab-btn.active::after { transform: scaleX(1); }
.tab-content {
  padding: 28px 0;
  display: none;
  color: var(--ink-soft);
  line-height: 1.7;
  font-size: 0.96rem;
}
.tab-content.active { display: block; }
.tab-content h3 {
  font-family: 'Fraunces', serif;
  color: var(--primary-dark);
  margin-bottom: 12px;
}

/* Related */
.related-section { margin-top: 64px; }
.related-section h2 {
  font-family: 'Fraunces', serif;
  font-style: italic;
  color: var(--primary-dark);
  margin-bottom: 28px;
  text-align: center;
}
.related-grid {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 20px;
}
@media (max-width: 900px) { .related-grid { grid-template-columns: repeat(2, 1fr); } }
</style>

<div class="breadcrumbs container">
  <a href="/">Home</a> <span class="sep">›</span>
  <a href="/shop.php">Shop</a> <span class="sep">›</span>
  <?php if ($product['category_slug']): ?>
    <a href="/shop.php?category=<?= e($product['category_slug']) ?>"><?= e($product['category_name']) ?></a>
    <span class="sep">›</span>
  <?php endif; ?>
  <span><?= e($product['name']) ?></span>
</div>

<div class="product-page">
  <div class="product-grid">

    <!-- ── GALLERY ─────────────────────────────── -->
    <div>
      <div class="gallery-main" id="galleryMain">
        <?php if ($product['image']): ?>
          <img src="<?= e(img_url($product['image'])) ?>" alt="<?= e($product['name']) ?>" id="mainImg">
        <?php else: ?>
          <div class="ph-img"></div>
        <?php endif; ?>
      </div>

      <?php if (!empty($gallery) || $product['image']): ?>
      <div class="gallery-thumbs">
        <?php if ($product['image']): ?>
        <div class="gallery-thumb active" data-img="<?= e(img_url($product['image'])) ?>">
          <img src="<?= e(img_url($product['image'])) ?>" alt="">
        </div>
        <?php endif; ?>
        <?php foreach ($gallery as $g): ?>
        <div class="gallery-thumb" data-img="<?= e(img_url($g)) ?>">
          <img src="<?= e(img_url($g)) ?>" alt="">
        </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>

    <!-- ── INFO ────────────────────────────────── -->
    <div class="product-info">
      <?php if ($product['category_name']): ?>
      <p class="crumb"><?= e($product['category_name']) ?></p>
      <?php endif; ?>
      <h1><?= e($product['name']) ?></h1>

      <div class="stars">
        <?php for ($i = 1; $i <= 5; $i++): ?>
          <svg viewBox="0 0 24 24" style="opacity: <?= $i <= round($product['rating_avg']) ? 1 : 0.3 ?>"><path d="M12 2l2.4 7.4H22l-6 4.4 2.3 7.2L12 16.6l-6.3 4.4L8 14.8 2 10.4h7.6z"/></svg>
        <?php endfor; ?>
        <?php if ($product['rating_count'] > 0): ?>
        <span><?= number_format((float)$product['rating_avg'], 1) ?> · <?= number_format($product['rating_count']) ?> reviews</span>
        <?php else: ?>
        <span>New product</span>
        <?php endif; ?>
      </div>

      <?php if ($product['short_description']): ?>
      <div class="short-desc"><?= nl2br(e($product['short_description'])) ?></div>
      <?php endif; ?>

      <div class="price-block" id="priceBlock">
        <span class="now"><?= money($display_price) ?></span>
        <?php if ($display_was && $display_was > $display_price): ?>
          <span class="was"><?= money($display_was) ?></span>
          <span class="pct"><?= $display_pct ?>% OFF</span>
        <?php endif; ?>
      </div>

      <?php if (!empty($variants)): ?>
      <div class="variant-section">
        <h4>Choose Size</h4>
        <div class="swatches" id="variantSwatches">
          <?php foreach ($variants as $i => $v): ?>
          <button type="button" class="swatch <?= $i === 0 ? 'active' : '' ?>"
                  data-variant-id="<?= $v['id'] ?>"
                  data-price="<?= $v['price'] ?>"
                  data-was="<?= $v['compare_at_price'] ?: 0 ?>">
            <span class="v-name"><?= e($v['name']) ?></span>
            <span class="v-price"><?= money_short($v['price']) ?></span>
          </button>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endif; ?>

      <?php foreach ($option_groups as $g):
          // Pre-pick default value for initial render
          $default_id = 0;
          foreach ($g['values'] as $v) if ((int)$v['is_default'] === 1) { $default_id = (int)$v['id']; break; }
          if (!$default_id && !empty($g['values'])) $default_id = (int)$g['values'][0]['id'];
      ?>
      <div class="variant-section option-group" data-group-id="<?= (int)$g['id'] ?>">
        <h4><?= e($g['name']) ?></h4>
        <div class="swatches">
          <?php foreach ($g['values'] as $v):
              $delta = (float)$v['price_delta'];
              $delta_label = $delta > 0 ? '+' . money_short($delta) : ($delta < 0 ? '-' . money_short(abs($delta)) : 'No change');
              $is_active = (int)$v['id'] === $default_id;
          ?>
          <button type="button" class="swatch option-chip <?= $is_active ? 'active' : '' ?>"
                  data-group-id="<?= (int)$g['id'] ?>"
                  data-value-id="<?= (int)$v['id'] ?>"
                  data-delta="<?= e($delta) ?>">
            <span class="v-name"><?= e($v['label']) ?></span>
            <span class="v-price"><?= e($delta_label) ?></span>
          </button>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endforeach; ?>

      <div class="qty-section">
        <h4>Quantity</h4>
        <div class="qty-stepper">
          <button type="button" onclick="adjustQty(-1)">−</button>
          <input type="number" id="qty" value="1" min="1" max="99">
          <button type="button" onclick="adjustQty(1)">+</button>
        </div>
      </div>

      <div class="cta-row">
        <button class="btn btn-outline" id="addBtn">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
          Add to Cart
        </button>
        <button class="btn btn-primary" id="buyBtn">
          Buy Now
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
        </button>
      </div>

      <div class="bullets">
        <div><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 13l4 4L19 7"/></svg> 100% Pure &amp; Natural</div>
        <div><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg> Made in small batches</div>
        <div><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6h18M9 6V4a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v2"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6"/></svg> Lab-tested every batch</div>
        <div><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M16 12l-4 4-4-4M12 8v8"/></svg> Free shipping above ₹999</div>
      </div>
    </div>
  </div>

  <!-- ── TABS ────────────────────────────────── -->
  <div class="tabs">
    <button class="tab-btn active" data-tab="desc">Description</button>
    <button class="tab-btn" data-tab="ingredients">Ingredients &amp; Nutrition</button>
    <button class="tab-btn" data-tab="shipping">Shipping &amp; Returns</button>
    <button class="tab-btn" data-tab="reviews">Reviews</button>
  </div>

  <div class="tab-content active" data-tab="desc">
    <h3>About this product</h3>
    <?php if ($product['description']): ?>
      <?= nl2br(e($product['description'])) ?>
    <?php else: ?>
      <p><?= e($product['short_description'] ?: 'A heritage Indian pantry essential, made the traditional way. Sourced ethically and crafted in small batches to retain authentic flavour and nutrition.') ?></p>
    <?php endif; ?>
  </div>

  <div class="tab-content" data-tab="ingredients">
    <h3>Ingredients &amp; Nutrition</h3>
    <p>100% natural — no preservatives, no additives, no synthetic flavourings. Stored in food-grade glass or BPA-free packaging.</p>
    <p>Detailed nutritional information is printed on each pack. For specific dietary queries (gluten content, vegan certification, allergens), please reach out to <a href="mailto:<?= e(SITE_EMAIL) ?>"><?= e(SITE_EMAIL) ?></a>.</p>
  </div>

  <div class="tab-content" data-tab="shipping">
    <h3>Shipping &amp; Returns</h3>
    <p><strong>Shipping:</strong> Orders are dispatched within 24-48 hours. Standard delivery takes 4-7 business days across India. Free shipping on orders above ₹999.</p>
    <p><strong>Returns:</strong> If your order arrives damaged or you're not happy with the quality, write to us within 7 days for a full replacement or refund. Hygiene-sealed food items cannot be returned once opened, but quality issues are always honoured.</p>
    <p>Read full <a href="/page.php?slug=shipping-policy">shipping</a> and <a href="/page.php?slug=refund-policy">refund</a> policies.</p>
  </div>

  <div class="tab-content" data-tab="reviews">
    <h3>Customer Reviews</h3>
    <?php if ($product['rating_count'] > 0): ?>
      <p>Average rating: <strong><?= number_format((float)$product['rating_avg'], 1) ?>/5</strong> from <?= number_format($product['rating_count']) ?> verified buyers.</p>
      <p style="margin-top: 16px;"><em>Detailed review collection coming soon. In the meantime, you can share your experience by emailing us.</em></p>
    <?php else: ?>
      <p>Be the first to review this product. After your delivery, share your experience by emailing <a href="mailto:<?= e(SITE_EMAIL) ?>"><?= e(SITE_EMAIL) ?></a>.</p>
    <?php endif; ?>
  </div>

  <!-- ── RELATED ─────────────────────────────── -->
  <?php if (!empty($related)): ?>
  <section class="related-section">
    <h2>You may also like</h2>
    <div class="related-grid">
      <?php foreach ($related as $r):
          $r_was = $r['compare_at_price'];
          $r_pct = ($r_was && $r_was > $r['price']) ? round(($r_was - $r['price']) / $r_was * 100) : 0;
      ?>
      <article class="pcard">
        <a href="/product.php?slug=<?= e($r['slug']) ?>" class="pcard-image">
          <?php if ($r['tag_label']): ?><span class="pcard-badge">★ <?= e($r['tag_label']) ?></span><?php endif; ?>
          <?php if ($r_pct): ?><span class="pcard-discount">–<?= $r_pct ?>%</span><?php endif; ?>
          <?php if ($r['image']): ?>
            <img src="<?= e(img_url($r['image'])) ?>" alt="<?= e($r['name']) ?>" loading="lazy">
          <?php else: ?>
            <div class="ph-img"></div>
          <?php endif; ?>
        </a>
        <h3><a href="/product.php?slug=<?= e($r['slug']) ?>"><?= e($r['name']) ?></a></h3>
        <div class="price">
          <span class="now"><?= money($r['price']) ?></span>
          <?php if ($r_was && $r_was > $r['price']): ?>
            <span class="was"><?= money($r_was) ?></span>
          <?php endif; ?>
        </div>
        <a href="/product.php?slug=<?= e($r['slug']) ?>" class="btn-add" style="text-align:center; text-decoration: none;">View Product</a>
      </article>
      <?php endforeach; ?>
    </div>
  </section>
  <?php endif; ?>
</div>

<script>
/* Gallery thumbs */
document.querySelectorAll('.gallery-thumb').forEach(th => {
  th.addEventListener('click', () => {
    document.querySelectorAll('.gallery-thumb').forEach(t => t.classList.remove('active'));
    th.classList.add('active');
    const img = document.getElementById('mainImg');
    if (img) img.src = th.dataset.img;
  });
});

/* Variant swatches */
const swatches = document.querySelectorAll('#variantSwatches .swatch');
let currentVariantId = swatches.length ? swatches[0].dataset.variantId : '';
let baseVariantPrice = swatches.length ? parseFloat(swatches[0].dataset.price) : <?= (float)($first_v ? $first_v['price'] : $product['price']) ?>;
let baseVariantWas   = swatches.length ? parseFloat(swatches[0].dataset.was)   : <?= (float)($first_v ? $first_v['compare_at_price'] : ($product['compare_at_price'] ?: 0)) ?>;

/* Option groups: groupId -> { valueId, delta } */
const selectedOptions = {};
document.querySelectorAll('.option-group').forEach(grp => {
  const active = grp.querySelector('.option-chip.active') || grp.querySelector('.option-chip');
  if (active) {
    selectedOptions[grp.dataset.groupId] = {
      valueId: active.dataset.valueId,
      delta: parseFloat(active.dataset.delta) || 0
    };
  }
});

function totalDelta() {
  let d = 0;
  Object.values(selectedOptions).forEach(o => d += (o.delta || 0));
  return d;
}

function renderPriceBlock() {
  const block = document.getElementById('priceBlock');
  const p = baseVariantPrice + totalDelta();
  const w = baseVariantWas > 0 ? baseVariantWas + totalDelta() : 0;
  block.querySelector('.now').textContent = '₹' + p.toLocaleString('en-IN');
  let was = block.querySelector('.was');
  let pct = block.querySelector('.pct');
  if (w > p) {
    if (!was) { was = document.createElement('span'); was.className = 'was'; block.appendChild(was); }
    was.textContent = '₹' + w.toLocaleString('en-IN'); was.style.display = '';
    if (!pct) { pct = document.createElement('span'); pct.className = 'pct'; block.appendChild(pct); }
    pct.textContent = Math.round((w - p) / w * 100) + '% OFF'; pct.style.display = '';
  } else {
    if (was) was.style.display = 'none';
    if (pct) pct.style.display = 'none';
  }
}

swatches.forEach(sw => {
  sw.addEventListener('click', () => {
    swatches.forEach(s => s.classList.remove('active'));
    sw.classList.add('active');
    currentVariantId = sw.dataset.variantId;
    baseVariantPrice = parseFloat(sw.dataset.price);
    baseVariantWas   = parseFloat(sw.dataset.was) || 0;
    renderPriceBlock();
  });
});

/* Option chips */
document.querySelectorAll('.option-group').forEach(grp => {
  const chips = grp.querySelectorAll('.option-chip');
  chips.forEach(chip => {
    chip.addEventListener('click', () => {
      chips.forEach(c => c.classList.remove('active'));
      chip.classList.add('active');
      selectedOptions[grp.dataset.groupId] = {
        valueId: chip.dataset.valueId,
        delta: parseFloat(chip.dataset.delta) || 0
      };
      renderPriceBlock();
    });
  });
});

/* Initial render in case server-side calc and JS calc disagree (rounding etc.) */
renderPriceBlock();

/* Quantity stepper */
function adjustQty(delta) {
  const input = document.getElementById('qty');
  const newVal = Math.max(1, Math.min(99, (parseInt(input.value) || 1) + delta));
  input.value = newVal;
}

/* Add to cart */
const PRODUCT_ID = <?= (int)$product['id'] ?>;

function buildCartBody(qty) {
  const params = new URLSearchParams({
    action: 'add',
    product_id: PRODUCT_ID,
    variant_id: currentVariantId,
    qty: qty,
    csrf_token: window.CSRF_TOKEN
  });
  Object.entries(selectedOptions).forEach(([gid, o]) => {
    params.append('options[' + gid + ']', o.valueId);
  });
  return params;
}

document.getElementById('addBtn').addEventListener('click', async function () {
  const qty = parseInt(document.getElementById('qty').value) || 1;
  const btn = this;
  const original = btn.innerHTML;
  btn.disabled = true; btn.innerHTML = 'Adding…';

  try {
    const res = await fetch('/api/cart.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: buildCartBody(qty)
    });
    const data = await res.json();
    if (data.ok) {
      btn.innerHTML = '✓ Added';
      showToast(data.message);
      const cc = document.querySelector('.cart-count');
      if (cc) cc.textContent = data.cart_count;
      else {
        const cartLink = document.querySelector('.header-icons a[href="/cart.php"]');
        if (cartLink) {
          const badge = document.createElement('span'); badge.className = 'cart-count';
          badge.textContent = data.cart_count; cartLink.appendChild(badge);
        }
      }
      setTimeout(() => { btn.innerHTML = original; btn.disabled = false; }, 1800);
    } else {
      btn.innerHTML = original; btn.disabled = false;
      showToast(data.message, 'error');
    }
  } catch (e) {
    btn.innerHTML = original; btn.disabled = false;
    showToast('Network error', 'error');
  }
});

/* Buy Now: add then go to checkout */
document.getElementById('buyBtn').addEventListener('click', async function () {
  const qty = parseInt(document.getElementById('qty').value) || 1;
  this.disabled = true; this.innerHTML = 'Loading…';
  await fetch('/api/cart.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body: buildCartBody(qty)
  });
  window.location.href = '/checkout.php';
});

/* Tabs */
document.querySelectorAll('.tab-btn').forEach(btn => {
  btn.addEventListener('click', () => {
    const tab = btn.dataset.tab;
    document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
    document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
    btn.classList.add('active');
    document.querySelector(`.tab-content[data-tab="${tab}"]`).classList.add('active');
  });
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>

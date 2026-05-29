<?php
require_once __DIR__ . '/includes/functions.php';

$current_page = 'cart';
$page_title = 'Your Cart — ' . SITE_NAME;

$items = cart();
$subtotal = cart_subtotal();
$shipping = shipping_for($subtotal);
$total = $subtotal + $shipping;
$free_above = (float) get_setting('free_shipping_above', FREE_SHIPPING_ABOVE);
$amount_to_free_ship = max(0, $free_above - $subtotal);

include __DIR__ . '/includes/header.php';
?>
<script>window.CSRF_TOKEN = <?= json_encode(csrf_token()) ?>;</script>

<style>
.cart-wrap { max-width: 1100px; margin: 0 auto; padding: 32px 24px 80px; }
.cart-grid { display: grid; grid-template-columns: 1.5fr 1fr; gap: 32px; }
@media (max-width: 900px) { .cart-grid { grid-template-columns: 1fr; } }

.cart-items {
  background: white;
  border: 1px solid var(--paper-line);
  border-radius: var(--r-lg);
  overflow: hidden;
}
.cart-item {
  display: grid;
  grid-template-columns: 110px 1fr auto;
  gap: 18px;
  padding: 20px;
  border-bottom: 1px solid var(--paper-line);
  align-items: center;
}
.cart-item:last-child { border-bottom: none; }
@media (max-width: 600px) {
  .cart-item { grid-template-columns: 80px 1fr; }
  .cart-item .ci-actions { grid-column: 1 / -1; justify-self: stretch; }
}
.ci-image {
  aspect-ratio: 1/1;
  background: var(--bg-paper);
  border-radius: var(--r-sm);
  overflow: hidden;
  border: 1px solid var(--paper-line);
}
.ci-image img { width: 100%; height: 100%; object-fit: cover; }
.ci-image .ph-img {
  width: 100%; height: 100%;
  display: flex; align-items: center; justify-content: center;
  background: linear-gradient(135deg, var(--bg-paper), var(--bg-paper-deep));
  font-size: 2rem; opacity: 0.4;
}
.ci-image .ph-img::before { content: "🌾"; }
.ci-info h4 {
  font-family: 'Fraunces', serif;
  font-size: 1.05rem;
  color: var(--primary-dark);
  margin-bottom: 4px;
  font-weight: 500;
}
.ci-info .ci-variant {
  font-size: 0.82rem;
  color: var(--muted);
  margin-bottom: 8px;
}
.ci-info .ci-options { margin-bottom: 8px; }
.ci-info .ci-options .opt-chips {
  display: inline-flex; flex-wrap: wrap; gap: 6px;
  font-size: 0.78rem;
}
.ci-info .ci-options .opt-chip {
  background: var(--bg-paper);
  padding: 3px 10px; border-radius: 30px;
  color: var(--ink-soft);
}
.ci-info .ci-options .opt-chip strong { color: var(--primary-dark); font-weight: 600; }
.ci-info .ci-price {
  font-weight: 600;
  color: var(--ink);
}
.ci-actions { display: flex; flex-direction: column; align-items: flex-end; gap: 12px; }
.ci-qty { display: inline-flex; align-items: center; border: 1px solid var(--paper-line); border-radius: var(--r-sm); }
.ci-qty button {
  width: 32px; height: 36px;
  background: var(--bg-paper); color: var(--primary);
  font-size: 1.1rem; font-weight: 600; border: none; cursor: pointer;
}
.ci-qty input { width: 40px; height: 36px; border: none; text-align: center; font-weight: 600; outline: none; }
.ci-line { font-family: 'Fraunces', serif; font-size: 1.1rem; font-weight: 600; }
.ci-remove {
  background: none; border: none; cursor: pointer;
  font-size: 0.78rem; color: var(--accent);
  text-transform: uppercase; letter-spacing: 0.06em;
}
.ci-remove:hover { color: var(--primary-dark); text-decoration: underline; }

.cart-summary {
  background: var(--bg-paper);
  border: 1px solid var(--paper-line);
  border-radius: var(--r-lg);
  padding: 24px;
  position: sticky; top: 100px;
  align-self: start;
}
.cart-summary h3 {
  font-family: 'Fraunces', serif;
  margin-bottom: 18px;
  color: var(--primary-dark);
}
.summary-row {
  display: flex; justify-content: space-between;
  margin-bottom: 12px; font-size: 0.95rem;
  color: var(--ink-soft);
}
.summary-row.total {
  font-size: 1.2rem; font-weight: 700;
  font-family: 'Fraunces', serif;
  color: var(--primary-dark);
  padding-top: 16px;
  border-top: 1px solid var(--paper-line);
  margin-top: 16px;
}
.ship-progress {
  background: var(--bg-cream);
  padding: 12px 14px;
  border-radius: var(--r-sm);
  margin-bottom: 18px;
  font-size: 0.84rem;
  color: var(--green);
  border-left: 3px solid var(--green);
}
.bar {
  height: 6px;
  background: rgba(63, 95, 59, 0.2);
  border-radius: 3px;
  margin-top: 8px;
  overflow: hidden;
}
.bar div {
  height: 100%;
  background: var(--green);
  border-radius: 3px;
  transition: width 0.4s ease;
}
</style>

<div class="page-head">
  <h1>Your Cart</h1>
  <p class="desc"><?= cart_count() ?> item<?= cart_count() === 1 ? '' : 's' ?> ready for checkout</p>
</div>

<div class="cart-wrap">

<?php if (empty($items)): ?>
  <div class="empty">
    <h3>Your cart is empty</h3>
    <p>Looks like you haven't added anything yet. The pantry awaits.</p>
    <a href="/shop.php" class="btn btn-primary">Start Shopping</a>
  </div>
<?php else: ?>

<div class="cart-grid">
  <div class="cart-items">
    <?php foreach ($items as $key => $item): ?>
    <div class="cart-item" data-key="<?= e($key) ?>">
      <div class="ci-image">
        <?php if ($item['image']): ?>
          <img src="<?= e(img_url($item['image'])) ?>" alt="">
        <?php else: ?>
          <div class="ph-img"></div>
        <?php endif; ?>
      </div>
      <div class="ci-info">
        <h4><a href="/product.php?slug=<?= e($item['slug']) ?>"><?= e($item['name']) ?></a></h4>
        <?php if ($item['variant_name']): ?>
        <div class="ci-variant"><?= e($item['variant_name']) ?></div>
        <?php endif; ?>
        <?php if (!empty($item['options'])): ?>
        <div class="ci-options"><?= options_labels_html($item['options']) ?></div>
        <?php endif; ?>
        <div class="ci-price"><?= money($item['price']) ?> each</div>
      </div>
      <div class="ci-actions">
        <div class="ci-qty">
          <button type="button" onclick="updateQty('<?= e($key) ?>', <?= $item['qty'] - 1 ?>)">−</button>
          <input type="number" value="<?= $item['qty'] ?>" min="1" max="99"
                 onchange="updateQty('<?= e($key) ?>', this.value)">
          <button type="button" onclick="updateQty('<?= e($key) ?>', <?= $item['qty'] + 1 ?>)">+</button>
        </div>
        <div class="ci-line line-<?= e($key) ?>"><?= money($item['price'] * $item['qty']) ?></div>
        <button class="ci-remove" onclick="removeItem('<?= e($key) ?>')">Remove</button>
      </div>
    </div>
    <?php endforeach; ?>
  </div>

  <div class="cart-summary">
    <h3>Order Summary</h3>

    <?php if ($amount_to_free_ship > 0): ?>
    <div class="ship-progress">
      Add <strong><?= money($amount_to_free_ship) ?></strong> more for free shipping
      <div class="bar"><div style="width: <?= min(100, ($subtotal / $free_above) * 100) ?>%"></div></div>
    </div>
    <?php else: ?>
    <div class="ship-progress">You qualify for free shipping</div>
    <?php endif; ?>

    <div class="summary-row">
      <span>Subtotal</span>
      <strong id="sumSubtotal"><?= money($subtotal) ?></strong>
    </div>
    <div class="summary-row">
      <span>Shipping</span>
      <strong id="sumShipping"><?= $shipping > 0 ? money($shipping) : 'FREE' ?></strong>
    </div>
    <div class="summary-row total">
      <span>Total</span>
      <span id="sumTotal"><?= money($total) ?></span>
    </div>

    <a href="/checkout.php" class="btn btn-primary btn-block" style="margin-top: 20px;">
      Proceed to Checkout
      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
    </a>
    <a href="/shop.php" class="btn btn-outline btn-block" style="margin-top: 10px;">
      Continue Shopping
    </a>
  </div>
</div>

<?php endif; ?>
</div>

<script>
async function updateQty(key, qty) {
  qty = Math.max(0, parseInt(qty) || 0);
  const res = await fetch('/api/cart.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body: new URLSearchParams({ action: 'update', key, qty, csrf_token: window.CSRF_TOKEN })
  });
  const d = await res.json();
  if (!d.ok) { showToast(d.message || 'Error', 'error'); return; }
  if (qty === 0) {
    location.reload();
    return;
  }
  document.getElementById('sumSubtotal').textContent = '₹' + Number(d.cart_subtotal).toLocaleString('en-IN', {minimumFractionDigits:2, maximumFractionDigits:2});
  document.getElementById('sumShipping').textContent = d.shipping > 0 ? '₹' + Number(d.shipping).toLocaleString('en-IN', {minimumFractionDigits:2, maximumFractionDigits:2}) : 'FREE';
  document.getElementById('sumTotal').textContent = '₹' + Number(d.total).toLocaleString('en-IN', {minimumFractionDigits:2, maximumFractionDigits:2});
  const cc = document.querySelector('.cart-count');
  if (cc) cc.textContent = d.cart_count;
  /* update line total */
  const item = document.querySelector(`.cart-item[data-key="${CSS.escape(key)}"]`);
  if (item) {
    const input = item.querySelector('.ci-qty input');
    input.value = qty;
    const priceEl = item.querySelector('.ci-price');
    const unit = parseFloat(priceEl.textContent.replace(/[^\d.]/g, ''));
    item.querySelector('.ci-line').textContent = '₹' + (unit * qty).toLocaleString('en-IN', {minimumFractionDigits:2, maximumFractionDigits:2});
  }
}

async function removeItem(key) {
  if (!confirm('Remove this item from your cart?')) return;
  await fetch('/api/cart.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body: new URLSearchParams({ action: 'remove', key, csrf_token: window.CSRF_TOKEN })
  });
  location.reload();
}
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>

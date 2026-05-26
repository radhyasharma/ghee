<?php
require_once __DIR__ . '/includes/functions.php';

require_customer('/account.php');

$customer = current_customer();
$current_page = 'account';
$page_title = 'My Account - ' . SITE_NAME;

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = input('action');

    if ($action === 'update_profile') {
        $name = input('name');
        $email = filter_var(input('email'), FILTER_VALIDATE_EMAIL) ?: null;
        $a1 = input('default_address_line1');
        $a2 = input('default_address_line2');
        $city = input('default_city');
        $state = input('default_state');
        $pincode = input('default_pincode');

        db_query(
            "UPDATE customers SET name = ?, email = ?,
             default_address_line1 = ?, default_address_line2 = ?,
             default_city = ?, default_state = ?, default_pincode = ?
             WHERE id = ?",
            [$name, $email, $a1, $a2, $city, $state, $pincode, $customer['id']]
        );
        flash('success', 'Profile updated.');
        redirect('/account.php');
    }
}

$orders = db_fetch_all(
    "SELECT * FROM orders WHERE customer_id = ? ORDER BY created_at DESC LIMIT 20",
    [$customer['id']]
);

$status_badges = [
    'placed' => 'badge-warning', 'confirmed' => 'badge-info', 'packed' => 'badge-info',
    'shipped' => 'badge-info', 'delivered' => 'badge-success',
    'cancelled' => 'badge-danger', 'returned' => 'badge-danger',
];
$pay_badges = [
    'paid' => 'badge-success', 'pending' => 'badge-warning',
    'failed' => 'badge-danger', 'refunded' => 'badge-muted',
];

include __DIR__ . '/includes/header.php';
?>

<style>
.acc-wrap { max-width: 1100px; margin: 0 auto; padding: 32px 24px 80px; }
.acc-layout {
  display: grid;
  grid-template-columns: 280px 1fr;
  gap: 32px;
}
@media (max-width: 800px) { .acc-layout { grid-template-columns: 1fr; } }

.acc-side {
  background: var(--bg-paper);
  border-radius: var(--r-lg);
  padding: 24px;
  height: max-content;
  position: sticky; top: 100px;
  border: 1px solid var(--paper-line);
}
@media (max-width: 800px) { .acc-side { position: static; } }
.acc-user {
  text-align: center;
  margin-bottom: 20px;
  padding-bottom: 20px;
  border-bottom: 1px solid var(--paper-line);
}
.acc-user .avatar {
  width: 70px; height: 70px;
  border-radius: 50%;
  background: var(--primary);
  color: white;
  font-family: 'Fraunces', serif;
  font-size: 1.8rem;
  display: flex; align-items: center; justify-content: center;
  margin: 0 auto 12px;
}
.acc-user h4 {
  font-family: 'Fraunces', serif;
  color: var(--primary-dark);
  margin-bottom: 4px;
}
.acc-user .phone {
  font-size: 0.84rem;
  color: var(--muted);
}
.acc-nav { display: flex; flex-direction: column; gap: 4px; }
.acc-nav a {
  padding: 10px 14px;
  border-radius: var(--r-sm);
  font-size: 0.9rem;
  color: var(--ink-soft);
  display: flex; align-items: center; gap: 10px;
  transition: background 0.15s ease, color 0.15s ease;
}
.acc-nav a:hover { background: white; color: var(--primary); }
.acc-nav a.active { background: var(--primary); color: white; }
.acc-nav a svg { width: 16px; height: 16px; flex-shrink: 0; }

.acc-section { margin-bottom: 32px; }
.acc-section h2 {
  font-family: 'Fraunces', serif;
  color: var(--primary-dark);
  margin-bottom: 16px;
  font-size: 1.5rem;
}
.acc-card {
  background: white;
  border: 1px solid var(--paper-line);
  border-radius: var(--r-lg);
  padding: 24px;
  margin-bottom: 14px;
}
.order-card {
  background: white;
  border: 1px solid var(--paper-line);
  border-radius: var(--r-md);
  padding: 18px 20px;
  margin-bottom: 12px;
  display: grid;
  grid-template-columns: 1fr auto;
  gap: 16px;
  align-items: center;
  transition: border-color 0.2s ease;
}
.order-card:hover { border-color: var(--primary-soft); }
.order-card .o-num {
  font-family: 'Fraunces', serif;
  font-weight: 600;
  color: var(--primary-dark);
  margin-bottom: 4px;
}
.order-card .o-meta {
  font-size: 0.84rem;
  color: var(--muted);
  display: flex;
  flex-wrap: wrap;
  gap: 6px 14px;
  align-items: center;
}
.order-card .o-total {
  font-family: 'Fraunces', serif;
  font-size: 1.1rem;
  font-weight: 600;
  color: var(--ink);
  text-align: right;
}
.order-card .o-actions { margin-top: 6px; text-align: right; }
.order-card .o-actions a {
  font-size: 0.82rem;
  color: var(--primary);
  font-weight: 600;
}
.badge {
  display: inline-block;
  padding: 2px 9px;
  border-radius: 30px;
  font-size: 0.7rem;
  font-weight: 600;
  letter-spacing: 0.04em;
  text-transform: uppercase;
}
.badge-success { background: #d9ebd8; color: #2b5a28; }
.badge-warning { background: #fdebcd; color: #8b6914; }
.badge-info    { background: #d2e4f3; color: #145a8a; }
.badge-danger  { background: #f5d4d0; color: #8b2a22; }
.badge-muted   { background: #eee9df; color: #5C4F3F; }
</style>

<div class="page-head">
  <h1>My <em>Account</em></h1>
  <p class="desc">Hi <?= e($customer['name'] ?: 'there') ?>, welcome back</p>
</div>

<div class="acc-wrap">
  <div class="acc-layout">

    <aside class="acc-side">
      <div class="acc-user">
        <div class="avatar"><?= e(strtoupper(substr($customer['name'] ?: 'P', 0, 1))) ?></div>
        <h4><?= e($customer['name'] ?: 'Customer') ?></h4>
        <div class="phone"><?= e($customer['whatsapp_number']) ?></div>
      </div>
      <nav class="acc-nav">
        <a href="#orders" class="active">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18M16 10a4 4 0 0 1-8 0"/></svg>
          My Orders
        </a>
        <a href="#profile">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
          Profile &amp; Address
        </a>
        <a href="/shop.php">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.7 13.4a2 2 0 0 0 2 1.6h9.7a2 2 0 0 0 2-1.6L23 6H6"/></svg>
          Continue Shopping
        </a>
        <a href="/logout.php" style="color: var(--accent);">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5M21 12H9"/></svg>
          Sign Out
        </a>
      </nav>
    </aside>

    <div>
      <!-- Orders -->
      <section class="acc-section" id="orders">
        <h2>My Orders</h2>
        <?php if (empty($orders)): ?>
        <div class="acc-card" style="text-align: center;">
          <p style="color: var(--muted); margin-bottom: 16px;">You have not placed any orders yet.</p>
          <a href="/shop.php" class="btn btn-primary">Start Shopping</a>
        </div>
        <?php else: foreach ($orders as $o):
            $items_count = (int) db_fetch("SELECT SUM(quantity) AS q FROM order_items WHERE order_id = ?", [$o['id']])['q'];
        ?>
        <div class="order-card">
          <div>
            <div class="o-num">#<?= e($o['order_number']) ?></div>
            <div class="o-meta">
              <?= date('d M Y', strtotime($o['created_at'])) ?>
              <span>·</span>
              <?= $items_count ?> item<?= $items_count === 1 ? '' : 's' ?>
              <span class="badge <?= $status_badges[$o['order_status']] ?? 'badge-muted' ?>"><?= e($o['order_status']) ?></span>
              <span class="badge <?= $pay_badges[$o['payment_status']] ?? 'badge-muted' ?>"><?= e($o['payment_status']) ?> · <?= strtoupper($o['payment_method']) ?></span>
            </div>
          </div>
          <div>
            <div class="o-total"><?= money($o['total']) ?></div>
            <div class="o-actions">
              <a href="/track-order.php?order=<?= e($o['order_number']) ?>&email=<?= e($o['customer_email']) ?>">Track →</a>
            </div>
          </div>
        </div>
        <?php endforeach; endif; ?>
      </section>

      <!-- Profile -->
      <section class="acc-section" id="profile">
        <h2>Profile &amp; Saved Address</h2>
        <div class="acc-card">
          <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="update_profile">

            <div class="form-row">
              <div class="form-group">
                <label>Full Name</label>
                <input type="text" name="name" class="form-control" value="<?= e($customer['name']) ?>">
              </div>
              <div class="form-group">
                <label>Email (for order updates)</label>
                <input type="email" name="email" class="form-control" value="<?= e($customer['email']) ?>" placeholder="you@example.com">
                <div class="form-help">Order confirmations will be sent here.</div>
              </div>
            </div>

            <div class="form-group">
              <label>WhatsApp Number</label>
              <input type="text" class="form-control" value="<?= e($customer['whatsapp_number']) ?>" disabled>
              <div class="form-help">Changing this requires re-verification. Contact us if needed.</div>
            </div>

            <h4 style="font-family: 'Fraunces', serif; color: var(--primary-dark); margin: 20px 0 14px;">Default Shipping Address</h4>

            <div class="form-group">
              <label>Address Line 1</label>
              <input type="text" name="default_address_line1" class="form-control" value="<?= e($customer['default_address_line1']) ?>">
            </div>
            <div class="form-group">
              <label>Address Line 2</label>
              <input type="text" name="default_address_line2" class="form-control" value="<?= e($customer['default_address_line2']) ?>">
            </div>
            <div class="form-row">
              <div class="form-group">
                <label>City</label>
                <input type="text" name="default_city" class="form-control" value="<?= e($customer['default_city']) ?>">
              </div>
              <div class="form-group">
                <label>State</label>
                <input type="text" name="default_state" class="form-control" value="<?= e($customer['default_state']) ?>">
              </div>
            </div>
            <div class="form-group" style="max-width: 200px;">
              <label>Pincode</label>
              <input type="text" name="default_pincode" class="form-control" value="<?= e($customer['default_pincode']) ?>" pattern="[0-9]{6}">
            </div>

            <button type="submit" class="btn btn-primary">Save Profile</button>
          </form>
        </div>
      </section>
    </div>
  </div>
</div>

<script>
/* nav scrolling highlight */
document.querySelectorAll('.acc-nav a[href^="#"]').forEach(a => {
  a.addEventListener('click', e => {
    e.preventDefault();
    document.querySelectorAll('.acc-nav a').forEach(x => x.classList.remove('active'));
    a.classList.add('active');
    const target = document.querySelector(a.getAttribute('href'));
    if (target) target.scrollIntoView({ behavior: 'smooth', block: 'start' });
  });
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>

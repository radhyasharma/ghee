<?php
$page_title = 'Settings';
$current_admin_page = 'settings';
require_once __DIR__ . '/_header.php';
require_once __DIR__ . '/../includes/mailer.php';

// Handle test email
if (input('action') === 'test_email') {
    require_csrf();
    $to = input('test_to') ?: get_setting('order_notification_email', ORDER_EMAIL);
    $res = smtp_send($to, 'Payodhara SMTP test', '<h3>SMTP test successful</h3><p>If you see this, your mailer is configured correctly.</p>');
    flash($res['ok'] ? 'success' : 'error', 'Test email: ' . $res['message']);
    redirect('/admin/settings.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $keys = [
        'site_name','site_email','site_phone',
        'shipping_charge','free_shipping_above',
        'razorpay_key_id','razorpay_key_secret','razorpay_enabled',
        'cod_enabled','currency_symbol',
        'smtp_host','smtp_port','smtp_user','smtp_pass','smtp_encryption',
        'smtp_from_email','smtp_from_name',
        'order_notification_email'
    ];
    foreach ($keys as $k) {
        $val = $_POST[$k] ?? '';
        if (in_array($k, ['razorpay_enabled','cod_enabled'])) $val = $val ? '1' : '0';
        set_setting($k, $val);
    }
    flash('success', 'Settings saved.');
    redirect('/admin/settings.php');
}
?>

<div class="page-header">
  <div>
    <div class="crumb"><a href="/admin/">Dashboard</a> / Settings</div>
    <h1>Site Settings</h1>
  </div>
</div>

<form method="post">
  <?= csrf_field() ?>

  <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">

    <div class="card">
      <h3 class="card-title">Site Information</h3>
      <div class="form-group">
        <label>Site Name</label>
        <input type="text" name="site_name" class="form-control" value="<?= e(get_setting('site_name', SITE_NAME)) ?>">
      </div>
      <div class="form-group">
        <label>Public Contact Email</label>
        <input type="email" name="site_email" class="form-control" value="<?= e(get_setting('site_email', SITE_EMAIL)) ?>">
        <div class="form-help">Shown on the website's contact page.</div>
      </div>
      <div class="form-group">
        <label>Public Contact Phone</label>
        <input type="text" name="site_phone" class="form-control" value="<?= e(get_setting('site_phone', SITE_PHONE)) ?>">
      </div>
      <div class="form-group">
        <label>Currency Symbol</label>
        <input type="text" name="currency_symbol" class="form-control" value="<?= e(get_setting('currency_symbol', CURRENCY_SYMBOL)) ?>" maxlength="5">
      </div>
    </div>

    <div class="card">
      <h3 class="card-title">Shipping</h3>
      <div class="form-group">
        <label>Standard Shipping Charge (₹)</label>
        <input type="number" step="0.01" name="shipping_charge" class="form-control" value="<?= e(get_setting('shipping_charge', DEFAULT_SHIPPING_CHARGE)) ?>">
      </div>
      <div class="form-group">
        <label>Free Shipping Above (₹)</label>
        <input type="number" step="0.01" name="free_shipping_above" class="form-control" value="<?= e(get_setting('free_shipping_above', FREE_SHIPPING_ABOVE)) ?>">
        <div class="form-help">Cart subtotal above this amount qualifies for free shipping.</div>
      </div>
    </div>

    <div class="card">
      <h3 class="card-title">Payment: Cash on Delivery</h3>
      <label class="checkbox-row">
        <input type="checkbox" name="cod_enabled" value="1" <?= (int)get_setting('cod_enabled', 1) ? 'checked' : '' ?>>
        Enable Cash on Delivery
      </label>
    </div>

    <div class="card">
      <h3 class="card-title">Payment: Razorpay</h3>
      <label class="checkbox-row" style="margin-bottom: 14px;">
        <input type="checkbox" name="razorpay_enabled" value="1" <?= (int)get_setting('razorpay_enabled', 0) ? 'checked' : '' ?>>
        Enable Razorpay Online Payments
      </label>
      <div class="form-group">
        <label>Razorpay Key ID</label>
        <input type="text" name="razorpay_key_id" class="form-control" value="<?= e(get_setting('razorpay_key_id', '')) ?>" placeholder="rzp_test_... or rzp_live_...">
      </div>
      <div class="form-group">
        <label>Razorpay Key Secret</label>
        <input type="password" name="razorpay_key_secret" class="form-control" value="<?= e(get_setting('razorpay_key_secret', '')) ?>">
        <div class="form-help">
          Get from <a href="https://dashboard.razorpay.com/app/keys" target="_blank">Razorpay Dashboard</a>.
          Note: For maximum security, you can also set these as constants in <code>includes/config.php</code>; constants take precedence.
        </div>
      </div>
    </div>

    <div class="card" style="grid-column: 1 / -1;">
      <h3 class="card-title">Email Notifications &amp; SMTP</h3>

      <div class="form-row">
        <div class="form-group">
          <label>Order Notification Recipient</label>
          <input type="email" name="order_notification_email" class="form-control" value="<?= e(get_setting('order_notification_email', ORDER_EMAIL)) ?>">
          <div class="form-help">All new orders email a copy here.</div>
        </div>
        <div class="form-group">
          <label>From Name</label>
          <input type="text" name="smtp_from_name" class="form-control" value="<?= e(get_setting('smtp_from_name', FROM_NAME)) ?>">
        </div>
      </div>

      <div class="form-group">
        <label>From Email</label>
        <input type="email" name="smtp_from_email" class="form-control" value="<?= e(get_setting('smtp_from_email', FROM_EMAIL)) ?>">
        <div class="form-help">Outgoing mail will be sent from this address.</div>
      </div>

      <hr style="border:none;border-top:1px solid var(--border); margin:20px 0;">

      <p style="color: var(--muted); font-size: 0.88rem; margin-bottom: 14px;">
        <strong>SMTP Configuration</strong> &mdash; Leave SMTP Host blank to use PHP <code>mail()</code> instead.
        Hostinger users: typical settings are <code>smtp.hostinger.com</code> on port <code>465</code> (ssl) or <code>587</code> (tls).
      </p>

      <div class="form-row">
        <div class="form-group">
          <label>SMTP Host</label>
          <input type="text" name="smtp_host" class="form-control" value="<?= e(get_setting('smtp_host', SMTP_HOST)) ?>" placeholder="smtp.hostinger.com">
        </div>
        <div class="form-group">
          <label>SMTP Port</label>
          <input type="number" name="smtp_port" class="form-control" value="<?= e(get_setting('smtp_port', SMTP_PORT)) ?>" placeholder="587">
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label>SMTP Username</label>
          <input type="text" name="smtp_user" class="form-control" value="<?= e(get_setting('smtp_user', SMTP_USER)) ?>" placeholder="orders@payodharafoods.com">
        </div>
        <div class="form-group">
          <label>SMTP Password</label>
          <input type="password" name="smtp_pass" class="form-control" value="<?= e(get_setting('smtp_pass', SMTP_PASS)) ?>">
        </div>
      </div>
      <div class="form-group" style="max-width: 220px;">
        <label>Encryption</label>
        <select name="smtp_encryption" class="form-control">
          <?php $enc = get_setting('smtp_encryption', SMTP_ENCRYPTION); ?>
          <option value="tls" <?= $enc==='tls' ? 'selected':'' ?>>TLS (port 587)</option>
          <option value="ssl" <?= $enc==='ssl' ? 'selected':'' ?>>SSL (port 465)</option>
          <option value=""    <?= $enc===''    ? 'selected':'' ?>>None</option>
        </select>
      </div>
    </div>

  </div>

  <div style="margin-top: 20px; display: flex; gap: 12px; flex-wrap: wrap;">
    <button type="submit" class="btn btn-primary">Save Settings</button>
  </div>
</form>

<div class="card" style="margin-top: 20px;">
  <h3 class="card-title">Test SMTP / Email</h3>
  <form method="post" style="display: flex; gap: 10px; flex-wrap: wrap; align-items: flex-end;">
    <input type="hidden" name="action" value="test_email">
    <?= csrf_field() ?>
    <div class="form-group" style="flex: 1; min-width: 240px; margin: 0;">
      <label>Send test email to</label>
      <input type="email" name="test_to" class="form-control" value="<?= e(get_setting('order_notification_email', ORDER_EMAIL)) ?>" required>
    </div>
    <button type="submit" class="btn btn-outline">Send Test Email</button>
  </form>
  <p class="form-help" style="margin-top: 10px;">Saves settings first, then sends a test. Check spam folder if it doesn't arrive.</p>
</div>

<?php require_once __DIR__ . '/_footer.php'; ?>

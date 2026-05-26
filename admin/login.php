<?php
require_once __DIR__ . '/../includes/functions.php';

if (admin_logged_in()) redirect('/admin/');

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        $error = 'Security check failed. Refresh and try again.';
    } else {
        $username = input('username');
        $password = input('password');

        $user = db_fetch("SELECT * FROM admin_users WHERE (username = ? OR email = ?) AND is_active = 1",
            [$username, $username]);

        if ($user && password_verify($password, $user['password_hash'])) {
            $_SESSION['admin_id'] = $user['id'];
            session_regenerate_id(true);
            db_query("UPDATE admin_users SET last_login_at = NOW() WHERE id = ?", [$user['id']]);
            redirect('/admin/');
        } else {
            $error = 'Invalid username or password.';
        }
    }
}

$page_title = 'Admin Login';
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($page_title) ?></title>
<link rel="stylesheet" href="/admin/admin.css">
</head>
<body>

<div class="login-shell">
  <div class="login-card">
<div class="logo-row">
    <img src="/assets/img/logo.png" alt="Payodhara" style="max-width: 180px; margin: 0 auto 8px;">
    <br><small>Admin Panel</small>
</div>

    <h2>Sign in to continue</h2>
    <p class="sub">Use your administrator credentials</p>

    <?php if ($error): ?>
    <div class="admin-flash admin-flash-error"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="post" autocomplete="on">
      <?= csrf_field() ?>
      <div class="form-group">
        <label>Username or Email</label>
        <input type="text" class="form-control" name="username" required autofocus autocomplete="username">
      </div>
      <div class="form-group">
        <label>Password</label>
        <input type="password" class="form-control" name="password" required autocomplete="current-password">
      </div>
      <button type="submit" class="btn btn-primary" style="width: 100%; justify-content: center; padding: 11px;">
        Sign In
      </button>
    </form>

    <p style="text-align: center; font-size: 0.78rem; color: var(--muted); margin-top: 20px;">
      Default: <code>admin</code> / <code>admin123</code> (change immediately)
    </p>
  </div>
</div>

</body>
</html>

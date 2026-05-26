<?php
$page_title = 'Admin Users';
$current_admin_page = 'users';
require_once __DIR__ . '/_header.php';

$admin = current_admin();
$is_super = $admin['role'] === 'superadmin';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = input('action');

    if (!$is_super) { flash('error', 'Only superadmins can manage users.'); redirect('/admin/users.php'); }

    if ($action === 'create') {
        $username = input('username');
        $email = input('email');
        $full_name = input('full_name');
        $role = in_array(input('role'), ['superadmin','manager']) ? input('role') : 'manager';
        $password = input('password');

        if (!$username || !$email || !$password) {
            flash('error', 'Username, email, password required.');
            redirect('/admin/users.php');
        }
        if (strlen($password) < 8) {
            flash('error', 'Password must be at least 8 characters.');
            redirect('/admin/users.php');
        }
        try {
            db_insert("INSERT INTO admin_users (username, email, password_hash, full_name, role) VALUES (?,?,?,?,?)",
                [$username, $email, password_hash($password, PASSWORD_BCRYPT), $full_name, $role]);
            flash('success', 'Admin user created.');
        } catch (Exception $e) {
            flash('error', 'Username or email already exists.');
        }
    }

    if ($action === 'change_password') {
        $uid = input_int('id');
        $new_password = input('password');
        if (strlen($new_password) < 8) {
            flash('error', 'Password must be at least 8 characters.');
            redirect('/admin/users.php');
        }
        db_query("UPDATE admin_users SET password_hash = ? WHERE id = ?",
            [password_hash($new_password, PASSWORD_BCRYPT), $uid]);
        flash('success', 'Password changed.');
    }

    if ($action === 'toggle_active') {
        $uid = input_int('id');
        if ($uid === (int)$admin['id']) {
            flash('error', 'Cannot deactivate yourself.');
        } else {
            db_query("UPDATE admin_users SET is_active = 1 - is_active WHERE id = ?", [$uid]);
            flash('success', 'User status updated.');
        }
    }

    if ($action === 'delete') {
        $uid = input_int('id');
        if ($uid === (int)$admin['id']) {
            flash('error', 'Cannot delete yourself.');
        } else {
            db_query("DELETE FROM admin_users WHERE id = ?", [$uid]);
            flash('success', 'User deleted.');
        }
    }

    redirect('/admin/users.php');
}

$users = db_fetch_all("SELECT * FROM admin_users ORDER BY id");
?>

<div class="page-header">
  <div>
    <div class="crumb"><a href="/admin/">Dashboard</a> / Admin Users</div>
    <h1>Admin Users</h1>
  </div>
</div>

<?php if (!$is_super): ?>
<div class="admin-flash admin-flash-info">
  You can change your own password below. Only superadmins can manage other users.
</div>
<?php endif; ?>

<div style="display: grid; grid-template-columns: 1fr <?= $is_super ? '1fr' : '0' ?>; gap: 20px;">

  <div class="table-wrap">
    <div class="table-head"><h3>All Admin Users (<?= count($users) ?>)</h3></div>
    <table class="data-table">
      <thead>
        <tr><th>User</th><th>Role</th><th>Last Login</th><th>Status</th><th></th></tr>
      </thead>
      <tbody>
        <?php foreach ($users as $u): ?>
        <tr>
          <td>
            <strong><?= e($u['username']) ?></strong>
            <?php if ($u['id'] == $admin['id']): ?><span class="badge badge-info" style="margin-left: 4px;">You</span><?php endif; ?>
            <br><small style="color: var(--muted);"><?= e($u['email']) ?></small>
            <?php if ($u['full_name']): ?><br><small><?= e($u['full_name']) ?></small><?php endif; ?>
          </td>
          <td><span class="badge <?= $u['role'] === 'superadmin' ? 'badge-success' : 'badge-info' ?>"><?= e($u['role']) ?></span></td>
          <td><?= $u['last_login_at'] ? date('d M Y, H:i', strtotime($u['last_login_at'])) : '—' ?></td>
          <td><?= $u['is_active'] ? '<span class="badge badge-success">Active</span>' : '<span class="badge badge-muted">Inactive</span>' ?></td>
          <td class="actions">
            <?php if ($is_super || $u['id'] == $admin['id']): ?>
              <button onclick="showChangePassword(<?= $u['id'] ?>, '<?= e($u['username']) ?>')">Password</button>
            <?php endif; ?>
            <?php if ($is_super && $u['id'] != $admin['id']): ?>
              <form method="post" style="display:inline;">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="toggle_active">
                <input type="hidden" name="id" value="<?= $u['id'] ?>">
                <button type="submit"><?= $u['is_active'] ? 'Deactivate' : 'Activate' ?></button>
              </form>
              <form method="post" style="display:inline;">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= $u['id'] ?>">
                <button type="submit" class="danger" data-confirm="Delete this admin user permanently?">Delete</button>
              </form>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <?php if ($is_super): ?>
  <div class="card">
    <h3 class="card-title">Create New Admin User</h3>
    <form method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="create">
      <div class="form-row">
        <div class="form-group">
          <label>Username <span class="required">*</span></label>
          <input type="text" name="username" class="form-control" required>
        </div>
        <div class="form-group">
          <label>Email <span class="required">*</span></label>
          <input type="email" name="email" class="form-control" required>
        </div>
      </div>
      <div class="form-group">
        <label>Full Name</label>
        <input type="text" name="full_name" class="form-control">
      </div>
      <div class="form-row">
        <div class="form-group">
          <label>Role</label>
          <select name="role" class="form-control">
            <option value="manager">Manager</option>
            <option value="superadmin">Superadmin</option>
          </select>
        </div>
        <div class="form-group">
          <label>Password (min 8) <span class="required">*</span></label>
          <input type="password" name="password" class="form-control" required minlength="8">
        </div>
      </div>
      <button type="submit" class="btn btn-primary">Create User</button>
    </form>
  </div>
  <?php endif; ?>
</div>

<!-- Change password modal -->
<div id="pwModal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:100; align-items:center; justify-content:center; padding:20px;">
  <div class="card" style="max-width: 400px; width: 100%; margin: 0;">
    <h3 class="card-title">Change Password: <span id="pwUser"></span></h3>
    <form method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="change_password">
      <input type="hidden" name="id" id="pwUserId">
      <div class="form-group">
        <label>New Password (min 8) <span class="required">*</span></label>
        <input type="password" name="password" class="form-control" required minlength="8" autofocus>
      </div>
      <div style="display: flex; gap: 8px;">
        <button type="submit" class="btn btn-primary">Change Password</button>
        <button type="button" class="btn btn-outline" onclick="document.getElementById('pwModal').style.display='none'">Cancel</button>
      </div>
    </form>
  </div>
</div>

<script>
function showChangePassword(id, username) {
  document.getElementById('pwUserId').value = id;
  document.getElementById('pwUser').textContent = username;
  document.getElementById('pwModal').style.display = 'flex';
}
</script>

<?php require_once __DIR__ . '/_footer.php'; ?>

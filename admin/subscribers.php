<?php
$page_title = 'Subscribers';
$current_admin_page = 'subscribers';
require_once __DIR__ . '/_header.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    if (input('action') === 'delete') {
        db_query("DELETE FROM newsletter_subscribers WHERE id = ?", [input_int('id')]);
        flash('success', 'Subscriber removed.');
    }
    redirect('/admin/subscribers.php');
}

// CSV export
if (input('export') === 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="subscribers-' . date('Y-m-d') . '.csv"');
    $rows = db_fetch_all("SELECT email, is_active, created_at FROM newsletter_subscribers ORDER BY created_at DESC");
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Email', 'Active', 'Subscribed At']);
    foreach ($rows as $r) fputcsv($out, [$r['email'], $r['is_active'] ? 'Yes' : 'No', $r['created_at']]);
    fclose($out);
    exit;
}

$subs = db_fetch_all("SELECT * FROM newsletter_subscribers ORDER BY created_at DESC");
?>

<div class="page-header">
  <div>
    <div class="crumb"><a href="/admin/">Dashboard</a> / Subscribers</div>
    <h1>Newsletter Subscribers</h1>
  </div>
  <div>
    <a href="?export=csv" class="btn btn-outline">Export CSV</a>
  </div>
</div>

<div class="table-wrap">
  <div class="table-head"><h3>All Subscribers (<?= count($subs) ?>)</h3></div>
  <?php if (empty($subs)): ?>
    <div class="empty-row">No subscribers yet.</div>
  <?php else: ?>
  <table class="data-table">
    <thead>
      <tr><th>Email</th><th>Status</th><th>Subscribed</th><th></th></tr>
    </thead>
    <tbody>
      <?php foreach ($subs as $s): ?>
      <tr>
        <td><a href="mailto:<?= e($s['email']) ?>"><?= e($s['email']) ?></a></td>
        <td><?= $s['is_active'] ? '<span class="badge badge-success">Active</span>' : '<span class="badge badge-muted">Inactive</span>' ?></td>
        <td><?= date('d M Y', strtotime($s['created_at'])) ?></td>
        <td class="actions">
          <form method="post" style="display:inline;">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" value="<?= $s['id'] ?>">
            <button type="submit" class="danger" data-confirm="Remove this subscriber?">Remove</button>
          </form>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/_footer.php'; ?>

<?php
$page_title = 'Messages';
$current_admin_page = 'messages';
require_once __DIR__ . '/_header.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = input('action');
    $mid = input_int('id');

    if ($action === 'mark_read') {
        db_query("UPDATE contact_messages SET is_read = 1 WHERE id = ?", [$mid]);
        flash('success', 'Marked as read.');
    } elseif ($action === 'mark_unread') {
        db_query("UPDATE contact_messages SET is_read = 0 WHERE id = ?", [$mid]);
        flash('success', 'Marked as unread.');
    } elseif ($action === 'delete') {
        db_query("DELETE FROM contact_messages WHERE id = ?", [$mid]);
        flash('success', 'Message deleted.');
    }
    redirect('/admin/messages.php');
}

$filter = input('filter', 'all');
$where = $filter === 'unread' ? 'WHERE is_read = 0' : '';

$messages = db_fetch_all("SELECT * FROM contact_messages $where ORDER BY created_at DESC LIMIT 100");

$view_id = input_int('view', 0);
$viewing = $view_id ? db_fetch("SELECT * FROM contact_messages WHERE id = ?", [$view_id]) : null;
if ($viewing && !$viewing['is_read']) {
    db_query("UPDATE contact_messages SET is_read = 1 WHERE id = ?", [$view_id]);
    $viewing['is_read'] = 1;
}
?>

<div class="page-header">
  <div>
    <div class="crumb"><a href="/admin/">Dashboard</a> / Messages</div>
    <h1>Contact Messages</h1>
  </div>
  <div>
    <a href="?filter=all" class="btn <?= $filter==='all'?'btn-primary':'btn-outline' ?> btn-sm">All</a>
    <a href="?filter=unread" class="btn <?= $filter==='unread'?'btn-primary':'btn-outline' ?> btn-sm">Unread</a>
  </div>
</div>

<div style="display: grid; grid-template-columns: 1fr <?= $viewing ? '1.4fr' : '0' ?>; gap: 20px;">

  <div class="table-wrap">
    <div class="table-head"><h3><?= count($messages) ?> Messages</h3></div>
    <?php if (empty($messages)): ?>
      <div class="empty-row">No messages.</div>
    <?php else: ?>
    <table class="data-table">
      <tbody>
        <?php foreach ($messages as $m): ?>
        <tr style="<?= !$m['is_read'] ? 'background: #fffaeb;' : '' ?>">
          <td style="vertical-align: top; padding: 14px 20px;">
            <a href="?view=<?= $m['id'] ?><?= $filter ? '&filter=' . e($filter) : '' ?>" style="display: block;">
              <strong style="color: var(--primary-dark);"><?= e($m['name']) ?></strong>
              <?php if (!$m['is_read']): ?><span class="badge badge-warning" style="margin-left:6px;">New</span><?php endif; ?>
              <br>
              <span style="color: var(--ink-soft); font-size: 0.86rem;"><?= e($m['subject']) ?></span>
              <br>
              <small style="color: var(--muted);"><?= date('d M Y, H:i', strtotime($m['created_at'])) ?></small>
            </a>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
  </div>

  <?php if ($viewing): ?>
  <div class="card">
    <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 16px;">
      <div>
        <h3 style="font-family: 'Fraunces', serif; color: var(--primary-dark); margin-bottom: 4px;"><?= e($viewing['subject']) ?></h3>
        <div style="color: var(--muted); font-size: 0.86rem;">
          From <strong style="color: var(--ink);"><?= e($viewing['name']) ?></strong>
          (<a href="mailto:<?= e($viewing['email']) ?>"><?= e($viewing['email']) ?></a>)
          <?php if ($viewing['phone']): ?> &middot; <?= e($viewing['phone']) ?><?php endif; ?>
          <br>
          <?= date('d M Y, H:i', strtotime($viewing['created_at'])) ?>
        </div>
      </div>
      <a href="/admin/messages.php" class="btn btn-outline btn-sm">Close</a>
    </div>

    <div class="info-block" style="margin-bottom: 20px;">
      <?= nl2br(e($viewing['message'])) ?>
    </div>

    <div style="display: flex; gap: 8px;">
      <a href="mailto:<?= e($viewing['email']) ?>?subject=Re: <?= e($viewing['subject']) ?>" class="btn btn-primary">Reply via Email</a>

      <form method="post" style="display:inline;">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= $viewing['id'] ?>">
        <?php if ($viewing['is_read']): ?>
        <input type="hidden" name="action" value="mark_unread">
        <button class="btn btn-outline">Mark Unread</button>
        <?php else: ?>
        <input type="hidden" name="action" value="mark_read">
        <button class="btn btn-outline">Mark Read</button>
        <?php endif; ?>
      </form>

      <form method="post" style="display:inline;">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="delete">
        <input type="hidden" name="id" value="<?= $viewing['id'] ?>">
        <button class="btn btn-danger" data-confirm="Delete this message?">Delete</button>
      </form>
    </div>
  </div>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/_footer.php'; ?>

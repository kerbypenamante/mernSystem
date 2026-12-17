<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_role(['admin', 'staff', 'customer']);
$pdo = db();
$uid = (int)$_SESSION['user_id'];

if (is_post()) {
  csrf_verify();
  $action = input('action');
  if ($action === 'read_all') {
    $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0')->execute([$uid]);
    flash('success', 'All notifications marked as read.');
    redirect(url('notifications.php'));
  }
  if ($action === 'open') {
    $id = (int)input('notification_id');
    $st = $pdo->prepare('SELECT link FROM notifications WHERE id = ? AND user_id = ?');
    $st->execute([$id, $uid]);
    $link = $st->fetchColumn();
    if ($link === false) {
      flash('error', 'Notification not found.');
      redirect(url('notifications.php'));
    }
    $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?')->execute([$id, $uid]);
    if (!is_string($link) || !preg_match('~^(profile\.php|(admin|staff|customer)/[A-Za-z0-9_./-]+)(?:\?[A-Za-z0-9_=&%-]*)?$~D', $link)) {
      $link = 'notifications.php';
    }
    redirect(url($link));
  }
  flash('error', 'Invalid notification action.');
  redirect(url('notifications.php'));
}

$st = $pdo->prepare('SELECT id, title, message, link, is_read, created_at FROM notifications WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT 100');
$st->execute([$uid]);
$notifications = $st->fetchAll();
$unreadNotifications = notification_count($uid);
$pageTitle = 'Notifications';
require __DIR__ . '/includes/header.php';
?>
<div class="card">
  <div class="card-header d-flex align-items-center justify-content-between">
    <span><i class="bi bi-bell me-2 text-primary"></i>Your notifications</span>
    <?php if ($unreadNotifications > 0): ?>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="read_all"><button class="btn btn-sm btn-outline-primary">Mark all as read</button></form>
    <?php endif; ?>
  </div>
  <div class="list-group list-group-flush">
    <?php foreach ($notifications as $notification): ?>
      <form method="post" class="list-group-item p-0">
        <?= csrf_field() ?><input type="hidden" name="action" value="open"><input type="hidden" name="notification_id" value="<?= (int)$notification['id'] ?>">
        <button class="notification-list-item<?= !$notification['is_read'] ? ' unread' : '' ?>">
          <span class="notification-list-icon"><i class="bi bi-<?= !$notification['is_read'] ? 'bell-fill' : 'bell' ?>"></i></span>
          <span class="notification-list-copy">
            <strong><?= e($notification['title']) ?></strong>
            <span><?= e($notification['message']) ?></span>
            <small><?= e(date('M j, Y g:i a', strtotime($notification['created_at']))) ?></small>
          </span>
          <?php if (!$notification['is_read']): ?><span class="notification-dot" aria-label="Unread"></span><?php endif; ?>
        </button>
      </form>
    <?php endforeach; ?>
    <?php if (!$notifications): ?><div class="text-center text-muted p-5"><i class="bi bi-bell-slash fs-3 d-block mb-2"></i>No notifications yet.</div><?php endif; ?>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>

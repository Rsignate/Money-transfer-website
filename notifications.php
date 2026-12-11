<?php
require __DIR__ . '/includes/bootstrap.php';
$user = require_login();

if (is_post()) {
    csrf_verify();
    $st = db()->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ?');
    $st->execute([$user['id']]);
    flash('success', 'All notifications marked as read.');
    redirect('notifications.php');
}

$st = db()->prepare('SELECT id, title, message, is_read, created_at FROM notifications WHERE user_id = ? ORDER BY id DESC LIMIT 100');
$st->execute([$user['id']]);
$items = $st->fetchAll();

$pageTitle = 'Notifications';
require __DIR__ . '/includes/header.php';
?>
<h1>Notifications</h1>
<div class="card">
<?php if (!$items): ?>
  <p class="muted">No notifications yet.</p>
<?php else: ?>
  <form method="post"><?= csrf_field() ?><button type="submit" class="btn secondary">Mark all as read</button></form>
  <ul class="notifs">
  <?php foreach ($items as $n): ?>
    <li class="<?= $n['is_read'] ? '' : 'unread' ?>">
      <strong><?= e($n['title']) ?></strong>
      <?php if (!$n['is_read']): ?><span class="badge">New</span><?php endif; ?>
      <div><?= e($n['message']) ?></div>
      <div class="muted"><?= e($n['created_at']) ?></div>
    </li>
  <?php endforeach; ?>
  </ul>
<?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>

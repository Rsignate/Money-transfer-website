<?php $navUser = current_user(); ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle ?? 'Money Transfer') ?> | Money Transfer</title>
<link rel="stylesheet" href="assets/style.css">
<script src="assets/app.js" defer></script>
</head>
<body>
<header class="topbar">
  <a class="brand" href="index.php">Money<span>Transfer</span></a>
  <?php if ($navUser): $unread = unread_count((int)$navUser['id']); ?>
  <nav>
    <a href="dashboard.php">Dashboard</a>
    <a href="recipients.php">Recipients</a>
    <a href="history.php">History</a>
    <a href="notifications.php">Notifications<?php if ($unread > 0): ?> <span class="badge"><?= (int)$unread ?></span><?php endif; ?></a>
    <a href="support.php">FAQ &amp; Support</a>
    <form method="post" action="logout.php" class="inline"><?= csrf_field() ?><button type="submit" class="linklike">Logout (<?= e($navUser['username']) ?>)</button></form>
  </nav>
  <?php endif; ?>
</header>
<main class="container">
<?php foreach (take_flashes() as $f): ?>
  <div class="flash <?= e($f['type']) ?>"><?= e($f['msg']) ?></div>
<?php endforeach; ?>

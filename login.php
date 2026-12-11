<?php
require __DIR__ . '/includes/bootstrap.php';
if (current_user()) {
    redirect('dashboard.php');
}

$error = '';
if (is_post()) {
    csrf_verify();
    $now = time();
    if (($_SESSION['lock_until'] ?? 0) > $now) {
        $error = 'Too many attempts. Please wait a minute and try again.';
    } else {
        $identifier = post_str('identifier');
        $password   = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';

        $st = db()->prepare('SELECT id, password_hash FROM users WHERE lower(username) = lower(?) OR email = ?');
        $st->execute([$identifier, strtolower($identifier)]);
        $row = $st->fetch();

        if ($row && password_verify($password, $row['password_hash'])) {
            unset($_SESSION['fails'], $_SESSION['lock_until']);
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int)$row['id'];
            redirect('dashboard.php');
        }

        $_SESSION['fails'] = ($_SESSION['fails'] ?? 0) + 1;
        if ($_SESSION['fails'] >= 5) {
            $_SESSION['lock_until'] = $now + 60;
            $_SESSION['fails'] = 0;
        }
        $error = 'Invalid username/email or password.';
    }
}

$pageTitle = 'Sign in';
require __DIR__ . '/includes/header.php';
?>
<div class="card narrow">
  <h1>Sign in</h1>
  <?php if (isset($_GET['signed_out'])): ?><div class="flash success">You have been signed out.</div><?php endif; ?>
  <?php if ($error !== ''): ?><div class="flash error"><?= e($error) ?></div><?php endif; ?>
  <form method="post">
    <?= csrf_field() ?>
    <label for="identifier">Username or email</label>
    <input type="text" id="identifier" name="identifier" required>
    <label for="password">Password</label>
    <input type="password" id="password" name="password" required>
    <button type="submit" class="btn">Sign in</button>
  </form>
  <p class="muted">New here? <a href="register.php">Create an account</a></p>
  <img src="assets/money_transfer.avif" alt="Money being transferred" class="hero">
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>

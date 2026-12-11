<?php
require __DIR__ . '/includes/bootstrap.php';
if (current_user()) {
    redirect('dashboard.php');
}

$errors = [];
$old = ['username' => '', 'email' => ''];

if (is_post()) {
    csrf_verify();
    $username = post_str('username');
    $email    = strtolower(post_str('email'));
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $confirm  = is_string($_POST['confirm'] ?? null) ? $_POST['confirm'] : '';
    $old = ['username' => $username, 'email' => $email];

    if (!preg_match('/^[A-Za-z0-9_]{3,30}$/', $username)) {
        $errors[] = 'Username must be 3-30 characters: letters, numbers and underscores only.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 255) {
        $errors[] = 'Enter a valid email address.';
    }
    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters.';
    }
    if ($password !== $confirm) {
        $errors[] = 'The two passwords do not match.';
    }

    if (!$errors) {
        $st = db()->prepare('SELECT 1 FROM users WHERE lower(username) = lower(?) OR email = ?');
        $st->execute([$username, $email]);
        if ($st->fetch()) {
            $errors[] = 'That username or email is already registered.';
        }
    }

    if (!$errors) {
        try {
            $st = db()->prepare('INSERT INTO users (username, email, password_hash, balance_cents) VALUES (?, ?, ?, ?)');
            $st->execute([
                $username,
                $email,
                password_hash($password, PASSWORD_DEFAULT),
                config()['starting_balance_cents'],
            ]);
            $id = (int)db()->lastInsertId();
            notify($id, 'Welcome!', 'Your account is ready. You start with demo funds so you can try sending money.');
            session_regenerate_id(true);
            $_SESSION['user_id'] = $id;
            flash('success', 'Account created. Welcome, ' . $username . '!');
            redirect('dashboard.php');
        } catch (PDOException $ex) {
            error_log('Registration failed: ' . $ex->getMessage());
            $errors[] = 'That username or email is already registered.';
        }
    }
}

$pageTitle = 'Create account';
require __DIR__ . '/includes/header.php';
?>
<div class="card narrow">
  <h1>Create your account</h1>
  <?php foreach ($errors as $err): ?><div class="flash error"><?= e($err) ?></div><?php endforeach; ?>
  <form method="post" autocomplete="off">
    <?= csrf_field() ?>
    <label for="username">Username</label>
    <input type="text" id="username" name="username" value="<?= e($old['username']) ?>" required maxlength="30">
    <label for="email">Email</label>
    <input type="email" id="email" name="email" value="<?= e($old['email']) ?>" required maxlength="255">
    <label for="password">Password (at least 8 characters)</label>
    <input type="password" id="password" name="password" required minlength="8">
    <label for="confirm">Confirm password</label>
    <input type="password" id="confirm" name="confirm" required minlength="8">
    <button type="submit" class="btn">Sign up</button>
  </form>
  <p class="muted">Already registered? <a href="login.php">Sign in</a></p>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>

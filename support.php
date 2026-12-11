<?php
require __DIR__ . '/includes/bootstrap.php';
$user = require_login();
$errors = [];
$old = ['name' => $user['username'], 'email' => $user['email'], 'message' => ''];

if (is_post()) {
    csrf_verify();
    $name    = post_str('name');
    $email   = post_str('email');
    $message = post_str('message');
    $old = ['name' => $name, 'email' => $email, 'message' => $message];

    if ($name === '' || strlen($name) > 100) {
        $errors[] = 'Enter your name (up to 100 characters).';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 255) {
        $errors[] = 'Enter a valid email address.';
    }
    if ($message === '' || strlen($message) > 2000) {
        $errors[] = 'Enter a message (up to 2000 characters).';
    }
    if (!$errors) {
        $st = db()->prepare('INSERT INTO support_messages (user_id, name, email, message) VALUES (?, ?, ?, ?)');
        $st->execute([$user['id'], $name, $email, $message]);
        flash('success', 'Thank you for your message. We will get back to you soon.');
        redirect('support.php');
    }
}

$pageTitle = 'FAQ and Support';
require __DIR__ . '/includes/header.php';
?>
<h1>Frequently asked questions</h1>
<div class="card">
  <details>
    <summary>How does this application work?</summary>
    <p>You create an account, save recipients (other registered users), and send demo funds to them. Every transfer is reviewed and confirmed before it is sent. The app is built with PHP and a SQL database (SQLite or MySQL).</p>
  </details>
  <details>
    <summary>Is this application secure?</summary>
    <p>It uses several protections: passwords are hashed, forms are protected against CSRF, all database queries use prepared statements, output is escaped, recipient mobile numbers are encrypted at rest, and each transfer is atomic. It is a portfolio project that uses demo funds only, so do not enter real financial information. A real deployment would also need HTTPS, email verification and an audit by a security professional.</p>
  </details>
  <details>
    <summary>How do we make sure money is sent to the right place?</summary>
    <p>Before anything is sent you see a confirmation screen showing the recipient, amount, fee and total, and you must confirm it. The recipient also receives a notification, and both sides see the transfer in their history with a reference number.</p>
  </details>
  <details>
    <summary>What are the fees and exchange rates?</summary>
    <p>A small percentage fee (with a minimum) is added to each transfer. Exchange rates shown on the "They receive" line are fixed demo values, not live rates.</p>
  </details>
  <details>
    <summary>Is there a limit on transfers?</summary>
    <p>Yes. Each transfer has a maximum amount, and you cannot send more than your balance.</p>
  </details>
</div>

<h1>Support</h1>
<div class="card narrow">
  <?php foreach ($errors as $err): ?><div class="flash error"><?= e($err) ?></div><?php endforeach; ?>
  <form method="post">
    <?= csrf_field() ?>
    <label for="name">Name</label>
    <input type="text" id="name" name="name" value="<?= e($old['name']) ?>" required maxlength="100">
    <label for="email">Email</label>
    <input type="email" id="email" name="email" value="<?= e($old['email']) ?>" required maxlength="255">
    <label for="message">Message</label>
    <textarea id="message" name="message" rows="5" required maxlength="2000"><?= e($old['message']) ?></textarea>
    <button type="submit" class="btn">Send message</button>
  </form>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>

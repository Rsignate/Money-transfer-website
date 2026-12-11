<?php
require __DIR__ . '/includes/bootstrap.php';
$user = require_login();
$countries = countries();
$errors = [];
$old = ['username' => '', 'full_name' => '', 'country' => '', 'mobile' => ''];

if (is_post()) {
    csrf_verify();
    $action = post_str('action');

    if ($action === 'delete') {
        $st = db()->prepare('DELETE FROM recipients WHERE id = ? AND owner_id = ?');
        $st->execute([(int)post_str('id'), $user['id']]);
        flash('success', 'Recipient removed.');
        redirect('recipients.php');
    }

    if ($action === 'add') {
        $username = post_str('username');
        $fullName = post_str('full_name');
        $country  = post_str('country');
        $mobile   = preg_replace('/[\s\-().]/', '', post_str('mobile'));
        $retype   = preg_replace('/[\s\-().]/', '', post_str('mobile2'));
        $old = ['username' => $username, 'full_name' => $fullName, 'country' => $country, 'mobile' => post_str('mobile')];

        $target = null;
        $st = db()->prepare('SELECT id, username FROM users WHERE lower(username) = lower(?)');
        $st->execute([$username]);
        $target = $st->fetch();

        if (!$target) {
            $errors[] = 'No registered user has that username. Ask the person to create an account first.';
        } elseif ((int)$target['id'] === (int)$user['id']) {
            $errors[] = 'You cannot add yourself as a recipient.';
        }
        $len = strlen($fullName);
        if ($len < 2 || $len > 100) {
            $errors[] = 'Enter the recipient\'s full name (2-100 characters).';
        }
        if (!isset($countries[$country])) {
            $errors[] = 'Choose a country from the list.';
        }
        if (!preg_match('/^\+?[0-9]{7,15}$/', (string)$mobile)) {
            $errors[] = 'Enter a valid mobile number (7-15 digits, optional leading +).';
        } elseif ($mobile !== $retype) {
            $errors[] = 'The mobile numbers do not match.';
        }

        if (!$errors) {
            try {
                $st = db()->prepare(
                    'INSERT INTO recipients (owner_id, recipient_user_id, full_name, country, mobile_enc)
                     VALUES (?, ?, ?, ?, ?)'
                );
                $st->execute([$user['id'], $target['id'], $fullName, $country, encrypt_value($mobile)]);
                flash('success', 'Recipient saved.');
                redirect('recipients.php');
            } catch (PDOException $ex) {
                $errors[] = 'You have already saved that user as a recipient.';
            }
        }
    }
}

$st = db()->prepare(
    'SELECT r.id, r.full_name, r.country, r.mobile_enc, u.username
       FROM recipients r JOIN users u ON u.id = r.recipient_user_id
      WHERE r.owner_id = ? ORDER BY r.full_name'
);
$st->execute([$user['id']]);
$recipients = $st->fetchAll();

$pageTitle = 'Recipients';
require __DIR__ . '/includes/header.php';
?>
<h1>Recipients</h1>
<div class="grid">
  <div class="card">
    <h2>Add a recipient</h2>
    <?php foreach ($errors as $err): ?><div class="flash error"><?= e($err) ?></div><?php endforeach; ?>
    <form method="post" autocomplete="off">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="add">
      <label for="username">Their username (must be a registered user)</label>
      <input type="text" id="username" name="username" value="<?= e($old['username']) ?>" required>
      <label for="full_name">Full name</label>
      <input type="text" id="full_name" name="full_name" value="<?= e($old['full_name']) ?>" required maxlength="100">
      <label for="country">Country</label>
      <select id="country" name="country" required>
        <option value="">Select a country</option>
        <?php foreach ($countries as $code => $c): ?>
          <option value="<?= e($code) ?>" <?= $old['country'] === $code ? 'selected' : '' ?>><?= e($c[0]) ?></option>
        <?php endforeach; ?>
      </select>
      <label for="mobile">Mobile number</label>
      <input type="text" id="mobile" name="mobile" value="<?= e($old['mobile']) ?>" required inputmode="tel" placeholder="+221771234567">
      <label for="mobile2">Retype mobile number</label>
      <input type="text" id="mobile2" name="mobile2" required inputmode="tel">
      <button type="submit" class="btn">Save recipient</button>
    </form>
    <p class="muted">Mobile numbers are encrypted before they are stored.</p>
  </div>

  <div class="card">
    <h2>Saved recipients</h2>
    <?php if (!$recipients): ?>
      <p class="muted">No recipients yet.</p>
    <?php else: ?>
    <table>
      <thead><tr><th>Name</th><th>Country</th><th>Mobile</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($recipients as $r): $c = $countries[$r['country']] ?? ['Unknown']; ?>
        <tr>
          <td><?= e($r['full_name']) ?><br><span class="muted">@<?= e($r['username']) ?></span></td>
          <td><?= e($c[0]) ?></td>
          <td><?= e(mask_mobile(decrypt_value($r['mobile_enc']))) ?></td>
          <td>
            <form method="post" class="inline">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
              <button type="submit" class="linklike danger">Remove</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>

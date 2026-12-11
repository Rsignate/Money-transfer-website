<?php
require __DIR__ . '/includes/bootstrap.php';
$user = require_login();
if (!is_post()) {
    redirect('dashboard.php');
}
csrf_verify();

$cfg       = config();
$countries = countries();
$action    = post_str('action');

function load_recipient(int $recipientId, int $ownerId): ?array {
    $st = db()->prepare(
        'SELECT r.id, r.full_name, r.country, r.recipient_user_id, u.username
           FROM recipients r JOIN users u ON u.id = r.recipient_user_id
          WHERE r.id = ? AND r.owner_id = ?'
    );
    $st->execute([$recipientId, $ownerId]);
    $row = $st->fetch();
    return $row ?: null;
}

if ($action === 'cancel') {
    unset($_SESSION['pending_transfer']);
    flash('success', 'Transfer cancelled. Nothing was sent.');
    redirect('dashboard.php');
}

/* ---------- Step 2: confirm and execute ---------- */
if ($action === 'confirm') {
    $p = $_SESSION['pending_transfer'] ?? null;
    unset($_SESSION['pending_transfer']); // a review can be confirmed only once

    if (!$p || !hash_equals((string)$p['token'], post_str('token')) || time() - (int)$p['created'] > 600) {
        flash('error', 'That transfer request expired. Please start again.');
        redirect('dashboard.php');
    }

    $rec = load_recipient((int)$p['recipient_id'], (int)$user['id']);
    if (!$rec || (int)$rec['recipient_user_id'] === (int)$user['id']) {
        flash('error', 'Recipient not found.');
        redirect('dashboard.php');
    }

    $amount = (int)$p['amount'];
    $fee    = (int)$p['fee'];
    $total  = $amount + $fee;
    $ref    = 'MT-' . strtoupper(bin2hex(random_bytes(4)));
    $pdo    = db();

    try {
        $pdo->beginTransaction();

        // Debit only if the balance is still sufficient (prevents overdrafts and double spending).
        $st = $pdo->prepare('UPDATE users SET balance_cents = balance_cents - ? WHERE id = ? AND balance_cents >= ?');
        $st->execute([$total, $user['id'], $total]);
        if ($st->rowCount() !== 1) {
            throw new RuntimeException('Insufficient balance. Nothing was sent.');
        }

        $st = $pdo->prepare('UPDATE users SET balance_cents = balance_cents + ? WHERE id = ?');
        $st->execute([$amount, $rec['recipient_user_id']]);
        if ($st->rowCount() !== 1) {
            throw new RuntimeException('Recipient account not found. Nothing was sent.');
        }

        $st = $pdo->prepare(
            'INSERT INTO transactions (reference, sender_id, receiver_id, amount_cents, fee_cents, country)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $st->execute([$ref, $user['id'], $rec['recipient_user_id'], $amount, $fee, $rec['country']]);

        notify((int)$user['id'], 'Transfer sent',
            sprintf('You sent %s to @%s (fee %s). Reference %s.', money($amount), $rec['username'], money($fee), $ref));
        notify((int)$rec['recipient_user_id'], 'You received money',
            sprintf('@%s sent you %s. Reference %s.', $user['username'], money($amount), $ref));

        $pdo->commit();
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($ex instanceof RuntimeException) {
            flash('error', $ex->getMessage());
        } else {
            error_log('Transfer failed: ' . $ex->getMessage());
            flash('error', 'Something went wrong and the transfer was cancelled. Nothing was sent.');
        }
        redirect('dashboard.php');
    }

    flash('success', 'Transfer complete. Reference ' . $ref . '.');
    redirect('history.php');
}

/* ---------- Step 1: validate and show the confirmation screen ---------- */
if ($action !== 'review') {
    redirect('dashboard.php');
}

$rid    = (int)post_str('recipient_id');
$amount = parse_amount_cents(post_str('amount'));
$rec    = load_recipient($rid, (int)$user['id']);
$error  = null;
$fee    = 0;

if (!$rec) {
    $error = 'Choose a valid recipient.';
} elseif ($amount === null || $amount < 100) {
    $error = 'Enter an amount of at least $1.00 (for example 25.00).';
} elseif ($amount > $cfg['max_transfer_cents']) {
    $error = 'The maximum per transfer is ' . money($cfg['max_transfer_cents']) . '.';
} else {
    $fee = calc_fee($amount);
    if ($amount + $fee > (int)$user['balance_cents']) {
        $error = 'Insufficient balance for this amount plus the fee.';
    }
}
if ($error !== null) {
    flash('error', $error);
    redirect('dashboard.php');
}

$token = bin2hex(random_bytes(16));
$_SESSION['pending_transfer'] = [
    'token'        => $token,
    'recipient_id' => $rid,
    'amount'       => $amount,
    'fee'          => $fee,
    'created'      => time(),
];

$c = $countries[$rec['country']] ?? ['Unknown', 'USD', 1.0];
$approx = number_format(($amount / 100) * $c[2], 2);

$pageTitle = 'Confirm transfer';
require __DIR__ . '/includes/header.php';
?>
<div class="card narrow">
  <h1>Confirm your transfer</h1>
  <p>Please check the details carefully. Transfers cannot be undone.</p>
  <dl class="preview">
    <dt>To</dt><dd><?= e($rec['full_name']) ?> (@<?= e($rec['username']) ?>)</dd>
    <dt>Country</dt><dd><?= e($c[0]) ?></dd>
    <dt>Amount</dt><dd><?= e(money($amount)) ?></dd>
    <dt>Fee</dt><dd><?= e(money($fee)) ?></dd>
    <dt>Total you pay</dt><dd><strong><?= e(money($amount + $fee)) ?></strong></dd>
    <dt>They receive (approx.)</dt><dd><?= e($approx) ?> <?= e($c[1]) ?> <span class="muted">(demo rate)</span></dd>
  </dl>
  <form method="post" action="send.php">
    <?= csrf_field() ?>
    <input type="hidden" name="token" value="<?= e($token) ?>">
    <button type="submit" name="action" value="confirm" class="btn">Confirm and send</button>
    <button type="submit" name="action" value="cancel" class="btn secondary">Cancel</button>
  </form>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>

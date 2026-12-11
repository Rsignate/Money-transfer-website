<?php
require __DIR__ . '/includes/bootstrap.php';
$user = require_login();
$countries = countries();
$cfg = config();

$st = db()->prepare(
    'SELECT r.id, r.full_name, r.country, u.username
       FROM recipients r JOIN users u ON u.id = r.recipient_user_id
      WHERE r.owner_id = ? ORDER BY r.full_name'
);
$st->execute([$user['id']]);
$recipients = $st->fetchAll();

$st = db()->prepare(
    'SELECT t.reference, t.amount_cents, t.fee_cents, t.created_at, t.sender_id,
            s.username AS sender_name, r.username AS receiver_name
       FROM transactions t
       JOIN users s ON s.id = t.sender_id
       JOIN users r ON r.id = t.receiver_id
      WHERE t.sender_id = ? OR t.receiver_id = ?
      ORDER BY t.id DESC LIMIT 5'
);
$st->execute([$user['id'], $user['id']]);
$recent = $st->fetchAll();

$pageTitle = 'Dashboard';
require __DIR__ . '/includes/header.php';
?>
<h1>Welcome, <?= e($user['username']) ?></h1>

<div class="grid">
  <div class="card">
    <h2>Your balance</h2>
    <p class="balance"><?= e(money($user['balance_cents'])) ?></p>
    <p class="muted">Demo funds. No real money is moved.</p>
  </div>

  <div class="card">
    <h2>Send money</h2>
    <?php if (!$recipients): ?>
      <p>You have no saved recipients yet. <a href="recipients.php">Add a recipient</a> to send money.</p>
    <?php else: ?>
    <form method="post" action="send.php" id="send-form"
          data-fee-pct="<?= e($cfg['fee_percent']) ?>" data-min-fee="<?= (int)$cfg['min_fee_cents'] ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="review">
      <label for="recipient_id">Recipient</label>
      <select id="recipient_id" name="recipient_id" required>
        <?php foreach ($recipients as $r):
            $c = $countries[$r['country']] ?? ['Unknown', 'USD', 1.0]; ?>
          <option value="<?= (int)$r['id'] ?>" data-rate="<?= e($c[2]) ?>" data-currency="<?= e($c[1]) ?>">
            <?= e($r['full_name']) ?> (@<?= e($r['username']) ?>, <?= e($c[0]) ?>)
          </option>
        <?php endforeach; ?>
      </select>
      <label for="amount">Amount to send (USD)</label>
      <input type="text" id="amount" name="amount" inputmode="decimal" placeholder="0.00" required>
      <dl class="preview">
        <dt>Fee</dt><dd id="fee-out">$0.00</dd>
        <dt>Total you pay</dt><dd id="total-out">$0.00</dd>
        <dt>They receive (approx.)</dt><dd id="recv-out">-</dd>
      </dl>
      <p class="muted">Exchange rates are fixed demo values, not live rates.</p>
      <button type="submit" class="btn">Review transfer</button>
    </form>
    <?php endif; ?>
  </div>
</div>

<div class="card">
  <h2>Recent activity</h2>
  <?php if (!$recent): ?>
    <p class="muted">No transfers yet.</p>
  <?php else: ?>
  <table>
    <thead><tr><th>Date</th><th>Details</th><th class="num">Amount</th></tr></thead>
    <tbody>
    <?php foreach ($recent as $t): $sent = ((int)$t['sender_id'] === (int)$user['id']); ?>
      <tr>
        <td><?= e($t['created_at']) ?></td>
        <td><?= $sent ? 'Sent to @' . e($t['receiver_name']) : 'Received from @' . e($t['sender_name']) ?> (<?= e($t['reference']) ?>)</td>
        <td class="num <?= $sent ? 'neg' : 'pos' ?>"><?= $sent ? '-' . e(money($t['amount_cents'] + $t['fee_cents'])) : '+' . e(money($t['amount_cents'])) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <p><a href="history.php">View full history</a></p>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>

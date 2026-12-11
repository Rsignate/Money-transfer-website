<?php
require __DIR__ . '/includes/bootstrap.php';
$user = require_login();
$countries = countries();

$st = db()->prepare(
    'SELECT t.reference, t.amount_cents, t.fee_cents, t.country, t.created_at, t.sender_id,
            s.username AS sender_name, r.username AS receiver_name
       FROM transactions t
       JOIN users s ON s.id = t.sender_id
       JOIN users r ON r.id = t.receiver_id
      WHERE t.sender_id = ? OR t.receiver_id = ?
      ORDER BY t.id DESC LIMIT 100'
);
$st->execute([$user['id'], $user['id']]);
$rows = $st->fetchAll();

$pageTitle = 'Transaction history';
require __DIR__ . '/includes/header.php';
?>
<h1>Transaction history</h1>
<div class="card">
<?php if (!$rows): ?>
  <p class="muted">No transactions yet.</p>
<?php else: ?>
  <table>
    <thead><tr><th>Date</th><th>Reference</th><th>Details</th><th>Country</th><th class="num">Fee</th><th class="num">Amount</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $t):
        $sent = ((int)$t['sender_id'] === (int)$user['id']);
        $c = $countries[$t['country']] ?? ['Unknown']; ?>
      <tr>
        <td><?= e($t['created_at']) ?></td>
        <td><?= e($t['reference']) ?></td>
        <td><?= $sent ? 'Sent to @' . e($t['receiver_name']) : 'Received from @' . e($t['sender_name']) ?></td>
        <td><?= e($c[0]) ?></td>
        <td class="num"><?= $sent ? e(money($t['fee_cents'])) : '-' ?></td>
        <td class="num <?= $sent ? 'neg' : 'pos' ?>"><?= $sent ? '-' . e(money($t['amount_cents'])) : '+' . e(money($t['amount_cents'])) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
<?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>

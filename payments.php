<?php
require_once __DIR__ . '/includes/functions.php';
require_customer();

$stmt = $pdo->prepare("SELECT p.*, o.status AS order_status
                       FROM payments p JOIN orders o ON p.order_id = o.order_id
                       WHERE o.customer_id = ?
                       ORDER BY p.payment_id DESC");
$stmt->execute([$_SESSION['customer_id']]);
$payments = $stmt->fetchAll();

$paidTotal = 0;
foreach ($payments as $p) {
    if ($p['payment_status'] === 'Paid') {
        $paidTotal += (float) $p['amount'];
    }
}

$pageTitle = 'My Payments';
include __DIR__ . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">My Payments</h1>
    <span class="text-muted">Total paid: <strong class="price"><?= money($paidTotal) ?></strong></span>
</div>

<?php if (!$payments): ?>
    <div class="alert alert-info">No payments yet. <a href="<?= url('index.php') ?>">Start shopping</a></div>
<?php else: ?>
    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr><th>Payment</th><th>Order</th><th>Method</th><th>Date</th><th>Amount</th><th>Status</th><th></th></tr>
                </thead>
                <tbody>
                <?php foreach ($payments as $p): ?>
                    <tr>
                        <td>#<?= (int) $p['payment_id'] ?></td>
                        <td><a href="<?= url('order_view.php?id=' . (int) $p['order_id']) ?>">#<?= (int) $p['order_id'] ?></a></td>
                        <td><?= e($p['payment_method']) ?></td>
                        <td><?= e($p['payment_date']) ?></td>
                        <td><?= money($p['amount']) ?></td>
                        <td><?= status_badge($p['payment_status']) ?></td>
                        <td>
                            <?php if ($p['order_status'] !== 'Cancelled' && in_array($p['payment_status'], ['Pending', 'Failed'], true)): ?>
                                <a class="btn btn-sm btn-brand" href="<?= url('pay.php?order_id=' . (int) $p['order_id']) ?>">Pay now</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>

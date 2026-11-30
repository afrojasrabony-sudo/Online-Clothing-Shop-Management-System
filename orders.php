<?php
require_once __DIR__ . '/includes/functions.php';
require_customer();

$stmt = $pdo->prepare("SELECT o.*, p.payment_method, p.payment_status
                       FROM orders o
                       LEFT JOIN payments p ON p.order_id = o.order_id
                       WHERE o.customer_id = ?
                       ORDER BY o.order_id DESC");
$stmt->execute([$_SESSION['customer_id']]);
$orders = $stmt->fetchAll();

$pageTitle = 'My Orders';
include __DIR__ . '/includes/header.php';
?>

<h1 class="h3 mb-3">My Orders</h1>

<?php if (!$orders): ?>
    <div class="alert alert-info">You have not placed any orders yet. <a href="<?= url('index.php') ?>">Start shopping</a></div>
<?php else: ?>
    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr><th>Order</th><th>Date</th><th>Total</th><th>Order status</th><th>Payment</th><th>Status</th><th></th></tr>
                </thead>
                <tbody>
                <?php foreach ($orders as $o): ?>
                    <tr>
                        <td>#<?= (int) $o['order_id'] ?></td>
                        <td><?= e($o['order_date']) ?></td>
                        <td><?= money($o['total_amount']) ?></td>
                        <td><?= status_badge($o['status']) ?></td>
                        <td><?= e($o['payment_method']) ?></td>
                        <td><?= status_badge($o['payment_status'] ?? 'Pending') ?></td>
                        <td class="text-nowrap">
                            <a class="btn btn-sm btn-outline-brand" href="<?= url('order_view.php?id=' . (int) $o['order_id']) ?>">Details</a>
                            <?php if ($o['status'] !== 'Cancelled' && in_array($o['payment_status'] ?? 'Pending', ['Pending', 'Failed'], true)): ?>
                                <a class="btn btn-sm btn-brand" href="<?= url('pay.php?order_id=' . (int) $o['order_id']) ?>">Pay now</a>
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

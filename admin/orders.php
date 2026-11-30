<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'status') {
    $msg = update_order_status($pdo, (int) ($_POST['order_id'] ?? 0), (string) ($_POST['status'] ?? ''));
    if ($msg === '') {
        flash('success', 'Order status updated.');
    } else {
        flash('danger', $msg);
    }
    $back = 'admin/orders.php';
    $f = (string) ($_POST['filter'] ?? '');
    if (in_array($f, ORDER_STATUSES, true)) {
        $back .= '?status=' . urlencode($f);
    }
    redirect($back);
}

$filter = (string) ($_GET['status'] ?? '');
$sql = "SELECT o.*, c.customer_name, p.payment_status
        FROM orders o
        JOIN customers c ON o.customer_id = c.customer_id
        LEFT JOIN payments p ON p.order_id = o.order_id";
$params = [];
if (in_array($filter, ORDER_STATUSES, true)) {
    $sql .= ' WHERE o.status = ?';
    $params[] = $filter;
} else {
    $filter = '';
}
$sql .= ' ORDER BY o.order_id DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll();

$adminPage = 'orders';
$pageTitle = 'Manage Orders';
include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <h1 class="h3 mb-0">Manage Orders</h1>
    <form method="get" class="d-flex gap-2">
        <select name="status" class="form-select form-select-sm">
            <option value="">All statuses</option>
            <?php foreach (ORDER_STATUSES as $s): ?>
                <option value="<?= e($s) ?>" <?= $filter === $s ? 'selected' : '' ?>><?= e($s) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="btn btn-sm btn-brand" type="submit">Filter</button>
    </form>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="table-light">
                <tr><th>Order</th><th>Customer</th><th>Date</th><th>Total</th><th>Payment</th><th style="min-width:230px">Order status</th><th></th></tr>
            </thead>
            <tbody>
            <?php if (!$orders): ?>
                <tr><td colspan="7" class="text-center text-muted">No orders found.</td></tr>
            <?php endif; ?>
            <?php foreach ($orders as $o): ?>
                <tr>
                    <td>#<?= (int) $o['order_id'] ?></td>
                    <td><?= e($o['customer_name']) ?></td>
                    <td><?= e($o['order_date']) ?></td>
                    <td><?= money($o['total_amount']) ?></td>
                    <td><?= status_badge($o['payment_status'] ?? 'Pending') ?></td>
                    <td>
                        <?php if ($o['status'] === 'Cancelled'): ?>
                            <?= status_badge('Cancelled') ?>
                        <?php else: ?>
                            <form method="post" class="d-flex gap-1">
                                <input type="hidden" name="action" value="status">
                                <input type="hidden" name="order_id" value="<?= (int) $o['order_id'] ?>">
                                <input type="hidden" name="filter" value="<?= e($filter) ?>">
                                <select name="status" class="form-select form-select-sm">
                                    <?php foreach (ORDER_STATUSES as $s): ?>
                                        <option value="<?= e($s) ?>" <?= $o['status'] === $s ? 'selected' : '' ?>><?= e($s) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button class="btn btn-sm btn-outline-brand" type="submit">Save</button>
                            </form>
                        <?php endif; ?>
                    </td>
                    <td><a class="btn btn-sm btn-outline-secondary" href="<?= url('order_view.php?id=' . (int) $o['order_id']) ?>">Details</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<p class="small text-muted mt-2">Cancelling an order automatically puts its items back into stock.</p>

<?php include __DIR__ . '/../includes/footer.php'; ?>

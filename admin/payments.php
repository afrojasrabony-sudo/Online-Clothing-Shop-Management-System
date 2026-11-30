<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'status') {
    $id     = (int) ($_POST['payment_id'] ?? 0);
    $status = (string) ($_POST['payment_status'] ?? '');
    if (!in_array($status, PAYMENT_STATUSES, true)) {
        flash('danger', 'Invalid payment status.');
    } else {
        if ($status === 'Paid') {
            $pdo->prepare('UPDATE payments SET payment_status = ?, payment_date = CURDATE() WHERE payment_id = ?')->execute([$status, $id]);
        } else {
            $pdo->prepare('UPDATE payments SET payment_status = ? WHERE payment_id = ?')->execute([$status, $id]);
        }
        flash('success', 'Payment status updated.');
    }
    redirect('admin/payments.php');
}

$payments = $pdo->query("SELECT p.*, o.status AS order_status, c.customer_name
                         FROM payments p
                         JOIN orders o ON p.order_id = o.order_id
                         JOIN customers c ON o.customer_id = c.customer_id
                         ORDER BY p.payment_id DESC")->fetchAll();

$adminPage = 'payments';
$pageTitle = 'Manage Payments';
include __DIR__ . '/../includes/header.php';
?>

<h1 class="h3 mb-3">Manage Payments</h1>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="table-light">
                <tr><th>ID</th><th>Order</th><th>Customer</th><th>Method</th><th>Date</th><th>Amount</th><th style="min-width:230px">Payment status</th></tr>
            </thead>
            <tbody>
            <?php if (!$payments): ?>
                <tr><td colspan="7" class="text-center text-muted">No payments yet.</td></tr>
            <?php endif; ?>
            <?php foreach ($payments as $p): ?>
                <tr>
                    <td><?= (int) $p['payment_id'] ?></td>
                    <td><a href="<?= url('order_view.php?id=' . (int) $p['order_id']) ?>">#<?= (int) $p['order_id'] ?></a></td>
                    <td><?= e($p['customer_name']) ?></td>
                    <td><?= e($p['payment_method']) ?></td>
                    <td><?= e($p['payment_date']) ?></td>
                    <td><?= money($p['amount']) ?></td>
                    <td>
                        <form method="post" class="d-flex gap-1">
                            <input type="hidden" name="action" value="status">
                            <input type="hidden" name="payment_id" value="<?= (int) $p['payment_id'] ?>">
                            <select name="payment_status" class="form-select form-select-sm">
                                <?php foreach (PAYMENT_STATUSES as $s): ?>
                                    <option value="<?= e($s) ?>" <?= $p['payment_status'] === $s ? 'selected' : '' ?>><?= e($s) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button class="btn btn-sm btn-outline-brand" type="submit">Save</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

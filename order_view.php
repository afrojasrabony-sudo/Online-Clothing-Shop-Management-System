<?php
require_once __DIR__ . '/includes/functions.php';
require_login();

$id = (int) ($_GET['id'] ?? 0);

$stmt = $pdo->prepare("SELECT o.*, c.customer_name, c.email, c.phone, c.address
                       FROM orders o JOIN customers c ON o.customer_id = c.customer_id
                       WHERE o.order_id = ?");
$stmt->execute([$id]);
$order = $stmt->fetch();

if (!$order) {
    flash('danger', 'Order not found.');
    redirect(is_admin() ? 'admin/orders.php' : 'orders.php');
}
// Customers may only see their own orders
if (!is_admin() && (int) $order['customer_id'] !== (int) ($_SESSION['customer_id'] ?? 0)) {
    flash('danger', 'You are not allowed to view that order.');
    redirect('orders.php');
}

// Customer cancels a pending order
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'cancel') {
    if (!is_admin() && $order['status'] === 'Pending') {
        $msg = update_order_status($pdo, $id, 'Cancelled');
        flash($msg === '' ? 'success' : 'danger', $msg === '' ? 'Order cancelled.' : $msg);
    } else {
        flash('danger', 'This order can no longer be cancelled.');
    }
    redirect('order_view.php?id=' . $id);
}

$d = $pdo->prepare("SELECT d.*, p.product_name, r.rating AS my_rating
                    FROM order_details d
                    JOIN products p ON d.product_id = p.product_id
                    LEFT JOIN reviews r ON r.product_id = d.product_id AND r.customer_id = ?
                    WHERE d.order_id = ?");
$d->execute([$order['customer_id'], $id]);
$details = $d->fetchAll();

$pm = $pdo->prepare('SELECT * FROM payments WHERE order_id = ?');
$pm->execute([$id]);
$payment = $pm->fetch();

$pageTitle = 'Order #' . $id;
include __DIR__ . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Order #<?= (int) $order['order_id'] ?></h1>
    <a class="btn btn-outline-secondary btn-sm" href="<?= url(is_admin() ? 'admin/orders.php' : 'orders.php') ?>">&larr; Back</a>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card">
            <div class="table-responsive">
                <table class="table mb-0">
                    <thead class="table-light"><tr><th>Product</th><th>Unit price</th><th>Qty</th><th>Subtotal</th><th>Review</th></tr></thead>
                    <tbody>
                    <?php foreach ($details as $row): ?>
                        <tr>
                            <td><a href="<?= url('product.php?id=' . (int) $row['product_id']) ?>" class="text-decoration-none"><?= e($row['product_name']) ?></a></td>
                            <td><?= money($row['unit_price']) ?></td>
                            <td><?= (int) $row['quantity'] ?></td>
                            <td><?= money($row['subtotal']) ?></td>
                            <td class="text-nowrap">
                                <?php if ($row['my_rating'] !== null): ?>
                                    <span class="stars"><?= stars($row['my_rating']) ?></span>
                                    <?php if (!is_admin()): ?>
                                        <a class="small" href="<?= url('product.php?id=' . (int) $row['product_id'] . '#review') ?>">Edit</a>
                                    <?php endif; ?>
                                <?php elseif (!is_admin() && $order['status'] === 'Delivered'): ?>
                                    <a class="btn btn-sm btn-outline-brand" href="<?= url('product.php?id=' . (int) $row['product_id'] . '#review') ?>">Write review</a>
                                <?php elseif (!is_admin() && $order['status'] !== 'Cancelled'): ?>
                                    <span class="small text-muted">After delivery</span>
                                <?php else: ?>
                                    <span class="small text-muted">-</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr class="table-light"><th colspan="3" class="text-end">Total</th><th colspan="2" class="price"><?= money($order['total_amount']) ?></th></tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card mb-3">
            <div class="card-body">
                <h2 class="h6">Order info</h2>
                <p class="mb-1">Date: <?= e($order['order_date']) ?></p>
                <p class="mb-1">Status: <?= status_badge($order['status']) ?></p>
                <?php if (is_admin()): ?>
                    <p class="mb-1">Customer: <?= e($order['customer_name']) ?></p>
                    <p class="mb-1">Email: <?= e($order['email']) ?></p>
                    <p class="mb-1">Phone: <?= e($order['phone']) ?></p>
                <?php endif; ?>
                <p class="mb-0">Address: <?= e($order['address']) ?></p>
            </div>
        </div>
        <div class="card mb-3">
            <div class="card-body">
                <h2 class="h6">Payment</h2>
                <?php if ($payment): ?>
                    <p class="mb-1">Method: <?= e($payment['payment_method']) ?></p>
                    <p class="mb-1">Amount: <?= money($payment['amount']) ?></p>
                    <p class="mb-1">Date: <?= e($payment['payment_date']) ?></p>
                    <p class="mb-2">Status: <?= status_badge($payment['payment_status']) ?></p>
                    <?php if (!is_admin() && $order['status'] !== 'Cancelled' && in_array($payment['payment_status'], ['Pending', 'Failed'], true)): ?>
                        <a class="btn btn-brand btn-sm w-100" href="<?= url('pay.php?order_id=' . (int) $order['order_id']) ?>">Pay now</a>
                    <?php endif; ?>
                <?php else: ?>
                    <p class="text-muted mb-0">No payment record.</p>
                <?php endif; ?>
            </div>
        </div>
        <?php if (!is_admin() && $order['status'] === 'Pending'): ?>
            <form method="post" data-confirm="Cancel this order?">
                <input type="hidden" name="action" value="cancel">
                <button class="btn btn-outline-danger w-100" type="submit">Cancel order</button>
            </form>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>

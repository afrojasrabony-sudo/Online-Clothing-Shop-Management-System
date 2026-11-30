<?php
require_once __DIR__ . '/includes/functions.php';
require_customer();

$id = (int) ($_GET['order_id'] ?? $_POST['order_id'] ?? 0);

$stmt = $pdo->prepare("SELECT o.order_id, o.status, o.total_amount, p.payment_id, p.payment_method, p.payment_status
                       FROM orders o JOIN payments p ON p.order_id = o.order_id
                       WHERE o.order_id = ? AND o.customer_id = ?");
$stmt->execute([$id, $_SESSION['customer_id']]);
$o = $stmt->fetch();

if (!$o) {
    flash('danger', 'Order not found.');
    redirect('orders.php');
}
if ($o['status'] === 'Cancelled' || !in_array($o['payment_status'], ['Pending', 'Failed'], true)) {
    flash('info', 'There is nothing to pay for this order.');
    redirect('order_view.php?id=' . $id);
}

$onlineMethods = ['Credit/Debit Card', 'Mobile Banking'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $method = $_POST['payment_method'] ?? '';
    if (!in_array($method, $onlineMethods, true)) {
        flash('danger', 'Please choose Credit/Debit Card or Mobile Banking.');
        redirect('pay.php?order_id=' . $id);
    }
    $pdo->prepare("UPDATE payments SET payment_method = ?, payment_status = 'Paid', payment_date = CURDATE()
                   WHERE payment_id = ? AND payment_status IN ('Pending', 'Failed')")
        ->execute([$method, $o['payment_id']]);
    flash('success', 'Payment of ' . money($o['total_amount']) . ' received for order #' . $id . '. Thank you!');
    redirect('order_view.php?id=' . $id);
}

$pageTitle = 'Pay for Order #' . $id;
include __DIR__ . '/includes/header.php';
?>

<div class="card auth-card">
    <div class="card-body p-4">
        <h1 class="h4 mb-1">Pay for order #<?= (int) $o['order_id'] ?></h1>
        <p class="text-muted">Amount to pay: <span class="price"><?= money($o['total_amount']) ?></span></p>
        <p>Current method: <?= e($o['payment_method']) ?> &middot; <?= status_badge($o['payment_status']) ?></p>

        <form method="post">
            <input type="hidden" name="order_id" value="<?= (int) $o['order_id'] ?>">
            <div class="mb-3">
                <label class="form-label" for="payment_method">Pay with</label>
                <select class="form-select" id="payment_method" name="payment_method" required>
                    <?php foreach ($onlineMethods as $m): ?>
                        <option value="<?= e($m) ?>" <?= $o['payment_method'] === $m ? 'selected' : '' ?>><?= e($m) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="alert alert-secondary py-2 small">
                This is a demo payment for the university project. No real money or card details are used.
            </div>
            <button class="btn btn-brand w-100" type="submit">Pay <?= money($o['total_amount']) ?></button>
            <a class="btn btn-outline-secondary w-100 mt-2" href="<?= url('order_view.php?id=' . (int) $o['order_id']) ?>">Back to order</a>
        </form>
        <p class="small text-muted mt-3 mb-0">Chose Cash on Delivery? Just keep it as it is. The admin marks it paid when the order arrives.</p>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>

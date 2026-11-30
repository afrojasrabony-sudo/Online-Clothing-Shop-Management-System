<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();

$stats = [
    'Products'   => (int) $pdo->query('SELECT COUNT(*) FROM products')->fetchColumn(),
    'Categories' => (int) $pdo->query('SELECT COUNT(*) FROM categories')->fetchColumn(),
    'Customers'  => (int) $pdo->query('SELECT COUNT(*) FROM customers')->fetchColumn(),
    'Orders'     => (int) $pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn(),
];
$revenue = (float) $pdo->query("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE payment_status = 'Paid'")->fetchColumn();
$pending = (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'Pending'")->fetchColumn();

$recent = $pdo->query("SELECT o.order_id, o.order_date, o.total_amount, o.status, c.customer_name
                       FROM orders o JOIN customers c ON o.customer_id = c.customer_id
                       ORDER BY o.order_id DESC LIMIT 5")->fetchAll();
$low = $pdo->query("SELECT product_id, product_name, stock FROM products WHERE stock <= 5 ORDER BY stock ASC LIMIT 5")->fetchAll();

$adminPage = 'dashboard';
$pageTitle = 'Admin Dashboard';
include __DIR__ . '/../includes/header.php';
?>

<h1 class="h3 mb-3">Admin Dashboard</h1>

<div class="row g-3 mb-4">
    <?php foreach ($stats as $label => $value): ?>
        <div class="col-6 col-lg-3">
            <div class="card stat-card"><div class="card-body">
                <div class="text-muted"><?= e($label) ?></div>
                <div class="num"><?= $value ?></div>
            </div></div>
        </div>
    <?php endforeach; ?>
    <div class="col-6 col-lg-6">
        <div class="card stat-card"><div class="card-body">
            <div class="text-muted">Revenue (paid payments)</div>
            <div class="num"><?= money($revenue) ?></div>
        </div></div>
    </div>
    <div class="col-6 col-lg-6">
        <div class="card stat-card"><div class="card-body">
            <div class="text-muted">Pending orders</div>
            <div class="num"><?= $pending ?></div>
        </div></div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card">
            <div class="card-header bg-white fw-semibold d-flex justify-content-between">
                Recent orders <a href="<?= url('admin/orders.php') ?>" class="small">View all</a>
            </div>
            <div class="table-responsive">
                <table class="table mb-0">
                    <thead class="table-light"><tr><th>#</th><th>Customer</th><th>Date</th><th>Total</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php if (!$recent): ?>
                        <tr><td colspan="5" class="text-muted text-center">No orders yet.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($recent as $o): ?>
                        <tr>
                            <td><a href="<?= url('order_view.php?id=' . (int) $o['order_id']) ?>"><?= (int) $o['order_id'] ?></a></td>
                            <td><?= e($o['customer_name']) ?></td>
                            <td><?= e($o['order_date']) ?></td>
                            <td><?= money($o['total_amount']) ?></td>
                            <td><?= status_badge($o['status']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card">
            <div class="card-header bg-white fw-semibold">Low stock (5 or fewer)</div>
            <ul class="list-group list-group-flush">
                <?php if (!$low): ?>
                    <li class="list-group-item text-muted">All products have enough stock.</li>
                <?php endif; ?>
                <?php foreach ($low as $p): ?>
                    <li class="list-group-item d-flex justify-content-between">
                        <a href="<?= url('admin/products.php?edit=' . (int) $p['product_id']) ?>"><?= e($p['product_name']) ?></a>
                        <span class="badge bg-<?= (int) $p['stock'] === 0 ? 'danger' : 'warning text-dark' ?>"><?= (int) $p['stock'] ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

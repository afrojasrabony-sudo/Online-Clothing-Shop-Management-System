<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    $id = (int) ($_POST['customer_id'] ?? 0);
    try {
        $pdo->beginTransaction();
        $u = $pdo->prepare('SELECT user_id FROM customers WHERE customer_id = ?');
        $u->execute([$id]);
        $userId = $u->fetchColumn();
        $pdo->prepare('DELETE FROM customers WHERE customer_id = ?')->execute([$id]);
        if ($userId) {
            $pdo->prepare('DELETE FROM users WHERE user_id = ?')->execute([$userId]);
        }
        $pdo->commit();
        flash('success', 'Customer deleted.');
    } catch (PDOException $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        flash('danger', 'This customer has orders, so the account cannot be deleted.');
    }
    redirect('admin/customers.php');
}

$customers = $pdo->query("SELECT c.*, u.username,
                                 (SELECT COUNT(*) FROM orders o WHERE o.customer_id = c.customer_id) AS order_count
                          FROM customers c JOIN users u ON c.user_id = u.user_id
                          ORDER BY c.customer_id DESC")->fetchAll();

$adminPage = 'customers';
$pageTitle = 'Customers';
include __DIR__ . '/../includes/header.php';
?>

<h1 class="h3 mb-3">Customers</h1>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="table-light">
                <tr><th>ID</th><th>Name</th><th>Username</th><th>Email</th><th>Phone</th><th>Address</th><th>Orders</th><th></th></tr>
            </thead>
            <tbody>
            <?php if (!$customers): ?>
                <tr><td colspan="8" class="text-center text-muted">No customers yet.</td></tr>
            <?php endif; ?>
            <?php foreach ($customers as $c): ?>
                <tr>
                    <td><?= (int) $c['customer_id'] ?></td>
                    <td><?= e($c['customer_name']) ?></td>
                    <td><?= e($c['username']) ?></td>
                    <td><?= e($c['email']) ?></td>
                    <td><?= e($c['phone']) ?></td>
                    <td><?= e($c['address']) ?></td>
                    <td><?= (int) $c['order_count'] ?></td>
                    <td>
                        <form method="post" data-confirm="Delete this customer account?">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="customer_id" value="<?= (int) $c['customer_id'] ?>">
                            <button class="btn btn-sm btn-outline-danger" type="submit">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

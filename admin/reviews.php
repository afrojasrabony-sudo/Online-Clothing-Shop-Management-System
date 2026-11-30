<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    $pdo->prepare('DELETE FROM reviews WHERE review_id = ?')->execute([(int) ($_POST['review_id'] ?? 0)]);
    flash('success', 'Review deleted.');
    redirect('admin/reviews.php');
}

$reviews = $pdo->query("SELECT r.*, p.product_name, c.customer_name
                        FROM reviews r
                        JOIN products p ON r.product_id = p.product_id
                        JOIN customers c ON r.customer_id = c.customer_id
                        ORDER BY r.review_id DESC")->fetchAll();

$adminPage = 'reviews';
$pageTitle = 'Manage Reviews';
include __DIR__ . '/../includes/header.php';
?>

<h1 class="h3 mb-3">Manage Reviews</h1>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="table-light">
                <tr><th>ID</th><th>Product</th><th>Customer</th><th>Rating</th><th>Comment</th><th>Date</th><th></th></tr>
            </thead>
            <tbody>
            <?php if (!$reviews): ?>
                <tr><td colspan="7" class="text-center text-muted">No reviews yet.</td></tr>
            <?php endif; ?>
            <?php foreach ($reviews as $r): ?>
                <tr>
                    <td><?= (int) $r['review_id'] ?></td>
                    <td><a href="<?= url('product.php?id=' . (int) $r['product_id']) ?>"><?= e($r['product_name']) ?></a></td>
                    <td><?= e($r['customer_name']) ?></td>
                    <td class="stars text-nowrap"><?= stars($r['rating']) ?></td>
                    <td><?= e($r['comment']) ?></td>
                    <td><?= e($r['review_date']) ?></td>
                    <td>
                        <form method="post" data-confirm="Delete this review?">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="review_id" value="<?= (int) $r['review_id'] ?>">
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

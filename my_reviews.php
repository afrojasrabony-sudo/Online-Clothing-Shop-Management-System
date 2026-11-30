<?php
require_once __DIR__ . '/includes/functions.php';
require_customer();

$cid = (int) $_SESSION['customer_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    $pdo->prepare('DELETE FROM reviews WHERE review_id = ? AND customer_id = ?')
        ->execute([(int) ($_POST['review_id'] ?? 0), $cid]);
    flash('success', 'Review deleted.');
    redirect('my_reviews.php');
}

$stmt = $pdo->prepare("SELECT r.*, p.product_name FROM reviews r
                       JOIN products p ON r.product_id = p.product_id
                       WHERE r.customer_id = ? ORDER BY r.review_id DESC");
$stmt->execute([$cid]);
$reviews = $stmt->fetchAll();

// Products from delivered orders that the customer has not reviewed yet
$stmt = $pdo->prepare("SELECT DISTINCT p.product_id, p.product_name
                       FROM order_details d
                       JOIN orders o ON o.order_id = d.order_id
                       JOIN products p ON p.product_id = d.product_id
                       WHERE o.customer_id = ? AND o.status = 'Delivered'
                         AND NOT EXISTS (SELECT 1 FROM reviews r WHERE r.product_id = p.product_id AND r.customer_id = o.customer_id)");
$stmt->execute([$cid]);
$toReview = $stmt->fetchAll();

$pageTitle = 'My Reviews';
include __DIR__ . '/includes/header.php';
?>

<h1 class="h3 mb-3">My Reviews</h1>

<?php if ($toReview): ?>
    <div class="card mb-4">
        <div class="card-header bg-white fw-semibold">Waiting for your review</div>
        <ul class="list-group list-group-flush">
            <?php foreach ($toReview as $p): ?>
                <li class="list-group-item d-flex justify-content-between align-items-center">
                    <?= e($p['product_name']) ?>
                    <a class="btn btn-sm btn-brand" href="<?= url('product.php?id=' . (int) $p['product_id'] . '#review') ?>">Write review</a>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<?php if (!$reviews): ?>
    <div class="alert alert-info">You have not written any reviews yet.</div>
<?php endif; ?>
<?php foreach ($reviews as $r): ?>
    <div class="card mb-2">
        <div class="card-body py-2 d-flex justify-content-between align-items-start gap-2">
            <div>
                <a href="<?= url('product.php?id=' . (int) $r['product_id']) ?>" class="fw-semibold text-decoration-none"><?= e($r['product_name']) ?></a>
                <div class="stars"><?= stars($r['rating']) ?></div>
                <?php if ($r['comment'] !== null && $r['comment'] !== ''): ?>
                    <div><?= e($r['comment']) ?></div>
                <?php endif; ?>
                <small class="text-muted"><?= e($r['review_date']) ?></small>
            </div>
            <div class="d-flex gap-1">
                <a class="btn btn-sm btn-outline-brand" href="<?= url('product.php?id=' . (int) $r['product_id'] . '#review') ?>">Edit</a>
                <form method="post" data-confirm="Delete this review?">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="review_id" value="<?= (int) $r['review_id'] ?>">
                    <button class="btn btn-sm btn-outline-danger" type="submit">Delete</button>
                </form>
            </div>
        </div>
    </div>
<?php endforeach; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>

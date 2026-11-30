<?php
require_once __DIR__ . '/includes/functions.php';

$id = (int) ($_GET['id'] ?? 0);

// Save a review (customers only)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'review') {
    require_customer();
    $pid     = (int) ($_POST['product_id'] ?? 0);
    $rating  = (int) ($_POST['rating'] ?? 0);
    $comment = clean($_POST['comment'] ?? '');

    if ($rating < 1 || $rating > 5) {
        flash('danger', 'Please choose a rating from 1 to 5.');
    } elseif (strlen($comment) > 255) {
        flash('danger', 'Comment must be 255 characters or less.');
    } else {
        $check = $pdo->prepare('SELECT review_id FROM reviews WHERE customer_id = ? AND product_id = ?');
        $check->execute([$_SESSION['customer_id'], $pid]);
        $existing = $check->fetchColumn();
        try {
            if ($existing) {
                $pdo->prepare('UPDATE reviews SET rating = ?, comment = ?, review_date = CURDATE() WHERE review_id = ?')
                    ->execute([$rating, $comment, $existing]);
                flash('success', 'Your review was updated.');
            } else {
                $pdo->prepare('INSERT INTO reviews (customer_id, product_id, rating, comment, review_date) VALUES (?, ?, ?, ?, CURDATE())')
                    ->execute([$_SESSION['customer_id'], $pid, $rating, $comment]);
                flash('success', 'Thank you for your review!');
            }
        } catch (PDOException $ex) {
            flash('danger', 'Could not save your review.');
        }
    }
    redirect('product.php?id=' . $pid);
}

$stmt = $pdo->prepare("SELECT p.*, c.category_name FROM products p
                       JOIN categories c ON p.category_id = c.category_id WHERE p.product_id = ?");
$stmt->execute([$id]);
$product = $stmt->fetch();

if (!$product) {
    http_response_code(404);
    $pageTitle = 'Product not found';
    include __DIR__ . '/includes/header.php';
    echo '<div class="alert alert-warning">Product not found. <a href="' . url('index.php') . '">Back to shop</a></div>';
    include __DIR__ . '/includes/footer.php';
    exit;
}

$rv = $pdo->prepare("SELECT r.*, c.customer_name FROM reviews r
                     JOIN customers c ON r.customer_id = c.customer_id
                     WHERE r.product_id = ? ORDER BY r.review_id DESC");
$rv->execute([$id]);
$reviews = $rv->fetchAll();
$avg = $reviews ? array_sum(array_column($reviews, 'rating')) / count($reviews) : 0;

$myReview = null;
if (!empty($_SESSION['customer_id'])) {
    $mine = $pdo->prepare('SELECT * FROM reviews WHERE customer_id = ? AND product_id = ?');
    $mine->execute([$_SESSION['customer_id'], $id]);
    $myReview = $mine->fetch() ?: null;
}

$pageTitle = $product['product_name'];
include __DIR__ . '/includes/header.php';
?>

<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?= url('index.php') ?>">Shop</a></li>
        <li class="breadcrumb-item"><a href="<?= url('index.php?category=' . (int) $product['category_id']) ?>"><?= e($product['category_name']) ?></a></li>
        <li class="breadcrumb-item active"><?= e($product['product_name']) ?></li>
    </ol>
</nav>

<div class="row g-4">
    <div class="col-md-5">
        <div class="product-img big"><?= category_emoji($product['category_name']) ?></div>
    </div>
    <div class="col-md-7">
        <h1 class="h3"><?= e($product['product_name']) ?></h1>
        <div class="stars mb-2">
            <?php if ($reviews): ?>
                <?= stars($avg) ?> <span class="text-muted small"><?= number_format($avg, 1) ?> / 5 (<?= count($reviews) ?> reviews)</span>
            <?php else: ?>
                <span class="text-muted small">No reviews yet</span>
            <?php endif; ?>
        </div>
        <div class="price fs-4 mb-3"><?= money($product['price']) ?></div>
        <p><?= nl2br(e($product['description'])) ?></p>
        <ul class="list-unstyled">
            <li><strong>Category:</strong> <?= e($product['category_name']) ?></li>
            <li><strong>Size:</strong> <?= e($product['size']) ?></li>
            <li><strong>Color:</strong> <?= e($product['color']) ?></li>
            <li><strong>Availability:</strong>
                <?php if ((int) $product['stock'] > 0): ?>
                    <span class="text-success">In stock (<?= (int) $product['stock'] ?> left)</span>
                <?php else: ?>
                    <span class="text-danger">Out of stock</span>
                <?php endif; ?>
            </li>
        </ul>

        <?php if ((int) $product['stock'] > 0 && !is_admin()): ?>
            <form method="post" action="<?= url('cart.php') ?>" class="row g-2 align-items-center" style="max-width: 320px;">
                <input type="hidden" name="action" value="add">
                <input type="hidden" name="product_id" value="<?= (int) $product['product_id'] ?>">
                <input type="hidden" name="next" value="product.php?id=<?= (int) $product['product_id'] ?>">
                <div class="col-4">
                    <input type="number" name="qty" class="form-control" value="1" min="1" max="<?= (int) $product['stock'] ?>">
                </div>
                <div class="col-8 d-grid">
                    <button class="btn btn-brand" type="submit">Add to cart</button>
                </div>
            </form>
        <?php endif; ?>
    </div>
</div>

<hr class="my-4">

<div class="row g-4">
    <div class="col-lg-7">
        <h2 class="h5 mb-3">Customer reviews</h2>
        <?php if (!$reviews): ?>
            <p class="text-muted">Be the first to review this product.</p>
        <?php endif; ?>
        <?php foreach ($reviews as $r): ?>
            <div class="card mb-2">
                <div class="card-body py-2">
                    <div class="d-flex justify-content-between">
                        <strong><?= e($r['customer_name']) ?></strong>
                        <small class="text-muted"><?= e($r['review_date']) ?></small>
                    </div>
                    <div class="stars"><?= stars($r['rating']) ?></div>
                    <?php if ($r['comment'] !== null && $r['comment'] !== ''): ?>
                        <div><?= e($r['comment']) ?></div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="col-lg-5" id="review">
        <div class="card">
            <div class="card-body">
                <h2 class="h5"><?= $myReview ? 'Update your review' : 'Write a review' ?></h2>
                <?php if (!empty($_SESSION['customer_id'])): ?>
                    <form method="post">
                        <input type="hidden" name="action" value="review">
                        <input type="hidden" name="product_id" value="<?= (int) $product['product_id'] ?>">
                        <div class="mb-3">
                            <label class="form-label" for="rating">Rating</label>
                            <select name="rating" id="rating" class="form-select" required>
                                <?php for ($i = 5; $i >= 1; $i--): ?>
                                    <option value="<?= $i ?>" <?= ($myReview && (int) $myReview['rating'] === $i) ? 'selected' : '' ?>>
                                        <?= $i ?> - <?= stars($i) ?>
                                    </option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="comment">Comment (optional)</label>
                            <textarea name="comment" id="comment" class="form-control" rows="3" maxlength="255"><?= e($myReview['comment'] ?? '') ?></textarea>
                        </div>
                        <button class="btn btn-brand" type="submit">Submit review</button>
                    </form>
                <?php elseif (is_admin()): ?>
                    <p class="text-muted mb-0">Admins cannot post reviews.</p>
                <?php else: ?>
                    <p class="text-muted mb-0">Please <a href="<?= url('login.php') ?>">log in</a> to write a review.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>

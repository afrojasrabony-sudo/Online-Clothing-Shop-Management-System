<?php
require_once __DIR__ . '/includes/functions.php';

$q   = clean($_GET['q'] ?? '');
$cat = (int) ($_GET['category'] ?? 0);

$sql = "SELECT p.*, c.category_name,
               (SELECT ROUND(AVG(r.rating), 1) FROM reviews r WHERE r.product_id = p.product_id) AS avg_rating,
               (SELECT COUNT(*) FROM reviews r WHERE r.product_id = p.product_id) AS review_count
        FROM products p
        JOIN categories c ON p.category_id = c.category_id
        WHERE 1 = 1";
$params = [];
if ($q !== '') {
    $sql .= " AND (p.product_name LIKE ? OR p.description LIKE ? OR p.color LIKE ?)";
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like);
}
if ($cat > 0) {
    $sql .= " AND p.category_id = ?";
    $params[] = $cat;
}
$sql .= " ORDER BY p.product_id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

$categories = $pdo->query("SELECT * FROM categories ORDER BY category_name")->fetchAll();

$pageTitle = 'Shop';
include __DIR__ . '/includes/header.php';
?>

<div class="hero mb-4">
    <h1 class="h2 fw-bold mb-1">Find your perfect style</h1>
    <p class="mb-3 text-muted">Fresh clothing for men, women and kids &mdash; delivered to your door.</p>
    <form class="row g-2" method="get" action="<?= url('index.php') ?>">
        <div class="col-12 col-md-6">
            <input type="text" name="q" class="form-control" placeholder="Search products, colors..." value="<?= e($q) ?>">
        </div>
        <div class="col-8 col-md-3">
            <select name="category" class="form-select">
                <option value="0">All categories</option>
                <?php foreach ($categories as $c): ?>
                    <option value="<?= (int) $c['category_id'] ?>" <?= $cat === (int) $c['category_id'] ? 'selected' : '' ?>>
                        <?= e($c['category_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-4 col-md-3 d-grid">
            <button class="btn btn-brand" type="submit">Search</button>
        </div>
    </form>
</div>

<div class="mb-3 d-flex flex-wrap gap-2">
    <a href="<?= url('index.php') ?>" class="btn btn-sm <?= $cat === 0 ? 'btn-brand' : 'btn-outline-brand' ?>">All</a>
    <?php foreach ($categories as $c): ?>
        <a href="<?= url('index.php?category=' . (int) $c['category_id']) ?>"
           class="btn btn-sm <?= $cat === (int) $c['category_id'] ? 'btn-brand' : 'btn-outline-brand' ?>">
            <?= e($c['category_name']) ?>
        </a>
    <?php endforeach; ?>
</div>

<?php if (!$products): ?>
    <div class="alert alert-info">No products found. Try a different search or category.</div>
<?php else: ?>
    <div class="row g-4">
        <?php foreach ($products as $p): ?>
            <div class="col-6 col-md-4 col-lg-3">
                <div class="card product-card h-100">
                    <a href="<?= url('product.php?id=' . (int) $p['product_id']) ?>" class="text-decoration-none">
                        <div class="product-img"><?= category_emoji($p['category_name']) ?></div>
                    </a>
                    <div class="card-body d-flex flex-column">
                        <small class="text-muted"><?= e($p['category_name']) ?></small>
                        <a href="<?= url('product.php?id=' . (int) $p['product_id']) ?>" class="text-dark text-decoration-none">
                            <h6 class="card-title mb-1"><?= e($p['product_name']) ?></h6>
                        </a>
                        <div class="small text-muted mb-1">Size: <?= e($p['size']) ?> &middot; <?= e($p['color']) ?></div>
                        <div class="stars small mb-1">
                            <?php if ((int) $p['review_count'] > 0): ?>
                                <?= stars($p['avg_rating']) ?> <span class="text-muted">(<?= (int) $p['review_count'] ?>)</span>
                            <?php else: ?>
                                <span class="text-muted">No reviews yet</span>
                            <?php endif; ?>
                        </div>
                        <div class="price mb-2"><?= money($p['price']) ?></div>
                        <div class="mt-auto">
                            <?php if ((int) $p['stock'] < 1): ?>
                                <button class="btn btn-secondary btn-sm w-100" disabled>Out of stock</button>
                            <?php elseif (!is_admin()): ?>
                                <form method="post" action="<?= url('cart.php') ?>">
                                    <input type="hidden" name="action" value="add">
                                    <input type="hidden" name="product_id" value="<?= (int) $p['product_id'] ?>">
                                    <input type="hidden" name="qty" value="1">
                                    <input type="hidden" name="next" value="index.php">
                                    <button class="btn btn-brand btn-sm w-100" type="submit">Add to cart</button>
                                </form>
                            <?php else: ?>
                                <a class="btn btn-outline-brand btn-sm w-100" href="<?= url('product.php?id=' . (int) $p['product_id']) ?>">View</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>

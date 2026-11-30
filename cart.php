<?php
require_once __DIR__ . '/includes/functions.php';

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $pid    = (int) ($_POST['product_id'] ?? 0);
    $next   = 'cart.php';

    if ($action === 'add') {
        // Only allow safe, simple page names for the redirect (e.g. index.php or product.php?id=3)
        $wanted = (string) ($_POST['next'] ?? '');
        if (preg_match('/^[a-z_]+\.php(\?[a-z0-9=&_]*)?$/i', $wanted)) {
            $next = $wanted;
        }
        $qty = max(1, (int) ($_POST['qty'] ?? 1));

        if (is_admin()) {
            flash('warning', 'Admins cannot place orders. Please use a customer account.');
        } else {
            $stmt = $pdo->prepare('SELECT product_id, product_name, stock FROM products WHERE product_id = ?');
            $stmt->execute([$pid]);
            $p = $stmt->fetch();
            if (!$p) {
                flash('danger', 'Product not found.');
            } elseif ((int) $p['stock'] < 1) {
                flash('danger', 'Sorry, this product is out of stock.');
            } else {
                $newQty = ($_SESSION['cart'][$pid] ?? 0) + $qty;
                if ($newQty > (int) $p['stock']) {
                    $newQty = (int) $p['stock'];
                    flash('warning', 'Only ' . (int) $p['stock'] . ' of "' . $p['product_name'] . '" available. Cart adjusted.');
                } else {
                    flash('success', '"' . $p['product_name'] . '" added to your cart.');
                }
                $_SESSION['cart'][$pid] = $newQty;
            }
        }
    } elseif ($action === 'update') {
        $qty = (int) ($_POST['qty'] ?? 0);
        if (isset($_SESSION['cart'][$pid])) {
            if ($qty <= 0) {
                unset($_SESSION['cart'][$pid]);
            } else {
                $stmt = $pdo->prepare('SELECT stock FROM products WHERE product_id = ?');
                $stmt->execute([$pid]);
                $stock = (int) $stmt->fetchColumn();
                if ($qty > $stock) {
                    $qty = $stock;
                    flash('warning', 'Quantity reduced to the available stock (' . $stock . ').');
                }
                if ($qty <= 0) {
                    unset($_SESSION['cart'][$pid]);
                } else {
                    $_SESSION['cart'][$pid] = $qty;
                }
            }
        }
    } elseif ($action === 'remove') {
        unset($_SESSION['cart'][$pid]);
        flash('info', 'Item removed from your cart.');
    } elseif ($action === 'clear') {
        $_SESSION['cart'] = [];
        flash('info', 'Your cart is now empty.');
    }
    redirect($next);
}

// Load cart items from the database
$items = [];
$total = 0;
if ($_SESSION['cart']) {
    $ids = array_map('intval', array_keys($_SESSION['cart']));
    $in  = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare("SELECT p.*, c.category_name FROM products p
                           JOIN categories c ON p.category_id = c.category_id
                           WHERE p.product_id IN ($in)");
    $stmt->execute($ids);
    $found = [];
    foreach ($stmt->fetchAll() as $p) {
        $qty = (int) $_SESSION['cart'][$p['product_id']];
        $p['qty']      = $qty;
        $p['line']     = $qty * (float) $p['price'];
        $p['too_many'] = $qty > (int) $p['stock'];
        $total += $p['line'];
        $items[] = $p;
        $found[] = (int) $p['product_id'];
    }
    // Remove products that no longer exist
    foreach ($ids as $cid) {
        if (!in_array($cid, $found, true)) {
            unset($_SESSION['cart'][$cid]);
        }
    }
}

$pageTitle = 'Shopping Cart';
include __DIR__ . '/includes/header.php';
?>

<h1 class="h3 mb-3">🛒 Shopping Cart</h1>

<?php if (!$items): ?>
    <div class="alert alert-info">Your cart is empty. <a href="<?= url('index.php') ?>">Continue shopping</a></div>
<?php else: ?>
    <div class="card">
        <div class="table-responsive">
            <table class="table mb-0">
                <thead class="table-light">
                    <tr><th>Product</th><th>Price</th><th style="width:170px">Quantity</th><th>Total</th><th></th></tr>
                </thead>
                <tbody>
                <?php foreach ($items as $it): ?>
                    <tr>
                        <td>
                            <a href="<?= url('product.php?id=' . (int) $it['product_id']) ?>" class="text-decoration-none fw-semibold">
                                <?= e($it['product_name']) ?>
                            </a>
                            <div class="small text-muted"><?= e($it['size']) ?> &middot; <?= e($it['color']) ?></div>
                            <?php if ($it['too_many']): ?>
                                <div class="small text-danger">Only <?= (int) $it['stock'] ?> in stock - please update.</div>
                            <?php endif; ?>
                        </td>
                        <td><?= money($it['price']) ?></td>
                        <td>
                            <form method="post" class="d-flex gap-1">
                                <input type="hidden" name="action" value="update">
                                <input type="hidden" name="product_id" value="<?= (int) $it['product_id'] ?>">
                                <input type="number" name="qty" class="form-control form-control-sm" value="<?= (int) $it['qty'] ?>" min="0" max="<?= (int) $it['stock'] ?>">
                                <button class="btn btn-sm btn-outline-brand" type="submit">Update</button>
                            </form>
                        </td>
                        <td><?= money($it['line']) ?></td>
                        <td>
                            <form method="post">
                                <input type="hidden" name="action" value="remove">
                                <input type="hidden" name="product_id" value="<?= (int) $it['product_id'] ?>">
                                <button class="btn btn-sm btn-outline-danger" type="submit">Remove</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr class="table-light">
                        <th colspan="3" class="text-end">Grand total</th>
                        <th colspan="2" class="price"><?= money($total) ?></th>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    <div class="d-flex flex-wrap gap-2 mt-3 justify-content-between">
        <div class="d-flex gap-2">
            <a class="btn btn-outline-secondary" href="<?= url('index.php') ?>">Continue shopping</a>
            <form method="post" data-confirm="Remove all items from your cart?">
                <input type="hidden" name="action" value="clear">
                <button class="btn btn-outline-danger" type="submit">Clear cart</button>
            </form>
        </div>
        <a class="btn btn-brand" href="<?= url('checkout.php') ?>">Proceed to checkout</a>
    </div>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>

<?php
require_once __DIR__ . '/includes/functions.php';
require_customer();

$cart = $_SESSION['cart'] ?? [];
if (!$cart) {
    flash('info', 'Your cart is empty.');
    redirect('cart.php');
}

$customerId = (int) $_SESSION['customer_id'];
$stmt = $pdo->prepare('SELECT * FROM customers WHERE customer_id = ?');
$stmt->execute([$customerId]);
$customer = $stmt->fetch();
if (!$customer) {
    flash('danger', 'Customer profile not found.');
    redirect('index.php');
}

$ids = array_map('intval', array_keys($cart));
$in  = implode(',', array_fill(0, count($ids), '?'));

// Order placement
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $method  = $_POST['payment_method'] ?? '';
    $address = clean($_POST['address'] ?? '');

    if (!in_array($method, PAYMENT_METHODS, true)) {
        flash('danger', 'Please choose a payment method.');
        redirect('checkout.php');
    }
    if ($address === '' || strlen($address) > 255) {
        flash('danger', 'Please enter a delivery address (max 255 characters).');
        redirect('checkout.php');
    }

    try {
        $pdo->beginTransaction();

        // Lock the product rows so two customers cannot buy the last item at the same time
        $q = $pdo->prepare("SELECT * FROM products WHERE product_id IN ($in) FOR UPDATE");
        $q->execute($ids);
        $map = [];
        foreach ($q->fetchAll() as $row) {
            $map[(int) $row['product_id']] = $row;
        }

        $total = 0;
        foreach ($cart as $pid => $qty) {
            $pid = (int) $pid;
            $qty = (int) $qty;
            if (!isset($map[$pid])) {
                throw new Exception('A product in your cart is no longer available.');
            }
            if ($qty < 1 || (int) $map[$pid]['stock'] < $qty) {
                throw new Exception('Not enough stock for "' . $map[$pid]['product_name'] . '". Please update your cart.');
            }
            $total += $qty * (float) $map[$pid]['price'];
        }

        $pdo->prepare('UPDATE customers SET address = ? WHERE customer_id = ?')->execute([$address, $customerId]);

        $pdo->prepare("INSERT INTO orders (customer_id, order_date, total_amount, status) VALUES (?, CURDATE(), ?, 'Pending')")
            ->execute([$customerId, $total]);
        $orderId = (int) $pdo->lastInsertId();

        $insDetail = $pdo->prepare('INSERT INTO order_details (order_id, product_id, quantity, unit_price, subtotal) VALUES (?, ?, ?, ?, ?)');
        $updStock  = $pdo->prepare('UPDATE products SET stock = stock - ? WHERE product_id = ?');
        foreach ($cart as $pid => $qty) {
            $pid   = (int) $pid;
            $qty   = (int) $qty;
            $price = (float) $map[$pid]['price'];
            $insDetail->execute([$orderId, $pid, $qty, $price, $qty * $price]);
            $updStock->execute([$qty, $pid]);
        }

        $pdo->prepare("INSERT INTO payments (order_id, payment_method, payment_date, amount, payment_status) VALUES (?, ?, CURDATE(), ?, 'Pending')")
            ->execute([$orderId, $method, $total]);

        $pdo->commit();
        $_SESSION['cart'] = [];
        flash('success', 'Order #' . $orderId . ' placed successfully! Payment status: Pending.');
        redirect('order_view.php?id=' . $orderId);
    } catch (PDOException $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        flash('danger', 'Something went wrong while placing your order. Please try again.');
        redirect('cart.php');
    } catch (Exception $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        flash('danger', $ex->getMessage());
        redirect('cart.php');
    }
}

// Show the summary
$q = $pdo->prepare("SELECT * FROM products WHERE product_id IN ($in)");
$q->execute($ids);
$items = [];
$total = 0;
foreach ($q->fetchAll() as $p) {
    $p['qty']  = (int) $cart[$p['product_id']];
    $p['line'] = $p['qty'] * (float) $p['price'];
    $total += $p['line'];
    $items[] = $p;
}

$pageTitle = 'Checkout';
include __DIR__ . '/includes/header.php';
?>

<h1 class="h3 mb-3">Checkout</h1>
<div class="row g-4">
    <div class="col-lg-7">
        <div class="card">
            <div class="card-body">
                <h2 class="h5">Delivery &amp; payment</h2>
                <form method="post">
                    <div class="mb-3">
                        <label class="form-label">Name</label>
                        <input type="text" class="form-control" value="<?= e($customer['customer_name']) ?>" disabled>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="address">Delivery address</label>
                        <textarea class="form-control" id="address" name="address" rows="3" maxlength="255" required><?= e($customer['address']) ?></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="payment_method">Payment method</label>
                        <select class="form-select" id="payment_method" name="payment_method" required>
                            <?php foreach (PAYMENT_METHODS as $m): ?>
                                <option value="<?= e($m) ?>"><?= e($m) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <div class="form-text">Payment starts as "Pending". You can pay online later from My Payments, or the admin confirms it.</div>
                    </div>
                    <button class="btn btn-brand" type="submit">Place order (<?= money($total) ?>)</button>
                    <a class="btn btn-outline-secondary" href="<?= url('cart.php') ?>">Back to cart</a>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card">
            <div class="card-body">
                <h2 class="h5">Order summary</h2>
                <ul class="list-group list-group-flush">
                    <?php foreach ($items as $it): ?>
                        <li class="list-group-item d-flex justify-content-between px-0">
                            <span><?= e($it['product_name']) ?> &times; <?= (int) $it['qty'] ?></span>
                            <span><?= money($it['line']) ?></span>
                        </li>
                    <?php endforeach; ?>
                    <li class="list-group-item d-flex justify-content-between px-0 fw-bold">
                        <span>Total</span><span class="price"><?= money($total) ?></span>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>

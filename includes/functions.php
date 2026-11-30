<?php
// Shared helper functions used by every page.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/db.php';

// Currency symbol (Taka). Change it here if you ever need another currency.
const CURRENCY_SYMBOL = '৳';
const ORDER_STATUSES   = ['Pending', 'Processing', 'Shipped', 'Delivered', 'Cancelled'];
const PAYMENT_STATUSES = ['Pending', 'Paid', 'Failed', 'Refunded'];
const PAYMENT_METHODS  = ['Cash on Delivery', 'Credit/Debit Card', 'Mobile Banking'];

// Work out the web folder of the project automatically (e.g. /clothing_shop).
$__root   = str_replace('\\', '/', (string) realpath(__DIR__ . '/..'));
$__docRaw = $_SERVER['DOCUMENT_ROOT'] ?? '';
$__doc    = $__docRaw !== '' ? str_replace('\\', '/', (string) realpath($__docRaw)) : '';
$__base   = '';
if ($__doc !== '' && stripos($__root, $__doc) === 0) {
    $__base = substr($__root, strlen($__doc));
}
define('BASE_URL', rtrim($__base, '/'));

function e($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function clean($value) {
    return trim((string) $value);
}

function url($path = '') {
    return BASE_URL . '/' . ltrim($path, '/');
}

function redirect($path) {
    header('Location: ' . url($path));
    exit;
}

function money($amount) {
    return CURRENCY_SYMBOL . number_format((float) $amount, 2);
}

function flash($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'msg' => $message];
}

function show_flash() {
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        echo '<div class="alert alert-' . e($f['type']) . ' alert-dismissible fade show auto-dismiss" role="alert">'
            . e($f['msg'])
            . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';
    }
}

function is_logged_in() {
    return !empty($_SESSION['user_id']);
}

function is_admin() {
    return is_logged_in() && ($_SESSION['role'] ?? '') === 'admin';
}

function require_login() {
    if (!is_logged_in()) {
        flash('warning', 'Please log in to continue.');
        redirect('login.php');
    }
}

function require_admin() {
    if (!is_admin()) {
        flash('danger', 'Admin access only. Please log in as admin.');
        redirect('login.php');
    }
}

function require_customer() {
    require_login();
    if (empty($_SESSION['customer_id'])) {
        flash('warning', 'Please log in with a customer account.');
        redirect('index.php');
    }
}

function cart_count() {
    return array_sum($_SESSION['cart'] ?? []);
}

function stars($rating) {
    $full = (int) round((float) $rating);
    return str_repeat('★', $full) . str_repeat('☆', 5 - $full);
}

function category_emoji($name) {
    $map = ['Men' => '👔', 'Women' => '👗', 'Kids' => '🧒', 'Accessories' => '🧢'];
    return $map[$name] ?? '👕';
}

function status_badge($status) {
    $map = [
        'Pending'    => 'warning text-dark',
        'Processing' => 'info text-dark',
        'Shipped'    => 'primary',
        'Delivered'  => 'success',
        'Cancelled'  => 'danger',
        'Paid'       => 'success',
        'Failed'     => 'danger',
        'Refunded'   => 'secondary',
    ];
    $class = $map[$status] ?? 'secondary';
    return '<span class="badge bg-' . $class . '">' . e($status) . '</span>';
}

// Change an order's status. Cancelling an order puts the items back into stock.
// Returns an error message string, or '' when everything went fine.
function update_order_status(PDO $pdo, $orderId, $newStatus) {
    if (!in_array($newStatus, ORDER_STATUSES, true)) {
        return 'Invalid status.';
    }
    $stmt = $pdo->prepare('SELECT status FROM orders WHERE order_id = ?');
    $stmt->execute([$orderId]);
    $old = $stmt->fetchColumn();
    if ($old === false) {
        return 'Order not found.';
    }
    if ($old === $newStatus) {
        return '';
    }
    if ($old === 'Cancelled') {
        return 'A cancelled order cannot be re-opened.';
    }
    try {
        $pdo->beginTransaction();
        if ($newStatus === 'Cancelled') {
            $pdo->prepare('UPDATE products p JOIN order_details d ON p.product_id = d.product_id
                           SET p.stock = p.stock + d.quantity WHERE d.order_id = ?')->execute([$orderId]);
        }
        $pdo->prepare('UPDATE orders SET status = ? WHERE order_id = ?')->execute([$newStatus, $orderId]);
        $pdo->commit();
    } catch (PDOException $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return 'Could not update the order. Please try again.';
    }
    return '';
}

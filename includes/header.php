<?php
$pageTitle = $pageTitle ?? 'Online Clothing Shop';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> | StyleHub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= url('assets/css/style.css') ?>" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-brand sticky-top shadow-sm">
    <div class="container">
        <a class="navbar-brand" href="<?= url('index.php') ?>">👗 StyleHub</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav me-auto">
                <li class="nav-item"><a class="nav-link" href="<?= url('index.php') ?>">Shop</a></li>
                <?php if (is_admin()): ?>
                    <li class="nav-item"><a class="nav-link" href="<?= url('admin/index.php') ?>">Admin Panel</a></li>
                <?php elseif (is_logged_in()): ?>
                    <li class="nav-item"><a class="nav-link" href="<?= url('orders.php') ?>">My Orders</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= url('payments.php') ?>">My Payments</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= url('my_reviews.php') ?>">My Reviews</a></li>
                <?php endif; ?>
            </ul>
            <ul class="navbar-nav ms-auto align-items-lg-center">
                <?php if (!is_admin()): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= url('cart.php') ?>">🛒 Cart
                            <span class="badge bg-light text-dark"><?= (int) cart_count() ?></span></a>
                    </li>
                <?php endif; ?>
                <?php if (is_logged_in()): ?>
                    <li class="nav-item"><span class="navbar-text me-lg-3">Hi, <?= e($_SESSION['username']) ?></span></li>
                    <li class="nav-item"><a class="btn btn-sm btn-outline-light" href="<?= url('logout.php') ?>">Logout</a></li>
                <?php else: ?>
                    <li class="nav-item"><a class="nav-link" href="<?= url('login.php') ?>">Login</a></li>
                    <li class="nav-item"><a class="btn btn-sm btn-light" href="<?= url('register.php') ?>">Register</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

<?php if (isset($adminPage) && is_admin()): ?>
    <div class="admin-tabs bg-white border-bottom">
        <div class="container">
            <ul class="nav nav-pills py-2 flex-nowrap overflow-auto">
                <?php
                $tabs = [
                    'dashboard'  => ['Dashboard', 'admin/index.php'],
                    'products'   => ['Products', 'admin/products.php'],
                    'categories' => ['Categories', 'admin/categories.php'],
                    'customers'  => ['Customers', 'admin/customers.php'],
                    'orders'     => ['Orders', 'admin/orders.php'],
                    'payments'   => ['Payments', 'admin/payments.php'],
                    'reviews'    => ['Reviews', 'admin/reviews.php'],
                    'admins'     => ['Add Admin', 'admin/add_admin.php'],
                ];
                foreach ($tabs as $key => $tab): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= $adminPage === $key ? 'active' : '' ?>" href="<?= url($tab[1]) ?>"><?= e($tab[0]) ?></a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
<?php endif; ?>

<main class="container py-4">
<?php show_flash(); ?>

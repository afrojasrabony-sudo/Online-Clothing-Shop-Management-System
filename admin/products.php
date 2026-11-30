<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();

$categories = $pdo->query('SELECT * FROM categories ORDER BY category_name')->fetchAll();
$validCategoryIds = array_map('intval', array_column($categories, 'category_id'));

$errors = [];
$form = ['product_id' => 0, 'category_id' => '', 'product_name' => '', 'price' => '', 'stock' => '',
         'size' => '', 'color' => '', 'description' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'delete') {
        $id = (int) ($_POST['product_id'] ?? 0);
        try {
            $pdo->prepare('DELETE FROM products WHERE product_id = ?')->execute([$id]);
            flash('success', 'Product deleted.');
        } catch (PDOException $ex) {
            flash('danger', 'This product is part of existing orders, so it cannot be deleted. Set its stock to 0 instead.');
        }
        redirect('admin/products.php');
    }

    if ($action === 'save') {
        $form['product_id'] = (int) ($_POST['product_id'] ?? 0);
        foreach (['category_id', 'product_name', 'price', 'stock', 'size', 'color', 'description'] as $k) {
            $form[$k] = clean($_POST[$k] ?? '');
        }

        if (!in_array((int) $form['category_id'], $validCategoryIds, true)) {
            $errors[] = 'Please choose a category.';
        }
        if ($form['product_name'] === '' || strlen($form['product_name']) > 100) {
            $errors[] = 'Product name is required (max 100 characters).';
        }
        if (!is_numeric($form['price']) || (float) $form['price'] < 0 || (float) $form['price'] > 99999999) {
            $errors[] = 'Price must be a valid number (0 or more).';
        }
        if (!ctype_digit($form['stock'])) {
            $errors[] = 'Stock must be a whole number (0 or more).';
        }
        if (strlen($form['size']) > 20) {
            $errors[] = 'Size must be 20 characters or less.';
        }
        if (strlen($form['color']) > 30) {
            $errors[] = 'Color must be 30 characters or less.';
        }
        if (strlen($form['description']) > 255) {
            $errors[] = 'Description must be 255 characters or less.';
        }

        if (!$errors) {
            try {
                if ($form['product_id'] > 0) {
                    $pdo->prepare('UPDATE products SET category_id = ?, product_name = ?, price = ?, stock = ?, size = ?, color = ?, description = ?
                                   WHERE product_id = ?')
                        ->execute([(int) $form['category_id'], $form['product_name'], (float) $form['price'], (int) $form['stock'],
                                   $form['size'], $form['color'], $form['description'], $form['product_id']]);
                    flash('success', 'Product updated.');
                } else {
                    $pdo->prepare('INSERT INTO products (category_id, product_name, price, stock, size, color, description)
                                   VALUES (?, ?, ?, ?, ?, ?, ?)')
                        ->execute([(int) $form['category_id'], $form['product_name'], (float) $form['price'], (int) $form['stock'],
                                   $form['size'], $form['color'], $form['description']]);
                    flash('success', 'Product added.');
                }
                redirect('admin/products.php');
            } catch (PDOException $ex) {
                $errors[] = 'Could not save the product. Please check the values.';
            }
        }
    }
} elseif (isset($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM products WHERE product_id = ?');
    $stmt->execute([(int) $_GET['edit']]);
    $row = $stmt->fetch();
    if ($row) {
        $form = array_merge($form, $row);
    }
}

$products = $pdo->query("SELECT p.*, c.category_name FROM products p
                         JOIN categories c ON p.category_id = c.category_id
                         ORDER BY p.product_id DESC")->fetchAll();

$adminPage = 'products';
$pageTitle = 'Manage Products';
include __DIR__ . '/../includes/header.php';
?>

<h1 class="h3 mb-3">Manage Products</h1>

<div class="card mb-4">
    <div class="card-body">
        <h2 class="h5"><?= (int) $form['product_id'] > 0 ? 'Edit product #' . (int) $form['product_id'] : 'Add new product' ?></h2>
        <?php foreach ($errors as $err): ?>
            <div class="alert alert-danger py-2"><?= e($err) ?></div>
        <?php endforeach; ?>
        <?php if (!$categories): ?>
            <div class="alert alert-warning">Please <a href="<?= url('admin/categories.php') ?>">add a category</a> first.</div>
        <?php else: ?>
        <form method="post" class="row g-3">
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="product_id" value="<?= (int) $form['product_id'] ?>">
            <div class="col-md-6">
                <label class="form-label" for="product_name">Product name</label>
                <input type="text" class="form-control" id="product_name" name="product_name" maxlength="100" value="<?= e($form['product_name']) ?>" required>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="category_id">Category</label>
                <select class="form-select" id="category_id" name="category_id" required>
                    <option value="">-- choose --</option>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= (int) $c['category_id'] ?>" <?= (int) $form['category_id'] === (int) $c['category_id'] ? 'selected' : '' ?>>
                            <?= e($c['category_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-3">
                <label class="form-label" for="price">Price</label>
                <input type="number" step="0.01" min="0" class="form-control" id="price" name="price" value="<?= e($form['price']) ?>" required>
            </div>
            <div class="col-6 col-md-3">
                <label class="form-label" for="stock">Stock</label>
                <input type="number" min="0" class="form-control" id="stock" name="stock" value="<?= e($form['stock']) ?>" required>
            </div>
            <div class="col-6 col-md-3">
                <label class="form-label" for="size">Size</label>
                <input type="text" class="form-control" id="size" name="size" maxlength="20" value="<?= e($form['size']) ?>">
            </div>
            <div class="col-6 col-md-3">
                <label class="form-label" for="color">Color</label>
                <input type="text" class="form-control" id="color" name="color" maxlength="30" value="<?= e($form['color']) ?>">
            </div>
            <div class="col-12">
                <label class="form-label" for="description">Description</label>
                <textarea class="form-control" id="description" name="description" rows="2" maxlength="255"><?= e($form['description']) ?></textarea>
            </div>
            <div class="col-12">
                <button class="btn btn-brand" type="submit"><?= (int) $form['product_id'] > 0 ? 'Update product' : 'Add product' ?></button>
                <?php if ((int) $form['product_id'] > 0): ?>
                    <a class="btn btn-outline-secondary" href="<?= url('admin/products.php') ?>">Cancel</a>
                <?php endif; ?>
            </div>
        </form>
        <?php endif; ?>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="table-light">
                <tr><th>ID</th><th>Name</th><th>Category</th><th>Price</th><th>Stock</th><th>Size</th><th>Color</th><th style="width:150px">Actions</th></tr>
            </thead>
            <tbody>
            <?php if (!$products): ?>
                <tr><td colspan="8" class="text-center text-muted">No products yet.</td></tr>
            <?php endif; ?>
            <?php foreach ($products as $p): ?>
                <tr>
                    <td><?= (int) $p['product_id'] ?></td>
                    <td><?= e($p['product_name']) ?></td>
                    <td><?= e($p['category_name']) ?></td>
                    <td><?= money($p['price']) ?></td>
                    <td><?= (int) $p['stock'] === 0 ? '<span class="badge bg-danger">0</span>' : (int) $p['stock'] ?></td>
                    <td><?= e($p['size']) ?></td>
                    <td><?= e($p['color']) ?></td>
                    <td>
                        <div class="d-flex gap-1">
                            <a class="btn btn-sm btn-outline-brand" href="<?= url('admin/products.php?edit=' . (int) $p['product_id']) ?>">Edit</a>
                            <form method="post" data-confirm="Delete this product?">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="product_id" value="<?= (int) $p['product_id'] ?>">
                                <button class="btn btn-sm btn-outline-danger" type="submit">Delete</button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

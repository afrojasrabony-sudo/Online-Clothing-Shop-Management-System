<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();

$errors = [];
$form = ['category_id' => 0, 'category_name' => '', 'description' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'delete') {
        $id = (int) ($_POST['category_id'] ?? 0);
        try {
            $pdo->prepare('DELETE FROM categories WHERE category_id = ?')->execute([$id]);
            flash('success', 'Category deleted.');
        } catch (PDOException $ex) {
            flash('danger', 'This category still has products. Move or delete those products first.');
        }
        redirect('admin/categories.php');
    }

    if ($action === 'save') {
        $form['category_id']   = (int) ($_POST['category_id'] ?? 0);
        $form['category_name'] = clean($_POST['category_name'] ?? '');
        $form['description']   = clean($_POST['description'] ?? '');

        if ($form['category_name'] === '' || strlen($form['category_name']) > 50) {
            $errors[] = 'Category name is required (max 50 characters).';
        }
        if (strlen($form['description']) > 255) {
            $errors[] = 'Description must be 255 characters or less.';
        }
        if (!$errors) {
            $chk = $pdo->prepare('SELECT COUNT(*) FROM categories WHERE category_name = ? AND category_id <> ?');
            $chk->execute([$form['category_name'], $form['category_id']]);
            if ($chk->fetchColumn() > 0) {
                $errors[] = 'A category with this name already exists.';
            }
        }
        if (!$errors) {
            try {
                if ($form['category_id'] > 0) {
                    $pdo->prepare('UPDATE categories SET category_name = ?, description = ? WHERE category_id = ?')
                        ->execute([$form['category_name'], $form['description'], $form['category_id']]);
                    flash('success', 'Category updated.');
                } else {
                    $pdo->prepare('INSERT INTO categories (category_name, description) VALUES (?, ?)')
                        ->execute([$form['category_name'], $form['description']]);
                    flash('success', 'Category added.');
                }
                redirect('admin/categories.php');
            } catch (PDOException $ex) {
                $errors[] = 'Could not save the category.';
            }
        }
    }
} elseif (isset($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM categories WHERE category_id = ?');
    $stmt->execute([(int) $_GET['edit']]);
    $row = $stmt->fetch();
    if ($row) {
        $form = $row;
    }
}

$categories = $pdo->query("SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.category_id) AS product_count
                           FROM categories c ORDER BY c.category_name")->fetchAll();

$adminPage = 'categories';
$pageTitle = 'Manage Categories';
include __DIR__ . '/../includes/header.php';
?>

<h1 class="h3 mb-3">Manage Categories</h1>

<div class="card mb-4">
    <div class="card-body">
        <h2 class="h5"><?= (int) $form['category_id'] > 0 ? 'Edit category' : 'Add new category' ?></h2>
        <?php foreach ($errors as $err): ?>
            <div class="alert alert-danger py-2"><?= e($err) ?></div>
        <?php endforeach; ?>
        <form method="post" class="row g-3">
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="category_id" value="<?= (int) $form['category_id'] ?>">
            <div class="col-md-4">
                <label class="form-label" for="category_name">Name</label>
                <input type="text" class="form-control" id="category_name" name="category_name" maxlength="50" value="<?= e($form['category_name']) ?>" required>
            </div>
            <div class="col-md-8">
                <label class="form-label" for="description">Description</label>
                <input type="text" class="form-control" id="description" name="description" maxlength="255" value="<?= e($form['description']) ?>">
            </div>
            <div class="col-12">
                <button class="btn btn-brand" type="submit"><?= (int) $form['category_id'] > 0 ? 'Update category' : 'Add category' ?></button>
                <?php if ((int) $form['category_id'] > 0): ?>
                    <a class="btn btn-outline-secondary" href="<?= url('admin/categories.php') ?>">Cancel</a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="table-light"><tr><th>ID</th><th>Name</th><th>Description</th><th>Products</th><th style="width:150px">Actions</th></tr></thead>
            <tbody>
            <?php if (!$categories): ?>
                <tr><td colspan="5" class="text-center text-muted">No categories yet.</td></tr>
            <?php endif; ?>
            <?php foreach ($categories as $c): ?>
                <tr>
                    <td><?= (int) $c['category_id'] ?></td>
                    <td><?= e($c['category_name']) ?></td>
                    <td><?= e($c['description']) ?></td>
                    <td><?= (int) $c['product_count'] ?></td>
                    <td>
                        <div class="d-flex gap-1">
                            <a class="btn btn-sm btn-outline-brand" href="<?= url('admin/categories.php?edit=' . (int) $c['category_id']) ?>">Edit</a>
                            <form method="post" data-confirm="Delete this category?">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="category_id" value="<?= (int) $c['category_id'] ?>">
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

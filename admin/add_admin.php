<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();

$errors = [];
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = clean($_POST['username'] ?? '');
    $password = (string) ($_POST['password'] ?? '');
    $confirm  = (string) ($_POST['confirm_password'] ?? '');

    if (!preg_match('/^[A-Za-z0-9_]{3,50}$/', $username)) {
        $errors[] = 'Username must be 3-50 characters (letters, numbers, underscore).';
    }
    if (strlen($password) < 6) {
        $errors[] = 'Password must be at least 6 characters.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Passwords do not match.';
    }
    if (!$errors) {
        $chk = $pdo->prepare('SELECT COUNT(*) FROM users WHERE username = ?');
        $chk->execute([$username]);
        if ($chk->fetchColumn() > 0) {
            $errors[] = 'That username is already taken.';
        }
    }
    if (!$errors) {
        $pdo->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, 'admin')")
            ->execute([$username, password_hash($password, PASSWORD_DEFAULT)]);
        flash('success', 'New admin "' . $username . '" created.');
        redirect('admin/add_admin.php');
    }
}

$admins = $pdo->query("SELECT user_id, username FROM users WHERE role = 'admin' ORDER BY user_id")->fetchAll();

$adminPage = 'admins';
$pageTitle = 'Add Admin';
include __DIR__ . '/../includes/header.php';
?>

<h1 class="h3 mb-3">Admin accounts</h1>

<div class="row g-4">
    <div class="col-md-6">
        <div class="card">
            <div class="card-body">
                <h2 class="h5">Add a new admin</h2>
                <?php foreach ($errors as $err): ?>
                    <div class="alert alert-danger py-2"><?= e($err) ?></div>
                <?php endforeach; ?>
                <form method="post">
                    <div class="mb-3">
                        <label class="form-label" for="username">Username</label>
                        <input type="text" class="form-control" id="username" name="username" value="<?= e($username) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="password">Password (min 6 characters)</label>
                        <input type="password" class="form-control" id="password" name="password" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="confirm_password">Confirm password</label>
                        <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                    </div>
                    <button class="btn btn-brand" type="submit">Create admin</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card">
            <div class="card-header bg-white fw-semibold">Current admins</div>
            <ul class="list-group list-group-flush">
                <?php foreach ($admins as $a): ?>
                    <li class="list-group-item"><?= e($a['username']) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

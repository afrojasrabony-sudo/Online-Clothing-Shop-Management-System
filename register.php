<?php
require_once __DIR__ . '/includes/functions.php';

if (is_logged_in()) {
    redirect('index.php');
}

$errors = [];
$old = ['username' => '', 'customer_name' => '', 'email' => '', 'phone' => '', 'address' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($old as $key => $unused) {
        $old[$key] = clean($_POST[$key] ?? '');
    }
    $password = (string) ($_POST['password'] ?? '');
    $confirm  = (string) ($_POST['confirm_password'] ?? '');

    if (!preg_match('/^[A-Za-z0-9_]{3,50}$/', $old['username'])) {
        $errors[] = 'Username must be 3-50 characters (letters, numbers, underscore).';
    }
    if ($old['customer_name'] === '' || strlen($old['customer_name']) > 100) {
        $errors[] = 'Full name is required (max 100 characters).';
    }
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL) || strlen($old['email']) > 100) {
        $errors[] = 'Please enter a valid email address.';
    }
    if (!preg_match('/^[0-9+\-\s]{7,20}$/', $old['phone'])) {
        $errors[] = 'Please enter a valid phone number (7-20 digits).';
    }
    if ($old['address'] === '' || strlen($old['address']) > 255) {
        $errors[] = 'Address is required (max 255 characters).';
    }
    if (strlen($password) < 6) {
        $errors[] = 'Password must be at least 6 characters.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Passwords do not match.';
    }

    if (!$errors) {
        $chk = $pdo->prepare('SELECT COUNT(*) FROM users WHERE username = ?');
        $chk->execute([$old['username']]);
        if ($chk->fetchColumn() > 0) {
            $errors[] = 'That username is already taken.';
        }
        $chk = $pdo->prepare('SELECT COUNT(*) FROM customers WHERE email = ?');
        $chk->execute([$old['email']]);
        if ($chk->fetchColumn() > 0) {
            $errors[] = 'That email is already registered.';
        }
    }

    if (!$errors) {
        try {
            $pdo->beginTransaction();
            $pdo->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, 'customer')")
                ->execute([$old['username'], password_hash($password, PASSWORD_DEFAULT)]);
            $userId = $pdo->lastInsertId();
            $pdo->prepare('INSERT INTO customers (user_id, customer_name, email, phone, address) VALUES (?, ?, ?, ?, ?)')
                ->execute([$userId, $old['customer_name'], $old['email'], $old['phone'], $old['address']]);
            $pdo->commit();
            flash('success', 'Registration successful! Please log in.');
            redirect('login.php');
        } catch (PDOException $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = 'Could not create your account. Please try again.';
        }
    }
}

$pageTitle = 'Register';
include __DIR__ . '/includes/header.php';
?>

<div class="card auth-card">
    <div class="card-body p-4">
        <h1 class="h4 mb-3">Create a customer account</h1>
        <?php foreach ($errors as $err): ?>
            <div class="alert alert-danger py-2"><?= e($err) ?></div>
        <?php endforeach; ?>
        <form method="post" novalidate>
            <div class="mb-3">
                <label class="form-label" for="username">Username</label>
                <input type="text" class="form-control" id="username" name="username" value="<?= e($old['username']) ?>" required>
            </div>
            <div class="mb-3">
                <label class="form-label" for="customer_name">Full name</label>
                <input type="text" class="form-control" id="customer_name" name="customer_name" value="<?= e($old['customer_name']) ?>" required>
            </div>
            <div class="mb-3">
                <label class="form-label" for="email">Email</label>
                <input type="email" class="form-control" id="email" name="email" value="<?= e($old['email']) ?>" required>
            </div>
            <div class="mb-3">
                <label class="form-label" for="phone">Phone</label>
                <input type="text" class="form-control" id="phone" name="phone" value="<?= e($old['phone']) ?>" required>
            </div>
            <div class="mb-3">
                <label class="form-label" for="address">Address</label>
                <textarea class="form-control" id="address" name="address" rows="2" required><?= e($old['address']) ?></textarea>
            </div>
            <div class="mb-3">
                <label class="form-label" for="password">Password (min 6 characters)</label>
                <input type="password" class="form-control" id="password" name="password" required>
            </div>
            <div class="mb-3">
                <label class="form-label" for="confirm_password">Confirm password</label>
                <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
            </div>
            <button class="btn btn-brand w-100" type="submit">Register</button>
        </form>
        <p class="text-center mt-3 mb-0">Already have an account? <a href="<?= url('login.php') ?>">Login</a></p>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>

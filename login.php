<?php
require_once __DIR__ . '/includes/functions.php';

if (is_logged_in()) {
    redirect(is_admin() ? 'admin/index.php' : 'index.php');
}

$error = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = clean($_POST['username'] ?? '');
    $password = (string) ($_POST['password'] ?? '');

    if ($username === '' || $password === '') {
        $error = 'Please enter your username and password.';
    } else {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE username = ?');
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user_id']     = (int) $user['user_id'];
            $_SESSION['username']    = $user['username'];
            $_SESSION['role']        = $user['role'];
            $_SESSION['customer_id'] = null;

            if ($user['role'] === 'customer') {
                $c = $pdo->prepare('SELECT customer_id FROM customers WHERE user_id = ?');
                $c->execute([$user['user_id']]);
                $cid = $c->fetchColumn();
                $_SESSION['customer_id'] = $cid ? (int) $cid : null;
            }

            flash('success', 'Welcome back, ' . $user['username'] . '!');
            redirect($user['role'] === 'admin' ? 'admin/index.php' : 'index.php');
        } else {
            $error = 'Wrong username or password.';
        }
    }
}

$pageTitle = 'Login';
include __DIR__ . '/includes/header.php';
?>

<div class="card auth-card">
    <div class="card-body p-4">
        <h1 class="h4 mb-3">Login</h1>
        <?php if ($error !== ''): ?>
            <div class="alert alert-danger py-2"><?= e($error) ?></div>
        <?php endif; ?>
        <form method="post">
            <div class="mb-3">
                <label class="form-label" for="username">Username</label>
                <input type="text" class="form-control" id="username" name="username" value="<?= e($username) ?>" required autofocus>
            </div>
            <div class="mb-3">
                <label class="form-label" for="password">Password</label>
                <input type="password" class="form-control" id="password" name="password" required>
            </div>
            <button class="btn btn-brand w-100" type="submit">Login</button>
        </form>
        <p class="text-center mt-3 mb-0">New here? <a href="<?= url('register.php') ?>">Create an account</a></p>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>

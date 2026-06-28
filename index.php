<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/auth.php';

if (isLoggedIn()) {
   
    $redirectUrl = match($_SESSION['role'] ?? '') {
        'admin' => APP_URL . '/admin/dashboard.php',
        'officer' => APP_URL . '/officer/dashboard.php',
        'applicant' => APP_URL . '/applicant/dashboard.php',
        default => APP_URL . '/index.php',
    };
    header('Location: ' . $redirectUrl);

    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    if (empty($username) || empty($password)) {
        $error = 'Please enter username and password.';
    } else {
        require_once __DIR__ . '/config/database.php';
        $stmt = $pdo->prepare('SELECT id, username, password_hash, full_name, role FROM users WHERE username = ?');
        $stmt->execute([$username]);
        $user = $stmt->fetch();
        if ($user && password_verify($password, $user['password_hash'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role'] = $user['role'];
            $redirectUrl = match($user['role']) {
                'admin' => APP_URL . '/admin/dashboard.php',
                'officer' => APP_URL . '/officer/dashboard.php',
                'applicant' => APP_URL . '/applicant/dashboard.php',
                default => APP_URL . '/index.php',
            };
            header('Location: ' . $redirectUrl);
            exit;
        }
        $error = 'Invalid username or password.';
    }
}

$pageTitle = 'Login - ' . APP_NAME;
require_once __DIR__ . '/includes/header.php';
?>

<div class="card auth-card">
    <h1 class="page-title">Sign in</h1>
    <?php if ($error): ?>
        <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <form method="post" action="">
        <div class="form-group">
            <label for="username">Username</label>
            <input type="text" id="username" name="username" required autofocus value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">
        </div>
        <div class="form-group">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" required>
        </div>
        <button type="submit" class="btn btn-primary btn-block">Login</button>
    </form>
    <p class="login-hint">
        Not registered yet?
        <a href="<?= APP_URL ?>/register.php" style="color: var(--primary); text-decoration: none;">Create account</a>
    </p>
    
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

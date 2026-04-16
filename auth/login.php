<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../helpers/functions.php';

if (isLoggedIn()) {
    redirect('/index.php');
}

$error = '';
$success = $_GET['success'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (empty($username) || empty($password)) {
        $error = 'All fields are required.';
        return;
    }

    if (empty($error)) {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user'] = [
                'id' => $user['id'],
                'username' => $user['username'],
                'role' => $user['role']
            ];
            if ($user['role'] === 'admin') {
                redirect('/admin/dashboard.php?login_success=1');
            } else {
                redirect('/customer/dashboard.php?login_success=1');
            }
        } else {
            $error = 'Invalid username or password.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | E-ticketing-Imanuel</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/css/style.css">
    <script src="<?= BASE_URL ?>/js/main.js" defer></script>
</head>
<body class="auth-shell">
    <div class="auth-card">
        <div class="auth-brand">
            <span class="auth-logo">ET</span>
            <div>
                <h1>E-ticketing-Imanuel</h1>
                <p>Login</p>
            </div>
        </div>

        <?php if ($error): ?>
            <div class="error-box hidden"><?= htmlspecialchars($error); ?></div>
        <?php endif; ?>
        <?php if (!empty($success)): ?>
            <div class="notice hidden"><?= htmlspecialchars($success); ?></div>
        <?php endif; ?>

        <form action="" method="post">
            <div class="form-field">
                <label for="username">Username</label>
                <input type="text" name="username" id="username" placeholder="Enter your username" required>
            </div>

<div class="form-field input-group">
                <label for="password">Password</label>
                <input type="password" name="password" id="password" placeholder="Enter your password" required>
                <div class="password-action">
                    <button type="button" class="toggle-password" data-target="password" data-show-icon="<?= BASE_URL ?>/images/eye.png" data-hide-icon="<?= BASE_URL ?>/images/hidden.png" aria-label="Show password">
                        <img src="<?= BASE_URL ?>/images/hidden.png" alt="Show password" width="24" height="24">
                    </button>
                </div>
            </div>

            <div class="button-group">
                <button type="submit" class="primary">Login</button>
                <a href="<?= BASE_URL ?>/auth/signup.php" class="button-link">Create new account</a>
            </div>
        </form>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            if (<?= $error ? 'true' : 'false' ?>) {
                window.showErrorModal('Login Failed', '<?= htmlspecialchars(str_replace("'", "\\'", $error)); ?>');
            }
        });
    </script>
</body>
</html>
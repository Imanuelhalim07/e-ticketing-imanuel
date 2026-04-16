<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../helpers/functions.php';

if (isLoggedIn()) {
    redirect('/index.php');
}

ensureColumnExists($pdo, 'users', 'no_ktp', 'VARCHAR(50) NOT NULL DEFAULT ""');

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $no_handphone = trim($_POST['no_handphone'] ?? '');
    $no_ktp = trim($_POST['no_ktp'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $confirmPassword = trim($_POST['confirm_password'] ?? '');

    if (empty($username) || empty($email) || empty($no_handphone) || empty($no_ktp) || empty($password) || empty($confirmPassword)) {
        $error = 'All fields are required.';
    } elseif (!preg_match('/@gmail\.com$/i', $email)) {
        $error = 'Email tidak valid. Gunakan email @gmail.com';
    } elseif (!ctype_digit($no_handphone)) {
        $error = 'No Handphone hanya boleh berisi angka.';
    } elseif (!ctype_digit($no_ktp)) {
        $error = 'Nomor KTP hanya boleh berisi angka.';
    } elseif ($password !== $confirmPassword) {
        $error = 'Password dan konfirmasi tidak cocok.';
    }

    if (empty($error)) {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->execute([$username]);
        if ($stmt->fetch()) {
            $error = 'Username is already taken.';
        }
    }

    if (empty($error)) {
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (username, email, no_handphone, no_ktp, password) VALUES (:username, :email, :no_handphone, :no_ktp, :password)");
        $success = $stmt->execute(
            [
                'username' => $username,
                'email' => $email,
                'no_handphone' => $no_handphone,
                'no_ktp' => $no_ktp,
                'password' => $hashedPassword
            ]
        );

        if ($success) {
            redirect('/auth/login.php?success=' . urlencode('Registrasi berhasil. Silakan login.'));
        } else {
            $error = 'Failed to create account. Please try again.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign Up | E-ticketing</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/css/style.css">
    <script src="<?= BASE_URL ?>/js/main.js" defer></script>
</head>
<body class="auth-shell">
    <div class="auth-card">
        <div class="auth-brand">
            <span class="auth-logo">ET</span>
            <div>
                <h1>E-Ticketing-Imanuel</h1>
                <p>Register</p>
            </div>
        </div>

        <?php if ($error): ?>
            <div class="error-box hidden"><?= htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form action="" method="post" id="sign_up_form">
            <div class="form-field">
                <label for="username">Username</label>
                <input type="text" name="username" id="username" placeholder="Enter your username" required>
            </div>

            <div class="form-field">
                <label for="email">Email</label>
                <input type="email" name="email" id="email" placeholder="Enter your email" required>
            </div>

            <div class="form-field">
                <label for="no_handphone">No Handphone</label>
                <input type="tel" name="no_handphone" id="no_handphone" placeholder="Enter your phone number" required pattern="[0-9]+" title="Hanya angka" oninput="this.value = this.value.replace(/[^0-9]/g, '')">
            </div>

            <div class="form-field">
                <label for="no_ktp">Nomor KTP</label>
                <input type="text" name="no_ktp" id="no_ktp" placeholder="Enter your KTP number" required pattern="[0-9]+" title="Hanya angka" oninput="this.value = this.value.replace(/[^0-9]/g, '')">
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

            <div class="form-field input-group">
                <label for="confirm_password">Confirm Password</label>
                <input type="password" name="confirm_password" id="confirm_password" placeholder="Repeat password" required>
                <div class="password-action">
                    <button type="button" class="toggle-password" data-target="confirm_password" data-show-icon="<?= BASE_URL ?>/images/eye.png" data-hide-icon="<?= BASE_URL ?>/images/hidden.png" aria-label="Show password">
                        <img src="<?= BASE_URL ?>/images/hidden.png" alt="Show password" width="24" height="24">
                    </button>
                </div>
            </div>

            <div class="button-group">
                <button type="submit" class="primary">Sign Up</button>
                <a href="<?= BASE_URL ?>/auth/login.php" class="button-link">Already have an account?</a>
            </div>
        </form>
    </div>

    <script>
        const password = document.getElementById('password');
        const confirmPassword = document.getElementById('confirm_password');

        function validatePassword() {
            if (password.value !== confirmPassword.value) {
                confirmPassword.setCustomValidity("Passwords Don't Match");
            } else {
                confirmPassword.setCustomValidity('');
            }
        }

        password.onchange = validatePassword;
        confirmPassword.onkeyup = validatePassword;

        document.addEventListener('DOMContentLoaded', function () {
            if (<?= $error ? 'true' : 'false' ?>) {
                window.showErrorModal('Registration Failed', '<?= htmlspecialchars(str_replace("'", "\\'", $error)); ?>');
            }
        });
    </script>
</body>
</html>
<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../helpers/functions.php';

if (!isCustomer()) {
    redirect('/index.php');
}

ensureColumnExists($pdo, 'users', 'no_ktp', 'VARCHAR(50) NOT NULL DEFAULT ""');

$username = $_SESSION['user']['username'] ?? null;
$user_id = $_SESSION['user']['id'] ?? null;

// Fetch current user data
$currentUser = $pdo->prepare("SELECT * FROM users WHERE id = :id");
$currentUser->execute([':id' => $user_id]);
$currentUser = $currentUser->fetch();

$error = '';
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'update_profile') {
        $new_username = trim($_POST['new_username'] ?? '');
        $new_email = trim($_POST['new_email'] ?? '');
        $new_phone = trim($_POST['new_no_handphone'] ?? '');
        $new_ktp = trim($_POST['new_no_ktp'] ?? '');

        if (!$new_username) {
            $error = 'Username tidak boleh kosong.';
        } elseif ($new_email && !preg_match('/@gmail\.com$/i', $new_email)) {
            $error = 'Email tidak valid. Gunakan email @gmail.com';
        } elseif ($new_phone && !ctype_digit($new_phone)) {
            $error = 'No Handphone hanya boleh berisi angka.';
        } elseif ($new_ktp && !ctype_digit($new_ktp)) {
            $error = 'Nomor KTP hanya boleh berisi angka.';
        } else {
            try {
                $stmt = $pdo->prepare("UPDATE users SET username = :username, email = :email, no_handphone = :phone, no_ktp = :ktp WHERE id = :id");
                $stmt->execute([
                    ':username' => $new_username,
                    ':email' => $new_email,
                    ':phone' => $new_phone,
                    ':ktp' => $new_ktp,
                    ':id' => $user_id
                ]);
                $_SESSION['user']['username'] = $new_username;
                $username = $new_username;
                $currentUser['email'] = $new_email;
                $currentUser['no_handphone'] = $new_phone;
                $success = true;
            } catch (Exception $e) {
                $error = 'Gagal mengubah profil: ' . $e->getMessage();
            }
        }
    } elseif ($action === 'update_password') {
        $old_password = $_POST['old_password'] ?? '';
        $new_password = trim($_POST['new_password'] ?? '');
        $confirm_password = trim($_POST['confirm_password'] ?? '');

        if (!$old_password || !$new_password || !$confirm_password) {
            $error = 'Semua field password harus diisi.';
        } elseif ($new_password !== $confirm_password) {
            $error = 'Password baru tidak cocok.';
        } elseif (strlen($new_password) < 6) {
            $error = 'Password minimal 6 karakter.';
        } else {
            $stmt = $pdo->prepare("SELECT password FROM users WHERE id = :id");
            $stmt->execute([':id' => $user_id]);
            $user = $stmt->fetch();

            if (!password_verify($old_password, $user['password'])) {
                $error = 'Password lama tidak sesuai.';
            } else {
                try {
                    $hashed_password = password_hash($new_password, PASSWORD_BCRYPT);
                    $stmt = $pdo->prepare("UPDATE users SET password = :password WHERE id = :id");
                    $stmt->execute([
                        ':password' => $hashed_password,
                        ':id' => $user_id
                    ]);
                    $success = true;
                } catch (Exception $e) {
                    $error = 'Gagal mengubah password: ' . $e->getMessage();
                }
            }
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Saya | E-Ticketing</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/css/style.css">
    <script src="<?= BASE_URL ?>/js/main.js" defer></script>
</head>
<body class="app-shell">
    <div class="page-shell">
        <div class="customer-layout">
            <aside class="sidebar">
                <div class="brand">
                    <span class="brand-logo">ET</span>
                    <div>
                        <h2>E-Ticketing-Imanuel</h2>
                    </div>
                </div>
                <div class="nav-section">
                    <p>Main Navigation</p>
                    <ul class="nav-list">
                        <li class="nav-item"><a href="<?= BASE_URL ?>/customer/dashboard.php">Dashboard</a></li>
                        <li class="nav-item"><a href="<?= BASE_URL ?>/customer/flights/search.php">Cari Penerbangan</a></li>
                        <li class="nav-item"><a href="<?= BASE_URL ?>/customer/tickets/history.php">Riwayat Transaksi</a></li>
                        <li class="nav-item"><a href="<?= BASE_URL ?>/customer/profile.php" class="active">Profil Saya</a></li>
                    </ul>
                </div>
                <div class="logout-section">
                    <a href="<?= BASE_URL ?>/auth/logout.php" class="button-link logout-button">Logout</a>
                </div>
            </aside>
            <main>
                <header class="page-heading">
                    <div>
                        <h1>Profil Saya</h1>
                        <p class="page-subtitle">Kelola informasi akun Anda.</p>
                    </div>
                </header>

                <?php if ($error): ?>
                    <div class="error-box hidden"><?= htmlspecialchars($error); ?></div>
                <?php endif; ?>
                <?php if ($success): ?>
                    <div class="notice hidden">Perubahan berhasil disimpan.</div>
                <?php endif; ?>

                <div class="profile-grid">
                    <section class="card section-card">
                        <h3>Ubah Profil</h3>
                        <form action="" method="post">
                            <input type="hidden" name="action" value="update_profile">
                            <div class="form-group">
                                <label for="new_username">Username *</label>
                                <input type="text" name="new_username" id="new_username" value="<?= htmlspecialchars($currentUser['username'] ?? ''); ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="new_email">Email *</label>
                                <input type="email" name="new_email" id="new_email" value="<?= htmlspecialchars($currentUser['email'] ?? ''); ?>" placeholder="contoh@gmail.com">
                            </div>
                            <div class="form-group">
                                <label for="new_no_handphone">No Handphone *</label>
                                <input type="tel" name="new_no_handphone" id="new_no_handphone" value="<?= htmlspecialchars($currentUser['no_handphone'] ?? ''); ?>" placeholder="08xxxxxxxxxx" pattern="[0-9]+" title="Hanya angka" oninput="this.value = this.value.replace(/[^0-9]/g, '')">
                            </div>
                            <div class="form-group">
                                <label for="new_no_ktp">Nomor KTP *</label>
                                <input type="text" name="new_no_ktp" id="new_no_ktp" value="<?= htmlspecialchars($currentUser['no_ktp'] ?? ''); ?>" placeholder="Masukkan nomor KTP" pattern="[0-9]+" title="Hanya angka" oninput="this.value = this.value.replace(/[^0-9]/g, '')">
                            </div>
                            <div class="form-actions">
                                <button type="submit" class="button">Simpan Profil</button>
                            </div>
                        </form>
                    </section>

                    <section class="card section-card">
                        <h3>Ubah Password</h3>
                        <form action="" method="post">
                            <input type="hidden" name="action" value="update_password">
                            <div class="form-group">
                                <label for="old_password">Password Lama *</label>
                                <input type="password" name="old_password" id="old_password" required>
                            </div>
                            <div class="form-group">
                                <label for="new_password">Password Baru *</label>
                                <input type="password" name="new_password" id="new_password" required placeholder="Minimal 6 karakter">
                            </div>
                            <div class="form-group">
                                <label for="confirm_password">Konfirmasi Password *</label>
                                <input type="password" name="confirm_password" id="confirm_password" required>
                            </div>
                            <div class="form-actions">
                                <button type="submit" class="button">Ubah Password</button>
                            </div>
                        </form>
                    </section>
                </div>
            </main>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            if ('<?= htmlspecialchars($error); ?>') {
                window.showErrorModal('Error', '<?= htmlspecialchars($error); ?>');
            }
            if (<?= $success ? 'true' : 'false'; ?>) {
                window.showSuccessModal('Success', 'Perubahan berhasil disimpan.');
            }
        });
    </script>
</body>
</html>

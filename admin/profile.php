<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../helpers/functions.php';

if (!isAdmin()) {
    redirect('/index.php');
}

ensureColumnExists($pdo, 'users', 'no_ktp', 'VARCHAR(50) NOT NULL DEFAULT ""');

$user_id = $_SESSION['user']['id'] ?? null;
$username = $_SESSION['user']['username'] ?? null;

// Fetch current admin data
$currentUser = $pdo->prepare("SELECT * FROM users WHERE id = :id");
$currentUser->execute([':id' => $user_id]);
$currentUser = $currentUser->fetch();

$error = '';
$success = false;

// Fetch all users
$users = $pdo->query("SELECT * FROM users ORDER BY created_at DESC")->fetchAll();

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
                $currentUser['no_ktp'] = $new_ktp;
                $success = true;
            } catch (Exception $e) {
                $error = 'Gagal mengubah profil: ' . $e->getMessage();
            }
        }
    } elseif ($action === 'update_user') {
        $edit_user_id = intval($_POST['edit_user_id'] ?? 0);
        $edit_username = trim($_POST['edit_username'] ?? '');
        $edit_email = trim($_POST['edit_email'] ?? '');
        $edit_phone = trim($_POST['edit_no_handphone'] ?? '');
        $edit_ktp = trim($_POST['edit_no_ktp'] ?? '');

        if (!$edit_username) {
            $error = 'Username tidak boleh kosong.';
        } elseif ($edit_email && !preg_match('/@gmail\.com$/i', $edit_email)) {
            $error = 'Email tidak valid. Gunakan email @gmail.com';
        } elseif ($edit_phone && $edit_phone !== '' && !ctype_digit($edit_phone)) {
            $error = 'No Handphone hanya boleh berisi angka.';
        } elseif ($edit_ktp && $edit_ktp !== '' && !ctype_digit($edit_ktp)) {
            $error = 'Nomor KTP hanya boleh berisi angka.';
        } else {
            try {
                $stmt = $pdo->prepare("UPDATE users SET username = :username, email = :email, no_handphone = :phone, no_ktp = :ktp WHERE id = :id");
                $stmt->execute([
                    ':username' => $edit_username,
                    ':email' => $edit_email,
                    ':phone' => $edit_phone,
                    ':ktp' => $edit_ktp,
                    ':id' => $edit_user_id
                ]);
                $success = true;
                // Refresh user list
                $users = $pdo->query("SELECT * FROM users ORDER BY created_at DESC")->fetchAll();
            } catch (Exception $e) {
                $error = 'Gagal mengubah data user: ' . $e->getMessage();
            }
        }
    } elseif ($action === 'delete_user') {
        $delete_user_id = intval($_POST['delete_user_id'] ?? 0);
        if (!$delete_user_id) {
            $error = 'ID user tidak valid.';
        } elseif ($delete_user_id === $user_id) {
            $error = 'Anda tidak dapat menghapus akun yang sedang digunakan.';
        } else {
            try {
                $stmt = $pdo->prepare("DELETE FROM users WHERE id = :id");
                $stmt->execute([':id' => $delete_user_id]);
                $success = true;
                $users = $pdo->query("SELECT * FROM users ORDER BY created_at DESC")->fetchAll();
            } catch (Exception $e) {
                $error = 'Gagal menghapus user: ' . $e->getMessage();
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
                    $hashed = password_hash($new_password, PASSWORD_BCRYPT);
                    $stmt = $pdo->prepare("UPDATE users SET password = :password WHERE id = :id");
                    $stmt->execute([':password' => $hashed, ':id' => $user_id]);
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
    <title>Profil Admin | E-Ticketing</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/css/style.css">
    <script src="<?= BASE_URL ?>/js/main.js" defer></script>
</head>
<body class="app-shell">
    <div class="page-shell">
        <div class="admin-layout">
            <aside class="sidebar">
                <div class="brand">
                    <span class="brand-logo">ET</span>
                    <div><h2>E-Ticketing-Imanuel</h2></div>
                </div>
                <div class="nav-section">
                    <p>Navigasi Utama</p>
                    <ul class="nav-list">
                        <li class="nav-item"><a href="<?= BASE_URL ?>/admin/dashboard.php">Dashboard</a></li>
                        <li class="nav-item"><a href="<?= BASE_URL ?>/admin/airports/index.php">Daftar Bandara</a></li>
                        <li class="nav-item"><a href="<?= BASE_URL ?>/admin/airlines/index.php">Daftar Maskapai</a></li>
                        <li class="nav-item"><a href="<?= BASE_URL ?>/admin/flights/index.php">Jadwal Penerbangan</a></li>
                        <li class="nav-item"><a href="<?= BASE_URL ?>/admin/transactions/all.php">Riwayat Pembayaran</a></li>
                        <li class="nav-item"><a href="<?= BASE_URL ?>/admin/reports/sales.php">Laporan Penjualan</a></li>
                        <li class="nav-item"><a href="<?= BASE_URL ?>/admin/profile.php" class="active">Profil Admin</a></li>
                    </ul>
                </div>
                <div class="logout-section">
                    <a href="<?= BASE_URL ?>/auth/logout.php" class="button-link logout-button">Logout</a>
                </div>
            </aside>
            <main>
                <header class="page-heading">
                    <div>
                        <h1>Profil Admin</h1>
                        <p class="page-subtitle">Kelola akun admin dan data pengguna.</p>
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
                        <h3>Ubah Profil Admin</h3>
                        <form action="" method="post">
                            <input type="hidden" name="action" value="update_profile">
                            <div class="form-group">
                                <label for="new_username">Username *</label>
                                <input type="text" name="new_username" id="new_username" value="<?= htmlspecialchars($currentUser['username'] ?? ''); ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="new_email">Email</label>
                                <input type="email" name="new_email" id="new_email" value="<?= htmlspecialchars($currentUser['email'] ?? ''); ?>" placeholder="contoh@gmail.com">
                            </div>
                            <div class="form-group">
                                <label for="new_no_handphone">No Handphone</label>
                                <input type="tel" name="new_no_handphone" id="new_no_handphone" value="<?= htmlspecialchars($currentUser['no_handphone'] ?? ''); ?>" pattern="[0-9]+" title="Hanya angka" oninput="this.value = this.value.replace(/[^0-9]/g, '')">
                            </div>
                            <div class="form-group">
                                <label for="new_no_ktp">Nomor KTP</label>
                                <input type="text" name="new_no_ktp" id="new_no_ktp" value="<?= htmlspecialchars($currentUser['no_ktp'] ?? ''); ?>" pattern="[0-9]+" title="Hanya angka" oninput="this.value = this.value.replace(/[^0-9]/g, '')">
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

                <section class="card section-card" style="margin-top: 24px;">
                    <h3>Kelola Data Users</h3>
                    <div class="table-card">
                        <table>
                            <thead>
                                <tr>
                                    <th>ID</th>
                            <th>Username</th>
                            <th>Email</th>
                            <th>No Handphone</th>
                            <th>Nomor KTP</th>
                            <th>Role</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $u): ?>
                            <tr>
                                <td><?= $u['id']; ?></td>
                                <td><?= htmlspecialchars($u['username']); ?></td>
                                <td><?= htmlspecialchars($u['email'] ?? '-'); ?></td>
                                <td><?= htmlspecialchars($u['no_handphone'] ?? '-'); ?></td>
                                <td><?= htmlspecialchars($u['no_ktp'] ?? '-'); ?></td>
                                <td><?= htmlspecialchars($u['role']); ?></td>
                                <td class="table-actions">
                                            <button type="button" class="button-link" onclick="editUser(<?= $u['id']; ?>, <?= json_encode($u['username']); ?>, <?= json_encode($u['email'] ?? ''); ?>, <?= json_encode($u['no_handphone'] ?? ''); ?>, <?= json_encode($u['no_ktp'] ?? ''); ?>)">Edit</button>
                                            <?php if ($u['id'] !== $user_id): ?>
                                                <form action="" method="post" onsubmit="return confirm('Hapus user ini?');">
                                                    <input type="hidden" name="action" value="delete_user">
                                                    <input type="hidden" name="delete_user_id" value="<?= $u['id']; ?>">
                                                    <button type="submit" class="button-secondary">Delete</button>
                                                </form>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </section>

                <!-- Edit User Modal -->
                <div id="editUserModal" style="display:none; position:fixed; top:0; left:0; right:0; bottom:0; background:rgba(0,0,0,0.5); z-index:1000; align-items:center; justify-content:center;">
                    <div class="card" style="width: min(500px, 90%); margin:auto; margin-top:10vh;">
                        <h3>Edit User</h3>
                        <form action="" method="post">
                            <input type="hidden" name="action" value="update_user">
                            <input type="hidden" name="edit_user_id" id="edit_user_id">
                            <div class="form-group">
                                <label for="edit_username">Username *</label>
                                <input type="text" name="edit_username" id="edit_username" required>
                            </div>
                            <div class="form-group">
                                <label for="edit_email">Email</label>
                                <input type="email" name="edit_email" id="edit_email" placeholder="contoh@gmail.com">
                            </div>
                            <div class="form-group">
                                <label for="edit_no_handphone">No Handphone</label>
                                <input type="tel" name="edit_no_handphone" id="edit_no_handphone" pattern="[0-9]+" title="Hanya angka" oninput="this.value = this.value.replace(/[^0-9]/g, '')">
                            </div>
                            <div class="form-group">
                                <label for="edit_no_ktp">Nomor KTP</label>
                                <input type="text" name="edit_no_ktp" id="edit_no_ktp" pattern="[0-9]+" title="Hanya angka" oninput="this.value = this.value.replace(/[^0-9]/g, '')">
                            </div>
                            <div class="form-actions">
                                <button type="submit" class="button">Simpan</button>
                                <button type="button" class="button-secondary" onclick="closeEditModal()">Batal</button>
                            </div>
                        </form>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script>
        function editUser(id, username, email, phone, ktp) {
            document.getElementById('edit_user_id').value = id;
            document.getElementById('edit_username').value = username;
            document.getElementById('edit_email').value = email;
            document.getElementById('edit_no_handphone').value = phone;
            document.getElementById('edit_no_ktp').value = ktp;
            document.getElementById('editUserModal').style.display = 'flex';
        }
        function closeEditModal() {
            document.getElementById('editUserModal').style.display = 'none';
        }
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
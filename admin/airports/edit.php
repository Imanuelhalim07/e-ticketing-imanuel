<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../helpers/functions.php';

if (!isAdmin()) {
    redirect('/index.php');
}

$id = $_GET['id'] ?? null;
if (!$id) {
    redirect('/admin/airports/index.php');
}

$airport = $pdo->prepare("SELECT * FROM airports WHERE id = :id");
$airport->execute([':id' => $id]);
$airport = $airport->fetch();

if (!$airport) {
    redirect('/admin/airports/index.php?error=Bandara tidak ditemukan');
}

$error = '';
$success = false;

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $airport_code = trim($_POST['airport_code'] ?? '');
    $airport_name = trim($_POST['airport_name'] ?? '');
    $city = trim($_POST['city'] ?? '');

    if (!$airport_code || !$airport_name || !$city) {
        $error = 'Semua field harus diisi!';
    } else {
        try {
            $stmt = $pdo->prepare("UPDATE airports SET airport_code = :code, airport_name = :name, city = :city WHERE id = :id");
            $stmt->execute([
                ':code' => $airport_code,
                ':name' => $airport_name,
                ':city' => $city,
                ':id' => $id
            ]);
            $success = true;
        } catch (Exception $e) {
            $error = 'Gagal mengubah bandara: ' . $e->getMessage();
        }
    }
}

if ($success) {
    redirect('/admin/airports/index.php?success=Bandara berhasil diperbarui');
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Bandara | E-Ticketing</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/css/style.css">
    <script src="<?= BASE_URL ?>/js/main.js" defer></script>
</head>
<body class="app-shell">
    <div class="page-shell">
        <div class="admin-layout">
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
                        <li class="nav-item"><a href="<?= BASE_URL ?>/admin/dashboard.php">Dashboard</a></li>
                        <li class="nav-item"><a href="<?= BASE_URL ?>/admin/airports/index.php" class="active">Daftar Bandara</a></li>
                        <li class="nav-item"><a href="<?= BASE_URL ?>/admin/airlines/index.php">Daftar Maskapai</a></li>
                        <li class="nav-item"><a href="<?= BASE_URL ?>/admin/flights/index.php">Jadwal Penerbangan</a></li>
                        <li class="nav-item"><a href="<?= BASE_URL ?>/admin/transactions/all.php">Riwayat Pembayaran</a></li>
                        <li class="nav-item"><a href="<?= BASE_URL ?>/admin/reports/sales.php">Laporan Penjualan</a></li>
                    </ul>
                </div>
                <div class="logout-section">
                    <a href="<?= BASE_URL ?>/auth/logout.php" class="button-link logout-button">Logout</a>
                </div>
            </aside>
            <main>
                <header class="page-heading">
                    <div>
                        <h1>Edit Bandara</h1>
                        <p class="page-subtitle">Perbarui data bandara.</p>
                    </div>
                </header>

                <?php if ($error): ?>
                    <div class="error-box hidden"><?= htmlspecialchars($error); ?></div>
                <?php endif; ?>

                <section class="card section-card">
                    <form action="" method="post">
                        <div class="form-group">
                            <label for="airport_code">Kode IATA *</label>
                            <input type="text" id="airport_code" name="airport_code" placeholder="e.g. CGK" maxlength="3" value="<?= htmlspecialchars($airport['airport_code']); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="airport_name">Nama Bandara *</label>
                            <input type="text" id="airport_name" name="airport_name" placeholder="e.g. Soekarno-Hatta" value="<?= htmlspecialchars($airport['airport_name']); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="city">Kota *</label>
                            <input type="text" id="city" name="city" placeholder="e.g. Jakarta" value="<?= htmlspecialchars($airport['city']); ?>" required>
                        </div>
                        <div class="form-actions">
                            <button type="submit" class="button">Simpan</button>
                            <a href="<?= BASE_URL ?>/admin/airports/index.php" class="button-secondary">Batal</a>
                        </div>
                    </form>
                </section>
            </main>
        </div>
    </div>

    <script>
        if ('<?= htmlspecialchars($error); ?>') {
            window.showErrorModal('Error', '<?= htmlspecialchars($error); ?>');
        }
    </script>
</body>
</html>

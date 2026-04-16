<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../helpers/functions.php';

if (!isAdmin()) {
    redirect('/index.php');
}

ensureColumnExists($pdo, 'airlines', 'bank_name', 'VARCHAR(255) NOT NULL DEFAULT ""');
ensureColumnExists($pdo, 'airlines', 'nama_rekening', 'VARCHAR(100) NOT NULL DEFAULT ""');

$id = $_GET['id'] ?? null;
if (!$id) {
    redirect('/admin/airlines/index.php');
}

$airline = $pdo->prepare("SELECT * FROM airlines WHERE id = :id");
$airline->execute([':id' => $id]);
$airline = $airline->fetch();

if (!$airline) {
    redirect('/admin/airlines/index.php?error=Maskapai tidak ditemukan');
}

$error = '';
$success = false;

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $airline_code = trim($_POST['airline_code'] ?? '');
    $airline_name = trim($_POST['airline_name'] ?? '');

    if (!$airline_code || !$airline_name) {
        $error = 'Semua field harus diisi!';
    } else {
        try {
            $stmt = $pdo->prepare("UPDATE airlines SET airline_code = :code, airline_name = :name, nama_rekening = :nama_rekening, no_rekening = :no_rekening, bank_name = :bank_name, no_handphone = :no_handphone WHERE id = :id");
            $stmt->execute([
                ':code' => $airline_code,
                ':name' => $airline_name,
                ':nama_rekening' => $_POST['nama_rekening'] ?? '',
                ':no_rekening' => $_POST['no_rekening'] ?? '',
                ':bank_name' => $_POST['bank_name'] ?? '',
                ':no_handphone' => $_POST['no_handphone'] ?? '',
                ':id' => $id
            ]);
            $success = true;
        } catch (Exception $e) {
            $error = 'Gagal mengubah maskapai: ' . $e->getMessage();
        }
    }
}

if ($success) {
    redirect('/admin/airlines/index.php?success=Maskapai berhasil diperbarui');
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Maskapai | E-Ticketing</title>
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
                        <li class="nav-item"><a href="<?= BASE_URL ?>/admin/airports/index.php">Daftar Bandara</a></li>
                        <li class="nav-item"><a href="<?= BASE_URL ?>/admin/airlines/index.php" class="active">Daftar Maskapai</a></li>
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
                        <h1>Edit Maskapai</h1>
                        <p class="page-subtitle">Perbarui data maskapai penerbangan.</p>
                    </div>
                </header>

                <?php if ($error): ?>
                    <div class="error-box hidden"><?= htmlspecialchars($error); ?></div>
                <?php endif; ?>

                <section class="card section-card">
                    <form action="" method="post">
                        <div class="form-group">
                            <label for="airline_code">Kode Maskapai *</label>
                            <input type="text" id="airline_code" name="airline_code" placeholder="e.g. GA" maxlength="3" value="<?= htmlspecialchars($airline['airline_code']); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="airline_name">Nama Maskapai *</label>
                            <input type="text" id="airline_name" name="airline_name" placeholder="e.g. Garuda Indonesia" value="<?= htmlspecialchars($airline['airline_name']); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="nama_rekening">Nama Rekening</label>
                            <input type="text" id="nama_rekening" name="nama_rekening" placeholder="e.g. PT E-Ticketing" value="<?= htmlspecialchars($airline['nama_rekening'] ?? ''); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="no_rekening">Nomor Rekening</label>
                            <input type="text" id="no_rekening" name="no_rekening" placeholder="e.g. BCA 1234567890" value="<?= htmlspecialchars($airline['no_rekening'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label for="bank_name">Jenis Bank</label>
                            <input type="text" id="bank_name" name="bank_name" placeholder="e.g. BCA, Mandiri, BNI" value="<?= htmlspecialchars($airline['bank_name'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label for="no_handphone">No HP Maskapai</label>
                            <input type="tel" id="no_handphone" name="no_handphone" placeholder="e.g. 08123456789" value="<?= htmlspecialchars($airline['no_handphone'] ?? ''); ?>" pattern="[0-9]+" title="Hanya angka" oninput="this.value = this.value.replace(/[^0-9]/g, '')">
                        </div>
                        <div class="form-actions">
                            <button type="submit" class="button">Simpan</button>
                            <a href="<?= BASE_URL ?>/admin/airlines/index.php" class="button-secondary">Batal</a>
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

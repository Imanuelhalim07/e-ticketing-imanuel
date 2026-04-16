<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../helpers/functions.php';

if (!isAdmin()) {
    redirect('/index.php');
}

$success = $_GET['success'] ?? '';
$error = $_GET['error'] ?? '';

$airlines = $pdo->query("SELECT * FROM airlines ORDER BY airline_name ASC")->fetchAll();

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Maskapai | E-Ticketing</title>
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
                        <li class="nav-item"><a href="<?= BASE_URL ?>/admin/profile.php">Profil Saya</a></li>
                    </ul>
                </div>
                <div class="logout-section">
                    <a href="<?= BASE_URL ?>/auth/logout.php" class="button-link logout-button">Logout</a>
                </div>
            </aside>
            <main>
                <header class="page-heading">
                    <div>
                        <h1>Data Maskapai</h1>
                        <p class="page-subtitle">Kelola data maskapai penerbangan.</p>
                    </div>
                    <a href="<?= BASE_URL ?>/admin/airlines/create.php" class="button-link">Tambah Maskapai</a>
                </header>

                <?php if ($success): ?>
                    <div class="notice hidden"><?= htmlspecialchars($success); ?></div>
                <?php endif; ?>
                <?php if ($error): ?>
                    <div class="error-box hidden"><?= htmlspecialchars($error); ?></div>
                <?php endif; ?>

                <section class="card section-card">
                    <div class="table-card">
                        <table>
                            <thead>
                                <tr>
                            <th>Kode Maskapai</th>
                            <th>Nama Maskapai</th>
                            <th>No HP Maskapai</th>
                            <th>Nama Rekening</th>
                            <th>No Rekening</th>
                            <th>Jenis Bank</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($airlines): ?>
                            <?php foreach ($airlines as $airline): ?>
                                <tr>
                                    <td><?= htmlspecialchars($airline['airline_code']); ?></td>
                                    <td><?= htmlspecialchars($airline['airline_name']); ?></td>
                                    <td><?= htmlspecialchars($airline['no_handphone'] ?? '-'); ?></td>
                                    <td><?= htmlspecialchars($airline['nama_rekening'] ?? '-'); ?></td>
                                    <td><?= htmlspecialchars($airline['no_rekening'] ?? '-'); ?></td>
                                    <td><?= htmlspecialchars($airline['bank_name'] ?? '-'); ?></td>
                                    <td class="table-actions">
                                                <a href="<?= BASE_URL ?>/admin/airlines/edit.php?id=<?= $airline['id']; ?>" class="button-link">Edit</a>
                                                <form action="<?= BASE_URL ?>/admin/airlines/delete.php" method="post" class="form-inline">
                                                    <input type="hidden" name="id" value="<?= $airline['id']; ?>">
                                                    <button type="submit" class="button-link" onclick="return confirm('Yakin hapus?');">Hapus</button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="7">Belum ada data maskapai.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>
            </main>
        </div>
    </div>

    <script>
        if ('<?= htmlspecialchars($success); ?>') {
            window.showSuccessModal('Success', '<?= htmlspecialchars($success); ?>');
        }
        if ('<?= htmlspecialchars($error); ?>') {
            window.showErrorModal('Error', '<?= htmlspecialchars($error); ?>');
        }
    </script>
</body>
</html>

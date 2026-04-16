<?php

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../helpers/functions.php';

if (!isAdmin()) {
    redirect('/index.php');
}

$username = $_SESSION['user']['username'] ?? null;
$success = $_GET['success'] ?? '';
$login_success = $_GET['login_success'] ?? null;

// Get statistics
$airports_count = $pdo->query("SELECT COUNT(*) as count FROM airports")->fetch()['count'];
$airlines_count = $pdo->query("SELECT COUNT(*) as count FROM airlines")->fetch()['count'];
$flights_count = $pdo->query("SELECT COUNT(*) as count FROM flights")->fetch()['count'];
$waiting_approval_count = $pdo->query("SELECT COUNT(*) as count FROM transactions WHERE status = 'waiting_approval'")->fetch()['count'];
$approved_count = $pdo->query("SELECT COUNT(*) as count FROM transactions WHERE status = 'approved'")->fetch()['count'];
$denied_count = $pdo->query("SELECT COUNT(*) as count FROM transactions WHERE status = 'denied'")->fetch()['count'];
$total_revenue = $pdo->query("SELECT SUM(total_price) as total FROM transactions WHERE status = 'approved'")->fetch()['total'] ?? 0;

// Get recent flights
$flights = $pdo->query("
    SELECT f.*, a.airline_name, a.airline_code, orig.airport_code as origin_code, dest.airport_code as destination_code
    FROM flights f
    LEFT JOIN airlines a ON f.airline_id = a.id
    LEFT JOIN airports orig ON f.origin = orig.id
    LEFT JOIN airports dest ON f.destination = dest.id
    ORDER BY f.created_at DESC LIMIT 5
")->fetchAll();

// Get waiting_approval transactions
$transactions_approval = $pdo->query("
    SELECT t.*, u.username, u.no_handphone, f.flight_name FROM transactions t
    JOIN users u ON t.user_id = u.id 
    JOIN flights f ON t.flight_id = f.id 
    WHERE t.status = 'waiting_approval'
    ORDER BY t.created_at DESC LIMIT 5
")->fetchAll();


?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | E-ticketing</title>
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
                    <p>Navigasi Utama</p>
                    <ul class="nav-list">
                        <li class="nav-item"><a href="<?= BASE_URL ?>/admin/dashboard.php" class="active">Dashboard</a></li>
                        <li class="nav-item"><a href="<?= BASE_URL ?>/admin/airports/index.php">Daftar Bandara</a></li>
                        <li class="nav-item"><a href="<?= BASE_URL ?>/admin/airlines/index.php">Daftar Maskapai</a></li>
                        <li class="nav-item"><a href="<?= BASE_URL ?>/admin/flights/index.php">Jadwal Penerbangan</a></li>
                        <li class="nav-item"><a href="<?= BASE_URL ?>/admin/transactions/all.php">Riwayat Pembayaran</a></li>
                        <li class="nav-item"><a href="<?= BASE_URL ?>/admin/reports/sales.php">Laporan Penjualan</a></li>
                        <li class="nav-item"><a href="<?= BASE_URL ?>/admin/profile.php">Profil Admin</a></li>
                    </ul>
                </div>
                <div class="logout-section">
                    <a href="<?= BASE_URL ?>/auth/logout.php" class="button-link logout-button">Logout</a>
                </div>
            </aside>
            <main>
                <header class="page-heading">
                    <div>
                        <h1>Dashboard Admin</h1>
                        <p class="page-subtitle">Selamat datang, <?= htmlspecialchars($username); ?>!</p>
                    </div>
                </header>

                <?php if (!empty($success)): ?>
                    <div class="notice hidden"><?= htmlspecialchars($success); ?></div>
                <?php endif; ?>

                <div class="stats-grid">
                    <section class="stats-card">
                        <div class="stats-label">Bandara</div>
                        <div class="stats-value"><?= htmlspecialchars($airports_count); ?></div>
                    </section>
                    <section class="stats-card">
                        <div class="stats-label">Maskapai</div>
                        <div class="stats-value"><?= htmlspecialchars($airlines_count); ?></div>
                    </section>
                    <section class="stats-card">
                        <div class="stats-label">Jadwal</div>
                        <div class="stats-value"><?= htmlspecialchars($flights_count); ?></div>
                    </section>
                    <section class="stats-card">
                        <div class="stats-label">Menunggu Persetujuan</div>
                        <div class="stats-value warning"><?= htmlspecialchars($waiting_approval_count); ?></div>
                    </section>
                    <section class="stats-card">
                        <div class="stats-label">Disetujui</div>
                        <div class="stats-value success"><?= htmlspecialchars($approved_count); ?></div>
                    </section>
                    <section class="stats-card">
                        <div class="stats-label">Ditolak</div>
                        <div class="stats-value cancel"><?= htmlspecialchars($denied_count); ?></div>
                    </section>
                    <section class="stats-card">
                        <div class="stats-label">Total Pendapatan</div>
                        <div class="stats-value revenue">Rp <?= number_format($total_revenue, 0, ',', '.'); ?></div>
                    </section>
                </div>

                <section class="card section-card">
                    <div class="page-heading">
                        <div><h2>Jadwal Penerbangan Terbaru</h2></div>
                        <a href="<?= BASE_URL ?>/admin/flights/index.php" class="button-link">Lihat Semua</a>
                    </div>
                    <div class="table-card">
                        <table>
                            <thead>
                                <tr>
                                    <th>Penerbangan</th>
                                    <th>Rute</th>
                                    <th>Keberangkatan</th>
                                    <th>Harga</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($flights): ?>
                                    <?php foreach ($flights as $f): 
                                        $fdate = new DateTime($f['departure']);
                                    ?>
                                        <tr>
                                            <td><?= htmlspecialchars($f['airline_code'] . ' ' . $f['flight_name']); ?></td>
                                            <td><?= htmlspecialchars($f['origin_code'] . ' → ' . $f['destination_code']); ?></td>
                                            <td><?= htmlspecialchars($fdate->format('d/m/Y H:i')); ?></td>
                                            <td>Rp <?= number_format($f['price'], 0, ',', '.'); ?></td>
                                            <td class="table-actions">
                                                <a href="<?= BASE_URL ?>/admin/flights/edit.php?id=<?= $f['id']; ?>" class="button-link">Edit</a>
                                                <form action="<?= BASE_URL ?>/admin/flights/delete.php" method="post" class="form-inline">
                                                    <input type="hidden" name="id" value="<?= $f['id']; ?>">
                                                    <button type="submit" class="button-link" onclick="return confirm('Yakin hapus?');">Hapus</button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr><td colspan="5">Belum ada jadwal penerbangan.</td></tr>
                                <?php endif; ?>            
                            </tbody>
                        </table>
                    </div>
                </section>

                <section class="card section-card">
                    <div class="page-heading">
                        <div><h2>Transaksi Menunggu Persetujuan</h2></div>
                        <a href="<?= BASE_URL ?>/admin/transactions/all.php" class="button-link">Lihat Semua</a>
                    </div>
                    <div class="table-card">
                        <table>
                            <thead>
                                <tr>
                                    <th>Ticket Penerbangan</th>
                                    <th>Pemesan Ticket</th>
                                    <th>No HP Pemesan</th>
                                    <th>Status</th>
                                    <th>Jumlah - Total Harga</th>
                                    <th>Bukti Pembayaran</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($transactions_approval): ?>
                                    <?php foreach ($transactions_approval as $t): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($t['flight_name']); ?></td>
                                            <td><?= htmlspecialchars($t['username']); ?></td>
                                            <td><?= htmlspecialchars($t['no_handphone'] ?? '-'); ?></td>
                                            <td>
                                                <span class="status-badge status-waiting-approval">Menunggu Persetujuan</span>
                                            </td>
                                            <td><?= htmlspecialchars($t['quantity']); ?> - Rp <?= number_format($t['total_price'], 0, ',', '.'); ?></td>
                                            <td>
                                                <?php if ($t['payment_proof_path']): ?>
                                                    <a href="<?= BASE_URL . $t['payment_proof_path']; ?>" target="_blank" class="button-link button-link-small">Lihat Bukti</a>
                                                <?php else: ?>
                                                    <span class="text-muted-small">Belum upload</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="table-actions table-actions-small">
                                                <form action="<?= BASE_URL ?>/admin/transactions/approve.php" method="post" class="form-inline">
                                                    <input type="hidden" name="id" value="<?= $t['id']; ?>">
                                                    <button type="submit" class="button-link">Setujui</button>
                                                </form>
                                                <form action="<?= BASE_URL ?>/admin/transactions/deny.php" method="post" class="form-inline">
                                                    <input type="hidden" name="id" value="<?= $t['id']; ?>">
                                                    <button type="submit" class="button-link">Tolak</button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr><td colspan="7">Belum ada transaksi menunggu persetujuan.</td></tr>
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
    </script>
</body>
</html>
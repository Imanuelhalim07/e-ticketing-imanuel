<?php

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../helpers/functions.php';

if (!isAdmin()) {
    redirect('/index.php');
}

// Export Excel
if (isset($_GET['export']) && $_GET['export'] === 'excel') {
    $ef = $_GET['from_date'] ?? ''; $et = $_GET['to_date'] ?? ''; $ea = $_GET['airport_id'] ?? ''; $es = $_GET['status'] ?? '';
    $ew = []; $ep = [];
    if ($ef) { $ew[] = "DATE(t.created_at) >= :from_date"; $ep['from_date'] = $ef; }
    if ($et) { $ew[] = "DATE(t.created_at) <= :to_date"; $ep['to_date'] = $et; }
    if ($ea) { $ew[] = "(f.origin = :airport_id OR f.destination = :airport_id)"; $ep['airport_id'] = $ea; }
    if ($es) { $ew[] = "t.status = :status"; $ep['status'] = $es; }
    $esql = "SELECT t.*, u.username, f.flight_name, a.no_handphone AS airline_phone FROM transactions t JOIN users u ON t.user_id = u.id JOIN flights f ON t.flight_id = f.id LEFT JOIN airlines a ON f.airline_id = a.id";
    if ($ew) $esql .= " WHERE " . implode(' AND ', $ew);
    $esql .= " ORDER BY t.created_at DESC";
    $estmt = $pdo->prepare($esql); $estmt->execute($ep); $edata = $estmt->fetchAll();

    // Set headers for Excel download
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename=transaksi_' . date('Y-m-d') . '.xls');
    header('Cache-Control: max-age=0');

    // Create Excel content with Calibri font
    echo "<style>table { font-family: Calibri, sans-serif; font-size: 11pt; } th { background-color: #f0f0f0; font-weight: bold; } td, th { padding: 5px; border: 1px solid #ccc; }</style>";
    echo "<table>";
    echo "<tr>
            <th>No</th>
            <th>Username</th>
            <th>Penerbangan</th>
            <th>No HP Maskapai</th>
            <th>Jumlah</th>
            <th>Total Harga</th>
            <th>Status</th>
            <th>Tanggal</th>
          </tr>";

    $no = 1;
    foreach ($edata as $r) {
        echo "<tr>
                <td>{$no}</td>
                <td>{$r['username']}</td>
                <td>{$r['flight_name']}</td>
                <td>" . ($r['airline_phone'] ?? '-') . "</td>
                <td>{$r['quantity']}</td>
                <td>Rp " . number_format($r['total_price'], 0, ',', '.') . "</td>
                <td>{$r['status']}</td>
                <td>{$r['created_at']}</td>
              </tr>";
        $no++;
    }
    echo "</table>";
    exit;
}

$success = $_GET['success'] ?? '';
$fromDate = $_GET['from_date'] ?? '';
$toDate = $_GET['to_date'] ?? '';
$airportId = $_GET['airport_id'] ?? '';
$statusFilter = $_GET['status'] ?? '';

if ($fromDate === '') {
    $fromDate = date('Y-m-d', strtotime('-7 days'));
}
if ($toDate === '') {
    $toDate = date('Y-m-d');
}

$airports = $pdo->query("SELECT id, airport_code, city FROM airports ORDER BY city")->fetchAll();

$where = [];
$params = [];
if ($fromDate) {
    $where[] = "DATE(t.created_at) >= :from_date";
    $params['from_date'] = $fromDate;
}
if ($toDate) {
    $where[] = "DATE(t.created_at) <= :to_date";
    $params['to_date'] = $toDate;
}
if ($airportId) {
    $where[] = "(f.origin = :airport_id OR f.destination = :airport_id)";
    $params['airport_id'] = $airportId;
}
if ($statusFilter) {
    $where[] = "t.status = :status";
    $params['status'] = $statusFilter;
}

$sql = "SELECT t.*, u.username, f.flight_name, a.no_handphone AS airline_phone, orig.airport_code as orig_code, dest.airport_code as dest_code FROM transactions t
    JOIN users u ON t.user_id = u.id 
    JOIN flights f ON t.flight_id = f.id
    LEFT JOIN airlines a ON f.airline_id = a.id
    LEFT JOIN airports orig ON f.origin = orig.id
    LEFT JOIN airports dest ON f.destination = dest.id";

if ($where) {
    $sql .= " WHERE " . implode(' AND ', $where);
}

$sql .= " ORDER BY t.created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$transactions = $stmt->fetchAll();

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>All Transactions | E-Ticketing</title>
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
                        <li class="nav-item"><a href="<?= BASE_URL ?>/admin/airlines/index.php">Daftar Maskapai</a></li>
                        <li class="nav-item"><a href="<?= BASE_URL ?>/admin/flights/index.php">Jadwal Penerbangan</a></li>
                        <li class="nav-item"><a href="<?= BASE_URL ?>/admin/transactions/all.php" class="active">Riwayat Pembayaran</a></li>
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
                        <h1>Semua Transaksi</h1>
                        <p class="page-subtitle">Tinjau semua catatan pemesanan dan bukti pembayaran.</p>
                    </div>
                </header>

                <?php if (!empty($success)): ?>
                    <div class="notice hidden"><?= htmlspecialchars($success); ?></div>
                <?php endif; ?>

                <section class="filter-card">
                    <form method="get">
                        <div class="filter-fields">
                            <div class="filter-group">
                                <label for="from_date">Dari Tanggal</label>
                                <input type="date" id="from_date" name="from_date" value="<?= htmlspecialchars($fromDate); ?>">
                            </div>
                            <div class="filter-group">
                                <label for="to_date">Sampai Tanggal</label>
                                <input type="date" id="to_date" name="to_date" value="<?= htmlspecialchars($toDate); ?>">
                            </div>
                            <div class="filter-group">
                                <label for="airport_id">Bandara</label>
                                <select name="airport_id" id="airport_id">
                                    <option value="">ALL</option>
                                    <?php foreach ($airports as $apt): ?>
                                        <option value="<?= $apt['id']; ?>" <?= ($airportId == $apt['id']) ? 'selected' : ''; ?>>
                                            <?= htmlspecialchars($apt['airport_code'] . ' - ' . $apt['city']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="filter-group">
                                <label for="status">Status</label>
                                <select name="status" id="status">
                                    <option value="">ALL</option>
                                    <option value="waiting_payment" <?= $statusFilter == 'waiting_payment' ? 'selected' : ''; ?>>Menunggu Pembayaran</option>
                                    <option value="waiting_approval" <?= $statusFilter == 'waiting_approval' ? 'selected' : ''; ?>>Menunggu Persetujuan</option>
                                    <option value="approved" <?= $statusFilter == 'approved' ? 'selected' : ''; ?>>Disetujui</option>
                                    <option value="denied" <?= $statusFilter == 'denied' ? 'selected' : ''; ?>>Ditolak</option>
                                    <option value="cancelled" <?= $statusFilter == 'cancelled' ? 'selected' : ''; ?>>Dibatalkan</option>
                                </select>
                            </div>
                        </div>
                        <div class="filter-actions">
                            <button type="submit" class="primary">Saring</button>
                            <a href="<?= BASE_URL ?>/admin/transactions/all.php" class="button-link">Reset</a>
                            <a href="<?= BASE_URL ?>/admin/transactions/all.php?export=excel&from_date=<?= urlencode($fromDate); ?>&to_date=<?= urlencode($toDate); ?>&airport_id=<?= urlencode($airportId); ?>&status=<?= urlencode($statusFilter); ?>" class="button-link accent">Export Excel</a>
                        </div>
                    </form>
                </section>

                <section class="card section-card">
            <div class="table-card">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Username</th>
                            <th>Penerbangan</th>
                            <th>No HP Maskapai</th>
                            <th>Jumlah</th>
                            <th>Total Harga</th>
                            <th>Status</th>
                            <th>Bukti Pembayaran</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($transactions): ?>
                            <?php foreach ($transactions as $t): ?>
                                <tr>
                                    <td><?= htmlspecialchars($t['id']); ?></td>
                                    <td><?= htmlspecialchars($t['username']); ?></td>
                                    <td><?= htmlspecialchars($t['flight_name']); ?></td>
                                    <td><?= htmlspecialchars($t['airline_phone'] ?? '-'); ?></td>
                                    <td><?= htmlspecialchars($t['quantity']); ?></td>
                                    <td><?= htmlspecialchars($t['total_price']); ?></td>
                                    <td><?= htmlspecialchars($t['status']); ?></td>
                                    <td>
                                        <?php if ($t['payment_proof_path']): ?>
                                            <a href="<?= BASE_URL . $t['payment_proof_path']; ?>" target="_blank" class="button-link button-link-small">Lihat Bukti</a>
                                        <?php else: ?>
                                            <span class="text-muted-small">Belum upload</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8">Tidak ada transaksi.</td>
                            </tr>
                        <?php endif;?>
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
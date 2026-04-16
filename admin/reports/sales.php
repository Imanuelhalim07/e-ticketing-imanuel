<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../helpers/functions.php';

if (!isAdmin()) {
    redirect('/index.php');
}

// Export Excel
if (isset($_GET['export']) && $_GET['export'] === 'excel') {
    $ef = $_GET['from_date'] ?? date('Y-m-d', strtotime('-7 days'));
    $et = $_GET['to_date'] ?? date('Y-m-d');
    $estmt = $pdo->prepare("SELECT DATE(t.created_at) as sale_date, COUNT(t.id) as total_orders, SUM(t.quantity) as total_passengers, SUM(t.total_price) as daily_revenue FROM transactions t WHERE t.status = 'approved' AND DATE(t.created_at) BETWEEN :from_date AND :to_date GROUP BY DATE(t.created_at) ORDER BY sale_date DESC");
    $estmt->execute([':from_date' => $ef, ':to_date' => $et]);
    $edata = $estmt->fetchAll();

    // Set headers for Excel download
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename=laporan_penjualan_' . date('Y-m-d') . '.xls');
    header('Cache-Control: max-age=0');

    // Create Excel content with Calibri font
    echo "<style>table { font-family: Calibri, sans-serif; font-size: 11pt; } th { background-color: #f0f0f0; font-weight: bold; } td, th { padding: 5px; border: 1px solid #ccc; }</style>";
    echo "<table>";
    echo "<tr>
            <th>No</th>
            <th>Tanggal</th>
            <th>Total Pesanan</th>
            <th>Total Penumpang</th>
            <th>Pendapatan Harian</th>
          </tr>";

    $no = 1;
    foreach ($edata as $r) {
        echo "<tr>
                <td>{$no}</td>
                <td>{$r['sale_date']}</td>
                <td>{$r['total_orders']}</td>
                <td>{$r['total_passengers']}</td>
                <td>Rp " . number_format($r['daily_revenue'], 0, ',', '.') . "</td>
              </tr>";
        $no++;
    }
    echo "</table>";
    exit;
}

$from_date = $_GET['from_date'] ?? date('Y-m-d', strtotime('-7 days'));
$to_date = $_GET['to_date'] ?? date('Y-m-d');

// Get sales data
$stmt = $pdo->prepare("
    SELECT 
        DATE(t.created_at) as sale_date,
        COUNT(t.id) as total_orders,
        SUM(t.quantity) as total_passengers,
        SUM(t.total_price) as daily_revenue
    FROM transactions t
    WHERE t.status = 'approved'
    AND DATE(t.created_at) BETWEEN :from_date AND :to_date
    GROUP BY DATE(t.created_at)
    ORDER BY sale_date DESC
");
$stmt->execute([
    ':from_date' => $from_date,
    ':to_date' => $to_date
]);
$sales_data = $stmt->fetchAll();

// Get summary
$stmt = $pdo->prepare("
    SELECT 
        COUNT(t.id) as total_orders,
        SUM(t.quantity) as total_passengers,
        SUM(t.total_price) as total_revenue,
        AVG(t.total_price) as avg_order_value
    FROM transactions t
    WHERE t.status = 'approved'
    AND DATE(t.created_at) BETWEEN :from_date AND :to_date
");
$stmt->execute([
    ':from_date' => $from_date,
    ':to_date' => $to_date
]);
$summary = $stmt->fetch();

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Penjualan | E-Ticketing</title>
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
                        <li class="nav-item"><a href="<?= BASE_URL ?>/admin/transactions/all.php">Riwayat Pembayaran</a></li>
                        <li class="nav-item"><a href="<?= BASE_URL ?>/admin/reports/sales.php" class="active">Laporan Penjualan</a></li>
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
                        <h1>Laporan Penjualan</h1>
                        <p class="page-subtitle">Analisis data penjualan tiket penerbangan.</p>
                    </div>
                </header>

                <section class="filter-card">
                    <form action="" method="get">
                        <div class="filter-fields">
                            <div class="filter-group">
                                <label for="from_date">Dari Tanggal</label>
                                <input type="date" name="from_date" id="from_date" value="<?= htmlspecialchars($from_date); ?>">
                            </div>
                            <div class="filter-group">
                                <label for="to_date">Sampai Tanggal</label>
                                <input type="date" name="to_date" id="to_date" value="<?= htmlspecialchars($to_date); ?>">
                            </div>
                        </div>
                        <div class="filter-actions">
                            <button type="submit" class="button primary">Saring</button>
                            <a href="<?= BASE_URL ?>/admin/reports/sales.php" class="button-link secondary">Reset</a>
                            <a href="<?= BASE_URL ?>/admin/reports/sales.php?export=excel&from_date=<?= urlencode($from_date); ?>&to_date=<?= urlencode($to_date); ?>" class="button-link accent">Export Excel</a>
                        </div>
                    </form>
                </section>

                <div class="stats-grid-4">
                    <section class="card stat-card-centered">
                        <div class="stat-label-uppercase">Total Pesanan</div>
                        <div class="stat-value-large">
                            <?= htmlspecialchars($summary['total_orders'] ?? 0); ?>
                        </div>
                    </section>
                    <section class="card stat-card-centered">
                        <div class="stat-label-uppercase">Total Penumpang</div>
                        <div class="stat-value-large">
                            <?= htmlspecialchars($summary['total_passengers'] ?? 0); ?>
                        </div>
                    </section>
                    <section class="card stat-card-centered">
                        <div class="stat-label-uppercase">Total Pendapatan</div>
                        <div class="stat-value-medium">
                            Rp <?= number_format($summary['total_revenue'] ?? 0, 0, ',', '.'); ?>
                        </div>
                    </section>
                    <section class="card stat-card-centered">
                        <div class="stat-label-uppercase">Rata-rata Transaksi</div>
                        <div class="stat-value-medium">
                            Rp <?= number_format($summary['avg_order_value'] ?? 0, 0, ',', '.'); ?>
                        </div>
                    </section>
                </div>

                <section class="card section-card">
                    <h3>Detail Penjualan Harian</h3>
                    <div class="table-card">
                        <table>
                            <thead>
                                <tr>
                                    <th>Tanggal</th>
                                    <th>Total Pesanan</th>
                                    <th>Total Penumpang</th>
                                    <th>Pendapatan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($sales_data): ?>
                                    <?php foreach ($sales_data as $row): 
                                        $date = new DateTime($row['sale_date']);
                                        $formatted_date = $date->format('d/m/Y l');
                                    ?>
                                        <tr>
                                            <td><?= htmlspecialchars($formatted_date); ?></td>
                                            <td><?= htmlspecialchars($row['total_orders']); ?></td>
                                            <td><?= htmlspecialchars($row['total_passengers']); ?></td>
                                            <td>Rp <?= number_format($row['daily_revenue'], 0, ',', '.'); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="4">Tidak ada data penjualan untuk periode ini.</td>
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
        document.addEventListener('DOMContentLoaded', function () {
            const salesForm = document.querySelector('.filter-card form');
            if (!salesForm) return;
            
            const submitButton = salesForm.querySelector('button[type="submit"]');
            const resetButton = document.querySelector('.filter-card .button-link.secondary');

            function updateActiveFilterStyles() {
                document.querySelectorAll('.filter-group input[type="date"]').forEach(input => {
                    if (input.value && input.value !== '') {
                        input.classList.add('active-filter');
                    } else {
                        input.classList.remove('active-filter');
                    }
                });
            }

            if (salesForm) {
                salesForm.addEventListener('submit', function () {
                    if (submitButton) {
                        submitButton.textContent = 'Mencari...';
                        submitButton.disabled = true;
                        submitButton.classList.add('button-loading');
                    }
                });

                salesForm.addEventListener('input', updateActiveFilterStyles);
            }

            if (resetButton) {
                resetButton.addEventListener('click', function () {
                    document.querySelectorAll('.filter-group input[type="date"]').forEach(input => {
                        input.classList.remove('active-filter');
                    });
                });
            }

            updateActiveFilterStyles();
        });
    </script>
</body>
</html>

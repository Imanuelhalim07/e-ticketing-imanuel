<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../helpers/functions.php';

if (!isAdmin()) {
    redirect('/index.php');
}

$success = $_GET['success'] ?? '';
$error = $_GET['error'] ?? '';
$fromDate = $_GET['from_date'] ?? '';
$toDate = $_GET['to_date'] ?? '';

if ($fromDate === '') {
    $fromDate = date('Y-m-d', strtotime('-7 days'));
}
if ($toDate === '') {
    $toDate = date('Y-m-d');
}

if (isset($_GET['export']) && $_GET['export'] === 'excel') {
    $ew = [];
    $ep = [':from_date' => $fromDate, ':to_date' => $toDate];
    if ($fromDate) { $ew[] = 'DATE(f.departure) >= :from_date'; }
    if ($toDate) { $ew[] = 'DATE(f.departure) <= :to_date'; }
    $esql = "SELECT f.*, a.airline_name, a.airline_code, a.no_handphone AS airline_phone, orig.airport_name AS origin_name, dest.airport_name AS destination_name
        FROM flights f
        LEFT JOIN airlines a ON f.airline_id = a.id
        LEFT JOIN airports orig ON f.origin = orig.id
        LEFT JOIN airports dest ON f.destination = dest.id";
    if ($ew) { $esql .= ' WHERE ' . implode(' AND ', $ew); }
    $esql .= ' ORDER BY f.departure DESC';
    $estmt = $pdo->prepare($esql);
    $estmt->execute($ep);
    $edata = $estmt->fetchAll();

    // Set headers for Excel download
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename=jadwal_penerbangan_' . date('Y-m-d') . '.xls');
    header('Cache-Control: max-age=0');

    // Create Excel content with Calibri font
    echo "<style>table { font-family: Calibri, sans-serif; font-size: 11pt; } th { background-color: #f0f0f0; font-weight: bold; } td, th { padding: 5px; border: 1px solid #ccc; }</style>";
    echo "<table>";
    echo "<tr>
            <th>No</th>
            <th>Rute</th>
            <th>Maskapai</th>
            <th>No HP Maskapai</th>
            <th>Waktu Keberangkatan</th>
            <th>Harga</th>
          </tr>";

    $no = 1;
    foreach ($edata as $r) {
        $departureDate = (new DateTime($r['departure']))->format('d/m/Y H:i');
        echo "<tr>
                <td>{$no}</td>
                <td>{$r['origin_name']} → {$r['destination_name']}</td>
                <td>" . ($r['airline_name'] ?? '-') . "</td>
                <td>" . ($r['airline_phone'] ?? '-') . "</td>
                <td>{$departureDate}</td>
                <td>Rp " . number_format($r['price'], 0, ',', '.') . "</td>
              </tr>";
        $no++;
    }
    echo "</table>";
    exit;
}

$where = "DATE(f.departure) >= :from_date AND DATE(f.departure) <= :to_date";
$params = [':from_date' => $fromDate, ':to_date' => $toDate];

$stmt = $pdo->prepare("
    SELECT f.*, a.airline_name, a.airline_code, a.no_handphone AS airline_phone, orig.airport_name as origin_name, dest.airport_name as destination_name
    FROM flights f
    LEFT JOIN airlines a ON f.airline_id = a.id
    LEFT JOIN airports orig ON f.origin = orig.id
    LEFT JOIN airports dest ON f.destination = dest.id
    WHERE $where
    ORDER BY f.departure DESC
");
$stmt->execute($params);
$flights = $stmt->fetchAll();

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Jadwal | E-Ticketing</title>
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
                    <p>Main Navigation</p>
                    <ul class="nav-list">
                        <li class="nav-item"><a href="<?= BASE_URL ?>/admin/dashboard.php">Dashboard</a></li>
                        <li class="nav-item"><a href="<?= BASE_URL ?>/admin/airports/index.php">Daftar Bandara</a></li>
                        <li class="nav-item"><a href="<?= BASE_URL ?>/admin/airlines/index.php">Daftar Maskapai</a></li>
                        <li class="nav-item"><a href="<?= BASE_URL ?>/admin/flights/index.php" class="active">Jadwal Penerbangan</a></li>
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
                        <h1>Data Jadwal Penerbangan</h1>
                        <p class="page-subtitle">Kelola jadwal penerbangan dengan maskapai dan bandara.</p>
                    </div>
                    <a href="<?= BASE_URL ?>/admin/flights/create.php" class="button-link">Tambah Jadwal</a>
                </header>

                <?php if ($success): ?>
                    <div class="notice hidden"><?= htmlspecialchars($success); ?></div>
                <?php endif; ?>
                <?php if ($error): ?>
                    <div class="error-box hidden"><?= htmlspecialchars($error); ?></div>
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
                        </div>
                        <div class="filter-actions">
                            <button type="submit" class="button primary">Saring</button>
                            <a href="<?= BASE_URL ?>/admin/flights/index.php" class="button-link secondary">Reset</a>
                            <a href="<?= BASE_URL ?>/admin/flights/index.php?export=excel&from_date=<?= urlencode($fromDate); ?>&to_date=<?= urlencode($toDate); ?>" class="button-link accent">Export Excel</a>
                        </div>
                    </form>
                </section>

                <section class="card section-card">
                    <div class="table-card">
                        <table>
                            <thead>
                                <tr>
                                    <th>Rute Penerbangan</th>
                                    <th>Nama Maskapai</th>
                                    <th>No HP Maskapai</th>
                                    <th>Waktu Keberangkatan</th>
                                    <th>Harga Tiket</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($flights): ?>
                                    <?php foreach ($flights as $flight): 
                                        $departure_date = new DateTime($flight['departure']);
                                        $formatted_departure = $departure_date->format('d/m/Y H:i');
                                    ?>
                                        <tr>
                                            <td><?= htmlspecialchars($flight['origin_name'] . ' → ' . $flight['destination_name']); ?></td>
                                            <td><?= htmlspecialchars($flight['airline_name']); ?></td>
                                            <td><?= htmlspecialchars($flight['airline_phone'] ?? '-'); ?></td>
                                            <td><?= htmlspecialchars($formatted_departure); ?></td>
                                            <td>Rp <?= number_format($flight['price'], 0, ',', '.'); ?></td>
                                            <td class="table-actions">
                                                <a href="<?= BASE_URL ?>/admin/flights/edit.php?id=<?= $flight['id']; ?>" class="button-link">Edit</a>
                                                <form action="<?= BASE_URL ?>/admin/flights/delete.php" method="post" class="form-inline">
                                                    <input type="hidden" name="id" value="<?= $flight['id']; ?>">
                                                    <button type="submit" class="button-link" onclick="return confirm('Yakin hapus?');">Hapus</button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="6">Belum ada data jadwal penerbangan.</td>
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

        document.addEventListener('DOMContentLoaded', function () {
            const flightsForm = document.querySelector('.filter-card form');
            if (!flightsForm) return;
            
            const submitButton = flightsForm.querySelector('button[type="submit"]');
            const resetLink = document.querySelector('.filter-card .button-link.secondary');

            function updateActiveFilterStyles() {
                document.querySelectorAll('.filter-group input[type="date"]').forEach(input => {
                    if (input.value && input.value !== '') {
                        input.classList.add('active-filter');
                    } else {
                        input.classList.remove('active-filter');
                    }
                });
            }

            if (flightsForm) {
                flightsForm.addEventListener('submit', function () {
                    if (submitButton) {
                        submitButton.textContent = 'Mencari...';
                        submitButton.disabled = true;
                        submitButton.classList.add('button-loading');
                    }
                });

                document.querySelectorAll('.filter-group input[type="date"]').forEach(input => {
                    input.addEventListener('change', updateActiveFilterStyles);
                });
            }

            if (resetLink) {
                resetLink.addEventListener('click', function () {
                    setTimeout(() => {
                        updateActiveFilterStyles();
                    }, 100);
                });
            }

            updateActiveFilterStyles();
        });
    </script>
</body>
</html>

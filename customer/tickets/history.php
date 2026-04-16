<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../helpers/functions.php';

if (!isCustomer()) {
    redirect('/index.php');
}

$status_labels = [
    'waiting_payment' => 'Menunggu Pembayaran',
    'waiting_approval' => 'Menunggu Persetujuan',
    'approved' => 'Disetujui',
    'denied' => 'Ditolak',
    'cancelled' => 'Dibatalkan'
];

$status_colors = [
    'waiting_payment' => '#fbbf24',
    'waiting_approval' => '#60a5fa',
    'approved' => '#34d399',
    'denied' => '#f87171',
    'cancelled' => '#ef4444'
];

// Export Excel
if (isset($_GET['export']) && $_GET['export'] === 'excel') {
    $exportFrom = $_GET['from_date'] ?? date('Y-m-d', strtotime('-7 days'));
    $exportTo = $_GET['to_date'] ?? date('Y-m-d');
    $exportStatus = $_GET['status'] ?? '';
    $exportOrigin = $_GET['origin'] ?? '';
    $exportDestination = $_GET['destination'] ?? '';
    $ew = ["t.user_id = :user_id"];
    $ep = ['user_id' => $_SESSION['user']['id']];
    if ($exportFrom) { $ew[] = "DATE(t.created_at) >= :from_date"; $ep['from_date'] = $exportFrom; }
    if ($exportTo) { $ew[] = "DATE(t.created_at) <= :to_date"; $ep['to_date'] = $exportTo; }
    if ($exportStatus) { $ew[] = "t.status = :status"; $ep['status'] = $exportStatus; }
    if ($exportOrigin) { $ew[] = "f.origin = :origin"; $ep['origin'] = $exportOrigin; }
    if ($exportDestination) { $ew[] = "f.destination = :destination"; $ep['destination'] = $exportDestination; }
    $esql = "SELECT t.*, f.flight_name, f.departure, a.airline_name, a.airline_code, a.no_handphone AS airline_phone,
             orig.airport_code as origin_code, dest.airport_code as destination_code,
             orig.airport_name as origin_name, dest.airport_name as destination_name
        FROM transactions t JOIN flights f ON t.flight_id = f.id LEFT JOIN airlines a ON f.airline_id = a.id
        LEFT JOIN airports orig ON f.origin = orig.id LEFT JOIN airports dest ON f.destination = dest.id
        WHERE " . implode(' AND ', $ew) . " ORDER BY t.created_at DESC";
    $estmt = $pdo->prepare($esql);
    $estmt->execute($ep);
    $edata = $estmt->fetchAll();

    // Set headers for Excel download
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename=riwayat_tiket_' . date('Y-m-d') . '.xls');
    header('Cache-Control: max-age=0');

    // Create Excel content with Calibri font
    echo "<style>table { font-family: Calibri, sans-serif; font-size: 11pt; } th { background-color: #f0f0f0; font-weight: bold; } td, th { padding: 5px; border: 1px solid #ccc; }</style>";
    echo "<table>";
    echo "<tr>
            <th>No</th>
            <th>Nama Penerbangan</th>
            <th>Rute</th>
            <th>Jumlah Penumpang</th>
            <th>Total Harga</th>
            <th>Status</th>
            <th>Tanggal Pemesanan</th>
            <th>Waktu Keberangkatan</th>
            <th>Maskapai</th>
            <th>No HP Maskapai</th>
          </tr>";

    $no = 1;
    foreach ($edata as $r) {
        $status_label = $status_labels[$r['status']] ?? $r['status'];
        $departure = $r['departure'] ? date('d/m/Y H:i', strtotime($r['departure'])) : '-';
        $booking_date = date('d/m/Y H:i', strtotime($r['created_at']));
        echo "<tr>
                <td>{$no}</td>
                <td>{$r['flight_name']}</td>
                <td>{$r['origin_code']} → {$r['destination_code']}</td>
                <td>{$r['quantity']}</td>
                <td>Rp " . number_format($r['total_price'], 0, ',', '.') . "</td>
                <td>{$status_label}</td>
                <td>{$booking_date}</td>
                <td>{$departure}</td>
                <td>{$r['airline_name']}</td>
                <td>{$r['airline_phone']}</td>
              </tr>";
        $no++;
    }
    echo "</table>";
    exit;
}

$username = $_SESSION['user']['username'] ?? null;
$success = $_GET['success'] ?? '';
$error = $_GET['error'] ?? '';
$fromDate = $_GET['from_date'] ?? '';
$toDate = $_GET['to_date'] ?? '';
$statusFilter = $_GET['status'] ?? '';
$originFilter = $_GET['origin'] ?? '';
$destinationFilter = $_GET['destination'] ?? '';

if ($fromDate === '') {
    $fromDate = date('Y-m-d', strtotime('-7 days'));
}
if ($toDate === '') {
    $toDate = date('Y-m-d');
}

$airports = $pdo->query("SELECT id, airport_code, city FROM airports ORDER BY city")->fetchAll();

// Build WHERE conditions
$where = ["t.user_id = :user_id"];
$params = ['user_id' => $_SESSION['user']['id']];

if ($fromDate) {
    $where[] = "DATE(t.created_at) >= :from_date";
    $params['from_date'] = $fromDate;
}
if ($toDate) {
    $where[] = "DATE(t.created_at) <= :to_date";
    $params['to_date'] = $toDate;
}
if ($statusFilter) {
    $where[] = "t.status = :status";
    $params['status'] = $statusFilter;
}
if ($originFilter) {
    $where[] = "f.origin = :origin";
    $params['origin'] = $originFilter;
}
if ($destinationFilter) {
    $where[] = "f.destination = :destination";
    $params['destination'] = $destinationFilter;
}

// Get transactions for the logged-in customer with filters
$sql = "SELECT t.*, t.id as transaction_id, f.flight_name, f.departure, a.airline_name, a.airline_code, orig.airport_code as origin_code,
           dest.airport_code as destination_code
    FROM transactions t
    JOIN flights f ON t.flight_id = f.id
    LEFT JOIN airlines a ON f.airline_id = a.id
    LEFT JOIN airports orig ON f.origin = orig.id
    LEFT JOIN airports dest ON f.destination = dest.id
    WHERE " . implode(' AND ', $where) . "
    ORDER BY t.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$transactions = $stmt->fetchAll();

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Tiket | E-Ticketing</title>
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
                        <li class="nav-item"><a href="<?= BASE_URL ?>/customer/tickets/history.php" class="active">Riwayat Transaksi</a></li>
                        <li class="nav-item"><a href="<?= BASE_URL ?>/customer/profile.php">Profil Saya</a></li>
                    </ul>
                </div>
                <div class="logout-section">
                    <a href="<?= BASE_URL ?>/auth/logout.php" class="button-link logout-button">Logout</a>
                </div>
            </aside>
            <main>
                <header class="page-heading">
                    <div>
                        <h1>Riwayat Tiket</h1>
                        <p class="page-subtitle">Lihat semua pemesanan dan unduh e-tiket Anda.</p>
                    </div>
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
                                <label for="to_date">Sampai dengan Tanggal</label>
                                <input type="date" id="to_date" name="to_date" value="<?= htmlspecialchars($toDate); ?>">
                            </div>
                            <div class="filter-group">
                                <label for="origin">Bandara Asal</label>
                                <select name="origin" id="origin">
                                    <option value="">Semua</option>
                                    <?php foreach ($airports as $airport): ?>
                                        <option value="<?= $airport['id']; ?>" <?= $originFilter == $airport['id'] ? 'selected' : ''; ?>>
                                            <?= htmlspecialchars($airport['airport_code'] . ' - ' . $airport['city']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="filter-group">
                                <label for="destination">Bandara Tujuan</label>
                                <select name="destination" id="destination">
                                    <option value="">Semua</option>
                                    <?php foreach ($airports as $airport): ?>
                                        <option value="<?= $airport['id']; ?>" <?= $destinationFilter == $airport['id'] ? 'selected' : ''; ?>>
                                            <?= htmlspecialchars($airport['airport_code'] . ' - ' . $airport['city']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="filter-group">
                                <label for="status">Status</label>
                                <select name="status" id="status">
                                    <option value="">Semua</option>
                                    <option value="waiting_payment" <?= $statusFilter == 'waiting_payment' ? 'selected' : ''; ?>>Menunggu Pembayaran</option>
                                    <option value="waiting_approval" <?= $statusFilter == 'waiting_approval' ? 'selected' : ''; ?>>Menunggu Persetujuan</option>
                                    <option value="approved" <?= $statusFilter == 'approved' ? 'selected' : ''; ?>>Disetujui</option>
                                    <option value="denied" <?= $statusFilter == 'denied' ? 'selected' : ''; ?>>Ditolak</option>
                                    <option value="cancelled" <?= $statusFilter == 'cancelled' ? 'selected' : ''; ?>>Dibatalkan</option>
                                </select>
                            </div>
                        </div>
                        <div class="filter-actions">
                            <button type="submit" class="button primary">Saring</button>
                            <a href="<?= BASE_URL ?>/customer/tickets/history.php" class="button-link secondary">Reset</a>
                            <button type="button" id="export-excel" class="button-link accent">Export Excel</button>
                        </div>
                    </form>
                </section>

                <section class="card section-card">
                    <?php if ($transactions): ?>
                        <div class="transactions-grid">
                            <?php foreach ($transactions as $transaction): 
                                $departure_time = new DateTime($transaction['departure']);
                                $formatted_departure = $departure_time->format('d/m/Y H:i');
                                $booking_time = new DateTime($transaction['created_at']);
                                $formatted_booking = $booking_time->format('d/m/Y H:i');
                            ?>
                                <div class="ticket-history-card">
                                    <div>
                                        <div class="ticket-history-grid">
                                            <div>
                                                <div class="flight-detail-label">Penerbangan</div>
                                                <div class="flight-detail-value">
                                                    <?= htmlspecialchars($transaction['airline_code'] . ' ' . $transaction['flight_name']); ?>
                                                </div>
                                            </div>
                                            <div>
                                                <div class="flight-detail-label">Rute</div>
                                                <div class="flight-detail-value">
                                                    <?= htmlspecialchars($transaction['origin_code']); ?> → <?= htmlspecialchars($transaction['destination_code']); ?>
                                                </div>
                                            </div>
                                            <div>
                                                <div class="flight-detail-label">Keberangkatan</div>
                                                <div class="flight-detail-value">
                                                    <?= htmlspecialchars($formatted_departure); ?>
                                                </div>
                                            </div>
                                            <div>
                                                <div class="flight-detail-label">Pemesanan</div>
                                                <div class="flight-detail-value">
                                                    <?= htmlspecialchars($formatted_booking); ?>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="ticket-details-section">
                                            <div class="ticket-details-grid">
                                                <div>
                                                    <div class="flight-detail-label">Jumlah Penumpang</div>
                                                    <div class="flight-detail-value">
                                                        <?= htmlspecialchars($transaction['quantity']); ?> penumpang
                                                    </div>
                                                </div>
                                                <div>
                                                    <div class="flight-detail-label">Total Harga</div>
                                                    <div class="flight-detail-value price">
                                                        Rp <?= number_format($transaction['total_price'], 0, ',', '.'); ?>
                                                    </div>
                                                </div>
                                                <div>
                                                    <div class="flight-detail-label">Status</div>
                                                    <div class="flight-detail-value status-text" style="color: <?= $status_colors[$transaction['status']] ?? '#64748b'; ?>;">
                                                        <?= htmlspecialchars($status_labels[$transaction['status']] ?? $transaction['status']); ?>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="ticket-history-actions">
                                        <?php if ($transaction['status'] === 'approved'): ?>
                                            <a href="<?= BASE_URL ?>/customer/tickets/print.php?transaction_id=<?= $transaction['transaction_id']; ?>" target="_blank" class="button button-nowrap">Unduh E-Ticket</a>
                                        <?php elseif ($transaction['status'] === 'waiting_payment'): ?>
                                            <div class="table-actions">
                                                <a href="<?= BASE_URL ?>/customer/booking/payment.php?transaction_id=<?= $transaction['transaction_id']; ?>" class="button button-nowrap">Upload Bukti</a>
                                                <a href="<?= BASE_URL ?>/customer/booking/cancel.php?id=<?= $transaction['transaction_id']; ?>" class="button-secondary">Batal</a>
                                            </div>
                                        <?php else: ?>
                                            <span class="no-action-badge">
                                                Tidak ada aksi
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p class="empty-state-text">
                            Anda belum memiliki riwayat pemesanan. Silakan cari dan pesan penerbangan terlebih dahulu.
                        </p>
                        <div class="text-center">
                            <a href="<?= BASE_URL ?>/customer/flights/search.php" class="button">Cari Penerbangan</a>
                        </div>
                    <?php endif; ?>
                </section>
            </main>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            if ('<?= htmlspecialchars($success); ?>') {
                window.showSuccessModal('Success', '<?= htmlspecialchars($success); ?>');
            }
            if ('<?= htmlspecialchars($error); ?>') {
                window.showErrorModal('Error', '<?= htmlspecialchars($error); ?>');
            }

            const historyForm = document.querySelector('.filter-card form');
            const exportButton = document.getElementById('export-excel');
            const resetButton = document.querySelector('.filter-card .button-link.secondary');
            const submitButton = historyForm.querySelector('button[type="submit"]');

            function updateActiveFilterStyles() {
                document.querySelectorAll('.filter-group select, .filter-group input[type="date"]').forEach(input => {
                    if (input.value && input.value !== '') {
                        input.classList.add('active-filter');
                    } else {
                        input.classList.remove('active-filter');
                    }
                });
            }

            function disableSubmitState() {
                if (submitButton) {
                    submitButton.textContent = 'Mencari...';
                    submitButton.disabled = true;
                    submitButton.classList.add('button-loading');
                }
            }

            if (historyForm) {
                historyForm.addEventListener('submit', function () {
                    disableSubmitState();
                });

                historyForm.addEventListener('input', updateActiveFilterStyles);
            }

            if (exportButton) {
                exportButton.addEventListener('click', function () {
                    const formData = new FormData(historyForm);
                    const params = new URLSearchParams(formData);
                    params.set('export', 'excel');

                    this.textContent = 'Mengekspor...';
                    this.disabled = true;

                    window.location.href = '<?= BASE_URL ?>/customer/tickets/history.php?' + params.toString();
                });
            }

            if (resetButton) {
                resetButton.addEventListener('click', function () {
                    document.querySelectorAll('.filter-group select, .filter-group input[type="date"]').forEach(input => {
                        input.classList.remove('active-filter');
                    });
                });
            }

            updateActiveFilterStyles();
        });
    </script>
</body>
</html>

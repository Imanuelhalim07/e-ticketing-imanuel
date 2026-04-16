<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../helpers/functions.php';

if (!isCustomer()) {
    redirect('/index.php');
}

$username = $_SESSION['user']['username'] ?? null;
$origin = $_GET['origin'] ?? '';
$destination = $_GET['destination'] ?? '';
$fromDate = $_GET['from_date'] ?? '';
$toDate = $_GET['to_date'] ?? '';

if ($fromDate === '') {
    $fromDate = date('Y-m-d', strtotime('-7 days'));
}
if ($toDate === '') {
    $toDate = date('Y-m-d', strtotime('+7 days'));
}

$flights = [];
$searched = false;

// Get all airports for dropdown
$airports = $pdo->query("SELECT * FROM airports ORDER BY city ASC")->fetchAll();

// Build search query - always search by date range, optionally by airports
$searched = true;
$where = "DATE(f.departure) >= :from_date AND DATE(f.departure) <= :to_date";
$params = [':from_date' => $fromDate, ':to_date' => $toDate];

if ($origin) {
    $where .= " AND f.origin = :origin";
    $params[':origin'] = $origin;
}
if ($destination) {
    $where .= " AND f.destination = :destination";
    $params[':destination'] = $destination;
}

$stmt = $pdo->prepare("
    SELECT f.*, a.airline_name, a.airline_code, orig.airport_name as origin_name, orig.airport_code as origin_code,
           dest.airport_name as destination_name, dest.airport_code as destination_code
    FROM flights f
    LEFT JOIN airlines a ON f.airline_id = a.id
    LEFT JOIN airports orig ON f.origin = orig.id
    LEFT JOIN airports dest ON f.destination = dest.id
    WHERE " . $where . "
    ORDER BY f.departure ASC
");
$stmt->execute($params);
$flights = $stmt->fetchAll();

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cari Penerbangan | E-Ticketing</title>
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
                        <li class="nav-item"><a href="<?= BASE_URL ?>/customer/flights/search.php" class="active">Cari Penerbangan</a></li>
                        <li class="nav-item"><a href="<?= BASE_URL ?>/customer/tickets/history.php">Riwayat Transaksi</a></li>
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
                        <h1>Cari Penerbangan</h1>
                        <p class="page-subtitle">Temukan penerbangan terbaik untuk perjalanan Anda.</p>
                    </div>
                </header>

                <section class="filter-card">
                    <form action="" method="get">
                        <div class="filter-fields">
                            <div class="filter-group">
                                <label for="from_date">Dari Tanggal</label>
                                <input type="date" name="from_date" id="from_date" value="<?= htmlspecialchars($fromDate); ?>">
                            </div>
                            <div class="filter-group">
                                <label for="to_date">Sampai Tanggal</label>
                                <input type="date" name="to_date" id="to_date" value="<?= htmlspecialchars($toDate); ?>">
                            </div>
                            <div class="filter-group">
                                <label for="origin">Bandara Asal</label>
                                <select name="origin" id="origin">
                                    <option value="">Semua</option>
                                    <?php foreach ($airports as $airport): ?>
                                        <option value="<?= $airport['id']; ?>" <?= ($origin == $airport['id']) ? 'selected' : ''; ?>>
                                            <?= htmlspecialchars($airport['airport_code'] . ' - ' . $airport['airport_name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="filter-group">
                                <label for="destination">Bandara Tujuan</label>
                                <select name="destination" id="destination">
                                    <option value="">Semua</option>
                                    <?php foreach ($airports as $airport): ?>
                                        <option value="<?= $airport['id']; ?>" <?= ($destination == $airport['id']) ? 'selected' : ''; ?>>
                                            <?= htmlspecialchars($airport['airport_code'] . ' - ' . $airport['airport_name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="filter-actions">
                            <button type="submit" class="button primary">Saring</button>
                            <a href="<?= BASE_URL ?>/customer/flights/search.php" class="button-link secondary">Reset</a>
                        </div>
                    </form>
                </section>

                <section class="card section-card">
                    <h3>Hasil Pencarian</h3>
                    <?php if ($flights): ?>
                        <div class="flights-grid">
                            <?php foreach ($flights as $flight): 
                                $departure_time = new DateTime($flight['departure']);
                                $formatted_departure = $departure_time->format('d/m/Y H:i');
                            ?>
                                <div class="flight-card">
                                    <div class="flight-details">
                                        <div class="flight-info-bold">
                                            <?= htmlspecialchars($flight['airline_code']); ?> - <?= htmlspecialchars($flight['flight_name']); ?>
                                        </div>
                                        <div class="flight-info-muted">
                                            <?= htmlspecialchars($flight['origin_code']); ?> → <?= htmlspecialchars($flight['destination_code']); ?>
                                        </div>
                                        <div class="flight-info-muted">
                                            <?= htmlspecialchars($flight['origin_name']); ?> → <?= htmlspecialchars($flight['destination_name']); ?>
                                        </div>
                                        <div class="flight-info-light">
                                            Keberangkatan: <?= htmlspecialchars($formatted_departure); ?>
                                        </div>
                                    </div>
                                    <div class="flight-price">
                                        <div class="price">
                                            Rp <?= number_format($flight['price'], 0, ',', '.'); ?>
                                        </div>
                                        <a href="<?= BASE_URL ?>/customer/flights/select.php?flight_id=<?= $flight['id']; ?>" class="button">Pilih</a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p class="no-results-text">
                            Tidak ada penerbangan yang sesuai dengan kriteria pencarian Anda. Silakan coba lagi dengan pilihan lain.
                        </p>
                    <?php endif; ?>
                </section>
            </main>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const searchForm = document.querySelector('.filter-card form');
            const submitButton = searchForm.querySelector('button[type="submit"]');
            const resetButton = document.querySelector('.filter-card .button-link.secondary');

            function updateActiveFilterStyles() {
                document.querySelectorAll('.filter-group select, .filter-group input[type="date"]').forEach(input => {
                    if (input.value && input.value !== '') {
                        input.classList.add('active-filter');
                    } else {
                        input.classList.remove('active-filter');
                    }
                });
            }

            if (searchForm) {
                searchForm.addEventListener('submit', function () {
                    if (submitButton) {
                        submitButton.textContent = 'Mencari...';
                        submitButton.disabled = true;
                        submitButton.classList.add('button-loading');
                    }
                });

                searchForm.addEventListener('input', updateActiveFilterStyles);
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

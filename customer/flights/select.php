<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../helpers/functions.php';

if (!isCustomer()) {
    redirect('/index.php');
}

$username = $_SESSION['user']['username'] ?? null;
$flight_id = $_GET['flight_id'] ?? null;

if (!$flight_id) {
    redirect('/customer/flights/search.php');
}

// Get flight details
$stmt = $pdo->prepare("
    SELECT f.*, a.airline_name, a.airline_code, orig.airport_name as origin_name, orig.airport_code as origin_code,
           dest.airport_name as destination_name, dest.airport_code as destination_code
    FROM flights f
    LEFT JOIN airlines a ON f.airline_id = a.id
    LEFT JOIN airports orig ON f.origin = orig.id
    LEFT JOIN airports dest ON f.destination = dest.id
    WHERE f.id = :id
");
$stmt->execute([':id' => $flight_id]);
$flight = $stmt->fetch();

if (!$flight) {
    redirect('/customer/flights/search.php?error=Penerbangan tidak ditemukan');
}

$error = '';
$success = false;
$quantity = 1;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $quantity = intval($_POST['quantity'] ?? 1);

    if ($quantity <= 0) {
        $error = 'Jumlah penumpang harus minimal 1.';
    } else {
        try {
            // Create transaction for each passenger
            $total_price = $flight['price'] * $quantity;
            $stmt = $pdo->prepare("
                INSERT INTO transactions (user_id, flight_id, quantity, total_price, status)
                VALUES (:user_id, :flight_id, :quantity, :total_price, 'waiting_payment')
            ");
            $stmt->execute([
                ':user_id' => $_SESSION['user']['id'],
                ':flight_id' => $flight_id,
                ':quantity' => $quantity,
                ':total_price' => $total_price
            ]);
            $transaction_id = $pdo->lastInsertId();
            redirect('/customer/booking/confirm.php?transaction_id=' . $transaction_id);
        } catch (Exception $e) {
            $error = 'Gagal membuat pesanan: ' . $e->getMessage();
        }
    }
}

$departure_time = new DateTime($flight['departure']);
$formatted_departure = $departure_time->format('d/m/Y H:i');

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pilih Penerbangan | E-Ticketing</title>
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
                        <li class="nav-item"><a href="<?= BASE_URL ?>/customer/tickets/history.php">Riwayat Tiket</a></li>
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
                        <h1>Konfirmasi Penerbangan</h1>
                        <p class="page-subtitle">Periksa detail penerbangan dan pilih jumlah penumpang.</p>
                    </div>
                    <a href="<?= BASE_URL ?>/customer/flights/search.php" class="button-link">Kembali ke Pencarian</a>
                </header>

                <?php if ($error): ?>
                    <div class="error-box hidden"><?= htmlspecialchars($error); ?></div>
                <?php endif; ?>

                <section class="card section-card">
                    <h3>Detail Penerbangan</h3>
                    <div class="flight-details-grid">
                        <div>
                            <div class="flight-detail-item">
                                <div class="flight-detail-label">Maskapai</div>
                                <div class="flight-detail-value large">
                                    <?= htmlspecialchars($flight['airline_code']); ?> - <?= htmlspecialchars($flight['airline_name']); ?>
                                </div>
                            </div>
                            <div class="flight-detail-item">
                                <div class="flight-detail-label">Nomor Penerbangan</div>
                                <div class="flight-detail-value">
                                    <?= htmlspecialchars($flight['flight_name']); ?>
                                </div>
                            </div>
                            <div class="flight-detail-item">
                                <div class="flight-detail-label">Rute Penerbangan</div>
                                <div class="flight-detail-value">
                                    <?= htmlspecialchars($flight['origin_code']); ?> (<?= htmlspecialchars($flight['origin_name']); ?>) → 
                                    <?= htmlspecialchars($flight['destination_code']); ?> (<?= htmlspecialchars($flight['destination_name']); ?>)
                                </div>
                            </div>
                        </div>
                        <div>
                            <div class="flight-detail-item">
                                <div class="flight-detail-label">Waktu Keberangkatan</div>
                                <div class="flight-detail-value large">
                                    <?= htmlspecialchars($formatted_departure); ?>
                                </div>
                            </div>
                            <div class="flight-detail-item">
                                <div class="flight-detail-label">Harga per Penumpang</div>
                                <div class="flight-detail-value price">
                                    Rp <?= number_format($flight['price'], 0, ',', '.'); ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <form action="" method="post">
                        <div class="form-group form-group-small">
                            <label for="quantity">Jumlah Penumpang *</label>
                            <input type="number" name="quantity" id="quantity" min="1" max="10" value="<?= htmlspecialchars($quantity); ?>" required>
                        </div>

                        <div class="price-summary">
                            <div class="price-row">
                                <span>Subtotal:</span>
                                <span id="subtotal">Rp <?= number_format($flight['price'] * $quantity, 0, ',', '.'); ?></span>
                            </div>
                            <div class="price-total">
                                <span>Total:</span>
                                <span id="total">Rp <?= number_format($flight['price'] * $quantity, 0, ',', '.'); ?></span>
                            </div>
                        </div>

                        <div class="form-actions">
                            <button type="submit" class="button">Lanjutkan ke Data Penumpang</button>
                            <a href="<?= BASE_URL ?>/customer/flights/search.php" class="button-secondary">Batal</a>
                        </div>
                    </form>
                </section>
            </main>
        </div>
    </div>

    <script>
        const quantityInput = document.getElementById('quantity');
        const price = <?= $flight['price']; ?>;

        quantityInput.addEventListener('change', function() {
            const quantity = parseInt(this.value) || 1;
            const total = price * quantity;
            document.getElementById('subtotal').innerText = 'Rp ' + total.toLocaleString('id-ID');
            document.getElementById('total').innerText = 'Rp ' + total.toLocaleString('id-ID');
        });

        if ('<?= htmlspecialchars($error); ?>') {
            window.showErrorModal('Error', '<?= htmlspecialchars($error); ?>');
        }
    </script>
</body>
</html>

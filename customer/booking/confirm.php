<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../helpers/functions.php';

if (!isCustomer()) {
    redirect('/index.php');
}

ensureColumnExists($pdo, 'users', 'no_ktp', 'VARCHAR(50) NOT NULL DEFAULT ""');
ensureColumnExists($pdo, 'airlines', 'bank_name', 'VARCHAR(100) NULL DEFAULT NULL');
ensureColumnExists($pdo, 'airlines', 'nama_rekening', 'VARCHAR(100) NULL DEFAULT NULL');

$username = $_SESSION['user']['username'] ?? null;
$transaction_id = $_GET['transaction_id'] ?? null;

if (!$transaction_id) {
    redirect('/customer/flights/search.php');
}

// Get transaction and flight details
$stmt = $pdo->prepare("
    SELECT t.id as transaction_id, t.user_id, t.flight_id, t.quantity, t.total_price, t.status, t.payment_proof_path, t.passengers_data, t.created_at,
           f.id as flight_id, f.flight_name, f.departure, f.price, f.origin as flight_origin, f.destination as flight_destination, f.stock,
           a.airline_name, a.airline_code, a.no_rekening, a.nama_rekening, a.bank_name, orig.airport_code as origin_code,
           dest.airport_code as destination_code
    FROM transactions t
    JOIN flights f ON t.flight_id = f.id
    LEFT JOIN airlines a ON f.airline_id = a.id
    LEFT JOIN airports orig ON f.origin = orig.id
    LEFT JOIN airports dest ON f.destination = dest.id
    WHERE t.id = :id AND t.user_id = :user_id
");
$stmt->execute([
    ':id' => $transaction_id,
    ':user_id' => $_SESSION['user']['id']
]);
$transaction = $stmt->fetch();

if (!$transaction) {
    redirect('/customer/flights/search.php?error=Pesanan tidak ditemukan');
}

$currentUser = $pdo->prepare("SELECT no_ktp FROM users WHERE id = :id");
$currentUser->execute([':id' => $_SESSION['user']['id']]);
$currentUser = $currentUser->fetch();

$error = '';
$success = false;
$quantity = $transaction['quantity'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $passengers = [];
    for ($i = 1; $i <= $quantity; $i++) {
        $passenger_name = trim($_POST['passenger_name_' . $i] ?? '');
        $passenger_id = trim($_POST['passenger_id_' . $i] ?? '');

        if (!$passenger_name || !$passenger_id) {
            $error = 'Semua data penumpang harus diisi.';
            break;
        }

        $passengers[] = [
            'name' => $passenger_name,
            'id' => $passenger_id
        ];
    }

    if (!$error) {
        try {
            // Store passengers data as JSON in transactions table
            $passengers_json = json_encode($passengers);
            $stmt = $pdo->prepare("
                UPDATE transactions
                SET passengers_data = :passengers_data
                WHERE id = :id
            ");
            $stmt->execute([
                ':passengers_data' => $passengers_json,
                ':id' => $transaction_id
            ]);
            $success = true;
        } catch (Exception $e) {
            $error = 'Gagal menyimpan data penumpang: ' . $e->getMessage();
        }
    }
}

if ($success) {
    redirect('/customer/booking/payment.php?transaction_id=' . $transaction_id);
}

$departure_time = new DateTime($transaction['departure']);
$formatted_departure = $departure_time->format('d/m/Y H:i');

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Penumpang | E-Ticketing</title>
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
                        <h1>Data Penumpang</h1>
                        <p class="page-subtitle">Masukkan data penumpang untuk melanjutkan pemesanan.</p>
                    </div>
                </header>

                <?php if ($error): ?>
                    <div class="error-box hidden"><?= htmlspecialchars($error); ?></div>
                <?php endif; ?>

                <section class="card section-card">
                    <h3>Ringkasan Pesanan</h3>
                    <div class="order-details-box">
                        <div class="order-details-grid">
                            <div>
                                <div class="order-detail-label">Penerbangan</div>
                                <div class="order-detail-value">
                                    <?= htmlspecialchars($transaction['airline_code'] . ' ' . $transaction['flight_name']); ?>
                                </div>
                            </div>
                            <div>
                                <div class="order-detail-label">Rute</div>
                                <div class="order-detail-value">
                                    <?= htmlspecialchars($transaction['origin_code']); ?> → <?= htmlspecialchars($transaction['destination_code']); ?>
                                </div>
                            </div>
                            <div>
                                <div class="order-detail-label">Keberangkatan</div>
                                <div class="order-detail-value">
                                    <?= htmlspecialchars($formatted_departure); ?>
                                </div>
                            </div>
                            <div>
                                <div class="order-detail-label">Jumlah Penumpang</div>
                                <div class="order-detail-value">
                                    <?= htmlspecialchars($quantity); ?> penumpang
                                </div>
                            </div>
                        </div>
                        <div class="order-detail-block">
                            <div class="order-detail-label">Nama Rekening</div>
                            <div class="order-detail-value"><?= htmlspecialchars($transaction['nama_rekening'] ?: $transaction['airline_name']); ?></div>
                        </div>
                        <div class="order-detail-block">
                            <div class="order-detail-label">Jenis Bank</div>
                            <div class="order-detail-value"><?= htmlspecialchars($transaction['bank_name'] ?: '-'); ?></div>
                        </div>
                        <div class="order-total-section">
                            <div class="order-total-row">
                                <span>Total Harga:</span>
                                <span>Rp <?= number_format($transaction['total_price'], 0, ',', '.'); ?></span>
                            </div>
                        </div>
                    </div>

                    <h3>Data Penumpang</h3>
                    <form action="" method="post">
                        <?php if ($quantity >= 1): ?>
                            <div class="form-group">
                                <label>Gunakan data saya untuk Penumpang 1?</label>
                                <div class="radio-group">
                                    <label><input type="radio" name="use_my_data" value="yes" id="use_my_data_yes"> Ya</label>
                                    <label><input type="radio" name="use_my_data" value="no" id="use_my_data_no" checked> Tidak</label>
                                </div>
                            </div>
                        <?php endif; ?>
                        <?php for ($i = 1; $i <= $quantity; $i++): ?>
                            <div class="passenger-card">
                                <h4>Penumpang <?= $i; ?></h4>
                                <div class="form-group">
                                    <label for="passenger_name_<?= $i; ?>">Nama Lengkap *</label>
                                    <input type="text" name="passenger_name_<?= $i; ?>" id="passenger_name_<?= $i; ?>" placeholder="Nama penumpang" required>
                                </div>
                                <div class="form-group">
                                    <label for="passenger_id_<?= $i; ?>">Nomor Identitas (KTP/Paspor) *</label>
                                    <input type="text" name="passenger_id_<?= $i; ?>" id="passenger_id_<?= $i; ?>" placeholder="Nomor identitas" required>
                                </div>
                            </div>
                        <?php endfor; ?>

                        <div class="form-actions">
                            <button type="submit" class="button">Lanjutkan ke Pembayaran</button>
                            <a href="<?= BASE_URL ?>/customer/flights/search.php" class="button-secondary">Batal</a>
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

        document.addEventListener('DOMContentLoaded', function () {
            const useYes = document.getElementById('use_my_data_yes');
            const useNo = document.getElementById('use_my_data_no');
            const passengerName1 = document.getElementById('passenger_name_1');
            const passengerId1 = document.getElementById('passenger_id_1');

            function setPassenger1Readonly(readonly) {
                if (!passengerName1 || !passengerId1) return;
                passengerName1.readOnly = readonly;
                passengerId1.readOnly = readonly;
                passengerName1.classList.toggle('readonly-input', readonly);
                passengerId1.classList.toggle('readonly-input', readonly);
            }

            function applyUserData(useUser) {
                if (!passengerName1 || !passengerId1) return;
                if (useUser) {
                    passengerName1.value = <?= json_encode($username); ?>;
                    passengerId1.value = <?= json_encode($currentUser['no_ktp'] ?? ''); ?>;
                } else {
                    passengerName1.value = '';
                    passengerId1.value = '';
                }
                setPassenger1Readonly(useUser);
            }

            if (useYes) {
                useYes.addEventListener('change', function () {
                    applyUserData(true);
                });
            }
            if (useNo) {
                useNo.addEventListener('change', function () {
                    applyUserData(false);
                });
            }
        });
    </script>
</body>
</html>

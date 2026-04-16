<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../helpers/functions.php';

if (!isCustomer()) {
    redirect('/index.php');
}

ensureColumnExists($pdo, 'airlines', 'bank_name', 'VARCHAR(100) NULL DEFAULT NULL');
ensureColumnExists($pdo, 'airlines', 'nama_rekening', 'VARCHAR(100) NULL DEFAULT NULL');

$username = $_SESSION['user']['username'] ?? null;
$transaction_id = $_GET['transaction_id'] ?? null;

if (!$transaction_id) {
    redirect('/customer/tickets/history.php?error=ID transaksi tidak ditemukan');
}

// Get transaction details
$stmt = $pdo->prepare("
    SELECT t.*, t.id as transaction_id, f.flight_name, f.departure, a.airline_name, a.airline_code, a.nama_rekening, a.no_rekening, a.bank_name, orig.airport_code as origin_code,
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
    redirect('/customer/tickets/history.php?error=Pesanan tidak ditemukan');
}

$error = '';
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $file = $_FILES['payment_proof'] ?? null;

    if ($file && $file['error'] === 0) {
        $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
        $allowed_extensions = ['jpg', 'jpeg', 'png', 'pdf'];

        if (!in_array(strtolower($extension), $allowed_extensions)) {
            $error = 'Format file tidak valid. Gunakan JPG, PNG, atau PDF.';
        } else {
            if (!is_dir(__DIR__ . '/../../uploads')) {
                mkdir(__DIR__ . '/../../uploads', 0755, true);
            }

            $filename = 'uploads/proof_' . time() . '_' . uniqid() . '.' . $extension;
            if (move_uploaded_file($file['tmp_name'], __DIR__ . '/../../' . $filename)) {
                try {
                    $stmt = $pdo->prepare("
                        UPDATE transactions
                        SET payment_proof_path = :path, status = 'waiting_approval'
                        WHERE id = :id
                    ");
                    $stmt->execute([
                        ':path' => '/' . $filename,
                        ':id' => $transaction_id
                    ]);
                    $success = true;
                } catch (Exception $e) {
                    $error = 'Gagal menyimpan bukti pembayaran: ' . $e->getMessage();
                }
            } else {
                $error = 'Gagal upload file. Silakan coba lagi.';
            }
        }
    } else {
        $error = 'Silakan pilih file bukti pembayaran.';
    }
}

if ($success) {
    redirect('/customer/tickets/history.php?success=Pemesanan berhasil! Menunggu persetujuan pembayaran.');
}

$departure_time = new DateTime($transaction['departure']);
$formatted_departure = $departure_time->format('d/m/Y H:i');

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pembayaran | E-Ticketing</title>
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
                        <h1>Konfirmasi Pembayaran</h1>
                        <p class="page-subtitle">Upload bukti transfer ke rekening yang disediakan.</p>
                    </div>
                </header>

                <?php if ($error): ?>
                    <div class="error-box hidden"><?= htmlspecialchars($error); ?></div>
                <?php endif; ?>

                <section class="card section-card">
                    <h3>Informasi Pembayaran</h3>
                    <div class="payment-info-box">
                        <div class="payment-info-title">
                            <strong>Instruksi Pembayaran:</strong>
                        </div>
                        <div class="payment-info-content">
                            <p>Silakan transfer total pembayaran ke rekening berikut. Pastikan nominal dan data tujuan sudah benar sebelum melakukan transfer.</p>
                            <div class="payment-info-grid">
                                <div>
                                    <div class="payment-info-label">Nama Rekening</div>
                                    <div class="payment-info-value"><?= htmlspecialchars($transaction['nama_rekening'] ?: $transaction['airline_name']); ?></div>
                                </div>
                                <div>
                                    <div class="payment-info-label">Nomor Rekening</div>
                                    <div class="payment-info-value"><?= htmlspecialchars($transaction['no_rekening'] ?: '-'); ?></div>
                                </div>
                                <div>
                                    <div class="payment-info-label">Jenis Bank</div>
                                    <div class="payment-info-value"><?= htmlspecialchars($transaction['bank_name'] ?? '-'); ?></div>
                                </div>
                                <div>
                                    <div class="payment-info-label">Total Harga</div>
                                    <div class="payment-info-value payment-info-amount">Rp <?= number_format($transaction['total_price'], 0, ',', '.'); ?></div>
                                </div>
                            </div>
                            <p class="payment-info-note">Setelah transfer, upload bukti pembayaran di bawah agar proses verifikasi dapat berjalan cepat.</p>
                        </div>
                    </div>

                    <h3>Detail Pesanan</h3>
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
                                    <?= htmlspecialchars($transaction['quantity']); ?> penumpang
                                </div>
                            </div>
                        </div>
                        <div class="order-total-section">
                            <div class="order-total-row">
                                <span>Total Harga:</span>
                                <span>Rp <?= number_format($transaction['total_price'], 0, ',', '.'); ?></span>
                            </div>
                        </div>
                    </div>

                    <h3>Upload Bukti Pembayaran</h3>
                    <form action="" method="post" enctype="multipart/form-data">
                        <div class="form-group">
                            <label for="payment_proof">Bukti Pembayaran (JPG/PNG/PDF) *</label>
                            <input type="file" name="payment_proof" id="payment_proof" accept=".jpg,.jpeg,.png,.pdf" required>
                            <small class="form-hint">Format: JPG, PNG, atau PDF. Ukuran maksimal: 5MB</small>
                        </div>

                        <div class="form-actions">
                            <button type="submit" class="button">Upload Bukti Pembayaran</button>
                            <a href="<?= BASE_URL ?>/customer/tickets/history.php" class="button-secondary">Batal</a>
                        </div>
                    </form>
                </section>
            </main>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            if ('<?= htmlspecialchars($error); ?>') {
                window.showErrorModal('Error', '<?= htmlspecialchars($error); ?>');
            }
        });
    </script>
</body>
</html>

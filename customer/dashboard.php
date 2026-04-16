<?php

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../helpers/functions.php';

if (!isCustomer()) {
    redirect('/index.php');
}

$username = $_SESSION['user']['username'] ?? null;
$login_success = $_GET['login_success'] ?? null;
$success_message = $_GET['success'] ?? null;
$error_message = $_GET['error'] ?? null;

$waiting_payment_count = $pdo->prepare("SELECT COUNT(*) as count FROM transactions WHERE user_id = :user_id AND status = 'waiting_payment'");
$waiting_payment_count->execute([':user_id' => $_SESSION['user']['id']]);
$waiting_payment_count = $waiting_payment_count->fetch()['count'] ?? 0;

$waiting_approval_count = $pdo->prepare("SELECT COUNT(*) as count FROM transactions WHERE user_id = :user_id AND status = 'waiting_approval'");
$waiting_approval_count->execute([':user_id' => $_SESSION['user']['id']]);
$waiting_approval_count = $waiting_approval_count->fetch()['count'] ?? 0;

$approved_count = $pdo->prepare("SELECT COUNT(*) as count FROM transactions WHERE user_id = :user_id AND status = 'approved'");
$approved_count->execute([':user_id' => $_SESSION['user']['id']]);
$approved_count = $approved_count->fetch()['count'] ?? 0;

$denied_count = $pdo->prepare("SELECT COUNT(*) as count FROM transactions WHERE user_id = :user_id AND status = 'denied'");
$denied_count->execute([':user_id' => $_SESSION['user']['id']]);
$denied_count = $denied_count->fetch()['count'] ?? 0;

$cancelled_count = $pdo->prepare("SELECT COUNT(*) as count FROM transactions WHERE user_id = :user_id AND status = 'cancelled'");
$cancelled_count->execute([':user_id' => $_SESSION['user']['id']]);
$cancelled_count = $cancelled_count->fetch()['count'] ?? 0;

$total_spent = $pdo->prepare("SELECT SUM(total_price) as total FROM transactions WHERE user_id = :user_id AND status = 'approved'");
$total_spent->execute([':user_id' => $_SESSION['user']['id']]);
$total_spent = $total_spent->fetch()['total'] ?? 0;

// Upload payment proof handling
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $transactionId = intval($_POST['transaction_id'] ?? 0);
    $file = $_FILES['payment_proof'] ?? null;

    if ($transactionId && $file && $file['error'] === 0) {
        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed_extensions = ['jpg', 'jpeg', 'png', 'pdf'];

        if (!in_array($extension, $allowed_extensions)) {
            redirect('/customer/tickets/history.php?error=' . urlencode('Format file tidak valid. Gunakan JPG, PNG, atau PDF.'));
        }

        if (!is_dir(__DIR__ . '/../uploads')) {
            mkdir(__DIR__ . '/../uploads', 0755, true);
        }

        $filename = 'uploads/proof_' . time() . '_' . uniqid() . '.' . $extension;
        if (move_uploaded_file($file['tmp_name'], __DIR__ . '/../' . $filename)) {
            $stmt = $pdo->prepare("
                UPDATE transactions
                SET payment_proof_path = :path, status = 'waiting_approval'
                WHERE id = :id AND user_id = :user_id
            ");
            $stmt->execute([
                'path' => '/' . $filename,
                'id' => $transactionId,
                'user_id' => $_SESSION['user']['id']
            ]);
            redirect('/customer/tickets/history.php?success=' . urlencode('Bukti pembayaran berhasil diupload! Menunggu persetujuan.'));
        } else {
            redirect('/customer/tickets/history.php?error=' . urlencode('Gagal upload file. Silakan coba lagi.'));
        }
    } else {
        redirect('/customer/tickets/history.php?error=' . urlencode('Silakan pilih file bukti pembayaran.'));
    }
}

// Fetch all available flights
$flights = $pdo->query("
    SELECT f.*, a.airline_name, a.airline_code, a.no_handphone AS airline_phone, orig.airport_code as origin_code, orig.airport_name as origin_name,
           dest.airport_code as destination_code, dest.airport_name as destination_name
    FROM flights f
    LEFT JOIN airlines a ON f.airline_id = a.id
    LEFT JOIN airports orig ON f.origin = orig.id
    LEFT JOIN airports dest ON f.destination = dest.id
    ORDER BY f.departure ASC
")->fetchAll();

// Fetch waiting_payment transactions for this customer
$waiting_payments = $pdo->prepare("
    SELECT t.*, t.id as transaction_id, f.flight_name, f.departure, a.airline_name, a.airline_code, a.no_handphone AS airline_phone,
           orig.airport_code as origin_code, dest.airport_code as destination_code, orig.airport_name as origin_name, dest.airport_name as destination_name
    FROM transactions t
    JOIN flights f ON t.flight_id = f.id
    LEFT JOIN airlines a ON f.airline_id = a.id
    LEFT JOIN airports orig ON f.origin = orig.id
    LEFT JOIN airports dest ON f.destination = dest.id
    WHERE t.user_id = :user_id AND t.status = 'waiting_payment'
    ORDER BY t.created_at DESC
");
$waiting_payments->execute([':user_id' => $_SESSION['user']['id']]);
$waiting_payments = $waiting_payments->fetchAll();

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
                        <li class="nav-item"><a href="<?= BASE_URL ?>/customer/dashboard.php" class="active">Dashboard</a></li>
                        <li class="nav-item"><a href="<?= BASE_URL ?>/customer/flights/search.php">Cari Penerbangan</a></li>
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
                        <h1>Dashboard Pelanggan</h1>
                        <p class="page-subtitle">Selamat datang, <?= htmlspecialchars($username); ?>!</p>
                    </div>
                </header>

                <div class="stats-grid">
                    <section class="stats-card">
                        <div class="stats-label">Menunggu Pembayaran</div>
                        <div class="stats-value warning"><?= number_format($waiting_payment_count); ?></div>
                    </section>
                    <section class="stats-card">
                        <div class="stats-label">Menunggu Persetujuan</div>
                        <div class="stats-value warning"><?= number_format($waiting_approval_count); ?></div>
                    </section>
                    <section class="stats-card">
                        <div class="stats-label">Disetujui</div>
                        <div class="stats-value success"><?= number_format($approved_count); ?></div>
                    </section>
                    <section class="stats-card">
                        <div class="stats-label">Ditolak</div>
                        <div class="stats-value cancel"><?= number_format($denied_count); ?></div>
                    </section>
                    <section class="stats-card">
                        <div class="stats-label">Dicancel</div>
                        <div class="stats-value cancel"><?= number_format($cancelled_count); ?></div>
                    </section>
                    <section class="stats-card">
                        <div class="stats-label">Total Pengeluaran</div>
                        <div class="stats-value revenue">Rp <?= number_format($total_spent, 0, ',', '.'); ?></div>
                    </section>
                </div>

                <section class="card section-card">
                    <div class="page-heading">
                        <div>
                            <h2>Jadwal Penerbangan Tersedia</h2>
                        </div>
                    </div>
                    <div class="table-card">
                        <table>
                            <thead>
                                <tr>
                                    <th>Rute Penerbangan</th>
                                    <th>Nama Maskapai</th>
                                    <th>No HP Maskapai</th>
                                    <th>Waktu Keberangkatan</th>
                                    <th>Harga Tiket</th>
                                    <th>Stok Kursi</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($flights): ?>
                                    <?php foreach ($flights as $f): ?>
                                        <?php 
                                            $departure_date = new DateTime($f['departure']);
                                            $formatted_departure = $departure_date->format('d/m/Y H:i');
                                        ?>
                                        <tr>
                                            <td><?= htmlspecialchars($f['origin_name'] . ' → ' . $f['destination_name']); ?></td>
                                            <td><?= htmlspecialchars($f['airline_code'] . ' - ' . $f['airline_name']); ?></td>
                                            <td><?= htmlspecialchars($f['airline_phone'] ?? '-'); ?></td>
                                            <td><?= htmlspecialchars($formatted_departure); ?></td>
                                            <td>Rp <?= number_format($f['price'], 0, ',', '.'); ?></td>
                                            <td><?= htmlspecialchars($f['stock']); ?></td>
                                            <td>
                                                <a href="<?= BASE_URL ?>/customer/flights/select.php?flight_id=<?= $f['id']; ?>" class="button-link">Pesan</a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="7">Tidak ada jadwal penerbangan tersedia.</td>
                                    </tr>
                                <?php endif; ?>            
                            </tbody>
                        </table>
                    </div>
                </section>

                <?php if ($waiting_payments): ?>
                <section class="card section-card">
                    <div class="page-heading">
                        <div>
                            <h2>Transaksi Menunggu Pembayaran</h2>
                        </div>
                        <a href="<?= BASE_URL ?>/customer/tickets/history.php?status=waiting_payment" class="button-link">Lihat Semua</a>
                    </div>
                    <div class="table-card">
                        <table>
                            <thead>
                                <tr>
                                    <th>Rute Penerbangan</th>
                                    <th>Nama Maskapai</th>
                                    <th>No HP Maskapai</th>
                                    <th>Waktu Keberangkatan</th>
                                    <th>Total Harga</th>
                                    <th>Jumlah Penumpang</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($waiting_payments as $wp): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($wp['origin_name'] . ' → ' . $wp['destination_name']); ?></td>
                                        <td><?= htmlspecialchars($wp['airline_code'] . ' - ' . $wp['airline_name']); ?></td>
                                        <td><?= htmlspecialchars($wp['airline_phone'] ?? '-'); ?></td>
                                        <td>
                                            <?php if (!empty($wp['departure'])): ?>
                                                <?= htmlspecialchars((new DateTime($wp['departure']))->format('d/m/Y H:i')); ?>
                                            <?php else: ?>
                                                -
                                            <?php endif; ?>
                                        </td>
                                        <td>Rp <?= number_format($wp['total_price'], 0, ',', '.'); ?></td>
                                        <td><?= htmlspecialchars($wp['quantity']); ?></td>
                                        <td class="table-actions">
                                            <a href="<?= BASE_URL ?>/customer/booking/payment.php?transaction_id=<?= $wp['transaction_id']; ?>" class="button-link">Upload Bukti</a>
                                            <a href="<?= BASE_URL ?>/customer/booking/cancel.php?id=<?= $wp['transaction_id']; ?>" class="button-link">Batal</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </section>
                <?php endif; ?>
            </main>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            <?php if ($login_success): ?>
            window.showSuccessModal('Login Berhasil', 'Selamat datang kembali, <?= htmlspecialchars($username); ?>!');
            <?php endif; ?>
            <?php if ($success_message): ?>
            window.showSuccessModal('Sukses', '<?= htmlspecialchars($success_message); ?>');
            <?php endif; ?>
            <?php if ($error_message): ?>
            window.showErrorModal('Gagal', '<?= htmlspecialchars($error_message); ?>');
            <?php endif; ?>
        });
    </script>
</body>
</html>
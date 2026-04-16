<?php

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../helpers/functions.php';

if (!isAdmin()) {
    redirect('/index.php');
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : null;
if (!$id) {
    redirect('/admin/flights/index.php');
}

$stmt = $pdo->prepare("SELECT * FROM flights WHERE id = :id");
$stmt->execute([':id' => $id]);
$flight = $stmt->fetch();

if (!$flight) {
    redirect('/admin/flights/index.php?error=Jadwal penerbangan tidak ditemukan');
}

// Get airlines and airports for dropdowns
$airlines = $pdo->query("SELECT * FROM airlines ORDER BY airline_name ASC")->fetchAll();
$airports = $pdo->query("SELECT * FROM airports ORDER BY city ASC")->fetchAll();

$error = null;
$success = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $flightName = trim($_POST['flight_name'] ?? '');
    $airlineId = trim($_POST['airline_id'] ?? '');
    $origin = trim($_POST['origin'] ?? '');
    $destination = trim($_POST['destination'] ?? '');
    $departure = $_POST['departure'] ?? '';
    $price = $_POST['price'] ?? '';

    if (empty($flightName) || empty($airlineId) || empty($origin) || empty($destination) || empty($departure) || empty($price)) {
        $error = "Semua field wajib diisi.";
    } elseif (!is_numeric($price) || $price <= 0) {
        $error = "Harga tidak valid.";
    }

    if (!$error) {
        $stmt = $pdo->prepare("
            UPDATE flights 
            SET 
                flight_name = :flight_name,
                airline_id = :airline_id,
                origin = :origin,
                destination = :destination,
                departure = :departure,
                price = :price
            WHERE id = :id
        ");

        $updated = $stmt->execute([
            ':flight_name' => $flightName,
            ':airline_id' => $airlineId,
            ':origin' => $origin,
            ':destination' => $destination,
            ':departure' => $departure,
            ':price' => $price,
            ':id' => $id
        ]);

        if ($updated) {
            $success = "Jadwal penerbangan berhasil diperbarui.";
            redirect('/admin/flights/index.php?success=Jadwal penerbangan berhasil diperbarui');
        } else {
            $error = "Database error: Gagal menyimpan jadwal penerbangan.";
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Jadwal | E-ticketing</title>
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
                        <li class="nav-item"><a href="<?= BASE_URL ?>/admin/flights/index.php" class="active">Jadwal Penerbangan</a></li>
                        <li class="nav-item"><a href="<?= BASE_URL ?>/admin/transactions/all.php">Riwayat Pembayaran</a></li>
                        <li class="nav-item"><a href="<?= BASE_URL ?>/admin/reports/sales.php">Laporan Penjualan</a></li>
                    </ul>
                </div>
                <div class="logout-section">
                    <a href="<?= BASE_URL ?>/auth/logout.php" class="button-link logout-button">Logout</a>
                </div>
            </aside>
            <main>
                <header class="page-heading">
                    <div>
                        <h1>Edit Jadwal Penerbangan</h1>
                        <p class="page-subtitle">Perbarui detail jadwal penerbangan.</p>
                    </div>
                    <a href="<?= BASE_URL ?>/admin/flights/index.php" class="button-link">Kembali ke Jadwal</a>
                </header>

                <?php if ($error): ?>
                    <div class="error-box hidden"><?= htmlspecialchars($error); ?></div>
                <?php endif; ?>
                <?php if ($success): ?>
                    <div class="notice hidden"><?= htmlspecialchars($success); ?></div>
                <?php endif; ?>

                <section class="card section-card">
                    <form action="" method="post">
                        <div class="form-group">
                            <label for="flight_name">Nama Penerbangan *</label>
                            <input type="text" name="flight_name" id="flight_name" value="<?= htmlspecialchars($flight['flight_name'] ?? '') ?>" placeholder="e.g. GA-100" required>
                        </div>
                        <div class="form-group">
                            <label for="airline_id">Maskapai *</label>
                            <select name="airline_id" id="airline_id" required>
                                <option value="">-- Pilih Maskapai --</option>
                                <?php foreach ($airlines as $airline): ?>
                                    <option value="<?= $airline['id']; ?>" <?= ($flight['airline_id'] == $airline['id']) ? 'selected' : ''; ?>>
                                        <?= htmlspecialchars($airline['airline_code'] . ' - ' . $airline['airline_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="origin">Bandara Keberangkatan *</label>
                            <select name="origin" id="origin" required>
                                <option value="">-- Pilih Bandara Keberangkatan --</option>
                                <?php foreach ($airports as $airport): ?>
                                    <option value="<?= $airport['id']; ?>" <?= ($flight['origin'] == $airport['id']) ? 'selected' : ''; ?>>
                                        <?= htmlspecialchars($airport['airport_code'] . ' - ' . $airport['airport_name'] . ' (' . $airport['city'] . ')'); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="destination">Bandara Tujuan *</label>
                            <select name="destination" id="destination" required>
                                <option value="">-- Pilih Bandara Tujuan --</option>
                                <?php foreach ($airports as $airport): ?>
                                    <option value="<?= $airport['id']; ?>" <?= ($flight['destination'] == $airport['id']) ? 'selected' : ''; ?>>
                                        <?= htmlspecialchars($airport['airport_code'] . ' - ' . $airport['airport_name'] . ' (' . $airport['city'] . ')'); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="departure">Waktu Keberangkatan *</label>
                            <input type="datetime-local" name="departure" id="departure" value="<?= htmlspecialchars($flight['departure'] ? date('Y-m-d\TH:i', strtotime($flight['departure'])) : '') ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="price">Harga (Rp) *</label>
                            <input type="number" name="price" id="price" step="0.01" value="<?= htmlspecialchars($flight['price'] ?? '') ?>" required>
                        </div>
                        <div class="form-actions">
                            <button type="submit" class="button">Simpan</button>
                            <a href="<?= BASE_URL ?>/admin/flights/index.php" class="button-secondary">Batal</a>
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
    </script>
</body>
</html>
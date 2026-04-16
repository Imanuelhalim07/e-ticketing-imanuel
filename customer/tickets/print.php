<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../helpers/functions.php';

if (!isCustomer()) {
    redirect('/index.php');
}

$transaction_id = $_GET['transaction_id'] ?? null;

if (!$transaction_id) {
    redirect('/customer/tickets/history.php');
}

// Get transaction details
$stmt = $pdo->prepare("
    SELECT t.*, t.id as transaction_id, f.flight_name, f.departure, a.airline_name, a.airline_code, orig.airport_name as origin_name, orig.airport_code as origin_code,
           orig.city as origin_city, dest.airport_name as destination_name, dest.airport_code as destination_code,
           dest.city as destination_city
    FROM transactions t
    JOIN flights f ON t.flight_id = f.id
    LEFT JOIN airlines a ON f.airline_id = a.id
    LEFT JOIN airports orig ON f.origin = orig.id
    LEFT JOIN airports dest ON f.destination = dest.id
    WHERE t.id = :id AND t.user_id = :user_id AND t.status = 'approved'
");
$stmt->execute([
    ':id' => $transaction_id,
    ':user_id' => $_SESSION['user']['id']
]);
$transaction = $stmt->fetch();

if (!$transaction) {
    redirect('/customer/tickets/history.php?error=Tiket tidak ditemukan atau belum disetujui');
}

// Decode passengers data
$passengers = json_decode($transaction['passengers_data'] ?? '[]', true);

$departure_time = new DateTime($transaction['departure']);
$formatted_departure = $departure_time->format('d/m/Y');
$formatted_time = $departure_time->format('H:i');

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>E-Tiket | <?= htmlspecialchars($transaction['flight_name']); ?></title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/css/style.css">
    <style>
        .print-button {
            text-align: center;
            margin-bottom: 1rem;
        }
        .print-button button {
            background-color: var(--success);
            color: white;
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 4px;
            cursor: pointer;
            font-size: 1rem;
            font-weight: bold;
        }
        .print-button button:hover {
            background-color: #0d5e56;
        }
        @media print {
            .print-button {
                display: none;
            }
        }
    </style>
</head>
<body>
    <div class="print-button">
        <button onclick="window.print();">Cetak E-Tiket</button>
    </div>

    <div class="ticket">
        <div class="ticket-header">
            <div class="airline-info">
                <div class="airline-logo"><?= htmlspecialchars($transaction['airline_code']); ?></div>
                <div>
                    <div class="airline-name-large">
                        <?= htmlspecialchars($transaction['airline_name']); ?>
                    </div>
                    <div class="airline-flight-small">
                        <?= htmlspecialchars($transaction['flight_name']); ?>
                    </div>
                </div>
            </div>
            <div class="ticket-number">
                <div class="ticket-number-label">Nomor Booking</div>
                <div class="ticket-number-value">E-<?= str_pad($transaction['transaction_id'], 6, '0', STR_PAD_LEFT); ?></div>
            </div>
        </div>

        <div class="ticket-content">
            <div class="flight-route">
                <div class="airport">
                    <div class="airport-code"><?= htmlspecialchars($transaction['origin_code']); ?></div>
                    <div class="airport-name"><?= htmlspecialchars($transaction['origin_name']); ?></div>
                    <div class="airport-city"><?= htmlspecialchars($transaction['origin_city']); ?></div>
                </div>
                <div class="flight-time">
                    <div class="departure-time"><?= htmlspecialchars($formatted_time); ?></div>
                    <div class="departure-date"><?= htmlspecialchars($formatted_departure); ?></div>
                </div>
                <div class="airport">
                    <div class="airport-code"><?= htmlspecialchars($transaction['destination_code']); ?></div>
                    <div class="airport-name"><?= htmlspecialchars($transaction['destination_name']); ?></div>
                    <div class="airport-city"><?= htmlspecialchars($transaction['destination_city']); ?></div>
                </div>
            </div>

            <div class="flight-details">
                <div class="detail-item">
                    <div class="detail-label">Maskapai</div>
                    <div class="detail-value"><?= htmlspecialchars($transaction['airline_name']); ?></div>
                </div>
                <div class="detail-item">
                    <div class="detail-label">Penerbangan</div>
                    <div class="detail-value"><?= htmlspecialchars($transaction['flight_name']); ?></div>
                </div>
                <div class="detail-item">
                    <div class="detail-label">Jumlah Penumpang</div>
                    <div class="detail-value"><?= htmlspecialchars($transaction['quantity']); ?> orang</div>
                </div>
                <div class="detail-item">
                    <div class="detail-label">Total Harga</div>
                    <div class="detail-value price">Rp <?= number_format($transaction['total_price'], 0, ',', '.'); ?></div>
                </div>
            </div>

            <div>
                <div class="section-margin-bottom">
                    <h3 class="section-title">Penumpang</h3>
                </div>
                <div class="passengers-layout">
                    <?php if (is_array($passengers) && count($passengers) > 0): ?>
                        <?php foreach ($passengers as $index => $passenger): ?>
                            <div class="passenger">
                                <div class="passenger-label">Penumpang <?= $index + 1; ?></div>
                                <div class="passenger-name"><?= htmlspecialchars($passenger['name'] ?? 'N/A'); ?></div>
                                <div class="passenger-label">ID:</div>
                                <div class="passenger-id"><?= htmlspecialchars($passenger['id'] ?? 'N/A'); ?></div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="full-width-grid">Data penumpang tidak tersedia.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="ticket-footer">
            <p>
                <strong>Penting:</strong> Tunjukkan e-tiket ini beserta ID Anda saat check-in di maskapai penerbangan.
                E-tiket ini sah untuk penerbangan yang tercantum di atas.
            </p>
            <p class="print-footer">
                Dicetak dengan sistem E-Ticketing-Imanuel | <?= date('d/m/Y H:i'); ?>
            </p>
        </div>
    </div>
</body>
</html>

<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../helpers/functions.php';

if (!isCustomer()) {
    redirect('/index.php');
}

$id = $_GET['id'] ?? 0;
if ($_POST) {
    $id = $_POST['id'] ?? 0;
}

if (!$id) {
    redirect('/customer/dashboard.php?error=Invalid ID');
}

$stmt = $pdo->prepare("SELECT t.*, f.flight_name FROM transactions t JOIN flights f ON t.flight_id = f.id WHERE t.id = :id AND t.user_id = :user_id AND (t.status = 'approved' OR t.status = 'waiting_payment')");
$stmt->execute([
    ':id' => $id,
    ':user_id' => $_SESSION['user']['id']
]);
$transaction = $stmt->fetch();

if (!$transaction) {
    redirect('/customer/dashboard.php?error=Booking not found or cannot be cancelled');
}

if ($_POST) {
    $stmt = $pdo->prepare("UPDATE transactions SET status = 'cancelled' WHERE id = :id");
    if ($stmt->execute([':id' => $id])) {
        redirect('/customer/dashboard.php?success=Booking cancelled successfully');
    } else {
        redirect('/customer/dashboard.php?error=Failed to cancel');
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cancel Booking | E-Ticketing</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/css/style.css">
</head>
<body class="app-shell">
    <div class="page-shell">
        <div class="customer-layout">
            <aside class="sidebar"><!-- sidebar content --></aside>
            <main>
                <header class="page-heading">
                    <h1>Cancel Booking</h1>
                </header>
                <section class="card section-card">
                    <p>Are you sure to cancel booking #<?= $transaction['id']; ?> (<?= htmlspecialchars($transaction['flight_name'] ?? '-'); ?>)?</p>
                    <form method="post">
                        <input type="hidden" name="id" value="<?= $id; ?>">
                        <div class="button-group">
                            <button type="submit" class="button" onclick="return confirm('Confirm cancel?')">Yes, Cancel</button>
                            <a href="<?= BASE_URL ?>/customer/dashboard.php" class="button-secondary">Back</a>
                        </div>
                    </form>
                </section>
            </main>
        </div>
    </div>
</body>
</html>

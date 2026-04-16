<?php

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../helpers/functions.php';

if (!isAdmin()) {
    redirect('/index.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $flightId = intval($_POST['id'] ?? 0);

    if ($flightId > 0) {
        $stmt = $pdo->prepare("DELETE FROM flights WHERE id = :id");
        $stmt->execute(['id' => $flightId]);
        redirect('/admin/dashboard.php?success=' . urlencode('Flight berhasil dihapus.'));
    }
}
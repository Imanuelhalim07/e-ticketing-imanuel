<?php

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../helpers/functions.php';

if (!isAdmin()) {
    redirect('/index.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $transactionId = intval($_POST['id'] ?? 0);

    if ($transactionId > 0) {
        // Check current status first
        $stmt = $pdo->prepare("SELECT status FROM transactions WHERE id = :id");
        $stmt->execute(['id' => $transactionId]);
        $transaction = $stmt->fetch();
        
        if ($transaction && $transaction['status'] === 'waiting_approval') {
            $stmt = $pdo->prepare("UPDATE transactions SET status = 'approved' WHERE id = :id");
            $stmt->execute(['id' => $transactionId]);
            redirect('/admin/dashboard.php?success=' . urlencode('Transaksi berhasil disetujui.'));
        } else {
            redirect('/admin/dashboard.php?error=' . urlencode('Hanya transaksi dengan status menunggu persetujuan yang bisa disetujui.'));
        }
    }
}
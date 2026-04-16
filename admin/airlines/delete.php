<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../helpers/functions.php';

if (!isAdmin()) {
    redirect('/index.php');
}

if ($_SERVER['REQUEST_METHOD'] != 'POST') {
    redirect('/admin/airlines/index.php');
}

$id = $_POST['id'] ?? null;

if (!$id) {
    redirect('/admin/airlines/index.php?error=ID tidak valid');
}

try {
    $stmt = $pdo->prepare("DELETE FROM airlines WHERE id = :id");
    $stmt->execute([':id' => $id]);
    redirect('/admin/airlines/index.php?success=Maskapai berhasil dihapus');
} catch (Exception $e) {
    redirect('/admin/airlines/index.php?error=Gagal menghapus maskapai: ' . $e->getMessage());
}

<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../helpers/functions.php';

if (!isAdmin()) {
    redirect('/index.php');
}

if ($_SERVER['REQUEST_METHOD'] != 'POST') {
    redirect('/admin/airports/index.php');
}

$id = $_POST['id'] ?? null;

if (!$id) {
    redirect('/admin/airports/index.php?error=ID tidak valid');
}

try {
    $stmt = $pdo->prepare("DELETE FROM airports WHERE id = :id");
    $stmt->execute([':id' => $id]);
    redirect('/admin/airports/index.php?success=Bandara berhasil dihapus');
} catch (Exception $e) {
    redirect('/admin/airports/index.php?error=Gagal menghapus bandara: ' . $e->getMessage());
}

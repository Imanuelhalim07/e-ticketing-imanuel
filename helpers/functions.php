<?php

function isLoggedIn() {
    return isset($_SESSION['user']);
}

function isAdmin() {
    return isset($_SESSION['user']) && $_SESSION['user']['role'] == 'admin';
}

function isCustomer() {
    return isset($_SESSION['user']) && $_SESSION['user']['role'] == 'customer';
}

if (!defined('BASE_URL')) {
    define('BASE_URL', '/E-Ticketing-Imanuel');
}

function redirect($url) {
    $base = defined('BASE_URL') ? BASE_URL : '';
    if (strpos($url, '/') === 0) {
        $url = $base . $url;
    }
    header("Location: $url");
    exit();
}

function getActiveNavPage() {
    $path = basename($_SERVER['PHP_SELF']);
    $dir = basename(dirname($_SERVER['PHP_SELF']));
    
    if (strpos($path, 'payment.php') !== false || strpos($path, 'confirm.php') !== false || strpos($path, 'book.php') !== false || $dir === 'booking') {
        return 'search.php'; // Active 'Cari Penerbangan'
    }
    
    return $path;
}

function columnExists(PDO $pdo, string $table, string $column): bool {
    try {
        $stmt = $pdo->prepare("SHOW COLUMNS FROM `$table` LIKE :column");
        $stmt->execute([':column' => $column]);
        return (bool) $stmt->fetch();
    } catch (Exception $e) {
        return false;
    }
}

function ensureColumnExists(PDO $pdo, string $table, string $column, string $definition): void {
    if (!columnExists($pdo, $table, $column)) {
        try {
            $pdo->exec("ALTER TABLE `$table` ADD COLUMN `$column` $definition");
        } catch (Exception $e) {
            // ignore schema migration failure here; application can continue if column already exists or db user lacks permission
        }
    }
}

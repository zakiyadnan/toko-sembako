<?php
// Pastikan session aktif
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Cek login untuk admin
 */
function cekLoginAdmin() {
    if (!isset($_SESSION['admin'])) {
        header("Location: login.php");
        exit;
    }
}

/**
 * Cek login untuk user biasa
 */
function cekLoginUser() {
    if (!isset($_SESSION['user'])) {
        header("Location: ../login.php");
        exit;
    }
}

/**
 * Format angka ke rupiah
 */
function formatRupiah($angka) {
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

/**
 * Escape output (untuk keamanan XSS)
 */
function e($string) {
    return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
}

/**
 * Redirect dengan pesan
 */
function redirect($url, $message = null, $type = 'success') {
    if ($message) {
        $_SESSION['flash_message'] = [
            'text' => $message,
            'type' => $type
        ];
    }
    header("Location: $url");
    exit;
}

/**
 * Tampilkan pesan flash
 */
function flashMessage() {
    if (isset($_SESSION['flash_message'])) {
        $msg = $_SESSION['flash_message'];
        echo '<div class="alert alert-' . e($msg['type']) . ' alert-dismissible fade show" role="alert">';
        echo e($msg['text']);
        echo '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>';
        echo '</div>';
        unset($_SESSION['flash_message']);
    }
}

/**
 * Helper untuk query cepat
 */
function db() {
    static $pdo;
    if (!$pdo) {
        require __DIR__ . '/../config/db.php';
        $pdo = $db; // pastikan di db.php ada variabel $db yang berisi koneksi PDO
    }
    return $pdo;
}

/**
 * Ambil semua data dari tabel
 */
function getAll($table) {
    $stmt = db()->query("SELECT * FROM $table");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Ambil data berdasarkan ID
 */
function getById($table, $id) {
    $stmt = db()->prepare("SELECT * FROM $table WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

/**
 * Hapus data berdasarkan ID
 */
function deleteById($table, $id) {
    $stmt = db()->prepare("DELETE FROM $table WHERE id = ?");
    return $stmt->execute([$id]);
}
?>

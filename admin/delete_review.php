<?php
session_start();
require_once '../db.php';

// Pastikan user sudah login sebagai admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

// Validasi parameter id ulasan
$reviewId = isset($_POST['id']) ? filter_var($_POST['id'], FILTER_VALIDATE_INT) : null;
if ($reviewId === false || $reviewId === null) {
    header('Location: admin_dashboard.php');
    exit;
}

// Hapus ulasan dari database
try {
    $stmt = $pdo->prepare("DELETE FROM reviews WHERE id = :id");
    $stmt->execute(['id' => $reviewId]);
    $_SESSION['success'] = "Ulasan berhasil dihapus!";
} catch (PDOException $e) {
    $_SESSION['error'] = "Gagal menghapus ulasan: " . $e->getMessage();
}

header('Location: admin_dashboard.php');
exit;
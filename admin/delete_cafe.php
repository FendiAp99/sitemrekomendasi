<?php
session_start();
require_once '../db.php';

// Cek authentication
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

// Cek if GET or POST request
$id = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id'])) {
    $id = $_POST['id'];
} elseif ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['id'])) {
    $id = $_GET['id'];
}

if ($id) {
    try {
        // Get image path before deleting record
        $stmt = $pdo->prepare("SELECT gambar FROM cafe WHERE id = ?");
        $stmt->execute([$id]);
        $cafe = $stmt->fetch();

        // Delete record from database
        $stmt = $pdo->prepare("DELETE FROM cafe WHERE id = ?");
        $stmt->execute([$id]);

        // If delete successful and image exists, delete the image file
        if ($cafe && !empty($cafe['gambar'])) {
            // Convert relative URL path to filesystem path
            $image_url = $cafe['gambar'];
            // Remove leading slash if present
            if (strpos($image_url, '/') === 0) {
                $image_url = substr($image_url, 1);
            }
            
            $image_path = dirname(dirname(__FILE__)) . '/' . $image_url;
            
            if (file_exists($image_path)) {
                unlink($image_path);
            }
        }

        $_SESSION['success'] = "Cafe berhasil dihapus!";
    } catch (PDOException $e) {
        $_SESSION['error'] = "Gagal menghapus cafe: " . $e->getMessage();
    }
} else {
    $_SESSION['error'] = "ID cafe tidak ditemukan";
}

header('Location: admin_dashboard.php');
exit;
?>
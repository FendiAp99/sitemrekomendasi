<?php
session_start();
require_once '../db.php';

// Error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Periksa jika user telah login dan memiliki role user
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'user') {
    header('Location: login.php');
    exit;
}

// Periksa jika request method adalah POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: jelajah2.php');
    exit;
}

// Dapatkan data dari form
$cafe_id = filter_var($_POST['cafe_id'] ?? 0, FILTER_VALIDATE_INT);
$rating = filter_var($_POST['rating'] ?? 0, FILTER_VALIDATE_INT);
$review_text = trim($_POST['review'] ?? '');
$user_id = $_SESSION['user_id'];

// Validasi data
if (!$cafe_id || $cafe_id <= 0) {
    $_SESSION['error'] = 'ID Kafe tidak valid.';
    header('Location: jelajah2.php');
    exit;
}

if (!$rating || $rating < 1 || $rating > 5) {
    $_SESSION['error'] = 'Rating harus antara 1-5.';
    header('Location: detail.php?id=' . $cafe_id);
    exit;
}

if (empty($review_text)) {
    $_SESSION['error'] = 'Ulasan tidak boleh kosong.';
    header('Location: detail.php?id=' . $cafe_id);
    exit;
}

try {
    // Cek apakah user sudah pernah memberikan ulasan pada kafe ini
    $stmt = $pdo->prepare("SELECT id FROM reviews WHERE user_id = :user_id AND cafe_id = :cafe_id");
    $stmt->execute([
        'user_id' => $user_id,
        'cafe_id' => $cafe_id
    ]);
    $existing_review = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $pdo->beginTransaction();
    
    if ($existing_review) {
        // Update ulasan yang sudah ada
        $stmt = $pdo->prepare("UPDATE reviews SET rating = :rating, comment = :comment, updated_at = NOW() WHERE id = :id");
        $stmt->execute([
            'rating' => $rating,
            'comment' => $review_text,
            'id' => $existing_review['id']
        ]);
        
        // Hapus foto lama jika ada update foto baru
        if (!empty($_FILES['images']['name'][0])) {
            $stmt = $pdo->prepare("SELECT filename FROM review_images WHERE review_id = :review_id");
            $stmt->execute(['review_id' => $existing_review['id']]);
            $old_images = $stmt->fetchAll(PDO::FETCH_COLUMN);
            
            foreach ($old_images as $old_image) {
                $image_path = '../uploads/reviews/' . $old_image;
                if (file_exists($image_path)) {
                    unlink($image_path);
                }
            }
            
            $stmt = $pdo->prepare("DELETE FROM review_images WHERE review_id = :review_id");
            $stmt->execute(['review_id' => $existing_review['id']]);
        }
        
        $review_id = $existing_review['id'];
        $message = 'Ulasan berhasil diperbarui.';
    } else {
        // Buat ulasan baru
        $stmt = $pdo->prepare("INSERT INTO reviews (user_id, cafe_id, rating, comment, created_at) VALUES (:user_id, :cafe_id, :rating, :comment, NOW())");
        $stmt->execute([
            'user_id' => $user_id,
            'cafe_id' => $cafe_id,
            'rating' => $rating,
            'comment' => $review_text
        ]);
        
        $review_id = $pdo->lastInsertId();
        $message = 'Ulasan berhasil ditambahkan.';
    }
    
    // Proses upload gambar jika ada
    if (!empty($_FILES['images']['name'][0])) {
        // Pastikan direktori exists
        $upload_dir = '../uploads/reviews/';
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
        $max_size = 2 * 1024 * 1024; // 2MB
        $max_files = 3;
        
        // Hitung jumlah file yang diupload
        $file_count = count($_FILES['images']['name']);
        if ($file_count > $max_files) {
            throw new Exception('Maksimal 3 gambar yang diperbolehkan.');
        }
        
        for ($i = 0; $i < $file_count; $i++) {
            // Periksa ukuran file
            if ($_FILES['images']['size'][$i] > $max_size) {
                throw new Exception('Ukuran file terlalu besar. Maksimal 2MB per file.');
            }
            
            // Periksa tipe file
            if (!in_array($_FILES['images']['type'][$i], $allowed_types)) {
                throw new Exception('Tipe file tidak didukung. Hanya JPG, PNG, dan GIF yang diperbolehkan.');
            }
            
            // Generate nama file unik
            $file_ext = pathinfo($_FILES['images']['name'][$i], PATHINFO_EXTENSION);
            $new_filename = 'review_' . $review_id . '_' . uniqid() . '.' . $file_ext;
            $upload_path = $upload_dir . $new_filename;
            
            // Upload file
            if (move_uploaded_file($_FILES['images']['tmp_name'][$i], $upload_path)) {
                // Simpan info gambar ke database
                $stmt = $pdo->prepare("INSERT INTO review_images (review_id, filename, uploaded_at) VALUES (:review_id, :filename, NOW())");
                $stmt->execute([
                    'review_id' => $review_id,
                    'filename' => $new_filename
                ]);
            } else {
                throw new Exception('Gagal mengupload gambar.');
            }
        }
    }
    
    // Update rating rata-rata kafe
    $stmt = $pdo->prepare("
        UPDATE cafe 
        SET rating = (SELECT AVG(rating) FROM reviews WHERE cafe_id = :cafe_id), 
            ulasan = (SELECT COUNT(*) FROM reviews WHERE cafe_id = :cafe_id)
        WHERE id = :cafe_id
    ");
    $stmt->execute(['cafe_id' => $cafe_id]);
    
    $pdo->commit();
    $_SESSION['success'] = $message;
    
} catch (Exception $e) {
    $pdo->rollBack();
    $_SESSION['error'] = 'Terjadi kesalahan: ' . $e->getMessage();
    error_log('Error adding review: ' . $e->getMessage());
}

// Redirect kembali ke halaman detail kafe
header('Location: detail.php?id=' . $cafe_id);
exit;
?>
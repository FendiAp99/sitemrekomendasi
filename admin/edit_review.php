<?php
session_start();
require_once '../db.php';

// Pastikan user sudah login sebagai admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

// Validasi parameter id ulasan
$reviewId = isset($_GET['id']) ? filter_var($_GET['id'], FILTER_VALIDATE_INT) : null;
if ($reviewId === false || $reviewId === null) {
    header('Location: admin_dashboard.php');
    exit;
}

// Ambil data ulasan dari database
$stmt = $pdo->prepare("SELECT * FROM reviews WHERE id = :id");
$stmt->execute(['id' => $reviewId]);
$review = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$review) {
    header('Location: admin_dashboard.php');
    exit;
}

// Proses pengeditan ulasan
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $stmt = $pdo->prepare("UPDATE reviews SET rating = :rating, comment = :comment WHERE id = :id");
        $stmt->execute([
            'rating' => $_POST['rating'],
            'comment' => $_POST['comment'],
            'id' => $reviewId
        ]);
        $_SESSION['success'] = "Ulasan berhasil diperbarui!";
        header('Location: admin_dashboard.php');
        exit;
    } catch (PDOException $e) {
        $_SESSION['error'] = "Gagal memperbarui ulasan: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Ulasan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-5">
        <h2>Edit Ulasan</h2>

        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?= $_SESSION['error'] ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>

        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?= $_SESSION['success'] ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>

        <form action="edit_review.php?id=<?= $reviewId ?>" method="POST">
            <div class="mb-3">
                <label class="form-label">Rating</label>
                <input type="number" class="form-control" name="rating" min="0" max="5" step="0.1" value="<?= htmlspecialchars($review['rating']) ?>" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Komentar</label>
                <textarea class="form-control" name="comment" rows="4" required><?= htmlspecialchars($review['comment']) ?></textarea>
            </div>
            <div class="text-end">
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                <a href="admin_dashboard.php" class="btn btn-secondary">Batal</a>
            </div>
        </form>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
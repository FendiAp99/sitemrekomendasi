<?php
session_start();
require_once '../db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

function getAllCafes($pdo) {
    $stmt = $pdo->query("SELECT * FROM cafe ORDER BY id DESC");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Handle form submission untuk menambah cafe
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add') {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO cafe (nama_kafe, kategori, rating, ulasan, alamat, deskripsi, jam_buka, jam_tutup, gambar) 
                VALUES (:nama_kafe, :kategori, :rating, :ulasan, :alamat, :deskripsi, :jam_buka, :jam_tutup, :gambar)
            ");

            // Handle file upload
            $gambar_path = 'uploads/default-cafe.jpg';
            if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] === 0) {
                $target_dir = "../uploads/";
                $file_extension = strtolower(pathinfo($_FILES["gambar"]["name"], PATHINFO_EXTENSION));
                $new_filename = uniqid() . '.' . $file_extension;
                $target_file = $target_dir . $new_filename;
                
                if (move_uploaded_file($_FILES["gambar"]["tmp_name"], $target_file)) {
                    $gambar_path = 'uploads/' . $new_filename;
                }
            }

            $stmt->execute([
                'nama_kafe' => $_POST['nama_kafe'],
                'kategori' => $_POST['kategori'],
                'rating' => $_POST['rating'],
                'ulasan' => $_POST['ulasan'],
                'alamat' => $_POST['alamat'],
                'deskripsi' => $_POST['deskripsi'],
                'jam_buka' => $_POST['jam_buka'],
                'jam_tutup' => $_POST['jam_tutup'],
                'gambar' => $gambar_path
            ]);

            $_SESSION['success'] = "Cafe berhasil ditambahkan!";
        } catch (PDOException $e) {
            $_SESSION['error'] = "Error: " . $e->getMessage();
        }
        header('Location: admin_dashboard.php');
        exit;
    }
}

$cafes = getAllCafes($pdo);
?>

<!-- Bagian HTML dan kode PHP lanjutan, dengan perbaikan pada jalur gambar -->
<!DOCTYPE html>
<html lang="id">
<head>
    <!-- kode head -->
</head>
<body>
    <!-- kode navbar dan sidebar -->

    <!-- Main Content -->
    <main class="col-md-10 content">
        <!-- Pesan Sukses dan Error -->
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?= $_SESSION['success'] ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>

        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?= $_SESSION['error'] ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>

        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">Daftar Cafe</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Gambar</th>
                                <th>Nama Kafe</th>
                                <th>Kategori</th>
                                <th>Rating</th>
                                <th>Ulasan</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($cafes as $cafe): ?>
                                <tr>
                                    <td><?= $cafe['id'] ?></td>
                                    <td>
                                        <img src="../<?= htmlspecialchars($cafe['gambar']) ?>" 
                                             alt="<?= htmlspecialchars($cafe['nama_kafe']) ?>" 
                                             class="cafe-image-preview">
                                    </td>
                                    <td><?= htmlspecialchars($cafe['nama_kafe']) ?></td>
                                    <td><?= htmlspecialchars($cafe['kategori']) ?></td>
                                    <td><?= $cafe['rating'] ?></td>
                                    <td><?= $cafe['ulasan'] ?></td>
                                    <td>
                                        <button class="btn btn-sm btn-warning" onclick="editCafe(<?= $cafe['id'] ?>)">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button class="btn btn-sm btn-danger" onclick="deleteCafe(<?= $cafe['id'] ?>)">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>
</body>
</html>

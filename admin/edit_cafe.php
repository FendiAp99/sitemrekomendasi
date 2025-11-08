<?php
// edit_cafe.php
session_start();
require_once '../db.php';

// Cek apakah user adalah admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

// Inisialisasi variabel $cafe
$cafe = null;

// Cek dan ambil data cafe berdasarkan ID
if (isset($_GET['id'])) {
    $cafe_id = $_GET['id'];
    $stmt = $pdo->prepare("SELECT * FROM cafe WHERE id = ?");
    $stmt->execute([$cafe_id]);
    $cafe = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$cafe) {
        $_SESSION['error'] = "Cafe tidak ditemukan!";
        header('Location: admin_dashboard.php');
        exit;
    }
} else {
    $_SESSION['error'] = "ID cafe tidak ditemukan!";
    header('Location: admin_dashboard.php');
    exit;
}

// Handle update submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $updateFields = [
            'nama_kafe' => $_POST['nama_kafe'],
            'kategori' => $_POST['kategori'],
            'rating' => $_POST['rating'],
            'ulasan' => $_POST['ulasan'],
            'alamat' => $_POST['alamat'],
            'deskripsi' => $_POST['deskripsi'],
            'harga' => $_POST['harga'],
            'status' => $_POST['jam_buka'],
            'tutup' => $_POST['jam_tutup']
        ];

        // Pastikan ada direktori uploads
        if (!is_dir('../uploads')) {
            mkdir('../uploads', 0755, true);
        }

        // Handle new image upload if provided
        if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] === 0) {
            $target_dir = "../uploads/";
            $file_extension = strtolower(pathinfo($_FILES["gambar"]["name"], PATHINFO_EXTENSION));
            $new_filename = uniqid() . '.' . $file_extension;
            $target_file = $target_dir . $new_filename;

            if (move_uploaded_file($_FILES["gambar"]["tmp_name"], $target_file)) {
                $updateFields['gambar'] = $target_file;
                
                // Hapus gambar lama jika ada
                if (!empty($cafe['gambar']) && file_exists($cafe['gambar'])) {
                    unlink($cafe['gambar']);
                }
            } else {
                $_SESSION['error'] = "Maaf, terjadi kesalahan saat meng-upload gambar.";
                header('Location: edit_cafe.php?id=' . $cafe_id);
                exit;
            }
        }

        // Build update query
        $sql = "UPDATE cafe SET ";
        $params = [];
        foreach ($updateFields as $key => $value) {
            $sql .= "$key = ?, ";
            $params[] = $value;
        }
        $sql = rtrim($sql, ", ");
        $sql .= " WHERE id = ?";
        $params[] = $cafe_id;

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        
        $_SESSION['success'] = "Data cafe berhasil diperbarui!";
        header('Location: admin_dashboard.php');
        exit;
    } catch (PDOException $e) {
        $_SESSION['error'] = "Error: " . $e->getMessage();
        header('Location: edit_cafe.php?id=' . $cafe_id);
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Cafe - Admin Kafe Soc.</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #8E44AD;
            --secondary-color: #5D3FD3;
            --accent-color: #FF9F1C;
            --light-color: #F8F9FA;
            --dark-color: #333333;
            --transition: all 0.3s ease;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f8f9fa;
        }
                /* Navbar styling */
                .navbar {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            padding: 0.7rem 0;
            transition: var(--transition);
            box-shadow: 0 2px 15px rgba(0, 0, 0, 0.1);
            z-index: 1030; /* Memastikan navbar selalu di atas konten lain */
        }
        
        .navbar.scrolled {
            padding: 0.5rem 0;
            background: var(--secondary-color);
        }
        
        .navbar-brand {
            font-size: 2rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .navbar-brand i {
            font-size: 2.2rem;
            color: var(--accent-color);
            filter: drop-shadow(0 0 2px rgba(255, 255, 255, 0.5));
        }
        
        .nav-item {
            position: relative;
            margin: 0 5px;
        }
        
        .nav-link {
            color: white !important;
            font-weight: 500;
            padding: 8px 15px !important;
            border-radius: 20px;
            transition: var(--transition);
        }
        
        .nav-link:hover {
            background: rgba(255, 255, 255, 0.15);
            transform: translateY(-2px);
        }
        
        .nav-link.active {
            background: rgba(255, 255, 255, 0.25);
            font-weight: 600;
        }
        
        .nav-link i {
            margin-right: 8px;
            font-size: 1.1rem;
        }
        .content {
            padding: 20px;
            margin-top: 20px;
        }
        .card {
            border-radius: 10px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .current-image {
            max-width: 200px;
            max-height: 200px;
            object-fit: cover;
            border-radius: 5px;
            margin: 10px 0;
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="admin_dashboard.php">
                <i class="fas fa-coffee"></i>
                Kafe Soc. <h6>Admin</h6>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="admin_dashboard.php">
                            <i class="fas fa-arrow-left"></i> Kembali ke Dashboard
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container content">
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?= $_SESSION['error'] ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>

        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">Edit Cafe: <?= htmlspecialchars($cafe['nama_kafe']) ?></h5>
            </div>
            <div class="card-body">
                <form action="edit_cafe.php?id=<?= $cafe['id'] ?>" method="POST" enctype="multipart/form-data">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Nama Kafe</label>
                            <input type="text" class="form-control" name="nama_kafe" 
                                   value="<?= htmlspecialchars($cafe['nama_kafe']) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Kategori</label>
                            <input type="text" class="form-control" name="kategori" 
                                   value="<?= htmlspecialchars($cafe['kategori']) ?>" required>
                        </div>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Rating</label>
                            <input type="number" class="form-control" name="rating" 
                                   value="<?= htmlspecialchars($cafe['rating']) ?>" min="0" max="5" step="0.1" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Jumlah Ulasan</label>
                            <input type="number" class="form-control" name="ulasan" 
                                   value="<?= htmlspecialchars($cafe['ulasan']) ?>" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Alamat</label>
                        <textarea class="form-control" name="alamat" rows="2" required><?= htmlspecialchars($cafe['alamat']) ?></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Deskripsi</label>
                        <textarea class="form-control" name="deskripsi" rows="3" required><?= htmlspecialchars($cafe['deskripsi']) ?></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Harga</label>
                        <textarea class="form-control" name="harga" rows="" required><?= htmlspecialchars($cafe['harga']) ?></textarea>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Jam Buka</label>
                            <input type="text" class="form-control" name="jam_buka" 
                                   value="<?= htmlspecialchars($cafe['status']) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Jam Tutup</label>
                            <input type="text" class="form-control" name="jam_tutup" 
                                   value="<?= htmlspecialchars($cafe['tutup']) ?>" required>
                        </div>
                    </div>

                                            <!-- Fasilitas Section (baru) -->
                                            <div class="mb-3">
                            <label class="form-label">Fasilitas</label>
                            <div class="row">
                                <div class="col-md-3">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="wifi" id="wifi">
                                        <label class="form-check-label" for="wifi">
                                            <i class="fas fa-wifi"></i> WiFi
                                        </label>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="parkir" id="parkir">
                                        <label class="form-check-label" for="parkir">
                                            <i class="fas fa-parking"></i> Parkir
                                        </label>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="smoking_area" id="smoking_area">
                                        <label class="form-check-label" for="smoking_area">
                                            <i class="fas fa-smoking"></i> Smoking Area
                                        </label>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="outdoor" id="outdoor">
                                        <label class="form-check-label" for="outdoor">
                                            <i class="fas fa-tree"></i> Outdoor
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>

                    <div class="mb-3">
                        <label class="form-label">Gambar Saat Ini</label>
                        <div>
                            <img src="<?= htmlspecialchars($cafe['gambar'] ?? '/images/default-cafe.jpg') ?>" 
                                 alt="Current cafe image" class="current-image">
                        </div>
                        <label class="form-label mt-2">Upload Gambar Baru (opsional)</label>
                        <input type="file" class="form-control" name="gambar" accept="image/*">
                        <small class="text-muted">Biarkan kosong jika tidak ingin mengubah gambar</small>
                    </div>

                    <div class="d-flex justify-content-end gap-2">
                        <a href="admin_dashboard.php" class="btn btn-secondary">Batal</a>
                        <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
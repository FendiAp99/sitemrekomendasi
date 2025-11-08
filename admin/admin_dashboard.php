<?php
session_start();
require_once '../db.php';

// Ambil data user dari database berdasarkan ID
$user_id = $_SESSION['user_id'] ?? null;
$user = [];

if ($user_id) {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = :id");
    $stmt->execute(['id' => $user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Pastikan user sudah login sebagai admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

// Definisikan path upload hanya jika belum ada
if (!defined('PROJECT_ROOT')) {
    define('PROJECT_ROOT', dirname(__DIR__)); // Atur direktori utama proyek
}
if (!defined('UPLOAD_PATH')) {
    define('UPLOAD_PATH', PROJECT_ROOT . '/uploads/'); // Path absolut untuk upload
}
if (!defined('UPLOAD_URL')) {
    define('UPLOAD_URL', '/uploads/'); // URL relatif untuk upload
}

// Mengurutkan data dari nomor terkecil
function getAllCafes($pdo) {
    $stmt = $pdo->query("SELECT * FROM cafe ORDER BY id ASC");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Handle form submission untuk menambah cafe
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add') {
        try {
            // Set default image path
            $gambar_path = UPLOAD_URL . 'default-cafe.jpg';
            
            // Memeriksa apakah ada file yang di-upload
            if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] === 0) {
                // Validasi tipe file
                $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
                $file_info = finfo_open(FILEINFO_MIME_TYPE);
                $file_type = finfo_file($file_info, $_FILES['gambar']['tmp_name']);
                finfo_close($file_info);

                if (!in_array($file_type, $allowed_types)) {
                    throw new Exception('Tipe file tidak diizinkan. Harap upload gambar (JPG, PNG, GIF)');
                }

                // Validasi ukuran file (max 5MB)
                if ($_FILES['gambar']['size'] > 5 * 1024 * 1024) {
                    throw new Exception('Ukuran file terlalu besar. Maksimal 5MB');
                }

                // Generate unique filename
                $file_extension = strtolower(pathinfo($_FILES['gambar']['name'], PATHINFO_EXTENSION));
                $new_filename = uniqid() . '.' . $file_extension;

                // Pastikan direktori uploads ada
                if (!file_exists(UPLOAD_PATH)) {
                    if (!mkdir(UPLOAD_PATH, 0777, true)) {
                        throw new Exception('Gagal membuat direktori uploads');
                    }
                }

                // Path absolut untuk menyimpan file
                $target_file = UPLOAD_PATH . $new_filename; // Gunakan UPLOAD_PATH di sini

                if (move_uploaded_file($_FILES['gambar']['tmp_name'], $target_file)) {
                    // Path relatif untuk database dan tampilan web
                    $gambar_path = UPLOAD_URL . $new_filename;
                } else {
                    $error_message = error_get_last()['message'];
                    throw new Exception('Gagal mengupload file. Error: ' . $error_message);
                }
            }

            // Proses fasilitas - memberi nilai boolean (1 atau 0) untuk setiap fasilitas
            $wifi = isset($_POST['wifi']) && $_POST['wifi'] == 'on' ? 1 : 0;
            $parkir = isset($_POST['parkir']) && $_POST['parkir'] == 'on' ? 1 : 0;
            $smoking_area = isset($_POST['smoking_area']) && $_POST['smoking_area'] == 'on' ? 1 : 0;
            $outdoor = isset($_POST['outdoor']) && $_POST['outdoor'] == 'on' ? 1 : 0;

            // Prepare SQL statement dengan kolom terpisah untuk setiap fasilitas
            $stmt = $pdo->prepare("
                INSERT INTO cafe (nama_kafe, kategori, rating, ulasan, alamat, deskripsi, 
                status, tutup, gambar, wifi, parkir, smoking_area, outdoor) 
                VALUES (:nama_kafe, :kategori, :rating, :ulasan, :alamat, :deskripsi, 
                :status, :tutup, :gambar, :wifi, :parkir, :smoking_area, :outdoor)
            ");

            // Execute dengan nilai untuk setiap kolom fasilitas
            $stmt->execute([
                'nama_kafe' => $_POST['nama_kafe'],
                'kategori' => $_POST['kategori'],
                'rating' => $_POST['rating'],
                'ulasan' => $_POST['ulasan'],
                'alamat' => $_POST['alamat'],
                'deskripsi' => $_POST['deskripsi'],
                'status' => $_POST['jam_buka'],  // Perhatikan nama field form
                'tutup' => $_POST['jam_tutup'],  // Perhatikan nama field form
                'gambar' => $gambar_path,
                'wifi' => $wifi,
                'parkir' => $parkir,
                'smoking_area' => $smoking_area,
                'outdoor' => $outdoor
            ]);

            $_SESSION['success'] = "Cafe berhasil ditambahkan!";
            
        } catch (Exception $e) {
            $_SESSION['error'] = "Error: " . $e->getMessage();
        }
        
        header('Location: admin_dashboard.php');
        exit;
    }
}

$cafes = getAllCafes($pdo);
?>


<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Kafe Soc.</title>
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
            --sidebar-width: 250px;
            --sidebar-collapsed-width: 70px;
            --sidebar-bg: linear-gradient(180deg, #8E44AD, #4a148c);
            --sidebar-hover-bg: rgba(255, 255, 255, 0.15);
            --sidebar-active-bg: rgba(255, 255, 255, 0.25);
            --sidebar-text-color: rgba(255, 255, 255, 0.8);
            --sidebar-active-text-color: white;
            --sidebar-icon-size: 1.25rem;
            --sidebar-transition: all 0.3s ease;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f8f9fa;
            padding-top: 60px; /* Menambahkan padding atas untuk mengatasi navbar fixed */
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
        
        .user-dropdown .nav-link {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .dropdown-menu {
            background: var(--secondary-color);
            border: none;
            margin-top: 10px;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
            overflow: hidden;
        }
        
        .dropdown-item {
            color: white;
            padding: 12px 20px;
            transition: var(--transition);
        }
        
        .dropdown-item:hover {
            background: rgba(255, 255, 255, 0.15);
            color: white;
            transform: translateX(5px);
        }
        
        .dropdown-item i {
            margin-right: 10px;
            width: 20px;
            text-align: center;
        }
        
        .sidebar {
        background: var(--sidebar-bg);
        width: var(--sidebar-width);
        position: fixed;
        top: 76px;
        bottom: 0;
        left: 0;
        padding-top: 20px;
        z-index: 1020;
        border-right: 1px solid rgba(255, 255, 255, 0.1);
        box-shadow: 3px 0 15px rgba(0, 0, 0, 0.1);
        transition: var(--sidebar-transition);
        overflow-y: auto;
        scrollbar-width: thin;
        scrollbar-color: rgba(255, 255, 255, 0.3) transparent;
    }
    
    .sidebar::-webkit-scrollbar {
        width: 5px;
    }
    
    .sidebar::-webkit-scrollbar-thumb {
        background-color: rgba(255, 255, 255, 0.3);
        border-radius: 10px;
    }
    
    .sidebar::-webkit-scrollbar-track {
        background: transparent;
    }
    
    .sidebar .nav-item {
        margin-bottom: 8px;
    }
    
    .sidebar .nav-link {
        color: var(--sidebar-text-color);
        padding: 12px 20px;
        margin: 3px 15px;
        border-radius: 8px;
        display: flex;
        align-items: center;
        white-space: nowrap;
        transition: var(--sidebar-transition);
        font-weight: 500;
    }
    
    .sidebar .nav-link:hover {
        color: var(--sidebar-active-text-color);
        background: var(--sidebar-hover-bg);
        transform: translateX(5px);
    }
    
    .sidebar .nav-link.active {
        background: var(--sidebar-active-bg);
        color: var(--sidebar-active-text-color);
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
    }
    
    .sidebar .nav-link i {
        margin-right: 12px;
        width: 22px;
        text-align: center;
        font-size: var(--sidebar-icon-size);
        transition: var(--sidebar-transition);
    }
    
    .sidebar .nav-link span {
        opacity: 1;
        transition: opacity 0.3s ease;
    }
    
    .sidebar.collapsed {
        width: var(--sidebar-collapsed-width);
    }
    
    .sidebar.collapsed .nav-link {
        justify-content: center;
        padding: 12px;
        margin: 3px 10px;
    }
    
    .sidebar.collapsed .nav-link i {
        margin-right: 0;
        font-size: calc(var(--sidebar-icon-size) * 1.1);
    }
    
    .sidebar.collapsed .nav-link span {
        opacity: 0;
        display: none;
    }
    
    .sidebar-header {
        display: flex;
        align-items: center;
        padding: 0 15px 20px 20px;
        margin-bottom: 10px;
        border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    }
    
    .sidebar-header h5 {
        color: white;
        margin-bottom: 0;
        overflow: hidden;
        white-space: nowrap;
        transition: var(--sidebar-transition);
        opacity: 1;
    }
    
    .sidebar-header i {
        color: var(--accent-color);
        font-size: 1.5rem;
        margin-right: 15px;
    }
    
    .sidebar.collapsed .sidebar-header h5 {
        opacity: 0;
        width: 0;
    }
    
    .sidebar.collapsed .sidebar-header {
        justify-content: center;
        padding: 0 10px 20px 10px;
    }
    
    .sidebar.collapsed .sidebar-header i {
        margin-right: 0;
    }
    
    .sidebar-divider {
        height: 1px;
        background: rgba(255, 255, 255, 0.1);
        margin: 10px 15px;
    }
    
    .sidebar-footer {
        padding: 15px;
        text-align: center;
        margin-top: auto;
        border-top: 1px solid rgba(255, 255, 255, 0.1);
        color: var(--sidebar-text-color);
        font-size: 0.8rem;
        transition: var(--sidebar-transition);
    }
    
    .sidebar.collapsed .sidebar-footer {
        opacity: 0;
        height: 0;
        padding: 0;
        overflow: hidden;
    }
    
    /* Improved Sidebar Toggle Button */
    .sidebar-toggle {
        position: fixed;
        bottom: 25px;
        left: calc(var(--sidebar-width) - 20px);
        z-index: 1030;
        background: var(--accent-color);
        color: white;
        width: 40px;
        height: 40px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        box-shadow: 0 3px 15px rgba(0, 0, 0, 0.2);
        transition: var(--sidebar-transition);
    }
    
    .sidebar-toggle:hover {
        transform: scale(1.1);
        box-shadow: 0 5px 20px rgba(0, 0, 0, 0.3);
    }
    
    .sidebar-toggle.collapsed {
        left: calc(var(--sidebar-collapsed-width) - 20px);
    }
    
    .sidebar-toggle i {
        transition: var(--sidebar-transition);
    }
    
    /* Responsive behavior for sidebar */
    @media (max-width: 991.98px) {
        .sidebar {
            transform: translateX(-100%);
            width: var(--sidebar-width);
        }
        
        .sidebar.mobile-show {
            transform: translateX(0);
        }
        
        .content-wrapper {
            margin-left: 0 !important;
            width: 100% !important;
        }
        
        .sidebar-toggle {
            left: 20px;
            bottom: 20px;
        }
        
        .sidebar-toggle.mobile-show {
            left: calc(var(--sidebar-width) - 30px);
        }
    }
        
        .content-wrapper {
            flex: 1;
            margin-left: var(--sidebar-width);
            padding: 20px;
            transition: var(--transition);
            width: calc(100% - var(--sidebar-width));
        }
        
        .content-wrapper.expanded {
            margin-left: var(--sidebar-collapsed-width);
            width: calc(100% - var(--sidebar-collapsed-width));
        }
        
        .content {
            padding: 20px;
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .card {
            border-radius: 10px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        
        /* Toggle Button untuk Sidebar */
        .sidebar-toggle {
            position: fixed;
            bottom: 20px;
            left: calc(var(--sidebar-width) - 30px);
            z-index: 1030;
            background: var(--accent-color);
            color: white;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            box-shadow: 0 2px 10px rgba(0,0,0,0.2);
            transition: var(--transition);
        }
        
        .sidebar-toggle.collapsed {
            left: calc(var(--sidebar-collapsed-width) - 20px);
        }
        
        .sidebar-toggle:hover {
            transform: scale(1.1);
        }
        
        /* Responsif untuk layar kecil */
        @media (max-width: 991.98px) {
            .sidebar {
                transform: translateX(-100%);
                width: var(--sidebar-width);
            }
            
            .sidebar.mobile-show {
                transform: translateX(0);
            }
            
            .content-wrapper {
                margin-left: 0;
                width: 100%;
            }
            
            .sidebar-toggle {
                left: 20px;
            }
            
            .sidebar-toggle.mobile-show {
                left: calc(var(--sidebar-width) - 30px);
            }
        }
        
        .content-wrapper {
            flex: 1;
            margin-left: 250px; /* Lebar sidebar */
            margin-top: 30px;
            padding: 20px;
            transition: var(--transition);
        }
        
        /* Content styling */
        .card {
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 20px;
            overflow: hidden;
        }
        
        .card-header {
            padding: 15px 20px;
            font-weight: 600;
        }
        
        .cafe-image-preview {
            width: 100px;
            height: 100px;
            object-fit: cover;
            border-radius: 5px;
        }
        
        /* Badges untuk fasilitas */
        .facility-badge {
            display: inline-block;
            padding: 3px 8px;
            margin: 2px;
            border-radius: 12px;
            font-size: 0.8rem;
            font-weight: 500;
            background-color: #e9ecef;
            color: #495057;
        }
        
        .facility-wifi {
            background-color: #17a2b8;
            color: white;
        }
        
        .facility-parkir {
            background-color: #28a745;
            color: white;
        }
        
        .facility-smoking {
            background-color: #6c757d;
            color: white;
        }
        
        .facility-outdoor {
            background-color: #fd7e14;
            color: white;
        }
        
        /* Untuk modal */
        .modal-header {
            border-radius: 10px 10px 0 0;
        }
        
        .form-check-input:checked {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }
        
        /* Responsif layout */
        @media (max-width: 992px) {
            .sidebar {
                width: 60px;
                padding-top: 15px;
            }
            
            .sidebar .nav-link {
                padding: 10px;
                margin: 5px;
                justify-content: center;
            }
            
            .sidebar .nav-link span {
                display: none;
            }
            
            .sidebar .nav-link i {
                margin: 0;
                font-size: 1.2rem;
            }
            
            .content-wrapper {
                margin-left: 60px;
            }
        }
        
        @media (max-width: 768px) {
            .content-wrapper {
                margin-left: 0;
                padding: 15px;
            }
            
            .sidebar {
                left: -60px;
            }
            
            .sidebar.show {
                left: 0;
            }
            
            .mobile-toggle {
                display: block !important;
            }
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark fixed-top">
        <div class="container-fluid">
            <a class="navbar-brand" href="#">
                <i class="fas fa-coffee"></i>
                Kafe Soc. <h6>Admin</h6>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <span class="username"><?php echo htmlspecialchars($user['name'] ?? 'Admin'); ?></span>
                            <i class="fas fa-user-circle fa-lg"></i>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userDropdown">
                            <li><a class="dropdown-item" href="profile.php"><i class="fas fa-user"></i>Profil</a></li>
                            <li><a class="dropdown-item" href="settings.php"><i class="fas fa-cog"></i>Pengaturan</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="logout.php"><i class="fas fa-sign-out-alt"></i>Logout</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="main-container">
        <!-- Sidebar -->
        <nav class="sidebar" id="sidebar">
            <div class="position-sticky">
                <ul class="nav flex-column">
                    <li class="nav-item">
                        <a class="nav-link active" href="admin_dashboard.php">
                            <i class="fas fa-tachometer-alt"></i>
                            <span>Dashboard</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#" data-bs-toggle="modal" data-bs-target="#addCafeModal">
                            <i class="fas fa-plus"></i>
                            <span>Tambah Cafe</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="kelola_user.php">
                            <i class="fas fa-users"></i>
                            <span>Kelola Users</span>
                        </a>
                    </li>
                    <!--
                    <li class="nav-item">
                        <a class="nav-link" href="#">
                            <i class="fas fa-star"></i>
                            <span>Ulasan</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#">
                            <i class="fas fa-chart-bar"></i>
                            <span>Statistik</span>
                        </a>
                    </li>
                    -->
                    <li class="nav-item">
                        <a class="nav-link" href="#">
                            <i class="fas fa-cog"></i>
                            <span>Pengaturan</span>
                        </a>
                    </li>
                </ul>
            </div>
        </nav>
        
        <!-- Tombol Toggle untuk Sidebar -->
        <div class="sidebar-toggle" id="sidebarToggle">
            <i class="fas fa-chevron-left" id="toggleIcon"></i>
        </div>

        <!-- Content Area -->
        <div class="content-wrapper">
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
                                    <th>Fasilitas</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($cafes as $cafe): ?>
                                    <tr>
                                        <td><?= $cafe['id'] ?></td>
                                        <td>
                                            <img src="<?= htmlspecialchars($cafe['gambar']) ?>" 
                                                alt="<?= htmlspecialchars($cafe['nama_kafe']) ?>" 
                                                class="cafe-image-preview">
                                        </td>
                                        <td><?= htmlspecialchars($cafe['nama_kafe']) ?></td>
                                        <td><?= htmlspecialchars($cafe['kategori']) ?></td>
                                        <td><?= $cafe['rating'] ?></td>
                                        <td><?= $cafe['ulasan'] ?></td>
                                        <td>
                                            <?php 
                                            // Menampilkan fasilitas dengan badge
                                            $fasilitas = !empty($cafe['fasilitas']) ? explode(',', $cafe['fasilitas']) : [];
                                            
                                            if (in_array('wifi', $fasilitas)) {
                                                echo '<span class="facility-badge facility-wifi"><i class="fas fa-wifi"></i> WiFi</span> ';
                                            }
                                            
                                            if (in_array('parkir', $fasilitas)) {
                                                echo '<span class="facility-badge facility-parkir"><i class="fas fa-parking"></i> Parkir</span> ';
                                            }
                                            
                                            if (in_array('smoking_area', $fasilitas)) {
                                                echo '<span class="facility-badge facility-smoking"><i class="fas fa-smoking"></i> Smoking</span> ';
                                            }
                                            
                                            if (in_array('outdoor', $fasilitas)) {
                                                echo '<span class="facility-badge facility-outdoor"><i class="fas fa-tree"></i> Outdoor</span>';
                                            }
                                            
                                            if (empty($fasilitas)) {
                                                echo '<span class="text-muted">-</span>';
                                            }
                                            ?>
                                        </td>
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

            <!-- Tabel Ulasan Pengguna -->
            <div class="card mt-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">Ulasan Pengguna</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Nama Pengguna</th>
                                    <th>Kafe</th>
                                    <th>Rating</th>
                                    <th>Komentar</th>
                                    <th>Tanggal</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                // Fetch reviews
                                $stmt = $pdo->query("SELECT r.*, u.name AS username, c.nama_kafe FROM reviews r 
                                                    JOIN users u ON r.user_id = u.id 
                                                    JOIN cafe c ON r.cafe_id = c.id 
                                                    ORDER BY r.created_at DESC");
                                $reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);

                                foreach ($reviews as $review) {
                                    echo "<tr>";
                                    echo "<td>{$review['id']}</td>";
                                    echo "<td>" . htmlspecialchars($review['username']) . "</td>";
                                    echo "<td>" . htmlspecialchars($review['nama_kafe']) . "</td>";
                                    echo "<td>{$review['rating']}</td>";
                                    echo "<td>" . htmlspecialchars($review['comment']) . "</td>";
                                    echo "<td>" . date('d M Y', strtotime($review['created_at'])) . "</td>";
                                    echo "<td>
                                            <button class='btn btn-sm btn-warning' onclick='editReview({$review['id']})'>
                                                <i class='fas fa-edit'></i>
                                            </button>
                                            <button class='btn btn-sm btn-danger' onclick='deleteReview({$review['id']})'>
                                                <i class='fas fa-trash'></i>
                                            </button>
                                        </td>";
                                    echo "</tr>";
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Tambah Cafe -->
    <div class="modal fade" id="addCafeModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">Tambah Cafe Baru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form action="admin_dashboard.php" method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="action" value="add">
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Nama Kafe</label>
                                <input type="text" class="form-control" name="nama_kafe" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Kategori</label>
                                <input type="text" class="form-control" name="kategori" required>
                            </div>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Rating</label>
                                <input type="number" class="form-control" name="rating" min="0" max="5" step="0.1" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Jumlah Ulasan</label>
                                <input type="number" class="form-control" name="ulasan" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Alamat</label>
                            <textarea class="form-control" name="alamat" rows="2" required></textarea>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Deskripsi</label>
                            <textarea class="form-control" name="deskripsi" rows="3" required></textarea>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Jam Buka</label>
                                <input type="time" class="form-control" name="jam_buka" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Jam Tutup</label>
                                <input type="time" class="form-control" name="jam_tutup" required>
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
                            <label class="form-label">Gambar Cafe</label>
                            <input type="file" class="form-control" name="gambar" accept="image/*" required>
                        </div>

                        <div class="text-end">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-primary">Simpan</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Fungsi untuk sidebar toggle pada mobile
        document.addEventListener('DOMContentLoaded', function() {
            const sidebar = document.getElementById('sidebar');
            const contentWrapper = document.getElementById('contentWrapper');
            const sidebarToggle = document.getElementById('sidebarToggle');
            const toggleIcon = document.getElementById('toggleIcon');
            
            // Toggle sidebar
            sidebarToggle.addEventListener('click', function() {
                sidebar.classList.toggle('collapsed');
                contentWrapper.classList.toggle('expanded');
                sidebarToggle.classList.toggle('collapsed');
                
                // Change icon direction
                if (sidebar.classList.contains('collapsed')) {
                    toggleIcon.classList.remove('fa-chevron-left');
                    toggleIcon.classList.add('fa-chevron-right');
                } else {
                    toggleIcon.classList.remove('fa-chevron-right');
                    toggleIcon.classList.add('fa-chevron-left');
                }
            });
            
            // Handle mobile view
            const navbarToggler = document.querySelector('.navbar-toggler');
            navbarToggler.addEventListener('click', function() {
                if (window.innerWidth < 992) {
                    sidebar.classList.toggle('mobile-show');
                    sidebarToggle.classList.toggle('mobile-show');
                }
            });
            
            // Close sidebar when clicking outside on mobile
            document.addEventListener('click', function(event) {
                if (window.innerWidth < 992 && 
                    !sidebar.contains(event.target) && 
                    !navbarToggler.contains(event.target) &&
                    !sidebarToggle.contains(event.target) &&
                    sidebar.classList.contains('mobile-show')) {
                    sidebar.classList.remove('mobile-show');
                    sidebarToggle.classList.remove('mobile-show');
                }
            });
            
            // Adjust on window resize
            window.addEventListener('resize', function() {
                if (window.innerWidth >= 992) {
                    sidebar.classList.remove('mobile-show');
                    sidebarToggle.classList.remove('mobile-show');
                }
            });
        });
        
        // Fungsi untuk edit cafe
        function editCafe(id) {
            // Redirect ke halaman edit atau munculkan modal edit
            window.location.href = 'edit_cafe.php?id=' + id;
        }
        
        // Fungsi untuk hapus cafe
        function deleteCafe(id) {
            if (confirm('Apakah Anda yakin ingin menghapus cafe ini?')) {
                window.location.href = 'delete_cafe.php?id=' + id;
            }
        }
        
        // Fungsi untuk edit review
        function editReview(id) {
            window.location.href = 'edit_review.php?id=' + id;
        }
        
        // Fungsi untuk hapus review
        function deleteReview(id) {
            if (confirm('Apakah Anda yakin ingin menghapus ulasan ini?')) {
                window.location.href = 'delete_review.php?id=' + id;
            }
        }
    </script>
</body>
</html>
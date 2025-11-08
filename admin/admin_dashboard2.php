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

// Dapatkan data untuk statistik dashboard
function getStatistics($pdo) {
    $stats = [];
    
    // Total cafes
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM cafe");
    $stats['total_cafes'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Total users
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM users");
    $stats['total_users'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Total reviews
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM reviews");
    $stats['total_reviews'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Average rating
    $stmt = $pdo->query("SELECT AVG(rating) as avg_rating FROM cafe");
    $avg = $stmt->fetch(PDO::FETCH_ASSOC)['avg_rating'];
    $stats['avg_rating'] = number_format($avg, 1);
    
    // Recent activities
    $stmt = $pdo->query("SELECT r.id, u.name, c.nama_kafe, r.rating, r.created_at 
                         FROM reviews r 
                         JOIN users u ON r.user_id = u.id 
                         JOIN cafe c ON r.cafe_id = c.id 
                         ORDER BY r.created_at DESC LIMIT 5");
    $stats['recent_activities'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    return $stats;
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
$stats = getStatistics($pdo);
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
            --success-color: #28a745;
            --info-color: #17a2b8;
            --warning-color: #ffc107;
            --danger-color: #dc3545;
            --transition: all 0.3s ease;
            --sidebar-width: 250px;
            --sidebar-collapsed-width: 70px;
            --header-height: 60px;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f5f7fb;
            padding-top: var(--header-height);
            overflow-x: hidden;
        }
        
        /* Navbar styling */
        .navbar {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            padding: 0.5rem 1rem;
            transition: var(--transition);
            box-shadow: 0 2px 15px rgba(0, 0, 0, 0.1);
            z-index: 1030;
            height: var(--header-height);
        }
        
        .navbar-brand {
            font-size: 1.8rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .navbar-brand i {
            font-size: 1.5rem;
            color: var(--accent-color);
            filter: drop-shadow(0 0 2px rgba(255, 255, 255, 0.5));
        }
        
        .navbar-brand h6 {
            margin: 0;
            font-size: 0.8rem;
            background-color: rgba(255, 255, 255, 0.2);
            padding: 2px 8px;
            border-radius: 10px;
            align-self: flex-start;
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
            padding: 10px 20px;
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
        
        /* Layout principal */
        .wrapper {
            display: flex;
            width: 100%;
            align-items: stretch;
            min-height: calc(100vh - var(--header-height));
        }
        
        /* Sidebar styling */
        #sidebar {
            min-width: var(--sidebar-width);
            max-width: var(--sidebar-width);
            background: #4a148c;
            color: #fff;
            transition: var(--transition);
            position: fixed;
            top: var(--header-height);
            bottom: 0;
            left: 0;
            z-index: 1020;
            overflow-y: auto;
        }
        
        #sidebar.collapsed {
            min-width: var(--sidebar-collapsed-width);
            max-width: var(--sidebar-collapsed-width);
        }
        
        #sidebar ul.components {
            padding: 20px 0;
        }
        
        #sidebar ul li {
            margin-bottom: 5px;
        }
        
        #sidebar ul li a {
            padding: 12px 20px;
            font-size: 1rem;
            display: flex;
            align-items: center;
            color: rgba(255, 255, 255, 0.8);
            text-decoration: none;
            border-radius: 0;
            transition: all 0.3s;
            position: relative;
            border-left: 5px solid transparent;
        }
        
        #sidebar ul li a i {
            margin-right: 10px;
            font-size: 1.1rem;
            width: 24px;
            text-align: center;
        }
        
        #sidebar ul li a:hover {
            color: #fff;
            background: rgba(255, 255, 255, 0.1);
        }
        
        #sidebar ul li a.active {
            color: white;
            background: rgba(255, 255, 255, 0.2);
            border-left: 5px solid var(--accent-color);
        }
        
        #sidebar .sidebar-header {
            padding: 15px 15px 5px;
            background: rgba(0, 0, 0, 0.2);
        }
        
        #sidebar .sidebar-header h3 {
            font-size: 1.5rem;
            margin: 0;
            font-weight: 600;
        }
        
        #sidebar .sidebar-divider {
            height: 1px;
            background-color: rgba(255, 255, 255, 0.1);
            margin: 15px 20px;
        }
        
        #sidebar .sidebar-category {
            padding: 10px 20px;
            font-size: 0.8rem;
            color: rgba(255, 255, 255, 0.5);
            text-transform: uppercase;
            letter-spacing: 1px;
            font-weight: 600;
            margin: 10px 0 0;
        }
        
        /* Collapsed sidebar */
        #sidebar.collapsed .sidebar-category, 
        #sidebar.collapsed .sidebar-header h3,
        #sidebar.collapsed ul li a span {
            display: none;
        }
        
        #sidebar.collapsed ul li a {
            padding: 15px;
            justify-content: center;
        }
        
        #sidebar.collapsed ul li a i {
            margin-right: 0;
            font-size: 1.2rem;
        }
        
        /* Content area */
        #content {
            width: 100%;
            padding: 20px;
            margin-left: var(--sidebar-width);
            transition: var(--transition);
        }
        
        #content.expanded {
            margin-left: var(--sidebar-collapsed-width);
        }
        
        /* Dashboard cards and widgets */
        .dashboard-card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
            height: 100%;
        }
        
        .dashboard-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 6px 25px rgba(0, 0, 0, 0.1);
        }
        
        .stat-card {
            position: relative;
            padding: 20px;
            border-radius: 15px;
            overflow: hidden;
            color: white;
            margin-bottom: 20px;
            min-height: 130px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        
        .stat-card.primary {
            background: linear-gradient(135deg, #8E44AD, #9B59B6);
        }
        
        .stat-card.success {
            background: linear-gradient(135deg, #27ae60, #2ecc71);
        }
        
        .stat-card.warning {
            background: linear-gradient(135deg, #f39c12, #f1c40f);
        }
        
        .stat-card.danger {
            background: linear-gradient(135deg, #c0392b, #e74c3c);
        }
        
        .stat-card .stat-icon {
            position: absolute;
            right: 20px;
            top: 50%;
            transform: translateY(-50%);
            font-size: 3rem;
            opacity: 0.2;
        }
        
        .stat-card .stat-value {
            font-size: 2rem;
            font-weight: 700;
            margin: 0;
            line-height: 1;
        }
        
        .stat-card .stat-label {
            font-size: 0.9rem;
            opacity: 0.8;
            margin-bottom: 0;
            font-weight: 400;
        }
        
        /* Table styling */
        .table-container {
            background: white;
            border-radius: 15px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
            padding: 20px;
            margin-bottom: 30px;
            overflow: hidden;
        }
        
        .table-container .table-title {
            font-size: 1.2rem;
            margin-bottom: 20px;
            color: var(--dark-color);
            font-weight: 600;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .table-container .table {
            margin-bottom: 0;
        }
        
        .table thead th {
            background-color: #f8f9fa;
            border-bottom: 2px solid #e9ecef;
            color: #495057;
            padding: 12px;
            font-weight: 600;
        }
        
        .table tbody tr {
            transition: all 0.2s ease;
        }
        
        .table tbody tr:hover {
            background-color: #f8f9fa;
        }
        
        .table-actions {
            display: flex;
            gap: 5px;
        }
        
        /* Badges for facilities */
        .facility-badge {
            padding: 4px 8px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            margin: 2px;
        }
        
        .facility-badge i {
            font-size: 0.8rem;
        }
        
        .facility-wifi {
            background-color: var(--info-color);
            color: white;
        }
        
        .facility-parkir {
            background-color: var(--success-color);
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
        
        /* Activity Feed */
        .activity-feed {
            padding: 0;
            list-style: none;
        }
        
        .activity-feed li {
            position: relative;
            padding-left: 30px;
            padding-bottom: 15px;
            border-left: 2px solid #e9ecef;
            margin-left: 15px;
        }
        
        .activity-feed li:last-child {
            border-left: 2px solid transparent;
        }
        
        .activity-feed li::before {
            content: '';
            position: absolute;
            top: 0;
            left: -9px;
            width: 16px;
            height: 16px;
            border-radius: 50%;
            background: var(--primary-color);
        }
        
        .activity-feed .activity-content {
            margin-bottom: 5px;
            font-weight: 500;
        }
        
        .activity-feed .activity-time {
            font-size: 0.8rem;
            color: #6c757d;
        }
        
        /* Toggle Button for Sidebar */
        #sidebarToggle {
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
            border: none;
        }
        
        #sidebarToggle.collapsed {
            left: calc(var(--sidebar-collapsed-width) - 20px);
        }
        
        #sidebarToggle:hover {
            transform: scale(1.1);
        }
        
        /* Image preview */
        .cafe-image-preview {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: 10px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
            transition: all 0.2s ease;
        }
        
        .cafe-image-preview:hover {
            transform: scale(1.1);
        }
        
        /* Modal styling */
        .modal-content {
            border-radius: 15px;
            border: none;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }
        
        .modal-header {
            border-bottom: 1px solid rgba(0, 0, 0, 0.05);
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 15px 25px;
        }
        
        .modal-body {
            padding: 25px;
        }
        
        .modal-footer {
            border-top: 1px solid rgba(0, 0, 0, 0.05);
            padding: 15px 25px;
        }
        
        /* Responsive adjustments */
        @media (max-width: 991.98px) {
            #sidebar {
                min-width: var(--sidebar-collapsed-width);
                max-width: var(--sidebar-collapsed-width);
            }
            
            #sidebar .sidebar-category, 
            #sidebar .sidebar-header h3,
            #sidebar ul li a span {
                display: none;
            }
            
            #sidebar ul li a {
                padding: 15px;
                justify-content: center;
                text-align: center;
            }
            
            #sidebar ul li a i {
                margin-right: 0;
                font-size: 1.2rem;
            }
            
            #content {
                margin-left: var(--sidebar-collapsed-width);
            }
            
            #sidebarToggle {
                left: calc(var(--sidebar-collapsed-width) - 20px);
            }
        }
        
        @media (max-width: 767.98px) {
            .stat-card {
                margin-bottom: 15px;
                min-height: 100px;
            }
            
            .stat-card .stat-icon {
                font-size: 2rem;
            }
            
            .stat-card .stat-value {
                font-size: 1.5rem;
            }
            
            .table-responsive {
                margin-bottom: 0;
            }
            
            #sidebar {
                margin-left: calc(-1 * var(--sidebar-collapsed-width));
            }
            
            #sidebar.active {
                margin-left: 0;
            }
            
            #content {
                margin-left: 0;
            }
            
            #sidebarToggle {
                left: 20px;
            }
            
            #sidebar.active ~ #sidebarToggle {
                left: calc(var(--sidebar-collapsed-width) - 20px);
            }
            
            .mobile-menu-overlay {
                display: none;
                position: fixed;
                top: 0;
                left: 0;
                right: 0;
                bottom: 0;
                background: rgba(0, 0, 0, 0.5);
                z-index: 1019;
            }
            
            .mobile-menu-overlay.active {
                display: block;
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
            <div class="d-flex align-items-center">
                <button class="navbar-toggler me-2" type="button" id="sidebarCollapseBtn">
                    <i class="fas fa-bars"></i>
                </button>
                <div class="dropdown">
                    <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <span class="d-none d-md-inline me-2"><?php echo htmlspecialchars($user['name'] ?? 'Admin'); ?></span>
                        <i class="fas fa-user-circle fa-lg"></i>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userDropdown">
                        <li><a class="dropdown-item" href="profile.php"><i class="fas fa-user"></i>Profil</a></li>
                        <li><a class="dropdown-item" href="settings.php"><i class="fas fa-cog"></i>Pengaturan</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="logout.php"><i class="fas fa-sign-out-alt"></i>Logout</a></li>
                    </ul>
                </div>
            </div>
        </div>
    </nav>

    <div class="wrapper">
        <!-- Sidebar -->
        <nav id="sidebar">
            <div class="sidebar-header">
                <h3>Admin Panel</h3>
            </div>
            
            <div class="sidebar-category">MENU UTAMA</div>
            <ul class="list-unstyled components">
                <li>
                    <a href="admin_dashboard.php" class="active">
                        <i class="fas fa-tachometer-alt"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                <li>
                    <a href="#" data-bs-toggle="modal" data-bs-target="#addCafeModal">
                        <i class="fas fa-plus-circle"></i>
                        <span>Tambah Cafe</span>
                    </a>
                </li>
            </ul>
            
            <div class="sidebar-divider"></div>
            <div class="sidebar-category">MANAJEMEN</div>
            <ul class="list-unstyled components">
                <li>
                    <a href="manage_cafes.php">
                        <i class="fas fa-coffee"></i>
                        <span>Kelola Cafe</span>
                    </a>
                </li>
                <li>
                    <a href="kelola_user.php">
                        <i class="fas fa-users"></i>
                        <span>Kelola Users</span>
                    </a>
                </li>
                <li>
                    <a href="kelola_ulasan.php">
                        <i class="fas fa-star"></i>
                        <span>Kelola Ulasan</span>
                    </a>
                </li>
            </ul>
            
            <div class="sidebar-divider"></div>
            <div class="sidebar-category">ANALISIS</div>
            <ul class="list-unstyled components">
                <li>
                    <a href="statistik.php">
                        <i class="fas fa-chart-bar"></i>
                        <span>Statistik</span>
                    </a>
                </li>
                <li>
                    <a href="laporan.php">
                        <i class="fas fa-file-alt"></i>
                        <span>Laporan</span>
                    </a>
                </li>
            </ul>
            
            <div class="sidebar-divider"></div>
            <div class="sidebar-category">PENGATURAN</div>
            <ul class="list-unstyled components">
                <li>
                    <a href="settings.php">
                        <i class="fas fa-cog"></i>
                        <span>Pengaturan</span>
                    </a>
                </li>
                <li>
                    <a href="backup.php">
                        <i class="fas fa-database"></i>
                        <span>Backup Data</span>
                    </a>
                </li>
            </ul>
        </nav>

        <!-- Page Content -->
        <div id="content">
            <!-- Pesan Sukses dan Error -->
            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
                    <i class="fas fa-check-circle me-2"></i> <?= $_SESSION['success'] ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php unset($_SESSION['success']); ?>
            <?php endif; ?>

            <?php if (isset($_SESSION['error'])): ?>


                <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
                    <i class="fas fa-exclamation-circle me-2"></i> <?= $_SESSION['error'] ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php unset($_SESSION['error']); ?>
            <?php endif; ?>
            
            <div class="row mb-4">
                <div class="col-md-6 col-xl-3 mb-3 mb-xl-0">
                    <div class="stat-card primary">
                        <div class="stat-value"><?= $stats['total_cafes'] ?></div>
                        <div class="stat-label">Total Cafe</div>
                        <div class="stat-icon"><i class="fas fa-coffee"></i></div>
                    </div>
                </div>
                <div class="col-md-6 col-xl-3 mb-3 mb-xl-0">
                    <div class="stat-card success">
                        <div class="stat-value"><?= $stats['total_users'] ?></div>
                        <div class="stat-label">Total Users</div>
                        <div class="stat-icon"><i class="fas fa-users"></i></div>
                    </div>
                </div>
                <div class="col-md-6 col-xl-3 mb-3 mb-xl-0">
                    <div class="stat-card warning">
                        <div class="stat-value"><?= $stats['total_reviews'] ?></div>
                        <div class="stat-label">Total Ulasan</div>
                        <div class="stat-icon"><i class="fas fa-star"></i></div>
                    </div>
                </div>
                <div class="col-md-6 col-xl-3">
                    <div class="stat-card danger">
                        <div class="stat-value"><?= $stats['avg_rating'] ?></div>
                        <div class="stat-label">Rating Rata-rata</div>
                        <div class="stat-icon"><i class="fas fa-chart-line"></i></div>
                    </div>
                </div>
            </div>
            
            <div class="row">
                <div class="col-lg-8 mb-4">
                    <div class="table-container">
                        <div class="table-title">
                            <span>Daftar Cafe</span>
                            <a href="manage_cafes.php" class="btn btn-sm btn-primary">
                                <i class="fas fa-th-list me-2"></i>Lihat Semua
                            </a>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead>
                                    <tr>
                                        <th>Nama Cafe</th>
                                        <th>Kategori</th>
                                        <th>Rating</th>
                                        <th>Alamat</th>
                                        <th>Fasilitas</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($cafes as $cafe): ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <img src="<?= htmlspecialchars($cafe['gambar']) ?>" alt="<?= htmlspecialchars($cafe['nama_kafe']) ?>" class="cafe-image-preview me-3">
                                                <div>
                                                    <h6 class="mb-0"><?= htmlspecialchars($cafe['nama_kafe']) ?></h6>
                                                    <small class="text-muted"><?= htmlspecialchars($cafe['status']) ?> - <?= htmlspecialchars($cafe['tutup']) ?></small>
                                                </div>
                                            </div>
                                        </td>
                                        <td><?= htmlspecialchars($cafe['kategori']) ?></td>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="me-2"><?= number_format($cafe['rating'], 1) ?></div>
                                                <div class="text-warning">
                                                    <?php 
                                                    $rating = $cafe['rating'];
                                                    for ($i = 1; $i <= 5; $i++) {
                                                        if ($i <= $rating) {
                                                            echo '<i class="fas fa-star"></i>';
                                                        } elseif ($i - 0.5 <= $rating) {
                                                            echo '<i class="fas fa-star-half-alt"></i>';
                                                        } else {
                                                            echo '<i class="far fa-star"></i>';
                                                        }
                                                    }
                                                    ?>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="text-truncate" style="max-width: 150px;" title="<?= htmlspecialchars($cafe['alamat']) ?>">
                                            <?= htmlspecialchars($cafe['alamat']) ?>
                                        </td>
                                        <td>
                                            <?php if ($cafe['wifi']): ?>
                                                <span class="facility-badge facility-wifi"><i class="fas fa-wifi"></i> WiFi</span>
                                            <?php endif; ?>
                                            
                                            <?php if ($cafe['parkir']): ?>
                                                <span class="facility-badge facility-parkir"><i class="fas fa-parking"></i> Parkir</span>
                                            <?php endif; ?>
                                            
                                            <?php if ($cafe['smoking_area']): ?>
                                                <span class="facility-badge facility-smoking"><i class="fas fa-smoking"></i> Smoking Area</span>
                                            <?php endif; ?>
                                            
                                            <?php if ($cafe['outdoor']): ?>
                                                <span class="facility-badge facility-outdoor"><i class="fas fa-umbrella-beach"></i> Outdoor</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="table-actions">
                                                <a href="detail_cafe.php?id=<?= $cafe['id'] ?>" class="btn btn-sm btn-primary" title="Detail">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                <a href="edit_cafe.php?id=<?= $cafe['id'] ?>" class="btn btn-sm btn-success" title="Edit">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <a href="delete_cafe.php?id=<?= $cafe['id'] ?>" class="btn btn-sm btn-danger" title="Hapus" onclick="return confirm('Apakah Anda yakin ingin menghapus cafe ini?');">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-4">
                    <div class="dashboard-card p-4 mb-4">
                        <h5 class="mb-4"><i class="fas fa-bell me-2 text-primary"></i>Aktivitas Terbaru</h5>
                        <ul class="activity-feed">
                            <?php foreach ($stats['recent_activities'] as $activity): ?>
                            <li>
                                <div class="activity-content">
                                    <strong><?= htmlspecialchars($activity['name']) ?></strong> memberikan rating <span class="text-warning"><?= $activity['rating'] ?></span> pada <strong><?= htmlspecialchars($activity['nama_kafe']) ?></strong>
                                </div>
                                <div class="activity-time">
                                    <i class="far fa-clock me-1"></i> <?= date('d M Y, H:i', strtotime($activity['created_at'])) ?>
                                </div>
                            </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    
                    <div class="dashboard-card p-4">
                        <h5 class="mb-4"><i class="fas fa-bullhorn me-2 text-primary"></i>Informasi Sistem</h5>
                        <ul class="list-group list-group-flush">
                            <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                <span><i class="fas fa-server me-2 text-muted"></i>Status Server</span>
                                <span class="badge bg-success rounded-pill">Online</span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                <span><i class="fas fa-database me-2 text-muted"></i>Database</span>
                                <span class="badge bg-success rounded-pill">Terhubung</span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                <span><i class="fas fa-shield-alt me-2 text-muted"></i>Keamanan</span>
                                <span class="badge bg-success rounded-pill">Aman</span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                <span><i class="fas fa-hdd me-2 text-muted"></i>Penyimpanan</span>
                                <span>65% Terpakai</span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                <span><i class="fas fa-calendar-alt me-2 text-muted"></i>Terakhir Backup</span>
                                <span><?= date('d M Y, H:i') ?></span>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Toggle Button -->
    <button id="sidebarToggle" class="btn">
        <i class="fas fa-angle-left"></i>
    </button>
    
    <!-- Mobile Menu Overlay -->
    <div class="mobile-menu-overlay"></div>
    
    <!-- Modal Tambah Cafe -->
    <div class="modal fade" id="addCafeModal" tabindex="-1" aria-labelledby="addCafeModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="addCafeModalLabel"><i class="fas fa-plus-circle me-2"></i>Tambah Cafe Baru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="admin_dashboard.php" method="post" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="add">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="nama_kafe" class="form-label">Nama Cafe</label>
                                <input type="text" class="form-control" id="nama_kafe" name="nama_kafe" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="kategori" class="form-label">Kategori</label>
                                <select class="form-select" id="kategori" name="kategori" required>
                                    <option value="" selected disabled>Pilih Kategori</option>
                                    <option value="Coffee Shop">Coffee Shop</option>
                                    <option value="Cafe & Resto">Cafe & Resto</option>
                                    <option value="Bakery & Coffee">Bakery & Coffee</option>
                                    <option value="Milk Bar">Milk Bar</option>
                                    <option value="Specialty Coffee">Specialty Coffee</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="rating" class="form-label">Rating Awal</label>
                                <input type="number" class="form-control" id="rating" name="rating" min="1" max="5" step="0.1" value="4.0" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="ulasan" class="form-label">Ulasan Awal</label>
                                <input type="number" class="form-control" id="ulasan" name="ulasan" min="0" value="0" required>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="alamat" class="form-label">Alamat</label>
                            <textarea class="form-control" id="alamat" name="alamat" rows="2" required></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label for="deskripsi" class="form-label">Deskripsi</label>
                            <textarea class="form-control" id="deskripsi" name="deskripsi" rows="3" required></textarea>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="jam_buka" class="form-label">Jam Buka</label>
                                <input type="text" class="form-control" id="jam_buka" name="jam_buka" placeholder="Contoh: 08:00" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="jam_tutup" class="form-label">Jam Tutup</label>
                                <input type="text" class="form-control" id="jam_tutup" name="jam_tutup" placeholder="Contoh: 22:00" required>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="gambar" class="form-label">Gambar</label>
                            <input type="file" class="form-control" id="gambar" name="gambar">
                            <div class="form-text">Format yang diizinkan: JPG, PNG, GIF. Maks: 5MB</div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Fasilitas</label>
                            <div class="row">
                                <div class="col-md-3 mb-2">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="wifi" name="wifi">
                                        <label class="form-check-label" for="wifi">
                                            <i class="fas fa-wifi me-1 text-info"></i> WiFi
                                        </label>
                                    </div>
                                </div>
                                <div class="col-md-3 mb-2">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="parkir" name="parkir">
                                        <label class="form-check-label" for="parkir">
                                            <i class="fas fa-parking me-1 text-success"></i> Parkir
                                        </label>
                                    </div>
                                </div>
                                <div class="col-md-3 mb-2">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="smoking_area" name="smoking_area">
                                        <label class="form-check-label" for="smoking_area">
                                            <i class="fas fa-smoking me-1 text-secondary"></i> Smoking Area
                                        </label>
                                    </div>
                                </div>
                                <div class="col-md-3 mb-2">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="outdoor" name="outdoor">
                                        <label class="form-check-label" for="outdoor">
                                            <i class="fas fa-umbrella-beach me-1 text-warning"></i> Outdoor
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary"><i class="fas fa-save me-2"></i>Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- JavaScript Libraries -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Toggle sidebar
        document.getElementById('sidebarToggle').addEventListener('click', function() {
            document.getElementById('sidebar').classList.toggle('collapsed');
            document.getElementById('content').classList.toggle('expanded');
            this.classList.toggle('collapsed');
            
            // Change icon based on sidebar state
            if (document.getElementById('sidebar').classList.contains('collapsed')) {
                this.querySelector('i').classList.remove('fa-angle-left');
                this.querySelector('i').classList.add('fa-angle-right');
            } else {
                this.querySelector('i').classList.remove('fa-angle-right');
                this.querySelector('i').classList.add('fa-angle-left');
            }
        });
        
        // Mobile sidebar toggle
        document.getElementById('sidebarCollapseBtn').addEventListener('click', function() {
            document.getElementById('sidebar').classList.toggle('active');
            document.querySelector('.mobile-menu-overlay').classList.toggle('active');
        });
        
        document.querySelector('.mobile-menu-overlay').addEventListener('click', function() {
            document.getElementById('sidebar').classList.remove('active');
            this.classList.remove('active');
        });
        
        // Auto dismiss alerts after 5 seconds
        window.setTimeout(function() {
            document.querySelectorAll('.alert').forEach(function(alert) {
                var bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            });
        }, 5000);
    </script>
</body>
</html>
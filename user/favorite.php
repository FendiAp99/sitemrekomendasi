<?php
session_start();

// Cek apakah pengguna sudah login dan memiliki peran 'user'
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'user') {
    header("Location: login.php");
    exit();
}

require '../db.php';

// Ambil informasi pengguna
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = :id");
$stmt->execute(['id' => $_SESSION['user_id']]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Ambil notifikasi
$notification = '';
if (isset($_SESSION['notification'])) {
    $notification = $_SESSION['notification'];
    unset($_SESSION['notification']);
}

// Ambil semua kafe favorit pengguna
$stmt = $pdo->prepare("
    SELECT c.*, 
           CASE WHEN f.id IS NOT NULL THEN 1 ELSE 0 END AS is_favorite
    FROM cafe c
    INNER JOIN favorites f ON c.id = f.cafe_id
    WHERE f.user_id = :user_id
    ORDER BY c.nama_kafe ASC
");
$stmt->execute(['user_id' => $_SESSION['user_id']]);
$favorite_cafes = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kafe Favorit - Kafe Soc.</title>
    <!-- Load Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Load Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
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
            font-family: 'Poppins', sans-serif;
            background-color: #f0f2f5;
            color: var(--dark-color);
            line-height: 1.6;
            padding-top: 76px; /* Add padding to account for fixed navbar */
        }
        
        /* Navbar styling */
        .navbar {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            padding: 1rem 0;
            transition: var(--transition);
            box-shadow: 0 2px 15px rgba(0, 0, 0, 0.1);
        }
        
        .navbar.scrolled {
            padding: 0.7rem 0;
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
        
        .page-header {
            background-image: linear-gradient(rgba(0, 0, 0, 0.6), rgba(0, 0, 0, 0.6)), url('https://source.unsplash.com/1600x400/?cafe,coffee');
            background-size: cover;
            background-position: center;
            color: white;
            text-align: center;
            padding: 80px 0;
            margin-bottom: 50px;
            border-radius: 0 0 30px 30px;
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
        }
        
        .page-header h1 {
            font-size: 2.8rem;
            font-weight: 700;
            margin-bottom: 15px;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.5);
        }
        
        .page-header p {
            font-size: 1.1rem;
            max-width: 700px;
            margin-left: auto;
            margin-right: auto;
        }
        
        .section-heading {
            font-size: 2.2rem;
            font-weight: 700;
            text-align: center;
            margin-bottom: 40px;
            color: var(--primary-color);
            position: relative;
            padding-bottom: 15px;
        }
        
        .section-heading:after {
            content: '';
            position: absolute;
            width: 100px;
            height: 4px;
            background: linear-gradient(to right, var(--primary-color), var(--secondary-color));
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            border-radius: 2px;
        }
        
        /* Cafe Gallery */
        .cafe-gallery {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(340px, 1fr));
            gap: 30px;
            margin-bottom: 50px;
        }

        .cafe-item {
            background-color: #fff;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            height: 100%;
            display: flex;
            flex-direction: column; /* Mengatur elemen dalam kolom */
        }

        .cafe-item:hover {
            transform: translateY(-8px);
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.15);
        }

        .cafe-image {
            height: 220px;
            background-size: cover;
            background-position: center;
            position: relative;
        }

        .cafe-image.no-image {
            background-color: #f5f5f5;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .cafe-image.no-image i {
            font-size: 4rem;
            color: #ddd;
        }

        .cafe-status-badge {
            position: absolute;
            top: 15px;
            right: 15px;
            padding: 8px 16px;
            border-radius: 50px;
            font-size: 0.85rem;
            font-weight: 600;
            z-index: 2;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.1);
        }

        .status-buka {
            background-color: rgba(40, 167, 69, 0.95);
            color: white;
        }

        .status-tutup {
            background-color: rgba(220, 53, 69, 0.95);
            color: white;
        }
        
        .favorite-button {
            position: absolute;
            top: 15px;
            left: 15px;
            background-color: rgba(255, 255, 255, 0.9);
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            border: none;
            font-size: 1.2rem;
            color: #ccc;
            cursor: pointer;
            z-index: 10;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
        }
        
        .favorite-button:hover {
            transform: scale(1.1);
        }
        
        .favorite-button.active {
            color: #FF5252;
        }
        
        .cafe-details {
            padding: 25px;
            flex-grow: 1; /* Memungkinkan elemen ini untuk tumbuh dan mengisi ruang */
            display: flex;
            flex-direction: column; /* Mengatur elemen dalam kolom */
            justify-content: space-between; /* Menjaga jarak antara elemen */
        }

        .cafe-title {
            font-weight: 700;
            font-size: 1.4rem;
            margin-bottom: 12px;
            color: #333;
            line-height: 1.3;
        }

        .cafe-info {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            margin-bottom: 15px;
            font-size: 0.95rem;
            color: #555;
        }

        .cafe-info i {
            color: var(--primary-color);
            margin-top: 3px;
            font-size: 1rem;
            width: 20px;
            text-align: center;
        }
        
        .metrics {
            display: flex;
            justify-content: space-between;
            margin: 18px 0;
            background-color: #f8f9fa;
            border-radius: 12px;
            padding: 15px 10px;
        }

        .metric-item {
            text-align: center;
            flex: 1;
            position: relative;
        }

        .metric-item:not(:last-child):after {
            content: '';
            position: absolute;
            right: 0;
            top: 5px;
            bottom: 5px;
            width: 1px;
            background-color: #e0e0e0;
        }

        .metric-value {
            font-weight: 700;
            font-size: 1.1rem;
            color: #333;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
        }

        .metric-value i {
            font-size: 0.9rem;
        }

        .metric-label {
            font-size: 0.8rem;
            color: #6c757d;
            margin-top: 4px;
        }

        .price-range {
            color: #28a745;
        }
        
        .badge-custom {
            display: inline-block;
            background-color: #f0f0f0;
            color: var(--primary-color);
            padding: 8px 16px;
            border-radius: 50px;
            font-size: 0.85rem;
            margin-bottom: 12px;
            font-weight: 600;
        }
        
        .amenities {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin: 15px 0;
        }

        .amenity-badge {
            background-color: #f3f4f8;
            color: var(--primary-color);
            border-radius: 50px;
            padding: 6px 14px;
            font-size: 0.85rem;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: all 0.2s ease;
            border: 1px solid #ebebeb;
        }

        .amenity-badge:hover {
            background-color: var(--primary-color);
            color: white;
        }

        .amenity-badge:hover i {
            color: white;
        }

        .amenity-badge i {
            color: var(--primary-color);
            transition: all 0.2s ease;
        }
        
        .btn-detail {
            background-color: var(--primary-color);
            color: white;
            border: none;
            border-radius: 12px;
            padding: 12px 20px;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: all 0.3s ease;
            margin-top: auto; /* Memastikan tombol berada di bagian bawah */
            width: 100%; /* Memastikan tombol mengisi lebar kontainer */
        }

        .btn-detail:hover {
            background-color: var(--secondary-color);
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(106, 27, 154, 0.3);
        }
        
        .notification {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            border: none;
            border-radius: 10px;
            padding: 15px 20px;
            margin-bottom: 30px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }
        
        .no-results {
            text-align: center;
            padding: 60px 20px;
            background-color: #f8f9fa;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.05);
            margin: 40px auto;
            max-width: 600px;
        }

        .no-results i {
            font-size: 4rem;
            color: var(--primary-color);
            margin-bottom: 24px;
            opacity: 0.5;
        }

        .no-results h4 {
            font-weight: 700;
            margin-bottom: 12px;
            color: #333;
        }

        .no-results p {
            color: #6c757d;
            margin-bottom: 24px;
            font-size: 1.1rem;
        }
        
        .btn-apply {
            background-color: var(--primary-color);
            color: white;
            border: none;
            border-radius: 50px;
            padding: 12px 25px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-weight: 600;
            transition: all 0.3s ease;
            box-shadow: 0 5px 15px rgba(106, 27, 154, 0.2);
        }

        .btn-apply:hover {
            background-color: var(--secondary-color);
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(106, 27, 154, 0.3);
        }
        
        /* Footer styling */
        footer {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 60px 0 30px;
            margin-top: 70px;
            border-radius: 30px 30px 0 0;
        }
        
        .footer-content {
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
        }
        
        .footer-logo {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .footer-logo i {
            font-size: 2.2rem;
            color: var(--accent-color);
        }
        
        .footer-links {
            display: flex;
            gap: 20px;
            margin: 20px 0;
            flex-wrap: wrap;
            justify-content: center;
        }
        
        .footer-links a {
            color: white;
            text-decoration: none;
            transition: var(--transition);
            padding: 8px 12px;
            border-radius: 50px;
        }
        
        .footer-links a:hover {
            color: var(--accent-color);
            background: rgba(255, 255, 255, 0.1);
        }
        
        .social-links {
            display: flex;
            gap: 15px;
            margin: 20px 0;
        }
        
        .social-links a {
            width: 40px;
            height: 40px;
            background: rgba(255, 255, 255, 0.1);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: var(--transition);
        }
        
        .social-links a:hover {
            background: rgba(255, 255, 255, 0.2);
            transform: translateY(-3px);
        }

        /* Media Queries */
        @media (max-width: 992px) {
            .cafe-gallery {
                grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            }
            
            .page-header h1 {
                font-size: 2.4rem;
            }
        }
        
        @media (max-width: 768px) {
            .cafe-gallery {
                grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
            }
            
            .page-header {
                padding: 60px 0;
            }
            
            .page-header h1 {
                font-size: 2.2rem;
            }
            
            .section-heading {
                font-size: 1.8rem;
            }
        }
        
        @media (max-width: 576px) {
            .cafe-gallery {
                grid-template-columns: 1fr;
            }
            
            .page-header h1 {
                font-size: 1.8rem;
            }
            
            .metrics {
                flex-direction: column;
                gap: 15px;
            }
            
            .metric-item:not(:last-child):after {
                display: none;
            }
        }

        .me-1 {
            margin-right: 0.25rem !important;
        }
        
        .me-2 {
            margin-right: 0.5rem !important;
        }

        .mt-3 {
            margin-top: 1rem !important;
        }

        .mb-4 {
            margin-bottom: 1.5rem !important;
        }
        
        .mt-4 {
            margin-top: 1.5rem !important;
        }
        
        .mt-5 {
            margin-top: 3rem !important;
        }
        
        .d-flex {
            display: flex !important;
        }
        
        .gap-2 {
            gap: 0.5rem !important;
        }
        
        .toast-container {
            position: fixed;
            top: 100px;
            right: 20px;
            z-index: 1050;
        }
        
        .custom-toast {
            background-color: white;
            color: #333;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            min-width: 280px;
            opacity: 0;
            transition: opacity 0.3s ease, transform 0.3s ease;
            transform: translateX(50px);
        }
        
        .custom-toast.show {
            opacity: 1;
            transform: translateX(0);
        }
        
        .custom-toast.success {
            border-left: 4px solid #28a745;
        }
        
        .custom-toast.error {
            border-left: 4px solid #dc3545;
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark fixed-top">
        <div class="container">
            <a class="navbar-brand" href="#">
                <i class="fas fa-coffee"></i>
                Kafe Soc.
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="user_dashboard.php">
                            <i class="fas fa-home"></i>Beranda
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="jelajah2.php">
                            <i class="fas fa-compass"></i>Jelajahi
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#">
                            <i class="fas fa-star"></i>Top Rated
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="favorit.php">
                            <i class="fas fa-heart"></i>Favorit
                        </a>
                    </li>
                    <li class="nav-item dropdown user-dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <span class="username"><?php echo htmlspecialchars($user['name'] ?? 'User'); ?></span>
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

    <div class="page-header">
        <div class="container">
            <h1>Kafe Favorit Saya</h1>
            <p>Kafe-kafe favorit yang telah Anda sukai di Kafe Soc.</p>
        </div>
    </div>
    
    <div class="container">
        <?php if(!empty($notification)): ?>
        <div class="notification">
            <i class="fas fa-info-circle me-2"></i><?php echo $notification; ?>
        </div>
        <?php endif; ?>

        <h2 class="section-heading">Daftar Kafe Favorit</h2>
        
        <div class="cafe-gallery">
            <?php if (empty($favorite_cafes)): ?>
                <div class="no-results">
                    <i class="fas fa-heart-broken"></i>
                    <h4>Belum ada kafe favorit</h4>
                    <p>Anda belum menambahkan kafe apapun ke daftar favorit Anda</p>
                    <a href="jelajah2.php" class="btn-apply mt-3">
                        <i class="fas fa-compass me-2"></i>Jelajahi Kafe
                    </a>
                </div>
            <?php else: ?>
                <?php foreach($favorite_cafes as $cafe): ?>
                    <div class="cafe-item">
                        <?php
                        // Mengambil nama gambar dari database
                        $gambar = $cafe['gambar'] ?? '';

                        // Sesuaikan path karena file ada di folder user/
                        $imagePath = '../uploads/' . $gambar; // Menggunakan ../ untuk naik satu level ke atas

                        // Memeriksa apakah gambar ada
                        $hasImage = !empty($gambar) && file_exists($imagePath);
                        if ($hasImage) {
                            // Jika gambar ada, gunakan gambar dari database
                            $imageUrl = "../uploads/" . $gambar;
                            $imageStyle = "background-image: url('$imageUrl');";
                            $imageClass = "";
                        } else {
                            // Jika tidak ada gambar, gunakan placeholder
                            $imageStyle = "";
                            $imageClass = "no-image";
                        }

                        // Memeriksa jam buka/tutup kafe
                        $now = new DateTime();
                        $currentTime = $now->format('H:i:s');
                        $currentDay = strtolower($now->format('l'));
                        
                        // Konversi hari ke bahasa Indonesia untuk pengecekan di database
                        $dayTranslation = [
                            'monday' => 'senin',
                            'tuesday' => 'selasa',
                            'wednesday' => 'rabu',
                            'thursday' => 'kamis',
                            'friday' => 'jumat',
                            'saturday' => 'sabtu',
                            'sunday' => 'minggu'
                        ];
                        
                        $dayIndonesia = $dayTranslation[$currentDay];
                        
                        // Mengambil jam buka dan tutup untuk hari ini
                        $jamBuka = $cafe['jam_buka_' . $dayIndonesia] ?? '00:00:00';
                        $jamTutup = $cafe['jam_tutup_' . $dayIndonesia] ?? '00:00:00';
                        
                        // Cek apakah kafe buka atau tutup
                        $isOpen = false;
                        if ($jamBuka != '00:00:00' && $jamTutup != '00:00:00') {
                            // Jika jam tutup lebih kecil dari jam buka, berarti melewati tengah malam
                            if ($jamTutup < $jamBuka) {
                                $isOpen = ($currentTime >= $jamBuka || $currentTime <= $jamTutup);
                            } else {
                                $isOpen = ($currentTime >= $jamBuka && $currentTime <= $jamTutup);
                            }
                        }
                        ?>
                        <div class="cafe-image <?php echo $imageClass; ?>" style="<?php echo $imageStyle; ?>">
                            <?php if ($imageClass == "no-image"): ?>
                                <i class="fas fa-coffee"></i>
                            <?php endif; ?>
                            
                            <div class="cafe-status-badge <?php echo $isOpen ? 'status-buka' : 'status-tutup'; ?>">
                                <?php echo $isOpen ? '<i class="fas fa-door-open me-1"></i>Buka' : '<i class="fas fa-door-closed me-1"></i>Tutup'; ?>
                            </div>
                            
                            <button class="favorite-button active" 
                                   data-cafe-id="<?php echo $cafe['id']; ?>" 
                                   onclick="toggleFavorite(this, <?php echo $cafe['id']; ?>)">
                                <i class="fas fa-heart"></i>
                            </button>
                        </div>
                        
                        <div class="cafe-details">
                            <div>
                                <h3 class="cafe-title"><?php echo htmlspecialchars($cafe['nama_kafe']); ?></h3>
                                
                                <div class="cafe-info">
                                    <i class="fas fa-map-marker-alt"></i>
                                    <div><?php echo htmlspecialchars($cafe['alamat']); ?></div>
                                </div>
                                
                                <?php if(!empty($cafe['kategori'])): ?>
                                <div class="cafe-info">
                                    <i class="fas fa-tags"></i>
                                    <div><?php echo htmlspecialchars($cafe['kategori']); ?></div>
                                </div>
                                <?php endif; ?>
                                
                                <div class="metrics">
                                    <div class="metric-item">
                                        <div class="metric-value">
                                            <?php 
                                            $rating = $cafe['rating'] ?? 0;
                                            echo number_format($rating, 1);
                                            ?>
                                            <i class="fas fa-star" style="color: #FFD700;"></i>
                                        </div>
                                        <div class="metric-label">Rating</div>
                                    </div>
                                    
                                    <div class="metric-item">
                                        <div class="metric-value">
                                            <?php 
                                            $reviewCount = $cafe['ulasan'] ?? 0;
                                            echo $reviewCount;
                                            ?>
                                        </div>
                                        <div class="metric-label">Ulasan</div>
                                    </div>

                                    <div class="metric-item">
                                        <div class="metric-value price-range">
                                            <?php 
                                            $harga = $cafe['harga'] ?? '';
                                            echo $harga ?: 'N/A';
                                            ?>
                                        </div>
                                        <div class="metric-label">Harga</div>
                                    </div>
                                </div>
                                
                                <?php
                                // Ekstrak fasilitas
                                $fasilitas = [];
                                if (!empty($cafe['wifi']) && $cafe['wifi'] == 1) $fasilitas[] = ['icon' => 'fa-wifi', 'name' => 'WiFi'];
                                if (!empty($cafe['stop_kontak']) && $cafe['stop_kontak'] == 1) $fasilitas[] = ['icon' => 'fa-plug', 'name' => 'Stop Kontak'];
                                if (!empty($cafe['parkir_mobil']) && $cafe['parkir_mobil'] == 1) $fasilitas[] = ['icon' => 'fa-car', 'name' => 'Parkir Mobil'];
                                if (!empty($cafe['parkir_motor']) && $cafe['parkir_motor'] == 1) $fasilitas[] = ['icon' => 'fa-motorcycle', 'name' => 'Parkir Motor'];
                                if (!empty($cafe['smoking_area']) && $cafe['smoking_area'] == 1) $fasilitas[] = ['icon' => 'fa-smoking', 'name' => 'Smoking Area'];
                                if (!empty($cafe['outdoor']) && $cafe['outdoor'] == 1) $fasilitas[] = ['icon' => 'fa-cloud-sun', 'name' => 'Outdoor'];
                                if (!empty($cafe['indoor']) && $cafe['indoor'] == 1) $fasilitas[] = ['icon' => 'fa-home', 'name' => 'Indoor'];
                                if (!empty($cafe['ac']) && $cafe['ac'] == 1) $fasilitas[] = ['icon' => 'fa-wind', 'name' => 'AC'];
                                ?>
                                
                                <?php if (!empty($fasilitas)): ?>
                                <div class="amenities">
                                    <?php foreach(array_slice($fasilitas, 0, 3) as $item): ?>
                                    <span class="amenity-badge">
                                        <i class="fas <?php echo $item['icon']; ?>"></i>
                                        <?php echo $item['name']; ?>
                                    </span>
                                    <?php endforeach; ?>
                                    
                                    <?php if (count($fasilitas) > 3): ?>
                                    <span class="amenity-badge">
                                        <i class="fas fa-plus"></i>
                                        <?php echo (count($fasilitas) - 3); ?> lagi
                                    </span>
                                    <?php endif; ?>
                                </div>
                                <?php endif; ?>
                            </div>
                            
                            <a href="detail_cafe.php?id=<?php echo $cafe['id']; ?>" class="btn-detail">
                                <i class="fas fa-info-circle"></i>
                                Lihat Detail
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <footer>
        <div class="container">
            <div class="footer-content">
                <div class="footer-logo">
                    <i class="fas fa-coffee"></i>
                    Kafe Soc.
                </div>
                <p>Temukan dan bagikan pengalaman kafe terbaik di Indonesia</p>
                <div class="footer-links">
                    <a href="#">Tentang Kami</a>
                    <a href="#">FAQ</a>
                    <a href="#">Kebijakan Privasi</a>
                    <a href="#">Syarat dan Ketentuan</a>
                    <a href="#">Hubungi Kami</a>
                </div>
                <div class="social-links">
                    <a href="#"><i class="fab fa-facebook-f"></i></a>
                    <a href="#"><i class="fab fa-twitter"></i></a>
                    <a href="#"><i class="fab fa-instagram"></i></a>
                    <a href="#"><i class="fab fa-youtube"></i></a>
                </div>
                <p>&copy; 2024 Kafe Soc. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <div class="toast-container"></div>

    <!-- Load Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Fungsi untuk menangani favorit kafe
        function toggleFavorite(button, cafeId) {
            // Karena ini halaman favorit, maka akan selalu menghapus dari favorit
            fetch('../api/togglefavorite.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'cafe_id=' + cafeId
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Menghapus elemen kafe dari galeri
                    const cafeItem = button.closest('.cafe-item');
                    cafeItem.style.opacity = '0';
                    cafeItem.style.transform = 'scale(0.8)';
                    cafeItem.style.transition = 'all 0.5s ease';
                    
                    // Tampilkan pesan toast
                    showToast('Kafe berhasil dihapus dari favorit', 'success');
                    
                    // Hapus elemen setelah animasi selesai
                    setTimeout(() => {
                        cafeItem.remove();
                        
                        // Periksa apakah masih ada kafe di galeri
                        const cafeGallery = document.querySelector('.cafe-gallery');
                        if (cafeGallery.children.length === 0) {
                            // Jika tidak ada kafe, tampilkan pesan
                            cafeGallery.innerHTML = `
                                <div class="no-results">
                                    <i class="fas fa-heart-broken"></i>
                                    <h4>Belum ada kafe favorit</h4>
                                    <p>Anda belum menambahkan kafe apapun ke daftar favorit Anda</p>
                                    <a href="jelajah2.php" class="btn-apply mt-3">
                                        <i class="fas fa-compass me-2"></i>Jelajahi Kafe
                                    </a>
                                </div>
                            `;
                        }
                    }, 500);
                } else {
                    showToast('Gagal menghapus kafe dari favorit', 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showToast('Terjadi kesalahan, silakan coba lagi nanti', 'error');
            });
        }
        
        // Fungsi untuk menampilkan toast notification
        function showToast(message, type = 'success') {
            const toastContainer = document.querySelector('.toast-container');
            
            const toast = document.createElement('div');
            toast.className = `custom-toast ${type} p-3`;
            toast.innerHTML = `
                <div class="d-flex">
                    <div class="me-2">
                        <i class="fas ${type === 'success' ? 'fa-check-circle text-success' : 'fa-exclamation-circle text-danger'}"></i>
                    </div>
                    <div>
                        ${message}
                    </div>
                    <div class="ms-auto">
                        <button type="button" class="btn-close" onclick="this.parentElement.parentElement.parentElement.remove()"></button>
                    </div>
                </div>
            `;
            
            toastContainer.appendChild(toast);
            
            // Tampilkan toast
            setTimeout(() => {
                toast.classList.add('show');
            }, 100);
            
            // Hilangkan toast setelah 5 detik
            setTimeout(() => {
                toast.classList.remove('show');
                setTimeout(() => {
                    toast.remove();
                }, 300);
            }, 5000);
        }
        
        // Inisialisasi navbar scrolled effect
        window.addEventListener('scroll', function() {
            const navbar = document.querySelector('.navbar');
            if (window.scrollY > 50) {
                navbar.classList.add('scrolled');
            } else {
                navbar.classList.remove('scrolled');
            }
        });
    </script>
</body>
</html>
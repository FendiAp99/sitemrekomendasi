<?php
session_start();
require_once '../db.php';

// Error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Check user session dengan regenerasi session ID untuk keamanan lebih baik
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'user') {
    header('Location: login.php');
    exit;
}
// Regenerasi session ID secara periodik untuk keamanan
if (!isset($_SESSION['last_regenerated']) || time() - $_SESSION['last_regenerated'] > 1800) {
    session_regenerate_id(true);
    $_SESSION['last_regenerated'] = time();
}

// Validasi parameter id kafe
$cafeId = isset($_GET['id']) ? filter_var($_GET['id'], FILTER_VALIDATE_INT) : null;
if ($cafeId === false || $cafeId === null) {
    header('Location: jelajah2.php');
    exit;
}

// Fetch cafe details dengan prepared statement - UPDATE QUERY untuk mengambil semua field yang dibutuhkan
try {
    $stmt = $pdo->prepare("SELECT id, nama_kafe, rating, ulasan, alamat, kategori, harga, status, tutup, deskripsi, gambar, wifi, parkir, smoking_area, outdoor, servis FROM cafe WHERE id = :id");
    $stmt->execute(['id' => $cafeId]);
    $cafe = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$cafe) {
        header('Location: jelajah2.php');
        exit;
    }
} catch (PDOException $e) {
    // Log error dan redirect ke halaman error
    error_log('Database error: ' . $e->getMessage());
    header('Location: error.php?msg=database_error');
    exit;
}

// Fetch user information dengan prepared statement
try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = :id");
    $stmt->execute(['id' => $_SESSION['user_id']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user) {
        // Jika user tidak ditemukan, logout
        session_destroy();
        header('Location: login.php');
        exit;
    }
} catch (PDOException $e) {
    error_log('Database error: ' . $e->getMessage());
    header('Location: error.php?msg=database_error');
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Kafe - <?= htmlspecialchars($cafe['nama_kafe'] ?? 'Tidak Ditemukan') ?></title>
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
        
        /* Hero section */
        .cafe-header {
            background-image: linear-gradient(rgba(0, 0, 0, 0.5), rgba(0, 0, 0, 0.7)), 
                             url('<?= !empty($cafe['image_url']) ? htmlspecialchars($cafe['image_url']) : 'https://source.unsplash.com/1600x900/?cafe,coffee' ?>');
            background-size: cover;
            background-position: center;
            color: white;
            text-align: center;
            padding: 160px 0 100px;
            margin-bottom: 40px;
            border-radius: 0 0 30px 30px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            position: relative;
        }
        
        .cafe-title {
            font-size: 3rem;
            font-weight: 700;
            margin-bottom: 20px;
            text-shadow: 2px 2px 8px rgba(0, 0, 0, 0.3);
            animation: fadeInUp 1s ease;
        }
        
        .cafe-location {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 1.1rem;
            margin-bottom: 15px;
            animation: fadeInUp 1.2s ease;
        }
        
        .cafe-rating {
            color: var(--accent-color);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            font-size: 1.2rem;
            animation: fadeInUp 1.4s ease;
        }
        
        .cafe-actions {
            display: flex;
            gap: 15px;
            justify-content: center;
            animation: fadeInUp 1.6s ease;
        }
        
        .cafe-actions .btn {
            padding: 10px 25px;
            border-radius: 50px;
            font-weight: 500;
            transition: var(--transition);
        }
        
        .btn-light {
            background: white;
            color: var(--secondary-color);
            border: none;
        }
        
        .btn-light:hover {
            background: var(--light-color);
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
        }
        
        .btn-outline-light {
            border: 2px solid white;
            color: white;
        }
        
        .btn-outline-light:hover {
            background: rgba(255, 255, 255, 0.1);
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
        }
        
        /* Content cards */
        .content-card {
            background-color: white;
            padding: 30px;
            border-radius: 20px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            margin-bottom: 30px;
            transition: var(--transition);
        }
        
        .content-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        }
        
        .content-card h3 {
            font-weight: 600;
            color: var(--primary-color);
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f0f2f5;
        }
        
        /* Map container */
        .map-container {
            height: 400px;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            margin: 30px 0;
        }
        
        /* Cafe info */
        .cafe-info {
            margin-bottom: 15px;
            display: flex;
            align-items: flex-start;
            gap: 15px;
        }
        
        .cafe-info i {
            width: 40px;
            height: 40px;
            background: rgba(142, 68, 173, 0.1);
            color: var(--primary-color);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
        }
        
        .cafe-info-content {
            flex: 1;
        }
        
        .cafe-info-content h4 {
            font-size: 1rem;
            margin-bottom: 5px;
            color: #666;
        }
        
        .cafe-info-content p {
            font-size: 1.1rem;
            font-weight: 500;
            margin: 0;
        }
        
        /* Facility badges */
        .facility-badges {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 15px;
        }
        
        .facility-badge {
            background-color: rgba(142, 68, 173, 0.1);
            color: var(--primary-color);
            border-radius: 50px;
            padding: 5px 15px;
            font-size: 0.9rem;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: var(--transition);
        }
        
        .facility-badge:hover {
            background-color: rgba(142, 68, 173, 0.2);
            transform: translateY(-2px);
        }
        
        .facility-badge i {
            font-size: 1rem;
        }
        
        /* Services section */
        .services-section {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
            margin-top: 20px;
        }
        
        .service-item {
            background-color: rgba(255, 159, 28, 0.1);
            border-radius: 15px;
            padding: 15px;
            display: flex;
            align-items: center;
            gap: 15px;
            transition: var(--transition);
        }
        
        .service-item:hover {
            background-color: rgba(255, 159, 28, 0.2);
            transform: translateY(-3px);
        }
        
        .service-icon {
            width: 45px;
            height: 45px;
            background: var(--accent-color);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
        }
        
        .service-text {
            font-weight: 500;
        }
        
        /* Review items */
        .review-item {
            background-color: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            margin-bottom: 20px;
            border-left: 4px solid var(--primary-color);
            transition: var(--transition);
        }
        
        .review-item:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        }
        
        .review-header {
            display: flex;
            align-items: center;
            margin-bottom: 15px;
        }
        
        .review-avatar {
            width: 50px;
            height: 50px;
            background: var(--secondary-color);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            margin-right: 15px;
        }
        
        .review-user {
            font-weight: 600;
            margin-bottom: 5px;
        }
        
        .review-date {
            font-size: 0.85rem;
            color: #6c757d;
        }
        
        /* Recommendation cards */
        .recommended-cafe {
            background-color: white;
            padding: 20px;
            border-radius: 20px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            margin-bottom: 20px;
            transition: var(--transition);
            border: 1px solid rgba(0, 0, 0, 0.05);
            position: relative;
            overflow: hidden;
        }
        
        .recommended-cafe:hover {
            transform: translateY(-8px);
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.1);
            border-color: rgba(142, 68, 173, 0.2);
        }
        
        .recommended-cafe h4 {
            font-weight: 600;
            font-size: 1.2rem;
            margin-bottom: 10px;
        }
        
        .recommended-cafe .cafe-rating {
            justify-content: flex-start;
            margin-bottom: 15px;
        }
        
        .recommended-cafe .btn {
            border-radius: 50px;
            padding: 8px 15px;
            font-weight: 500;
            background: var(--primary-color);
            border-color: var(--primary-color);
            transition: var(--transition);
        }
        
        .recommended-cafe .btn:hover {
            background: var(--secondary-color);
            border-color: var(--secondary-color);
            transform: translateY(-3px);
        }
        
        .badge-category {
            position: absolute;
            top: 10px;
            right: 10px;
            background: var(--accent-color);
            color: white;
            font-size: 0.75rem;
            padding: 5px 10px;
            border-radius: 20px;
            font-weight: 500;
        }
        
        /* Footer styling */
        footer {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 50px 0 30px;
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
        }
        
        .footer-links a {
            color: white;
            text-decoration: none;
            transition: var(--transition);
        }
        
        .footer-links a:hover {
            color: var(--accent-color);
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
        
        /* Animations */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        /* Status badge */
        .status-badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 20px;
            font-weight: 500;
            font-size: 0.85rem;
            margin-left: 10px;
        }
        
        .status-open {
            background-color: rgba(25, 135, 84, 0.1);
            color: #198754;
        }
        
        .status-closed {
            background-color: rgba(220, 53, 69, 0.1);
            color: #dc3545;
        }
        
        /* Facility icons in info section */
        .facilities-container {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            margin-top: 10px;
        }
        
        .facility-icon-container {
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            width: 70px;
        }
        
        .facility-icon {
            width: 50px;
            height: 50px;
            background-color: rgba(142, 68, 173, 0.1);
            color: var(--primary-color);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.3rem;
            margin-bottom: 8px;
            transition: var(--transition);
        }
        
        .facility-icon.active {
            background-color: var(--primary-color);
            color: white;
        }
        
        .facility-name {
            font-size: 0.75rem;
            color: #666;
        }
        
        /* Responsive adjustments */
        @media (max-width: 768px) {
            .cafe-header {
                padding: 130px 0 70px;
            }
            
            .cafe-title {
                font-size: 2.2rem;
            }
            
            .content-card {
                padding: 20px;
            }
            
            .cafe-actions {
                flex-direction: column;
                gap: 10px;
            }
            
            .services-section {
                grid-template-columns: 1fr;
            }
            
            .facilities-container {
                justify-content: center;
            }
        }
    </style>
</head>
<body>
<!-- Navbar -->
<nav class="navbar navbar-expand-lg navbar-dark fixed-top">
    <div class="container">
        <a class="navbar-brand" href="#">
            <i class="fas fa-coffee"></i>
            Kafe Soc.
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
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
                    <a class="nav-link active" href="jelajah2.php">
                        <i class="fas fa-compass"></i>Jelajahi
                    </a>
                </li>
                <li class="nav-item dropdown user-dropdown">
                    <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <span class="username"><?php echo htmlspecialchars($user['name'] ?? 'Pengguna'); ?></span>
                        <i class="fas fa-user-circle fa-lg"></i>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userDropdown">
                        <li><a class="dropdown-item" href="profile.php"><i class="fas fa-user"></i>Profil</a></li>
                        <li><a class="dropdown-item" href="settings.php"><i class="fas fa-cog"></i>Pengaturan</a></li>
                        <li><hr class="dropdown-divider" style="border-color: rgba(255,255,255,0.1);"></li>
                        <li><a class="dropdown-item" href="logout.php"><i class="fas fa-sign-out-alt"></i>Keluar</a></li>
                    </ul>
                </li>
            </ul>
        </div>
    </div>
</nav>

<!-- Hero Section -->
<div class="cafe-header">
    <div class="container">
        <h1 class="cafe-title"><?= htmlspecialchars($cafe['nama_kafe'] ?? 'Kafe Tidak Ditemukan') ?></h1>
        
        <div class="cafe-location">
            <i class="fas fa-map-marker-alt"></i>
            <span><?= htmlspecialchars($cafe['alamat'] ?? 'Alamat tidak tersedia') ?></span>
        </div>
        
        <div class="cafe-rating">
            <?php
            // Validasi rating antara 0-5
            $rating = isset($cafe['rating']) ? min(5, max(0, (float)$cafe['rating'])) : 0;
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
            <span class="rating-number"><?= number_format($rating, 1) ?>/5</span>
            
            <!-- Status Badge (Buka/Tutup) -->
            <?php
            $status = strtolower($cafe['status'] ?? '');
            if ($status == 'buka') {
                echo '<span class="status-badge status-open"><i class="fas fa-check-circle me-1"></i>Buka</span>';
            } elseif ($status == 'tutup') {
                echo '<span class="status-badge status-closed"><i class="fas fa-times-circle me-1"></i>Tutup</span>';
            }
            ?>
        </div>
        
        <div class="cafe-actions">
            <?php
            // Pastikan alamat valid untuk Google Maps
            $mapAddress = !empty($cafe['alamat']) ? urlencode($cafe['alamat']) : '';
            if (!empty($mapAddress)) {
                echo '<a href="https://www.google.com/maps/search/?api=1&query=' . $mapAddress . '" target="_blank" class="btn btn-light">
                    <i class="fas fa-map-marked-alt me-2"></i>Buka di Maps
                </a>';
            }
            ?>
            <a href="#review-section" class="btn btn-outline-light">
                <i class="fas fa-comment me-2"></i>Lihat Ulasan
            </a>
        </div>
    </div>
</div>

<!-- Main Content -->
<div class="container">
    <div class="row">
        <!-- Left Column -->
        <div class="col-lg-8">
            <!-- Description Card -->
            <div class="content-card">
                <h3><i class="fas fa-info-circle me-2"></i>Tentang Kafe Ini</h3>
                <div class="cafe-description">
                    <?php if (!empty($cafe['deskripsi'])): ?>
                        <p><?= htmlspecialchars($cafe['deskripsi']) ?></p>
                    <?php else: ?>
                        <p>Kafe ini belum menambahkan deskripsi. Namun, Anda bisa mengunjungi kafe dan menikmati suasana serta pelayanannya langsung.</p>
                    <?php endif; ?>
                </div>

                <!-- Fasilitas Badges -->
                <div class="facility-badges">
                    <?php if (!empty($cafe['wifi']) && $cafe['wifi'] == 1): ?>
                        <div class="facility-badge">
                            <i class="fas fa-wifi"></i> Free WiFi
                        </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($cafe['parkir']) && $cafe['parkir'] == 1): ?>
                        <div class="facility-badge">
                            <i class="fas fa-parking"></i> Parkir
                        </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($cafe['smoking_area']) && $cafe['smoking_area'] == 1): ?>
                        <div class="facility-badge">
                            <i class="fas fa-smoking"></i> Area Merokok
                        </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($cafe['outdoor']) && $cafe['outdoor'] == 1): ?>
                        <div class="facility-badge">
                            <i class="fas fa-tree"></i> Area Outdoor
                        </div>
                    <?php endif; ?>
                </div>
                
                <!-- Services Section -->
                <?php if (!empty($cafe['servis'])): ?>
                <h4 class="mt-4 mb-3">Layanan Tersedia</h4>
                <div class="services-section">
                    <?php
                    // Pisahkan servis yang tersedia (asumsi format: "Delivery, Takeaway, Reservasi")
                    $services = explode(',', $cafe['servis']);
                    $serviceIcons = [
                        'delivery' => 'fa-motorcycle',
                        'takeaway' => 'fa-shopping-bag',
                        'reservasi' => 'fa-calendar-check',
                        'dine-in' => 'fa-utensils', 
                        'cashless' => 'fa-credit-card',
                        'live music' => 'fa-music'
                    ];
                    
                    foreach ($services as $service) {
                        $service = trim($service);
                        if (!empty($service)) {
                            $serviceLower = strtolower($service);
                            $icon = 'fa-check-circle'; // default icon
                            
                            // Cari icon yang sesuai
                            foreach ($serviceIcons as $key => $value) {
                                if (strpos($serviceLower, $key) !== false) {
                                    $icon = $value;
                                    break;
                                }
                            }
                            
                            echo '<div class="service-item">';
                            echo '<div class="service-icon"><i class="fas ' . $icon . '"></i></div>
                            <div class="service-text">' . htmlspecialchars($service) . '</div>
                        </div>';
                        }
                    }
                    ?>
                </div>
                <?php endif; ?>
            </div>
            
            <!-- Location & Map Card -->
            <div class="content-card">
                <h3><i class="fas fa-map-marked-alt me-2"></i>Lokasi</h3>
                
                <!-- Display map -->
                <div id="map" class="map-container"></div>
                
                <div class="cafe-info mt-4">
                    <i class="fas fa-map-marker-alt"></i>
                    <div class="cafe-info-content">
                        <h4>Alamat</h4>
                        <p><?= htmlspecialchars($cafe['alamat'] ?? 'Alamat tidak tersedia') ?></p>
                    </div>
                </div>
                
                <!-- Tambahkan informasi koordinat -->
                <?php if (!empty($cafe['latitude']) && !empty($cafe['longitude'])): ?>
                <div class="cafe-info">
                    <i class="fas fa-compass"></i>
                    <div class="cafe-info-content">
                        <h4>Koordinat</h4>
                        <p><?= $cafe['latitude'] ?>, <?= $cafe['longitude'] ?></p>
                    </div>
                </div>
                <?php endif; ?>
            </div>
            
            <!-- Information Card -->
            <div class="content-card">
                <h3><i class="fas fa-info-circle me-2"></i>Informasi Kafe</h3>
                
                <div class="row">
                    <div class="col-md-6">
                        <div class="cafe-info">
                            <i class="fas fa-utensils"></i>
                            <div class="cafe-info-content">
                                <h4>Kategori</h4>
                                <p><?= htmlspecialchars($cafe['kategori'] ?? 'Tidak tersedia') ?></p>
                            </div>
                        </div>
                        
                        <div class="cafe-info">
                            <i class="fas fa-wallet"></i>
                            <div class="cafe-info-content">
                                <h4>Kisaran Harga</h4>
                                <p><?= htmlspecialchars($cafe['harga'] ?? 'Tidak tersedia') ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="cafe-info">
                            <i class="fas fa-door-open"></i>
                            <div class="cafe-info-content">
                                <h4>Jam Operasional</h4>
                                <p><?= htmlspecialchars($cafe['jam_buka'] ?? '-') ?> - <?= htmlspecialchars($cafe['jam_tutup'] ?? '-') ?></p>
                            </div>
                        </div>
                        
                        <div class="cafe-info">
                            <i class="fas fa-phone-alt"></i>
                            <div class="cafe-info-content">
                                <h4>Kontak</h4>
                                <p>-</p> <!-- Tambahkan field kontak jika tersedia di database -->
                            </div>
                        </div>
                    </div>
                </div>
                
                <h4 class="mt-4 mb-3">Fasilitas Tersedia</h4>
                <div class="facilities-container">
                    <div class="facility-icon-container">
                        <div class="facility-icon <?= (!empty($cafe['wifi']) && $cafe['wifi'] == 1) ? 'active' : '' ?>">
                            <i class="fas fa-wifi"></i>
                        </div>
                        <div class="facility-name">WiFi</div>
                    </div>
                    
                    <div class="facility-icon-container">
                        <div class="facility-icon <?= (!empty($cafe['parkir']) && $cafe['parkir'] == 1) ? 'active' : '' ?>">
                            <i class="fas fa-parking"></i>
                        </div>
                        <div class="facility-name">Parkir</div>
                    </div>
                    
                    <div class="facility-icon-container">
                        <div class="facility-icon <?= (!empty($cafe['smoking_area']) && $cafe['smoking_area'] == 1) ? 'active' : '' ?>">
                            <i class="fas fa-smoking"></i>
                        </div>
                        <div class="facility-name">Area Merokok</div>
                    </div>
                    
                    <div class="facility-icon-container">
                        <div class="facility-icon <?= (!empty($cafe['outdoor']) && $cafe['outdoor'] == 1) ? 'active' : '' ?>">
                            <i class="fas fa-tree"></i>
                        </div>
                        <div class="facility-name">Outdoor</div>
                    </div>
                    
                    <div class="facility-icon-container">
                        <div class="facility-icon <?= (!empty($cafe['servis']) && strpos(strtolower($cafe['servis']), 'delivery') !== false) ? 'active' : '' ?>">
                            <i class="fas fa-motorcycle"></i>
                        </div>
                        <div class="facility-name">Delivery</div>
                    </div>
                    
                    <div class="facility-icon-container">
                        <div class="facility-icon <?= (!empty($cafe['servis']) && strpos(strtolower($cafe['servis']), 'takeaway') !== false) ? 'active' : '' ?>">
                            <i class="fas fa-shopping-bag"></i>
                        </div>
                        <div class="facility-name">Takeaway</div>
                    </div>
                </div>
            </div>
            
            <!-- Review Section -->
            <div class="content-card" id="review-section">
                <h3><i class="fas fa-comments me-2"></i>Ulasan</h3>
                
                <?php
                // Fetch reviews untuk kafe ini dengan prepared statement
                try {
                    $stmt = $pdo->prepare("SELECT r.*, u.name as user_name FROM reviews r 
                                         JOIN users u ON r.user_id = u.id 
                                         WHERE r.cafe_id = :cafe_id 
                                         ORDER BY r.created_at DESC 
                                         LIMIT 5");
                    $stmt->execute(['cafe_id' => $cafeId]);
                    $reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);
                } catch (PDOException $e) {
                    error_log('Database error: ' . $e->getMessage());
                    $reviews = [];
                }
                
                if (!empty($reviews)):
                    foreach ($reviews as $review):
                        // Format username untuk avatar
                        $firstLetter = !empty($review['user_name']) ? substr($review['user_name'], 0, 1) : 'U';
                        
                        // Format date
                        $reviewDate = !empty($review['created_at']) 
                            ? date('d M Y', strtotime($review['created_at'])) 
                            : 'Tanggal tidak tersedia';
                ?>
                <div class="review-item">
                    <div class="review-header">
                        <div class="review-avatar">
                            <?= strtoupper($firstLetter) ?>
                        </div>
                        <div>
                            <div class="review-user"><?= htmlspecialchars($review['user_name'] ?? 'Anonim') ?></div>
                            <div class="review-date"><?= $reviewDate ?></div>
                        </div>
                    </div>
                    <div class="review-rating">
                        <?php
                        // Display rating stars
                        $userRating = isset($review['rating']) ? min(5, max(0, (float)$review['rating'])) : 0;
                        for ($i = 1; $i <= 5; $i++) {
                            if ($i <= $userRating) {
                                echo '<i class="fas fa-star text-warning"></i>';
                            } else {
                                echo '<i class="far fa-star text-warning"></i>';
                            }
                        }
                        ?>
                        <span class="ms-2"><?= number_format($userRating, 1) ?></span>
                    </div>
                    <p class="mt-3"><?= htmlspecialchars($review['content'] ?? 'Tidak ada komentar') ?></p>
                </div>
                <?php 
                    endforeach;
                else:
                ?>
                <div class="text-center py-4">
                    <i class="far fa-comment-dots fa-3x mb-3 text-muted"></i>
                    <p>Belum ada ulasan untuk kafe ini.</p>
                    <button class="btn btn-primary rounded-pill px-4" data-bs-toggle="modal" data-bs-target="#reviewModal">
                        <i class="fas fa-pencil-alt me-2"></i>Tulis Ulasan Pertama
                    </button>
                </div>
                <?php endif; ?>
                
                <!-- Add Review Button -->
                <?php if (!empty($reviews)): ?>
                <div class="text-center mt-4">
                    <button class="btn btn-primary rounded-pill px-4" data-bs-toggle="modal" data-bs-target="#reviewModal">
                        <i class="fas fa-pencil-alt me-2"></i>Tulis Ulasan
                    </button>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Right Column -->
        <div class="col-lg-4">
            <!-- Quick Info Card -->
            <div class="content-card">
                <h3><i class="fas fa-clipboard-list me-2"></i>Ringkasan</h3>
                
                <div class="cafe-info">
                    <i class="fas fa-star"></i>
                    <div class="cafe-info-content">
                        <h4>Rating</h4>
                        <p><?= number_format($cafe['rating'] ?? 0, 1) ?>/5 (<?= $cafe['ulasan'] ?? 0 ?> ulasan)</p>
                    </div>
                </div>
                
                <div class="cafe-info">
                    <i class="fas fa-tag"></i>
                    <div class="cafe-info-content">
                        <h4>Kategori</h4>
                        <p><?= htmlspecialchars($cafe['kategori'] ?? 'Tidak tersedia') ?></p>
                    </div>
                </div>
                
                <div class="cafe-info">
                    <i class="fas fa-clock"></i>
                    <div class="cafe-info-content">
                        <h4>Status</h4>
                        <?php if (strtolower($cafe['status'] ?? '') == 'buka'): ?>
                            <p class="text-success"><i class="fas fa-check-circle me-1"></i>Buka</p>
                        <?php else: ?>
                            <p class="text-danger"><i class="fas fa-times-circle me-1"></i>Tutup</p>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Share button -->
                <div class="d-grid gap-2 mt-4">
                    <button class="btn btn-outline-primary" id="shareButton">
                        <i class="fas fa-share-alt me-2"></i>Bagikan
                    </button>
                    <button class="btn btn-outline-danger" id="saveButton">
                        <i class="far fa-bookmark me-2"></i>Simpan
                    </button>
                </div>
            </div>
            
            <!-- Rekomendasi Kafe Lain -->
            <div class="content-card">
                <h3><i class="fas fa-thumbs-up me-2"></i>Rekomendasi Lainnya</h3>
                
                <?php
                // Fetch kafe-kafe yang memiliki kategori sama atau rating tinggi
                try {
                    // Ambil kategori dari kafe saat ini
                    $currentCategory = $cafe['kategori'] ?? '';
                    
                    // Query untuk mendapatkan rekomendasi berdasarkan kategori yang sama dan rating tinggi
                    $stmt = $pdo->prepare("SELECT id, nama_kafe, rating, kategori, image_url FROM cafe 
                                         WHERE id != :current_id 
                                         AND (kategori = :category OR rating >= 4.0)
                                         ORDER BY rating DESC 
                                         LIMIT 3");
                    $stmt->execute([
                        'current_id' => $cafeId,
                        'category' => $currentCategory
                    ]);
                    $recommendedCafes = $stmt->fetchAll(PDO::FETCH_ASSOC);
                } catch (PDOException $e) {
                    error_log('Database error: ' . $e->getMessage());
                    $recommendedCafes = [];
                }
                
                if (!empty($recommendedCafes)):
                    foreach ($recommendedCafes as $recCafe):
                ?>
                <div class="recommended-cafe">
                    <?php if (!empty($recCafe['kategori'])): ?>
                    <span class="badge-category"><?= htmlspecialchars($recCafe['kategori']) ?></span>
                    <?php endif; ?>
                    
                    <h4><?= htmlspecialchars($recCafe['nama_kafe'] ?? 'Kafe') ?></h4>
                    
                    <div class="cafe-rating">
                        <?php
                        $recRating = isset($recCafe['rating']) ? min(5, max(0, (float)$recCafe['rating'])) : 0;
                        for ($i = 1; $i <= 5; $i++) {
                            if ($i <= $recRating) {
                                echo '<i class="fas fa-star"></i>';
                            } elseif ($i - 0.5 <= $recRating) {
                                echo '<i class="fas fa-star-half-alt"></i>';
                            } else {
                                echo '<i class="far fa-star"></i>';
                            }
                        }
                        ?>
                        <span><?= number_format($recRating, 1) ?></span>
                    </div>
                    
                    <a href="detail_kafe.php?id=<?= $recCafe['id'] ?>" class="btn btn-sm btn-primary mt-2">
                        Lihat Detail
                    </a>
                </div>
                <?php 
                    endforeach;
                else:
                ?>
                <div class="text-center py-4">
                    <i class="far fa-compass fa-3x mb-3 text-muted"></i>
                    <p>Tidak ada rekomendasi kafe saat ini.</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Review Modal -->
<div class="modal fade" id="reviewModal" tabindex="-1" aria-labelledby="reviewModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="reviewModalLabel">Tulis Ulasan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="reviewForm" action="add_review.php" method="post">
                    <input type="hidden" name="cafe_id" value="<?= $cafeId ?>">
                    
                    <div class="mb-3">
                        <label for="rating" class="form-label">Rating</label>
                        <div class="rating-stars">
                            <i class="far fa-star fa-2x rating-star" data-value="1"></i>
                            <i class="far fa-star fa-2x rating-star" data-value="2"></i>
                            <i class="far fa-star fa-2x rating-star" data-value="3"></i>
                            <i class="far fa-star fa-2x rating-star" data-value="4"></i>
                            <i class="far fa-star fa-2x rating-star" data-value="5"></i>
                        </div>
                        <input type="hidden" name="rating" id="rating" value="0" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="review" class="form-label">Ulasan Anda</label>
                        <textarea class="form-control" id="review" name="content" rows="4" required></textarea>
                    </div>
                    
                    <div class="text-end">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary ms-2">Kirim Ulasan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Footer -->
<footer>
    <div class="container">
        <div class="footer-content">
            <div class="footer-logo">
                <i class="fas fa-coffee"></i>
                Kafe Soc.
            </div>
            <p>Temukan pengalaman kafe terbaik di sekitar Anda.</p>
            
            <div class="footer-links">
                <a href="about.php">Tentang Kami</a>
                <a href="contact.php">Kontak</a>
                <a href="privacy.php">Kebijakan Privasi</a>
                <a href="faq.php">FAQ</a>
            </div>
            
            <div class="social-links">
                <a href="#"><i class="fab fa-facebook-f"></i></a>
                <a href="#"><i class="fab fa-twitter"></i></a>
                <a href="#"><i class="fab fa-instagram"></i></a>
                <a href="#"><i class="fab fa-tiktok"></i></a>
            </div>
            
            <p class="copyright">&copy; <?= date('Y') ?> Kafe Soc. All rights reserved.</p>
        </div>
    </div>
</footer>

<!-- Bootstrap Bundle with Popper -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<!-- Leaflet JS untuk Maps -->
<script src="https://unpkg.com/leaflet@1.9.3/dist/leaflet.js"></script>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.3/dist/leaflet.css" />

<script>
    // Navbar scroll effect
    window.addEventListener('scroll', function() {
        const navbar = document.querySelector('.navbar');
        if (window.scrollY > 50) {
            navbar.classList.add('scrolled');
        } else {
            navbar.classList.remove('scrolled');
        }
    });
    
    // Initialize map
    document.addEventListener('DOMContentLoaded', function() {
        // Ambil koordinat kafe dari database, jika tidak ada, gunakan default
        const latitude = <?= !empty($cafe['latitude']) ? $cafe['latitude'] : -7.5594 ?>;
        const longitude = <?= !empty($cafe['longitude']) ? $cafe['longitude'] : 110.8261 ?>;
        const mapElement = document.getElementById('map');
        
        if (mapElement) {
            // Inisialisasi map dengan Leaflet
            const map = L.map('map').setView([latitude, longitude], 15);
            
            // Tambahkan layer OpenStreetMap
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
            }).addTo(map);
            
            // Tambahkan marker untuk lokasi kafe
            const marker = L.marker([latitude, longitude]).addTo(map);
            marker.bindPopup("<b><?= htmlspecialchars($cafe['nama_kafe'] ?? 'Kafe') ?></b><br><?= htmlspecialchars($cafe['alamat'] ?? 'Alamat tidak tersedia') ?>").openPopup();
        }
        
        // Rating system
        const stars = document.querySelectorAll('.rating-star');
        const ratingInput = document.getElementById('rating');
        
        stars.forEach(star => {
            star.addEventListener('click', () => {
                const value = parseInt(star.dataset.value);
                ratingInput.value = value;
                
                // Update star appearance
                stars.forEach(s => {
                    const starValue = parseInt(s.dataset.value);
                    if (starValue <= value) {
                        s.classList.remove('far');
                        s.classList.add('fas', 'text-warning');
                    } else {
                        s.classList.remove('fas', 'text-warning');
                        s.classList.add('far');
                    }
                });
            });
            
            // Hover effects
            star.addEventListener('mouseenter', () => {
                const value = parseInt(star.dataset.value);
                
                stars.forEach(s => {
                    const starValue = parseInt(s.dataset.value);
                    if (starValue <= value) {
                        s.classList.add('text-warning');
                    }
                });
            });
            
            star.addEventListener('mouseleave', () => {
                const currentRating = parseInt(ratingInput.value);
                
                stars.forEach(s => {
                    const starValue = parseInt(s.dataset.value);
                    if (starValue > currentRating) {
                        s.classList.remove('text-warning');
                    }
                });
            });
        });
        
        // Share functionality
        const shareButton = document.getElementById('shareButton');
        if (shareButton) {
            shareButton.addEventListener('click', async () => {
                const title = '<?= htmlspecialchars($cafe['nama_kafe'] ?? 'Kafe') ?>';
                const url = window.location.href;
                
                try {
                    if (navigator.share) {
                        await navigator.share({
                            title: title,
                            url: url
                        });
                    } else {
                        // Fallback jika Web Share API tidak didukung
                        // Copy URL ke clipboard
                        navigator.clipboard.writeText(url);
                        alert('URL telah disalin ke clipboard!');
                    }
                } catch (err) {
                    console.error('Gagal membagikan:', err);
                }
            });
        }
        
        // Save button functionality
        const saveButton = document.getElementById('saveButton');
        if (saveButton) {
            saveButton.addEventListener('click', function() {
                const icon = this.querySelector('i');
                if (icon.classList.contains('far')) {
                    icon.classList.remove('far');
                    icon.classList.add('fas');
                    this.innerHTML = '<i class="fas fa-bookmark me-2"></i>Tersimpan';
                    
                    // Kirim request AJAX untuk menyimpan kafe ke favorit user
                    // Code untuk AJAX request ke save_favorite.php
                    
                } else {
                    icon.classList.remove('fas');
                    icon.classList.add('far');
                    this.innerHTML = '<i class="far fa-bookmark me-2"></i>Simpan';
                    
                    // Kirim request AJAX untuk menghapus kafe dari favorit
                    // Code untuk AJAX request ke remove_favorite.php
                }
            });
        }
    });
</script>
</body>
</html>
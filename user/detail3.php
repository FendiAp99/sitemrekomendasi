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
    header('Location: jelajah.php');
    exit;
}

// Fetch cafe details dengan prepared statement - tambahkan kolom fasilitas dan servis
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

// Menentukan path gambar kafe
$gambar = $cafe['gambar'] ?? '';
$imagePath = '../uploads/' . $gambar;
$hasImage = !empty($gambar) && file_exists($imagePath);
$imageUrl = $hasImage ? $imagePath : 'https://source.unsplash.com/1600x900/?cafe,coffee';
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
                             url('<?= $imageUrl ?>');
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
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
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
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.1);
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
        
        .cafe-thumbnail {
            width: 100%;
            height: 120px;
            border-radius: 15px;
            object-fit: cover;
            margin-bottom: 15px;
            box-shadow: 0 5px 10px rgba(0,0,0,0.05);
        }

        .rec-category {
            position: absolute;
            top: 15px;
            right: 15px;
            background-color: var(--accent-color);
            color: white;
            font-size: 0.8rem;
            padding: 3px 10px;
            border-radius: 30px;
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

        /* Servis section */
        .service-rating {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 15px;
        }
        
        .service-progress {
            flex: 1;
            height: 8px;
            background-color: #e9ecef;
            border-radius: 50px;
            overflow: hidden;
        }
        
        .service-progress-bar {
            height: 100%;
            background: linear-gradient(90deg, var(--primary-color), var(--secondary-color));
            border-radius: 50px;
        }

        .service-label {
            font-weight: 500;
            min-width: 80px;
        }

        .service-value {
            font-weight: 600;
            color: var(--primary-color);
            min-width: 40px;
            text-align: right;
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

        @keyframes pulse {
            0% {
                transform: scale(1);
            }
            50% {
                transform: scale(1.05);
            }
            100% {
                transform: scale(1);
            }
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
        }

        /* Custom animation for map loading */
        .map-loading {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            height: 400px;
            background-color: #f8f9fa;
            border-radius: 20px;
        }

        .map-loading i {
            font-size: 3rem;
            color: var(--primary-color);
            margin-bottom: 15px;
            animation: pulse 1.5s infinite ease-in-out;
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
                <li class="nav-item">
                        <a class="nav-link" href="top_rated.php">
                            <i class="fas fa-star"></i>Top Rated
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

                <!-- Fasilitas Section -->
                <h4 class="mt-4 mb-3">Fasilitas & Layanan</h4>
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
                        <div class="facility-icon <?= (!empty($cafe['servis']) && strpos(strtolower($cafe['servis']), 'dine-in') !== false) ? 'active' : '' ?>">
                            <i class="fas fa-utensils"></i> <!-- Ikon untuk Dine-In -->
                        </div>
                        <div class="facility-name">Dine-In</div>
                    </div>

                    <div class="facility-icon-container">
                        <div class="facility-icon <?= (!empty($cafe['servis']) && strpos(strtolower($cafe['servis']), 'takeaway') !== false) ? 'active' : '' ?>">
                            <i class="fas fa-shopping-bag"></i>
                        </div>
                        <div class="facility-name">Takeaway</div>
                    </div>
                </div>
            </div>
            
            <!-- Info and Map Card -->
            <div class="content-card">
                <h3><i class="fas fa-map-marked-alt me-2"></i>Lokasi</h3>
                <p class="text-muted mb-4">Lihat lokasi kafe pada peta di bawah ini untuk memudahkan Anda menemukan tempatnya</p>                 
                <!-- Map Container -->
                <div class="map-container mt-4" id="cafeMap">
                    <div class="map-loading">
                        <i class="fas fa-map-marked-alt"></i>
                        <p>Memuat peta...</p>
                    </div>
                </div>
            </div>
            
            <!-- Reviews Card -->
            <div class="content-card" id="review-section">
                <h3><i class="fas fa-comments me-2"></i>Ulasan Pengunjung</h3>
                <p class="text-muted mb-4">Berikut adalah pengalaman para pengunjung yang telah mendatangi kafe ini</p>
                
                <div class="user-reviews">
                    <?php
                    // Fetch reviews for the cafe dengan error handling
                    try {
                        $stmt = $pdo->prepare("SELECT r.*, u.name FROM reviews r 
                                              LEFT JOIN users u ON r.user_id = u.id
                                              WHERE r.cafe_id = :cafe_id 
                                              ORDER BY r.created_at DESC");
                        $stmt->execute(['cafe_id' => $cafeId]);
                        $reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);

                        if (empty($reviews)) {
                            echo '<div class="text-center py-4">';
                            echo '<i class="fas fa-comment-slash fa-3x text-muted mb-3"></i>';
                            echo '<p>Belum ada ulasan untuk kafe ini.</p>';
                            echo '<p class="text-muted">Jadilah yang pertama memberikan ulasan!</p>';
                            echo '</div>';
                        } else {
                            foreach ($reviews as $review) {
                                // Ambil nama pengguna dengan fallback jika kosong
                                $reviewerName = !empty($review['name']) ? $review['name'] : 
                                              (!empty($review['username']) ? $review['username'] : 'Pengunjung');
                                $firstLetter = substr($reviewerName, 0, 1);
                                
                                // Format tanggal dengan validasi
                                $reviewDate = !empty($review['created_at']) && strtotime($review['created_at']) 
                                            ? date('d M Y', strtotime($review['created_at'])) 
                                            : 'Tanggal tidak tersedia';
                                
                                // Validasi rating
                                $reviewRating = isset($review['rating']) ? min(5, max(0, (float)$review['rating'])) : 0;
                                
                                echo '<div class="review-item">';
                                echo '<div class="review-header">';
                                echo '<div class="review-avatar">' . strtoupper($firstLetter) . '</div>';
                                echo '<div>';
                                echo '<div class="review-user">' . htmlspecialchars($reviewerName) . '</div>';
                                echo '<div class="review-date">' . $reviewDate . '</div>';
                                echo '</div>';
                                echo '</div>';
                                
                                // Star ratings dengan validasi
                                echo '<div class="cafe-rating" style="justify-content: flex-start;">';
                                for ($i = 1; $i <= 5; $i++) {
                                    if ($i <= $reviewRating) {
                                        echo '<i class="fas fa-star"></i>';
                                    } elseif ($i - 0.5 <= $reviewRating) {
                                        echo '<i class="fas fa-star-half-alt"></i>';
                                    } else {
                                        echo '<i class="far fa-star"></i>';
                                    }
                                }
                                echo '</div>';
                                
                                echo '<p>' . htmlspecialchars($review['comment'] ?? 'Tidak ada komentar') . '</p>';
                                echo '</div>';
                            }
                        }
                    } catch (PDOException $e) {
                        echo '<div class="alert alert-warning">Gagal memuat ulasan. Silakan coba lagi nanti.</div>';
                        error_log('Error fetching reviews: ' . $e->getMessage());
                    }
                    ?>
                </div>
                
                <!-- Add Review Button -->
                <div class="text-center mt-4">
                    <button class="btn btn-primary px-4" data-bs-toggle="modal" data-bs-target="#reviewModal">
                        <i class="fas fa-pen me-2"></i>Tulis Ulasan
                    </button>
                </div>
            </div>
        </div>
        


        <!-- Right Column -->
        <div class="col-lg-4">
        <!-- Info Card -->
            <div class="content-card">
                <h3><i class="fas fa-clipboard-list me-2"></i>Informasi Kafe</h3>

                <div class="cafe-info">
                    <i class="fas fa-clock"></i>
                    <div class="cafe-info-content">
                        <h4>Jam Operasional</h4>
                        <p><?php 
                            if (!empty($cafe['status']) && !empty($cafe['tutup'])) {
                                  echo htmlspecialchars($cafe['status'] . ' - ' . $cafe['tutup']);
                               } else {
                                   echo 'Tidak tersedia';
                               }
                        ?></p>
                    </div>
                </div>  

                <div class="cafe-info">
                    <i class="fas fa-tag"></i>
                    <div class="cafe-info-content">
                        <h4>Kategori</h4>
                        <p><?= !empty($cafe['kategori']) ? htmlspecialchars($cafe['kategori']) : 'Umum' ?></p>
                    </div>
                </div>  
                
                <div class="cafe-info">
                    <i class="fas fa-wallet"></i>
                        <div class="cafe-info-content">
                            <h4>Kisaran Harga</h4>
                            <p><?php 
                            if (!empty($cafe['harga'])) {
                                // Format harga sesuai dengan range (contoh: Rp 15.000 - Rp 50.000)
                                echo htmlspecialchars($cafe['harga']);
                            } else {
                                   echo 'Tidak tersedia';
                               }
                            ?></p>
                       </div>
                </div>
                
                <div class="cafe-info">
                    <i class="fas fa-globe"></i>
                    <div class="cafe-info-content">
                        <h4>Website</h4>
                        <p><?php 
                            if (!empty($cafe['website'])) {
                                echo htmlspecialchars($cafe['website']);
                            } else {
                                   echo 'Tidak tersedia';
                               }
                            ?></p>
                    </div>
                </div>
                <div class="d-grid gap-2 mt-3">
                    <a href="tel:+123456789" class="btn btn-outline-primary">
                        <i class="fas fa-phone-alt me-2"></i>Nomor Telepon
                    </a>
                </div>
                <div class="d-grid gap-2 mt-3">
                    <button class="btn btn-outline-success" id="shareButton">
                        <i class="fas fa-share-alt me-2"></i>Bagikan
                    </button>
                </div>
            </div>
            
            <!-- Recommended Cafes -->
            <div class="content-card">
                <h3><i class="fas fa-thumbs-up me-2"></i>Rekomendasi Kafe Lainnya</h3>
                
                <?php
                // Fetch recommended cafes dengan error handling
                try {
                    // Mengambil kafe lain dengan rating yang bagus (>= 4) dan bukan kafe yang sedang dilihat
                    $stmt = $pdo->prepare("SELECT id, nama_kafe, rating, alamat, gambar FROM cafe 
                                          WHERE rating >= 4 AND id != :current_id
                                          ORDER BY rating DESC LIMIT 3");
                    $stmt->execute(['current_id' => $cafeId]);
                    $recommendedCafes = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    
                    if (empty($recommendedCafes)) {
                        echo '<p class="text-muted">Belum ada rekomendasi kafe lainnya.</p>';
                    } else {
                        foreach ($recommendedCafes as $recCafe) {
                            // Tentukan path gambar
                            $recImage = !empty($recCafe['gambar']) && file_exists('../uploads/' . $recCafe['gambar']) 
                                      ? '../uploads/' . $recCafe['gambar'] 
                                      : 'https://source.unsplash.com/300x200/?cafe,coffee';
                            
                            echo '<div class="recommended-cafe">';
                            echo '<div class="recommended-badge">Rekomendasi</div>';
                            echo '<img src="' . $recImage . '" alt="' . htmlspecialchars($recCafe['nama_kafe']) . '" class="cafe-thumbnail">';
                            echo '<h4>' . htmlspecialchars($recCafe['nama_kafe']) . '</h4>';
                            
                            // Rating stars
                            echo '<div class="cafe-rating">';
                            $recRating = min(5, max(0, (float)$recCafe['rating']));
                            for ($i = 1; $i <= 5; $i++) {
                                if ($i <= $recRating) {
                                    echo '<i class="fas fa-star"></i>';
                                } elseif ($i - 0.5 <= $recRating) {
                                    echo '<i class="fas fa-star-half-alt"></i>';
                                } else {
                                    echo '<i class="far fa-star"></i>';
                                }
                            }
                            echo '</div>';
                            
                            echo '<p class="text-muted mb-3"><i class="fas fa-map-marker-alt me-2"></i>' . htmlspecialchars(substr($recCafe['alamat'], 0, 50)) . (strlen($recCafe['alamat']) > 50 ? '...' : '') . '</p>';
                            echo '<a href="detail.php?id=' . $recCafe['id'] . '" class="btn btn-primary">Lihat Detail</a>';
                            echo '</div>';
                        }
                    }
                } catch (PDOException $e) {
                    error_log('Database error: ' . $e->getMessage());
                    echo '<p class="text-danger">Terjadi kesalahan saat memuat rekomendasi. Silakan coba lagi nanti.</p>';
                }
                ?>
            </div>
        </div>
    </div>
</div>

<!-- Review Modal -->
<div class="modal fade" id="reviewModal" tabindex="-1" aria-labelledby="reviewModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="reviewModalLabel">Tulis Ulasan untuk <?= htmlspecialchars($cafe['nama_kafe'] ?? 'Kafe Ini') ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="reviewForm" action="add_review2.php" method="post" enctype="multipart/form-data">
                    <input type="hidden" name="cafe_id" value="<?= $cafeId ?>">
                    
                    <div class="mb-3">
                        <label for="rating" class="form-label">Rating</label>
                        <div class="star-rating" id="starRating">
                            <i class="far fa-star" data-value="1"></i>
                            <i class="far fa-star" data-value="2"></i>
                            <i class="far fa-star" data-value="3"></i>
                            <i class="far fa-star" data-value="4"></i>
                            <i class="far fa-star" data-value="5"></i>
                        </div>
                        <input type="hidden" name="rating" id="ratingInput" value="0">
                        <div id="ratingFeedback" class="invalid-feedback" style="display: none;">
                            Silakan pilih rating untuk ulasan Anda
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="review" class="form-label">Ulasan Anda</label>
                        <textarea class="form-control" id="review" name="review" rows="4" required placeholder="Bagikan pengalaman Anda di kafe ini..."></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label for="reviewImages" class="form-label">Unggah Foto (opsional)</label>
                        <input class="form-control" type="file" id="reviewImages" name="images[]" multiple accept="image/*">
                        <div class="form-text">Maksimal 3 foto, masing-masing tidak lebih dari 2MB</div>
                        <div id="imagePreview" class="d-flex flex-wrap mt-2"></div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="button" id="submitReview" class="btn btn-primary">Kirim Ulasan</button>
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
            <p>Temukan kafe terbaik untuk bekerja, belajar, atau sekadar santai.</p>
            
            <div class="footer-links">
                <a href="about.php">Tentang Kami</a>
                <a href="privacy.php">Kebijakan Privasi</a>
                <a href="contact.php">Hubungi Kami</a>
                <a href="faq.php">FAQ</a>
            </div>
            
            <div class="social-links">
                <a href="#"><i class="fab fa-facebook-f"></i></a>
                <a href="#"><i class="fab fa-instagram"></i></a>
                <a href="#"><i class="fab fa-twitter"></i></a>
                <a href="#"><i class="fab fa-linkedin-in"></i></a>
            </div>
            
            <p class="mt-4">&copy; <?= date('Y') ?> Kafe Soc. All Rights Reserved.</p>
        </div>
    </div>
</footer>

<!-- Bootstrap JS dan Popper.js -->
<script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.6/dist/umd/popper.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.min.js"></script>

<!-- Leaflet JS untuk peta -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.7.1/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.7.1/dist/leaflet.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Navbar scroll effect
    window.addEventListener('scroll', function() {
        const navbar = document.querySelector('.navbar');
        if (window.scrollY > 50) {
            navbar.classList.add('scrolled');
        } else {
            navbar.classList.remove('scrolled');
        }
    });
    
    // Initialize map if coordinates available
    <?php if (!empty($cafe['latitude']) && !empty($cafe['longitude'])): ?>
    setTimeout(function() {
        // Hide loading indicator
        document.querySelector('.map-loading').style.display = 'none';
        
        // Initialize the map
        const lat = <?= (float)$cafe['latitude'] ?>;
        const lng = <?= (float)$cafe['longitude'] ?>;
        const map = L.map('cafeMap').setView([lat, lng], 15);
        
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
        }).addTo(map);
        
        // Add marker
        const marker = L.marker([lat, lng]).addTo(map);
        marker.bindPopup("<b><?= htmlspecialchars($cafe['nama_kafe']) ?></b><br><?= htmlspecialchars($cafe['alamat']) ?>").openPopup();
    }, 1000);
    <?php endif; ?>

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
    
    // 1. Menangani rating bintang
    const starIcons = document.querySelectorAll('#starRating i');
    const ratingInput = document.getElementById('ratingInput');
    
    starIcons.forEach(icon => {
        icon.addEventListener('click', function() {
            const value = parseInt(this.getAttribute('data-value'));
            ratingInput.value = value;
            
            // Update tampilan bintang
            starIcons.forEach(star => {
                const starValue = parseInt(star.getAttribute('data-value'));
                if (starValue <= value) {
                    star.className = 'fas fa-star'; // Bintang penuh
                } else {
                    star.className = 'far fa-star'; // Bintang kosong
                }
            });
            
            // Sembunyikan pesan error jika ada
            document.getElementById('ratingFeedback').style.display = 'none';
        });
        
        // Tambahkan hover effect
        icon.addEventListener('mouseover', function() {
            const value = parseInt(this.getAttribute('data-value'));
            
            starIcons.forEach(star => {
                const starValue = parseInt(star.getAttribute('data-value'));
                if (starValue <= value) {
                    star.className = 'fas fa-star';
                }
            });
        });
        
        icon.addEventListener('mouseout', function() {
            const currentRating = parseInt(ratingInput.value);
            
            starIcons.forEach(star => {
                const starValue = parseInt(star.getAttribute('data-value'));
                if (starValue <= currentRating) {
                    star.className = 'fas fa-star';
                } else {
                    star.className = 'far fa-star';
                }
            });
        });
    });
    
    // 2. Tampilkan preview gambar yang diunggah
    const fileInput = document.getElementById('reviewImages');
    const imagePreview = document.getElementById('imagePreview');
    
    fileInput.addEventListener('change', function() {
        imagePreview.innerHTML = '';
        
        if (this.files.length > 3) {
            alert('Maksimal 3 foto yang diperbolehkan');
            this.value = '';
            return;
        }
        
        for (let i = 0; i < this.files.length; i++) {
            const file = this.files[i];
            
            // Validasi ukuran file (max 2MB)
            if (file.size > 2 * 1024 * 1024) {
                alert('Ukuran file terlalu besar. Maksimal 2MB per file.');
                this.value = '';
                imagePreview.innerHTML = '';
                return;
            }
            
            const reader = new FileReader();
            reader.onload = function(e) {
                const img = document.createElement('div');
                img.className = 'preview-image me-2 mb-2';
                img.innerHTML = `<img src="${e.target.result}" height="60" width="60" style="object-fit: cover;">`;
                imagePreview.appendChild(img);
            }
            reader.readAsDataURL(file);
        }
    });
    
    // 3. Submit form review
    document.getElementById('submitReview').addEventListener('click', function() {
        const rating = parseInt(ratingInput.value);
        const review = document.getElementById('review').value.trim();
        
        // Validasi rating
        if (rating === 0) {
            document.getElementById('ratingFeedback').style.display = 'block';
            return;
        }
        
        // Validasi ulasan
        if (review === '') {
            document.getElementById('review').classList.add('is-invalid');
            return;
        } else {
            document.getElementById('review').classList.remove('is-invalid');
        }
        
        // Submit form jika validasi berhasil
        document.getElementById('reviewForm').submit();
    });
});
</script>
</body>
</html>
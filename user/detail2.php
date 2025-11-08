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

// Fetch cafe details dengan prepared statement
try {
    // Menambahkan kolom fasilitas dan servis dari database
    $stmt = $pdo->prepare("SELECT c.*, 
                           CASE WHEN c.wifi = 1 THEN 'Tersedia' ELSE 'Tidak tersedia' END as wifi_status,
                           CASE WHEN c.parkir = 1 THEN 'Tersedia' ELSE 'Tidak tersedia' END as parkir_status,
                           CASE WHEN c.smoking_area = 1 THEN 'Tersedia' ELSE 'Tidak tersedia' END as smoking_status,
                           CASE WHEN c.outdoor = 1 THEN 'Tersedia' ELSE 'Tidak tersedia' END as outdoor_status,
                           CASE 
                               WHEN c.servis = 'Sangat Baik' THEN 'Sangat Baik' 
                               WHEN c.servis = 'Baik' THEN 'Baik'
                               WHEN c.servis = 'Cukup' THEN 'Cukup'
                               WHEN c.servis = 'Kurang' THEN 'Kurang'
                               ELSE 'Tidak ada informasi' 
                           END as servis_status
                           FROM cafe c WHERE c.id = :id");
    $stmt->execute(['id' => $cafeId]);
    $cafe = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$cafe) {
        header('Location: jelajah.php');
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

        /* Fasilitas badges */
        .fasilitas-badges {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 10px;
        }
        
        .fasilitas-badge {
            background: rgba(142, 68, 173, 0.1);
            color: var(--primary-color);
            border-radius: 50px;
            padding: 6px 15px;
            font-size: 0.9rem;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .fasilitas-badge i {
            font-size: 1rem;
        }
        
        .fasilitas-badge.available {
            background: rgba(40, 167, 69, 0.1);
            color: #28a745;
        }
        
        .fasilitas-badge.unavailable {
            background: rgba(220, 53, 69, 0.1);
            color: #dc3545;
            text-decoration: line-through;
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
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.08);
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
        
        .cafe-thumbnail {
            width: 100%;
            height: 120px;
            border-radius: 15px;
            object-fit: cover;
            margin-bottom: 15px;
            box-shadow: 0 5px 10px rgba(0,0,0,0.05);
        }
        
        /* Animasi kedip untuk stiker "recommended" */
        .recommended-badge {
            position: absolute;
            top: 10px;
            right: -30px;
            background: var(--accent-color);
            color: white;
            transform: rotate(45deg);
            padding: 5px 35px;
            font-size: 0.8rem;
            font-weight: 600;
            box-shadow: 0 5px 10px rgba(0,0,0,0.1);
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0% {
                opacity: 1;
            }
            50% {
                opacity: 0.6;
            }
            100% {
                opacity: 1;
            }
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
        
        /* Fasilitas chip container */
        .fasilitas-container {
            margin-top: 20px;
        }
        
        .fasilitas-title {
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 15px;
            color: var(--primary-color);
        }
        
        .facility-chips {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }
        
        .facility-chip {
            background: rgba(142, 68, 173, 0.1);
            color: var(--primary-color);
            padding: 8px 15px;
            border-radius: 50px;
            font-size: 0.9rem;
            font-weight: 500;
            display: flex;
            align-items: center;
            transition: var(--transition);
        }
        
        .facility-chip i {
            margin-right: 8px;
        }
        
        .facility-chip.available {
            background: rgba(40, 167, 69, 0.1);
            color: #28a745;
        }
        
        .facility-chip.unavailable {
            background: rgba(220, 53, 69, 0.1);
            color: #dc3545;
            text-decoration: line-through;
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
            
            .fasilitas-badges {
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
                    <a class="nav-link active" href="jelajah.php">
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
                <div class="fasilitas-container">
                    <div class="fasilitas-title">
                        <i class="fas fa-list-check me-2"></i>Fasilitas yang Tersedia
                    </div>
                    <div class="facility-chips">
                        <div class="facility-chip <?= $cafe['wifi'] == 1 ? 'available' : 'unavailable' ?>">
                            <i class="fas fa-wifi"></i>
                            WiFi
                        </div>
                        <div class="facility-chip <?= $cafe['parkir'] == 1 ? 'available' : 'unavailable' ?>">
                            <i class="fas fa-car"></i>
                            Parkir
                        </div>
                        <div class="facility-chip <?= $cafe['smoking_area'] == 1 ? 'available' : 'unavailable' ?>">
                            <i class="fas fa-smoking"></i>
                            Area Merokok
                        </div>
                        <div class="facility-chip <?= $cafe['outdoor'] == 1 ? 'available' : 'unavailable' ?>">
                            <i class="fas fa-tree"></i>
                            Area Outdoor
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Map Card -->
            <div class="content-card">
                <h3><i class="fas fa-map-marked-alt me-2"></i>Lokasi</h3>
                <p class="text-muted mb-4">Lihat lokasi kafe pada peta di bawah ini untuk memudahkan Anda menemukan tempatnya</p>
                <div class="map-container" id="map" style="height: 400px;"></div>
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
                            echo '<p class="lead">Belum ada ulasan untuk kafe ini. Jadilah yang pertama memberikan ulasan!</p>';
            echo '</div>';
        } else {
            foreach ($reviews as $review) {
                // Format tanggal dan waktu
                $reviewDate = date('d M Y, H:i', strtotime($review['created_at']));
                
                // Get first letter for avatar
                $initial = !empty($review['name']) ? strtoupper(substr($review['name'], 0, 1)) : '?';
                
                echo '<div class="review-item">';
                echo '<div class="review-header">';
                echo '<div class="review-avatar">' . $initial . '</div>';
                echo '<div>';
                echo '<div class="review-user">' . htmlspecialchars($review['name'] ?? 'Pengguna Anonim') . '</div>';
                echo '<div class="review-date">' . $reviewDate . '</div>';
                echo '</div>';
                echo '</div>'; // End review-header
                
                // Review rating with stars
                echo '<div class="review-rating mb-2">';
                for ($i = 1; $i <= 5; $i++) {
                    if ($i <= $review['rating']) {
                        echo '<i class="fas fa-star text-warning"></i>';
                    } else {
                        echo '<i class="far fa-star text-muted"></i>';
                    }
                }
                echo ' <span class="ms-1">(' . $review['rating'] . '/5)</span>';
                echo '</div>';
                
                // Review content
                echo '<div class="review-content">' . htmlspecialchars($review['comment']) . '</div>';
                echo '</div>'; // End review-item
            }
        }
    } catch (PDOException $e) {
        error_log('Database error: ' . $e->getMessage());
        echo '<p class="text-danger">Terjadi kesalahan saat memuat ulasan. Silakan coba lagi nanti.</p>';
    }
    ?>
                </div>
                
                <!-- Review Form -->
                <div class="review-form mt-5">
                    <h4 class="mb-3"><i class="fas fa-edit me-2"></i>Tulis Ulasan Anda</h4>
                    <form action="submit_review.php" method="post" class="needs-validation" novalidate>
                        <input type="hidden" name="cafe_id" value="<?= $cafeId ?>">
                        <input type="hidden" name="user_id" value="<?= $_SESSION['user_id'] ?>">
                        
                        <div class="mb-3">
                            <label for="rating" class="form-label">Rating</label>
                            <div class="star-rating">
                                <div class="rating-select">
                                    <?php for ($i = 5; $i >= 1; $i--): ?>
                                    <div class="form-check form-check-inline">
                                        <input class="form-check-input" type="radio" name="rating" id="rating<?= $i ?>" value="<?= $i ?>" required>
                                        <label class="form-check-label" for="rating<?= $i ?>">
                                            <?php for ($j = 1; $j <= 5; $j++): ?>
                                                <?php if ($j <= $i): ?>
                                                    <i class="fas fa-star text-warning"></i>
                                                <?php else: ?>
                                                    <i class="far fa-star text-muted"></i>
                                                <?php endif; ?>
                                            <?php endfor; ?>
                                        </label>
                                    </div>
                                    <?php endfor; ?>
                                </div>
                                <div class="invalid-feedback">
                                    Harap pilih rating untuk kafe ini.
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="comment" class="form-label">Komentar</label>
                            <textarea class="form-control" id="comment" name="comment" rows="4" required 
                                      placeholder="Bagikan pengalaman Anda mengunjungi kafe ini..."></textarea>
                            <div class="invalid-feedback">
                                Harap masukkan komentar Anda.
                            </div>
                        </div>
                        
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-paper-plane me-2"></i>Kirim Ulasan
                        </button>
                    </form>
                </div>
            </div>
        </div>
        
        <!-- Right Column -->
        <div class="col-lg-4">
            <!-- Info Card -->
            <div class="content-card">
                <h3><i class="fas fa-clipboard-list me-2"></i>Informasi Kafe</h3>
                
                <div class="cafe-info">
                    <i class="fas fa-phone"></i>
                    <div class="cafe-info-content">
                        <h4>Nomor Telepon</h4>
                        <p><?= !empty($cafe['telepon']) ? htmlspecialchars($cafe['telepon']) : 'Tidak tersedia' ?></p>
                    </div>
                </div>
                
                <div class="cafe-info">
                    <i class="fas fa-clock"></i>
                    <div class="cafe-info-content">
                        <h4>Jam Operasional</h4>
                        <p><?= !empty($cafe['jam_operasional']) ? htmlspecialchars($cafe['jam_operasional']) : 'Tidak tersedia' ?></p>
                    </div>
                </div>
                
                <div class="cafe-info">
                    <i class="fas fa-tag"></i>
                    <div class="cafe-info-content">
                        <h4>Kisaran Harga</h4>
                        <p><?= !empty($cafe['kisaran_harga']) ? htmlspecialchars($cafe['kisaran_harga']) : 'Tidak tersedia' ?></p>
                    </div>
                </div>
                
                <div class="cafe-info">
                    <i class="fas fa-concierge-bell"></i>
                    <div class="cafe-info-content">
                        <h4>Kualitas Pelayanan</h4>
                        <p><?= !empty($cafe['servis_status']) ? htmlspecialchars($cafe['servis_status']) : 'Tidak tersedia' ?></p>
                    </div>
                </div>
                
                <?php if (!empty($cafe['website'])): ?>
                <div class="cafe-info">
                    <i class="fas fa-globe"></i>
                    <div class="cafe-info-content">
                        <h4>Website</h4>
                        <p><a href="<?= htmlspecialchars($cafe['website']) ?>" target="_blank" class="text-primary"><?= htmlspecialchars($cafe['website']) ?></a></p>
                    </div>
                </div>
                <?php endif; ?>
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
                            echo '<a href="detail_kafe.php?id=' . $recCafe['id'] . '" class="btn btn-primary">Lihat Detail</a>';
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

<!-- Footer -->
<footer>
    <div class="container">
        <div class="footer-content">
            <div class="footer-logo">
                <i class="fas fa-coffee"></i>
                Kafe Soc.
            </div>
            <p>Platform pencarian kafe terbaik untuk kebutuhan sosial dan bekerja Anda</p>
            
            <div class="footer-links">
                <a href="user_dashboard.php">Beranda</a>
                <a href="jelajah.php">Jelajahi</a>
                <a href="about.php">Tentang Kami</a>
                <a href="contact.php">Kontak</a>
            </div>
            
            <div class="social-links">
                <a href="#"><i class="fab fa-facebook-f"></i></a>
                <a href="#"><i class="fab fa-twitter"></i></a>
                <a href="#"><i class="fab fa-instagram"></i></a>
                <a href="#"><i class="fab fa-linkedin-in"></i></a>
            </div>
            
            <p class="mb-0">&copy; <?= date('Y') ?> Kafe Soc. All rights reserved.</p>
        </div>
    </div>
</footer>

<!-- Load Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<!-- Load Maps API -->
<script src="https://maps.googleapis.com/maps/api/js?key=YOUR_API_KEY&callback=initMap" defer></script>

<script>
    // Initialize navbar scroll effect
    window.addEventListener('scroll', function () {
        const navbar = document.querySelector('.navbar');
        if (window.scrollY > 50) {
            navbar.classList.add('scrolled');
        } else {
            navbar.classList.remove('scrolled');
        }
    });
    
    // Initialize map
    function initMap() {
        // Default location if geocoding fails
        let cafeLocation = { lat: -6.2088, lng: 106.8456 };
        let cafeAddress = <?= json_encode($cafe['alamat'] ?? 'Jakarta, Indonesia') ?>;
        
        const map = new google.maps.Map(document.getElementById("map"), {
            zoom: 15,
            center: cafeLocation,
        });
        
        // Try to geocode the address
        const geocoder = new google.maps.Geocoder();
        geocoder.geocode({ address: cafeAddress }, (results, status) => {
            if (status === "OK" && results[0]) {
                cafeLocation = results[0].geometry.location;
                map.setCenter(cafeLocation);
                
                // Add marker at the cafe location
                const marker = new google.maps.Marker({
                    map: map,
                    position: cafeLocation,
                    title: <?= json_encode($cafe['nama_kafe'] ?? 'Kafe') ?>,
                    animation: google.maps.Animation.DROP
                });
                
                // Add info window
                const infoWindow = new google.maps.InfoWindow({
                    content: `<div style="font-weight:500;">${<?= json_encode(htmlspecialchars($cafe['nama_kafe'] ?? 'Kafe')) ?>}</div>
                             <div style="font-size:0.9rem;">${cafeAddress}</div>`
                });
                
                // Show info window when marker is clicked
                marker.addListener("click", () => {
                    infoWindow.open(map, marker);
                });
                
                // Open info window by default
                infoWindow.open(map, marker);
            }
        });
    }
    
    // Form validation
    (function () {
        'use strict'
        
        // Fetch all forms we want to apply custom validation styles to
        const forms = document.querySelectorAll('.needs-validation')
        
        // Loop over forms and prevent submission if invalid
        Array.from(forms).forEach(form => {
            form.addEventListener('submit', event => {
                if (!form.checkValidity()) {
                    event.preventDefault()
                    event.stopPropagation()
                }
                
                form.classList.add('was-validated')
            }, false)
        })
    })()
    
    // Star rating hover effect
    document.querySelectorAll('.rating-select .form-check-label').forEach(label => {
        label.addEventListener('mouseenter', function() {
            const stars = this.querySelectorAll('i');
            stars.forEach(star => star.classList.add('text-warning'));
            
            // Also add stars to previous ratings
            let prev = this.parentElement.previousElementSibling;
            while(prev) {
                const prevStars = prev.querySelectorAll('.form-check-label i');
                prevStars.forEach(star => star.classList.add('text-warning'));
                prev = prev.previousElementSibling;
            }
            
            // Remove stars from next ratings
            let next = this.parentElement.nextElementSibling;
            while(next) {
                const nextStars = next.querySelectorAll('.form-check-label i');
                nextStars.forEach(star => {
                    star.classList.remove('text-warning');
                    star.classList.add('text-muted');
                });
                next = next.nextElementSibling;
            }
        });
    });
    
    // Reset stars on mouseleave
    document.querySelector('.rating-select').addEventListener('mouseleave', function() {
        // Find checked input
        const checked = this.querySelector('input:checked');
        
        if (checked) {
            const checkedValue = parseInt(checked.value);
            
            // Reset all stars
            this.querySelectorAll('.form-check-label i').forEach(star => {
                star.classList.remove('text-warning');
                star.classList.add('text-muted');
            });
            
            // Set stars based on checked value
            for (let i = 5; i >= 1; i--) {
                const label = document.querySelector(`label[for="rating${i}"]`);
                const stars = label.querySelectorAll('i');
                
                if (i <= checkedValue) {
                    stars.forEach(star => {
                        star.classList.add('text-warning');
                        star.classList.remove('text-muted');
                    });
                }
            }
        } else {
            // If nothing checked, remove all stars
            this.querySelectorAll('.form-check-label i').forEach(star => {
                star.classList.remove('text-warning');
                star.classList.add('text-muted');
            });
        }
    });
    
    // Set stars when input is checked
    document.querySelectorAll('.rating-select input').forEach(input => {
        input.addEventListener('change', function() {
            const checkedValue = parseInt(this.value);
            
            // Reset all stars
            document.querySelectorAll('.rating-select .form-check-label i').forEach(star => {
                star.classList.remove('text-warning');
                star.classList.add('text-muted');
            });
            
            // Set stars based on checked value
            for (let i = 5; i >= 1; i--) {
                const label = document.querySelector(`label[for="rating${i}"]`);
                const stars = label.querySelectorAll('i');
                
                if (i <= checkedValue) {
                    stars.forEach(star => {
                        star.classList.add('text-warning');
                        star.classList.remove('text-muted');
                    });
                }
            }
        });
    });
</script>
</body>
</html>
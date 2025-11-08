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

        /* Footer styling yang lebih menarik */
    .custom-footer {
        position: relative;
        background: var(--dark-color);
        color: white;
        padding: 0;
        margin-top: 60px;
        width: 100%;
        overflow: hidden;
        border-top: none; /* Hilangkan border atas */
    }
    
    /* Hapus garis yang mungkin muncul dari container sebelumnya */
    .custom-footer.no-line::before {
        content: "";
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 10px;
        background-color: var(--dark-color);
        z-index: 1;
    }
    
    /* Efek wave di bagian atas footer */
    .footer-wave {
        position: relative;
        width: 100%;
        height: 100px;
        margin-bottom: -5px;
        margin-top: -10px; /* Geser ke atas sedikit untuk menutupi garis */
    }
    
    .footer-wave svg {
        position: absolute;
        width: 100%;
        height: 100px;
    }
    
    /* Konten utama footer */
    .footer-content {
        padding: 50px 0 30px;
    }
    
    /* Styling untuk judul kolom */
    .footer-title {
        position: relative;
        font-weight: 700;
        font-size: 1.25rem;
        margin-bottom: 25px;
        padding-bottom: 10px;
    }
    
    .footer-title::after {
        content: '';
        position: absolute;
        left: 0;
        bottom: 0;
        height: 3px;
        width: 50px;
        background: var(--accent-color);
    }
    
    /* Branding */
    .footer-brand h4 {
        font-size: 1.5rem;
        font-weight: 700;
        display: flex;
        align-items: center;
    }
    
    .brand-icon {
        font-size: 1.8rem;
        color: var(--accent-color);
        margin-right: 10px;
        filter: drop-shadow(0 0 3px rgba(255, 159, 28, 0.3));
    }
    
    /* Sosial media icons */
    .social-container {
        display: flex;
        gap: 12px;
    }
    
    .social-circle {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 40px;
        height: 40px;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.1);
        color: white;
        text-decoration: none;
        transition: all 0.3s ease;
    }
    
    .social-circle:hover {
        background: var(--accent-color);
        transform: translateY(-5px);
        color: white;
        box-shadow: 0 5px 15px rgba(255, 159, 28, 0.4);
    }
    
    /* Links */
    .footer-links {
        list-style: none;
        padding: 0;
        margin: 0;
    }
    
    .footer-links li {
        margin-bottom: 12px;
    }
    
    .footer-links a {
        color: #e0e0e0;
        text-decoration: none;
        transition: all 0.3s ease;
        display: inline-block;
    }
    
    .footer-links a i {
        font-size: 0.75rem;
        margin-right: 6px;
        color: var(--accent-color);
        transition: all 0.3s ease;
    }
    
    .footer-links a:hover {
        color: white;
        transform: translateX(5px);
    }
    
    .footer-links a:hover i {
        transform: translateX(3px);
    }
    
    /* Kontak item */
    .contact-item {
        display: flex;
        align-items: flex-start;
        margin-bottom: 15px;
    }
    
    .contact-item i {
        margin-right: 15px;
        font-size: 1.1rem;
        color: var(--accent-color);
        margin-top: 3px;
    }
    
    .contact-item p {
        margin: 0;
        color: #e0e0e0;
    }
    
    /* Newsletter */
    .footer-newsletter {
        margin-top: 20px;
    }
    
    .footer-newsletter h6 {
        font-weight: 600;
        margin-bottom: 15px;
    }
    
    .newsletter-form {
        position: relative;
        display: flex;
    }
    
    .newsletter-form input {
        width: 100%;
        padding: 12px 50px 12px 15px;
        border-radius: 50px;
        border: none;
        background: rgba(255, 255, 255, 0.1);
        color: white;
        outline: none;
        transition: all 0.3s ease;
    }
    
    .newsletter-form input:focus {
        background: rgba(255, 255, 255, 0.15);
        box-shadow: 0 0 0 3px rgba(255, 159, 28, 0.3);
    }
    
    .newsletter-form input::placeholder {
        color: rgba(255, 255, 255, 0.5);
    }
    
    .newsletter-form button {
        position: absolute;
        right: 5px;
        top: 5px;
        bottom: 5px;
        width: 40px;
        border-radius: 50%;
        background: var(--accent-color);
        border: none;
        color: white;
        font-size: 1rem;
        cursor: pointer;
        transition: all 0.3s ease;
    }
    
    .newsletter-form button:hover {
        background: #ff8c00;
        transform: translateX(3px);
    }
    
    /* Footer bottom */
    .footer-bottom {
        background: rgba(0, 0, 0, 0.2);
        padding: 20px 0;
        margin-top: 20px;
    }
    
    .footer-bottom p {
        margin: 0;
        color: #cccccc;
    }
    
    .footer-bottom .fa-heart {
        color: #ff6b6b;
        animation: heartbeat 1.5s infinite;
    }
    
    @keyframes heartbeat {
        0%, 100% { transform: scale(1); }
        50% { transform: scale(1.2); }
    }
    
    /* Responsif */
    @media (max-width: 992px) {
        .footer-column {
            margin-bottom: 30px;
        }
    }
    
    @media (max-width: 768px) {
        .footer-content {
            padding: 30px 0 10px;
        }
        
        .footer-wave {
            height: 60px;
        }
        
        .footer-wave svg {
            height: 60px;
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
                    <a href="add_review.php?cafe_id=<?= $cafeId ?>" class="btn btn-primary">
                        <i class="fas fa-edit me-2"></i>Tambahkan Ulasan Anda
                    </a>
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

    <!-- Footer yang lebih menarik dengan efek gradient dan animasi hover -->
    <footer class="custom-footer no-line">
        
        <div class="container footer-content">
            <div class="row">
                <div class="col-lg-4 col-md-6 footer-column">
                    <div class="footer-brand">
                        <h4><i class="fas fa-coffee brand-icon"></i> Kafe Soc.</h4>
                        <p class="mt-3">Nikmati pengalaman ngopi yang tak terlupakan di Kota Solo.</p>
                        <div class="social-container mt-4">
                            <a href="#" class="social-circle"><i class="fab fa-facebook-f"></i></a>
                            <a href="#" class="social-circle"><i class="fab fa-twitter"></i></a>
                            <a href="#" class="social-circle"><i class="fab fa-instagram"></i></a>
                            <a href="#" class="social-circle"><i class="fab fa-youtube"></i></a>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-2 col-md-6 footer-column">
                    <h5 class="footer-title">Halaman</h5>
                    <ul class="footer-links">
                        <li><a href="#"><i class="fas fa-chevron-right"></i> Beranda</a></li>
                        <li><a href="#"><i class="fas fa-chevron-right"></i> Jelajah Kafe</a></li>
                        <li><a href="#"><i class="fas fa-chevron-right"></i> Top Rated</a></li>
                        <li><a href="#"><i class="fas fa-chevron-right"></i> Review Terbaru</a></li>
                    </ul>
                </div>
                
                <div class="col-lg-2 col-md-6 footer-column">
                    <h5 class="footer-title">Tautan</h5>
                    <ul class="footer-links">
                        <li><a href="#"><i class="fas fa-chevron-right"></i> Tentang Kami</a></li>
                        <li><a href="#"><i class="fas fa-chevron-right"></i> Kontak</a></li>
                        <li><a href="#"><i class="fas fa-chevron-right"></i> FAQ</a></li>
                    </ul>
                </div>
                
                <div class="col-lg-4 col-md-6 footer-column">
                    <h5 class="footer-title">Hubungi Kami</h5>
                    <div class="contact-item">
                        <i class="fas fa-envelope"></i>
                        <p>info@kafesoc.com</p>
                    </div>
                    <div class="contact-item">
                        <i class="fas fa-phone"></i>
                        <p>+62 271 123 4567</p>
                    </div>
                    <div class="footer-newsletter">
                        <h6>Dapatkan Update Terbaru</h6>
                        <div class="newsletter-form">
                            <input type="email" placeholder="Alamat Email">
                            <button type="submit"><i class="fas fa-paper-plane"></i></button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="footer-bottom">
            <div class="container">
                <div class="row align-items-center">
                    <div class="col-md-6">
                        <p class="mb-md-0 text-center text-md-start">
                        &copy; 2025 <span class="fw-bold">Kafe Soc.</span> All rights reserved.
                        </p>
                    </div>
                    <div class="col-md-6 text-md-end">
                        <ul class="list-inline mb-0 text-center text-md-end">
                        <li class="list-inline-item">
                            <a href="#" class="text-white text-decoration-none small">Syarat & Ketentuan</a>
                        </li>
                        <li class="list-inline-item mx-3">•</li>
                        <li class="list-inline-item">
                            <a href="#" class="text-white text-decoration-none small">Kebijakan Privasi</a>
                        </li>
                        <li class="list-inline-item mx-3">•</li>
                        <li class="list-inline-item">
                            <a href="#" class="text-white text-decoration-none small">Cookies</a>
                        </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </footer>

<!-- Load Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<!-- Leaflet CSS and JS -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>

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

    // Script untuk animasi halus saat scrolling ke footer
    document.addEventListener('DOMContentLoaded', function() {
        const footerLinks = document.querySelectorAll('.footer-links a');
        
        footerLinks.forEach(link => {
            link.addEventListener('mouseenter', function() {
                this.querySelector('i').style.color = '#ff9f1c';
            });
            
            link.addEventListener('mouseleave', function() {
                this.querySelector('i').style.color = '#ff9f1c';
            });
        });
        
        // Initialize map
        // Ambil koordinat kafe dari database, jika tidak ada, gunakan default
        <?php
        // Default coordinates jika latitude dan longitude tidak tersedia
        $lat = isset($cafe['latitude']) && is_numeric($cafe['latitude']) ? $cafe['latitude'] : -7.5594;
        $lng = isset($cafe['longitude']) && is_numeric($cafe['longitude']) ? $cafe['longitude'] : 110.8261;
        
        // Validasi koordinat
        $lat = max(-90, min(90, $lat));  // Latitude harus antara -90 dan 90
        $lng = max(-180, min(180, $lng)); // Longitude harus antara -180 dan 180
        ?>
        
        const latitude = <?php echo $lat; ?>;
        const longitude = <?php echo $lng; ?>;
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
            
            // Info window content
            const popupContent = 
                '<div style="width: 250px; padding: 10px;">' +
                '<h5 style="margin-top: 0; color: #8E44AD;"><?php echo addslashes(htmlspecialchars($cafe['nama_kafe'] ?? 'Kafe')); ?></h5>' +
                '<p style="margin-bottom: 5px;"><i class="fas fa-map-marker-alt" style="color: #8E44AD;"></i> <?php echo addslashes(htmlspecialchars($cafe['alamat'] ?? 'Alamat tidak tersedia')); ?></p>' +
                <?php if (!empty($cafe['jam_buka']) && !empty($cafe['jam_tutup'])): ?>
                '<p style="margin-bottom: 5px;"><i class="fas fa-clock" style="color: #8E44AD;"></i> <?php echo addslashes(htmlspecialchars($cafe['jam_buka'])) . ' - ' . addslashes(htmlspecialchars($cafe['jam_tutup'])); ?></p>' +
                <?php endif; ?>
                '</div>';
                
            marker.bindPopup(popupContent).openPopup();
        }
    });
</script>
</body>
</html>
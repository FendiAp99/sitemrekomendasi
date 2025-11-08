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

// Get sorting parameter
$sortBy = isset($_GET['sort']) ? $_GET['sort'] : '';

// Prepare base query
$query = "SELECT id, nama_kafe, rating, ulasan, alamat, kategori, harga, status, tutup, deskripsi, gambar, wifi, parkir, smoking_area, outdoor, servis FROM cafe";

// Add WHERE clause for top-rated cafes (rating >= 4.0)
$query .= " WHERE rating >= 4.0";

// Add ORDER BY based on sort selection
switch ($sortBy) {
    case 'rating_high':
        $query .= " ORDER BY rating DESC";
        break;
    case 'rating_low':
        $query .= " ORDER BY rating ASC";
        break;
    case 'reviews_high':
        $query .= " ORDER BY ulasan DESC";
        break;
    case 'reviews_low':
        $query .= " ORDER BY ulasan ASC";
        break;
    default:
        // Default sorting: Recommendation (rating DESC, ulasan DESC)
        $query .= " ORDER BY rating DESC, ulasan DESC";
        break;
}

// Execute query
$stmt = $pdo->prepare($query);
$stmt->execute();
$cafes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Count total cafes displayed
$totalCafes = count($cafes);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kafe Top Rated - Kafe Soc.</title>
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
            width: 100%;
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

        /* Hero section for top-rated page */
        .hero-section-top-rated {
            background-image: linear-gradient(rgba(0, 0, 0, 0.6), rgba(0, 0, 0, 0.6)), url('https://source.unsplash.com/1600x900/?coffee,premium');
            background-size: cover;
            background-position: center;
            color: white;
            text-align: center;
            padding: 120px 0 80px;
            margin-bottom: 30px;
            position: relative;
            overflow: hidden;
        }
        
        .hero-section-top-rated::before {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            height: 100px;
            background: linear-gradient(to top, rgba(240, 242, 245, 1), transparent);
        }
        
        .hero-section-top-rated h1 {
            font-size: 3.2rem;
            font-weight: 700;
            margin-bottom: 15px;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.5);
        }
        
        .hero-section-top-rated p {
            font-size: 1.2rem;
            margin-bottom: 30px;
            max-width: 700px;
            margin-left: auto;
            margin-right: auto;
            text-shadow: 1px 1px 3px rgba(0, 0, 0, 0.5);
        }
        
        .hero-badge {
            display: inline-block;
            background: rgba(255, 159, 28, 0.9);
            color: white;
            padding: 8px 20px;
            border-radius: 50px;
            font-weight: 600;
            margin-bottom: 20px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
            animation: pulse 2s infinite;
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

        /* Sort controls */
        .sort-controls {
            background-color: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 30px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
        }
        
        .results-info {
            font-weight: 500;
            color: #555;
        }
        
        .results-info span {
            color: var(--primary-color);
            font-weight: 700;
        }
        
        .sort-form-group {
            display: flex;
            align-items: center;
            background-color: #f8f9fa;
            border-radius: 12px;
            padding: 12px 20px;
            box-shadow: inset 0 2px 5px rgba(0, 0, 0, 0.05);
        }
        
        .sort-form-group label {
            font-weight: 600;
            margin-right: 15px;
            color: #555;
            white-space: nowrap;
        }
        
        .form-select {
            border: none;
            background-color: transparent;
            padding: 8px 15px;
            font-weight: 500;
            color: var(--primary-color);
            width: auto;
            cursor: pointer;
            outline: none;
            box-shadow: none;
        }
        
        .form-select:focus {
            box-shadow: none;
            border-color: transparent;
        }
        
        /* Top rated badge for cafe items */
        /*
        .top-rated-badge {
            position: absolute;
            top: 15px;
            left: 15px;
            background: linear-gradient(135deg, #FFD700, #FFA500);
            color: white;
            padding: 8px 15px;
            border-radius: 50px;
            font-size: 0.85rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 5px;
            z-index: 3;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.15);
        }
        
        .top-rated-badge i {
            color: white;
            font-size: 0.9rem;
        }
        */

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
            flex-direction: column;
            position: relative;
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

        .cafe-details {
            padding: 25px;
            flex-grow: 1;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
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
            margin-top: auto;
            width: 100%;
        }

        .btn-detail:hover {
            background-color: var(--secondary-color);
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(106, 27, 154, 0.3);
        }

        /* Enhanced stars for top rated */
        .star-ratings {
            display: inline-flex;
            align-items: center;
            gap: 2px;
        }
        
        .star-ratings i {
            color: #FFD700;
            font-size: 1rem;
        }
        
        /* Empty state */
        .no-results {
            text-align: center;
            padding: 50px 20px;
            background-color: white;
            border-radius: 20px;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
            grid-column: 1 / -1;
        }
        
        .no-results i {
            font-size: 5rem;
            color: #d1d1d1;
            margin-bottom: 20px;
        }
        
        .no-results h4 {
            font-size: 1.5rem;
            margin-bottom: 15px;
            color: #555;
        }
        
        .no-results p {
            color: #777;
            margin-bottom: 20px;
        }
        
        .btn-apply {
            background-color: var(--primary-color);
            color: white;
            border: none;
            border-radius: 12px;
            padding: .6rem 1.5rem;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            font-weight: 600;
        }


        /* Responsif */
        @media (max-width: 992px) {
            .hero-section-top-rated h1 {
                font-size: 2.8rem;
            }
            
            .sort-controls {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }
            
            .sort-form-group {
                width: 100%;
            }
        }
        
        @media (max-width: 768px) {
            .hero-section-top-rated h1 {
                font-size: 2.4rem;
            }
            
            .hero-section-top-rated p {
                font-size: 1.1rem;
            }
            
            .cafe-gallery {
                grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            }
        }
        
        @media (max-width: 576px) {
            .hero-section-top-rated {
                padding: 100px 0 60px;
            }
            
            .hero-section-top-rated h1 {
                font-size: 2rem;
            }
            
            .cafe-gallery {
                grid-template-columns: 1fr;
            }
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
                        <a class="nav-link active" href="top_rated.php">
                            <i class="fas fa-star"></i>Top Rated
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

    <div class="hero-section-top-rated">
        <div class="container">
            <!--<div class="hero-badge">
                <i class="fas fa-award me-2"></i>Kualitas Terbaik
            </div>
            -->
            <h1>Kafe Top Rated di Kota Solo</h1>
        </div>
    </div>

    <div class="container">
        <div class="sort-controls">
            <div class="results-info">
                Menampilkan <span><?= $totalCafes ?></span> kafe dengan rating tinggi
            </div>
            <div class="sort-form-group">
                <label class="me-2">Urutkan:</label>
                <form id="sortForm" action="" method="GET">
                    <?php
                    // Preserve all existing GET parameters except sort
                    foreach ($_GET as $key => $value) {
                        if ($key !== 'sort' && !empty($value)) {
                            echo '<input type="hidden" name="' . htmlspecialchars($key) . '" value="' . htmlspecialchars($value) . '">';
                        }
                    }
                    ?>
                    <select class="form-select" name="sort" onchange="this.form.submit()">
                        <option value="" <?= empty($sortBy) ? 'selected' : '' ?>>Rekomendasi</option>
                        <option value="rating_high" <?= ($sortBy === 'rating_high') ? 'selected' : '' ?>>Rating Tertinggi</option>
                        <option value="rating_low" <?= ($sortBy === 'rating_low') ? 'selected' : '' ?>>Rating Terendah</option>
                        <option value="reviews_high" <?= ($sortBy === 'reviews_high') ? 'selected' : '' ?>>Ulasan Terbanyak</option>
                        <option value="reviews_low" <?= ($sortBy === 'reviews_low') ? 'selected' : '' ?>>Ulasan Tersedikit</option>
                    </select>
                </form>
            </div>
        </div>

        <div class="cafe-gallery">
            <?php if (empty($cafes)): ?>
                <div class="no-results">
                    <i class="fas fa-coffee"></i>
                    <h4>Belum ada kafe top rated yang tersedia</h4>
                    <p>Kafe dengan rating tinggi akan ditampilkan di sini</p>
                    <a href="top_rated.php" class="btn-apply mt-3">
                        <i class="fas fa-sync-alt me-2"></i>Muat Ulang
                    </a>
                </div>
            <?php else: ?>
                <?php foreach($cafes as $cafe): ?>
                    <div class="cafe-item">
                        <?php
                        // Mengambil nama gambar dari database
                        $gambar = $cafe['gambar'] ?? '';
                        $imagePath = '../uploads/' . $gambar; // Sesuaikan path

                        // Memeriksa apakah gambar ada
                        $hasImage = !empty($gambar) && file_exists($imagePath);
                        ?>

                        <div class="cafe-image <?php echo !$hasImage ? 'no-image' : ''; ?>" 
                            style="<?php echo $hasImage ? 'background-image: url(\'' . htmlspecialchars($imagePath) . '\');' : ''; ?>">
                            <?php if (!$hasImage): ?>
                                <i class="fas fa-camera"></i>
                            <?php endif; ?>
                            
                            <!--
                            <div class="top-rated-badge">
                                <i class="fas fa-star"></i> Top Rated
                            </div>
                            -->
                            
                            <div class="cafe-status-badge <?php echo $cafe['status'] == 'Buka' ? 'status-buka' : 'status-tutup'; ?>">
                                <?php echo htmlspecialchars($cafe['status'] ?? 'Unknown'); ?>
                            </div>
                        </div>
                        <div class="cafe-details">
                            <h5 class="cafe-title"><?php echo htmlspecialchars($cafe['nama_kafe']); ?></h5>
                            
                            <div class="cafe-info">
                                <i class="fas fa-map-marker-alt"></i>
                                <span><?php echo htmlspecialchars($cafe['alamat'] ?? 'Tidak ada alamat'); ?></span>
                            </div>
                            
                            <div class="metrics">
                                <div class="metric-item">
                                <div class="metric-item">
                                    <div class="metric-value">
                                        <i class="fas fa-star" style="color: #FFD700;"></i> <?= number_format($cafe['rating'] ?? 0, 1) ?>
                                    </div>
                                    <div class="metric-label">Rating</div>
                                </div>
                                </div>
                                <div class="metric-item">
                                    <div class="metric-value">
                                        <i class="fas fa-comment" style="color: #4CAF50;"></i> <?= number_format($cafe['ulasan'] ?? 0) ?>
                                    </div>
                                    <div class="metric-label">Ulasan</div>
                                </div>
                                <div class="metric-item">
                                    <div class="metric-value price-range">
                                        <?= htmlspecialchars($cafe['harga'] ?? 'N/A') ?>
                                    </div>
                                    <div class="metric-label">Harga</div>
                                </div>
                            </div>
                            
                            <!-- Kategori cafe -->
                            <div class="badge-custom">
                                <i class="fas fa-tag me-1"></i>
                                <?= htmlspecialchars($cafe['kategori'] ?? 'Tidak ada kategori'); ?>
                            </div>
                            
                            <div class="amenities">
                                <?php if (!empty($cafe['wifi'])): ?>
                                <div class="amenity-badge">
                                    <i class="fas fa-wifi"></i> WiFi
                                </div>
                                <?php endif; ?>
                                
                                <?php if (!empty($cafe['parkir'])): ?>
                                <div class="amenity-badge">
                                    <i class="fas fa-parking"></i> Parkir
                                </div>
                                <?php endif; ?>
                                
                                <?php if (!empty($cafe['smoking_area'])): ?>
                                <div class="amenity-badge">
                                    <i class="fas fa-smoking"></i> Smoking
                                </div>
                                <?php endif; ?>
                                
                                <?php if (!empty($cafe['outdoor'])): ?>
                                <div class="amenity-badge">
                                    <i class="fas fa-tree"></i> Outdoor
                                </div>
                                <?php endif; ?>
                                
                                <!--
                                <?php if (!empty($cafe['servis'])): ?>
                                <div class="amenity-badge">
                                    <i class="fas fa-concierge-bell"></i> Servis
                                </div>
                                -->
                                <?php endif; ?>
                            </div>

                            <div class="mt-4">
                                <a href="detail.php?id=<?= $cafe['id'] ?>" class="btn-detail">
                                    <i class="fas fa-info-circle me-2"></i>Lihat Detail
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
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
    });
    </script>
</body>
</html>
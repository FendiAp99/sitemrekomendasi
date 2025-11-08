<?php
session_start();
require_once '../db.php';

// Cek apakah sesi pengguna ada
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'user') {
    header('Location: login.php'); // Redirect ke halaman login jika belum login
    exit;
}

// Ambil informasi pengguna berdasarkan sesi
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = :id");
$stmt->execute(['id' => $_SESSION['user_id']]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

/**
 * Fungsi untuk menghitung cosine similarity antara dua vektor
 * @param array $vectorA - Vektor pertama [rating, ulasan]
 * @param array $vectorB - Vektor kedua [rating, ulasan]
 * @return float - Nilai cosine similarity
 */
function cosineSimilarity($vectorA, $vectorB) {
    // Menghitung dot product
    $dotProduct = ($vectorA[0] * $vectorB[0]) + ($vectorA[1] * $vectorB[1]);
    
    // Menghitung magnitude
    $magnitudeA = sqrt(pow($vectorA[0], 2) + pow($vectorA[1], 2));
    $magnitudeB = sqrt(pow($vectorB[0], 2) + pow($vectorB[1], 2));
    
    // Menghitung cosine similarity
    if ($magnitudeA == 0 || $magnitudeB == 0) {
        return 0; // Hindari pembagian dengan nol
    }
    
    return $dotProduct / ($magnitudeA * $magnitudeB);
}

/**
 * Fungsi untuk mendapatkan daftar kafe dengan perhitungan similarity
 * @param PDO $pdo - Koneksi database
 * @param string $searchQuery - Query pencarian (opsional)
 * @param string $sortBy - Parameter pengurutan (opsional)
 * @param int $selectedCafeId - ID kafe yang dipilih untuk perbandingan (opsional)
 * @return array - Daftar kafe dengan skor similarity
 */
function getAllCafes($pdo, $searchQuery = '', $sortBy = '', $selectedCafeId = null) {
    // Base query untuk mendapatkan semua kafe dengan perhitungan skor
    $baseQuery = "
        SELECT *, 
        (rating * 0.7 + (ulasan / 1000) * 0.3) AS weighted_score
        FROM cafe
        WHERE 1=1
    ";

    $params = [];

    // Menambah kondisi pencarian jika query pencarian diberikan
    if (!empty($searchQuery)) {
        $baseQuery .= " AND nama_kafe LIKE :search";
        $params[':search'] = "%{$searchQuery}%";
    }

    // Sorting kafe berdasarkan parameter
    switch($sortBy) {
        case 'rating_high':
            $baseQuery .= " ORDER BY rating DESC, ulasan DESC";
            break;
        case 'rating_low':
            $baseQuery .= " ORDER BY rating ASC, ulasan DESC";
            break;
        case 'reviews_high':
            $baseQuery .= " ORDER BY ulasan DESC, rating DESC";
            break;
        case 'reviews_low':
            $baseQuery .= " ORDER BY ulasan ASC, rating DESC";
            break;
        default:
            $baseQuery .= " ORDER BY weighted_score DESC"; // Default rekomendasi terbaik
    }

    $stmt = $pdo->prepare($baseQuery);
    $stmt->execute($params);
    $cafes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Jika ada kafe yang dipilih, hitung cosine similarity
    if ($selectedCafeId !== null) {
        // Ambil data kafe yang dipilih
        $stmtSelected = $pdo->prepare("SELECT * FROM cafe WHERE id = :id");
        $stmtSelected->execute(['id' => $selectedCafeId]);
        $selectedCafe = $stmtSelected->fetch(PDO::FETCH_ASSOC);
        
        if ($selectedCafe) {
            // Normalisasi nilai ulasan untuk perhitungan similarity
            $maxUlasan = 0;
            foreach ($cafes as $cafe) {
                if ($cafe['ulasan'] > $maxUlasan) {
                    $maxUlasan = $cafe['ulasan'];
                }
            }
            
            // Vector kafe yang dipilih [rating, ulasan_normalized]
            $selectedVector = [
                $selectedCafe['rating'] / 5, // Normalisasi rating ke 0-1
                $selectedCafe['ulasan'] / ($maxUlasan > 0 ? $maxUlasan : 1) // Normalisasi ulasan ke 0-1
            ];
            
            // Hitung similarity untuk setiap kafe
            foreach ($cafes as &$cafe) {
                $cafeVector = [
                    $cafe['rating'] / 5, // Normalisasi rating ke 0-1
                    $cafe['ulasan'] / ($maxUlasan > 0 ? $maxUlasan : 1) // Normalisasi ulasan ke 0-1
                ];
                
                $cafe['similarity_score'] = cosineSimilarity($selectedVector, $cafeVector);
            }
            
            // Urutkan kafe berdasarkan similarity jika sort_by adalah 'similarity'
            if ($sortBy === 'similarity') {
                usort($cafes, function($a, $b) {
                    return $b['similarity_score'] <=> $a['similarity_score'];
                });
            }
        }
    }
    
    return $cafes;
}

// Ambil parameter dari GET request
$sortBy = $_GET['sort'] ?? '';
$searchQuery = $_GET['search'] ?? '';
$selectedCafeId = $_GET['compare_with'] ?? null;

// Ambil daftar kafe dengan perhitungan similarity jika ada kafe yang dipilih
$cafes = getAllCafes($pdo, $searchQuery, $sortBy, $selectedCafeId);

// Ambil daftar kafe untuk dropdown perbandingan
$allCafesForDropdown = $pdo->query("SELECT id, nama_kafe FROM cafe ORDER BY nama_kafe")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jelajahi Cafe</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f8f9fa;
        }
        .navbar {
            background: linear-gradient(135deg, #6a1b9a, #4a148c);
            padding: 1rem 0;
            transition: all 0.3s ease;
        }
        .navbar.scrolled {
            background: #4a148c;
            padding: 0.5rem 0;
        }
        .navbar-brand {
            font-size: 1.8rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .navbar-brand i {
            font-size: 2rem;
            color: #ffd700;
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
            transition: all 0.3s ease;
        }
        .nav-link:hover {
            background: rgba(255, 255, 255, 0.1);
            transform: translateY(-2px);
        }
        .nav-link.active {
            background: rgba(255, 255, 255, 0.2);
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
        .user-dropdown .username {
            color: white;
            font-weight: 500;
        }
        .dropdown-menu {
            background: #4a148c;
            border: none;
            margin-top: 10px;
        }
        .dropdown-item {
            color: white;
            padding: 10px 20px;
            transition: all 0.3s ease;
        }
        .dropdown-item:hover {
            background: rgba(255, 255, 255, 0.1);
            color: white;
        }
        .dropdown-item i {
            margin-right: 10px;
            width: 20px;
            text-align: center;
        }
        .hero-section {
            background-image: linear-gradient(rgba(0, 0, 0, 0.6), rgba(0, 0, 0, 0.6)), url('https://source.unsplash.com/1600x900/?cafe');
            background-size: cover;
            background-position: center;
            color: white;
            text-align: center;
            padding: 100px 0;
            margin-bottom: 50px;
        }
        .hero-section h1 {
            font-size: 3.5rem;
            font-weight: 700;
            margin-bottom: 20px;
        }
        .hero-section p {
            font-size: 1.2rem;
            margin-bottom: 30px;
        }

        /* Add this to your existing CSS styles */

        .cafe-gallery {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }

        .cafe-item {
            background-color: #fff;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .cafe-item:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
        }

        .cafe-image {
            height: 200px;
            background-size: cover;
            background-position: center;
            position: relative;
        }

        .cafe-image.no-image {
            background-color: #f0f0f0;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .cafe-image.no-image i {
            font-size: 3rem;
            color: #ccc;
        }

        .cafe-status-badge {
            position: absolute;
            top: 15px;
            right: 15px;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            z-index: 2;
        }

        .status-buka {
            background-color: rgba(40, 167, 69, 0.9);
            color: white;
        }

        .status-tutup {
            background-color: rgba(220, 53, 69, 0.9);
            color: white;
        }

        .cafe-details {
            padding: 20px;
        }

        .cafe-title {
            font-weight: 700;
            font-size: 1.3rem;
            margin-bottom: 10px;
            color: #333;
        }

        .cafe-info {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 10px;
            font-size: 0.9rem;
            color: #6c757d;
        }

        .cafe-info i {
            color: #6a1b9a;
        }

        /* Metrics section styling */
        .metrics {
            display: flex;
            justify-content: space-between;
            margin: 18px 0;
            background-color: #f8f9fa;
            border-radius: 12px;
            padding: 12px 8px;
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

        /* Badges and amenities */
        .badge-custom {
            display: inline-block;
            background-color: #f0f0f0;
            color: #6a1b9a;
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
            margin: 12px 0;
        }

        .amenity-badge {
            background-color: #f3f4f8;
            color: #6a1b9a;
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
            background-color: #6a1b9a;
            color: white;
        }

        .amenity-badge:hover i {
            color: white;
        }

        .amenity-badge i {
            color: #6a1b9a;
            transition: all 0.2s ease;
        }

        /* Button styling for consistency */
        .btn-detail {
            background-color: #6a1b9a;
            color: white;
            border: none;
            border-radius: 8px;
            padding: 10px 20px;
            font-weight: 600;
            text-decoration: none;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
            flex-grow: 1;
        }

        .btn-detail:hover {
            background-color: #5a1687;
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(106, 27, 154, 0.3);
        }

        .btn-compare {
            background-color: #6c757d;
            color: white;
            border: none;
            border-radius: 8px;
            padding: 10px;
            width: 46px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
        }

        .btn-compare:hover {
            background-color: #5a6268;
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(108, 117, 125, 0.3);
        }

        .similarity-section {
            margin-top: 15px;
            margin-bottom: 5px;
        }

        .similarity-text {
            margin-bottom: 8px;
            font-size: 0.9rem;
            color: #6a1b9a;
            font-weight: 600;
        }

        /* No Results section */
        .no-results {
            text-align: center;
            padding: 50px 20px;
            background-color: #f8f9fa;
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.05);
            grid-column: 1 / -1; /* Make it span all columns */
        }

        .no-results i {
            font-size: 4rem;
            color: #6a1b9a;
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
            background-color: #6a1b9a;
            color: white;
            border: none;
            border-radius: 8px;
            padding: 10px 20px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-apply:hover {
            background-color: #5a1687;
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(106, 27, 154, 0.3);
        }

        .me-1 {
            margin-right: 0.25rem;
        }

        .me-2 {
            margin-right: 0.5rem;
        }
        .filter-section {
            background: #fff;
            padding: 20px;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            margin-bottom: 30px;
        }
        .similarity-section {
            margin-top: 40px;
            background: #fff;
            padding: 20px;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }
        .similarity-info {
            margin-bottom: 20px;
        }
        .similarity-bar {
            height: 10px;
            background-color: #e9ecef;
            border-radius: 5px;
            margin-bottom: 20px;
            overflow: hidden;
            position: relative;
        }
        .similarity-fill {
            height: 100%;
            background-color: #6a1b9a;
            border-radius: 5px;
        }
        .similarity-score {
            position: absolute;
            right: 10px;
            top: -20px;
            font-weight: bold;
        }
        footer {
            background: linear-gradient(135deg, #6a1b9a, #4a148c);
            color: white;
            padding: 30px 0;
            margin-top: 50px;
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
                        <a class="nav-link active" href="jelajah.php">
                            <i class="fas fa-compass"></i>Jelajahi
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#">
                            <i class="fas fa-star"></i>Top Rated
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#">
                            <i class="fas fa-heart"></i>Favorit
                        </a>
                    </li>
                    <li class="nav-item dropdown user-dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <span class="username"><?php echo htmlspecialchars($user['name']); ?></span>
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

    <div class="hero-section">
        <div class="container">
            <h1>Jelajahi Cafe</h1>
            <p>Temukan kafe-kafe menarik sesuai preferensimu</p>
        </div>
    </div>

    <div class="container">
        <!-- Filter Section -->
        <div class="filter-section">
            <form method="GET" class="row g-3">
                <div class="col-md-5">
                    <input type="text" name="search" class="form-control" 
                          placeholder="Cari cafe..." value="<?= htmlspecialchars($searchQuery) ?>">
                </div>
                <div class="col-md-3">
                    <select name="sort" class="form-select">
                        <option value="">Rekomendasi Terbaik</option>
                        <option value="rating_high" <?= $sortBy == 'rating_high' ? 'selected' : '' ?>>Rating Tertinggi</option>
                        <option value="rating_low" <?= $sortBy == 'rating_low' ? 'selected' : '' ?>>Rating Terendah</option>
                        <option value="reviews_high" <?= $sortBy == 'reviews_high' ? 'selected' : '' ?>>Ulasan Terbanyak</option>
                        <option value="reviews_low" <?= $sortBy == 'reviews_low' ? 'selected' : '' ?>>Ulasan Tersedikit</option>
                        <option value="similarity" <?= $sortBy == 'similarity' ? 'selected' : '' ?>>Kesamaan</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <select name="compare_with" class="form-select">
                        <option value="">Pilih Kafe untuk Perbandingan</option>
                        <?php foreach($allCafesForDropdown as $cafeOption): ?>
                            <option value="<?= $cafeOption['id'] ?>" <?= $selectedCafeId == $cafeOption['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($cafeOption['nama_kafe']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-1">
                    <button type="submit" class="btn btn-primary w-100">Cari</button>
                </div>
            </form>
        </div>

        

        <h2 class="text-center mb-4"><?= $selectedCafeId !== null && $sortBy === 'similarity' ? 'Kafe Berdasarkan Kesamaan' : 'Hasil Pencarian' ?></h2>
        
        <!-- Results Section -->
        <div class="cafe-gallery">
    <?php if (empty($cafes)): ?>
        <div class="no-results">
            <i class="fas fa-search"></i>
            <h4>Tidak ada cafe yang ditemukan</h4>
            <p>Coba cari dengan kata kunci lain</p>
            <a href="jelajah.php" class="btn-apply mt-3">
                <i class="fas fa-sync-alt me-2"></i>Reset Semua Filter
            </a>
        </div>
    <?php else: ?>
        <?php foreach($cafes as $cafe): ?>
            <?php 
            // Skip the selected cafe itself from the results if in similarity mode
            if ($selectedCafeId !== null && $sortBy === 'similarity' && $cafe['id'] == $selectedCafeId) {
                continue;
            }
            ?>
            <div class="cafe-item">
                <?php
                // Mengambil nama gambar dari database
                $gambar = $cafe['gambar'] ?? '';

                // Sesuaikan path karena file ada di folder user/
                $imagePath = '../uploads/' . $gambar; // Menggunakan ../ untuk naik satu level ke atas

                // Memeriksa apakah gambar ada
                $hasImage = !empty($gambar) && file_exists($imagePath);
                ?>

                <div class="cafe-image <?php echo !$hasImage ? 'no-image' : ''; ?>" 
                    style="<?php echo $hasImage ? 'background-image: url(\'' . htmlspecialchars($imagePath) . '\');' : ''; ?>">
                    <?php if (!$hasImage): ?>
                        <i class="fas fa-camera"></i>
                    <?php endif; ?>
                    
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
                            <div class="metric-value">
                                <i class="fas fa-star" style="color: #FFD700;"></i> <?= number_format($cafe['rating'] ?? 0, 1) ?>
                            </div>
                            <div class="metric-label">Rating</div>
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
                    
                    <!-- Amenities section - Add if you have these fields in t1.php database -->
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
                        
                        <!-- Service type badges -->
                        <?php if (!empty($cafe['servis'])): ?>
                        <div class="amenity-badge">
                            <?php 
                            if (empty($cafe['servis']) || $cafe['servis'] === 'both') {
                                echo '<i class="fas fa-utensils me-1"></i><i class="fas fa-shopping-bag"></i>';
                            } elseif ($cafe['servis'] === 'dine_in') {
                                echo '<i class="fas fa-utensils"></i> Dine-in';
                            } elseif ($cafe['servis'] === 'takeaway') {
                                echo '<i class="fas fa-shopping-bag"></i> Takeaway';
                            }
                            ?>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <?php if(isset($cafe['similarity_score']) && $selectedCafeId !== null): ?>
                        <div class="similarity-section">
                            <p class="similarity-text">Kesamaan: <?= number_format($cafe['similarity_score'] * 100, 1) ?>%</p>
                            <div class="progress">
                                <div class="progress-bar bg-purple" role="progressbar" 
                                     style="width: <?= $cafe['similarity_score'] * 100 ?>%; background-color: #6a1b9a;" 
                                     aria-valuenow="<?= $cafe['similarity_score'] * 100 ?>" aria-valuemin="0" aria-valuemax="100">
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <div class="mt-3 d-flex gap-2">
                        <a href="detail.php?id=<?= $cafe['id'] ?>" class="btn btn-detail">
                            <i class="fas fa-info-circle me-2"></i>Lihat Detail
                        </a>
                        <?php if($selectedCafeId === null): ?>
                            <a href="?compare_with=<?= $cafe['id'] ?>&sort=similarity" class="btn btn-compare">
                                <i class="fas fa-exchange-alt"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
    <footer>
        <div class="container">
            <div class="text-center">
                <p>&copy; 2024 Kafe Soc. All Rights Reserved.</p>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    window.addEventListener('scroll', function() {
        if (window.scrollY > 50) {
            document.querySelector('.navbar').classList.add('scrolled');
        } else {
            document.querySelector('.navbar').classList.remove('scrolled');
        }
    });
    </script>
</body>
</html>
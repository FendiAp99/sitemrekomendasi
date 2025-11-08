<?php
session_start();
require_once '../db.php';

// Error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Check user session
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'user') {
    header('Location: login.php');
    exit;
}

// Fetch user information
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = :id");
$stmt->execute(['id' => $_SESSION['user_id']]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

/**
 * Mendapatkan kata-kata unik dari teks
 * @param string $text - Teks yang akan diproses
 * @return array - Array dari kata-kata unik
 */
function getUniqueWords($text) {
    // Lowercase dan hapus karakter non-alfanumerik
    $text = strtolower($text);
    $text = preg_replace('/[^\p{L}\p{N}\s]/u', '', $text);
    
    // Pisahkan kata-kata
    $words = preg_split('/\s+/', $text);
    
    // Filter kata-kata yang kurang dari 3 karakter (biasanya kata penghubung)
    $words = array_filter($words, function($word) {
        return strlen($word) >= 3;
    });
    
    // Kembalikan array unique
    return array_unique($words);
}

/**
 * Menghitung Term Frequency (TF) untuk sebuah kata dalam dokumen
 * @param string $term - Kata yang dicari
 * @param string $doc - Teks dokumen
 * @return float - Frekuensi kata
 */
function calculateTF($term, $doc) {
    $term = strtolower($term);
    $doc = strtolower($doc);
    
    // Hapus karakter non-alfanumerik untuk konsistensi
    $doc = preg_replace('/[^\p{L}\p{N}\s]/u', '', $doc);
    
    // Split document into words
    $words = preg_split('/\s+/', $doc);
    $words = array_filter($words); // Hapus elemen kosong
    
    // Hitung munculnya term dalam dokumen
    $termCount = 0;
    foreach ($words as $word) {
        if ($word === $term) {
            $termCount++;
        }
    }
    
    $totalWords = count($words);
    
    // Avoid division by zero
    if ($totalWords == 0) return 0;
    
    // Return term frequency
    return $termCount / $totalWords;
}

/**
 * Menghitung Inverse Document Frequency (IDF) untuk sebuah kata dalam korpus
 * @param string $term - Kata yang dicari
 * @param array $docs - Array dari dokumen
 * @return float - Nilai IDF
 */
function calculateIDF($term, $docs) {
    $term = strtolower($term);
    $docsWithTerm = 0;
    $totalDocs = count($docs);
    
    // Pastikan ada dokumen untuk diperiksa
    if ($totalDocs == 0) return 0;
    
    // Count documents containing the term
    foreach ($docs as $doc) {
        $doc = strtolower($doc);
        $doc = preg_replace('/[^\p{L}\p{N}\s]/u', '', $doc);
        $words = preg_split('/\s+/', $doc);
        $words = array_filter($words);
        
        // Jika term ada dalam dokumen
        if (in_array($term, $words)) {
            $docsWithTerm++;
        }
    }
    
    // Avoid division by zero and handle edge case
    if ($docsWithTerm == 0) return 0;
    
    // Calculate IDF dengan smoothing (tambah 1 untuk menghindari IDF nol)
    return log10(($totalDocs + 1) / ($docsWithTerm + 1));
}

/**
 * Menghitung TF-IDF untuk sebuah kata dalam dokumen
 * @param string $term - Kata
 * @param string $doc - Dokumen
 * @param array $docs - Array dari semua dokumen
 * @return float - Nilai TF-IDF
 */
function calculateTFIDF($term, $doc, $docs) {
    $tf = calculateTF($term, $doc);
    $idf = calculateIDF($term, $docs);
    return $tf * $idf;
}

/**
 * Menghitung Cosine Similarity antara dua vektor
 * @param array $vec1 - Vektor pertama
 * @param array $vec2 - Vektor kedua
 * @return float - Skor kesamaan cosine
 */
function calculateCosineSimilarity($vec1, $vec2) {
    // Ensure vectors have the same length
    if (count($vec1) != count($vec2)) {
        return 0;
    }

    // Calculate dot product
    $dotProduct = 0;
    for ($i = 0; $i < count($vec1); $i++) {
        $dotProduct += $vec1[$i] * $vec2[$i];
    }

    // Calculate magnitudes
    $magnitude1 = sqrt(array_sum(array_map(function($x) { return $x * $x; }, $vec1)));
    $magnitude2 = sqrt(array_sum(array_map(function($x) { return $x * $x; }, $vec2)));

    // Avoid division by zero
    if ($magnitude1 * $magnitude2 == 0) {
        return 0;
    }

    // Calculate and return cosine similarity
    return $dotProduct / ($magnitude1 * $magnitude2);
}

/**
 * Mendapatkan café dengan perhitungan TF-IDF dan cosine similarity
 * @param PDO $pdo - Koneksi database
 * @param string $searchQuery - Query pencarian
 * @param int|null $cafeId - ID cafe referensi (opsional)
 * @return array - Daftar café dengan skor kesamaan
 */
function getCafesWithSimilarity($pdo, $searchQuery = '', $cafeId = null) {
    try {
        // Ambil semua café
        $stmt = $pdo->prepare("SELECT * FROM cafe");
        $stmt->execute();
        $cafes = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Jika tidak ada query pencarian dan tidak ada ID café, kembalikan semua café
        if (empty($searchQuery) && $cafeId === null) {
            return $cafes;
        }
        
        // Ekstrak semua deskripsi
        $descriptions = array_map(function($cafe) {
            return $cafe['deskripsi'] ?? '';
        }, $cafes);
        
        // Dapatkan semua kata unik dari deskripsi café
        $allWords = [];
        foreach ($descriptions as $desc) {
            $words = getUniqueWords($desc);
            $allWords = array_merge($allWords, $words);
        }
        
        // Tambahkan kata-kata dari query pencarian
        if (!empty($searchQuery)) {
            $queryWords = getUniqueWords($searchQuery);
            $allWords = array_merge($allWords, $queryWords);
        }
        
        // Hapus duplikat dan urutkan
        $allWords = array_unique($allWords);
        sort($allWords);
        
        // Hitung TF-IDF untuk setiap kata di setiap deskripsi
        $cafeTFIDF = [];
        foreach ($cafes as $cafe) {
            $cafeVector = [];
            
            foreach ($allWords as $word) {
                $cafeVector[] = calculateTFIDF($word, $cafe['deskripsi'] ?? '', $descriptions);
            }
            
            $cafeTFIDF[$cafe['id']] = $cafeVector;
        }
        
        // Jika mencari berdasarkan kata kunci pencarian
        if (!empty($searchQuery)) {
            // Buat vektor query berdasarkan TF-IDF untuk kata dalam pencarian
            $queryVector = [];
            
            foreach ($allWords as $word) {
                // Gunakan pendekatan TF-IDF untuk vektor query
                $queryVector[] = calculateTFIDF($word, $searchQuery, $descriptions);
            }
            
            // Hitung kesamaan untuk setiap café
            foreach ($cafes as &$cafe) {
                $cosineSimilarity = calculateCosineSimilarity($queryVector, $cafeTFIDF[$cafe['id']]);
                $cafe['similarity'] = $cosineSimilarity * 100; // Mengalikan dengan 100 untuk persentase
            }
        }
        // Jika mencari café yang mirip dengan café tertentu
        else if ($cafeId !== null) {
            $referenceVector = null;
            
            foreach ($cafes as $cafe) {
                if ($cafe['id'] == $cafeId) {
                    $referenceVector = $cafeTFIDF[$cafe['id']];
                    break;
                }
            }
            
            if ($referenceVector !== null) {
                foreach ($cafes as &$cafe) {
                    $cosineSimilarity = calculateCosineSimilarity($referenceVector, $cafeTFIDF[$cafe['id']]);
                    $cafe['similarity'] = $cosineSimilarity * 100;
                }
            }
        }
        
        // Urutkan berdasarkan kesamaan (menurun)
        usort($cafes, function($a, $b) {
            return ($b['similarity'] ?? 0) <=> ($a['similarity'] ?? 0);
        });
        
        return $cafes;
    } catch (Exception $e) {
        error_log("Error in getCafesWithSimilarity: " . $e->getMessage());
        return [];
    }
}

// Dapatkan query pencarian
$searchQuery = $_GET['search'] ?? '';

// Ambil café dengan kesamaan TF-IDF
$cafes = getCafesWithSimilarity($pdo, $searchQuery);
?>


<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jelajah Kafe</title>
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
        .cafe-gallery {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 30px;
            margin: 40px 0;
        }
        .cafe-item {
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
            background-color: #fff;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .cafe-details {
            padding: 20px;
        }
        .cafe-item:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.2);
        }
        .cafe-image {
            height: 200px;
            background-size: cover;
            background-position: center;
            position: relative;
        }
        .cafe-status-badge {
            position: absolute;
            top: 15px;
            right: 15px;
            padding: 5px 15px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.9rem;
        }
        .status-buka {
            background-color: rgba(40, 167, 69, 0.9);
            color: white;
        }
        .status-tutup {
            background-color: rgba(220, 53, 69, 0.9);
            color: white;
        }
        .cafe-title {
            font-weight: 700;
            font-size: 1.5rem;
            margin-bottom: 10px;
        }
        .cafe-rating {
            color: #ffc107;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .review-count {
            color: #6c757d;
            font-size: 0.9rem;
        }
        .cafe-info {
            margin-bottom: 8px;
            display: flex;
            align-items: flex-start;
            gap: 8px;
        }
        .cafe-info i {
            width: 20px;
            color: #6a1b9a;
            margin-top: 3px;
        }
        .cafe-description {
            margin: 15px 0;
            font-size: 0.95rem;
            color: #666;
            line-height: 1.5;
            max-height: 80px;
            overflow: hidden;
            text-overflow: ellipsis;
            display: -webkit-box;
            -webkit-line-clamp: 3; /* Vendor-prefixed version */
            line-clamp: 3; /* Standard property */
            -webkit-box-orient: vertical;
            box-orient: vertical; /* Standard version of box-orient */
            text-align: justify; /* Add this line to make text justified */
        }
        .filter-section {
            background: #fff;
            padding: 20px;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            margin-bottom: 30px;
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
                <div class="col-md-10">
                    <input type="text" name="search" class="form-control" 
                           placeholder="Cari cafe berdasarkan nama atau deskripsi..." value="<?= htmlspecialchars($searchQuery) ?>">
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100">Cari</button>
                </div>
            </form>
        </div>

        <!-- Informasi Pencarian -->
        <?php if (!empty($searchQuery)): ?>
            <div class="alert alert-info">
                Menampilkan hasil dan rekomendasi kafe untuk: 
                <strong><?= htmlspecialchars($searchQuery) ?></strong>
                (<?= count($cafes) ?> cafe ditemukan)
            </div>
        <?php endif; ?>

        <!-- Cafe Gallery -->
        <div class="cafe-gallery">
            <?php if (empty($cafes)): ?>
                <div class="col-12 text-center py-5">
                    <h3>Tidak ada cafe yang ditemukan</h3>
                    <p>Coba gunakan kata kunci lain</p>
                </div>
            <?php else: ?>
                <?php foreach($cafes as $cafe): ?>
                    <div class="cafe-item">
                        <?php
                        $gambar = $cafe['gambar'] ?? '';
                        $imagePath = '../uploads/' . $gambar;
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
                            <div class="cafe-title"><?php echo htmlspecialchars($cafe['nama_kafe']); ?></div>
                            
                            <?php if (!empty($searchQuery)): ?>
                                <div class="mt-2 mb-2">
                                    <small class="text-muted">
                                        Relevansi: <?= number_format($cafe['similarity'] ?? 0, 1) ?>%
                                    </small>
                                    <div class="progress" style="height: 5px;">
                                        <div class="progress-bar" 
                                            role="progressbar" 
                                            style="width: <?= min(100, $cafe['similarity'] ?? 0) ?>%; background-color: #6a1b9a !important;" 
                                            aria-valuenow="<?= $cafe['similarity'] ?? 0 ?>" 
                                            aria-valuemin="0" 
                                            aria-valuemax="100">
                                        </div>
                                    </div>
                                </div>
                            <?php endif; ?>
                            
                            <div class="cafe-rating">
                                <div>
                                    <?php
                                    $rating = $cafe['rating'] ?? 0;
                                    for ($i = 1; $i <= 5; $i++) {
                                        echo $i <= $rating ? '<i class="fas fa-star"></i>' : '<i class="far fa-star"></i>';
                                    }
                                    echo " <span>($rating)</span>";
                                    ?>
                                </div>
                                <div class="review-count">
                                    <i class="fas fa-comment"></i>
                                    <?php echo htmlspecialchars($cafe['ulasan'] ?? 0); ?> ulasan
                                </div>
                            </div>
                            
                            <!-- Café Description -->
                            <!-- Inside the cafe-gallery loop, replace the cafe-description div with this: -->
                            <div class="cafe-description">
                                <?php 
                                $description = $cafe['deskripsi'] ?? 'Tidak ada deskripsi tersedia.';
                                // Truncate the description to 100 characters
                                if (strlen($description) > 100) {
                                    $description = substr($description, 0, 100) . '...';
                                }
                                echo htmlspecialchars($description); 
                                ?>
                            </div>
                            
                            <div class="cafe-info">
                                <i class="fas fa-map-marker-alt"></i>
                                <span><?php echo htmlspecialchars($cafe['alamat'] ?? 'Tidak ada alamat'); ?></span>
                            </div>
                            <div class="cafe-info">
                                <i class="fas fa-tag"></i>
                                <span><?php echo htmlspecialchars($cafe['kategori'] ?? 'Tidak ada kategori'); ?></span>
                            </div>
                            <div class="cafe-info">
                                <i class="fas fa-dollar-sign"></i>
                                <span><?php echo htmlspecialchars($cafe['harga'] ?? 'Tidak ada informasi harga'); ?></span>
                            </div>
                            <div class="cafe-info">
                                <i class="fas fa-clock"></i>
                                <span><?php echo htmlspecialchars($cafe['tutup'] ?? 'Tidak ada informasi jam'); ?></span>
                            </div>

                            <div class="mt-3 d-flex gap-2">
                                <a href="detail.php?id=<?= $cafe['id'] ?>" class="btn btn-outline-primary flex-grow-1">Lihat Detail</a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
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
                <p>Temukan kafe terbaik untuk kebutuhan Anda</p>
                
                <div class="footer-links">
                    <a href="about.php">Tentang Kami</a>
                    <a href="contact.php">Hubungi Kami</a>
                    <a href="privacy.php">Kebijakan Privasi</a>
                    <a href="terms.php">Syarat & Ketentuan</a>
                </div>
                
                <div class="social-links">
                    <a href="#"><i class="fab fa-facebook-f"></i></a>
                    <a href="#"><i class="fab fa-twitter"></i></a>
                    <a href="#"><i class="fab fa-instagram"></i></a>
                    <a href="#"><i class="fab fa-linkedin-in"></i></a>
                </div>
                
                <p>&copy; <?php echo date('Y'); ?> Kafe Soc. All rights reserved.</p>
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
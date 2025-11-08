<?php
session_start();
require_once '../db.php';

// Atur variabel debug ini menjadi true saat ingin melihat output debugging, dan false saat di production
$DEBUG = false;

// Fungsi helper untuk debugging
function debug_echo($message) {
    global $DEBUG;
    if ($DEBUG) {
        echo $message;
    }
}

// Cek apakah user_id ada dalam session
$user = [];
if (isset($_SESSION['user_id'])) {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = :id");
    $stmt->execute(['id' => $_SESSION['user_id']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
} else {
    $user['username'] = 'Guest';
}

// Fungsi untuk mendapatkan nilai maksimum ulasan untuk normalisasi
function getMaxValues($pdo) {
    try {
        $ratingMax = 5;
        $stmt = $pdo->query("SELECT MAX(ulasan) as max_ulasan FROM cafe");
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        $ulasanMax = $result['max_ulasan'] ?: 5000;
        return [
            'rating_max' => $ratingMax,
            'ulasan_max' => $ulasanMax
        ];
    } catch (PDOException $e) {
        error_log("Database error: " . $e->getMessage());
        return [
            'rating_max' => 5,
            'ulasan_max' => 5000
        ];
    }
}

// Fungsi encode kategori (one-hot)
function encodeCategory($category) {
    $categories = ['Coffee Shop', 'Cafe', 'Coffe & Resto', 'Restaurant'];
    $encoded = [];
    foreach ($categories as $cat) {
        $encoded[] = ($category == $cat) ? 1 : 0;
    }
    return $encoded;
}

// Fungsi encode jenis layanan
function encodeServiceType($serviceType) {
    // Make sure to handle null values
    if ($serviceType === null || $serviceType === '') {
        return 0;
    }
    
    $serviceType = strtolower(trim($serviceType));
    if ($serviceType === 'dine-in' || $serviceType === 'dine in') {
        return 1;
    } elseif ($serviceType === 'takeaway' || $serviceType === 'take away' || $serviceType === 'take-away') {
        return 2;
    } elseif ($serviceType === 'both' || (strpos($serviceType, 'dine') !== false && strpos($serviceType, 'take') !== false)) {
        return 3;
    }
    return 0;
}

// Fungsi encode range harga
function encodePriceRange($price) {
    // Handle case when price is null or empty
    if ($price === null || $price === '') {
        return 0;
    }
    
    if (is_string($price)) {
        $price = strtolower(trim($price));
        
        // Consistent handling of price ranges from the form
        if ($price === 'low' || strpos($price, '1 - rp 25.000') !== false) {
            return 1;
        } elseif ($price === 'medium' || strpos($price, '25.000 - rp 50.000') !== false) {
            return 2;
        } elseif ($price === 'high' || strpos($price, '50.000 -') !== false) {
            return 3;
        }
        
        // Also check for database format (with Rp)
        if (strpos($price, 'rp') !== false) {
            // Extract numeric value
            preg_match('/\d+/', $price, $matches);
            if (!empty($matches)) {
                $numericValue = (int)$matches[0];
                if ($numericValue < 25) return 1;
                elseif ($numericValue <= 50) return 2;
                else return 3;
            }
        }
    } else if (is_numeric($price)) {
        // Numeric value direct encoding
        $numericValue = (int)$price;
        if ($numericValue < 25) return 1;
        elseif ($numericValue <= 50) return 2;
        else return 3;
    }
    
    return 0;
}

// Fungsi mendapatkan vektor fitur cafe
function getCafeVector($cafe, $maxValues) {
    // Properly normalize and scale the rating
    $normalizedRating = ($cafe['rating'] / $maxValues['rating_max']) * 2;
    
    // Get price encoded properly from the cafe harga field
    $priceEncoded = encodePriceRange($cafe['harga']);
    
    // Encode category
    $categoryEncoded = encodeCategory($cafe['kategori']);
    
    // Encode service type
    $serviceEncoded = encodeServiceType($cafe['servis']);
    
    // Properly normalize and scale the reviews
    $normalizedUlasan = ($cafe['ulasan'] / $maxValues['ulasan_max']) * 3;

    return [
        $normalizedRating,
        $priceEncoded,
        $categoryEncoded[0],
        $categoryEncoded[1],
        $categoryEncoded[2],
        $categoryEncoded[3],
        $serviceEncoded,
        $normalizedUlasan,
        $cafe['wifi'],
        $cafe['parkir'],
        $cafe['smoking_area'],
        $cafe['outdoor']
    ];
}

// Fungsi mendapatkan vektor preferensi pengguna
function getUserPreferenceVector($filters, $maxValues) {
    // Properly normalize and scale the rating
    $rating = isset($filters['min_rating']) ? $filters['min_rating'] : 0;
    $normalizedRating = ($rating / $maxValues['rating_max']) * 2;

    // Get price encoded properly
    $priceEncoded = 0;
    if (isset($filters['price_range']) && !empty($filters['price_range'])) {
        $priceEncoded = encodePriceRange($filters['price_range']);
    }

    // Encode category
    $categoryEncoded = [0, 0, 0, 0];
    if (isset($filters['category']) && !empty($filters['category'])) {
        $categoryEncoded = encodeCategory($filters['category']);
    }

    // Encode service type properly
    $serviceEncoded = 0;
    if (isset($filters['service_type']) && !empty($filters['service_type'])) {
        $serviceEncoded = encodeServiceType($filters['service_type']);
    }

    // Properly normalize and scale the reviews
    $minReviews = isset($filters['min_reviews']) ? $filters['min_reviews'] : 0;
    $normalizedUlasan = ($minReviews / $maxValues['ulasan_max']) * 3;

    return [
        $normalizedRating,
        $priceEncoded,
        $categoryEncoded[0],
        $categoryEncoded[1],
        $categoryEncoded[2],
        $categoryEncoded[3],
        $serviceEncoded,
        $normalizedUlasan,
        isset($filters['wifi']) ? 1 : 0,
        isset($filters['parkir']) ? 1 : 0,
        isset($filters['smoking_area']) ? 1 : 0,
        isset($filters['outdoor']) ? 1 : 0
    ];
}

// Fungsi dot product
function dotProduct($vector1, $vector2) {
    $result = 0;
    for ($i = 0; $i < count($vector1); $i++) {
        $result += $vector1[$i] * $vector2[$i];
    }
    return $result;
}

// Fungsi magnitude
function magnitude($vector) {
    $sumOfSquares = 0;
    foreach ($vector as $value) {
        $sumOfSquares += pow($value, 2);
    }
    return sqrt($sumOfSquares);
}

// Fungsi cosine similarity
function cosineSimilarity($vector1, $vector2) {
    $dotProduct = dotProduct($vector1, $vector2);
    $magnitude1 = magnitude($vector1);
    $magnitude2 = magnitude($vector2);

    if ($magnitude1 == 0 || $magnitude2 == 0) {
        return 0;
    }
    return $dotProduct / ($magnitude1 * $magnitude2);
}

// Fungsi utama getCafes dengan output perhitungan rinci
function getCafes($pdo, $filters = [], $searchQuery = '', $sortBy = '') {
    $baseQuery = "SELECT * FROM cafe WHERE 1=1";
    $params = [];

    if (!empty($searchQuery)) {
        $baseQuery .= " AND nama_kafe LIKE :search";
        $params[':search'] = "%{$searchQuery}%";
    }
    if (!empty($filters['min_rating'])) {
        $baseQuery .= " AND rating >= :min_rating";
        $params[':min_rating'] = $filters['min_rating'];
    }
    if (!empty($filters['price_range'])) {
        switch ($filters['price_range']) {
            case 'low':
                $baseQuery .= " AND CAST(SUBSTRING_INDEX(SUBSTRING_INDEX(harga, 'Rp ', -1), '.', 1) AS UNSIGNED) < 25";
                break;
            case 'medium':
                $baseQuery .= " AND CAST(SUBSTRING_INDEX(SUBSTRING_INDEX(harga, 'Rp ', -1), '.', 1) AS UNSIGNED) BETWEEN 25 AND 50";
                break;
            case 'high':
                $baseQuery .= " AND CAST(SUBSTRING_INDEX(SUBSTRING_INDEX(harga, 'Rp ', -1), '.', 1) AS UNSIGNED) > 50";
                break;
        }
    }
    if (!empty($filters['category'])) {
        $baseQuery .= " AND kategori = :category";
        $params[':category'] = $filters['category'];
    }
    
    // Debug: Show the service type we're looking for
    debug_echo("<p class='debug-info'><strong>Selected Service Type:</strong> " . 
         (empty($filters['service_type']) ? "Not selected" : htmlspecialchars($filters['service_type'])) . "</p>");
    
    if (!empty($filters['service_type'])) {
        if ($filters['service_type'] === 'dine-in') {
            $baseQuery .= " AND (servis = 'dine-in' OR servis = 'both' OR servis LIKE '%dine-in%' OR servis LIKE '%dine in%')";
        } elseif ($filters['service_type'] === 'takeaway') {
            $baseQuery .= " AND (servis = 'takeaway' OR servis = 'both' OR servis LIKE '%takeaway%' OR servis LIKE '%take away%' OR servis LIKE '%take-away%')";
        } 
        // When 'both' is selected, we don't add any restriction since 'both' means compatible with any service type
    }
    
    if (!empty($filters['min_reviews'])) {
        $baseQuery .= " AND ulasan >= :min_reviews";
        $params[':min_reviews'] = $filters['min_reviews'];
    }
    $amenities = ['wifi', 'parkir', 'smoking_area', 'outdoor'];
    foreach ($amenities as $amenity) {
        if (!empty($filters[$amenity])) {
            $baseQuery .= " AND {$amenity} = 1";
        }
    }
    
    // Debug: Show the final SQL query that will be executed
    debug_echo("<p class='debug-info'><strong>SQL Query:</strong> " . htmlspecialchars($baseQuery) . 
         "<br><strong>Params:</strong> " . htmlspecialchars(print_r($params, true)) . "</p>");

    try {
        $stmt = $pdo->prepare($baseQuery);
        $stmt->execute($params);
        $cafes = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($cafes)) {
            debug_echo("<p><em>Tidak ada cafe yang ditemukan dengan kriteria tersebut.</em></p>");
            return [];
        }

        $maxValues = getMaxValues($pdo);

        $userVector = getUserPreferenceVector($filters, $maxValues);

        debug_echo("<h3>User Vector:</h3>");
        debug_echo("<p>[" . implode(", ", array_map(function($v) { return number_format($v, 4); }, $userVector)) . "]</p>");

        // Debug for filters
        debug_echo("<h3>Filter Values:</h3>");
        debug_echo("<ul>");
        debug_echo("<li>Min Rating: " . ($filters['min_rating'] ?? 'tidak diset') . "</li>");
        debug_echo("<li>Price Range: " . ($filters['price_range'] ?? 'tidak diset') . " (Encoded: " . encodePriceRange($filters['price_range'] ?? '') . ")</li>");
        debug_echo("<li>Category: " . ($filters['category'] ?? 'tidak diset') . "</li>");
        debug_echo("<li>Service Type: " . ($filters['service_type'] ?? 'tidak diset') . " (Encoded: " . encodeServiceType($filters['service_type'] ?? '') . ")</li>");
        debug_echo("<li>Min Reviews: " . ($filters['min_reviews'] ?? 'tidak diset') . " (Normalized: " . (($filters['min_reviews'] ?? 0) / $maxValues['ulasan_max']) * 3 . ")</li>");
        debug_echo("</ul>");
        
        // List all unique service values in the database for debugging
        $serviceStmt = $pdo->query("SELECT DISTINCT servis FROM cafe");
        $uniqueServices = $serviceStmt->fetchAll(PDO::FETCH_COLUMN);
        debug_echo("<p><strong>Unique service values in database:</strong> " . implode(", ", $uniqueServices) . "</p>");

        foreach ($cafes as &$cafe) {
            debug_echo("<hr>");
            debug_echo("<h4>Cafe: " . htmlspecialchars($cafe['nama_kafe']) . "</h4>");
            
            // Debug cafe raw data
            debug_echo("<p>Raw Data: Rating = " . $cafe['rating'] . ", Harga = " . $cafe['harga'] . 
                 ", Kategori = " . $cafe['kategori'] . ", Servis = " . $cafe['servis'] . 
                 ", Ulasan = " . $cafe['ulasan'] . "</p>");
            
            // Debug encodings
            debug_echo("<p>Encoded Price: " . encodePriceRange($cafe['harga']) . "</p>");
            debug_echo("<p>Encoded Service: " . encodeServiceType($cafe['servis']) . "</p>");

            $cafeVector = getCafeVector($cafe, $maxValues);
            debug_echo("<p>Cafe Vector: [" . implode(", ", array_map(function($v) { return number_format($v, 4); }, $cafeVector)) . "]</p>");

            $dotProductValue = dotProduct($userVector, $cafeVector);
            debug_echo("<p><strong>Perhitungan Dot Product User × Cafe:</strong><br>");
            for ($i = 0; $i < count($userVector); $i++) {
                debug_echo("($i) " . number_format($userVector[$i], 4) . " × " . number_format($cafeVector[$i], 4) . " = " . number_format($userVector[$i] * $cafeVector[$i], 4) . "<br>");
            }
            debug_echo("Total Dot Product: " . number_format($dotProductValue, 4) . "</p>");

            $userMagnitude = magnitude($userVector);
            $cafeMagnitude = magnitude($cafeVector);
            debug_echo("<p><strong>Perhitungan Magnitude:</strong><br>");
            debug_echo("Magnitude User Vector: " . number_format($userMagnitude, 4) . "<br>");
            debug_echo("Magnitude Cafe Vector: " . number_format($cafeMagnitude, 4) . "</p>");

            $similarity = cosineSimilarity($userVector, $cafeVector);
            $cafe['similarity_score'] = $similarity;

            debug_echo("<p><strong>Hasil Final Cosine Similarity:</strong><br>");
            debug_echo("Cosine Similarity = Dot Product / (Magnitude User × Magnitude Cafe)<br>");
            debug_echo("Cosine Similarity = " . number_format($dotProductValue, 4) . " / (" . number_format($userMagnitude, 4) . " × " . number_format($cafeMagnitude, 4) . ")<br>");
            debug_echo("Cosine Similarity = " . number_format($similarity, 4) . "</p>");
        }

        usort($cafes, function($a, $b) {
            return $b['similarity_score'] <=> $a['similarity_score'];
        });

        return $cafes;
    } catch (PDOException $e) {
        error_log("Database error: " . $e->getMessage());
        debug_echo("<p><em>Terjadi kesalahan pada database.</em></p>");
        return [];
    }
}

// Mendapatkan semua kategori untuk dropdown
function getAllCategories($pdo) {
    try {
        $stmt = $pdo->query("SELECT DISTINCT kategori FROM cafe ORDER BY kategori");
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    } catch (PDOException $e) {
        error_log("Database error: " . $e->getMessage());
        return [];
    }
}

// Mengambil parameter dari form
$filters = [
    'min_rating' => isset($_GET['min_rating']) && $_GET['min_rating'] !== '' ? (float)$_GET['min_rating'] : null,
    'max_price' => isset($_GET['max_price']) && $_GET['max_price'] !== '' ? (int)$_GET['max_price'] : null,
    'price_range' => isset($_GET['price_range']) && $_GET['price_range'] !== '' ? $_GET['price_range'] : null,
    'category' => isset($_GET['category']) && $_GET['category'] !== '' ? $_GET['category'] : null,
    'service_type' => isset($_GET['service_type']) && $_GET['service_type'] !== '' ? $_GET['service_type'] : null,
    'min_reviews' => isset($_GET['min_reviews']) && $_GET['min_reviews'] !== '' ? (int)$_GET['min_reviews'] : null,
    'wifi' => isset($_GET['wifi']) ? 1 : null,
    'parkir' => isset($_GET['parkir']) ? 1 : null,
    'smoking_area' => isset($_GET['smoking_area']) ? 1 : null,
    'outdoor' => isset($_GET['outdoor']) ? 1 : null
];
$sortBy = $_GET['sort'] ?? '';
$searchQuery = $_GET['search'] ?? '';

try {
    $columnCheck = $pdo->query("SHOW COLUMNS FROM cafe");
    $existingColumns = $columnCheck->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('servis', $existingColumns)) {
        $pdo->exec("ALTER TABLE cafe ADD COLUMN servis VARCHAR(50) DEFAULT 'both'");
    } else {
        // Update servis values to ensure they're consistent
        // This will help standardize the service values in the database
        $pdo->exec("UPDATE cafe SET servis = 'both' WHERE servis IS NULL OR servis = ''");
        $pdo->exec("UPDATE cafe SET servis = 'dine-in' WHERE servis LIKE '%dine%' AND servis NOT LIKE '%take%'");
        $pdo->exec("UPDATE cafe SET servis = 'takeaway' WHERE servis LIKE '%take%' AND servis NOT LIKE '%dine%'");
        $pdo->exec("UPDATE cafe SET servis = 'both' WHERE (servis LIKE '%dine%' AND servis LIKE '%take%') OR servis = 'both'");
    }
    $facilityColumns = ['wifi', 'parkir', 'smoking_area', 'outdoor'];
    foreach ($facilityColumns as $column) {
        if (!in_array($column, $existingColumns)) {
            $pdo->exec("ALTER TABLE cafe ADD COLUMN $column TINYINT(1) DEFAULT 0");
        }
    }
    $categories = getAllCategories($pdo);
    $cafes = getCafes($pdo, $filters, $searchQuery, $sortBy);
} catch (PDOException $e) {
    error_log("Database setup error: " . $e->getMessage());
    $categories = [];
    $cafes = [];
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rekomendasi Cafe</title>
    <!-- Load Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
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
        
        .custom-title {
            margin-top: 50px; /* Atur sesuai kebutuhan */
        }


        /* Enhanced CSS for t2.php */
        .row {
            margin-top: 40px;
        }

        .cafe-card {
            display: flex;
            flex-direction: column;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 12px 24px rgba(0, 0, 0, 0.12);
            background-color: #fff;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            height: 100%;
        }

        .cafe-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 18px 36px rgba(0, 0, 0, 0.15);
        }

        .cafe-image {
            height: 220px;
            object-fit: cover;
            width: 100%;
            transition: all 0.3s ease;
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

        .cafe-card:hover .cafe-image {
            filter: brightness(1.05);
        }

        .cafe-details {
            padding: 24px;
            flex-grow: 1;
            display: flex;
            flex-direction: column;
            position: relative;
            min-height: 280px;
            padding-bottom: 70px; /* Make room for the button at bottom */
        }

        .cafe-title {
            font-weight: 700;
            font-size: 1.5rem;
            margin-bottom: 12px;
            color: #333;
            text-overflow: ellipsis;
            overflow: hidden;
            display: -webkit-box;
            -webkit-box-orient: vertical;
            line-height: 1.3;
        }

        .cafe-info {
            margin-bottom: 12px;
            display: flex;
            align-items: flex-start;
            gap: 10px;
        }

        .cafe-info i {
            width: 20px;
            color: #6a1b9a;
            margin-top: 3px;
        }

        .cafe-info span {
            flex: 1;
            line-height: 1.4;
            color: #4a4a4a;
        }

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
            position: absolute;
            bottom: 24px;
            left: 24px;
            right: 24px;
            text-align: center;
        }

        .btn-detail:hover {
            background-color: #5a1687;
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(106, 27, 154, 0.3);
        }

        .no-results {
            text-align: center;
            padding: 50px 20px;
            background-color: #f8f9fa;
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.05);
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

        .me-2 {
            margin-right: 0.5rem;
        }

        .mt-3 {
            margin-top: 1rem;
        }

        .mb-4 {
            margin-bottom: 1.5rem;
        }

        .metrics {
            display: flex;
            gap: 1rem;
            margin: 1rem 0;
            padding: 0.5rem;
            background: #f8f9fa;
            border-radius: 10px;
        }

        .metric-item {
            flex: 1;
            text-align: center;
            padding: 0.5rem;
        }

        .metric-value {
            font-size: 1.2rem;
            font-weight: 700;
            color: var(--primary-color);
        }

        .metric-label {
            font-size: 0.8rem;
            color: #666;
        }

        .btn-detail {
            background: var(--primary-color);
            color: white;
            border-radius: 15px;
            padding: 0.8rem;
            transition: all 0.3s ease;
            margin-top: auto;
        }

        .btn-detail:hover {
            background: var(--secondary-color);
            color: white;
            transform: translateY(-2px);
        }

        .amenities {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
            margin: 1rem 0;
        }

        .amenity-badge {
            background: #f0f0f0;
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
            font-size: 0.8rem;
            display: flex;
            align-items: center;
            gap: 0.3rem;
        }

        .filter-section {
            background: white;
            padding: 2rem;
            border-radius: 20px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            margin-bottom: 2rem;
        }

        .filter-card {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: 0 4px 10px rgba(0,0,0,0.05);
            margin-bottom: 1rem;
            font-size: 0.8rem;
        }

        .filter-title {
            font-weight: 600;
            color: var(--primary-color);
            margin-bottom: 1rem;
            border-bottom: 2px solid #f0f0f0;
            padding-bottom: 0.5rem;
        }

        .form-check-input:checked {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }

        .form-label {
            font-weight: 500;
        }

        .range-values {
            display: flex;
            justify-content: space-between;
            margin-top: 0.5rem;
        }

        .btn-apply {
            background: var(--primary-color);
            color: white;
            border-radius: 10px;
            padding: 0.8rem 2rem;
            transition: all 0.3s ease;
            font-weight: 600;
        }

        .btn-apply:hover {
            background: var(--secondary-color);
            transform: translateY(-2px);
        }

        .btn-reset {
            background: #f0f0f0;
            color: #333;
            border-radius: 10px;
            padding: 0.8rem 2rem;
            transition: all 0.3s ease;
            font-weight: 600;
        }

        .btn-reset:hover {
            background: #e0e0e0;
        }

        .active-filters {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
            margin-bottom: 1rem;
        }

        .active-filter {
            background: var(--primary-color);
            color: white;
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
            font-size: 0.8rem;
            display: flex;
            align-items: center;
            gap: 0.3rem;
        }

        .active-filter i {
            cursor: pointer;
        }

        .service-option {
            border: 2px solid #f0f0f0;
            border-radius: 10px;
            padding: 1rem;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-bottom: 1rem;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }

        .service-option.active {
            border-color: var(--primary-color);
            
        }

        .service-option i {
            font-size: 2rem;
            color: var(--primary-color);
            margin-bottom: 0.5rem;
        }

        .service-option:hover {
            border-color: var(--primary-color);
            transform: translateY(-2px);
        }

        /* Special styling for range inputs */
        input[type="range"] {
            width: 100%;
            height: 8px;
            border-radius: 5px;
            background: #f0f0f0;
            outline: none;
        }

        input[type="range"]::-webkit-slider-thumb {
            -webkit-appearance: none;
            appearance: none;
            width: 20px;
            height: 20px;
            border-radius: 50%;
            background: var(--primary-color);
            cursor: pointer;
        }

        input[type="range"]::-moz-range-thumb {
            width: 20px;
            height: 20px;
            border-radius: 50%;
            background: var(--primary-color);
            cursor: pointer;
        }

        /* Search bar styling */
        .search-box {
            position: relative;
            margin-bottom: 1rem;
        }
        
        .search-box input {
            border-radius: 30px;
            padding-left: 3rem;
            padding-right: 3rem;
            border: 2px solid #f0f0f0;
            box-shadow: 0 4px 10px rgba(0,0,0,0.05);
            height: 50px;
            font-size: 0.9rem;
        }
        
        .search-box input:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.25rem rgba(106, 27, 154, 0.25);
        }
        
        .search-icon {
            position: absolute;
            left: 15px;
            top: 15px;
            color: var(--primary-color);
        }
        
        .search-button {
            position: absolute;
            right: 10px;
            top: 8px;
            padding: 0.6rem 1.2rem;
            border-radius: 20px;
            background: var(--primary-color);
            color: white;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .search-button:hover {
            background: var(--secondary-color);
            transform: translateY(-2px);
        }

        /* Pagination styling */
        .pagination .page-item .page-link {
            color: var(--primary-color);
            border-radius: 10px;
            margin: 0 3px;
        }
        
        .pagination .page-item.active .page-link {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
            color: white;
        }

        /* Skeleton loader for cards */
        .skeleton {
            background: linear-gradient(90deg, #f0f0f0 25%, #e0e0e0 50%, #f0f0f0 75%);
            background-size: 200% 100%;
            animation: loading 1.5s infinite;
            border-radius: 10px;
            height: 100%;
        }
        
        @keyframes loading {
            0% {
                background-position: 200% 0;
            }
            100% {
                background-position: -200% 0;
            }
        }

        /* No results found styling */
        .no-results {
            text-align: center;
            padding: 3rem;
            background: white;
            border-radius: 20px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
        }
        
        .no-results i {
            font-size: 5rem;
            color: var(--primary-color);
            margin-bottom: 1rem;
        }
        
        .no-results h4 {
            color: var(--primary-color);
            margin-bottom: 1rem;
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
                        <a class="nav-link" href="top_rated.php">
                            <i class="fas fa-star"></i>Top Rated
                        </a>
                    </li>
                    <!--
                    <li class="nav-item">
                        <a class="nav-link" href="#">
                            <i class="fas fa-heart"></i>Favorit
                        </a>
                    </li>
                    -->
                    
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

    <div class="container mt-5 pt-5">
        <h1 class="mb-4 text-center custom-title">Temukan Cafe Favoritmu</h1>


        <div class="row">
            <!-- Filter sidebar -->
            <div class="col-lg-3 mb-4">
                <form action="" method="GET" id="filterForm">
                    <input type="hidden" name="search" value="<?= htmlspecialchars($searchQuery) ?>">
                    <input type="hidden" name="sort" value="<?= htmlspecialchars($sortBy) ?>">
                    
                    <!-- Rating filter -->
                    <div class="filter-card">
                        <h5 class="filter-title">Rating Minimal</h5>
                        <div class="mb-3">
                            <input type="range" class="form-range" min="1" max="5" step="0.5" id="minRating" name="min_rating" 
                                   value="<?= $filters['min_rating'] ?? 1 ?>" oninput="updateRatingValue(this.value)">
                            <div class="range-values">
                                <span>1</span>
                                <span id="ratingValue"><?= $filters['min_rating'] ?? 1 ?></span>
                                <span>5</span>
                            </div>
                        </div>
                    </div>

                    <!-- Price range filter -->
                    <div class="filter-card">
                        <h5 class="filter-title">Range Harga</h5>
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="radio" name="price_range" id="priceAll" value="" 
                                   <?= empty($filters['price_range']) ? 'checked' : '' ?>>
                            <label class="form-check-label" for="priceAll">
                                Semua Harga
                            </label>
                        </div>
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="radio" name="price_range" id="priceLow" value="low" 
                                   <?= ($filters['price_range'] === 'low') ? 'checked' : '' ?>>
                            <label class="form-check-label" for="priceLow">
                                Ekonomis (< Rp 25.000)
                            </label>
                        </div>
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="radio" name="price_range" id="priceMedium" value="medium" 
                                   <?= ($filters['price_range'] === 'medium') ? 'checked' : '' ?>>
                            <label class="form-check-label" for="priceMedium">
                                Menengah (Rp 25.000 - Rp 50.000)
                            </label>
                        </div>
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="radio" name="price_range" id="priceHigh" value="high" 
                                   <?= ($filters['price_range'] === 'high') ? 'checked' : '' ?>>
                            <label class="form-check-label" for="priceHigh">
                                Premium (> Rp 50.000)
                            </label>
                        </div>
                        
                        <div class="mt-3">
                            <label for="maxPrice" class="form-label">Harga Maksimal (dalam ribu rupiah)</label>
                            <input type="range" class="form-range" min="10" max="200" step="10" id="maxPrice" name="max_price" 
                                   value="<?= $filters['max_price'] ?? 200 ?>" oninput="updatePriceValue(this.value)">
                            <div class="range-values">
                                <span>10K</span>
                                <span id="priceValue">Rp <?= number_format($filters['max_price'] ?? 200, 0, ',', '.') ?>K</span>
                                <span>200K</span>
                            </div>
                        </div>
                    </div>

                    <!-- Category filter -->
                    <div class="filter-card">
                        <h5 class="filter-title">Kategori</h5>
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="radio" name="category" id="categoryAll" value="" 
                                   <?= empty($filters['category']) ? 'checked' : '' ?>>
                            <label class="form-check-label" for="categoryAll">
                                Semua Kategori
                            </label>
                        </div>
                        <?php foreach ($categories as $category): ?>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="radio" name="category" 
                                       id="category<?= htmlspecialchars(str_replace(' ', '', $category)) ?>" 
                                       value="<?= htmlspecialchars($category) ?>" 
                                       <?= ($filters['category'] === $category) ? 'checked' : '' ?>>
                                <label class="form-check-label" for="category<?= htmlspecialchars(str_replace(' ', '', $category)) ?>">
                                    <?= htmlspecialchars($category) ?>
                                </label>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Service Type filter  -->
                    <!-- Service Type filter dengan perbaikan -->
                    <div class="filter-card">
                        <h5 class="filter-title">Jenis Layanan</h5>
                        <div class="row">
                            <div class="col-6">
                                <div class="service-option <?= ($filters['service_type'] === 'dine-in') ? 'active' : '' ?>"
                                    onclick="selectService('dine-in')">
                                    <i class="fas fa-utensils"></i>
                                    <div>Dine-in</div>
                                    <input type="radio" name="service_type" id="serviceDine-in" value="dine-in"
                                            <?= ($filters['service_type'] === 'dine-in') ? 'checked' : '' ?> class="d-none">
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="service-option <?= ($filters['service_type'] === 'takeaway') ? 'active' : '' ?>"
                                    onclick="selectService('takeaway')">
                                    <i class="fas fa-shopping-bag"></i>
                                    <div>Takeaway</div>
                                    <input type="radio" name="service_type" id="serviceTakeaway" value="takeaway"
                                            <?= ($filters['service_type'] === 'takeaway') ? 'checked' : '' ?> class="d-none">
                                </div>
                            </div>
                            <div class="col-12">
                                <div class="service-option <?= ($filters['service_type'] === 'both') ? 'active' : '' ?>"
                                    onclick="selectService('both')">
                                    <i class="fas fa-store"></i>
                                    <div>Dine-in & Takeaway</div>
                                    <input type="radio" name="service_type" id="serviceBoth" value="both"
                                            <?= ($filters['service_type'] === 'both') ? 'checked' : '' ?> class="d-none">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Minimal Reviews filter -->
                    <div class="filter-card">
                                    <h5 class="filter-title">Jumlah Ulasan Minimal</h5>
                                    <div class="mb-3">
                                        <input type="range" class="form-range" min="0" max="1000" step="50" id="minReviews" name="min_reviews" 
                                            value="<?= $filters['min_reviews'] ?? 0 ?>" oninput="updateReviewsValue(this.value)">
                                        <div class="range-values">
                                            <span>0</span>
                                            <span id="reviewsValue"><?= $filters['min_reviews'] ?? 0 ?></span>
                                            <span>1000+</span>
                                        </div>
                                    </div>
                                    </div>

                                    <!-- Amenities filter -->
                                    <div class="filter-card">
                                    <h5 class="filter-title">Fasilitas</h5>
                                    <div class="form-check mb-2">
                                        <input class="form-check-input" type="checkbox" id="wifi" name="wifi" value="1" 
                                            <?= !empty($filters['wifi']) ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="wifi">
                                            <i class="fas fa-wifi me-2"></i> WiFi Gratis
                                        </label>
                                    </div>
                                    <div class="form-check mb-2">
                                        <input class="form-check-input" type="checkbox" id="parkir" name="parkir" value="1" 
                                            <?= !empty($filters['parkir']) ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="parkir">
                                            <i class="fas fa-parking me-2"></i> Area Parkir
                                        </label>
                                    </div>
                                    <div class="form-check mb-2">
                                        <input class="form-check-input" type="checkbox" id="smoking_area" name="smoking_area" value="1" 
                                            <?= !empty($filters['smoking_area']) ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="smoking_area">
                                            <i class="fas fa-smoking me-2"></i> Area Merokok
                                        </label>
                                    </div>
                                    <div class="form-check mb-2">
                                        <input class="form-check-input" type="checkbox" id="outdoor" name="outdoor" value="1" 
                                            <?= !empty($filters['outdoor']) ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="outdoor">
                                            <i class="fas fa-tree me-2"></i> Area Outdoor
                                        </label>
                                    </div>
                                    </div>

                                    <!-- Filter action buttons -->
                                    <div class="mt-4 d-grid gap-2">
                                    <button type="submit" class="btn btn-apply">
                                        <i class="fas fa-filter me-2"></i>Cari Rekomendasi
                                    </button>
                                    <a href="jelajah2.php" class="btn btn-reset">
                                        <i class="fas fa-sync-alt me-2"></i>Reset 
                                    </a>
                                </div>
                            </form>
                        </div>

<!-- Cafe list -->
<div class="col-lg-9">
<!-- Search box for main content -->
<div class="search-box mb-4">
    <form action="" method="GET">
        <?php
        // Preserve all existing GET parameters except search
        foreach ($_GET as $key => $value) {
            if ($key !== 'search' && !empty($value)) {
                echo '<input type="hidden" name="' . htmlspecialchars($key) . '" value="' . htmlspecialchars($value) . '">';
            }
        }
        ?>
        <div class="position-relative">
            <i class="fas fa-search search-icon"></i>
            <input type="text" class="form-control form-control-lg" placeholder="Cari nama cafe atau lokasi..." name="search" value="<?= htmlspecialchars($searchQuery) ?>">
            <button type="submit" class="btn search-button">Cari</button>
        </div>
    </form>
</div>

<!-- Active filters display -->
<?php if (!empty(array_filter($filters))): ?>
<div class="active-filters mb-4">
    <div class="d-flex align-items-center me-2">
        <strong>Filter Aktif:</strong>
    </div>
    <?php if (!empty($filters['min_rating'])): ?>
    <div class="active-filter">
        <span>Rating ≥ <?= $filters['min_rating'] ?></span>
        <a href="<?= removeFilterFromUrl('min_rating') ?>" class="text-white ms-1"><i class="fas fa-times-circle"></i></a>
    </div>
    <?php endif; ?>
    
    <?php if (!empty($filters['price_range'])): ?>
    <div class="active-filter">
        <span>
            <?php 
            switch($filters['price_range']) {
                case 'low': echo 'Ekonomis'; break;
                case 'medium': echo 'Menengah'; break;
                case 'high': echo 'Premium'; break;
            }
            ?>
        </span>
        <a href="<?= removeFilterFromUrl('price_range') ?>" class="text-white ms-1"><i class="fas fa-times-circle"></i></a>
    </div>
    <?php endif; ?>
    
    <?php if (!empty($filters['max_price'])): ?>
    <div class="active-filter">
        <span>Maks. Rp <?= number_format($filters['max_price'], 0, ',', '.') ?>K</span>
        <a href="<?= removeFilterFromUrl('max_price') ?>" class="text-white ms-1"><i class="fas fa-times-circle"></i></a>
    </div>
    <?php endif; ?>
    
    <?php if (!empty($filters['category'])): ?>
    <div class="active-filter">
        <span><?= htmlspecialchars($filters['category']) ?></span>
        <a href="<?= removeFilterFromUrl('category') ?>" class="text-white ms-1"><i class="fas fa-times-circle"></i></a>
    </div>
    <?php endif; ?>
    
    <!-- Tampilan filter aktif -->
    <?php if (!empty($filters['service_type'])): ?>
    <div class="active-filter">
        <span>
            <?php 
            switch($filters['service_type']) {
                case 'dine-in': echo 'Dine-in'; break;
                case 'takeaway': echo 'Takeaway'; break;
                case 'both': echo 'Dine-in & Takeaway'; break;
            }
            ?>
        </span>
        <a href="<?= removeFilterFromUrl('service_type') ?>" class="text-white ms-1"><i class="fas fa-times-circle"></i></a>
    </div>
    <?php endif; ?>
    
    <?php if (!empty($filters['min_reviews'])): ?>
    <div class="active-filter">
        <span>Min <?= $filters['min_reviews'] ?> ulasan</span>
        <a href="<?= removeFilterFromUrl('min_reviews') ?>" class="text-white ms-1"><i class="fas fa-times-circle"></i></a>
    </div>
    <?php endif; ?>
    
    <?php 
    $amenities = [
        'wifi' => 'WiFi Gratis',
        'parkir' => 'Area Parkir',
        'smoking_area' => 'Area Merokok',
        'outdoor' => 'Area Outdoor'
    ];
    
    foreach ($amenities as $key => $label):
        if (!empty($filters[$key])):
    ?>
    <div class="active-filter">
        <span><?= $label ?></span>
        <a href="<?= removeFilterFromUrl($key) ?>" class="text-white ms-1"><i class="fas fa-times-circle"></i></a>
    </div>
    <?php 
        endif;
    endforeach;
    ?>
</div>
<?php endif; ?>

<!-- Sort options -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
       <!-- 
        <strong>Menampilkan <?= count($cafes) ?> cafe</strong>
        -->
    </div>
    <div class="d-flex align-items-center">
        <!--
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
        -->
    </div>
</div>

<!-- Cafe cards -->
<div class="row">
    <?php if (empty($cafes)): ?>
    <div class="col-12">
        <div class="no-results">
            <i class="fas fa-search"></i>
            <h4>Tidak ada cafe yang sesuai dengan kriteria pencarian Anda</h4>
            <p>Coba ubah filter atau kata kunci pencarian Anda</p>
            <a href="jelajah2.php" class="btn btn-apply mt-3">
                <i class="fas fa-sync-alt me-2"></i>Reset Semua Filter
            </a>
        </div>
    </div>
    <?php else: ?>
    <?php foreach ($cafes as $cafe): ?>
    <div class="col-md-6 col-lg-6 mb-4">
        <div class="cafe-card">
            <img src="<?= htmlspecialchars($cafe['gambar'] ?? '../assets/images/default-cafe.jpg') ?>" alt="<?= htmlspecialchars($cafe['nama_kafe']) ?>" class="cafe-image">

        <div class="cafe-status-badge <?php echo $cafe['status'] == 'Buka' ? 'status-buka' : 'status-tutup'; ?>">
                            <?php echo htmlspecialchars($cafe['status'] ?? 'Unknown'); ?>
                        </div>
            <div class="cafe-details">
                <h5 class="cafe-title"><?= htmlspecialchars($cafe['nama_kafe']) ?></h5>
                
                <div class="cafe-info">
                    <i class="fas fa-map-marker-alt"></i>
                    <span><?= htmlspecialchars($cafe['alamat']) ?></span>
                </div>
                
                <div class="metrics">
                    <div class="metric-item">
                        <div class="metric-value">
                            <i class="fas fa-star" style="color: #FFD700;"></i> <?= number_format($cafe['rating'], 1) ?>
                        </div>
                        <div class="metric-label">Rating</div>
                    </div>
                    <div class="metric-item">
                        <div class="metric-value">
                            <i class="fas fa-comment" style="color: #4CAF50;"></i> <?= number_format($cafe['ulasan']) ?>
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
                
                <!-- Amenities -->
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
                </div>
                
                <a href="detail.php?id=<?= $cafe['id'] ?>" class="btn btn-detail mt-3">
                    <i class="fas fa-info-circle me-2"></i>Lihat Detail
                </a>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
    <?php endif; ?>
</div>

<!-- Pagination -->
<nav aria-label="Page navigation" class="mt-4">
    <ul class="pagination justify-content-center">
        <li class="page-item disabled">
            <a class="page-link" href="#" tabindex="-1">Previous</a>
        </li>
        <li class="page-item active"><a class="page-link" href="#">1</a></li>
        <li class="page-item"><a class="page-link" href="#">2</a></li>
        <li class="page-item"><a class="page-link" href="#">3</a></li>
        <li class="page-item">
            <a class="page-link" href="#">Next</a>
        </li>
    </ul>
</nav>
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

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Function to update rating value display
function updateRatingValue(val) {
    document.getElementById('ratingValue').textContent = val;
}

// Function to update price value display
function updatePriceValue(val) {
    document.getElementById('priceValue').textContent = 'Rp ' + new Intl.NumberFormat('id-ID').format(val) + 'K';
}

// Function to update reviews value display
function updateReviewsValue(val) {
    document.getElementById('reviewsValue').textContent = val;
}

// Function to handle service selection
function selectService(serviceType) {
    // Remove active class from all options
    document.querySelectorAll('.service-option').forEach(option => {
        option.classList.remove('active');
    });
    
    // Uncheck all radio inputs first
    document.querySelectorAll('input[name="service_type"]').forEach(radio => {
        radio.checked = false;
    });
    
    if (serviceType === 'all') {
        // If "Semua Layanan" is selected
        document.getElementById('serviceAll').checked = true;
    } else {
        // For "Dine-in" or "Takeaway", activate their options
        const selectedOption = document.querySelector(`.service-option[onclick="selectService('${serviceType}')"]`);
        if (selectedOption) {
            selectedOption.classList.add('active');
        }
        
        // Check the corresponding radio input
        const radioId = 'service' + serviceType.charAt(0).toUpperCase() + serviceType.slice(1);
        const radioInput = document.getElementById(radioId);
        if (radioInput) {
            radioInput.checked = true;
        }
    }
}

// Helper function to remove filter from URL
<?php
function removeFilterFromUrl($paramToRemove) {
    $params = $_GET;
    unset($params[$paramToRemove]);
    return '?' . http_build_query($params);
}
?>

// Apply smooth scroll behavior
document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function (e) {
        e.preventDefault();
        document.querySelector(this.getAttribute('href')).scrollIntoView({
            behavior: 'smooth'
        });
    });
});

// Fixed navbar behavior
window.addEventListener('scroll', function() {
    const navbar = document.querySelector('.navbar');
    if (window.scrollY > 100) {
        navbar.style.padding = '0.5rem 0';
        navbar.style.boxShadow = '0 2px 10px rgba(0,0,0,0.1)';
    } else {
        navbar.style.padding = '1rem 0';
        navbar.style.boxShadow = 'none';
    }
});

// Add animation to cafe cards
const observerOptions = {
    root: null,
    rootMargin: '0px',
    threshold: 0.1
};

const observer = new IntersectionObserver((entries, observer) => {
    entries.forEach(entry => {
        if (entry.isIntersecting) {
            entry.target.style.opacity = '1';
            entry.target.style.transform = 'translateY(0)';
            observer.unobserve(entry.target);
        }
    });
}, observerOptions);

document.querySelectorAll('.cafe-card').forEach(card => {
    card.style.opacity = '0';
    card.style.transform = 'translateY(20px)';
    card.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
    observer.observe(card);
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
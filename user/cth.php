<?php
session_start();
require_once '../db.php';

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
    echo "<p class='debug-info'><strong>Selected Service Type:</strong> " . 
         (empty($filters['service_type']) ? "Not selected" : htmlspecialchars($filters['service_type'])) . "</p>";
    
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
    echo "<p class='debug-info'><strong>SQL Query:</strong> " . htmlspecialchars($baseQuery) . 
         "<br><strong>Params:</strong> " . htmlspecialchars(print_r($params, true)) . "</p>";

    try {
        $stmt = $pdo->prepare($baseQuery);
        $stmt->execute($params);
        $cafes = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($cafes)) {
            echo "<p><em>Tidak ada cafe yang ditemukan dengan kriteria tersebut.</em></p>";
            return [];
        }

        $maxValues = getMaxValues($pdo);

        $userVector = getUserPreferenceVector($filters, $maxValues);

        echo "<h3>User Vector:</h3>";
        echo "<p>[" . implode(", ", array_map(function($v) { return number_format($v, 4); }, $userVector)) . "]</p>";

        // Debug for filters
        echo "<h3>Filter Values:</h3>";
        echo "<ul>";
        echo "<li>Min Rating: " . ($filters['min_rating'] ?? 'tidak diset') . "</li>";
        echo "<li>Price Range: " . ($filters['price_range'] ?? 'tidak diset') . " (Encoded: " . encodePriceRange($filters['price_range'] ?? '') . ")</li>";
        echo "<li>Category: " . ($filters['category'] ?? 'tidak diset') . "</li>";
        echo "<li>Service Type: " . ($filters['service_type'] ?? 'tidak diset') . " (Encoded: " . encodeServiceType($filters['service_type'] ?? '') . ")</li>";
        echo "<li>Min Reviews: " . ($filters['min_reviews'] ?? 'tidak diset') . " (Normalized: " . (($filters['min_reviews'] ?? 0) / $maxValues['ulasan_max']) * 3 . ")</li>";
        echo "</ul>";
        
        // List all unique service values in the database for debugging
        $serviceStmt = $pdo->query("SELECT DISTINCT servis FROM cafe");
        $uniqueServices = $serviceStmt->fetchAll(PDO::FETCH_COLUMN);
        echo "<p><strong>Unique service values in database:</strong> " . implode(", ", $uniqueServices) . "</p>";

        foreach ($cafes as &$cafe) {
            echo "<hr>";
            echo "<h4>Cafe: " . htmlspecialchars($cafe['nama_kafe']) . "</h4>";
            
            // Debug cafe raw data
            echo "<p>Raw Data: Rating = " . $cafe['rating'] . ", Harga = " . $cafe['harga'] . 
                 ", Kategori = " . $cafe['kategori'] . ", Servis = " . $cafe['servis'] . 
                 ", Ulasan = " . $cafe['ulasan'] . "</p>";
            
            // Debug encodings
            echo "<p>Encoded Price: " . encodePriceRange($cafe['harga']) . "</p>";
            echo "<p>Encoded Service: " . encodeServiceType($cafe['servis']) . "</p>";

            $cafeVector = getCafeVector($cafe, $maxValues);
            echo "<p>Cafe Vector: [" . implode(", ", array_map(function($v) { return number_format($v, 4); }, $cafeVector)) . "]</p>";

            $dotProductValue = dotProduct($userVector, $cafeVector);
            echo "<p><strong>Perhitungan Dot Product User × Cafe:</strong><br>";
            for ($i = 0; $i < count($userVector); $i++) {
                echo "($i) " . number_format($userVector[$i], 4) . " × " . number_format($cafeVector[$i], 4) . " = " . number_format($userVector[$i] * $cafeVector[$i], 4) . "<br>";
            }
            echo "Total Dot Product: " . number_format($dotProductValue, 4) . "</p>";

            $userMagnitude = magnitude($userVector);
            $cafeMagnitude = magnitude($cafeVector);
            echo "<p><strong>Perhitungan Magnitude:</strong><br>";
            echo "Magnitude User Vector: " . number_format($userMagnitude, 4) . "<br>";
            echo "Magnitude Cafe Vector: " . number_format($cafeMagnitude, 4) . "</p>";

            $similarity = cosineSimilarity($userVector, $cafeVector);
            $cafe['similarity_score'] = $similarity;

            echo "<p><strong>Hasil Final Cosine Similarity:</strong><br>";
            echo "Cosine Similarity = Dot Product / (Magnitude User × Magnitude Cafe)<br>";
            echo "Cosine Similarity = " . number_format($dotProductValue, 4) . " / (" . number_format($userMagnitude, 4) . " × " . number_format($cafeMagnitude, 4) . ")<br>";
            echo "Cosine Similarity = " . number_format($similarity, 4) . "</p>";
        }

        usort($cafes, function($a, $b) {
            return $b['similarity_score'] <=> $a['similarity_score'];
        });

        return $cafes;
    } catch (PDOException $e) {
        error_log("Database error: " . $e->getMessage());
        echo "<p><em>Terjadi kesalahan pada database.</em></p>";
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
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Rekomendasi Cafe</title>
<style>
    body { font-family: Arial, sans-serif; margin: 1rem; }
    table { border-collapse: collapse; width: 100%; }
    th, td { border: 1px solid #ccc; padding: 0.5rem; text-align: left; }
    th { background-color: #f8f8f8; }
    form > * { margin: 0.25rem 0.5rem 0.5rem 0; }
    .debug-info { background-color: #f5f5f5; padding: 10px; margin: 10px 0; border-radius: 5px; }
</style>
</head>
<body>
    <h1>Rekomendasi Cafe</h1>

    <form method="GET" action="">
        <input type="text" name="search" placeholder="Cari cafe..." value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
        <input type="number" name="min_rating" placeholder="Minimal Rating" step="0.1" min="0" max="5" value="<?= htmlspecialchars($_GET['min_rating'] ?? '') ?>">
        <select name="price_range">
            <option value="">Pilih Rentang Harga</option>
            <option value="low" <?= (isset($_GET['price_range']) && $_GET['price_range'] === 'low') ? 'selected' : '' ?>>Rendah</option>
            <option value="medium" <?= (isset($_GET['price_range']) && $_GET['price_range'] === 'medium') ? 'selected' : '' ?>>Sedang</option>
            <option value="high" <?= (isset($_GET['price_range']) && $_GET['price_range'] === 'high') ? 'selected' : '' ?>>Tinggi</option>
        </select>
        <select name="category">
            <option value="">Pilih Kategori</option>
            <?php foreach ($categories as $cat): ?>
                <option value="<?= htmlspecialchars($cat) ?>" <?= (isset($_GET['category']) && $_GET['category'] === $cat) ? 'selected' : '' ?>><?= htmlspecialchars($cat) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="service_type">
            <option value="">Pilih Jenis Layanan</option>
            <option value="dine-in" <?= (isset($_GET['service_type']) && $_GET['service_type'] === 'dine-in') ? 'selected' : '' ?>>Dine-in</option>
            <option value="takeaway" <?= (isset($_GET['service_type']) && $_GET['service_type'] === 'takeaway') ? 'selected' : '' ?>>Takeaway</option>
            <option value="both" <?= (isset($_GET['service_type']) && $_GET['service_type'] === 'both') ? 'selected' : '' ?>>Semua Layanan</option>
        </select>
        <input type="number" name="min_reviews" placeholder="Minimal Ulasan" value="<?= htmlspecialchars($_GET['min_reviews'] ?? '') ?>">
        <label><input type="checkbox" name="wifi" value="1" <?= isset($_GET['wifi']) ? 'checked' : '' ?>> WiFi</label>
        <label><input type="checkbox" name="parkir" value="1" <?= isset($_GET['parkir']) ? 'checked' : '' ?>> Parkir</label>
        <label><input type="checkbox" name="smoking_area" value="1" <?= isset($_GET['smoking_area']) ? 'checked' : '' ?>> Smoking Area</label>
        <label><input type="checkbox" name="outdoor" value="1" <?= isset($_GET['outdoor']) ? 'checked' : '' ?>> Outdoor</label>
        <br>
        <button type="submit">Cari</button>
        <button type="button" onclick="window.location.href='<?= strtok($_SERVER["REQUEST_URI"], '?') ?>'">Reset</button>
    </form>

    <h2>Hasil Rekomendasi</h2>
    <table>
        <thead>
            <tr>
                <th>Nama Cafe</th>
                <th>Rating</th>
                <th>Harga</th>
                <th>Kategori</th>
                <th>Servis</th>
                <th>Ulasan</th>
                <th>Similarity Score</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($cafes)): ?>
                <?php foreach ($cafes as $cafe): ?>
                    <tr>
                        <td><?= htmlspecialchars($cafe['nama_kafe']) ?></td>
                        <td><?= htmlspecialchars($cafe['rating']) ?></td>
                        <td><?= htmlspecialchars($cafe['harga']) ?></td>
                        <td><?= htmlspecialchars($cafe['kategori']) ?></td>
                        <td><?= htmlspecialchars($cafe['servis']) ?></td>
                        <td><?= htmlspecialchars($cafe['ulasan']) ?></td>
                        <td><?= number_format($cafe['similarity_score'], 4) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="7">Tidak ada cafe yang ditemukan.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</body>
</html>
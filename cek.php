<?php
// Fungsi untuk menghitung dot product antara dua vektor dengan detail
function dotProductDetailed($vector1, $vector2, $label = "") {
    echo "<h4>Perhitungan Dot Product $label</h4>";
    echo "<pre>";
    
    $result = 0;
    for ($i = 0; $i < count($vector1); $i++) {
        $product = $vector1[$i] * $vector2[$i];
        echo "($i) $vector1[$i] × $vector2[$i] = " . round($product, 4) . "\n";
        $result += $product;
    }
    
    echo "Total Dot Product: " . round($result, 4);
    echo "</pre>";
    
    return $result;
}

// Fungsi untuk menghitung magnitude (panjang) dari sebuah vektor dengan detail
function magnitudeDetailed($vector, $label = "") {
    echo "<h4>Perhitungan Magnitude $label</h4>";
    echo "<pre>";
    
    $sumOfSquares = 0;
    for ($i = 0; $i < count($vector); $i++) {
        $square = pow($vector[$i], 2);
        echo "($i) $vector[$i]² = " . round($square, 4) . "\n";
        $sumOfSquares += $square;
    }
    
    echo "Sum of Squares: " . round($sumOfSquares, 4) . "\n";
    $magnitude = sqrt($sumOfSquares);
    echo "Magnitude (√Sum): " . round($magnitude, 4);
    echo "</pre>";
    
    return $magnitude;
}

// Fungsi untuk menghitung cosine similarity antara dua vektor dengan detail lengkap
function cosineSimilarityDetailed($vector1, $vector2, $cafeName = "") {
    echo "<h3>Perhitungan Cosine Similarity untuk $cafeName</h3>";
    
    // Tampilkan vektor input
    echo "<h4>Vektor Input:</h4>";
    echo "<pre>";
    echo "User Vector: [" . implode(", ", array_map(function($val) { return round($val, 4); }, $vector1)) . "]\n";
    echo "Cafe Vector: [" . implode(", ", array_map(function($val) { return round($val, 4); }, $vector2)) . "]";
    echo "</pre>";
    
    // Hitung dot product dengan detail
    $dotProduct = dotProductDetailed($vector1, $vector2, "User × Cafe");
    
    // Hitung magnitude dengan detail
    $magnitude1 = magnitudeDetailed($vector1, "User Vector");
    $magnitude2 = magnitudeDetailed($vector2, "Cafe Vector");
    
    // Hindari pembagian dengan nol
    if ($magnitude1 == 0 || $magnitude2 == 0) {
        echo "<p>Salah satu magnitude adalah 0, cosine similarity = 0</p>";
        return 0;
    }
    
    // Hitung cosine similarity
    $similarity = $dotProduct / ($magnitude1 * $magnitude2);
    
    echo "<h4>Hasil Final Cosine Similarity</h4>";
    echo "<pre>";
    echo "Cosine Similarity = Dot Product / (Magnitude User × Magnitude Cafe)";
    echo "\nCosine Similarity = " . round($dotProduct, 4) . " / (" . round($magnitude1, 4) . " × " . round($magnitude2, 4) . ")";
    echo "\nCosine Similarity = " . round($dotProduct, 4) . " / " . round($magnitude1 * $magnitude2, 4);
    echo "\nCosine Similarity = " . round($similarity, 4);
    echo "</pre>";
    
    return $similarity;
}

// Test vectors dari contoh Anda
$userVector = [1.6, 2, 1, 0, 0, 0, 3, 0.09, 1, 1, 1, 1];

// Vector kafe dari contoh Anda
$almamaterVector = [1.84, 2, 1, 0, 0, 0, 3, 1.0692, 1, 1, 1, 1];
$coldnbrewVector = [1.84, 2, 1, 0, 0, 0, 3, 0.3906, 1, 1, 1, 1];
$eastsideVector = [1.88, 2, 1, 0, 0, 0, 3, 0.5268, 1, 1, 1, 1];

// Hitung dan tampilkan hasil detail untuk semua kafe
$almamaterSimilarity = cosineSimilarityDetailed($userVector, $almamaterVector, "Almamater Coffee");
$coldnbrewSimilarity = cosineSimilarityDetailed($userVector, $coldnbrewVector, "Cold 'n Brew UNS");
$eastsideSimilarity = cosineSimilarityDetailed($userVector, $eastsideVector, "East Side Coffee");

// Tampilkan perbandingan hasil
echo "<h2>Perbandingan Hasil Cosine Similarity</h2>";
echo "<table border='1' cellpadding='5'>";
echo "<tr><th>Kafe</th><th>Hasil Perhitungan</th></tr>";
echo "<tr><td>Almamater Coffee</td><td>" . round($almamaterSimilarity, 4) . "</td></tr>";
echo "<tr><td>Cold 'n Brew UNS</td><td>" . round($coldnbrewSimilarity, 4) . "</td></tr>";
echo "<tr><td>East Side Coffee</td><td>" . round($eastsideSimilarity, 4) . "</td></tr>";
echo "</table>";
?>
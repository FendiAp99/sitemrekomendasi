<?php
session_start();
require_once '../db.php';

// Error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Check user session with session ID regeneration for security
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Fetch user data
try {
    $stmt = $pdo->prepare("SELECT name FROM users WHERE id = :id");
    $stmt->bindParam(':id', $_SESSION['user_id'], PDO::PARAM_INT);
    $stmt->execute();
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user) {
        // Redirect to login if user data is not found
        header('Location: login.php');
        exit;
    }
} catch (PDOException $e) {
    error_log('Database error: ' . $e->getMessage());
    header('Location: error.php?msg=database_error');
    exit;
}

// Validate cafe_id parameter
$cafeId = isset($_GET['cafe_id']) ? filter_var($_GET['cafe_id'], FILTER_VALIDATE_INT) : null;
if ($cafeId === false || $cafeId === null) {
    header('Location: jelajah2.php');
    exit;
}

// Fetch cafe details to display the name
try {
    $stmt = $pdo->prepare("SELECT nama_kafe FROM cafe WHERE id = :id");
    $stmt->bindParam(':id', $cafeId, PDO::PARAM_INT);
    $stmt->execute();
    $cafe = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$cafe) {
        header('Location: jelajah2.php');
        exit;
    }
} catch (PDOException $e) {
    error_log('Database error: ' . $e->getMessage());
    header('Location: error.php?msg=database_error');
    exit;
}

// Initialize variables
$error = '';
$success = '';

// Process review submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate and sanitize input
    $rating = filter_var($_POST['rating'], FILTER_VALIDATE_INT);
    $comment = trim($_POST['comment']);
    
    // Validate rating (1-5)
    if ($rating === false || $rating < 1 || $rating > 5) {
        $error = 'Silakan pilih rating antara 1 dan 5 bintang.';
    }
    // Validate comment
    elseif (empty($comment)) {
        $error = 'Komentar tidak boleh kosong.';
    }
    else {
        try {
            // Insert new review
            $stmt = $pdo->prepare("INSERT INTO reviews (cafe_id, user_id, rating, comment, created_at) VALUES (:cafe_id, :user_id, :rating, :comment, NOW())");
            $stmt->execute([
                'cafe_id' => $cafeId,
                'user_id' => $_SESSION['user_id'],
                'rating' => $rating,
                'comment' => $comment
            ]);
            
            // Update cafe's average rating and review count
            updateCafeRating($pdo, $cafeId);
            
            $success = 'Terima kasih! Ulasan Anda berhasil ditambahkan.';
            // Redirect to detail page after 2 seconds
            header("Refresh: 2; URL=detail.php?id=$cafeId");
        } catch (PDOException $e) {
            error_log('Database error: ' . $e->getMessage());
            $error = 'Gagal menambahkan ulasan. Silakan coba lagi.';
        }
    }
}

// Function to update cafe's average rating
function updateCafeRating($pdo, $cafeId) {
    try {
        // Calculate average rating
        $stmt = $pdo->prepare("SELECT AVG(rating) as avg_rating, COUNT(*) as total_reviews FROM reviews WHERE cafe_id = :cafe_id");
        $stmt->execute(['cafe_id' => $cafeId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Update cafe table
        if ($result && isset($result['avg_rating'])) {
            $avgRating = round($result['avg_rating'], 1); // Round to 1 decimal place
            $totalReviews = $result['total_reviews'];
            
            $updateStmt = $pdo->prepare("UPDATE cafe SET rating = :rating, ulasan = :ulasan WHERE id = :id");
            $updateStmt->execute([
                'rating' => $avgRating,
                'ulasan' => $totalReviews,
                'id' => $cafeId
            ]);
        }
    } catch (PDOException $e) {
        error_log('Error updating cafe rating: ' . $e->getMessage());
    }
}

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Ulasan - <?= htmlspecialchars($cafe['nama_kafe']) ?></title>
    <!-- Load Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Load Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css"
  integrity="sha512-9usAa10IRO0HhonpyAIVpjrylPvoDwiPUiKdWk5t3PyolY1cOd4DSE0Ga+ri4AuTroPR5aQvXU9xC6qOPnzFeg=="
  crossorigin="anonymous" referrerpolicy="no-referrer" />
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Custom CSS -->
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
            background-color: #f8f9fa;
            font-family: 'Poppins', sans-serif;
            /* Add padding for fixed navbar */
            padding-top: 76px; /* Match the height of your navbar */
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

        .review-container {
            background-color: #fff;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
            padding: 30px;
            margin-top: 30px;
            margin-bottom: 30px;
        }
        .review-heading {
            color: #8E44AD;
            margin-bottom: 20px;
            font-weight: 600;
        }
        .rating-selector {
            display: flex;
            flex-direction: row-reverse;
            justify-content: flex-end;
            margin-bottom: 20px;
        }
        .rating-selector input {
            display: none;
        }
        .rating-selector label {
            cursor: pointer;
            font-size: 30px;
            color: #ddd;
            transition: color 0.3s;
            margin: 0 5px;
        }
        .rating-selector input:checked ~ label,
        .rating-selector label:hover,
        .rating-selector label:hover ~ label {
            color: #FFD700;
        }
        .btn-primary {
            background-color: #8E44AD;
            border-color: #8E44AD;
            padding: 10px 20px;
            font-weight: 500;
        }
        .btn-primary:hover {
            background-color: #703688;
            border-color: #703688;
        }
        .btn-outline-secondary {
            color: #6c757d;
            border-color: #6c757d;
            padding: 10px 20px;
            font-weight: 500;
        }
        textarea {
            resize: none;
            border: 1px solid #ced4da;
            border-radius: 5px;
            padding: 15px;
        }
        .form-label {
            font-weight: 500;
            color: #495057;
        }
        .text-kafe {
            color: #8E44AD;
            font-weight: 600;
        }
        
        /* Responsive adjustments */
        @media (max-width: 768px) {
            body {
                padding-top: 68px; /* Slightly less padding for mobile */
            }
            
            .navbar-brand {
                font-size: 1.6rem;
            }
            
            .navbar-brand i {
                font-size: 1.8rem;
            }
            
            .review-container {
                padding: 20px;
                margin-top: 20px;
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
                        <a class="nav-link active" href="jelajah2.php">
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

    <!-- Main Content -->
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="review-container">
                    <h2 class="review-heading">
                        <i class="fas fa-edit me-2"></i>Tambah Ulasan
                    </h2>
                    <p class="mb-4">Untuk kafe <span class="text-kafe"><?= htmlspecialchars($cafe['nama_kafe']) ?></span></p>

                    <?php if (!empty($error)): ?>
                        <div class="alert alert-danger">
                            <i class="fas fa-exclamation-circle me-2"></i><?= $error ?>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($success)): ?>
                        <div class="alert alert-success">
                            <i class="fas fa-check-circle me-2"></i><?= $success ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST">
                        <div class="mb-4">
                            <label class="form-label">Beri Rating</label>
                            <div class="rating-selector">
                                <input type="radio" id="star5" name="rating" value="5">
                                <label for="star5" class="fas fa-star"></label>
                                <input type="radio" id="star4" name="rating" value="4">
                                <label for="star4" class="fas fa-star"></label>
                                <input type="radio" id="star3" name="rating" value="3">
                                <label for="star3" class="fas fa-star"></label>
                                <input type="radio" id="star2" name="rating" value="2">
                                <label for="star2" class="fas fa-star"></label>
                                <input type="radio" id="star1" name="rating" value="1">
                                <label for="star1" class="fas fa-star"></label>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label for="comment" class="form-label">Komentar Anda</label>
                            <textarea name="comment" id="comment" class="form-control" rows="5" placeholder="Bagikan pengalaman Anda di kafe ini..." required></textarea>
                        </div>

                        <div class="d-flex justify-content-between">
                            <a href="detail.php?id=<?= $cafeId ?>" class="btn btn-outline-secondary">
                                <i class="fas fa-arrow-left me-2"></i>Kembali
                            </a>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-paper-plane me-2"></i>Kirim Ulasan
                            </button>
                        </div>
                    </form>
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

    <!-- Bootstrap Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"
  integrity="sha384-w76AqPfDkMBDXo30jS1Sgez6pr3x5MlQ1ZAGC+nuZB+EYdgRZgiwxhTBTkF7CXvN"
  crossorigin="anonymous"></script>
    
    <!-- Script to handle navbar color change on scroll -->
    <script>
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
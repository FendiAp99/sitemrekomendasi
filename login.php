<?php
// Tambahkan error reporting di sini
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require 'db.php'; // Pastikan path ini benar

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $_POST['email'];
    $password = $_POST['password'];

    // Query untuk memeriksa kredensial user
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = :email");
    $stmt->execute(['email' => $email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    // Memeriksa apakah pengguna ada dan password benar
    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id']; // Menyimpan ID pengguna dalam session
        $_SESSION['role'] = $user['role']; // Menetapkan role pengguna dari database

        // Pengalihan berdasarkan role
        if ($user['role'] === 'admin') {
            header("Location: /mencobalagi/admin/admin_dashboard.php"); // Mengarahkan ke dashboard admin
        } else {
            header("Location: /mencobalagi/user/user_dashboard.php"); // Mengarahkan ke dashboard user
        }
        exit();
    } else {
        $error = "Email atau password salah!";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <title>Login User</title>
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .login-container {
            background-color: rgba(255, 255, 255, 0.9);
            border-radius: 15px;
            padding: 40px;
            max-width: 450px;
            width: 100%;
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.3);
            transition: transform 0.3s ease;
        }
        
        .login-container:hover {
            transform: translateY(-5px);
        }
        
        .login-header {
            text-align: center;
            margin-bottom: 30px;
            font-size: 2rem;
            align-items: center;
            gap: 10px;
        }
        
        .login-header h2 {
            color: #4a4a4a;
            font-weight: 600;
            margin-bottom: 5px;
        }
        
        .login-header p {
            color: #888;
            font-size: 16px;
        }
        
        .login-header i {
            font-size: 2.2rem;
            color: var(--accent-color);
            filter: drop-shadow(0 0 2px rgba(255, 255, 255, 0.5));
        }
        
        .form-control {
            border-radius: 10px;
            padding: 12px 15px;
            font-size: 16px;
            border: 1px solid #ddd;
            background-color: #f9f9f9;
        }
        
        .form-control:focus {
            box-shadow: 0 0 0 0.25rem rgba(102, 126, 234, 0.25);
            border-color: #667eea;
        }
        
        .form-label {
            font-weight: 500;
            color: #555;
        }
        
        .password-wrapper {
            position: relative;
        }
        
        .password-toggle {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #666;
            z-index: 10;
        }
        
        .btn-login {
            background: linear-gradient(to right, #667eea, #764ba2);
            border: none;
            color: white;
            padding: 12px;
            font-size: 16px;
            font-weight: 600;
            border-radius: 10px;
            letter-spacing: 0.5px;
            box-shadow: 0 4px 10px rgba(102, 126, 234, 0.4);
            transition: all 0.3s;
        }
        
        .btn-login:hover {
            background: linear-gradient(to right, #764ba2, #667eea);
            transform: translateY(-2px);
            box-shadow: 0 7px 14px rgba(102, 126, 234, 0.5);
        }
        
        .register-link {
            text-align: center;
            margin-top: 25px;
            font-size: 15px;
            color: #666;
        }
        
        .register-link a {
            color: #667eea;
            font-weight: 600;
            text-decoration: none;
            transition: color 0.3s;
        }
        
        .register-link a:hover {
            color: #764ba2;
            text-decoration: underline;
        }
        
        .alert {
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 20px;
            border: none;
            font-weight: 500;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
        }
        
        .alert-danger {
            background-color: #ffe0e3;
            color: #d63031;
        }
        
        .form-floating > .form-control {
            padding-top: 1.625rem;
            padding-bottom: 0.625rem;
            height: calc(3.5rem + 2px);
        }
        
        .form-floating > label {
            padding: 1rem 0.75rem;
        }
        
        .form-icon {
            position: absolute;
            left: 15px;
            top: 18px;
            color: #667eea;
        }
        
        .input-with-icon {
            padding-left: 45px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-5">
                <div class="login-container">
                    <div class="login-header">
                        <h2><i class="fas fa-coffee"></i>
                        Kafe Soc.</h2>
                        <p>Silakan masuk untuk melanjutkan</p>
                    </div>
                    
                    <?php if (isset($error)): ?>
                        <div class="alert alert-danger" role="alert">
                            <i class="fas fa-exclamation-circle me-2"></i>
                            <?php echo htmlspecialchars($error); ?>
                        </div>
                    <?php endif; ?>
                    
                    <form action="" method="POST">
                        <div class="mb-4 position-relative">
                            <label for="email" class="form-label">Email</label>
                            <div class="position-relative">
                                <i class="fas fa-envelope form-icon"></i>
                                <input type="email" class="form-control input-with-icon" id="email" name="email" required placeholder="Masukkan email Anda">
                            </div>
                        </div>
                        
                        <div class="mb-4">
                            <label for="password" class="form-label">Password</label>
                            <div class="password-wrapper position-relative">
                                <i class="fas fa-lock form-icon"></i>
                                <input type="password" class="form-control input-with-icon" id="password" name="password" required placeholder="Masukkan password Anda">
                                <span toggle="#password" class="password-toggle fa fa-eye-slash"></span>
                            </div>
                        </div>
                        
                        <div class="mb-4 form-check">
                            <input type="checkbox" class="form-check-input" id="rememberMe">
                            <label class="form-check-label" for="rememberMe">Ingat saya</label>
                            <a href="#" class="float-end text-decoration-none" style="color: #667eea;">Lupa password?</a>
                        </div>
                        
                        <button type="submit" class="btn btn-login w-100">Masuk</button>
                    </form>
                    
                    <div class="register-link">
                        Belum memiliki akun? <a href="register.php">Daftar sekarang</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Toggle password visibility
            const togglePassword = document.querySelector('.password-toggle');
            const password = document.querySelector('#password');
            
            togglePassword.addEventListener('click', function() {
                // Toggle type attribute
                const type = password.getAttribute('type') === 'password' ? 'text' : 'password';
                password.setAttribute('type', type);
                
                // Toggle icon
                this.classList.toggle('fa-eye');
                this.classList.toggle('fa-eye-slash');
            });
        });
    </script>
</body>
</html>
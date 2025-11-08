<?php
session_start();
require 'db.php'; // Pastikan path ini benar

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Ambil dan sanitasi input
    $name = htmlspecialchars(trim($_POST['name']));
    $email = htmlspecialchars(trim($_POST['email']));
    $password = trim($_POST['password']);
    $confirm_password = trim($_POST['confirm_password']);
    
    // Validasi password
    if ($password !== $confirm_password) {
        $error = "Password tidak cocok!";
    } 
    // Validasi kekuatan password
    elseif (strlen($password) < 8) {
        $error = "Password harus minimal 8 karakter!";
    }
    else {
        // Hash password
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        // Cek apakah email sudah terdaftar
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = :email");
        $stmt->execute(['email' => $email]);
        
        if ($stmt->rowCount() > 0) {
            $error = "Email sudah terdaftar!";
        } else {
            // Menyimpan data pengguna baru dengan role default 'user'
            $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role) VALUES (:name, :email, :password, 'user')");
            if ($stmt->execute(['name' => $name, 'email' => $email, 'password' => $hashed_password])) {
                $_SESSION['user_id'] = $pdo->lastInsertId(); // Simpan ID pengguna ke session
                $_SESSION['role'] = 'user'; // Set role ke 'user'
                
                // Redirect ke halaman sukses atau dashboard
                header("Location: /mencobalagi/user/user_dashboard.php"); // Ganti dengan halaman dashboard user
                exit();
            } else {
                $error = "Terjadi kesalahan, silakan coba lagi.";
            }
        }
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
    <title>Registrasi User</title>
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            padding: 20px 0;
        }
        
        .register-container {
            background-color: rgba(255, 255, 255, 0.9);
            border-radius: 15px;
            padding: 40px;
            max-width: 500px;
            width: 100%;
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.3);
            transition: transform 0.3s ease;
        }
        
        .register-container:hover {
            transform: translateY(-5px);
        }
        
        .register-header {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .register-header h2 {
            color: #4a4a4a;
            font-weight: 600;
            margin-bottom: 5px;
        }
        
        .register-header p {
            color: #888;
            font-size: 16px;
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
        
        .btn-register {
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
        
        .btn-register:hover {
            background: linear-gradient(to right, #764ba2, #667eea);
            transform: translateY(-2px);
            box-shadow: 0 7px 14px rgba(102, 126, 234, 0.5);
        }
        
        .login-link {
            text-align: center;
            margin-top: 25px;
            font-size: 15px;
            color: #666;
        }
        
        .login-link a {
            color: #667eea;
            font-weight: 600;
            text-decoration: none;
            transition: color 0.3s;
        }
        
        .login-link a:hover {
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
        
        .form-icon {
            position: absolute;
            left: 15px;
            top: 18px;
            color: #667eea;
        }
        
        .input-with-icon {
            padding-left: 45px;
        }
        
        .password-strength {
            height: 5px;
            margin-top: 10px;
            border-radius: 5px;
            transition: all 0.3s;
        }
        
        .strength-weak {
            background-color: #ff4757;
            width: 30%;
        }
        
        .strength-medium {
            background-color: #ffa502;
            width: 60%;
        }
        
        .strength-strong {
            background-color: #2ed573;
            width: 100%;
        }
        
        .strength-text {
            font-size: 12px;
            margin-top: 5px;
            text-align: right;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-6">
                <div class="register-container">
                    <div class="register-header">
                        <h2>Buat Akun Baru</h2>
                        <p>Silakan lengkapi data diri Anda</p>
                    </div>
                    
                    <?php if (isset($error)): ?>
                        <div class="alert alert-danger" role="alert">
                            <i class="fas fa-exclamation-circle me-2"></i>
                            <?php echo htmlspecialchars($error); ?>
                        </div>
                    <?php endif; ?>
                    
                    <form action="" method="POST" id="registrationForm">
                        <div class="mb-3 position-relative">
                            <label for="name" class="form-label">Nama Lengkap</label>
                            <div class="position-relative">
                                <i class="fas fa-user form-icon"></i>
                                <input type="text" class="form-control input-with-icon" id="name" name="name" required placeholder="Masukkan nama lengkap Anda" value="<?php echo isset($name) ? htmlspecialchars($name) : ''; ?>">
                            </div>
                        </div>
                        
                        <div class="mb-3 position-relative">
                            <label for="email" class="form-label">Email</label>
                            <div class="position-relative">
                                <i class="fas fa-envelope form-icon"></i>
                                <input type="email" class="form-control input-with-icon" id="email" name="email" required placeholder="Masukkan email aktif Anda" value="<?php echo isset($email) ? htmlspecialchars($email) : ''; ?>">
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="password" class="form-label">Password</label>
                            <div class="password-wrapper position-relative">
                                <i class="fas fa-lock form-icon"></i>
                                <input type="password" class="form-control input-with-icon" id="password" name="password" required placeholder="Minimal 8 karakter">
                                <span toggle="#password" class="password-toggle fa fa-eye-slash"></span>
                            </div>
                            <div class="password-strength" id="passwordStrength"></div>
                            <div class="strength-text" id="strengthText"></div>
                            <div class="form-text">Password harus minimal 8 karakter</div>
                        </div>
                        
                        <div class="mb-4">
                            <label for="confirm_password" class="form-label">Konfirmasi Password</label>
                            <div class="password-wrapper position-relative">
                                <i class="fas fa-lock form-icon"></i>
                                <input type="password" class="form-control input-with-icon" id="confirm_password" name="confirm_password" required placeholder="Ulangi password Anda">
                                <span toggle="#confirm_password" class="password-toggle fa fa-eye-slash"></span>
                            </div>
                            <div class="form-text" id="passwordMatch"></div>
                        </div>
                        
                        <div class="mb-3 form-check">
                            <input type="checkbox" class="form-check-input" id="termsCheck" required>
                            <label class="form-check-label" for="termsCheck">
                                Saya menyetujui <a href="#" class="text-decoration-none">syarat dan ketentuan</a> yang berlaku
                            </label>
                        </div>
                        
                        <button type="submit" class="btn btn-register w-100">Daftar Sekarang</button>
                    </form>
                    
                    <div class="login-link">
                        Sudah punya akun? <a href="login.php">Login di sini</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Toggle password visibility
            const togglePassword = document.querySelectorAll('.password-toggle');
            
            togglePassword.forEach(function(toggle) {
                toggle.addEventListener('click', function() {
                    const target = this.getAttribute('toggle');
                    const input = document.querySelector(target);
                    
                    // Toggle type attribute
                    const type = input.getAttribute('type') === 'password' ? 'text' : 'password';
                    input.setAttribute('type', type);
                    
                    // Toggle icon
                    this.classList.toggle('fa-eye');
                    this.classList.toggle('fa-eye-slash');
                });
            });
            
            // Password strength meter
            const passwordInput = document.getElementById('password');
            const strengthBar = document.getElementById('passwordStrength');
            const strengthText = document.getElementById('strengthText');
            
            passwordInput.addEventListener('input', function() {
                const password = this.value;
                let strength = 0;
                
                if (password.length >= 8) strength += 1;
                if (password.match(/[A-Z]/)) strength += 1;
                if (password.match(/[a-z]/)) strength += 1;
                if (password.match(/[0-9]/)) strength += 1;
                if (password.match(/[^A-Za-z0-9]/)) strength += 1;
                
                switch (strength) {
                    case 0:
                    case 1:
                        strengthBar.className = 'password-strength strength-weak';
                        strengthText.textContent = 'Lemah';
                        strengthText.style.color = '#ff4757';
                        break;
                    case 2:
                    case 3:
                        strengthBar.className = 'password-strength strength-medium';
                        strengthText.textContent = 'Sedang';
                        strengthText.style.color = '#ffa502';
                        break;
                    case 4:
                    case 5:
                        strengthBar.className = 'password-strength strength-strong';
                        strengthText.textContent = 'Kuat';
                        strengthText.style.color = '#2ed573';
                        break;
                }
            });
            
            // Password match checking
            const confirmPassword = document.getElementById('confirm_password');
            const passwordMatch = document.getElementById('passwordMatch');
            
            confirmPassword.addEventListener('input', function() {
                if (this.value === passwordInput.value) {
                    passwordMatch.textContent = 'Password cocok';
                    passwordMatch.style.color = '#2ed573';
                } else {
                    passwordMatch.textContent = 'Password tidak cocok';
                    passwordMatch.style.color = '#ff4757';
                }
            });
            
            // Form validation
            const registrationForm = document.getElementById('registrationForm');
            
            registrationForm.addEventListener('submit', function(event) {
                if (passwordInput.value !== confirmPassword.value) {
                    event.preventDefault();
                    alert('Password tidak cocok! Silakan periksa kembali password Anda.');
                }
                
                if (passwordInput.value.length < 8) {
                    event.preventDefault();
                    alert('Password harus minimal 8 karakter!');
                }
            });
        });
    </script>
</body>
</html>
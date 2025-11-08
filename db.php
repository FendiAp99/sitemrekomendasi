<?php
// db.php

// Cek jika konstanta sudah didefinisikan
if (!defined('PROJECT_ROOT')) {
    define('PROJECT_ROOT', dirname(__FILE__));
}

if (!defined('UPLOAD_PATH')) {
    define('UPLOAD_PATH', PROJECT_ROOT . '/uploads/');
}

if (!defined('UPLOAD_URL')) {
    define('UPLOAD_URL', '/uploads/');
}

// Pastikan direktori uploads ada
if (!file_exists(UPLOAD_PATH) && !mkdir(UPLOAD_PATH, 0777, true)) {
    die('Failed to create uploads directory');
}

// Database configuration
$db_config = [
    'host' => 'localhost',
    'dbname' => 'cobalagi',
    'username' => 'root',
    'password' => ''
];

try {
    $dsn = "mysql:host={$db_config['host']};dbname={$db_config['dbname']};charset=utf8mb4";
    $pdo = new PDO($dsn, $db_config['username'], $db_config['password']);
    
    // Set pengaturan PDO untuk keamanan dan debugging yang lebih baik
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
    
} catch (PDOException $e) {
    die("Koneksi database gagal: " . $e->getMessage());
}
?>
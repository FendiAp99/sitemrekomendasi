<?php
session_start();
session_destroy(); // Hancurkan sesi pengguna

// Redirect ke halaman beranda
header("Location: /mencobalagi/"); // Pastikan menggunakan path yang benar
exit();
?>

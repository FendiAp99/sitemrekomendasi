<?php
session_start();

// Hapus semua sesi
session_destroy();

// Redirect ke halaman index.php
header("Location: http://localhost/mencobalagi/index.php");
exit();
?>

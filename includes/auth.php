<?php
// Melindungi halaman agar tidak bisa diakses tanpa login.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

// Akun yang sudah dihapus/nonaktif langsung dikeluarkan
require_once __DIR__ . "/../config/app.php";
require_once __DIR__ . "/../config/database.php";
$cekAkun = $pdo->prepare("SELECT role FROM users WHERE id = ? AND password <> 'nonaktif'");
$cekAkun->execute([$_SESSION["user_id"]]);
$roleAkun = $cekAkun->fetchColumn();
if ($roleAkun === false) {
    $_SESSION = [];
    session_destroy();
    header("Location: " . BASE_URL . "/login.php");
    exit;
}
$_SESSION["role"] = $roleAkun;

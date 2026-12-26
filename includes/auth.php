<!-- bertugas melindungi halaman dashboard agar tidak bisa diakses tanpa login. -->
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

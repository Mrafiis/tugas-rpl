<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

// Hanya owner yang boleh menambahkan akun
if (($_SESSION["role"] ?? "") !== "owner") {
    http_response_code(403);
    exit("Akses ditolak.");
}

$success = "";
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nama = trim($_POST["nama"] ?? "");
    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";
    if ($nama === "" || $username === "" || $password === "") {
        $error = "Semua kolom wajib diisi.";
    } elseif (strlen($password) < 8) {
        $error = "Password minimal 8 karakter.";
    } else {
        // Periksa username
        $check = $pdo->prepare(
            "SELECT id FROM users WHERE username = ?"
        );
        $check->execute([$username]);
        if ($check->fetch()) {
            $error = "Username sudah digunakan.";
        } else {
            // Enkripsi password
            $hashedPassword = password_hash(
                $password,
                PASSWORD_DEFAULT
            );
            try {
                // Semua akun otomatis menjadi owner
                $insert = $pdo->prepare(
                    "INSERT INTO users
                    (nama, username, password, role)
                    VALUES (?, ?, ?, 'owner')"
                );
                $insert->execute([
                    $nama,
                    $username,
                    $hashedPassword
                ]);
                $success = "Akun Owner berhasil ditambahkan.";
            } catch (PDOException $e) {
                error_log($e->getMessage());
                $error = "Gagal menambahkan akun.";
            }
        }
    }
}

$pageTitle = "Manajemen Pengguna";

require_once "../includes/header.php";
require_once "../includes/sidebar.php";
?>

<main class="main-content">
    <div class="topbar">
        <div>
            <h2>Manajemen Pengguna</h2>
            <p>Kelola akun Owner Warung Bu Ros.</p>
        </div>
    </div>

    <div class="content-card">
        <h5 class="mb-4">Tambah Akun Owner</h5>
        <?php if ($success): ?>
            <div class="alert alert-success">
                <?= htmlspecialchars($success) ?>
            </div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-danger">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>
        <form method="POST">
            <div class="mb-3">
                <label class="form-label">
                    Nama Lengkap
                </label>
                <input type="text" name="nama" class="form-control" placeholder="Masukkan nama lengkap" required>
            </div>
            <div class="mb-3">
                <label class="form-label">
                    Username
                </label>
                <input type="text" name="username" class="form-control" placeholder="Masukkan username" required>
            </div>
            <div class="mb-4">
                <label class="form-label">
                    Password
                </label>
                <input type="password" name="password" class="form-control" minlength="8" placeholder="Minimal 8 karakter" required>
            </div>
            <button type="submit" class="btn btn-success">
                <i class="bi bi-person-plus"></i>
                Tambahkan Akun Owner
            </button>
        </form>
    </div>
</main>
<?php require_once "../includes/footer.php"; ?>

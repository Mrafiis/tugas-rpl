<?php
session_start();
require_once "config/database.php";
require_once "includes/kirim_wa.php";

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$error = "";
$sukses = false;

if (isset($_GET["ulang"])) {
    unset($_SESSION["reset_user_id"]);
    header("Location: lupa_password.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"] ?? "")) {
        http_response_code(403);
        exit("Permintaan tidak valid.");
    }

    // TAHAP 1: minta kode OTP
    if (isset($_POST["username"])) {
        $stmt = $pdo->prepare("SELECT id, no_hp FROM users WHERE username = ?");
        $stmt->execute([trim($_POST["username"])]);
        $user = $stmt->fetch();

        // 0 = tidak ditemukan. Tampilan tetap sama agar username tidak bisa ditebak.
        $_SESSION["reset_user_id"] = 0;

        if ($user && !empty($user["no_hp"])) {
            $_SESSION["reset_user_id"] = (int) $user["id"];

            // Jeda 60 detik supaya WA tidak di-spam
            $cek = $pdo->prepare(
                "SELECT 1 FROM password_resets
                 WHERE user_id = ? AND created_at > NOW() - INTERVAL 60 SECOND"
            );
            $cek->execute([$user["id"]]);

            if (!$cek->fetch()) {
                $otp = (string) random_int(100000, 999999);
                $pdo->prepare(
                    "REPLACE INTO password_resets
                     (user_id, otp_hash, expires_at, attempts, created_at)
                     VALUES (?, ?, NOW() + INTERVAL 5 MINUTE, 0, NOW())"
                )->execute([$user["id"], password_hash($otp, PASSWORD_DEFAULT)]);

                kirimWa(
                    $user["no_hp"],
                    "Kode OTP Warung Bu Ros: $otp. Berlaku 5 menit. Jangan berikan ke siapa pun."
                );
            }
        }
        header("Location: lupa_password.php");
        exit;
    }

    // TAHAP 2: cek OTP dan simpan password baru
    $userId = $_SESSION["reset_user_id"] ?? 0;
    $otp = trim($_POST["otp"] ?? "");
    $password = $_POST["password"] ?? "";

    if (strlen($password) < 8) {
        $error = "Password minimal 8 karakter.";
    } elseif ($password !== ($_POST["konfirmasi"] ?? "")) {
        $error = "Konfirmasi password tidak sama.";
    } else {
        // Hitung percobaan dulu, maksimal 5 kali
        $hitung = $pdo->prepare(
            "UPDATE password_resets SET attempts = attempts + 1
             WHERE user_id = ? AND attempts < 5 AND expires_at > NOW()"
        );
        $hitung->execute([$userId]);

        $stmt = $pdo->prepare("SELECT otp_hash FROM password_resets WHERE user_id = ?");
        $stmt->execute([$userId]);
        $reset = $stmt->fetch();

        if ($hitung->rowCount() === 1 && $reset && password_verify($otp, $reset["otp_hash"])) {
            $pdo->prepare("UPDATE users SET password = ? WHERE id = ?")
                ->execute([password_hash($password, PASSWORD_DEFAULT), $userId]);
            $pdo->prepare("DELETE FROM password_resets WHERE user_id = ?")
                ->execute([$userId]);
            unset($_SESSION["reset_user_id"]);
            $sukses = true;
        } else {
            $error = "Kode OTP salah atau sudah tidak berlaku.";
        }
    }
}

$tahapDua = isset($_SESSION["reset_user_id"]);
$csrf = htmlspecialchars($_SESSION["csrf_token"]);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Lupa Password - Warung Bu Ros</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light d-flex align-items-center justify-content-center min-vh-100">
    <div class="card border-0 shadow-sm w-100" style="max-width:420px">
        <div class="card-body p-4">
            <h4 class="fw-bold text-center mb-4">Lupa Password</h4>

            <?php if ($error): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <?php if ($sukses): ?>
                <div class="alert alert-success">Password berhasil diganti.</div>
                <a href="login.php" class="btn btn-success w-100">Login</a>

            <?php elseif ($tahapDua): ?>
                <p class="small text-muted">Jika akun terdaftar, kode OTP dikirim ke WhatsApp-nya.</p>
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                    <input type="text" name="otp" class="form-control mb-3" placeholder="Kode OTP 6 angka" inputmode="numeric" maxlength="6" required>
                    <input type="password" name="password" class="form-control mb-3" placeholder="Password baru (min. 8)" minlength="8" required>
                    <input type="password" name="konfirmasi" class="form-control mb-3" placeholder="Ulangi password baru" minlength="8" required>
                    <button class="btn btn-success w-100">Ganti Password</button>
                </form>
                <a href="lupa_password.php?ulang=1" class="d-block text-center small mt-3">Minta kode lagi</a>

            <?php else: ?>
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                    <input type="text" name="username" class="form-control mb-3" placeholder="Username" required>
                    <button class="btn btn-success w-100">Kirim Kode ke WhatsApp</button>
                </form>
                <a href="login.php" class="d-block text-center small mt-3">Kembali ke login</a>
            <?php endif; ?>
        </div>
    </div>
    <script>
document.querySelectorAll('input[type="password"]').forEach(function (input) {
    const grup = document.createElement('div');
    grup.className = 'input-group';
    if (input.classList.contains('mb-3')) {
        input.classList.remove('mb-3');
        grup.classList.add('mb-3');
    }
    input.before(grup);

    const tombol = document.createElement('button');
    tombol.type = 'button';
    tombol.className = 'btn btn-outline-secondary';
    tombol.textContent = '👁';
    tombol.setAttribute('aria-label', 'Lihat password');
    tombol.onclick = function () {
        const tersembunyi = input.type === 'password';
        input.type = tersembunyi ? 'text' : 'password';
        tombol.textContent = tersembunyi ? '🙈' : '👁';
    };

    grup.append(input, tombol);
});
</script>
</body>
</html>

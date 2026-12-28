
<?php
session_start();
require_once "config/database.php";

if (isset($_SESSION["user_id"])) {
    header("Location: dashboard.php");
    exit;
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";

    $stmt = $pdo->prepare(
        "SELECT id, nama, username, password, role
         FROM users
         WHERE username = ?
         LIMIT 1"
    );

    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user["password"])) {

        session_regenerate_id(true);

        $_SESSION["user_id"] = $user["id"];
        $_SESSION["nama"] = $user["nama"];
        $_SESSION["username"] = $user["username"];
        $_SESSION["role"] = $user["role"];

        header("Location: dashboard.php");
        exit;

    } else {
        $error = "Username atau password salah.";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login - Warung Bu Ros</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: #f1f5f9;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: Arial, sans-serif;
        }
        .login-card {
            width: 100%;
            max-width: 420px;
            border: none;
            border-radius: 18px;
        }
        .form-control {
            padding: 12px;
            border-radius: 10px;
        }
        .btn-login {
            padding: 12px;
            border-radius: 10px;
            font-weight: 600;
        }
    </style>
</head>
  <body>
    <div class="card login-card shadow-sm">
        <div class="card-body p-4 p-md-5">
            <h3 class="text-center fw-bold">
                Warung Bu Ros
            </h3>
            <p class="text-center text-muted mb-4">
                Sistem Informasi Penjualan dan Inventaris
            </p>
            <?php if ($error): ?>
                <div class="alert alert-danger">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>
            <form method="POST">
                <div class="mb-3">
                    <label class="form-label fw-semibold">
                        Username
                    </label>
                    <input type="text" name="username" class="form-control" placeholder="Masukkan username" autocomplete="username" required>
                </div>
                <div class="mb-4">
                    <label class="form-label fw-semibold">
                        Password
                    </label>
                    <input type="password" name="password" class="form-control" placeholder="Masukkan password" autocomplete="current-password" required>
                </div>
                <button type="submit"
                        class="btn btn-success btn-login w-100">
                    Masuk ke Dashboard
                </button>
            </form>
            <a href="lupa_password.php" class="d-block text-center small mt-3">Lupa password?</a>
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

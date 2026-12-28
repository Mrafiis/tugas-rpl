<?php
require_once "../includes/auth.php";
require_once "../config/database.php";
require_once "../includes/paging.php";

// Hanya owner yang boleh mengelola akun
if (($_SESSION["role"] ?? "") !== "owner") {
    http_response_code(403);
    exit("Akses ditolak.");
}

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"] ?? "")) {
        http_response_code(403);
        exit("Permintaan tidak valid.");
    }

    // Hapus akun petugas (akun owner tidak bisa dihapus)
    if (isset($_POST["hapus_id"])) {
        $id = (int) $_POST["hapus_id"];
        try {
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ? AND role = 'petugas'");
            $stmt->execute([$id]);
        } catch (PDOException $e) {
            // Sudah punya riwayat: nonaktifkan saja supaya histori tetap ada
            $stmt = $pdo->prepare(
                "UPDATE users SET password = 'nonaktif', no_hp = NULL
                 WHERE id = ? AND role = 'petugas'"
            );
            $stmt->execute([$id]);
        }
        if ($stmt->rowCount() > 0) {
            $_SESSION["pengguna_sukses"] = "Akun petugas berhasil dihapus.";
        }
        header("Location: pengguna.php");
        exit;
    }

    $nama = trim($_POST["nama"] ?? "");
    $username = trim($_POST["username"] ?? "");
    $noHp = trim($_POST["no_hp"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($nama === "" || $username === "" || $noHp === "" || $password === "") {
        $error = "Semua kolom wajib diisi.";
    } elseif (!preg_match('/^(08|628)\d{7,12}$/', $noHp)) {
        $error = "Nomor WhatsApp tidak valid. Contoh: 081234567890.";
    } elseif (strlen($password) < 8) {
        $error = "Password minimal 8 karakter.";
    } else {
        $cek = $pdo->prepare("SELECT id FROM users WHERE username = ?");
        $cek->execute([$username]);

        if ($cek->fetch()) {
            $error = "Username sudah digunakan.";
        } else {
            $pdo->prepare(
                "INSERT INTO users (nama, username, password, role, no_hp)
                 VALUES (?, ?, ?, 'petugas', ?)"
            )->execute([$nama, $username, password_hash($password, PASSWORD_DEFAULT), $noHp]);

            $_SESSION["pengguna_sukses"] = "Akun petugas $username berhasil ditambahkan.";
            header("Location: pengguna.php");
            exit;
        }
    }
}

$sukses = $_SESSION["pengguna_sukses"] ?? "";
unset($_SESSION["pengguna_sukses"]);

// Owner selalu tampil paling atas
$owners = $pdo->query(
    "SELECT nama, username, no_hp FROM users WHERE role = 'owner' ORDER BY id"
)->fetchAll();

// Daftar petugas: pencarian + paging
$cari = trim($_GET["q"] ?? "");
$kunci = "%" . $cari . "%";
$where = "role = 'petugas' AND password <> 'nonaktif' AND (nama LIKE ? OR username LIKE ?)";

$stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE $where");
$stmt->execute([$kunci, $kunci]);
$p = ambilPaging($stmt->fetchColumn());

$stmt = $pdo->prepare(
    "SELECT id, nama, username, no_hp FROM users WHERE $where
     ORDER BY nama, id LIMIT {$p['mulai']}, {$p['per']}"
);
$stmt->execute([$kunci, $kunci]);
$petugas = $stmt->fetchAll();

$pageTitle = "Manajemen Pengguna";
require_once "../includes/header.php";
require_once "../includes/sidebar.php";
?>

<main class="main-content">
    <div class="topbar">
        <div class="page-heading">
            <h2>Manajemen Pengguna</h2>
            <p>Daftar akun Warung Bu Ros.</p>
        </div>
    </div>

    <div class="content-card mb-4">
        <h5 class="mb-3">Owner</h5>
        <?php foreach ($owners as $owner): ?>
            <div class="d-flex justify-content-between align-items-center border rounded p-3 mb-2">
                <div>
                    <strong><?= htmlspecialchars($owner["nama"]) ?></strong><br>
                    <small class="text-muted">
                        <?= htmlspecialchars($owner["username"]) ?> &middot;
                        <?= htmlspecialchars($owner["no_hp"] ?: "Belum ada nomor WA") ?>
                    </small>
                </div>
                <span class="badge text-bg-success">Owner</span>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="content-card mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
            <h5 class="mb-0">Daftar Petugas</h5>
            <?php formCari($cari, $p["per"], "Cari nama / username..."); ?>
        </div>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr><th>Nama</th><th>Username</th><th>No. WhatsApp</th><th>Role</th><th>Aksi</th></tr>
                </thead>
                <tbody>
                <?php foreach ($petugas as $user): ?>
                    <tr>
                        <td><?= htmlspecialchars($user["nama"]) ?></td>
                        <td><?= htmlspecialchars($user["username"]) ?></td>
                        <td><?= htmlspecialchars($user["no_hp"] ?: "-") ?></td>
                        <td><span class="badge text-bg-info">Petugas</span></td>
                        <td>
                            <form method="POST" action="pengguna.php" class="form-hapus"
                                  data-nama="<?= htmlspecialchars($user["nama"]) ?>">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION["csrf_token"]) ?>">
                                <input type="hidden" name="hapus_id" value="<?= $user["id"] ?>">
                                <button class="btn btn-danger btn-sm"><i class="bi bi-trash"></i> Hapus</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$petugas): ?>
                    <tr><td colspan="5" class="text-center text-muted py-4">Petugas tidak ditemukan.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php tombolHalaman($p, $cari); ?>
    </div>

    <div class="content-card">
        <h5 class="mb-4">Tambah Akun Petugas</h5>
        <form method="POST" action="pengguna.php">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION["csrf_token"]) ?>">
            <div class="mb-3">
                <label class="form-label">Nama Lengkap</label>
                <input type="text" name="nama" class="form-control" maxlength="100" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Username</label>
                <input type="text" name="username" class="form-control" maxlength="50" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Nomor WhatsApp</label>
                <input type="tel" name="no_hp" class="form-control" maxlength="20" placeholder="081234567890" required>
            </div>
            <div class="mb-4">
                <label class="form-label">Password</label>
                <input type="password" name="password" class="form-control" minlength="8" placeholder="Minimal 8 karakter" required>
            </div>
            <button type="submit" class="btn btn-success">
                <i class="bi bi-person-plus"></i> Tambahkan Akun Petugas
            </button>
        </form>
    </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<?php if ($sukses || $error): ?>
<script>
Swal.fire({
    icon: <?= json_encode($sukses ? "success" : "error") ?>,
    title: <?= json_encode($sukses ? "Berhasil" : "Gagal") ?>,
    text: <?= json_encode($sukses ?: $error, JSON_HEX_TAG | JSON_HEX_AMP) ?>,
    confirmButtonText: 'Mengerti',
    confirmButtonColor: '#198754'
});
</script>
<?php endif; ?>

<script>
// Konfirmasi sebelum hapus
document.querySelectorAll('.form-hapus').forEach(function (form) {
    form.addEventListener('submit', function (event) {
        event.preventDefault();
        Swal.fire({
            icon: 'warning',
            title: 'Hapus akun?',
            text: form.dataset.nama + ' tidak akan bisa login lagi. Histori transaksi tetap ada.',
            showCancelButton: true,
            confirmButtonText: 'Ya, hapus',
            cancelButtonText: 'Batal',
            confirmButtonColor: '#dc3545'
        }).then(function (hasil) {
            if (hasil.isConfirmed) form.submit();
        });
    });
});

// Tombol lihat password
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
<?php require_once "../includes/footer.php"; ?>

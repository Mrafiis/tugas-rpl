<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

// Hanya owner yang boleh mengelola inventaris
if ($_SESSION["role"] !== "owner") {
    http_response_code(403);
    exit("Anda tidak memiliki izin mengelola inventaris.");
}

// Token keamanan formulir
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION["csrf_token"];
$message = "";
$messageType = "success";

// Memproses formulir
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!hash_equals($csrfToken, $_POST["csrf_token"] ?? "")) {
        http_response_code(403);
        exit("Permintaan tidak valid. Silakan muat ulang halaman.");
    }
    $action = $_POST["action"] ?? "";

    // Fungsi tambah data
    if ($action === "add") {
        $nama = trim($_POST["nama"] ?? "");
        $jenis = $_POST["jenis"] ?? "";
        $harga = $_POST["harga"] ?? "";
        $stok = $_POST["stok"] ?? "";
        if (
            $nama === "" ||
            !in_array($jenis, ["menu", "barang"], true) ||
            $harga === "" ||
            !is_numeric($harga) ||
            !is_finite((float)$harga) ||
            (float)$harga < 0 ||
            !ctype_digit($stok)
        ) {
            $message = "Data tidak valid. Periksa kembali semua kolom.";
            $messageType = "danger";
        } else {
            $stmt = $pdo->prepare(
                "INSERT INTO products (nama, jenis, harga, stok)
                 VALUES (?, ?, ?, ?)"
            );
            $stmt->execute([
                $nama,
                $jenis,
                $harga,
                (int)$stok
            ]);
            $message = "Menu/barang berhasil ditambahkan.";
        }
    }

    // Fungsi edit data
    elseif ($action === "edit") {
        $id = filter_var($_POST["id"] ?? "", FILTER_VALIDATE_INT);
        $nama = trim($_POST["nama"] ?? "");
        $jenis = $_POST["jenis"] ?? "";
        $harga = $_POST["harga"] ?? "";
        $stok = $_POST["stok"] ?? "";
        if (
            !$id ||
            $nama === "" ||
            !in_array($jenis, ["menu", "barang"], true) ||
            $harga === "" ||
            !is_numeric($harga) ||
            !is_finite((float)$harga) ||
            (float)$harga < 0 ||
            !ctype_digit($stok)
        ) {
            $message = "Data perubahan tidak valid.";
            $messageType = "danger";
        } else {
            $stmt = $pdo->prepare(
                "UPDATE products
                 SET nama = ?, jenis = ?, harga = ?, stok = ?
                 WHERE id = ?"
            );
            $stmt->execute([
                $nama,
                $jenis,
                $harga,
                (int)$stok,
                $id
            ]);
            $message = "Data berhasil diperbarui.";
        }
    }

    // Fungsi hapus data
    elseif ($action === "delete") {
        $id = filter_var($_POST["id"] ?? "", FILTER_VALIDATE_INT);
        if (!$id) {
            $message = "ID data tidak valid.";
            $messageType = "danger";
        } else {
            try {
                $stmt = $pdo->prepare(
                    "DELETE FROM products WHERE id = ?"
                );
                $stmt->execute([$id]);
                $message = $stmt->rowCount() > 0
                    ? "Data berhasil dihapus."
                    : "Data tidak ditemukan.";
            } catch (PDOException $e) {
                $message = "Data tidak dapat dihapus karena sudah digunakan dalam transaksi.";
                $messageType = "danger";
            }
        }
    }

    // Mencegah pengiriman ulang formulir saat refresh
    $_SESSION["menu_message"] = $message;
    $_SESSION["menu_message_type"] = $messageType;
    header("Location: menu.php");
    exit;
}

// Pesan notifikasi
if (isset($_SESSION["menu_message"])) {
    $message = $_SESSION["menu_message"];
    $messageType = $_SESSION["menu_message_type"];
    unset(
        $_SESSION["menu_message"],
        $_SESSION["menu_message_type"]
    );
}

// Fumgsi pencarian data
$keyword = trim($_GET["search"] ?? "");
if ($keyword !== "") {
    $stmt = $pdo->prepare(
        "SELECT * FROM products
         WHERE nama LIKE ?
         ORDER BY id DESC"
    );
    $stmt->execute(["%" . $keyword . "%"]);
} else {
    $stmt = $pdo->query(
        "SELECT * FROM products ORDER BY id DESC"
    );
}
$products = $stmt->fetchAll();
$totalProducts = $pdo->query(
    "SELECT COUNT(*) FROM products"
)->fetchColumn();
$totalAvailable = $pdo->query(
    "SELECT COUNT(*) FROM products WHERE stok > 0"
)->fetchColumn();
$totalEmpty = $pdo->query(
    "SELECT COUNT(*) FROM products WHERE stok = 0"
)->fetchColumn();
$pageTitle = "Menu & Inventaris";
require_once "../includes/header.php";
require_once "../includes/sidebar.php";
?>

<main class="main-content">
    <div class="topbar">
        <div class="page-heading">
            <h2>Menu & Inventaris</h2>
            <p>Kelola data menu, harga, dan stok barang.</p>
        </div>
        <a href="<?= BASE_URL ?>/logout.php" class="btn btn-outline-danger btn-sm">
            <i class="bi bi-box-arrow-right"></i>
            Logout
        </a>
    </div>
    <?php if ($message): ?>
        <div class="alert alert-<?= htmlspecialchars($messageType) ?> alert-dismissible fade show">
            <?= htmlspecialchars($message) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Statstk inventaris -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="stat-card">
                <div class="stat-icon icon-green">
                    <i class="bi bi-box-seam"></i>
                </div>
                <small>Total Menu / Barang</small>
                <h3><?= number_format($totalProducts) ?></h3>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card">
                <div class="stat-icon icon-blue">
                    <i class="bi bi-check-circle"></i>
                </div>
                <small>Stok Tersedia</small>
                <h3><?= number_format($totalAvailable) ?></h3>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card">
                <div class="stat-icon icon-red">
                    <i class="bi bi-exclamation-circle"></i>
                </div>
                <small>Stok Habis</small>
                <h3><?= number_format($totalEmpty) ?></h3>
            </div>
        </div>
    </div>

    <!-- Form tambah data -->
    <div class="content-card mb-4">
        <h5 class="mb-4">
            <i class="bi bi-plus-circle text-success"></i>
            Tambah Menu / Barang
        </h5>
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
            <input type="hidden" name="action" value="add">
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">
                        Nama Menu / Barang
                    </label>
                    <input type="text" name="nama"
                           class="form-control"
                           maxlength="100"
                           placeholder="Contoh: Nasi Goreng"
                           required>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold">
                        Jenis
                    </label>
                    <select name="jenis" class="form-select" required>
                        <option value="menu">Menu</option>
                        <option value="barang">Barang</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">
                        Harga (Rp)
                    </label>
                    <input type="number" name="harga" class="form-control" min="0" step="0.01" placeholder="15000" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">
                        Jumlah Stok
                    </label>
                    <input type="number" name="stok" class="form-control" min="0" step="1" placeholder="20" required>
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-success">
                        <i class="bi bi-plus-lg"></i>
                        Simpan Menu / Barang
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- Tble data -->
    <div class="content-card">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
            <h5 class="mb-0">Daftar Menu / Barang</h5>
            <form method="GET" class="d-flex gap-2">
                <input type="search" name="search" class="form-control form-control-sm" placeholder="Cari nama..." value="<?= htmlspecialchars($keyword) ?>">
                <button class="btn btn-success btn-sm">
                    <i class="bi bi-search"></i>
                </button>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Nama</th>
                        <th>Jenis</th>
                        <th>Harga</th>
                        <th>Stok</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (count($products) > 0): ?>
                    <?php foreach ($products as $index => $product): ?>
                        <tr>
                            <td><?= $index + 1 ?></td>
                            <td class="fw-semibold">
                                <?= htmlspecialchars($product["nama"]) ?>
                            </td>
                            <td>
                                <?= ucfirst(htmlspecialchars($product["jenis"])) ?>
                            </td>
                            <td>
                                Rp <?= number_format((float)$product["harga"], 0, ',', '.') ?>
                            </td>
                            <td>
                                <?= $product["stok"] === null
                                    ? "Belum diatur"
                                    : number_format($product["stok"]) ?>
                            </td>
                            <td>
                                <?php if ($product["stok"] === null): ?>
                                    <span class="badge text-bg-secondary">
                                        Belum diatur
                                    </span>
                                <?php elseif ($product["stok"] > 0): ?>
                                    <span class="badge text-bg-success">
                                        Tersedia
                                    </span>
                                <?php else: ?>
                                    <span class="badge text-bg-danger">
                                        Habis
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="d-flex gap-2">
                                    <button type="button" class="btn btn-sm btn-warning" data-bs-toggle="collapse" data-bs-target="#edit<?= $product["id"] ?>">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <form method="POST" onsubmit="return confirm('Yakin ingin menghapus data ini?')">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= $product["id"] ?>">
                                        <button type="submit" class="btn btn-sm btn-danger">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>

                        <!-- Form edit -->
                        <tr class="collapse" id="edit<?= $product["id"] ?>">
                            <td colspan="7">
                                <div class="bg-light rounded p-3">
                                    <h6 class="fw-bold mb-3">
                                        Edit: <?= htmlspecialchars($product["nama"]) ?>
                                    </h6>
                                    <form method="POST">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                                        <input type="hidden" name="action" value="edit">
                                        <input type="hidden" name="id" value="<?= $product["id"] ?>">
                                        <div class="row g-2">
                                            <div class="col-md-4">
                                                <input type="text" name="nama" class="form-control" maxlength="100" value="<?= htmlspecialchars($product["nama"]) ?>" required>
                                            </div>
                                            <div class="col-md-2">
                                                <select name="jenis" class="form-select">
                                                    <option value="menu" <?= $product["jenis"] === "menu" ? "selected" : "" ?>>
                                                        Menu
                                                    </option>
                                                    <option value="barang" <?= $product["jenis"] === "barang" ? "selected" : "" ?>>
                                                        Barang
                                                    </option>
                                                </select>
                                            </div>
                                            <div class="col-md-2">
                                                <input type="number" name="harga" class="form-control" min="0" step="0.01" value="<?= htmlspecialchars($product["harga"]) ?>" required>
                                            </div>
                                            <div class="col-md-2">
                                                <input type="number" name="stok" class="form-control" min="0" step="1" value="<?= htmlspecialchars((string)($product["stok"] ?? 0)) ?>" required>
                                            </div>
                                            <div class="col-md-2">
                                                <button type="submit" class="btn btn-success w-100">
                                                    Simpan
                                                </button>
                                            </div>
                                        </div>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">
                            Data menu/barang belum tersedia.
                        </td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>
<?php require_once "../includes/footer.php"; ?>

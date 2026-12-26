<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

$id = filter_var(
    $_GET["id"] ?? "",
    FILTER_VALIDATE_INT
);

if (!$id) {
    http_response_code(400);
    exit("Nomor transaksi tidak valid.");
}

// Ambil transaksi
$stmt = $pdo->prepare(
    "SELECT
        s.*,
        c.nama AS nama_pelanggan,
        c.no_hp,
        u.nama AS nama_petugas
     FROM sales s
     LEFT JOIN customers c ON s.customer_id = c.id
     JOIN users u ON s.user_id = u.id
     WHERE s.id = ?"
);

$stmt->execute([$id]);
$sale = $stmt->fetch();

if (!$sale) {
    http_response_code(404);
    exit("Transaksi tidak ditemukan.");
}

// Ambil detail transaksi
$stmt = $pdo->prepare(
    "SELECT
        p.nama,
        sd.quantity,
        sd.harga,
        sd.subtotal
     FROM sale_details sd
     JOIN products p ON sd.product_id = p.id
     WHERE sd.sale_id = ?"
);

$stmt->execute([$id]);
$details = $stmt->fetchAll();

// Ambil tenggat utang
$stmt = $pdo->prepare(
    "SELECT tenggat FROM debts WHERE sale_id = ?"
);
$stmt->execute([$id]);
$debt = $stmt->fetch();
$pageTitle = "Bukti Transaksi";
require_once "../includes/header.php";
?>

<main class="main-content">
    <div class="content-card mx-auto" style="max-width:750px;">
        <div class="text-center mb-4">
            <h3 class="fw-bold">WARUNG BU ROS</h3>
            <p class="text-muted">
                Bukti Transaksi Penjualan
            </p>
            <span class="badge text-bg-success">
                Transaksi Berhasil
            </span>
        </div>
        <hr>
        <div class="row mb-3">
            <div class="col-6">
                <small class="text-muted">Nomor Transaksi</small>
                <div class="fw-bold">
                    <?= htmlspecialchars($sale["nomor_transaksi"]) ?>
                </div>
            </div>
            <div class="col-6 text-end">
                <small class="text-muted">Tanggal</small>
                <div>
                    <?= date("d-m-Y H:i", strtotime($sale["tanggal"])) ?>
                </div>
            </div>
        </div>
        <div class="mb-3">
            <small class="text-muted">Pelanggan</small>
            <div>
                <?= htmlspecialchars($sale["nama_pelanggan"] ?? "Umum") ?>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Menu</th>
                        <th>Qty</th>
                        <th>Harga</th>
                        <th>Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($details as $item): ?>
                        <tr>
                            <td><?= htmlspecialchars($item["nama"]) ?></td>
                            <td><?= number_format($item["quantity"]) ?></td>
                            <td>
                                Rp <?= number_format((float)$item["harga"], 0, ',', '.') ?>
                            </td>
                            <td>
                                Rp <?= number_format((float)$item["subtotal"], 0, ',', '.') ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <hr>

        <div class="d-flex justify-content-between align-items-center">
            <strong>Total Pembayaran</strong>
            <h4 class="fw-bold text-success">
                Rp <?= number_format((float)$sale["total"], 0, ',', '.') ?>
            </h4>
        </div>

        <div class="mt-3">
            <strong>Status Pembayaran: </strong>
            <?php if ($sale["status_pembayaran"] === "lunas"): ?>
                <span class="badge text-bg-success">Lunas</span>
            <?php else: ?>
                <span class="badge text-bg-warning">Utang</span>
                <p class="mt-2">
                    Tenggat pembayaran:
                    <?= $debt
                        ? date("d-m-Y", strtotime($debt["tenggat"]))
                        : "-" ?>
                </p>
            <?php endif; ?>
        </div>
        <hr>
        <p class="text-center text-muted small">
            Terima kasih telah berbelanja di Warung Bu Ros.
        </p>
        <div class="d-flex gap-2 mt-4">
            <button onclick="window.print()"
                    class="btn btn-success flex-fill">
                <i class="bi bi-printer"></i>
                Cetak Bukti
            </button>
            <a href="<?= BASE_URL ?>/pages/transaksi.php" class="btn btn-outline-success flex-fill">
                Transaksi Baru
            </a>
        </div>
    </div>
</main>
<style>
@media print {
    .sidebar,
    .topbar,
    .btn {
        display: none !important;
    }
    .main-content {
        margin: 0 !important;
        padding: 0 !important;
    }
    .content-card {
        border: none !important;
        box-shadow: none !important;
    }
}
</style>
<?php require_once "../includes/footer.php"; ?>              
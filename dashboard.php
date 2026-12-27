
<?php
require_once "includes/auth.php";
require_once "config/database.php";

// Total menu/barang
$totalProducts = $pdo->query(
    "SELECT COUNT(*) FROM products"
)->fetchColumn();

// Jumlah transaksi hari ini
$totalTransactions = $pdo->query(
    "SELECT COUNT(*) FROM sales
     WHERE DATE(tanggal) = CURDATE()"
)->fetchColumn();

// Total penjualan hari ini
$totalSales = $pdo->query(
    "SELECT COALESCE(SUM(total), 0)
     FROM sales
     WHERE DATE(tanggal) = CURDATE()"
)->fetchColumn();

// Total utang yang belum lunas
$totalOutstanding = $pdo->query(
    "SELECT COALESCE(SUM(sisa_utang), 0)
     FROM debts
     WHERE status <> 'lunas'"
)->fetchColumn();

// Pengingat utang jatuh tempo hari ini dan terlambat
$reminderStmt = $pdo->query(
    "SELECT
        d.id,
        d.sisa_utang,
        d.tenggat,
        d.status,
        c.nama AS nama_pelanggan,
        c.no_hp,
        s.nomor_transaksi
    FROM debts d
    JOIN customers c ON d.customer_id = c.id
    LEFT JOIN sales s ON d.sale_id = s.id
    WHERE
        d.status <> 'lunas'
        AND d.sisa_utang > 0
        AND d.tenggat <= DATE_ADD(CURDATE(), INTERVAL 1 DAY)
    ORDER BY d.tenggat ASC"
);
$debtReminders = $reminderStmt->fetchAll();
$totalReminders = count($debtReminders);


// Transaksi terbaru
$latestSales = $pdo->query(
    "SELECT
        sales.nomor_transaksi,
        sales.total,
        sales.status_pembayaran,
        sales.tanggal,
        customers.nama AS nama_pelanggan
     FROM sales
     LEFT JOIN customers
        ON sales.customer_id = customers.id
     ORDER BY sales.tanggal DESC
     LIMIT 5"
)->fetchAll();

$pageTitle = "Dashboard";

require_once "includes/header.php";
require_once "includes/sidebar.php";
?>

<main class="main-content">
    <div class="topbar">
        <div class="d-flex align-items-center gap-3">
            <button class="btn btn-light d-lg-none"
                    onclick="toggleSidebar()">
                <i class="bi bi-list fs-4"></i>
            </button>
            <div class="page-heading">
                <h2>Dashboarddd</h2>
                <p>Ringkasan aktivitas Warung Bu Ros</p>
            </div>
        </div>
        <div class="d-flex align-items-center gap-3">
            <div class="text-end d-none d-sm-block">
                <strong class="d-block small">
                    <?= htmlspecialchars($_SESSION["nama"]) ?>
                </strong>
                <small class="text-muted">
                    <?= date("d F Y") ?>
                </small>
            </div>
            <a href="logout.php"
               class="btn btn-outline-danger btn-sm">
                <i class="bi bi-box-arrow-right"></i>
                Logout
            </a>
        </div>
    </div>
    <div class="welcome-box">
        <h4>Selamat datang, <?= htmlspecialchars($_SESSION["nama"]) ?>!</h4>
        <p>
            Kelola penjualan dan inventaris Warung Bu Ros
            dengan lebih mudah dan terstruktur.
        </p>
    </div>

<!-- Notifikasi pengingat utang kepada pelanggan yang berhutang -->
<?php if ($totalReminders > 0): ?>
    <div class="alert alert-warning border-0 shadow-sm mb-4">
        <div class="d-flex align-items-center gap-2 mb-3">
            <i class="bi bi-bell-fill fs-4"></i>
            <div>
                <h5 class="mb-0">
                    Pengingat Pembayaran Utang
                </h5>
                <small>
                    ada <?= $totalReminders ?>
                    utang yang harus di tagih sekarang.
                </small>
            </div>
        </div>
        <?php foreach ($debtReminders as $reminder): ?>
            <?php
                $today = date("Y-m-d");
                if ($reminder["tenggat"] < $today) {
                    $statusReminder = "Terlambat";
                    $badgeClass = "danger";
                } elseif ($reminder["tenggat"] === $today) {
                    $statusReminder = "Jatuh Tempo Hari Ini";
                    $badgeClass = "warning";
                } else {
                    $statusReminder = "Jatuh Tempo Besok";
                    $badgeClass = "info";
                }
            ?>
            <div class="bg-white rounded p-3 mb-2">
                <div class="d-flex justify-content-between flex-wrap gap-2">
                    <strong>
                        <?= htmlspecialchars(
                            $reminder["nama_pelanggan"]
                        ) ?>
                    </strong>
                    <span class="badge text-bg-<?= $badgeClass ?>">
                        <?= $statusReminder ?>
                    </span>
                </div>
                <div class="small mt-2">
                    Sisa utang:
                    <strong>
                        Rp <?= number_format(
                            (float)$reminder["sisa_utang"],
                            0, ',', '.'
                        ) ?>
                    </strong>
                    <br>
                    Tenggat:
                    <?= date(
                        "d-m-Y",
                        strtotime($reminder["tenggat"])
                    ) ?>
                    <br>
                    No. HP:
                    <?= htmlspecialchars(
                        $reminder["no_hp"] ?? "-"
                    ) ?>
                </div>
            </div>
        <?php endforeach; ?>
        <a href="pages/utang.php"
           class="btn btn-dark btn-sm mt-2">
            <i class="bi bi-wallet2"></i>
            Kelola Pembayaran Utang
        </a>
    </div>
<?php endif; ?>
    <div class="row g-3 mb-4">
        <div class="col-xl-3 col-sm-6">
            <div class="stat-card">
                <div class="stat-icon icon-green">
                    <i class="bi bi-box-seam"></i>
                </div>
                <small>Total Menu / Barang</small>
                <h3><?= number_format($totalProducts, 0, ',', '.') ?></h3>
            </div>
        </div>
        <div class="col-xl-3 col-sm-6">
            <div class="stat-card">
                <div class="stat-icon icon-blue">
                    <i class="bi bi-receipt"></i>
                </div>
                <small>Transaksi Hari Ini</small>
                <h3><?= number_format($totalTransactions, 0, ',', '.') ?></h3>
            </div>
        </div>
        <div class="col-xl-3 col-sm-6">
            <div class="stat-card">
                <div class="stat-icon icon-orange">
                    <i class="bi bi-cash-stack"></i>
                </div>
                <small>Penjualan Hari Ini</small>
                <h3 style="font-size:19px">
                    Rp <?= number_format((float)$totalSales, 0, ',', '.') ?>
                </h3>
            </div>
        </div>
        <div class="col-xl-3 col-sm-6">
            <div class="stat-card">
                <div class="stat-icon icon-red">
                    <i class="bi bi-wallet2"></i>
                </div>
                <small>Total Sisa Utang</small>
                <h3 style="font-size:20px">
                    Rp <?= number_format((float)$totalOutstanding, 0, ',', '.') ?>
                </h3>
            </div>
        </div>
    </div>
    <div class="content-card">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h5 class="mb-0">Transaksi Terbaru</h5>
            <span class="badge text-bg-success">5 Terakhir</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>No. Transaksi</th>
                        <th>Pelanggan</th>
                        <th>Total</th>
                        <th>Pembayaran</th>
                        <th>Tanggal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($latestSales) > 0): ?>
                        <?php foreach ($latestSales as $sale): ?>
                            <tr>
                                <td>
                                    <?= htmlspecialchars($sale["nomor_transaksi"]) ?>
                                </td>
                                <td>
                                    <?= htmlspecialchars($sale["nama_pelanggan"] ?? "Umum") ?>
                                </td>
                                <td>
                                    Rp <?= number_format((float)$sale["total"], 0, ',', '.') ?>
                                </td>
                                <td>
                                    <?php if ($sale["status_pembayaran"] === "lunas"): ?>
                                        <span class="badge text-bg-success">
                                            Lunas
                                        </span>
                                    <?php else: ?>
                                        <span class="badge text-bg-warning">
                                            Utang
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?= date("d-m-Y H:i", strtotime($sale["tanggal"])) ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" class="text-center text-muted py-4">
                                Belum ada transaksi penjualan.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <p class="text-center text-muted small mt-4">
        © <?= date("Y") ?> Sistem Informasi Penjualan dan Inventaris Warung Bu Ros.
    </p>
</main>
<?php require_once "includes/footer.php"; ?>

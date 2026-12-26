
<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

// Hanya owner yang dapat melihat laporan
if (($_SESSION["role"] ?? "") !== "owner") {
    http_response_code(403);
    exit("Anda tidak memiliki izin melihat laporan.");
}

// Fungsi validasi tanggal
function validDate($date) {
    $d = DateTime::createFromFormat('!Y-m-d', $date);

    return $d !== false &&
           $d->format('Y-m-d') === $date;
}

// Periode default: awal bulan sampai hari ini
$today = date("Y-m-d");
$defaultStart = date("Y-m-01");

$startDate = $_GET["mulai"] ?? $defaultStart;
$endDate = $_GET["sampai"] ?? $today;

// Validasi periode
if (
    !validDate($startDate) ||
    !validDate($endDate) ||
    $startDate > $endDate
) {
    http_response_code(400);
    exit("Periode tanggal tidak valid.");
}

// Batas akhir dibuat eksklusif
$endExclusive = date(
    "Y-m-d",
    strtotime($endDate . " +1 day")
);

// Kondisi filter tanggal
$where = "
    s.tanggal >= :mulai
    AND s.tanggal < :akhir
";

$params = [
    ":mulai" => $startDate . " 00:00:00",
    ":akhir" => $endExclusive . " 00:00:00"
];

// ======================================
// 1. MENGAMBIL RINGKASAN PENJUALAN
// ======================================

$sqlSummary = "
    SELECT
        COUNT(*) AS jumlah_transaksi,

        COALESCE(SUM(s.total), 0)
        AS total_penjualan,

        COALESCE(
            SUM(
                CASE
                    WHEN s.status_pembayaran = 'lunas'
                    THEN s.total
                    ELSE 0
                END
            ), 0
        ) AS total_lunas,

        COALESCE(
            SUM(
                CASE
                    WHEN s.status_pembayaran = 'utang'
                    THEN s.total
                    ELSE 0
                END
            ), 0
        ) AS total_utang

    FROM sales s
    WHERE $where
";

$stmt = $pdo->prepare($sqlSummary);
$stmt->execute($params);

$summary = $stmt->fetch();

// ======================================
// 2. MENGAMBIL DETAIL TRANSAKSI
// ======================================

$sqlDetail = "
    SELECT
        s.id,
        s.nomor_transaksi,
        s.tanggal,
        s.total,
        s.status_pembayaran,

        COALESCE(c.nama, 'Umum')
        AS nama_pelanggan,

        u.nama AS nama_petugas

    FROM sales s

    LEFT JOIN customers c
        ON s.customer_id = c.id

    LEFT JOIN users u
        ON s.user_id = u.id

    WHERE $where

    ORDER BY s.tanggal DESC, s.id DESC
";

$stmt = $pdo->prepare($sqlDetail);
$stmt->execute($params);

$salesRows = $stmt->fetchAll();

// ======================================
// 3. EXPORT LAPORAN KE CSV (EXCEL)
// ======================================

if (($_GET["export"] ?? "") === "excel") {

    $filename = "Laporan_Penjualan_"
        . $startDate . "_sd_" . $endDate . ".csv";

    header("Content-Type: text/csv; charset=UTF-8");

    header(
        'Content-Disposition: attachment; filename="'
        . $filename . '"'
    );

    header("Pragma: no-cache");
    header("Expires: 0");

    $output = fopen("php://output", "w");

    // BOM untuk kompatibilitas UTF-8 Excel
    fwrite($output, "\xEF\xBB\xBF");

    fputcsv($output, [
        "LAPORAN PENJUALAN WARUNG BU ROS"
    ], ";");

    fputcsv($output, [
        "Periode",
        $startDate . " sampai " . $endDate
    ], ";");

    fputcsv($output, [], ";");

    fputcsv($output, [
        "Jumlah Transaksi",
        $summary["jumlah_transaksi"]
    ], ";");

    fputcsv($output, [
        "Total Penjualan",
        $summary["total_penjualan"]
    ], ";");

    fputcsv($output, [
        "Total Transaksi Lunas",
        $summary["total_lunas"]
    ], ";");

    fputcsv($output, [
        "Total Transaksi Utang",
        $summary["total_utang"]
    ], ";");

    fputcsv($output, [], ";");

    fputcsv($output, [
        "No",
        "Nomor Transaksi",
        "Tanggal",
        "Pelanggan",
        "Petugas",
        "Status Pembayaran",
        "Total Penjualan"
    ], ";");

    foreach ($salesRows as $i => $sale) {

        fputcsv($output, [
            $i + 1,
            $sale["nomor_transaksi"],
            $sale["tanggal"],
            $sale["nama_pelanggan"],
            $sale["nama_petugas"],
            strtoupper($sale["status_pembayaran"]),
            $sale["total"]
        ], ";");
    }

    fclose($output);
    exit;
}

// ======================================
// 4. MENAMPILKAN HALAMAN
// ======================================

$pageTitle = "Laporan Penjualan";

require_once "../includes/header.php";
require_once "../includes/sidebar.php";
?>

<main class="main-content">

    <div class="topbar">
        <div class="page-heading">
            <h2>Laporan Penjualan</h2>
            <p>
                Rekap transaksi penjualan Warung Bu Ros.
            </p>
        </div>

        <a href="<?= BASE_URL ?>/logout.php"
           class="btn btn-outline-danger btn-sm">
            Logout
        </a>
    </div>

    <!-- FILTER TANGGAL -->

    <div class="content-card mb-4">

        <h5 class="mb-3">Filter Periode Laporan</h5>

        <form method="GET" class="row g-3">

            <div class="col-md-4">
                <label class="form-label">
                    Tanggal Mulai
                </label>

                <input
                    type="date"
                    name="mulai"
                    class="form-control"
                    value="<?= htmlspecialchars($startDate) ?>"
                    required
                >
            </div>

            <div class="col-md-4">
                <label class="form-label">
                    Tanggal Akhir
                </label>

                <input
                    type="date"
                    name="sampai"
                    class="form-control"
                    value="<?= htmlspecialchars($endDate) ?>"
                    required
                >
            </div>

            <div class="col-md-4 d-flex align-items-end gap-2">

                <button type="submit"
                        class="btn btn-success flex-fill">
                    <i class="bi bi-search"></i>
                    Tampilkan
                </button>

                <a href="laporan.php"
                   class="btn btn-outline-secondary">
                    Reset
                </a>

            </div>

        </form>

    </div>

    <!-- RINGKASAN PENJUALAN -->

    <div class="row g-3 mb-4">

        <div class="col-md-3 col-sm-6">
            <div class="stat-card">

                <div class="stat-icon icon-blue">
                    <i class="bi bi-receipt"></i>
                </div>

                <small>Jumlah Transaksi</small>

                <h3>
                    <?= number_format(
                        (int)$summary["jumlah_transaksi"],
                        0, ',', '.'
                    ) ?>
                </h3>

            </div>
        </div>

        <div class="col-md-3 col-sm-6">
            <div class="stat-card">

                <div class="stat-icon icon-green">
                    <i class="bi bi-cash-stack"></i>
                </div>

                <small>Total Penjualan</small>

                <h3 style="font-size:20px">
                    Rp <?= number_format(
                        (float)$summary["total_penjualan"],
                        0, ',', '.'
                    ) ?>
                </h3>

            </div>
        </div>

        <div class="col-md-3 col-sm-6">
            <div class="stat-card">

                <div class="stat-icon icon-blue">
                    <i class="bi bi-check-circle"></i>
                </div>

                <small>Transaksi Lunas</small>

                <h3 style="font-size:20px">
                    Rp <?= number_format(
                        (float)$summary["total_lunas"],
                        0, ',', '.'
                    ) ?>
                </h3>

            </div>
        </div>

        <div class="col-md-3 col-sm-6">
            <div class="stat-card">

                <div class="stat-icon icon-orange">
                    <i class="bi bi-wallet2"></i>
                </div>

                <small>Transaksi Utang</small>

                <h3 style="font-size:20px">
                    Rp <?= number_format(
                        (float)$summary["total_utang"],
                        0, ',', '.'
                    ) ?>
                </h3>

            </div>
        </div>

    </div>

    <!-- TABEL TRANSAKSI -->

    <div class="content-card">

        <div class="d-flex flex-wrap justify-content-between
                    align-items-center gap-3 mb-3">

            <div>
                <h5>Rincian Transaksi</h5>

                <small class="text-muted">
                    Periode
                    <?= date("d-m-Y", strtotime($startDate)) ?>
                    sampai
                    <?= date("d-m-Y", strtotime($endDate)) ?>
                </small>
            </div>

            <a
                href="?mulai=<?= urlencode($startDate) ?>&sampai=<?= urlencode($endDate) ?>&export=excel"
                class="btn btn-success btn-sm">

                <i class="bi bi-file-earmark-excel"></i>
                Unduh Excel

            </a>

        </div>

        <div class="table-responsive">

            <table class="table table-hover">

                <thead>
                    <tr>
                        <th>No</th>
                        <th>Nomor Transaksi</th>
                        <th>Tanggal</th>
                        <th>Pelanggan</th>
                        <th>Petugas</th>
                        <th>Status</th>
                        <th class="text-end">Total</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if ($salesRows): ?>

                        <?php foreach ($salesRows as $i => $sale): ?>

                            <tr>

                                <td><?= $i + 1 ?></td>

                                <td>
                                    <?= htmlspecialchars(
                                        $sale["nomor_transaksi"]
                                    ) ?>
                                </td>

                                <td>
                                    <?= date(
                                        "d-m-Y H:i",
                                        strtotime($sale["tanggal"])
                                    ) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        $sale["nama_pelanggan"]
                                    ) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        $sale["nama_petugas"] ?? "-"
                                    ) ?>
                                </td>

                                <td>

                                    <?php if (
                                        $sale["status_pembayaran"] === "lunas"
                                    ): ?>

                                        <span class="badge text-bg-success">
                                            Lunas
                                        </span>

                                    <?php else: ?>

                                        <span class="badge text-bg-warning">
                                            Utang
                                        </span>

                                    <?php endif; ?>

                                </td>

                                <td class="text-end">
                                    Rp <?= number_format(
                                        (float)$sale["total"],
                                        0, ',', '.'
                                    ) ?>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="7"
                                class="text-center text-muted py-4">

                                Tidak ada transaksi pada periode ini.

                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

                <?php if ($salesRows): ?>

                    <tfoot>
                        <tr>
                            <th colspan="6" class="text-end">
                                Total Penjualan
                            </th>

                            <th class="text-end">
                                Rp <?= number_format(
                                    (float)$summary["total_penjualan"],
                                    0, ',', '.'
                                ) ?>
                            </th>
                        </tr>
                    </tfoot>

                <?php endif; ?>

            </table>

        </div>

    </div>

</main>

<?php require_once "../includes/footer.php"; ?>

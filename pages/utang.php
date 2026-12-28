<?php
require_once "../includes/auth.php";
require_once "../config/database.php";
require_once "../includes/paging.php";

if (!in_array($_SESSION["role"], ["owner", "petugas"], true)) {
    http_response_code(403);
    exit("Anda tidak memiliki izin mengelola utang.");
}

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$message = "";
$messageType = "success";

// Proses pembayaran utang
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!hash_equals(
        $_SESSION["csrf_token"],
        $_POST["csrf_token"] ?? ""
    )) {
        http_response_code(403);
        exit("Permintaan tidak valid.");
    }

    $debtId = filter_var(
        $_POST["debt_id"] ?? "",
        FILTER_VALIDATE_INT
    );

    $amountInput = trim($_POST["jumlah_bayar"] ?? "");
    $amount = filter_var($amountInput, FILTER_VALIDATE_FLOAT);
    $note = trim($_POST["catatan"] ?? "");

    if (
        !$debtId ||
        $amount === false ||
        !is_finite((float)$amount) ||
        (float)$amount <= 0 ||
        !preg_match('/^\d{1,10}(\.\d{1,2})?$/', $amountInput)
    ) {
        $message = "Data pembayaran tidak valid.";
        $messageType = "danger";
    } else {
        try {
            $pdo->beginTransaction();
            // Kunci baris utang selama pembayaran diproses
            $stmt = $pdo->prepare(
                "SELECT id, jumlah_utang, sisa_utang, status
                 FROM debts
                 WHERE id = ?
                 FOR UPDATE"
            );
            $stmt->execute([$debtId]);
            $debt = $stmt->fetch();
            if (!$debt || $debt["status"] === "lunas") {
                throw new Exception(
                    "Utang tidak ditemukan atau sudah lunas."
                );
            }
            $remaining = (float)$debt["sisa_utang"];
            $paymentAmount = (float)$amount;
            if ($paymentAmount > $remaining) {
                throw new Exception(
                    "Pembayaran melebihi sisa utang."
                );
            }
            $newRemaining = round(
                $remaining - $paymentAmount,
                2
            );
            $newStatus = $newRemaining <= 0
                ? "lunas"
                : "cicilan";
            // Simpan riwayat pembayaran
            $stmt = $pdo->prepare(
                "INSERT INTO debt_payments
                (debt_id, user_id, jumlah_bayar, catatan)
                VALUES (?, ?, ?, ?)"
            );
            $stmt->execute([
                $debtId,
                $_SESSION["user_id"],
                $paymentAmount,
                $note !== "" ? $note : null
            ]);

            // Perbarui saldo dan status
            $stmt = $pdo->prepare(
                "UPDATE debts
                 SET sisa_utang = ?, status = ?
                 WHERE id = ?"
            );
            $stmt->execute([
                $newRemaining,
                $newStatus,
                $debtId
            ]);
            $pdo->commit();
            $_SESSION["utang_message"] =
                "Pembayaran berhasil dicatat.";
            $_SESSION["utang_message_type"] = "success";
            // Tetap di halaman dan pencarian yang sama
            header("Location: " . $_SERVER["REQUEST_URI"]);
            exit;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log($e->getMessage());
            $message = $e instanceof PDOException
                ? "Pembayaran gagal disimpan."
                : $e->getMessage();
            $messageType = "danger";
        }
    }
}

// Notifikasi
if (isset($_SESSION["utang_message"])) {
    $message = $_SESSION["utang_message"];
    $messageType = $_SESSION["utang_message_type"];
    unset(
        $_SESSION["utang_message"],
        $_SESSION["utang_message_type"]
    );
}

// Statistik
$totalOutstanding = $pdo->query(
    "SELECT COALESCE(SUM(sisa_utang), 0)
     FROM debts
     WHERE status <> 'lunas'"
)->fetchColumn();

$totalUnpaid = $pdo->query(
    "SELECT COUNT(*)
     FROM debts
     WHERE status = 'belum_lunas'"
)->fetchColumn();

$totalInstallment = $pdo->query(
    "SELECT COUNT(*)
     FROM debts
     WHERE status = 'cicilan'"
)->fetchColumn();

$totalPaid = $pdo->query(
    "SELECT COUNT(*)
     FROM debts
     WHERE status = 'lunas'"
)->fetchColumn();

// Daftar utang: pencarian + paging
$cari = trim($_GET["q"] ?? "");
$kunci = "%" . $cari . "%";
$filter = "FROM debts d
     JOIN customers c ON d.customer_id = c.id
     LEFT JOIN sales s ON d.sale_id = s.id
     WHERE c.nama LIKE ? OR c.no_hp LIKE ?";

$stmt = $pdo->prepare("SELECT COUNT(*) $filter");
$stmt->execute([$kunci, $kunci]);
$p = ambilPaging($stmt->fetchColumn());

$stmt = $pdo->prepare(
    "SELECT d.*, c.nama AS nama_pelanggan, c.no_hp, s.nomor_transaksi
     $filter
     ORDER BY
        CASE WHEN d.status = 'lunas' THEN 1 ELSE 0 END,
        d.tenggat ASC,
        d.id DESC
     LIMIT {$p['mulai']}, {$p['per']}"
);
$stmt->execute([$kunci, $kunci]);
$debts = $stmt->fetchAll();

// Riwayat 20 pembayaran terakhir
$paymentHistory = $pdo->query(
    "SELECT
        dp.jumlah_bayar,
        dp.tanggal_bayar,
        dp.catatan,
        c.nama AS nama_pelanggan,
        u.nama AS nama_petugas,
        s.nomor_transaksi
     FROM debt_payments dp
     JOIN debts d ON dp.debt_id = d.id
     JOIN customers c ON d.customer_id = c.id
     JOIN users u ON dp.user_id = u.id
     LEFT JOIN sales s ON d.sale_id = s.id
     ORDER BY dp.tanggal_bayar DESC
     LIMIT 20"
)->fetchAll();

$pageTitle = "Utang Pelanggan";
require_once "../includes/header.php";
require_once "../includes/sidebar.php";
?>

<main class="main-content">
    <div class="topbar">
        <div class="page-heading">
            <h2>Utang Pelanggan</h2>
            <p>Kelola saldo utang dan pembayaran pelanggan.</p>
        </div>
        <a href="<?= BASE_URL ?>/logout.php" class="btn btn-outline-danger btn-sm">
            <i class="bi bi-box-arrow-right"></i>
            Logout
        </a>
    </div>
    <?php if ($message): ?>
        <div class="alert alert-<?= htmlspecialchars($messageType) ?>">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <!-- Statistik -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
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
        <div class="col-md-3">
            <div class="stat-card">
                <div class="stat-icon icon-orange">
                    <i class="bi bi-clock"></i>
                </div>
                <small>Belum Dicicil</small>
                <h3><?= number_format($totalUnpaid) ?></h3>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card">
                <div class="stat-icon icon-blue">
                    <i class="bi bi-arrow-repeat"></i>
                </div>
                <small>Sedang Dicicil</small>
                <h3><?= number_format($totalInstallment) ?></h3>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card">
                <div class="stat-icon icon-green">
                    <i class="bi bi-check-circle"></i>
                </div>
                <small>Sudah Lunas</small>
                <h3><?= number_format($totalPaid) ?></h3>
            </div>
        </div>
    </div>

    <!-- Daftar utang -->
    <div class="content-card">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
            <h5 class="mb-0">Daftar Utang Pelanggan</h5>
            <?php formCari($cari, $p["per"], "Cari nama / no. HP..."); ?>
        </div>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Pelanggan</th>
                        <th>No. Transaksi</th>
                        <th>Total Utang</th>
                        <th>Sisa Utang</th>
                        <th>Tenggat</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php if ($debts): ?>
                    <?php foreach ($debts as $debt): ?>
                        <tr>
                            <td>
                                <strong>
                                    <?= htmlspecialchars($debt["nama_pelanggan"]) ?>
                                </strong>
                                <br>
                                <small class="text-muted">
                                    <?= htmlspecialchars($debt["no_hp"] ?? "-") ?>
                                </small>
                            </td>
                            <td>
                                <?= htmlspecialchars($debt["nomor_transaksi"] ?? "-") ?>
                            </td>
                            <td>
                                Rp <?= number_format((float)$debt["jumlah_utang"], 0, ',', '.') ?>
                            </td>
                            <td class="fw-bold text-danger">
                                Rp <?= number_format((float)$debt["sisa_utang"], 0, ',', '.') ?>
                            </td>
                            <td>
                                <?= date("d-m-Y", strtotime($debt["tenggat"])) ?>
                            </td>
                            <td>
                                <?php if ($debt["status"] === "lunas"): ?>
                                    <span class="badge text-bg-success">
                                        Lunas
                                    </span>
                                <?php elseif ($debt["status"] === "cicilan"): ?>
                                    <span class="badge text-bg-info">
                                        Cicilan
                                    </span>
                                <?php else: ?>
                                    <span class="badge text-bg-warning">
                                        Belum Lunas
                                    </span>
                                <?php endif; ?>
                                <?php if ($debt["status"] !== "lunas"): ?>
                                    <br>
                                    <?php if ($debt["tenggat"] < date("Y-m-d")): ?>
                                        <span class="badge text-bg-danger mt-1">
                                            <i class="bi bi-exclamation-circle"></i>
                                            Terlambat
                                        </span>
                                    <?php elseif ($debt["tenggat"] === date("Y-m-d")): ?>
                                        <span class="badge text-bg-warning mt-1">
                                            <i class="bi bi-bell"></i>
                                            Jatuh Tempo Hari Ini
                                        </span>
                                    <?php elseif (
                                        $debt["tenggat"] ===
                                        date("Y-m-d", strtotime("+1 day"))
                                    ): ?>
                                        <span class="badge text-bg-info mt-1">
                                            Jatuh Tempo Besok
                                        </span>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($debt["status"] !== "lunas"): ?>
                                    <button class="btn btn-sm btn-success" data-bs-toggle="collapse" data-bs-target="#pay<?= $debt["id"] ?>">
                                        <i class="bi bi-cash"></i>
                                        Bayar
                                    </button>
                                <?php else: ?>
                                    <span class="text-success small">
                                        Selesai
                                    </span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php if ($debt["status"] !== "lunas"): ?>
                        <tr class="collapse" id="pay<?= $debt["id"] ?>">
                            <td colspan="7">
                                <div class="bg-light rounded p-3">
                                    <h6 class="fw-bold">
                                        Catat Pembayaran
                                    </h6>
                                    <p class="small">
                                        Sisa utang:
                                        <strong>
                                            Rp <?= number_format((float)$debt["sisa_utang"], 0, ',', '.') ?>
                                        </strong>
                                    </p>
                                    <form method="POST">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION["csrf_token"]) ?>">
                                        <input type="hidden" name="debt_id" value="<?= $debt["id"] ?>">
                                        <div class="row g-2">
                                            <div class="col-md-4">
                                                <input type="number" name="jumlah_bayar" class="form-control" min="0.01" max="<?= htmlspecialchars($debt["sisa_utang"]) ?>" step="0.01" placeholder="Jumlah pembayaran" required>
                                            </div>
                                            <div class="col-md-5">
                                                <input type="text" name="catatan" class="form-control" maxlength="255" placeholder="Catatan pembayaran (opsional)">
                                            </div>
                                            <div class="col-md-3">
                                                <button type="submit" class="btn btn-success w-100">
                                                    Simpan Pembayaran
                                                </button>
                                            </div>
                                        </div>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        <?php endif; ?>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">
                            <?= $cari !== "" ? "Pelanggan tidak ditemukan." : "Belum ada catatan utang pelanggan." ?>
                        </td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php tombolHalaman($p, $cari); ?>
    </div>

 <!-- bagian riwayat pembayaran utang terakhir -->
<div class="content-card mt-4">
    <h5 class="mb-4">Riwayat Pembayaran Terakhir</h5>
    <div class="table-responsive">
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>Pelanggan</th>
                    <th>No. Transaksi</th>
                    <th>Jumlah Bayar</th>
                    <th>Petugas</th>
                    <th>Tanggal</th>
                    <th>Catatan</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($paymentHistory): ?>
                <?php foreach ($paymentHistory as $payment): ?>
                    <tr>
                        <td>
                            <?= htmlspecialchars($payment["nama_pelanggan"]) ?>
                        </td>
                        <td>
                            <?= htmlspecialchars($payment["nomor_transaksi"] ?? "-") ?>
                        </td>
                        <td class="text-success fw-bold">
                            Rp <?= number_format((float)$payment["jumlah_bayar"], 0, ',', '.') ?>
                        </td>
                        <td>
                            <?= htmlspecialchars($payment["nama_petugas"]) ?>
                        </td>
                        <td>
                            <?= date("d-m-Y H:i", strtotime($payment["tanggal_bayar"])) ?>
                        </td>
                        <td>
                            <?= htmlspecialchars($payment["catatan"] ?? "-") ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="6"
                        class="text-center text-muted py-4">
                        Belum ada riwayat pembayaran.
                    </td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
</main>
<?php require_once "../includes/footer.php"; ?>

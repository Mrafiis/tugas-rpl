<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

if (!in_array($_SESSION["role"], ["owner", "petugas"], true)) {
    http_response_code(403);
    exit("Anda tidak memiliki izin melakukan transaksi.");
}

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$message = "";
$messageType = "danger";

$products = $pdo->query(
    "SELECT id, nama, harga, stok
     FROM products
     ORDER BY nama ASC"
)->fetchAll();

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (!hash_equals(
        $_SESSION["csrf_token"],
        $_POST["csrf_token"] ?? ""
    )) {
        http_response_code(403);
        exit("Permintaan tidak valid.");
    }

    $payment = $_POST["payment"] ?? "";
    $customerName = trim($_POST["customer_name"] ?? "");
    $customerPhone = trim($_POST["customer_phone"] ?? "");
    $dueDate = $_POST["due_date"] ?? "";

    $productIds = $_POST["product_id"] ?? [];
    $quantities = $_POST["quantity"] ?? [];

    // Validasi jenis pembayaran
    if (!in_array($payment, ["lunas", "utang"], true)) {
        $message = "Metode pembayaran tidak valid.";
    }

    // Validasi pelanggan untuk transaksi utang
    elseif ($payment === "utang" && $customerName === "") {
        $message = "Nama pelanggan wajib diisi untuk transaksi utang.";
    }

    elseif (
        $payment === "utang" &&
        (
            !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dueDate) ||
            !DateTime::createFromFormat('!Y-m-d', $dueDate) ||
            DateTime::createFromFormat('!Y-m-d', $dueDate)->format('Y-m-d') !== $dueDate
        )
    ) {
        $message = "Tanggal tenggat pembayaran tidak valid.";
    }

    elseif (
        !is_array($productIds) ||
        !is_array($quantities) ||
        count($productIds) === 0 ||
        count($productIds) !== count($quantities)
    ) {
        $message = "Keranjang masih kosong atau tidak valid.";
    }
    else {

        // Gabungkan produk yang sama
        $cart = [];
        foreach ($productIds as $index => $productId) {
            $id = filter_var($productId, FILTER_VALIDATE_INT);
            $qty = filter_var(
                $quantities[$index],
                FILTER_VALIDATE_INT
            );
            if (!$id || !$qty || $qty < 1) {
                $message = "Produk atau kuantitas tidak valid.";
                break;
            }
            $cart[$id] = ($cart[$id] ?? 0) + $qty;
        }

        if ($message === "") {
            try {
                $pdo->beginTransaction();
                $items = [];
                $total = 0;

                // Periksa dan kunci stok produk
                ksort($cart);
                $stmtProduct = $pdo->prepare(
                    "SELECT id, nama, harga, stok
                     FROM products
                     WHERE id = ?
                     FOR UPDATE"
                );

                foreach ($cart as $id => $qty) {
                    $stmtProduct->execute([$id]);
                    $product = $stmtProduct->fetch();
                    if (!$product) {
                        throw new Exception("Produk tidak ditemukan.");
                    }
                    if (
                        $product["stok"] === null ||
                        $qty > (int)$product["stok"]
                    ) {
                        throw new Exception(
                            "Stok {$product['nama']} gak cukup."
                        );
                    }
                    $price = (float)$product["harga"];
                    $subtotal = $price * $qty;
                    $total += $subtotal;
                    $items[] = [
                        "id" => $id,
                        "nama" => $product["nama"],
                        "harga" => $price,
                        "qty" => $qty,
                        "subtotal" => $subtotal
                    ];
                }

                // Simpan pelanggan jika identitas diisi
                $customerId = null;
                if ($customerName !== "") {
                    $stmtCustomer = $pdo->prepare(
                        "INSERT INTO customers (nama, no_hp)
                         VALUES (?, ?)"
                    );
                    $stmtCustomer->execute([
                        $customerName,
                        $customerPhone !== "" ? $customerPhone : null
                    ]);
                    $customerId = $pdo->lastInsertId();
                }

                // Buat nomor transaksi
                $transactionNumber =
                    "TRX-" . date("YmdHis") . "-" .
                    strtoupper(bin2hex(random_bytes(3)));

                // Simpan transaksi utama
                $stmtSale = $pdo->prepare(
                    "INSERT INTO sales
                    (nomor_transaksi, user_id, customer_id,
                     total, status_pembayaran)
                    VALUES (?, ?, ?, ?, ?)"
                );
                $stmtSale->execute([
                    $transactionNumber,
                    $_SESSION["user_id"],
                    $customerId,
                    $total,
                    $payment
                ]);
                $saleId = $pdo->lastInsertId();

                // Simpan rincian transaksi
                $stmtDetail = $pdo->prepare(
                    "INSERT INTO sale_details
                    (sale_id, product_id, quantity, harga, subtotal)
                    VALUES (?, ?, ?, ?, ?)"
                );

                // Kurangi stok
                $stmtStock = $pdo->prepare(
                    "UPDATE products
                     SET stok = stok - ?
                     WHERE id = ? AND stok >= ?"
                );

                foreach ($items as $item) {
                    $stmtDetail->execute([
                        $saleId,
                        $item["id"],
                        $item["qty"],
                        $item["harga"],
                        $item["subtotal"]
                    ]);
                    $stmtStock->execute([
                        $item["qty"],
                        $item["id"],
                        $item["qty"]
                    ]);
                    if ($stmtStock->rowCount() !== 1) {
                        throw new Exception(
                            "Gagal memperbarui stok produk."
                        );
                    }
                }

                // Catat utang jika pembayaran belum lunas
                if ($payment === "utang") {
                    $stmtDebt = $pdo->prepare(
                        "INSERT INTO debts
                        (customer_id, sale_id, jumlah_utang, sisa_utang, tenggat)
                        VALUES (?, ?, ?, ?, ?)"
                    );
                    $stmtDebt->execute([
                        $customerId,
                        $saleId,
                        $total,
                        $total,
                        $dueDate
                    ]);
                }
                $pdo->commit();
                header(
                    "Location: struk.php?id=" .
                    urlencode($saleId)
                );
                exit;
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log($e->getMessage());
                $message = $e instanceof PDOException
                    ? "Transaksi gagal disimpan. Periksa database."
                    : $e->getMessage();
            }
        }
    }
}

$pageTitle = "Transaksi Penjualan";
require_once "../includes/header.php";
require_once "../includes/sidebar.php";
?>
<main class="main-content">
    <div class="topbar">
        <div class="page-heading">
            <h2>Transaksi Penjualan</h2>
            <p>Catat pesanan dan pembayaran pelanggan.</p>
        </div>
        <a href="<?= BASE_URL ?>/logout.php" class="btn btn-outline-danger btn-sm">
            <i class="bi bi-box-arrow-right"></i>
            Logout
        </a>
    </div>
    <?php if ($message): ?>
        <div class="alert alert-danger">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>
    <?php if (count($products) === 0): ?>
        <div class="alert alert-warning">
            Belum ada menu. Tambahkan produk terlebih dahulu
            melalui halaman Menu & Inventaris.
        </div>
    <?php else: ?>

    <form method="POST" id="transactionForm">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION["csrf_token"]) ?>">
        <div class="content-card mb-4">
            <h5 class="mb-3">Keranjang Pesanan</h5>
            <div id="cartItems"></div>
            <button type="button" class="btn btn-outline-success btn-sm mt-3" id="addProduct">
                <i class="bi bi-plus-circle"></i>
                Tambah Menu
            </button>
            <hr>
            <div class="text-end">
                <small class="text-muted">Total Pembayaran</small>
                <h3 class="fw-bold text-success" id="grandTotal">
                    Rp 0
                </h3>
            </div>
        </div>
        <div class="content-card mb-4">
            <h5 class="mb-3">Informasi Pelanggan</h5>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Nama Pelanggan</label>
                    <input type="text" name="customer_name" id="customerName" class="form-control" maxlength="100" placeholder="Nama pelanggan (opsional)">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Nomor HP</label>
                    <input type="text" name="customer_phone" class="form-control" maxlength="20" placeholder="Nomor HP pelanggan">
                </div>
            </div>
        </div>
        <div class="content-card mb-4">
            <h5 class="mb-3">Pembayaran</h5>
            <div class="mb-3">
                <label class="form-label">Status Pembayaran</label>
                <select name="payment" id="payment" class="form-select" required>
                    <option value="lunas">Lunas</option>
                    <option value="utang">Utang</option>
                </select>
            </div>
            <div class="mb-3" id="dueDateGroup" hidden>
                <label class="form-label">
                    Tenggat Pembayaran
                </label>
                <input type="date" name="due_date" id="dueDate" class="form-control">
            </div>
            <button type="submit" class="btn btn-success btn-lg w-100">
                Simpan Transaksi
            </button>
        </div>
    </form>
    <?php endif; ?>
</main>

<script>
const products = <?= json_encode(
    $products,
    JSON_HEX_TAG | JSON_HEX_APOS |
    JSON_HEX_QUOT | JSON_HEX_AMP
) ?>;

const cartItems = document.getElementById("cartItems");
const addProduct = document.getElementById("addProduct");
const grandTotal = document.getElementById("grandTotal");
const payment = document.getElementById("payment");
const dueDateGroup = document.getElementById("dueDateGroup");
const dueDate = document.getElementById("dueDate");
const customerName = document.getElementById("customerName");
function formatRupiah(number) {
    return "Rp " + Math.round(number).toLocaleString("id-ID");
}
function createRow() {
    const row = document.createElement("div");
    row.className = "row g-2 align-items-end mb-3 cart-row";
    const options = products.map(product => {
        const option = document.createElement("option");
        option.value = product.id;
        option.textContent =
            `${product.nama} | ${formatRupiah(Number(product.harga))} | Stok: ${product.stok ?? "Belum diatur"}`;
        return option;
    });
    const productCol = document.createElement("div");
    productCol.className = "col-md-6";
    const productLabel = document.createElement("label");
    productLabel.className = "form-label";
    productLabel.textContent = "Menu / Barang";
    const select = document.createElement("select");
    select.name = "product_id[]";
    select.className = "form-select";
    select.required = true;
    const placeholder = document.createElement("option");
    placeholder.value = "";
    placeholder.textContent = "Pilih menu";
    select.appendChild(placeholder);
    options.forEach(option => select.appendChild(option));
    productCol.append(productLabel, select);
    const qtyCol = document.createElement("div");
    qtyCol.className = "col-md-3";
    const qtyLabel = document.createElement("label");
    qtyLabel.className = "form-label";
    qtyLabel.textContent = "Kuantitas";
    const quantity = document.createElement("input");
    quantity.type = "number";
    quantity.name = "quantity[]";
    quantity.className = "form-control";
    quantity.min = "1";
    quantity.step = "1";
    quantity.value = "1";
    quantity.required = true;
    qtyCol.append(qtyLabel, quantity);
    const buttonCol = document.createElement("div");
    buttonCol.className = "col-md-3";
    const remove = document.createElement("button");
    remove.type = "button";
    remove.className = "btn btn-outline-danger w-100";
    remove.textContent = "Hapus";
    remove.addEventListener("click", () => {
        row.remove();
        calculateTotal();
    });
    buttonCol.appendChild(remove);
    row.append(productCol, qtyCol, buttonCol);
    cartItems.appendChild(row);
    select.addEventListener("change", calculateTotal);
    quantity.addEventListener("input", calculateTotal);
}

function calculateTotal() {
    let total = 0;
    document.querySelectorAll(".cart-row").forEach(row => {
        const id = row.querySelector("select").value;
        const qty = Number(row.querySelector("input").value);
        const product = products.find(
            item => String(item.id) === id
        );
        if (product && qty > 0) {
            total += Number(product.harga) * qty;
        }
    });
    grandTotal.textContent = formatRupiah(total);
}
addProduct?.addEventListener("click", createRow);
payment.addEventListener("change", () => {
    const isDebt = payment.value === "utang";
    dueDateGroup.hidden = !isDebt;
    dueDate.required = isDebt;
    customerName.required = isDebt;
});
document.getElementById("transactionForm")?.addEventListener(
    "submit",
    event => {
        if (cartItems.querySelectorAll(".cart-row").length === 0) {
            event.preventDefault();
            alert("Tambahkan minimal satu menu.");
            return;
        }
        if (!confirm("Apakah kamu yakin ingin menyimpan transaksi?")) {
            event.preventDefault();
        }
    }
);
createRow();
</script>
<?php require_once "../includes/footer.php"; ?>

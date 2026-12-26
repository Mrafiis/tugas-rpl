<?php
$currentPage = basename($_SERVER["PHP_SELF"]);
?>
<aside class="sidebar" id="sidebar">
    <div class="sidebar-brand">
        <div>
            <h5>Warung Bu Ros</h5>
            <small>Sistem management warung bu ros</small>
        </div>
    </div>
    <div class="sidebar-menu">
        <small class="menu-label">MENU UTAMA</small>
       <a href="/Aplikasi POS Bu ros/dashboard.php"
          class="menu-item">
            <i class="bi bi-grid"></i>
            <span>Dashboard</span>
        </a>
        <small class="menu-label mt-4">MANAJEMEN</small>
        <a href="<?= BASE_URL ?>/pages/menu.php"
          class="menu-item <?= $currentPage === 'menu.php' ? 'active' : '' ?>">
            <i class="bi bi-receipt"></i>
            <span>Menu</span>
        </a>
        <a href="<?= BASE_URL ?>/pages/transaksi.php"
          class="menu-item <?= $currentPage === 'transaksi.php' ? 'active' : '' ?>">
            <i class="bi bi-receipt"></i>
            <span>Transaksi</span>
        </a>
        <a href="<?= BASE_URL ?>/pages/utang.php"
          class="menu-item <?= $currentPage === 'utang.php' ? 'active' : '' ?>">
            <i class="bi bi-wallet2"></i>
            <span>Utang Pelanggan</span>
        </a>
        <small class="menu-label mt-4">LAPORAN</small>
        <a href="<?= BASE_URL ?>/pages/laporan.php"
            class="menu-item <?= $currentPage === 'laporan.php' ? 'active' : '' ?>">
                <i class="bi bi-bar-chart"></i>
                <span>Laporan Penjualan</span>
        </a>
        <?php if (($_SESSION["role"] ?? "") === "owner"): ?>
            <a href="<?= BASE_URL ?>/pages/pengguna.php"
            class="menu-item <?= $currentPage === 'pengguna.php' ? 'active' : '' ?>">
                <i class="bi bi-people"></i>
                <span>Manajemen Pengguna</span>
            </a>
        <?php endif; ?>
    </div>
    <div class="sidebar-bottom">
        <div class="user-avatar">
            <?= strtoupper(substr($_SESSION["nama"], 0, 1)) ?>
        </div>
        <div class="user-info">
            <strong><?= htmlspecialchars($_SESSION["nama"]) ?></strong>
            <small><?= htmlspecialchars($_SESSION["role"]) ?></small>
        </div>
    </div>
</aside>

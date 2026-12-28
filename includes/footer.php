<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= BASE_URL ?>/assets/js/script.js"></script>

<?php if (($_SESSION["role"] ?? "") === "petugas"): ?>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
document.querySelectorAll('a.menu-item[href$="/pages/menu.php"], a.menu-item[href$="/pages/laporan.php"]')
    .forEach(function (link) {
        link.addEventListener('click', function (event) {
            event.preventDefault();
            Swal.fire({
                icon: 'warning',
                title: 'Akses Terbatas',
                text: 'Menu ini hanya bisa dibuka oleh Owner.',
                confirmButtonText: 'Mengerti',
                confirmButtonColor: '#198754'
            });
        });
    });
</script>
<?php endif; ?>
</body>
</html>

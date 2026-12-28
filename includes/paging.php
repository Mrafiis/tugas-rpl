<?php
// Pencarian + paging. Jumlah per halaman 5 sampai 10, bawaan 5.
function ambilPaging($total)
{
    $per = min(10, max(5, (int) ($_GET["per"] ?? 5)));
    $totalHalaman = max(1, (int) ceil($total / $per));
    $halaman = min($totalHalaman, max(1, (int) ($_GET["hal"] ?? 1)));

    return [
        "per" => $per,
        "halaman" => $halaman,
        "totalHalaman" => $totalHalaman,
        "mulai" => ($halaman - 1) * $per,
        "total" => (int) $total,
    ];
}

function formCari($cari, $per, $placeholder)
{ ?>
    <form method="GET" class="d-flex flex-wrap gap-2">
        <input type="search" name="q" class="form-control form-control-sm w-auto"
               placeholder="<?= htmlspecialchars($placeholder) ?>"
               value="<?= htmlspecialchars($cari) ?>">
        <select name="per" class="form-select form-select-sm w-auto" onchange="this.form.submit()">
            <?php for ($i = 5; $i <= 10; $i++): ?>
                <option value="<?= $i ?>" <?= $i === $per ? "selected" : "" ?>><?= $i ?> baris</option>
            <?php endfor; ?>
        </select>
        <button class="btn btn-success btn-sm"><i class="bi bi-search"></i> Cari</button>
    </form>
<?php }

function tombolHalaman($p, $cari)
{
    $link = function ($hal) use ($p, $cari) {
        return "?" . htmlspecialchars(http_build_query(
            ["q" => $cari, "per" => $p["per"], "hal" => $hal]
        ));
    };
    ?>
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3">
        <small class="text-muted">
            Halaman <?= $p["halaman"] ?> dari <?= $p["totalHalaman"] ?> (<?= $p["total"] ?> data)
        </small>
        <div class="btn-group btn-group-sm">
            <a class="btn btn-outline-success <?= $p["halaman"] <= 1 ? "disabled" : "" ?>"
               href="<?= $link($p["halaman"] - 1) ?>">&laquo; Sebelumnya</a>
            <a class="btn btn-outline-success <?= $p["halaman"] >= $p["totalHalaman"] ? "disabled" : "" ?>"
               href="<?= $link($p["halaman"] + 1) ?>">Berikutnya &raquo;</a>
        </div>
    </div>
<?php }

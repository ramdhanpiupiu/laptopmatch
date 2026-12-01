<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';

$id = (int) ($_GET['id'] ?? 0);
$stmt = db()->prepare('SELECT * FROM laptops WHERE id = ?');
$stmt->execute([$id]);
$laptop = $stmt->fetch();

if (!$laptop) {
    http_response_code(404);
    $pageTitle = 'Laptop tidak ditemukan';
    require __DIR__ . '/includes/header.php';
    echo '<div class="container py-5"><div class="alert alert-danger">Data laptop tidak ditemukan. <a href="/laptops.php">Kembali ke katalog</a>.</div></div>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

$pageTitle = $laptop['nama'];
$activeNav = 'laptops';

$criteria = criterionRows();
$vector = laptopVector($laptop, $criteria);
$allLaptops = laptopRows();
$maxByCriterion = [];
foreach ($criteria as $j => $criterion) {
    $column = array_map(static fn($row) => laptopVector($row, $criteria)[$j], $allLaptops);
    $maxByCriterion[$j] = max($column) ?: 1;
    $minByCriterion[$j] = min($column);
}

require __DIR__ . '/includes/header.php';
?>
<section class="py-4">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb small mb-3">
                <li class="breadcrumb-item"><a href="/index.php">Beranda</a></li>
                <li class="breadcrumb-item"><a href="/laptops.php">Data Laptop</a></li>
                <li class="breadcrumb-item active" aria-current="page"><?= e($laptop['nama']); ?></li>
            </ol>
        </nav>

        <div class="row g-4">
            <div class="col-lg-5">
                <div class="card border-0 shadow-sm overflow-hidden">
                    <img src="<?= e(imageUrl($laptop)); ?>" alt="<?= e($laptop['nama']); ?>" class="w-100" style="height: 320px; object-fit: cover;" onerror="this.src='https://placehold.co/800x500/e2e8f0/334155?text=Laptop';">
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <span class="badge text-bg-dark mb-2"><?= e($laptop['brand']); ?></span>
                                <?php if ((int) $laptop['unggulan'] === 1): ?><span class="badge text-bg-primary mb-2"><i class="bi bi-stars me-1"></i>Unggulan</span><?php endif; ?>
                                <h1 class="h4 fw-bold mb-1"><?= e($laptop['nama']); ?></h1>
                                <div class="text-muted small">Kode alternatif: <?= e($laptop['kode']); ?></div>
                            </div>
                        </div>
                        <div class="display-6 fw-bold text-primary mt-3"><?= e(rupiah($laptop['harga'])); ?></div>
                    </div>
                </div>
            </div>
            <div class="col-lg-7">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body p-4">
                        <h2 class="h5 fw-bold mb-3"><i class="bi bi-info-circle text-primary me-2"></i>Deskripsi</h2>
                        <p class="text-muted"><?= nl2br(e($laptop['deskripsi'] ?: 'Belum ada deskripsi untuk laptop ini.')); ?></p>

                        <h2 class="h5 fw-bold mb-3 mt-4"><i class="bi bi-cpu text-primary me-2"></i>Spesifikasi Lengkap</h2>
                        <div class="table-responsive">
                            <table class="table table-sm align-middle mb-4">
                                <tbody>
                                    <tr><th class="text-muted fw-normal" style="width: 200px;">Prosesor</th><td class="fw-semibold"><?= e($laptop['processor']); ?></td></tr>
                                    <tr><th class="text-muted fw-normal">RAM</th><td class="fw-semibold"><?= e($laptop['ram']); ?> GB</td></tr>
                                    <tr><th class="text-muted fw-normal">Penyimpanan</th><td class="fw-semibold"><?= e($laptop['storage']); ?> GB SSD</td></tr>
                                    <tr><th class="text-muted fw-normal">GPU</th><td class="fw-semibold"><?= e($laptop['gpu']); ?></td></tr>
                                    <tr><th class="text-muted fw-normal">Ukuran layar</th><td class="fw-semibold"><?= e($laptop['layar']); ?> inci</td></tr>
                                    <tr><th class="text-muted fw-normal">Skor prosesor</th><td class="fw-semibold"><?= e($laptop['processor_score']); ?> / 100</td></tr>
                                    <tr><th class="text-muted fw-normal">Skor GPU</th><td class="fw-semibold"><?= e($laptop['gpu_score']); ?> / 100</td></tr>
                                </tbody>
                            </table>
                        </div>

                        <h2 class="h5 fw-bold mb-3"><i class="bi bi-bar-chart text-primary me-2"></i>Posisi Nilai Kriteria</h2>
                        <?php foreach ($criteria as $j => $criterion): ?>
                            <?php
                            $value = $vector[$j];
                            $isCost = $criterion['atribut'] === 'cost';
                            $percent = $isCost
                                ? (($maxByCriterion[$j] - $value) / max(1, $maxByCriterion[$j] - $minByCriterion[$j])) * 100
                                : (($value - $minByCriterion[$j]) / max(1, $maxByCriterion[$j] - $minByCriterion[$j])) * 100;
                            $percent = max(0, min(100, $percent));
                            $display = formatCriterionValue((string) ($criterion['field'] ?? ''), $value);
                            ?>
                            <div class="mb-3">
                                <div class="d-flex justify-content-between small mb-1">
                                    <span class="fw-semibold"><?= e($criterion['kode']); ?> &middot; <?= e($criterion['nama']); ?></span>
                                    <span class="text-muted"><?= $display; ?> <span class="badge <?= $isCost ? 'badge-cost' : 'badge-benefit'; ?> ms-1"><?= strtoupper(e($criterion['atribut'])); ?></span></span>
                                </div>
                                <div class="score-bar"><div class="score-fill" style="width: <?= round($percent, 1); ?>%"></div></div>
                            </div>
                        <?php endforeach; ?>

                        <div class="d-flex flex-wrap gap-2 mt-4">
                            <a href="/recommend.php?laptop=<?= (int) $laptop['id']; ?>" class="btn btn-primary"><i class="bi bi-sliders me-1"></i>Jadikan Pembanding</a>
                            <a href="/laptops.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Kembali ke Katalog</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>

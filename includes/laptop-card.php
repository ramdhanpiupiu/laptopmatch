<?php
/** @var array $laptop */
$compact = $compact ?? false;
?>
<div class="card card-laptop h-100 shadow-sm">
    <div class="position-relative">
        <img src="<?= e(imageUrl($laptop)); ?>" class="laptop-thumbnail" alt="<?= e($laptop['nama']); ?>" loading="lazy" onerror="this.src='https://placehold.co/600x400/e2e8f0/334155?text=Laptop';">
        <span class="badge text-bg-dark position-absolute top-0 start-0 m-3"><?= e($laptop['brand']); ?></span>
        <?php if ((int) ($laptop['unggulan'] ?? 0) === 1): ?>
            <span class="badge text-bg-primary position-absolute top-0 end-0 m-3"><i class="bi bi-stars me-1"></i>Unggulan</span>
        <?php endif; ?>
    </div>
    <div class="card-body d-flex flex-column p-4">
        <div class="small text-muted mb-1"><?= e($laptop['kode']); ?></div>
        <h5 class="card-title fw-bold mb-2"><?= e($laptop['nama']); ?></h5>
        <div class="text-primary fw-bold fs-5 mb-3"><?= e(rupiah($laptop['harga'])); ?></div>
        <div class="d-flex flex-wrap gap-2 mb-3">
            <span class="badge badge-spec"><i class="bi bi-memory me-1"></i><?= e($laptop['ram']); ?> GB RAM</span>
            <span class="badge badge-spec"><i class="bi bi-device-ssd me-1"></i><?= e($laptop['storage']); ?> GB SSD</span>
            <span class="badge badge-spec"><i class="bi bi-display me-1"></i><?= e($laptop['layar']); ?>&quot;</span>
        </div>
        <?php if (!$compact): ?>
            <div class="small text-muted mb-1"><i class="bi bi-cpu me-1"></i><?= e($laptop['processor']); ?></div>
            <div class="small text-muted mb-3"><i class="bi bi-gpu-card me-1"></i><?= e($laptop['gpu']); ?></div>
        <?php endif; ?>
        <div class="mt-auto pt-2 d-flex gap-2">
            <a href="/detail.php?id=<?= (int) $laptop['id']; ?>" class="btn btn-outline-secondary flex-grow-1"><i class="bi bi-eye me-1"></i>Detail</a>
            <a href="/recommend.php?laptop=<?= (int) $laptop['id']; ?>" class="btn btn-primary flex-grow-1"><i class="bi bi-arrow-right-circle me-1"></i>Bandingkan</a>
        </div>
    </div>
</div>

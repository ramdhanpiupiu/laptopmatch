<?php
declare(strict_types=1);
$adminPage = 'dashboard';
$adminTitle = 'Dashboard Ringkasan';
require_once __DIR__ . '/_header.php';

$totalLaptops = (int) db()->query('SELECT COUNT(*) FROM laptops')->fetchColumn();
$totalCriteria = (int) db()->query('SELECT COUNT(*) FROM criteria')->fetchColumn();
$totalRecs = (int) db()->query('SELECT COUNT(*) FROM recommendations')->fetchColumn();
$featuredLaptops = (int) db()->query('SELECT COUNT(*) FROM laptops WHERE unggulan = 1')->fetchColumn();

$recentRecs = db()->query('SELECT r.*, l.nama AS laptop_nama, l.brand FROM recommendations r LEFT JOIN laptops l ON r.top_laptop_id = l.id ORDER BY r.id DESC LIMIT 5')->fetchAll();
$latestLaptops = db()->query('SELECT * FROM laptops ORDER BY id DESC LIMIT 5')->fetchAll();
?>
<div class="row g-4 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm p-3">
            <div class="d-flex align-items-center gap-3">
                <div class="rounded-3 bg-primary bg-opacity-10 text-primary p-3"><i class="bi bi-laptop fs-3"></i></div>
                <div>
                    <div class="text-muted small">Total Laptop</div>
                    <div class="h3 fw-bold mb-0"><?= $totalLaptops; ?></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm p-3">
            <div class="d-flex align-items-center gap-3">
                <div class="rounded-3 bg-success bg-opacity-10 text-success p-3"><i class="bi bi-sliders fs-3"></i></div>
                <div>
                    <div class="text-muted small">Kriteria Penilaian</div>
                    <div class="h3 fw-bold mb-0"><?= $totalCriteria; ?></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm p-3">
            <div class="d-flex align-items-center gap-3">
                <div class="rounded-3 bg-info bg-opacity-10 text-info p-3"><i class="bi bi-check2-circle fs-3"></i></div>
                <div>
                    <div class="text-muted small">Riwayat Rekomendasi</div>
                    <div class="h3 fw-bold mb-0"><?= $totalRecs; ?></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm p-3">
            <div class="d-flex align-items-center gap-3">
                <div class="rounded-3 bg-warning bg-opacity-10 text-warning p-3"><i class="bi bi-star-fill fs-3"></i></div>
                <div>
                    <div class="text-muted small">Laptop Unggulan</div>
                    <div class="h3 fw-bold mb-0"><?= $featuredLaptops; ?></div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h5 class="fw-bold mb-0"><i class="bi bi-clock-history me-2 text-primary"></i>Riwayat Rekomendasi Terakhir</h5>
                <a href="/admin/results.php" class="btn btn-sm btn-outline-primary">Lihat Semua</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Waktu</th>
                            <th>Pengguna</th>
                            <th>Kebutuhan</th>
                            <th>Rekomendasi Teratas</th>
                            <th class="text-end">Skor</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!$recentRecs): ?>
                            <tr><td colspan="5" class="text-center py-4 text-muted">Belum ada riwayat rekomendasi. Pengunjung belum menjalankan perhitungan.</td></tr>
                        <?php else: ?>
                            <?php foreach ($recentRecs as $rec): ?>
                                <tr>
                                    <td class="small text-muted"><?= date('d/m H:i', strtotime($rec['created_at'])); ?></td>
                                    <td class="fw-semibold"><?= e($rec['nama_pengguna']); ?></td>
                                    <td><span class="badge text-bg-light"><?= e($rec['keperluan']); ?></span></td>
                                    <td><?= e($rec['top_laptop_nama'] ?? '-'); ?></td>
                                    <td class="text-end font-monospace fw-bold text-primary"><?= number_format((float) $rec['top_score'], 4, ',', '.'); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h5 class="fw-bold mb-0"><i class="bi bi-laptop me-2 text-primary"></i>Laptop Terbaru</h5>
                <a href="/admin/laptops.php" class="btn btn-sm btn-outline-primary">Kelola</a>
            </div>
            <div class="card-body p-0">
                <ul class="list-group list-group-flush">
                    <?php foreach ($latestLaptops as $lap): ?>
                        <li class="list-group-item d-flex justify-content-between align-items-center py-3">
                            <div>
                                <div class="fw-semibold"><?= e($lap['nama']); ?></div>
                                <small class="text-muted"><?= e($lap['brand']); ?> &middot; <?= e(rupiah($lap['harga'])); ?></small>
                            </div>
                            <a href="/admin/laptops.php?action=edit&id=<?= (int) $lap['id']; ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-pencil"></i></a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/_footer.php'; ?>

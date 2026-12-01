<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /recommend.php');
    exit;
}
verifyCsrf();

$criteria = criterionRows();
$allLaptops = laptopRows();

$laptopIds = array_map('intval', (array) ($_POST['laptop_ids'] ?? []));
if (count($laptopIds) < 2) {
    setFlash('warning', 'Pilih minimal 2 laptop untuk dilakukan perhitungan TOPSIS.');
    header('Location: /recommend.php');
    exit;
}

$selectedLaptops = array_values(array_filter($allLaptops, static fn($l) => in_array((int) $l['id'], $laptopIds, true)));
if (count($selectedLaptops) < 2) {
    setFlash('danger', 'Alternatif laptop valid tidak mencukupi.');
    header('Location: /recommend.php');
    exit;
}

$rawWeights = (array) ($_POST['weights'] ?? []);
$userName = trim((string) ($_POST['nama_pengguna'] ?? 'Pengunjung'));
$userNeed = trim((string) ($_POST['keperluan'] ?? 'Umum'));

try {
    $result = calculateTopsis($selectedLaptops, $criteria, $rawWeights);
    $savedId = saveRecommendation($result, $criteria, $userName, $userNeed);
} catch (Throwable $e) {
    setFlash('danger', 'Gagal memproses TOPSIS: ' . $e->getMessage());
    header('Location: /recommend.php');
    exit;
}

$pageTitle = 'Hasil Rekomendasi TOPSIS';
$activeNav = 'recommend';
$topPick = $result['alternatives'][0];

require __DIR__ . '/includes/header.php';
?>
<section class="bg-white border-bottom py-4">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb small mb-2">
                <li class="breadcrumb-item"><a href="/index.php">Beranda</a></li>
                <li class="breadcrumb-item"><a href="/recommend.php">Rekomendasi</a></li>
                <li class="breadcrumb-item active" aria-current="page">Hasil Perhitungan</li>
            </ol>
        </nav>
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-3">
            <div>
                <span class="badge bg-success-subtle text-success mb-2"><i class="bi bi-check2-all me-1"></i>Perhitungan Selesai &middot; ID #<?= $savedId; ?></span>
                <h1 class="fw-bold mb-1">Hasil Perhitungan & Peringkat TOPSIS</h1>
                <p class="text-muted mb-0">Rekomendasi untuk <strong><?= e($userName); ?></strong> (Kebutuhan: <?= e($userNeed); ?>) melibatkan <?= count($selectedLaptops); ?> alternatif laptop.</p>
            </div>
            <div class="d-flex gap-2">
                <a href="/recommend.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-repeat me-1"></i>Hitung Ulang</a>
                <button type="button" class="btn btn-primary" onclick="window.print()"><i class="bi bi-printer me-1"></i>Cetak Hasil</button>
            </div>
        </div>
    </div>
</section>

<section class="py-4">
    <div class="container">
        <!-- Juara 1 / Rekomendasi Terbaik -->
        <div class="card rank-1-card mb-5 border-0">
            <div class="card-body p-4 p-lg-5">
                <div class="row align-items-center g-4">
                    <div class="col-lg-4 text-center">
                        <img src="<?= e(imageUrl($topPick['laptop'])); ?>" alt="<?= e($topPick['laptop']['nama']); ?>" class="img-fluid rounded-4 shadow-sm" style="max-height: 240px; width: 100%; object-fit: cover;" onerror="this.src='https://placehold.co/600x400/e2e8f0/334155?text=Laptop';">
                    </div>
                    <div class="col-lg-8">
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <span class="badge bg-primary px-3 py-2 rounded-pill"><i class="bi bi-trophy-fill me-1 text-warning"></i> REKOMENDASI TERBAIK #1</span>
                            <span class="badge text-bg-dark"><?= e($topPick['laptop']['brand']); ?></span>
                        </div>
                        <h2 class="fw-bold mb-2"><?= e($topPick['laptop']['nama']); ?></h2>
                        <div class="d-flex align-items-baseline gap-3 mb-3">
                            <span class="display-6 fw-bold text-primary"><?= e(rupiah($topPick['laptop']['harga'])); ?></span>
                            <span class="badge bg-primary-subtle text-primary fs-6">Skor Preferensi ($C_i$): <strong><?= formatScore($topPick['preference']); ?></strong></span>
                        </div>

                        <div class="p-3 bg-white rounded-3 border mb-3">
                            <div class="fw-semibold text-primary mb-1"><i class="bi bi-award me-1"></i>Mengapa laptop ini direkomendasikan?</div>
                            <p class="small text-muted mb-0">
                                Berdasarkan pembobotan yang Anda tentukan, laptop ini memiliki kombinasi performa prosesor (skor <?= e($topPick['laptop']['processor_score']); ?>), grafis (skor <?= e($topPick['laptop']['gpu_score']); ?>), RAM <?= e($topPick['laptop']['ram']); ?> GB, dan SSD <?= e($topPick['laptop']['storage']); ?> GB paling mendekati <strong>Solusi Ideal Positif ($A^+$)</strong> dengan jarak $D^+ = <?= formatScore($topPick['d_positive']); ?>$ dan paling jauh dari <strong>Solusi Ideal Negatif ($A^-$)</strong> dengan $D^- = <?= formatScore($topPick['d_negative']); ?>$.
                            </p>
                        </div>

                        <div class="d-flex flex-wrap gap-2">
                            <span class="badge badge-spec p-2"><i class="bi bi-cpu me-1"></i><?= e($topPick['laptop']['processor']); ?></span>
                            <span class="badge badge-spec p-2"><i class="bi bi-memory me-1"></i><?= e($topPick['laptop']['ram']); ?> GB RAM</span>
                            <span class="badge badge-spec p-2"><i class="bi bi-device-ssd me-1"></i><?= e($topPick['laptop']['storage']); ?> GB SSD</span>
                            <span class="badge badge-spec p-2"><i class="bi bi-gpu-card me-1"></i><?= e($topPick['laptop']['gpu']); ?></span>
                            <a href="/detail.php?id=<?= (int) $topPick['laptop']['id']; ?>" class="btn btn-sm btn-outline-primary ms-auto"><i class="bi bi-eye me-1"></i>Lihat Detail Lengkap</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tabel Peringkat Rekomendasi Keseluruhan -->
        <div class="card border-0 shadow-sm mb-5">
            <div class="card-header bg-white py-3">
                <h4 class="fw-bold mb-0"><i class="bi bi-list-ol text-primary me-2"></i>Peringkat Lengkap Semua Alternatif</h4>
            </div>
            <div class="table-responsive">
                <table class="table table-spk table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="text-center" style="width: 80px;">Peringkat</th>
                            <th>Laptop</th>
                            <?php foreach ($criteria as $c): ?>
                                <th><?= e($c['nama']); ?> (<?= e($c['kode']); ?>)</th>
                            <?php endforeach; ?>
                            <th class="text-center">Jarak D+</th>
                            <th class="text-center">Jarak D-</th>
                            <th class="text-center" style="width: 140px;">Preferensi ($C_i$)</th>
                            <th class="text-end" style="width: 100px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($result['alternatives'] as $alt): ?>
                            <?php $isFirst = $alt['rank'] === 1; ?>
                            <tr class="<?= $isFirst ? 'table-primary fw-semibold' : ''; ?>">
                                <td class="text-center">
                                    <?php if ($isFirst): ?>
                                        <span class="badge bg-warning text-dark fs-6"><i class="bi bi-trophy-fill"></i> 1</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary"><?= $alt['rank']; ?></span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="fw-bold"><?= e($alt['laptop']['nama']); ?></div>
                                    <small class="text-muted"><?= e($alt['laptop']['kode']); ?> &middot; <?= e($alt['laptop']['brand']); ?></small>
                                </td>
                                <?php foreach ($criteria as $j => $c): ?>
                                    <td><?= formatCriterionValue((string) ($c['field'] ?? ''), $alt['raw'][$j]); ?></td>
                                <?php endforeach; ?>
                                <td class="text-center font-monospace small"><?= formatScore($alt['d_positive']); ?></td>
                                <td class="text-center font-monospace small"><?= formatScore($alt['d_negative']); ?></td>
                                <td class="text-center">
                                    <div class="fw-bold text-primary font-monospace"><?= formatScore($alt['preference']); ?></div>
                                    <div class="score-bar mt-1">
                                        <div class="score-fill" style="width: <?= round($alt['preference'] * 100, 1); ?>%;"></div>
                                    </div>
                                </td>
                                <td class="text-end">
                                    <a href="/detail.php?id=<?= (int) $alt['laptop']['id']; ?>" class="btn btn-sm btn-outline-secondary" title="Detail"><i class="bi bi-eye"></i></a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Tab Transparansi Perhitungan Matematis TOPSIS -->
        <div class="card border-0 shadow-sm mb-5">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <div>
                    <h4 class="fw-bold mb-0"><i class="bi bi-calculator text-primary me-2"></i>Transparansi Perhitungan Matematis TOPSIS</h4>
                    <small class="text-muted">Setiap langkah dihitung otomatis sesuai kaidah algoritma TOPSIS baku.</small>
                </div>
            </div>
            <div class="card-body p-4">
                <ul class="nav nav-pills mb-4" id="topsisTabs" role="tablist">
                    <li class="nav-item" role="presentation"><button class="nav-link active" data-bs-toggle="pill" data-bs-target="#step1">1. Matriks Keputusan (X)</button></li>
                    <li class="nav-item" role="presentation"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#step2">2. Normalisasi (R)</button></li>
                    <li class="nav-item" role="presentation"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#step3">3. Normalisasi Terbobot (Y)</button></li>
                    <li class="nav-item" role="presentation"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#step4">4. Solusi Ideal (A+ & A-)</button></li>
                    <li class="nav-item" role="presentation"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#step5">5. Jarak & Preferensi (Ci)</button></li>
                </ul>

                <div class="tab-content" id="topsisTabsContent">
                    <!-- Step 1: Decision Matrix -->
                    <div class="tab-pane fade show active" id="step1">
                        <div class="alert alert-light border small">
                            <strong>Rumus Matriks Keputusan:</strong> Mengumpulkan nilai mentah kriteria untuk setiap alternatif laptop.
                        </div>
                        <div class="table-responsive">
                            <table class="table table-bordered table-sm table-striped">
                                <thead class="table-dark">
                                    <tr>
                                        <th>Alternatif</th>
                                        <?php foreach ($criteria as $c): ?>
                                            <th><?= e($c['kode']); ?> (<?= e($c['nama']); ?>)<br><small class="badge <?= $c['atribut'] === 'cost' ? 'badge-cost' : 'badge-benefit'; ?>"><?= strtoupper(e($c['atribut'])); ?></small></th>
                                        <?php endforeach; ?>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($result['alternatives'] as $alt): ?>
                                        <tr>
                                            <td class="fw-semibold"><?= e($alt['laptop']['kode']); ?> - <?= e($alt['laptop']['nama']); ?></td>
                                            <?php foreach ($alt['raw'] as $j => $val): ?>
                                                <td class="text-end font-monospace"><?= formatCriterionValue((string) ($criteria[$j]['field'] ?? ''), $val); ?></td>
                                            <?php endforeach; ?>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                                <tfoot class="table-light fw-bold">
                                    <tr>
                                        <td>Pembagi (Norma Vektor $\sqrt{\sum x_{ij}^2}$)</td>
                                        <?php foreach ($result['denominators'] as $j => $den): ?>
                                            <td class="text-end font-monospace"><?= number_format($den, 4, ',', '.'); ?></td>
                                        <?php endforeach; ?>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>

                    <!-- Step 2: Normalized Matrix -->
                    <div class="tab-pane fade" id="step2">
                        <div class="alert alert-light border small">
                            <strong>Rumus Normalisasi:</strong> $r_{ij} = \frac{x_{ij}}{\sqrt{\sum_{i=1}^{m} x_{ij}^2}}$
                        </div>
                        <div class="table-responsive">
                            <table class="table table-bordered table-sm table-striped">
                                <thead class="table-dark">
                                    <tr>
                                        <th>Alternatif</th>
                                        <?php foreach ($criteria as $c): ?>
                                            <th><?= e($c['kode']); ?> (<?= e($c['nama']); ?>)</th>
                                        <?php endforeach; ?>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($result['alternatives'] as $alt): ?>
                                        <tr>
                                            <td class="fw-semibold"><?= e($alt['laptop']['kode']); ?> - <?= e($alt['laptop']['nama']); ?></td>
                                            <?php foreach ($alt['normalized'] as $val): ?>
                                                <td class="text-end font-monospace"><?= number_format($val, 5, ',', '.'); ?></td>
                                            <?php endforeach; ?>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Step 3: Weighted Normalized Matrix -->
                    <div class="tab-pane fade" id="step3">
                        <div class="alert alert-light border small">
                            <strong>Rumus Terbobot:</strong> $y_{ij} = w_j \times r_{ij}$ dengan bobot ternormalisasi:
                            <div class="mt-2 d-flex flex-wrap gap-2">
                                <?php foreach ($criteria as $idx => $c): ?>
                                    <span class="badge text-bg-secondary">$w_{<?= $idx + 1; ?>} = <?= number_format($result['weights'][$idx], 4, ',', '.'); ?>$</span>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-bordered table-sm table-striped">
                                <thead class="table-dark">
                                    <tr>
                                        <th>Alternatif</th>
                                        <?php foreach ($criteria as $c): ?>
                                            <th><?= e($c['kode']); ?></th>
                                        <?php endforeach; ?>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($result['alternatives'] as $alt): ?>
                                        <tr>
                                            <td class="fw-semibold"><?= e($alt['laptop']['kode']); ?> - <?= e($alt['laptop']['nama']); ?></td>
                                            <?php foreach ($alt['weighted'] as $val): ?>
                                                <td class="text-end font-monospace"><?= number_format($val, 5, ',', '.'); ?></td>
                                            <?php endforeach; ?>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Step 4: Ideal Solutions -->
                    <div class="tab-pane fade" id="step4">
                        <div class="alert alert-light border small">
                            <strong>Kaidah Penentuan Solusi Ideal:</strong>
                            <ul class="mb-0">
                                <li>Untuk kriteria <strong>Benefit</strong>: $y_j^+ = \max(y_{ij})$, $y_j^- = \min(y_{ij})$</li>
                                <li>Untuk kriteria <strong>Cost</strong>: $y_j^+ = \min(y_{ij})$, $y_j^- = \max(y_{ij})$</li>
                            </ul>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-bordered table-sm">
                                <thead class="table-dark">
                                    <tr>
                                        <th>Solusi Ideal</th>
                                        <?php foreach ($criteria as $c): ?>
                                            <th><?= e($c['kode']); ?> (<?= strtoupper(e($c['atribut'])); ?>)</th>
                                        <?php endforeach; ?>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr class="table-success">
                                        <th class="fw-bold">A+ (Ideal Positif)</th>
                                        <?php foreach ($result['ideal_positive'] as $val): ?>
                                            <td class="text-end font-monospace fw-bold"><?= number_format($val, 5, ',', '.'); ?></td>
                                        <?php endforeach; ?>
                                    </tr>
                                    <tr class="table-danger">
                                        <th class="fw-bold">A- (Ideal Negatif)</th>
                                        <?php foreach ($result['ideal_negative'] as $val): ?>
                                            <td class="text-end font-monospace fw-bold"><?= number_format($val, 5, ',', '.'); ?></td>
                                        <?php endforeach; ?>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Step 5: Distance & Preference Score -->
                    <div class="tab-pane fade" id="step5">
                        <div class="alert alert-light border small">
                            <strong>Rumus Jarak & Preferensi:</strong><br>
                            $D_i^+ = \sqrt{\sum_{j=1}^{n} (y_{ij} - y_j^+)^2}$, &nbsp; $D_i^- = \sqrt{\sum_{j=1}^{n} (y_{ij} - y_j^-)^2}$, &nbsp;
                            $C_i = \frac{D_i^-}{D_i^+ + D_i^-}$ (Rentang: 0 sampai 1).
                        </div>
                        <div class="table-responsive">
                            <table class="table table-bordered table-sm table-striped">
                                <thead class="table-dark">
                                    <tr>
                                        <th>Alternatif</th>
                                        <th class="text-center">Jarak ke A+ ($D_i^+$)</th>
                                        <th class="text-center">Jarak ke A- ($D_i^-$)</th>
                                        <th class="text-center">Total Jarak ($D_i^+ + D_i^-$)</th>
                                        <th class="text-center">Nilai Preferensi ($C_i$)</th>
                                        <th class="text-center">Peringkat</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($result['alternatives'] as $alt): ?>
                                        <tr class="<?= $alt['rank'] === 1 ? 'table-warning fw-semibold' : ''; ?>">
                                            <td><?= e($alt['laptop']['kode']); ?> - <?= e($alt['laptop']['nama']); ?></td>
                                            <td class="text-center font-monospace"><?= number_format($alt['d_positive'], 5, ',', '.'); ?></td>
                                            <td class="text-center font-monospace"><?= number_format($alt['d_negative'], 5, ',', '.'); ?></td>
                                            <td class="text-center font-monospace"><?= number_format($alt['d_positive'] + $alt['d_negative'], 5, ',', '.'); ?></td>
                                            <td class="text-center font-monospace fw-bold text-primary"><?= number_format($alt['preference'], 5, ',', '.'); ?></td>
                                            <td class="text-center"><span class="badge <?= $alt['rank'] === 1 ? 'bg-primary' : 'bg-secondary'; ?>">#<?= $alt['rank']; ?></span></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>

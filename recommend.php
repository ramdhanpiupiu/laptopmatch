<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Rekomendasi Laptop';
$activeNav = 'recommend';

$criteria = criterionRows();
$laptops = laptopRows();

$selectedLaptopId = (int) ($_GET['laptop'] ?? 0);
$preset = (string) ($_GET['preset'] ?? '');

$presets = [
    'mahasiswa' => ['label' => 'Mahasiswa / Office', 'weights' => ['harga' => 35, 'ram' => 20, 'storage' => 15, 'processor_score' => 20, 'gpu_score' => 10]],
    'gaming' => ['label' => 'Gaming Berat', 'weights' => ['harga' => 15, 'ram' => 20, 'storage' => 15, 'processor_score' => 25, 'gpu_score' => 25]],
    'editing' => ['label' => 'Desain / Video Editing', 'weights' => ['harga' => 15, 'ram' => 25, 'storage' => 20, 'processor_score' => 20, 'gpu_score' => 20]],
    'budget' => ['label' => 'Prioritas Murah (Budget)', 'weights' => ['harga' => 50, 'ram' => 15, 'storage' => 10, 'processor_score' => 15, 'gpu_score' => 10]],
];

$defaultWeights = [];
if ($preset !== '' && isset($presets[$preset])) {
    foreach ($criteria as $i => $c) {
        $defaultWeights[$i] = (float) ($presets[$preset]['weights'][$c['field'] ?? ''] ?? 10);
    }
} else {
    foreach ($criteria as $i => $c) {
        $defaultWeights[$i] = (float) $c['bobot_default'];
    }
}

require __DIR__ . '/includes/header.php';
?>
<section class="bg-white border-bottom py-4">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb small mb-2">
                <li class="breadcrumb-item"><a href="/index.php">Beranda</a></li>
                <li class="breadcrumb-item active" aria-current="page">Rekomendasi TOPSIS</li>
            </ol>
        </nav>
        <h1 class="fw-bold mb-1">Rekomendasi Laptop</h1>
        <p class="text-muted mb-0">Atur prioritas bobot setiap kriteria atau pilih salah satu profil siap pakai.</p>
    </div>
</section>

<section class="py-4">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h5 class="fw-bold mb-0"><i class="bi bi-speedometer2 text-primary me-2"></i>Preset Kebutuhan</h5>
                            <span class="small text-muted">Isi otomatis bobot</span>
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            <?php foreach ($presets as $key => $p): ?>
                                <a href="/recommend.php?preset=<?= e($key); ?><?= $selectedLaptopId ? '&laptop=' . $selectedLaptopId : ''; ?>" class="btn btn-outline-primary btn-sm <?= $preset === $key ? 'active' : ''; ?>">
                                    <i class="bi bi-bookmark-check me-1"></i><?= e($p['label']); ?>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <form method="POST" action="/result.php" id="topsisForm">
                    <?= csrfField(); ?>
                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-header bg-white py-3">
                            <h5 class="fw-bold mb-0"><i class="bi bi-person me-2 text-primary"></i>Informasi Pencarian</h5>
                        </div>
                        <div class="card-body p-4">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Nama Anda / Pemohon</label>
                                    <input type="text" name="nama_pengguna" class="form-control" placeholder="Contoh: Budi Santoso" value="Pengunjung">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Tujuan / Keperluan Utama</label>
                                    <select name="keperluan" class="form-select">
                                        <option value="Tugas Kuliah & Harian">Tugas Kuliah & Harian</option>
                                        <option value="Kerja Kantoran / Administrasi">Kerja Kantoran / Administrasi</option>
                                        <option value="Gaming & Streaming" <?= $preset === 'gaming' ? 'selected' : ''; ?>>Gaming & Streaming</option>
                                        <option value="Desain Grafis & Render Video" <?= $preset === 'editing' ? 'selected' : ''; ?>>Desain Grafis & Render Video</option>
                                        <option value="Pemrograman & Data Science">Pemrograman & Data Science</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                            <h5 class="fw-bold mb-0"><i class="bi bi-sliders me-2 text-primary"></i>Bobot Kepentingan Kriteria</h5>
                            <span class="small text-muted">Total dinormalisasi otomatis ke 100%</span>
                        </div>
                        <div class="card-body p-4">
                            <p class="text-muted small mb-4">Geser slider atau masukkan angka langsung (1 - 100). Semakin tinggi angka, semakin dominan kriteria tersebut dalam menentukan ranking.</p>

                            <?php foreach ($criteria as $i => $criterion): ?>
                                <?php
                                $val = $defaultWeights[$i] ?? 20;
                                $isCost = $criterion['atribut'] === 'cost';
                                ?>
                                <div class="mb-4 pb-3 border-bottom">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <div>
                                            <span class="fw-bold"><?= e($criterion['kode']); ?> &middot; <?= e($criterion['nama']); ?></span>
                                            <span class="badge <?= $isCost ? 'badge-cost' : 'badge-benefit'; ?> ms-2"><?= strtoupper(e($criterion['atribut'])); ?></span>
                                        </div>
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="small text-muted">Nilai:</span>
                                            <input type="number" min="1" max="100" class="form-control form-control-sm text-end weight-input" id="num_w_<?= $i; ?>" name="weights[<?= $i; ?>]" value="<?= (int) $val; ?>" style="width: 75px;">
                                        </div>
                                    </div>
                                    <input type="range" class="form-range weight-slider" min="1" max="100" id="slider_w_<?= $i; ?>" value="<?= (int) $val; ?>" data-target="num_w_<?= $i; ?>">
                                    <div class="small text-muted"><?= e($criterion['keterangan'] ?? ''); ?></div>
                                </div>
                            <?php endforeach; ?>

                            <div class="p-3 bg-light rounded-3 d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="fw-semibold">Total Nilai Bobot: <span id="totalWeightDisplay">100</span></div>
                                    <div class="small text-muted">Sistem akan menghitung bobot relatif $w_j = W_j / \sum W$</div>
                                </div>
                                <button type="button" class="btn btn-outline-secondary btn-sm" id="btnResetWeights"><i class="bi bi-arrow-counterclockwise me-1"></i>Reset Rata</button>
                            </div>
                        </div>
                    </div>

                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                            <h5 class="fw-bold mb-0"><i class="bi bi-check2-square me-2 text-primary"></i>Pilih Alternatif Laptop</h5>
                            <div>
                                <button type="button" class="btn btn-sm btn-link p-0 me-3 text-decoration-none" id="btnSelectAll">Pilih Semua</button>
                                <button type="button" class="btn btn-sm btn-link p-0 text-decoration-none text-muted" id="btnDeselectAll">Kosongkan</button>
                            </div>
                        </div>
                        <div class="card-body p-4">
                            <p class="text-muted small mb-3">Pilih minimal 2 laptop untuk diperingkatkan menggunakan algoritma TOPSIS.</p>
                            <div class="row g-2">
                                <?php foreach ($laptops as $laptop): ?>
                                    <div class="col-md-6">
                                        <div class="form-check p-2 border rounded-3 h-100 d-flex align-items-center">
                                            <input class="form-check-input ms-1 me-2 laptop-checkbox" type="checkbox" name="laptop_ids[]" value="<?= (int) $laptop['id']; ?>" id="chk_<?= (int) $laptop['id']; ?>" <?= ($selectedLaptopId === 0 || $selectedLaptopId === (int) $laptop['id']) ? 'checked' : ''; ?>>
                                            <label class="form-check-label flex-grow-1 small cursor-pointer" for="chk_<?= (int) $laptop['id']; ?>">
                                                <div class="fw-semibold"><?= e($laptop['kode']); ?> - <?= e($laptop['nama']); ?></div>
                                                <div class="text-muted"><?= e(rupiah($laptop['harga'])); ?> &middot; RAM <?= e($laptop['ram']); ?>GB &middot; SSD <?= e($laptop['storage']); ?>GB</div>
                                            </label>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>

                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-primary btn-lg shadow-sm">
                            <i class="bi bi-calculator-fill me-2"></i>Proses Perhitungan TOPSIS Sekarang
                        </button>
                    </div>
                </form>
            </div>

            <div class="col-lg-4">
                <div class="card border-0 shadow-sm sticky-top" style="top: 80px;">
                    <div class="card-body p-4">
                        <h5 class="fw-bold mb-3"><i class="bi bi-info-circle text-primary me-2"></i>Panduan Kriteria</h5>
                        <ul class="list-unstyled small mb-4">
                            <?php foreach ($criteria as $c): ?>
                                <?php $isCost = $c['atribut'] === 'cost'; ?>
                                <li class="mb-3">
                                    <strong class="d-block <?= $isCost ? 'text-danger' : 'text-success'; ?>">
                                        <i class="bi <?= $isCost ? 'bi-arrow-down-circle' : 'bi-arrow-up-circle'; ?> me-1"></i>
                                        <?= e($c['nama']); ?> (<?= $isCost ? 'Cost' : 'Benefit'; ?>)
                                    </strong>
                                    <?= e($c['keterangan'] ?? 'Kriteria penilaian alternatif laptop.'); ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                        <div class="alert alert-info small mb-0">
                            <i class="bi bi-shield-check me-1"></i>
                            Algoritma menggunakan rumus matematis Euclidean distance terhadap solusi ideal positif ($A^+$) dan negatif ($A^-$).
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>

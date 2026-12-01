<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Beranda';
$activeNav = 'home';
$featured = db()->query('SELECT * FROM laptops WHERE unggulan = 1 ORDER BY harga ASC LIMIT 3')->fetchAll();
$totalLaptops = (int) db()->query('SELECT COUNT(*) FROM laptops')->fetchColumn();
$totalCriteria = (int) db()->query('SELECT COUNT(*) FROM criteria')->fetchColumn();
$adminCount = (int) db()->query('SELECT COUNT(*) FROM admins')->fetchColumn();
require __DIR__ . '/includes/header.php';
?>
<section class="hero-section">
    <div class="container">
        <div class="row align-items-center g-5">
            <div class="col-lg-7">
                <h1 class="display-4 fw-bold lh-sm mb-4">Temukan Laptop yang <span class="text-info">Paling Tepat</span> untuk Anda.</h1>
                <p class="lead text-white-50 mb-4" style="max-width: 640px;">Bandingkan spesifikasi dan prioritas Anda. Sistem kami menghitung rekomendasi secara objektif menggunakan metode TOPSIS yang transparan.</p>
                <div class="d-flex flex-wrap gap-3">
                    <a href="/recommend.php" class="btn btn-primary btn-lg px-4 shadow"><i class="bi bi-lightning-charge-fill me-2"></i>Mulai Rekomendasi</a>
                    <a href="/laptops.php" class="btn btn-outline-light btn-lg px-4"><i class="bi bi-collection me-2"></i>Lihat Katalog</a>
                </div>
                <div class="d-flex gap-4 gap-md-5 mt-5 flex-wrap">
                    <div><div class="h3 fw-bold mb-0"><?= $totalLaptops; ?>+</div><div class="text-white-50 small">Alternatif Laptop</div></div>
                    <div><div class="h3 fw-bold mb-0"><?= $totalCriteria; ?></div><div class="text-white-50 small">Kriteria Terukur</div></div>
                    <div><div class="h3 fw-bold mb-0">100%</div><div class="text-white-50 small">Perhitungan Transparan</div></div>
                </div>
            </div>
            <div class="col-lg-5 d-none d-lg-block">
                <div class="position-relative p-4">
                    <div class="position-absolute top-0 start-0 bg-primary rounded-circle opacity-25" style="width: 280px; height: 280px; filter: blur(50px);"></div>
                    <div class="position-relative bg-white bg-opacity-10 border border-white border-opacity-25 rounded-4 p-4 shadow-lg backdrop-blur">
                        <div class="d-flex align-items-center gap-3 mb-4">
                            <div class="bg-primary rounded-3 p-3"><i class="bi bi-bar-chart-line-fill fs-3"></i></div>
                            <div><div class="fw-bold fs-5">Analisis TOPSIS</div><div class="text-white-50 small">Similarity to Ideal Solution</div></div>
                        </div>
                        <?php foreach ([['C1','Harga','Cost',82],['C2','RAM','Benefit',68],['C3','Storage','Benefit',74],['C4','Prosesor','Benefit',91],['C5','GPU','Benefit',77]] as [$code,$label,$type,$width]): ?>
                            <div class="d-flex align-items-center gap-3 mb-3">
                                <span class="badge bg-primary bg-opacity-75"><?= $code; ?></span>
                                <div class="flex-grow-1"><div class="d-flex justify-content-between small mb-1"><span><?= $label; ?></span><span class="text-info"><?= $type; ?></span></div><div class="progress" style="height:6px;background:rgba(255,255,255,.15)"><div class="progress-bar bg-info" style="width:<?= $width; ?>%"></div></div></div>
                            </div>
                        <?php endforeach; ?>
                        <div class="border-top border-white border-opacity-25 mt-4 pt-3 d-flex justify-content-between align-items-center">
                            <span class="small text-white-50"><i class="bi bi-check-circle-fill text-success me-1"></i> Ranking objektif & terukur</span>
                            <span class="badge bg-success bg-opacity-75">Aktif</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="py-5 bg-white">
    <div class="container py-3">
        <div class="text-center mb-5">
            <span class="text-primary fw-semibold small text-uppercase letter-spacing-1">Cara Kerja</span>
            <h2 class="fw-bold mt-2">Rekomendasi dalam 3 langkah</h2>
            <p class="text-muted">Mudah, transparan, dan sesuai dengan preferensi Anda.</p>
        </div>
        <div class="row g-4">
            <?php $steps = [['1','Atur Preferensi','Tentukan seberapa penting harga, RAM, storage, prosesor, dan GPU untuk Anda.','sliders'],['2','Hitung TOPSIS','Sistem menghitung matriks keputusan, normalisasi, solusi ideal, dan nilai preferensi.','calculator'],['3','Pilih Laptop','Lihat ranking lengkap serta detail perhitungan untuk keputusan yang meyakinkan.','trophy']]; ?>
            <?php foreach ($steps as [$n,$title,$desc,$icon]): ?>
                <div class="col-md-4"><div class="h-100 border rounded-4 p-4"><div class="d-flex align-items-center gap-3 mb-3"><span class="rounded-circle bg-primary text-white fw-bold d-flex align-items-center justify-content-center" style="width:38px;height:38px"><?= $n; ?></span><i class="bi bi-<?= $icon; ?> fs-3 text-primary"></i></div><h5 class="fw-bold"><?= $title; ?></h5><p class="text-muted mb-0"><?= $desc; ?></p></div></div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="py-5">
    <div class="container py-3">
        <div class="d-flex justify-content-between align-items-end mb-4 flex-wrap gap-3">
            <div><span class="text-primary fw-semibold small text-uppercase">Pilihan Terpopuler</span><h2 class="fw-bold mt-2 mb-0">Laptop unggulan</h2></div>
            <a href="/laptops.php" class="btn btn-outline-primary">Lihat semua laptop <i class="bi bi-arrow-right ms-1"></i></a>
        </div>
        <div class="row g-4">
            <?php foreach ($featured as $laptop): ?>
                <div class="col-md-6 col-lg-4"><?php require __DIR__ . '/includes/laptop-card.php'; ?></div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="py-5 bg-white border-top">
    <div class="container py-3">
        <div class="row align-items-center g-4">
            <div class="col-lg-7">
                <span class="badge bg-primary-subtle text-primary mb-3">Tentang Metode</span>
                <h2 class="fw-bold">Apa itu metode TOPSIS?</h2>
                <p class="text-muted">TOPSIS (Technique for Order Preference by Similarity to Ideal Solution) adalah metode pengambilan keputusan multikriteria. Alternatif terbaik adalah yang memiliki jarak terdekat dari solusi ideal positif dan terjauh dari solusi ideal negatif.</p>
                <p class="text-muted mb-0">Sistem ini memakai normalisasi vektor, normalisasi bobot, dan membedakan kriteria <span class="badge badge-cost">Cost (harga)</span> dari <span class="badge badge-benefit">Benefit (spesifikasi)</span>.</p>
            </div>
            <div class="col-lg-5">
                <div class="bg-light border rounded-4 p-4">
                    <h6 class="fw-bold mb-3"><i class="bi bi-diagram-3 text-primary me-2"></i><?= $totalCriteria; ?> kriteria penilaian</h6>
                    <?php foreach (criterionRows() as $criterion): ?>
                        <div class="d-flex justify-content-between align-items-center py-2 border-bottom"><span><?= e($criterion['nama']); ?></span><span class="badge <?= $criterion['atribut'] === 'cost' ? 'badge-cost' : 'badge-benefit'; ?>"><?= strtoupper(e($criterion['atribut'])); ?></span></div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>

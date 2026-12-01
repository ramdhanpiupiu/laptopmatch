<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$adminPage = 'results';
$adminTitle = 'Riwayat Hasil Perhitungan TOPSIS';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = (string) ($_POST['action'] ?? '');
    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = db()->prepare('DELETE FROM recommendations WHERE id = ?');
        $stmt->execute([$id]);
        setFlash('success', 'Riwayat rekomendasi berhasil dihapus.');
        header('Location: /admin/results.php');
        exit;
    }
}

$selectedId = (int) ($_GET['id'] ?? 0);
$detailRec = null;
$details = [];

if ($selectedId > 0) {
    $stmt = db()->prepare('SELECT r.*, l.nama AS laptop_nama, l.brand, l.gambar_url FROM recommendations r LEFT JOIN laptops l ON r.top_laptop_id = l.id WHERE r.id = ?');
    $stmt->execute([$selectedId]);
    $detailRec = $stmt->fetch();

    if ($detailRec) {
        $detailStmt = db()->prepare('SELECT rd.*, l.kode, l.nama, l.brand, l.harga, l.ram, l.storage, l.processor, l.gpu, l.processor_score, l.gpu_score FROM recommendation_details rd JOIN laptops l ON rd.laptop_id = l.id WHERE rd.recommendation_id = ? ORDER BY rd.ranking ASC');
        $detailStmt->execute([$selectedId]);
        $details = $detailStmt->fetchAll();
    }
}

$history = db()->query('SELECT r.*, l.nama AS top_laptop, l.brand AS top_brand FROM recommendations r LEFT JOIN laptops l ON r.top_laptop_id = l.id ORDER BY r.id DESC')->fetchAll();
require_once __DIR__ . '/_header.php';
?>

<?php if ($detailRec): ?>
    <div class="mb-4">
        <a href="/admin/results.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Kembali ke Daftar Riwayat</a>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-4">
            <div class="row align-items-center g-3">
                <div class="col-md-8">
                    <span class="badge bg-primary-subtle text-primary mb-2">ID Perhitungan #<?= (int) $detailRec['id']; ?></span>
                    <h3 class="fw-bold mb-1">Rekomendasi untuk <?= e($detailRec['nama_pengguna']); ?></h3>
                    <p class="text-muted mb-0">Keperluan: <strong><?= e($detailRec['keperluan']); ?></strong> &middot; Waktu: <?= date('d M Y H:i:s', strtotime($detailRec['created_at'])); ?> &middot; Total Alternatif: <?= (int) $detailRec['total_alternatif']; ?></p>
                </div>
                <div class="col-md-4 text-md-end">
                    <div class="small text-muted mb-1">Laptop Terpilih #1:</div>
                    <div class="fw-bold fs-5 text-primary"><?= e($detailRec['top_laptop_nama'] ?? '-'); ?></div>
                    <div class="small text-muted font-monospace">Skor Preferensi: <?= number_format((float) $detailRec['top_score'], 4, ',', '.'); ?></div>
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white py-3">
            <h5 class="fw-bold mb-0"><i class="bi bi-sliders text-primary me-2"></i>Bobot yang Digunakan</h5>
        </div>
        <div class="card-body p-3">
            <?php
            $decodedWeights = [];
            if (!empty($detailRec['bobot_json'])) {
                $decodedWeights = json_decode((string) $detailRec['bobot_json'], true) ?: [];
            }
            if (!$decodedWeights) {
                $decodedWeights = [
                    'C1' => (float) $detailRec['bobot_c1_harga'],
                    'C2' => (float) $detailRec['bobot_c2_ram'],
                    'C3' => (float) $detailRec['bobot_c3_storage'],
                    'C4' => (float) $detailRec['bobot_c4_processor'],
                    'C5' => (float) $detailRec['bobot_c5_gpu'],
                ];
            }
            ?>
            <div class="row g-2 text-center">
                <?php foreach ($decodedWeights as $code => $w): ?>
                    <div class="col">
                        <div class="p-2 border rounded">
                            <small class="text-muted d-block"><?= e($code); ?></small>
                            <strong class="font-monospace"><?= number_format((float) $w, 4, ',', '.'); ?></strong>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white py-3">
            <h5 class="fw-bold mb-0"><i class="bi bi-trophy text-primary me-2"></i>Peringkat Lengkap Alternatif</h5>
        </div>
        <div class="table-responsive">
            <table class="table table-spk table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th class="text-center" style="width: 80px;">Peringkat</th>
                        <th>Laptop</th>
                        <th>Harga</th>
                        <th>RAM</th>
                        <th>Storage</th>
                        <th class="text-center">CPU</th>
                        <th class="text-center">GPU</th>
                        <th class="text-center">Jarak D+</th>
                        <th class="text-center">Jarak D-</th>
                        <th class="text-center" style="width: 150px;">Preferensi (Ci)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($details as $d): ?>
                        <tr class="<?= (int) $d['ranking'] === 1 ? 'table-warning fw-semibold' : ''; ?>">
                            <td class="text-center">
                                <?php if ((int) $d['ranking'] === 1): ?>
                                    <span class="badge bg-warning text-dark"><i class="bi bi-trophy-fill"></i> 1</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary"><?= $d['ranking']; ?></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="fw-semibold"><?= e($d['nama']); ?></div>
                                <small class="text-muted"><?= e($d['kode']); ?> &middot; <?= e($d['brand']); ?></small>
                            </td>
                            <td><?= e(rupiah($d['harga'])); ?></td>
                            <td><?= e($d['ram']); ?> GB</td>
                            <td><?= e($d['storage']); ?> GB</td>
                            <td class="text-center"><span class="badge text-bg-light"><?= e($d['processor_score']); ?></span></td>
                            <td class="text-center"><span class="badge text-bg-light"><?= e($d['gpu_score']); ?></span></td>
                            <td class="text-center font-monospace small"><?= number_format((float) $d['jarak_positif'], 4, ',', '.'); ?></td>
                            <td class="text-center font-monospace small"><?= number_format((float) $d['jarak_negatif'], 4, ',', '.'); ?></td>
                            <td class="text-center">
                                <div class="fw-bold text-primary font-monospace"><?= number_format((float) $d['nilai_preferensi'], 4, ',', '.'); ?></div>
                                <div class="score-bar mt-1">
                                    <div class="score-fill" style="width: <?= round((float) $d['nilai_preferensi'] * 100, 1); ?>%;"></div>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php else: ?>
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <div>
                <h5 class="fw-bold mb-0"><i class="bi bi-clock-history text-primary me-2"></i>Daftar Riwayat Perhitungan</h5>
                <small class="text-muted">Total <?= count($history); ?> sesi rekomendasi yang pernah dijalankan pengguna.</small>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-dark">
                    <tr>
                        <th style="width: 70px;">ID</th>
                        <th>Waktu</th>
                        <th>Pengguna</th>
                        <th>Keperluan</th>
                        <th>Alternatif</th>
                        <th>Rekomendasi Teratas</th>
                        <th class="text-end">Skor Preferensi</th>
                        <th class="text-end" style="width: 140px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$history): ?>
                        <tr><td colspan="8" class="text-center py-4 text-muted">Belum ada riwayat perhitungan rekomendasi. Silakan jalankan simulasi di halaman depan.</td></tr>
                    <?php else: ?>
                        <?php foreach ($history as $h): ?>
                            <tr>
                                <td class="fw-bold text-muted">#<?= (int) $h['id']; ?></td>
                                <td class="small text-muted"><?= date('d/m/Y H:i', strtotime($h['created_at'])); ?></td>
                                <td class="fw-semibold"><?= e($h['nama_pengguna']); ?></td>
                                <td><span class="badge text-bg-light"><?= e($h['keperluan']); ?></span></td>
                                <td><?= (int) $h['total_alternatif']; ?> unit</td>
                                <td>
                                    <div class="fw-semibold text-primary"><?= e($h['top_laptop_nama'] ?? '-'); ?></div>
                                    <small class="text-muted"><?= e($h['top_brand'] ?? ''); ?></small>
                                </td>
                                <td class="text-end font-monospace fw-bold"><?= number_format((float) $h['top_score'], 4, ',', '.'); ?></td>
                                <td class="text-end">
                                    <div class="d-inline-flex gap-1">
                                        <a href="/admin/results.php?id=<?= (int) $h['id']; ?>" class="btn btn-sm btn-outline-primary" title="Lihat Detail"><i class="bi bi-eye"></i></a>
                                        <form method="post" action="/admin/results.php" onsubmit="return confirm('Hapus riwayat rekomendasi #<?= (int) $h['id']; ?>?');">
                                            <?= csrfField(); ?>
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?= (int) $h['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus"><i class="bi bi-trash"></i></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/_footer.php'; ?>

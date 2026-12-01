<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$adminPage = 'criteria';

$allowedFields = [
    'harga' => 'Harga (Rp)',
    'ram' => 'RAM (GB)',
    'storage' => 'Storage (GB)',
    'processor_score' => 'Skor CPU (1-100)',
    'gpu_score' => 'Skor GPU (1-100)',
    'layar' => 'Ukuran Layar (Inci)',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'save_weights') {
        $weights = (array) ($_POST['bobot'] ?? []);
        $stmt = db()->prepare('UPDATE criteria SET bobot_default = ? WHERE id = ?');
        foreach ($weights as $id => $value) {
            $val = max(0.0, (float) $value);
            $stmt->execute([$val, (int) $id]);
        }
        setFlash('success', 'Bobot default kriteria berhasil diperbarui. Total bobot akan dinormalisasi otomatis saat perhitungan.');
        header('Location: /admin/criteria.php');
        exit;
    }

    if ($action === 'save_criterion') {
        $id = (int) ($_POST['id'] ?? 0);
        $kode = strtoupper(trim((string) ($_POST['kode'] ?? '')));
        $nama = trim((string) ($_POST['nama'] ?? ''));
        $field = trim((string) ($_POST['field'] ?? ''));
        $atribut = (string) ($_POST['atribut'] ?? 'benefit');
        $bobot = max(0.0, (float) ($_POST['bobot_default'] ?? 0));
        $urutan = (int) ($_POST['urutan'] ?? 0);
        $keterangan = trim((string) ($_POST['keterangan'] ?? ''));

        if ($kode === '' || $nama === '' || !in_array($atribut, ['cost', 'benefit'], true) || !array_key_exists($field, $allowedFields)) {
            setFlash('danger', 'Kode, nama, kolom data, dan atribut kriteria wajib diisi dengan benar.');
            header('Location: /admin/criteria.php');
            exit;
        }

        try {
            if ($id > 0) {
                $stmt = db()->prepare('UPDATE criteria SET kode=?, field=?, nama=?, atribut=?, bobot_default=?, urutan=?, keterangan=? WHERE id=?');
                $stmt->execute([$kode, $field, $nama, $atribut, $bobot, $urutan, $keterangan, $id]);
                setFlash('success', 'Kriteria ' . $kode . ' berhasil diperbarui.');
            } else {
                $stmt = db()->prepare('INSERT INTO criteria (kode, field, nama, atribut, bobot_default, urutan, keterangan) VALUES (?,?,?,?,?,?,?)');
                $stmt->execute([$kode, $field, $nama, $atribut, $bobot, $urutan, $keterangan]);
                setFlash('success', 'Kriteria baru ' . $kode . ' berhasil ditambahkan.');
            }
        } catch (PDOException $e) {
            setFlash('danger', 'Gagal menyimpan kriteria: ' . $e->getMessage());
        }
        header('Location: /admin/criteria.php');
        exit;
    }

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $count = (int) db()->query('SELECT COUNT(*) FROM criteria')->fetchColumn();
        if ($count <= 2) {
            setFlash('danger', 'Minimal harus ada dua kriteria aktif untuk menjalankan TOPSIS.');
        } else {
            $stmt = db()->prepare('DELETE FROM criteria WHERE id = ?');
            $stmt->execute([$id]);
            setFlash('success', 'Kriteria berhasil dihapus.');
        }
        header('Location: /admin/criteria.php');
        exit;
    }
}

$editing = null;
if (isset($_GET['edit'])) {
    $stmt = db()->prepare('SELECT * FROM criteria WHERE id = ?');
    $stmt->execute([(int) $_GET['edit']]);
    $editing = $stmt->fetch() ?: null;
}

$criteria = criterionRows();
$totalWeight = array_sum(array_map(static fn($c) => (float) $c['bobot_default'], $criteria));
$adminTitle = 'Kriteria & Bobot';
require_once __DIR__ . '/_header.php';
?>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <div>
                    <h5 class="fw-bold mb-0"><i class="bi bi-list-check text-primary me-2"></i>Daftar Kriteria TOPSIS</h5>
                    <small class="text-muted">Atur atribut, pemetaan kolom data, dan bobot tiap kriteria.</small>
                </div>
                <a href="#formKriteria" class="btn btn-sm btn-outline-primary"><i class="bi bi-plus-circle me-1"></i>Tambah</a>
            </div>
            <!-- Form untuk menyimpan seluruh bobot -->
            <form method="post" action="/admin/criteria.php" id="formWeights">
                <?= csrfField(); ?>
                <input type="hidden" name="action" value="save_weights">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-dark">
                            <tr>
                                <th>Kode</th>
                                <th>Kriteria &amp; Kolom Data</th>
                                <th>Atribut</th>
                                <th style="width: 130px;">Bobot Default</th>
                                <th>Bobot Relatif</th>
                                <th class="text-end" style="width: 100px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($criteria as $c): ?>
                                <tr>
                                    <td class="fw-bold text-primary"><?= e($c['kode']); ?></td>
                                    <td>
                                        <div class="fw-semibold"><?= e($c['nama']); ?></div>
                                        <small class="text-muted">
                                            Kolom: <code><?= e($c['field'] ?? '-'); ?></code>
                                            <?= !empty($c['keterangan']) ? ' &middot; ' . e($c['keterangan']) : ''; ?>
                                        </small>
                                    </td>
                                    <td><span class="badge <?= $c['atribut'] === 'cost' ? 'badge-cost' : 'badge-benefit'; ?>"><?= strtoupper(e($c['atribut'])); ?></span></td>
                                    <td>
                                        <input type="number" step="0.01" min="0" name="bobot[<?= (int) $c['id']; ?>]" class="form-control form-control-sm" value="<?= e($c['bobot_default']); ?>">
                                    </td>
                                    <td class="font-monospace small text-muted"><?= $totalWeight > 0 ? number_format((float) $c['bobot_default'] / $totalWeight, 4, ',', '.') : '0'; ?></td>
                                    <td class="text-end">
                                        <div class="d-inline-flex gap-1">
                                            <a href="/admin/criteria.php?edit=<?= (int) $c['id']; ?>#formKriteria" class="btn btn-sm btn-outline-primary" title="Edit"><i class="bi bi-pencil"></i></a>
                                            <button type="submit" form="delForm_<?= (int) $c['id']; ?>" class="btn btn-sm btn-outline-danger" title="Hapus"><i class="bi bi-trash"></i></button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot class="table-light">
                            <tr>
                                <th colspan="3" class="text-end">Total Bobot</th>
                                <th><?= number_format($totalWeight, 2, ',', '.'); ?></th>
                                <th colspan="2" class="small text-muted">Bobot relatif wⱼ = bobot / total</th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                <div class="card-body d-flex justify-content-between align-items-center">
                    <small class="text-muted"><i class="bi bi-info-circle me-1"></i>Simpan bobot default agar diterapkan saat rekomendasi baru dijalankan.</small>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Simpan Bobot</button>
                </div>
            </form>

            <!-- Form terpisah untuk aksi hapus (menghindari nested form yang tidak valid) -->
            <?php foreach ($criteria as $c): ?>
                <form method="post" action="/admin/criteria.php" id="delForm_<?= (int) $c['id']; ?>" onsubmit="return confirm('Hapus kriteria <?= e(addslashes($c['kode'])); ?> (<?= e(addslashes($c['nama'])); ?>)?');" style="display: none;">
                    <?= csrfField(); ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= (int) $c['id']; ?>">
                </form>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card border-0 shadow-sm sticky-top" id="formKriteria" style="top: 20px;">
            <div class="card-header bg-white py-3">
                <h5 class="fw-bold mb-0"><i class="bi <?= $editing ? 'bi-pencil-square' : 'bi-plus-circle'; ?> text-primary me-2"></i><?= $editing ? 'Edit Kriteria' : 'Tambah Kriteria'; ?></h5>
            </div>
            <div class="card-body p-4">
                <form method="post" action="/admin/criteria.php">
                    <?= csrfField(); ?>
                    <input type="hidden" name="action" value="save_criterion">
                    <input type="hidden" name="id" value="<?= (int) ($editing['id'] ?? 0); ?>">

                    <div class="row g-3">
                        <div class="col-4">
                            <label class="form-label small fw-semibold">Kode *</label>
                            <input type="text" name="kode" class="form-control" value="<?= e($editing['kode'] ?? ''); ?>" placeholder="C6" required>
                        </div>
                        <div class="col-8">
                            <label class="form-label small fw-semibold">Nama Kriteria *</label>
                            <input type="text" name="nama" class="form-control" value="<?= e($editing['nama'] ?? ''); ?>" placeholder="Ukuran Layar" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Kolom Data Laptop *</label>
                            <select name="field" class="form-select" required>
                                <?php foreach ($allowedFields as $k => $label): ?>
                                    <option value="<?= e($k); ?>" <?= ($editing['field'] ?? '') === $k ? 'selected' : ''; ?>><?= e($label); ?> (<?= e($k); ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Atribut *</label>
                            <select name="atribut" class="form-select">
                                <option value="benefit" <?= ($editing['atribut'] ?? '') === 'benefit' ? 'selected' : ''; ?>>Benefit (makin besar makin baik)</option>
                                <option value="cost" <?= ($editing['atribut'] ?? '') === 'cost' ? 'selected' : ''; ?>>Cost (makin kecil makin baik)</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Bobot Default</label>
                            <input type="number" step="0.01" min="0" name="bobot_default" class="form-control" value="<?= e($editing['bobot_default'] ?? '15'); ?>">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Urutan</label>
                            <input type="number" name="urutan" class="form-control" value="<?= e($editing['urutan'] ?? '6'); ?>">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Keterangan</label>
                            <textarea name="keterangan" rows="2" class="form-control" placeholder="Penjelasan kriteria..."><?= e($editing['keterangan'] ?? ''); ?></textarea>
                        </div>
                    </div>

                    <div class="d-flex gap-2 mt-4">
                        <button type="submit" class="btn btn-primary flex-grow-1"><i class="bi bi-save me-1"></i><?= $editing ? 'Perbarui Kriteria' : 'Tambah Kriteria'; ?></button>
                        <?php if ($editing): ?><a href="/admin/criteria.php" class="btn btn-outline-secondary">Batal</a><?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/_footer.php'; ?>

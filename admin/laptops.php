<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$adminPage = 'laptops';
$action = (string) ($_GET['action'] ?? 'list');
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $postAction = (string) ($_POST['action'] ?? '');

    if ($postAction === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = db()->prepare('DELETE FROM laptops WHERE id = ?');
        $stmt->execute([$id]);
        setFlash('success', 'Data laptop berhasil dihapus.');
        header('Location: /admin/laptops.php');
        exit;
    }

    if ($postAction === 'save') {
        $id = (int) ($_POST['id'] ?? 0);
        $kode = strtoupper(trim((string) ($_POST['kode'] ?? '')));
        $nama = trim((string) ($_POST['nama'] ?? ''));
        $brand = trim((string) ($_POST['brand'] ?? ''));
        $harga = (float) ($_POST['harga'] ?? 0);
        $ram = (int) ($_POST['ram'] ?? 0);
        $storage = (int) ($_POST['storage'] ?? 0);
        $processor = trim((string) ($_POST['processor'] ?? ''));
        $gpu = trim((string) ($_POST['gpu'] ?? ''));
        $layar = (float) ($_POST['layar'] ?? 14.0);
        $processorScore = (int) ($_POST['processor_score'] ?? 50);
        $gpuScore = (int) ($_POST['gpu_score'] ?? 50);
        $deskripsi = trim((string) ($_POST['deskripsi'] ?? ''));
        $gambarUrl = trim((string) ($_POST['gambar_url'] ?? ''));
        $unggulan = isset($_POST['unggulan']) ? 1 : 0;

        if ($kode === '' || $nama === '' || $brand === '' || $harga <= 0) {
            $error = 'Kode, Nama, Brand, dan Harga wajib diisi dengan benar.';
        } else {
            if ($id > 0) {
                $sql = 'UPDATE laptops SET kode=?, nama=?, brand=?, harga=?, ram=?, storage=?, processor=?, gpu=?, layar=?, processor_score=?, gpu_score=?, deskripsi=?, gambar_url=?, unggulan=? WHERE id=?';
                $stmt = db()->prepare($sql);
                $stmt->execute([$kode, $nama, $brand, $harga, $ram, $storage, $processor, $gpu, $layar, $processorScore, $gpuScore, $deskripsi, $gambarUrl, $unggulan, $id]);
                setFlash('success', 'Data laptop ' . $nama . ' berhasil diperbarui.');
            } else {
                $sql = 'INSERT INTO laptops (kode, nama, brand, harga, ram, storage, processor, gpu, layar, processor_score, gpu_score, deskripsi, gambar_url, unggulan) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)';
                $stmt = db()->prepare($sql);
                $stmt->execute([$kode, $nama, $brand, $harga, $ram, $storage, $processor, $gpu, $layar, $processorScore, $gpuScore, $deskripsi, $gambarUrl, $unggulan]);
                setFlash('success', 'Data laptop baru ' . $nama . ' berhasil ditambahkan.');
            }
            header('Location: /admin/laptops.php');
            exit;
        }
    }
}

$editLaptop = null;
if ($action === 'edit') {
    $id = (int) ($_GET['id'] ?? 0);
    $stmt = db()->prepare('SELECT * FROM laptops WHERE id = ?');
    $stmt->execute([$id]);
    $editLaptop = $stmt->fetch();
    if (!$editLaptop) {
        setFlash('danger', 'Laptop tidak ditemukan.');
        header('Location: /admin/laptops.php');
        exit;
    }
}

$adminTitle = ($action === 'create') ? 'Tambah Laptop Baru' : (($action === 'edit') ? 'Edit Laptop' : 'Kelola Data Laptop');
require_once __DIR__ . '/_header.php';
?>

<?php if ($action === 'create' || $action === 'edit'): ?>
    <div class="row justify-content-center">
        <div class="col-lg-10">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0"><?= ($action === 'create') ? '<i class="bi bi-plus-circle text-primary me-2"></i>Tambah Laptop Baru' : '<i class="bi bi-pencil-square text-primary me-2"></i>Edit Data Laptop'; ?></h5>
                    <a href="/admin/laptops.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Kembali</a>
                </div>
                <div class="card-body p-4">
                    <?php if ($error): ?><div class="alert alert-danger py-2"><?= e($error); ?></div><?php endif; ?>

                    <form method="post" action="/admin/laptops.php">
                        <?= csrfField(); ?>
                        <input type="hidden" name="action" value="save">
                        <input type="hidden" name="id" value="<?= (int) ($editLaptop['id'] ?? 0); ?>">

                        <div class="row g-3 mb-3">
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Kode Alternatif *</label>
                                <input type="text" name="kode" class="form-control" placeholder="A13" value="<?= e($editLaptop['kode'] ?? ''); ?>" required>
                                <div class="form-text small">Contoh: A01, A02, dst.</div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Nama Laptop *</label>
                                <input type="text" name="nama" class="form-control" placeholder="ASUS Vivobook 14..." value="<?= e($editLaptop['nama'] ?? ''); ?>" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Merek / Brand *</label>
                                <input type="text" name="brand" class="form-control" placeholder="ASUS, Lenovo, HP..." value="<?= e($editLaptop['brand'] ?? ''); ?>" required>
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Harga (Rp) [C1 - Cost] *</label>
                                <input type="number" step="1000" name="harga" class="form-control" placeholder="8500000" value="<?= e($editLaptop['harga'] ?? ''); ?>" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">RAM (GB) [C2 - Benefit] *</label>
                                <input type="number" name="ram" class="form-control" placeholder="16" value="<?= e($editLaptop['ram'] ?? '16'); ?>" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Storage (GB) [C3 - Benefit] *</label>
                                <input type="number" name="storage" class="form-control" placeholder="512" value="<?= e($editLaptop['storage'] ?? '512'); ?>" required>
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Nama Prosesor</label>
                                <input type="text" name="processor" class="form-control" placeholder="Intel Core i5-12450H" value="<?= e($editLaptop['processor'] ?? ''); ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Skor Performa CPU (1-100) [C4] *</label>
                                <input type="number" min="1" max="100" name="processor_score" class="form-control" value="<?= e($editLaptop['processor_score'] ?? '70'); ?>" required>
                                <div class="form-text small">Tolak ukur performa CPU untuk matriks TOPSIS.</div>
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Nama GPU / Grafis</label>
                                <input type="text" name="gpu" class="form-control" placeholder="NVIDIA RTX 3050 4GB" value="<?= e($editLaptop['gpu'] ?? ''); ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Skor Performa GPU (1-100) [C5] *</label>
                                <input type="number" min="1" max="100" name="gpu_score" class="form-control" value="<?= e($editLaptop['gpu_score'] ?? '50'); ?>" required>
                                <div class="form-text small">Tolak ukur grafis untuk matriks TOPSIS.</div>
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Ukuran Layar (Inci)</label>
                                <input type="number" step="0.1" name="layar" class="form-control" value="<?= e($editLaptop['layar'] ?? '14.0'); ?>">
                            </div>
                            <div class="col-md-8">
                                <label class="form-label small fw-semibold">URL Foto / Gambar Laptop</label>
                                <input type="url" name="gambar_url" class="form-control" placeholder="https://..." value="<?= e($editLaptop['gambar_url'] ?? ''); ?>">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Deskripsi Laptop</label>
                            <textarea name="deskripsi" rows="3" class="form-control" placeholder="Tuliskan ulasan ringkas laptop ini..."><?= e($editLaptop['deskripsi'] ?? ''); ?></textarea>
                        </div>

                        <div class="form-check form-switch mb-4">
                            <input class="form-check-input" type="checkbox" name="unggulan" id="unggulanCheck" <?= !empty($editLaptop['unggulan']) ? 'checked' : ''; ?>>
                            <label class="form-check-label small fw-semibold" for="unggulanCheck">Tampilkan sebagai Laptop Unggulan di Halaman Depan</label>
                        </div>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary px-4"><i class="bi bi-save me-1"></i>Simpan Laptop</button>
                            <a href="/admin/laptops.php" class="btn btn-outline-secondary">Batal</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
<?php else: ?>
    <?php
    $laptops = laptopRows();
    ?>
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <div>
                <h5 class="fw-bold mb-0"><i class="bi bi-laptop text-primary me-2"></i>Daftar Laptop (Alternatif TOPSIS)</h5>
                <small class="text-muted">Total <?= count($laptops); ?> unit terdaftar sebagai alternatif pengambilan keputusan.</small>
            </div>
            <a href="/admin/laptops.php?action=create" class="btn btn-primary btn-sm"><i class="bi bi-plus-circle me-1"></i>Tambah Laptop Baru</a>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-dark">
                    <tr>
                        <th style="width: 70px;">Kode</th>
                        <th>Laptop</th>
                        <th>Harga (C1)</th>
                        <th>RAM (C2)</th>
                        <th>Storage (C3)</th>
                        <th>CPU Score (C4)</th>
                        <th>GPU Score (C5)</th>
                        <th class="text-center">Unggulan</th>
                        <th class="text-end" style="width: 140px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$laptops): ?>
                        <tr><td colspan="9" class="text-center py-4 text-muted">Belum ada data laptop. Silakan tambah data baru.</td></tr>
                    <?php else: ?>
                        <?php foreach ($laptops as $lap): ?>
                            <tr>
                                <td class="fw-bold text-primary"><?= e($lap['kode']); ?></td>
                                <td>
                                    <div class="fw-semibold"><?= e($lap['nama']); ?></div>
                                    <small class="text-muted"><?= e($lap['brand']); ?> &middot; <?= e($lap['processor']); ?></small>
                                </td>
                                <td><?= e(rupiah($lap['harga'])); ?></td>
                                <td><?= e($lap['ram']); ?> GB</td>
                                <td><?= e($lap['storage']); ?> GB</td>
                                <td><span class="badge text-bg-light"><?= e($lap['processor_score']); ?></span></td>
                                <td><span class="badge text-bg-light"><?= e($lap['gpu_score']); ?></span></td>
                                <td class="text-center">
                                    <?php if ((int) $lap['unggulan'] === 1): ?>
                                        <span class="badge bg-warning text-dark"><i class="bi bi-star-fill me-1"></i>Ya</span>
                                    <?php else: ?>
                                        <span class="badge bg-light text-muted">Tidak</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <div class="d-inline-flex gap-1">
                                        <a href="/admin/laptops.php?action=edit&id=<?= (int) $lap['id']; ?>" class="btn btn-sm btn-outline-primary" title="Edit"><i class="bi bi-pencil"></i></a>
                                        <form method="post" action="/admin/laptops.php" onsubmit="return confirm('Hapus laptop <?= e(addslashes($lap['nama'])); ?>? Tindakan ini tidak dapat dibatalkan.');">
                                            <?= csrfField(); ?>
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?= (int) $lap['id']; ?>">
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

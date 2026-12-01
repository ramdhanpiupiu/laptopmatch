<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Data Laptop';
$activeNav = 'laptops';

$search = trim((string) ($_GET['q'] ?? ''));
$brand = trim((string) ($_GET['brand'] ?? ''));
$sort = (string) ($_GET['sort'] ?? 'nama');

$allowedSort = [
    'nama' => 'nama ASC',
    'harga_asc' => 'harga ASC',
    'harga_desc' => 'harga DESC',
    'ram_desc' => 'ram DESC, harga ASC',
    'storage_desc' => 'storage DESC, harga ASC',
];
$orderBy = $allowedSort[$sort] ?? $allowedSort['nama'];

$sql = 'SELECT * FROM laptops WHERE 1=1';
$params = [];
if ($search !== '') {
    // Placeholder harus unik karena PDO (emulate prepares = false) tidak
    // mengizinkan satu named parameter dipakai berulang kali.
    $sql .= ' AND (nama LIKE :q1 OR brand LIKE :q2 OR processor LIKE :q3 OR kode LIKE :q4)';
    $keyword = '%' . $search . '%';
    $params[':q1'] = $keyword;
    $params[':q2'] = $keyword;
    $params[':q3'] = $keyword;
    $params[':q4'] = $keyword;
}
if ($brand !== '') {
    $sql .= ' AND brand = :brand';
    $params[':brand'] = $brand;
}
$sql .= ' ORDER BY ' . $orderBy;

$stmt = db()->prepare($sql);
$stmt->execute($params);
$laptops = $stmt->fetchAll();
$brands = db()->query('SELECT DISTINCT brand FROM laptops ORDER BY brand')->fetchAll(PDO::FETCH_COLUMN);

require __DIR__ . '/includes/header.php';
?>
<section class="bg-white border-bottom py-4">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb small mb-2">
                <li class="breadcrumb-item"><a href="/index.php">Beranda</a></li>
                <li class="breadcrumb-item active" aria-current="page">Data Laptop</li>
            </ol>
        </nav>
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-3">
            <div>
                <h1 class="fw-bold mb-1">Data Laptop</h1>
                <p class="text-muted mb-0"><?= count($laptops); ?> alternatif laptop dengan spesifikasi terukur untuk perhitungan TOPSIS.</p>
            </div>
            <a href="/recommend.php" class="btn btn-primary"><i class="bi bi-sliders me-1"></i>Atur Preferensi</a>
        </div>
    </div>
</section>

<section class="py-4">
    <div class="container">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body">
                <form method="GET" action="/laptops.php" class="row g-3 align-items-end">
                    <div class="col-md-5">
                        <label class="form-label small fw-semibold">Cari laptop</label>
                        <div class="input-group">
                            <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                            <input type="text" class="form-control" name="q" value="<?= e($search); ?>" placeholder="Nama, merek, prosesor, atau kode...">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Merek</label>
                        <select class="form-select" name="brand">
                            <option value="">Semua merek</option>
                            <?php foreach ($brands as $item): ?>
                                <option value="<?= e($item); ?>" <?= $brand === $item ? 'selected' : ''; ?>><?= e($item); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Urutkan</label>
                        <select class="form-select" name="sort">
                            <option value="nama" <?= $sort === 'nama' ? 'selected' : ''; ?>>Nama A-Z</option>
                            <option value="harga_asc" <?= $sort === 'harga_asc' ? 'selected' : ''; ?>>Harga terendah</option>
                            <option value="harga_desc" <?= $sort === 'harga_desc' ? 'selected' : ''; ?>>Harga tertinggi</option>
                            <option value="ram_desc" <?= $sort === 'ram_desc' ? 'selected' : ''; ?>>RAM terbesar</option>
                            <option value="storage_desc" <?= $sort === 'storage_desc' ? 'selected' : ''; ?>>Storage terbesar</option>
                        </select>
                    </div>
                    <div class="col-md-2 d-flex gap-2">
                        <button type="submit" class="btn btn-dark flex-grow-1"><i class="bi bi-funnel me-1"></i>Filter</button>
                        <a href="/laptops.php" class="btn btn-outline-secondary" title="Reset filter"><i class="bi bi-arrow-counterclockwise"></i></a>
                    </div>
                </form>
            </div>
        </div>

        <?php if (!$laptops): ?>
            <div class="alert alert-warning"><i class="bi bi-exclamation-circle me-1"></i>Tidak ada laptop yang sesuai filter. Coba ubah kata kunci atau reset filter.</div>
        <?php else: ?>
            <div class="row g-4">
                <?php foreach ($laptops as $laptop): ?>
                    <div class="col-md-6 col-xl-4">
                        <?php require __DIR__ . '/includes/laptop-card.php'; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>

<?php
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();
$adminPage = $adminPage ?? 'dashboard';
$adminTitle = $adminTitle ?? 'Dashboard';
$flash = getFlash();
?>
<!doctype html>
<html lang="id"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($adminTitle); ?> · Admin LaptopMatch</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="/assets/css/style.css" rel="stylesheet">
</head><body>
<div class="admin-wrapper">
<aside class="admin-sidebar">
  <div class="p-4 border-bottom" style="border-color:#334155!important"><a href="/admin/dashboard.php" class="text-white text-decoration-none fw-bold fs-5"><i class="bi bi-laptop-fill text-info me-2"></i>LaptopMatch</a><div class="small text-white-50 mt-1">Panel Administrator</div></div>
  <div class="px-3 pt-4 pb-2 text-uppercase small text-white-50">Menu Utama</div>
  <nav class="d-flex flex-column">
    <a class="<?= $adminPage === 'dashboard' ? 'active' : ''; ?>" href="/admin/dashboard.php"><i class="bi bi-grid-1x2-fill"></i>Dashboard</a>
    <a class="<?= $adminPage === 'laptops' ? 'active' : ''; ?>" href="/admin/laptops.php"><i class="bi bi-laptop"></i>Data Laptop</a>
    <a class="<?= $adminPage === 'criteria' ? 'active' : ''; ?>" href="/admin/criteria.php"><i class="bi bi-sliders"></i>Kriteria & Bobot</a>
    <a class="<?= $adminPage === 'results' ? 'active' : ''; ?>" href="/admin/results.php"><i class="bi bi-bar-chart-line"></i>Hasil Perhitungan</a>
  </nav>
  <div class="mt-auto p-3 border-top" style="border-color:#334155!important">
    <div class="small text-white-50 mb-2"><i class="bi bi-person-circle me-1"></i><?= e($_SESSION['admin_name'] ?? 'Admin'); ?></div>
    <a href="/index.php" class="px-3"><i class="bi bi-box-arrow-up-right"></i>Lihat Website</a>
    <form method="post" action="/admin/logout.php" class="px-3 mt-1"><?= csrfField(); ?><button class="btn btn-sm btn-outline-light w-100"><i class="bi bi-box-arrow-left me-1"></i>Keluar</button></form>
  </div>
</aside>
<div class="admin-content">
<header class="bg-white border-bottom px-4 py-3 d-flex justify-content-between align-items-center"><div><div class="small text-muted">Panel Admin</div><h1 class="h4 fw-bold mb-0"><?= e($adminTitle); ?></h1></div><span class="badge bg-primary-subtle text-primary"><i class="bi bi-shield-check me-1"></i>Administrator</span></header>
<div class="p-3 p-lg-4">
<?php if ($flash): ?><div class="alert alert-<?= e($flash['type']); ?> alert-dismissible fade show" role="alert"><?= e($flash['message']); ?><button class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>

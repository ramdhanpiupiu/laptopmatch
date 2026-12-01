<?php
declare(strict_types=1);
require_once __DIR__ . '/functions.php';

$pageTitle = $pageTitle ?? 'LaptopMatch - Sistem Rekomendasi Laptop';
$activeNav = $activeNav ?? 'home';
$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle); ?> - LaptopMatch</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <!-- MathJax for formula rendering -->
    <script>
    window.MathJax = {
        tex: { inlineMath: [['$', '$'], ['\\(', '\\)']] },
        svg: { fontCache: 'global' }
    };
    </script>
    <script id="MathJax-script" async src="https://cdn.jsdelivr.net/npm/mathjax@3/es5/tex-mml-chtml.js"></script>
    <!-- Custom CSS -->
    <link href="/assets/css/style.css" rel="stylesheet">
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark bg-dark sticky-top shadow-sm" style="background-color: #0f172a !important;">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2" href="/index.php">
            <i class="bi bi-laptop-fill text-primary"></i>
            <span class="navbar-brand-name">LaptopMatch</span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navPublic" aria-controls="navPublic" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navPublic">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0 ms-lg-3">
                <li class="nav-item">
                    <a class="nav-link <?= $activeNav === 'home' ? 'active fw-semibold text-white' : '' ?>" href="/index.php">
                        <i class="bi bi-house-door me-1"></i> Beranda
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $activeNav === 'laptops' ? 'active fw-semibold text-white' : '' ?>" href="/laptops.php">
                        <i class="bi bi-collection me-1"></i> Data Laptop
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $activeNav === 'recommend' ? 'active fw-semibold text-white' : '' ?>" href="/recommend.php">
                        <i class="bi bi-sliders me-1"></i> Rekomendasi
                    </a>
                </li>
            </ul>
            <div class="navbar-actions d-flex align-items-center">
                <a href="/recommend.php" class="btn btn-primary btn-sm px-3 shadow-sm d-flex align-items-center gap-2">
                    <i class="bi bi-lightning-charge-fill" aria-hidden="true"></i> Mulai Rekomendasi
                </a>
                <div class="navbar-admin">
                    <?php if (isAdmin()): ?>
                        <a href="/admin/dashboard.php" class="btn btn-outline-info btn-sm">
                            <i class="bi bi-speedometer2 me-1" aria-hidden="true"></i> Dashboard
                        </a>
                    <?php else: ?>
                        <a href="/admin/login.php" class="btn btn-outline-light btn-sm">
                            <i class="bi bi-lock me-1" aria-hidden="true"></i> Admin
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</nav>

<?php if ($flash): ?>
    <div class="container mt-3">
        <div class="alert alert-<?= e($flash['type']); ?> alert-dismissible fade show shadow-sm" role="alert">
            <?= e($flash['message']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    </div>
<?php endif; ?>

<main>

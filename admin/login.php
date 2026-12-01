<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/functions.php';

if (isAdmin()) {
    header('Location: /admin/dashboard.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if ($username === '' || $password === '') {
        $error = 'Username dan password wajib diisi.';
    } else {
        $stmt = db()->prepare('SELECT * FROM admins WHERE username = ? OR email = ? LIMIT 1');
        $stmt->execute([$username, $username]);
        $admin = $stmt->fetch();
        if ($admin && password_verify($password, $admin['password'])) {
            session_regenerate_id(true);
            $_SESSION['admin_id'] = (int) $admin['id'];
            $_SESSION['admin_name'] = $admin['nama_lengkap'];
            setFlash('success', 'Selamat datang, ' . $admin['nama_lengkap'] . '.');
            header('Location: /admin/dashboard.php');
            exit;
        }
        $error = 'Username atau password salah.';
    }
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Login Admin &middot; LaptopMatch</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="/assets/css/style.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-5">
    <div class="row justify-content-center align-items-center" style="min-height: 80vh;">
        <div class="col-md-6 col-lg-5">
            <div class="text-center mb-4">
                <a href="/index.php" class="text-decoration-none text-dark">
                    <div class="h2 fw-bold mb-1"><i class="bi bi-laptop-fill text-primary"></i> <span class="text-dark">Laptop</span><span class="text-primary">Match</span></div>
                    <div class="text-muted small">Sistem Pendukung Keputusan Pemilihan Laptop</div>
                </a>
            </div>
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4 p-md-5">
                    <h1 class="h4 fw-bold mb-1">Login Administrator</h1>
                    <p class="text-muted small mb-4">Masuk untuk mengelola data laptop, kriteria, dan bobot.</p>

                    <?php if ($error): ?>
                        <div class="alert alert-danger py-2 small"><i class="bi bi-exclamation-triangle me-1"></i><?= e($error); ?></div>
                    <?php endif; ?>

                    <form method="post" action="/admin/login.php">
                        <?= csrfField(); ?>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Username / Email</label>
                            <div class="input-group">
                                <span class="input-group-text bg-white"><i class="bi bi-person"></i></span>
                                <input type="text" name="username" class="form-control" value="admin" required autofocus>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Password</label>
                            <div class="input-group">
                                <span class="input-group-text bg-white"><i class="bi bi-lock"></i></span>
                                <input type="password" name="password" class="form-control" placeholder="Masukkan password" required>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary w-100 py-2"><i class="bi bi-box-arrow-in-right me-1"></i>Masuk Dashboard</button>
                    </form>
                </div>
            </div>
            <div class="text-center mt-3">
                <a href="/index.php" class="small text-muted text-decoration-none"><i class="bi bi-arrow-left me-1"></i>Kembali ke website</a>
            </div>
        </div>
    </div>
</div>
</body>
</html>

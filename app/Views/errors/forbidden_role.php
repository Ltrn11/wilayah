<?php
/** @var array<string, mixed> $user */
/** @var string $requiredRole */
$dashboardUrl = $user['dashboard_url'] ?? base_url('/');
?>
<!DOCTYPE html>
<html lang="id" data-theme="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>403 Akses Ditolak | WilayahSumatera</title>
    <link rel="icon" type="image/svg+xml" href="<?= base_url('favicon.svg?v=1') ?>">
    <link rel="shortcut icon" href="<?= base_url('favicon.ico?v=2') ?>">
    <script>
        (function () {
            try {
                var saved = localStorage.getItem('wilayah-theme');
                if (saved === 'light' || saved === 'dark') {
                    document.documentElement.setAttribute('data-theme', saved);
                }
            } catch (e) {}
        })();
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500;600&family=IBM+Plex+Sans:wght@400;500;600&family=Plus+Jakarta+Sans:wght@500;600;700&display=swap">
    <link rel="stylesheet" href="<?= base_url('assets/css/wilayah.css?v=11') ?>">
</head>
<body class="auth-body">
    <main class="auth-main" tabindex="-1">
        <div class="auth-card forbidden-card">
            <span class="status-pill status-error">403 Forbidden</span>
            <h1 class="auth-title">Akses Tidak Diizinkan</h1>
            <p class="section-desc">
                Akun <strong><?= esc($user['username'] ?? '') ?></strong> tidak memiliki hak akses untuk membuka halaman ini.
            </p>
            <div class="command-actions">
                <a href="<?= esc($dashboardUrl) ?>" class="btn btn-primary">Kembali ke Dashboard Saya</a>
                <a href="<?= base_url('/') ?>" class="btn btn-secondary">Ke Beranda</a>
            </div>
        </div>
    </main>
</body>
</html>

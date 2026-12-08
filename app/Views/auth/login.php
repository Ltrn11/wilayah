<?php
/** @var array<string, string> $errors */
/** @var ?string $errorMsg */
/** @var ?string $infoMsg */
/** @var ?string $okMsg */
/** @var array<string, string> $old */
?>
<!DOCTYPE html>
<html lang="id" data-theme="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk Pengelola | WilayahSumatera</title>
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
    <a href="#konten-login" class="skip-link">Langsung ke formulir masuk</a>

    <header class="site-header">
        <div class="container header-inner">
            <a class="brand" href="<?= base_url('/') ?>">
                <span class="brand-mark" aria-hidden="true">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9">
                        <circle cx="12" cy="12" r="9"></circle>
                        <polygon class="brand-needle" points="15.5,8.5 13.4,13.4 8.5,15.5 10.6,10.6" fill="currentColor" stroke="none"></polygon>
                    </svg>
                </span>
                <span class="brand-text">
                    <span class="brand-name">Wilayah<span class="brand-accent">Sumatera</span></span>
                    <span class="brand-sub">Portal Wilayah, Cuaca &amp; Gempa</span>
                </span>
            </a>

            <div class="header-actions">
                <button type="button" id="btn-tema" class="btn btn-ghost" aria-pressed="false" aria-label="Ubah ke mode terang">
                    <svg id="ikon-tema-gelap" class="theme-icon" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <circle cx="12" cy="12" r="4"></circle>
                        <path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M4.93 19.07l1.41-1.41M17.66 6.34l1.41-1.41"></path>
                    </svg>
                    <svg id="ikon-tema-terang" class="theme-icon" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" hidden>
                        <path d="M21 12.79A9 9 0 1 1 11.21 3a7 7 0 0 0 9.79 9.79z"></path>
                    </svg>
                    <span id="label-tema" class="theme-label">Terang</span>
                </button>
                <a href="<?= base_url('/') ?>" class="btn btn-ghost">Beranda</a>
            </div>
        </div>
    </header>

    <main id="konten-login" class="auth-main" tabindex="-1">
        <div class="auth-card">
            <div class="auth-head">
                <h1 class="auth-title">Masuk Panel Pengelola</h1>
                <p class="section-desc">Masukkan akun pengelola yang terdaftar di database untuk mengelola data wilayah.</p>
            </div>

            <?php if (! empty($okMsg)): ?>
                <div class="alert-banner alert-ok" role="status"><?= esc($okMsg) ?></div>
            <?php endif; ?>

            <?php if (! empty($infoMsg)): ?>
                <div class="alert-banner alert-info" role="status"><?= esc($infoMsg) ?></div>
            <?php endif; ?>

            <?php if (! empty($errorMsg)): ?>
                <div class="alert-banner alert-error" role="alert"><?= esc($errorMsg) ?></div>
            <?php endif; ?>

            <form action="<?= base_url('login') ?>" method="post" class="auth-form" novalidate>
                <div class="field-group">
                    <label for="identitas">Username atau Email</label>
                    <input
                        id="identitas"
                        name="identitas"
                        type="text"
                        maxlength="120"
                        class="text-input<?= isset($errors['identitas']) ? ' is-invalid' : '' ?>"
                        value="<?= esc($old['identitas'] ?? '') ?>"
                        placeholder="Masukkan username atau email"
                        autocomplete="username"
                        aria-describedby="err-identitas"
                        <?= isset($errors['identitas']) ? 'aria-invalid="true"' : '' ?>
                        required
                        autofocus
                    >
                    <span class="field-error" id="err-identitas" role="alert"><?= esc($errors['identitas'] ?? '') ?></span>
                </div>

                <div class="field-group">
                    <label for="password">Kata Sandi</label>
                    <div class="password-input-wrap">
                        <input
                            id="password"
                            name="password"
                            type="password"
                            maxlength="100"
                            class="text-input<?= isset($errors['password']) ? ' is-invalid' : '' ?>"
                            placeholder="Masukkan kata sandi"
                            autocomplete="current-password"
                            aria-describedby="err-password"
                            <?= isset($errors['password']) ? 'aria-invalid="true"' : '' ?>
                            required
                        >
                        <button type="button" class="password-toggle" data-toggle-pass="password" aria-label="Tampilkan kata sandi" aria-pressed="false">
                            <svg class="ikon-lihat" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                            </svg>
                            <svg class="ikon-sembunyi" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" hidden>
                                <path d="M17.94 17.94A10.94 10.94 0 0 1 12 19c-7 0-11-7-11-7a21.77 21.77 0 0 1 5.06-5.94"></path>
                                <path d="M9.9 4.24A10.94 10.94 0 0 1 12 5c7 0 11 7 11 7a21.8 21.8 0 0 1-3.17 4.49"></path>
                                <line x1="1" y1="1" x2="23" y2="23"></line>
                            </svg>
                        </button>
                    </div>
                    <span class="field-error" id="err-password" role="alert"><?= esc($errors['password'] ?? '') ?></span>
                </div>

                <button type="submit" class="btn btn-primary auth-submit">Masuk</button>
            </form>

            <p class="auth-switch">
                Akses terbatas untuk akun pengelola yang terdaftar di database. <a href="<?= base_url('/') ?>">Kembali ke Beranda</a>
            </p>
        </div>
    </main>

    <script src="<?= base_url('assets/js/auth.js?v=1') ?>" defer></script>
</body>
</html>

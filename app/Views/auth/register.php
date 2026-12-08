<?php
/** @var array<string, string> $errors */
/** @var ?string $errorMsg */
/** @var array<string, string> $old */
?>
<!DOCTYPE html>
<html lang="id" data-theme="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun | WilayahSumatera</title>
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
    <link rel="stylesheet" href="<?= base_url('assets/css/wilayah.css?v=9') ?>">
</head>
<body class="auth-body">
    <a href="#konten-daftar" class="skip-link">Langsung ke formulir pendaftaran</a>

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

    <main id="konten-daftar" class="auth-main" tabindex="-1">
        <div class="auth-card auth-card-wide">
            <div class="auth-head">
                <h1 class="auth-title">Buat Akun Baru</h1>
                <p class="section-desc">Daftarkan akun untuk menyimpan daftar daerah pantauan cuaca dan catatan gempa pribadi.</p>
            </div>

            <?php if (! empty($errorMsg)): ?>
                <div class="alert-banner alert-error" role="alert"><?= esc($errorMsg) ?></div>
            <?php endif; ?>

            <form action="<?= base_url('register') ?>" method="post" class="auth-form" novalidate>
                <div class="field-group">
                    <label for="nama">Nama Lengkap</label>
                    <input
                        id="nama"
                        name="nama"
                        type="text"
                        maxlength="100"
                        class="text-input<?= isset($errors['nama']) ? ' is-invalid' : '' ?>"
                        value="<?= esc($old['nama'] ?? '') ?>"
                        placeholder="Nama lengkap Anda"
                        autocomplete="name"
                        aria-describedby="err-nama"
                        <?= isset($errors['nama']) ? 'aria-invalid="true"' : '' ?>
                        required
                        autofocus
                    >
                    <span class="field-error" id="err-nama" role="alert"><?= esc($errors['nama'] ?? '') ?></span>
                </div>

                <div class="field-row">
                    <div class="field-group">
                        <label for="username">Username</label>
                        <input
                            id="username"
                            name="username"
                            type="text"
                            maxlength="50"
                            class="text-input mono-val<?= isset($errors['username']) ? ' is-invalid' : '' ?>"
                            value="<?= esc($old['username'] ?? '') ?>"
                            placeholder="huruf kecil, tanpa spasi"
                            autocomplete="username"
                            aria-describedby="err-username"
                            <?= isset($errors['username']) ? 'aria-invalid="true"' : '' ?>
                            required
                        >
                        <span class="field-error" id="err-username" role="alert"><?= esc($errors['username'] ?? '') ?></span>
                    </div>

                    <div class="field-group">
                        <label for="email">Email</label>
                        <input
                            id="email"
                            name="email"
                            type="email"
                            maxlength="120"
                            class="text-input<?= isset($errors['email']) ? ' is-invalid' : '' ?>"
                            value="<?= esc($old['email'] ?? '') ?>"
                            placeholder="nama@email.com"
                            autocomplete="email"
                            aria-describedby="err-email"
                            <?= isset($errors['email']) ? 'aria-invalid="true"' : '' ?>
                            required
                        >
                        <span class="field-error" id="err-email" role="alert"><?= esc($errors['email'] ?? '') ?></span>
                    </div>
                </div>

                <div class="field-row">
                    <div class="field-group">
                        <label for="password">Kata Sandi</label>
                        <div class="password-input-wrap">
                            <input
                                id="password"
                                name="password"
                                type="password"
                                maxlength="100"
                                class="text-input<?= isset($errors['password']) ? ' is-invalid' : '' ?>"
                                placeholder="Minimal 8 karakter"
                                autocomplete="new-password"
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

                    <div class="field-group">
                        <label for="password_confirm">Konfirmasi Kata Sandi</label>
                        <input
                            id="password_confirm"
                            name="password_confirm"
                            type="password"
                            maxlength="100"
                            class="text-input<?= isset($errors['password_confirm']) ? ' is-invalid' : '' ?>"
                            placeholder="Ulangi kata sandi"
                            autocomplete="new-password"
                            aria-describedby="err-password-confirm"
                            <?= isset($errors['password_confirm']) ? 'aria-invalid="true"' : '' ?>
                            required
                        >
                        <span class="field-error" id="err-password-confirm" role="alert"><?= esc($errors['password_confirm'] ?? '') ?></span>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary auth-submit">Daftar</button>
            </form>

            <p class="auth-switch">
                Sudah memiliki akun? <a href="<?= base_url('login') ?>">Masuk sekarang</a>
            </p>
        </div>
    </main>

    <script src="<?= base_url('assets/js/auth.js?v=1') ?>" defer></script>
</body>
</html>

<?php
/** @var array<string, mixed> $user */
/** @var array<string, mixed> $snapshot */
/** @var array<int, array<string, mixed>> $favorit */
$stats    = $snapshot['statistik'] ?? [];
$kotaList = $snapshot['kota'] ?? [];
$gempa    = $snapshot['ringkasan'] ?? [];
$jsonFav  = json_encode($favorit, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
?>
<!DOCTYPE html>
<html lang="id" data-theme="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Pengguna | WilayahSumatera</title>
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
<body>
    <a href="#konten-konsumen" class="skip-link">Langsung ke konten dashboard</a>

    <header class="site-header" id="site-header">
        <div class="container header-inner">
            <a class="brand" href="<?= base_url('dashboard') ?>">
                <span class="brand-mark" aria-hidden="true">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9">
                        <circle cx="12" cy="12" r="9"></circle>
                        <polygon class="brand-needle" points="15.5,8.5 13.4,13.4 8.5,15.5 10.6,10.6" fill="currentColor" stroke="none"></polygon>
                    </svg>
                </span>
                <span class="brand-text">
                    <span class="brand-name">Wilayah<span class="brand-accent">Sumatera</span></span>
                    <span class="brand-sub">Pantauan Pribadi</span>
                </span>
            </a>

            <nav class="primary-nav" aria-label="Navigasi dashboard pengguna">
                <a href="#pantauan-saya" class="nav-link is-active">Wilayah Pantauan</a>
                <a href="#simpan-daerah" class="nav-link">Simpan Daerah</a>
                <a href="#gempa-sumatera" class="nav-link">Catatan Gempa</a>
                <a href="<?= base_url('/') ?>" class="nav-link">Peta Publik</a>
            </nav>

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

                <form action="<?= base_url('logout') ?>" method="post" class="logout-form header-auth-form">
                    <button type="submit" class="btn btn-ghost">Keluar</button>
                </form>

                <button type="button" id="btn-menu-mobile" class="btn btn-ghost menu-toggle" aria-expanded="false" aria-controls="panel-nav-mobile">
                    <svg class="icon-menu" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <line x1="3" y1="7" x2="21" y2="7"></line>
                        <line x1="3" y1="12" x2="21" y2="12"></line>
                        <line x1="3" y1="17" x2="21" y2="17"></line>
                    </svg>
                    <span>Menu</span>
                </button>
            </div>
        </div>

        <div id="panel-nav-mobile" class="mobile-drawer" hidden>
            <div class="container mobile-drawer-inner">
                <nav class="mobile-nav-links" aria-label="Navigasi seluler">
                    <a href="#pantauan-saya">Wilayah Pantauan</a>
                    <a href="#simpan-daerah">Simpan Daerah</a>
                    <a href="#gempa-sumatera">Catatan Gempa</a>
                    <a href="<?= base_url('/') ?>">Peta Publik</a>
                </nav>
                <div class="mobile-auth-row">
                    <form action="<?= base_url('logout') ?>" method="post" class="logout-form">
                        <button type="submit" class="btn btn-ghost">Keluar</button>
                    </form>
                </div>
            </div>
        </div>
    </header>

    <main id="konten-konsumen" tabindex="-1">
        <section class="section-command" aria-labelledby="judul-konsumen">
            <div class="container">
                <div class="dash-top-row">
                    <div>
                        <span class="status-pill status-ok">Akun Pengguna &middot; <?= esc($user['username'] ?? '') ?></span>
                        <h1 id="judul-konsumen" class="page-title dash-title">Halo, <?= esc($user['nama'] ?? 'Pengguna') ?></h1>
                        <p class="page-lead">
                            Simpan kabupaten dan kota yang penting bagi Anda agar kondisi cuaca terbaru dan jarak episenter gempa terdekat langsung terlihat di satu layar.
                        </p>
                    </div>
                    <div class="command-actions">
                        <button type="button" id="btn-konsumen-perbarui" class="btn btn-primary">
                            <span class="btn-spinner" aria-hidden="true" hidden></span>
                            <span class="btn-label">Perbarui Cuaca &amp; Gempa</span>
                        </button>
                        <a href="<?= base_url('/') ?>" class="btn btn-secondary">Buka Peta Interaktif</a>
                    </div>
                </div>

                <dl class="dash-stat-grid dash-stat-grid-3">
                    <div class="dash-stat-card">
                        <dt>Daerah Pantauan Anda</dt>
                        <dd>
                            <span class="metric-num" id="konsumen-stat-fav"><?= count($favorit) ?></span>
                            <span class="metric-note">tersimpan pada akun ini</span>
                        </dd>
                    </div>
                    <div class="dash-stat-card">
                        <dt>Total Wilayah Sumatera</dt>
                        <dd>
                            <span class="metric-num"><?= (int) ($stats['total_kota'] ?? 0) ?></span>
                            <span class="metric-note">Aceh, Sumatera Utara &amp; Sumatera Barat</span>
                        </dd>
                    </div>
                    <div class="dash-stat-card">
                        <dt>Catatan Gempa Tercatat</dt>
                        <dd>
                            <span class="metric-num metric-seismic"><?= (int) ($stats['total_gempa'] ?? 0) ?></span>
                            <span class="metric-note"><?= (int) ($stats['gempa_dalam_cakupan'] ?? 0) ?> dalam radius pantauan</span>
                        </dd>
                    </div>
                </dl>
            </div>
        </section>

        <div class="container feedback-container">
            <div id="status-aksi" class="action-feedback" role="status" aria-live="polite" aria-atomic="true" hidden></div>
        </div>

        <section id="pantauan-saya" class="section-band" aria-labelledby="heading-pantauan-saya">
            <div class="container">
                <div class="section-head">
                    <div>
                        <h2 id="heading-pantauan-saya" class="section-title">Wilayah Pantauan Saya</h2>
                        <p class="section-desc">Daftar daerah pilihan Anda beserta suhu, curah hujan, dan jarak terhadap gempa terdekat.</p>
                    </div>
                </div>

                <div id="wadah-favorit" class="favorite-grid"></div>

                <div id="favorit-kosong" class="empty-box" hidden>
                    <p class="empty-title">Anda belum menyimpan daerah pantauan.</p>
                    <p class="empty-desc">Pilih kabupaten atau kota pada formulir di bawah ini untuk memantau cuaca dan jarak gempanya setiap kali Anda masuk.</p>
                    <a href="#simpan-daerah" class="btn btn-secondary">Pilih Daerah Pertama</a>
                </div>
            </div>
        </section>

        <section id="simpan-daerah" class="section-band section-alt" aria-labelledby="heading-simpan-daerah">
            <div class="container">
                <div class="section-head">
                    <div>
                        <h2 id="heading-simpan-daerah" class="section-title">Simpan Daerah ke Daftar Pantauan</h2>
                        <p class="section-desc">Tambahkan daerah tempat tinggal, kampus, atau lokasi keluarga dengan catatan singkat opsional.</p>
                    </div>
                </div>

                <form id="form-tambah-favorit" class="panel fav-form-panel">
                    <div class="panel-body">
                        <div class="field-row">
                            <div class="field-group">
                                <label for="fav-kota-id">Kabupaten / Kota</label>
                                <select id="fav-kota-id" name="kota_id" class="select-control" required>
                                    <?php foreach ($kotaList as $k): ?>
                                        <option value="<?= (int) $k['id'] ?>">
                                            <?= esc($k['nama']) ?> (<?= esc($k['provinsi']) ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="field-group">
                                <label for="fav-catatan">Catatan Singkat (Opsional)</label>
                                <input id="fav-catatan" name="catatan" type="text" maxlength="160" class="text-input" placeholder="Contoh: Rumah orang tua atau lokasi kampus">
                            </div>
                        </div>
                    </div>
                    <div class="panel-footer">
                        <button type="submit" id="btn-simpan-favorit" class="btn btn-primary">
                            <span class="btn-spinner" aria-hidden="true" hidden></span>
                            <span class="btn-label">Simpan ke Pantauan</span>
                        </button>
                    </div>
                </form>
            </div>
        </section>

        <section id="gempa-sumatera" class="section-band" aria-labelledby="heading-gempa-konsumen">
            <div class="container">
                <div class="section-head">
                    <div>
                        <h2 id="heading-gempa-konsumen" class="section-title">Catatan Gempa Terkini</h2>
                        <p class="section-desc">Ringkasan kejadian gempa terbaru di sekitar wilayah Aceh, Sumatera Utara, dan Sumatera Barat.</p>
                    </div>
                </div>

                <div class="table-scroll">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th scope="col">Waktu &amp; Episenter</th>
                                <th scope="col">Magnitudo</th>
                                <th scope="col">Wilayah Terdekat</th>
                                <th scope="col">Jarak</th>
                                <th scope="col">Cuaca Sekitar</th>
                                <th scope="col">Status Radius</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($gempa === []): ?>
                                <tr><td colspan="6">Belum ada catatan gempa terbaru.</td></tr>
                            <?php else: ?>
                                <?php foreach ($gempa as $g): ?>
                                    <tr>
                                        <td>
                                            <strong><?= esc($g['wilayah']) ?></strong><br>
                                            <span class="mono-meta"><?= esc($g['waktu']) ?></span>
                                        </td>
                                        <td><span class="code-chip">M <?= esc($g['magnitudo']) ?></span></td>
                                        <td><?= $g['kota'] ? '<strong>' . esc($g['kota']) . '</strong>' : '<span class="mono-meta">Di luar wilayah pantauan</span>' ?></td>
                                        <td class="mono-val"><?= $g['jarak_km'] !== null ? esc($g['jarak_km']) . ' km' : '-' ?></td>
                                        <td class="mono-val"><?= $g['suhu'] !== null ? esc($g['suhu']) . '&deg;C / ' . esc($g['hujan'] ?? 0) . ' mm' : 'Belum tersedia' ?></td>
                                        <td>
                                            <span class="status-pill <?= $g['status'] === 'dalam_cakupan' ? 'status-seismic' : 'status-neutral' ?>">
                                                <?= $g['status'] === 'dalam_cakupan' ? 'Dalam Radius' : 'Di Luar Radius' ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    </main>

    <footer class="site-footer">
        <div class="container footer-inner">
            <p class="footer-brand"><strong>WilayahSumatera</strong> &middot; Dashboard Pengguna</p>
            <p class="footer-meta">Masuk sebagai <?= esc($user['nama'] ?? '') ?> (<?= esc($user['email'] ?? '') ?>)</p>
        </div>
    </footer>

    <script id="initial-favorit" type="application/json"><?= $jsonFav ?></script>
    <script>
        window.WILAYAH_BASE_URL = <?= json_encode(rtrim(base_url('/'), '/')) ?>;
    </script>
    <script src="<?= base_url('assets/js/konsumen.js?v=1') ?>" defer></script>
</body>
</html>

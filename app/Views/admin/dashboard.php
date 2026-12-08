<?php
/** @var array<string, mixed> $user */
/** @var array<string, mixed> $snapshot */
/** @var array<int, array<string, mixed>> $akunList */
/** @var int $totalAdmin */
/** @var int $totalKonsumen */
$stats    = $snapshot['statistik'] ?? [];
$perProv  = $stats['per_provinsi'] ?? [];
$jsonInit = json_encode($snapshot, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
?>
<!DOCTYPE html>
<html lang="id" data-theme="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin | WilayahSumatera</title>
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
    <a href="#konten-admin" class="skip-link">Langsung ke konten admin</a>

    <header class="site-header" id="site-header">
        <div class="container header-inner">
            <a class="brand" href="<?= base_url('admin') ?>">
                <span class="brand-mark" aria-hidden="true">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9">
                        <circle cx="12" cy="12" r="9"></circle>
                        <polygon class="brand-needle" points="15.5,8.5 13.4,13.4 8.5,15.5 10.6,10.6" fill="currentColor" stroke="none"></polygon>
                    </svg>
                </span>
                <span class="brand-text">
                    <span class="brand-name">Wilayah<span class="brand-accent">Sumatera</span></span>
                    <span class="brand-sub">Panel Pengelola Data</span>
                </span>
            </a>

            <nav class="primary-nav" aria-label="Navigasi admin">
                <a href="#ringkasan-admin" class="nav-link is-active">Ringkasan</a>
                <a href="#kelola-wilayah" class="nav-link">Kelola Wilayah</a>
                <a href="#sinkronisasi-data" class="nav-link">Sinkronisasi</a>
                <a href="#daftar-akun" class="nav-link">Akun Terdaftar</a>
                <a href="<?= base_url('/') ?>" class="nav-link">Beranda Publik</a>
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

                <button type="button" id="btn-buka-modal" class="btn btn-primary header-add-btn">
                    <svg class="btn-icon-svg icon-plus" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                        <line x1="12" y1="5" x2="12" y2="19"></line>
                        <line x1="5" y1="12" x2="19" y2="12"></line>
                    </svg>
                    <span>Tambah Wilayah</span>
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
                <nav class="mobile-nav-links" aria-label="Navigasi admin seluler">
                    <a href="#ringkasan-admin">Ringkasan</a>
                    <a href="#kelola-wilayah">Kelola Wilayah</a>
                    <a href="#sinkronisasi-data">Sinkronisasi</a>
                    <a href="#daftar-akun">Akun Terdaftar</a>
                    <a href="<?= base_url('/') ?>">Beranda Publik</a>
                </nav>
                <div class="mobile-auth-row">
                    <button type="button" id="btn-buka-modal-mobile" class="btn btn-primary">Tambah Wilayah</button>
                    <form action="<?= base_url('logout') ?>" method="post" class="logout-form">
                        <button type="submit" class="btn btn-ghost">Keluar</button>
                    </form>
                </div>
            </div>
        </div>
    </header>

    <main id="konten-admin" tabindex="-1">
        <section id="ringkasan-admin" class="section-command" aria-labelledby="judul-admin">
            <div class="container">
                <div class="dash-top-row">
                    <div>
                        <span class="status-pill status-active-tag">Admin &middot; <?= esc($user['username'] ?? '') ?></span>
                        <h1 id="judul-admin" class="page-title dash-title">Dashboard Pengelola Wilayah</h1>
                        <p class="page-lead">
                            Halo, <strong><?= esc($user['nama'] ?? 'Admin') ?></strong>. Kelola daftar kabupaten dan kota Sumatera, jalankan sinkronisasi data cuaca serta gempa, dan pantau akun pengguna terdaftar.
                        </p>
                    </div>
                    <div class="command-actions">
                        <button type="button" id="btn-buka-modal-hero" class="btn btn-primary">Tambah Wilayah Baru</button>
                        <a href="<?= base_url('/') ?>" class="btn btn-secondary">Lihat Portal Publik</a>
                    </div>
                </div>

                <dl class="dash-stat-grid">
                    <div class="dash-stat-card">
                        <dt>Total Kabupaten &amp; Kota</dt>
                        <dd>
                            <span class="metric-num" id="admin-stat-kota"><?= (int) ($stats['total_kota'] ?? 0) ?></span>
                            <span class="metric-note" id="admin-stat-prov">
                                Aceh <?= (int) ($perProv['ACEH'] ?? 0) ?> &middot; Sumut <?= (int) ($perProv['SUMATERA UTARA'] ?? 0) ?> &middot; Sumbar <?= (int) ($perProv['SUMATERA BARAT'] ?? 0) ?>
                            </span>
                        </dd>
                    </div>
                    <div class="dash-stat-card">
                        <dt>Laporan Cuaca Tersimpan</dt>
                        <dd>
                            <span class="metric-num" id="admin-stat-cuaca"><?= (int) ($stats['total_rekam_cuaca'] ?? 0) ?></span>
                            <span class="metric-note" id="admin-stat-cuaca-kota"><?= (int) ($stats['kota_dengan_cuaca'] ?? 0) ?> daerah terpantau</span>
                        </dd>
                    </div>
                    <div class="dash-stat-card">
                        <dt>Catatan Gempa</dt>
                        <dd>
                            <span class="metric-num metric-seismic" id="admin-stat-gempa"><?= (int) ($stats['total_gempa'] ?? 0) ?></span>
                            <span class="metric-note"><?= (int) ($stats['gempa_dalam_cakupan'] ?? 0) ?> dalam radius pantauan</span>
                        </dd>
                    </div>
                    <div class="dash-stat-card">
                        <dt>Akun Terdaftar</dt>
                        <dd>
                            <span class="metric-num"><?= count($akunList) ?></span>
                            <span class="metric-note"><?= $totalAdmin ?> admin &middot; <?= $totalKonsumen ?> konsumen</span>
                        </dd>
                    </div>
                </dl>
            </div>
        </section>

        <div class="container feedback-container">
            <div id="status-aksi" class="action-feedback" role="status" aria-live="polite" aria-atomic="true" hidden></div>
        </div>

        <section id="kelola-wilayah" class="section-band" aria-labelledby="heading-kelola-wilayah">
            <div class="container">
                <div class="section-head">
                    <div>
                        <h2 id="heading-kelola-wilayah" class="section-title">Kelola Kabupaten &amp; Kota</h2>
                        <p class="section-desc">Menampilkan <strong id="admin-jumlah-hasil">0</strong> dari <strong id="admin-total-hasil">0</strong> wilayah terdaftar.</p>
                    </div>
                    <div class="catalog-tools">
                        <div class="catalog-search-wrap">
                            <label class="sr-only" for="admin-cari-kota">Cari nama, kode, atau provinsi</label>
                            <svg class="search-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <circle cx="11" cy="11" r="7"></circle>
                                <line x1="20" y1="20" x2="16.65" y2="16.65"></line>
                            </svg>
                            <input id="admin-cari-kota" type="search" class="search-input" placeholder="Cari nama daerah atau kode..." autocomplete="off">
                        </div>
                        <label class="sr-only" for="admin-filter-prov">Filter provinsi</label>
                        <select id="admin-filter-prov" class="select-control">
                            <option value="ALL">Semua Provinsi</option>
                            <option value="ACEH">ACEH</option>
                            <option value="SUMATERA UTARA">SUMATERA UTARA</option>
                            <option value="SUMATERA BARAT">SUMATERA BARAT</option>
                        </select>
                    </div>
                </div>

                <div class="table-scroll">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th scope="col">Kode</th>
                                <th scope="col">Kabupaten / Kota</th>
                                <th scope="col">Provinsi</th>
                                <th scope="col">Koordinat</th>
                                <th scope="col">Cuaca Terkini</th>
                                <th scope="col">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="admin-tbody-kota"></tbody>
                    </table>
                </div>

                <div class="catalog-pagination" id="admin-pager">
                    <span class="mono-meta" id="admin-info-halaman"></span>
                    <div class="pagination-btns">
                        <button type="button" id="admin-btn-prev" class="btn btn-ghost btn-sm">Sebelumnya</button>
                        <button type="button" id="admin-btn-next" class="btn btn-ghost btn-sm">Berikutnya</button>
                    </div>
                </div>
            </div>
        </section>

        <section id="sinkronisasi-data" class="section-band section-alt" aria-labelledby="heading-sinkron">
            <div class="container">
                <div class="section-head">
                    <div>
                        <h2 id="heading-sinkron" class="section-title">Sinkronisasi Layanan Data</h2>
                        <p class="section-desc">Jalankan penarikan data cuaca dan gempa terbaru atau kirim ulang daftar koordinat wilayah ke layanan mitra.</p>
                    </div>
                </div>

                <div class="compare-grid">
                    <article class="panel">
                        <div class="panel-header">
                            <h3 class="panel-kicker">Pembaruan Cuaca &amp; Gempa</h3>
                        </div>
                        <div class="panel-body">
                            <p class="section-desc">Tarik catatan suhu, curah hujan, dan aktivitas gempa terbaru dari layanan mitra dan simpan ke database.</p>
                        </div>
                        <div class="panel-footer">
                            <button type="button" id="btn-admin-perbarui" class="btn btn-primary btn-sm">
                                <span class="btn-spinner" aria-hidden="true" hidden></span>
                                <span class="btn-label">Perbarui Cuaca &amp; Gempa</span>
                            </button>
                        </div>
                    </article>

                    <article class="panel">
                        <div class="panel-header">
                            <h3 class="panel-kicker">Distribusi Koordinat Wilayah</h3>
                        </div>
                        <div class="panel-body">
                            <p class="section-desc">Kirim daftar seluruh kabupaten dan kota yang memiliki koordinat ke layanan cuaca agar stasiun pemantauan selalu mutakhir.</p>
                        </div>
                        <div class="panel-footer">
                            <button type="button" id="btn-admin-kirim-cuaca" class="btn btn-secondary btn-sm">
                                <span class="btn-spinner" aria-hidden="true" hidden></span>
                                <span class="btn-label">Kirim Daftar Wilayah ke Layanan Cuaca</span>
                            </button>
                        </div>
                    </article>
                </div>
            </div>
        </section>

        <section id="daftar-akun" class="section-band" aria-labelledby="heading-akun">
            <div class="container">
                <div class="section-head">
                    <div>
                        <h2 id="heading-akun" class="section-title">Daftar Akun Terdaftar</h2>
                        <p class="section-desc">Akun admin hanya dapat ditambahkan melalui database atau CLI server. Pendaftaran publik selalu berstatus konsumen.</p>
                    </div>
                </div>

                <div class="table-scroll">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th scope="col">Nama</th>
                                <th scope="col">Username</th>
                                <th scope="col">Email</th>
                                <th scope="col">Role</th>
                                <th scope="col">Login Terakhir</th>
                                <th scope="col">Status</th>
                                <th scope="col">Kelola</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($akunList as $akun): ?>
                                <tr>
                                    <td><strong><?= esc($akun['nama']) ?></strong></td>
                                    <td class="mono-val"><?= esc($akun['username']) ?></td>
                                    <td><?= esc($akun['email']) ?></td>
                                    <td>
                                        <span class="status-pill <?= $akun['role'] === 'admin' ? 'status-active-tag' : 'status-neutral' ?>">
                                            <?= $akun['role'] === 'admin' ? 'Admin' : 'Konsumen' ?>
                                        </span>
                                    </td>
                                    <td class="mono-meta"><?= esc($akun['last_login_at'] ?: 'Belum pernah') ?></td>
                                    <td>
                                        <span class="status-pill <?= $akun['aktif'] ? 'status-ok' : 'status-error' ?>" data-user-status="<?= (int) $akun['id'] ?>">
                                            <?= $akun['aktif'] ? 'Aktif' : 'Nonaktif' ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($akun['role'] !== 'admin'): ?>
                                            <button type="button" class="btn btn-ghost btn-sm" data-toggle-user="<?= (int) $akun['id'] ?>">
                                                <?= $akun['aktif'] ? 'Nonaktifkan' : 'Aktifkan' ?>
                                            </button>
                                        <?php else: ?>
                                            <span class="mono-meta">Terlindungi</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    </main>

    <footer class="site-footer">
        <div class="container footer-inner">
            <p class="footer-brand"><strong>WilayahSumatera</strong> &middot; Panel Pengelola</p>
            <p class="footer-meta">Masuk sebagai <?= esc($user['nama'] ?? '') ?> (<?= esc($user['username'] ?? '') ?>)</p>
        </div>
    </footer>

    <div id="modal-tambah-kota" class="modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="judul-modal-kota" hidden>
        <div class="modal-card">
            <div class="modal-header">
                <div>
                    <h2 id="judul-modal-kota" class="modal-title">Tambah Kabupaten / Kota</h2>
                    <p class="section-desc">Masukkan identitas wilayah beserta koordinat geografisnya.</p>
                </div>
                <button type="button" id="btn-tutup-modal" class="btn btn-ghost btn-icon btn-close-modal" aria-label="Tutup dialog tambah wilayah">
                    <svg class="icon-close" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <line x1="18" y1="6" x2="6" y2="18"></line>
                        <line x1="6" y1="6" x2="18" y2="18"></line>
                    </svg>
                </button>
            </div>

            <form id="form-tambah-kota" class="modal-form" novalidate>
                <div id="error-modal-umum" class="alert-banner alert-error" role="alert" hidden></div>

                <div class="field-row">
                    <div class="field-group">
                        <label for="input-kode">Kode Wilayah</label>
                        <input id="input-kode" name="kode" type="text" maxlength="10" class="text-input mono-val" placeholder="Contoh: 1299" aria-describedby="err-kode" required>
                        <span class="field-error" id="err-kode" role="alert"></span>
                    </div>
                    <div class="field-group">
                        <label for="input-provinsi">Provinsi</label>
                        <select id="input-provinsi" name="provinsi" class="select-control" aria-describedby="err-provinsi" required>
                            <option value="ACEH">ACEH</option>
                            <option value="SUMATERA UTARA" selected>SUMATERA UTARA</option>
                            <option value="SUMATERA BARAT">SUMATERA BARAT</option>
                        </select>
                        <span class="field-error" id="err-provinsi" role="alert"></span>
                    </div>
                </div>

                <div class="field-group">
                    <label for="input-nama">Nama Kabupaten / Kota</label>
                    <input id="input-nama" name="nama" type="text" maxlength="100" class="text-input" placeholder="Contoh: KOTA MEDAN BARU" aria-describedby="err-nama" required>
                    <span class="field-error" id="err-nama" role="alert"></span>
                </div>

                <div class="field-row">
                    <div class="field-group">
                        <label for="input-lat">Garis Lintang (Latitude)</label>
                        <input id="input-lat" name="latitude" type="number" step="0.0001" class="text-input mono-val" placeholder="Contoh: 3.5952" aria-describedby="err-latitude" required>
                        <span class="field-error" id="err-latitude" role="alert"></span>
                    </div>
                    <div class="field-group">
                        <label for="input-lon">Garis Bujur (Longitude)</label>
                        <input id="input-lon" name="longitude" type="number" step="0.0001" class="text-input mono-val" placeholder="Contoh: 98.6722" aria-describedby="err-longitude" required>
                        <span class="field-error" id="err-longitude" role="alert"></span>
                    </div>
                </div>

                <div class="modal-actions">
                    <button type="button" id="btn-batal-modal" class="btn btn-ghost">Batal</button>
                    <button type="submit" id="btn-simpan-kota" class="btn btn-primary">
                        <span class="btn-spinner" aria-hidden="true" hidden></span>
                        <span class="btn-label">Simpan Wilayah</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script id="admin-snapshot" type="application/json"><?= $jsonInit ?></script>
    <script>
        window.WILAYAH_BASE_URL = <?= json_encode(rtrim(base_url('/'), '/')) ?>;
    </script>
    <script src="<?= base_url('assets/js/admin.js?v=1') ?>" defer></script>
</body>
</html>

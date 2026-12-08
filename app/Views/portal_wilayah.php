<?php
/** @var array<string, mixed> $snapshot */
$statusLayanan = $snapshot['status_layanan'];
$stats         = $snapshot['statistik'];
$adminInfo     = $snapshot['admin'] ?? ['logged_in' => false, 'username' => null, 'nama' => null];
$isAdmin       = ! empty($adminInfo['logged_in']);
$batasKm       = (int) ($snapshot['batas_km'] ?? 500);
$perProv       = $stats['per_provinsi'] ?? [];
$jsonAwal      = json_encode($snapshot, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
?>
<!DOCTYPE html>
<html lang="id" data-theme="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>WilayahSumatera | Informasi Wilayah, Cuaca &amp; Gempa</title>
    <meta name="description" content="Portal informasi kabupaten dan kota di Aceh, Sumatera Utara, dan Sumatera Barat lengkap dengan peta sebaran, kondisi cuaca terkini, dan catatan gempa.">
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
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" media="print" onload="this.media='all'">
    <noscript><link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"></noscript>
    <link rel="stylesheet" href="<?= base_url('assets/css/wilayah.css?v=8') ?>">
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" defer></script>
</head>
<body>
    <a href="#konten-utama" class="skip-link">Langsung ke konten utama</a>

    <header class="site-header" id="site-header">
        <div class="container header-inner">
            <a class="brand" href="#konten-utama">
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

            <div class="header-search">
                <label class="sr-only" for="cari-global">Cari kabupaten, kota, kode wilayah, atau provinsi</label>
                <svg class="search-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <circle cx="11" cy="11" r="7"></circle>
                    <line x1="20" y1="20" x2="16.65" y2="16.65"></line>
                </svg>
                <input id="cari-global" type="search" class="search-input" placeholder="Cari kabupaten, kota, atau kode wilayah..." autocomplete="off">
                <button type="button" id="btn-clear-cari-global" class="search-clear" aria-label="Hapus kata pencarian" hidden>
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                        <line x1="18" y1="6" x2="6" y2="18"></line>
                        <line x1="6" y1="6" x2="18" y2="18"></line>
                    </svg>
                </button>
            </div>

            <nav class="primary-nav" aria-label="Navigasi utama">
                <a href="#peta-wilayah" class="nav-link" data-nav-target="peta-wilayah">Peta Wilayah</a>
                <a href="#pantauan-terpadu" class="nav-link" data-nav-target="pantauan-terpadu">Pantauan</a>
                <a href="#komparasi-wilayah" class="nav-link" data-nav-target="komparasi-wilayah">Komparasi</a>
                <a href="#katalog-wilayah" class="nav-link" data-nav-target="katalog-wilayah">Katalog Daerah</a>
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

                <button type="button" id="btn-masuk-admin" class="btn btn-secondary header-admin-btn"<?= $isAdmin ? ' hidden' : '' ?>>
                    <svg class="btn-icon-svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <rect x="4" y="11" width="16" height="10" rx="2"></rect>
                        <path d="M8 11V7a4 4 0 0 1 8 0v4"></path>
                    </svg>
                    <span>Masuk Admin</span>
                </button>

                <button type="button" id="btn-buka-modal" class="btn btn-primary header-add-btn"<?= $isAdmin ? '' : ' hidden' ?>>
                    <svg class="btn-icon-svg icon-plus" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                        <line x1="12" y1="5" x2="12" y2="19"></line>
                        <line x1="5" y1="12" x2="19" y2="12"></line>
                    </svg>
                    <span>Tambah Wilayah</span>
                </button>

                <button type="button" id="btn-keluar-admin" class="btn btn-ghost header-logout-btn"<?= $isAdmin ? '' : ' hidden' ?> aria-label="Keluar dari mode admin">
                    <svg class="btn-icon-svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                        <polyline points="16 17 21 12 16 7"></polyline>
                        <line x1="21" y1="12" x2="9" y2="12"></line>
                    </svg>
                    <span>Keluar</span>
                </button>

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
                <div class="mobile-search-wrap">
                    <label class="sr-only" for="cari-mobile">Cari wilayah</label>
                    <svg class="search-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <circle cx="11" cy="11" r="7"></circle>
                        <line x1="20" y1="20" x2="16.65" y2="16.65"></line>
                    </svg>
                    <input id="cari-mobile" type="search" class="search-input" placeholder="Cari nama kabupaten/kota atau kode..." autocomplete="off">
                </div>
                <nav class="mobile-nav-links" aria-label="Navigasi perangkat seluler">
                    <a href="#peta-wilayah" data-nav-target="peta-wilayah">Peta Wilayah</a>
                    <a href="#pantauan-terpadu" data-nav-target="pantauan-terpadu">Pantauan</a>
                    <a href="#komparasi-wilayah" data-nav-target="komparasi-wilayah">Komparasi</a>
                    <a href="#katalog-wilayah" data-nav-target="katalog-wilayah">Katalog Daerah</a>
                </nav>
                <div id="mobile-admin-bar" class="mobile-admin-bar"<?= $isAdmin ? '' : ' hidden' ?>>
                    <span class="status-pill status-active-tag">
                        <span class="status-dot" aria-hidden="true"></span>
                        <span id="mobile-admin-label">Admin: <?= esc($adminInfo['username'] ?? '') ?></span>
                    </span>
                </div>
                <button type="button" id="btn-masuk-admin-mobile" class="btn btn-secondary mobile-admin-btn"<?= $isAdmin ? ' hidden' : '' ?>>
                    <svg class="btn-icon-svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <rect x="4" y="11" width="16" height="10" rx="2"></rect>
                        <path d="M8 11V7a4 4 0 0 1 8 0v4"></path>
                    </svg>
                    <span>Masuk Admin</span>
                </button>
                <button type="button" id="btn-buka-modal-mobile" class="btn btn-primary mobile-add-btn"<?= $isAdmin ? '' : ' hidden' ?>>
                    <svg class="btn-icon-svg icon-plus" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                        <line x1="12" y1="5" x2="12" y2="19"></line>
                        <line x1="5" y1="12" x2="19" y2="12"></line>
                    </svg>
                    <span>Tambah Wilayah Baru</span>
                </button>
                <button type="button" id="btn-keluar-admin-mobile" class="btn btn-ghost mobile-logout-btn"<?= $isAdmin ? '' : ' hidden' ?>>
                    <span>Keluar Mode Admin</span>
                </button>
            </div>
        </div>
    </header>

    <main id="konten-utama" tabindex="-1">
        <section class="section-command" aria-labelledby="judul-halaman">
            <div class="container command-grid">
                <div class="command-intro">
                    <h1 id="judul-halaman" class="page-title">Portal Wilayah Sumatera</h1>
                    <p class="page-lead">
                        Pantau informasi kabupaten dan kota di Aceh, Sumatera Utara, dan Sumatera Barat lengkap dengan sebaran koordinat, kondisi cuaca terbaru, dan catatan gempa di sekitarnya.
                    </p>
                    <div class="command-actions">
                        <button type="button" id="btn-perbarui-data" class="btn btn-primary">
                            <svg class="btn-icon-svg icon-refresh" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path d="M21 12a9 9 0 0 0-9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"></path>
                                <path d="M3 3v5h5"></path>
                                <path d="M3 12a9 9 0 0 0 9 9 9.75 9.75 0 0 0 6.74-2.74L21 16"></path>
                                <path d="M16 16h5v5"></path>
                            </svg>
                            <span class="btn-label">Perbarui Data Terkini</span>
                        </button>
                        <a href="#katalog-wilayah" class="btn btn-secondary">
                            Jelajahi Katalog Daerah
                        </a>
                    </div>
                </div>

                <aside class="telemetry-panel" id="panel-ringkasan-utama" aria-label="Ringkasan cakupan wilayah">
                    <div class="db-status-row">
                        <span class="status-pill <?= $statusLayanan['siap'] ? 'status-ok' : 'status-error' ?>" id="badge-status-layanan">
                            <span class="status-dot" aria-hidden="true"></span>
                            <span id="teks-status-layanan"><?= $statusLayanan['siap'] ? 'Pantauan Aktif' : 'Data Belum Tersedia' ?></span>
                        </span>
                        <span class="mono-meta" id="teks-cakupan-header">Aceh, Sumut &amp; Sumbar</span>
                        <span class="status-pill status-active-tag" id="badge-mode-admin"<?= $isAdmin ? '' : ' hidden' ?>>
                            <span class="status-dot" aria-hidden="true"></span>
                            <span id="teks-mode-admin">Admin: <?= esc($adminInfo['username'] ?? '') ?></span>
                        </span>
                    </div>

                    <?php if (! $statusLayanan['siap']): ?>
                        <div class="alert-banner alert-error" role="alert">
                            <?= esc($statusLayanan['pesan']) ?>
                        </div>
                    <?php endif; ?>

                    <dl class="telemetry-metrics">
                        <div class="metric-primary">
                            <dt>Kabupaten &amp; Kota</dt>
                            <dd>
                                <span class="metric-num" id="stat-total-kota"><?= (int) $stats['total_kota'] ?></span>
                                <span class="metric-note" id="stat-rincian-prov">
                                    Aceh <?= (int) ($perProv['ACEH'] ?? 0) ?> &middot; Sumut <?= (int) ($perProv['SUMATERA UTARA'] ?? 0) ?> &middot; Sumbar <?= (int) ($perProv['SUMATERA BARAT'] ?? 0) ?>
                                </span>
                            </dd>
                        </div>
                        <div class="metric-item">
                            <dt>Laporan Cuaca</dt>
                            <dd>
                                <span class="metric-num" id="stat-total-cuaca"><?= (int) $stats['total_rekam_cuaca'] ?></span>
                                <span class="metric-note" id="stat-kota-cuaca"><?= (int) $stats['kota_dengan_cuaca'] ?> daerah terpantau</span>
                            </dd>
                        </div>
                        <div class="metric-item">
                            <dt>Catatan Gempa</dt>
                            <dd>
                                <span class="metric-num metric-seismic" id="stat-total-gempa"><?= (int) $stats['total_gempa'] ?></span>
                                <span class="metric-note" id="stat-cakupan-gempa">
                                    <?= (int) $stats['gempa_dalam_cakupan'] ?> dalam radius <?= $batasKm ?> km
                                </span>
                            </dd>
                        </div>
                    </dl>
                </aside>
            </div>
        </section>

        <div class="container feedback-container">
            <div id="status-aksi" class="action-feedback" role="status" aria-live="polite" aria-atomic="true" hidden></div>
        </div>

        <section id="peta-wilayah" class="section-band" aria-labelledby="heading-peta">
            <div class="container">
                <div class="section-head">
                    <div>
                        <h2 id="heading-peta" class="section-title">Peta Interaktif Wilayah Sumatera</h2>
                        <p class="section-desc">Pilih provinsi atau klik titik lokasi pada peta untuk melihat kondisi cuaca terkini dan jarak dari episenter gempa.</p>
                    </div>
                    <div class="filter-bar" role="group" aria-label="Filter provinsi pada peta">
                        <button type="button" class="chip chip-active" data-prov-filter="ALL" aria-pressed="true">
                            Semua (<span id="count-all"><?= (int) $stats['total_kota'] ?></span>)
                        </button>
                        <button type="button" class="chip" data-prov-filter="ACEH" aria-pressed="false">
                            Aceh (<span id="count-aceh"><?= (int) ($perProv['ACEH'] ?? 0) ?></span>)
                        </button>
                        <button type="button" class="chip" data-prov-filter="SUMATERA UTARA" aria-pressed="false">
                            Sumut (<span id="count-sumut"><?= (int) ($perProv['SUMATERA UTARA'] ?? 0) ?></span>)
                        </button>
                        <button type="button" class="chip" data-prov-filter="SUMATERA BARAT" aria-pressed="false">
                            Sumbar (<span id="count-sumbar"><?= (int) ($perProv['SUMATERA BARAT'] ?? 0) ?></span>)
                        </button>
                    </div>
                </div>

                <div class="map-shell">
                    <div class="map-toolbar">
                        <div class="map-focus-info">
                            <span class="mono-label">Lokasi dipilih:</span>
                            <strong id="peta-fokus-nama">Memuat data wilayah...</strong>
                            <span class="code-chip" id="peta-fokus-koordinat">-</span>
                        </div>
                        <div class="map-legend">
                            <span class="legend-item"><span class="legend-swatch swatch-city" aria-hidden="true"></span>Wilayah</span>
                            <span class="legend-item"><span class="legend-swatch swatch-weather" aria-hidden="true"></span>Ada Info Cuaca</span>
                            <span class="legend-item"><span class="legend-swatch swatch-quake" aria-hidden="true"></span>Titik Gempa</span>
                            <div class="view-switch" role="group" aria-label="Jenis lapisan peta">
                                <button type="button" id="btn-layer-peta" class="chip chip-active" aria-pressed="true">Peta</button>
                                <button type="button" id="btn-layer-satelit" class="chip" aria-pressed="false">Satelit</button>
                            </div>
                            <label class="toggle-inline" for="cek-radius-cakupan">
                                <input id="cek-radius-cakupan" type="checkbox" checked>
                                <span>Radius &amp; Garis Jarak</span>
                            </label>
                        </div>
                    </div>

                    <div class="map-stage">
                        <div id="peta-leaflet" class="map-canvas" role="region" aria-label="Peta interaktif kabupaten dan kota Sumatera"></div>
                        <div id="peta-svg-fallback" class="map-fallback" hidden></div>

                        <div class="map-hud" aria-label="Kontrol peta">
                            <button type="button" id="btn-zoom-in" class="hud-btn" aria-label="Perbesar peta" title="Perbesar peta">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                    <line x1="12" y1="5" x2="12" y2="19"></line>
                                    <line x1="5" y1="12" x2="19" y2="12"></line>
                                </svg>
                            </button>
                            <button type="button" id="btn-zoom-out" class="hud-btn" aria-label="Perkecil peta" title="Perkecil peta">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                    <line x1="5" y1="12" x2="19" y2="12"></line>
                                </svg>
                            </button>
                            <button type="button" id="btn-reset-peta" class="hud-btn" aria-label="Kembalikan fokus ke Sumatera" title="Reset fokus Sumatera">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <circle cx="12" cy="12" r="3"></circle>
                                    <path d="M12 2v3M12 19v3M2 12h3M19 12h3"></path>
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section id="pantauan-terpadu" class="section-band section-alt" aria-labelledby="heading-pantauan">
            <div class="container">
                <div class="section-head">
                    <div>
                        <h2 id="heading-pantauan" class="section-title">Pantauan Wilayah Terpilih</h2>
                        <p class="section-desc">Ringkasan profil geografis, laporan cuaca terbaru, serta catatan aktivitas gempa di sekitar daerah yang dipilih.</p>
                    </div>
                    <div class="selector-inline">
                        <label for="pilih-kota-detail" class="mono-label">Pilih daerah:</label>
                        <select id="pilih-kota-detail" class="select-control"></select>
                    </div>
                </div>

                <div class="inspector-grid" id="grid-pantauan">
                    <article class="panel panel-dominant" aria-labelledby="panel-induk-judul">
                        <div class="panel-header">
                            <h3 id="panel-induk-judul" class="panel-kicker">Profil Wilayah</h3>
                            <span class="code-chip" id="detail-kode">Kode -</span>
                        </div>
                        <div class="panel-body">
                            <p class="province-label" id="detail-provinsi">-</p>
                            <h3 class="detail-name" id="detail-nama">Pilih wilayah dari peta atau katalog</h3>

                            <dl class="detail-facts detail-facts-ledger">
                                <div class="fact-box">
                                    <dt>Garis Lintang</dt>
                                    <dd class="mono-val" id="detail-lat">-</dd>
                                </div>
                                <div class="fact-box">
                                    <dt>Garis Bujur</dt>
                                    <dd class="mono-val" id="detail-lon">-</dd>
                                </div>
                                <div class="fact-box">
                                    <dt>Provinsi</dt>
                                    <dd id="detail-prov-box">-</dd>
                                </div>
                                <div class="fact-box">
                                    <dt>Terakhir Diperbarui</dt>
                                    <dd class="mono-val" id="detail-created">-</dd>
                                </div>
                            </dl>
                        </div>
                        <div class="panel-footer">
                            <button type="button" id="btn-set-komparasi-a" class="btn btn-secondary btn-sm">Bandingkan sbg A</button>
                            <button type="button" id="btn-set-komparasi-b" class="btn btn-ghost btn-sm">Bandingkan sbg B</button>
                            <button type="button" id="btn-hapus-kota-aktif" class="btn btn-danger-ghost btn-sm"<?= $isAdmin ? '' : ' hidden' ?>>Hapus</button>
                        </div>
                    </article>

                    <article class="panel" aria-labelledby="panel-cuaca-judul">
                        <div class="panel-header">
                            <h3 id="panel-cuaca-judul" class="panel-kicker">Cuaca Terkini</h3>
                            <span class="status-pill status-neutral" id="cuaca-status-badge">Menunggu</span>
                        </div>
                        <div class="panel-body" id="konten-cuaca-detail"></div>
                        <div class="panel-footer panel-footer-meta">
                            <span>Laporan pengamatan cuaca</span>
                            <span class="mono-meta" id="cuaca-waktu-terima">-</span>
                        </div>
                    </article>

                    <article class="panel" aria-labelledby="panel-gempa-judul">
                        <div class="panel-header">
                            <h3 id="panel-gempa-judul" class="panel-kicker">Aktivitas Gempa Terdekat</h3>
                            <span class="status-pill status-neutral" id="gempa-status-badge">Menunggu</span>
                        </div>
                        <div class="panel-body" id="konten-gempa-detail"></div>
                        <div class="panel-footer panel-footer-meta">
                            <span>Radius pantauan: &le; <?= $batasKm ?> km</span>
                            <span class="mono-meta" id="gempa-waktu-terima">-</span>
                        </div>
                    </article>
                </div>

                <div class="ringkasan-block">
                    <div class="subhead-row">
                        <div>
                            <h3 class="subsection-title">Catatan Kejadian Gempa Terkini</h3>
                            <p class="section-desc">Daftar kejadian gempa beserta jaraknya terhadap kabupaten atau kota terdekat di Sumatera dan kondisi cuaca saat itu.</p>
                        </div>
                    </div>
                    <div class="table-scroll">
                        <table class="data-table" id="tabel-ringkasan">
                            <thead>
                                <tr>
                                    <th scope="col">Waktu &amp; Lokasi Episenter</th>
                                    <th scope="col">Magnitudo</th>
                                    <th scope="col">Wilayah Terdekat</th>
                                    <th scope="col">Jarak</th>
                                    <th scope="col">Cuaca Sekitar</th>
                                    <th scope="col">Status Radius</th>
                                    <th scope="col">Peta</th>
                                </tr>
                            </thead>
                            <tbody id="tbody-ringkasan"></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </section>

        <section id="komparasi-wilayah" class="section-band" aria-labelledby="heading-komparasi">
            <div class="container">
                <div class="section-head">
                    <div>
                        <h2 id="heading-komparasi" class="section-title">Komparasi Dua Wilayah</h2>
                        <p class="section-desc">Bandingkan lokasi geografis, jarak antar daerah, suhu, curah hujan, dan jarak terhadap gempa terdekat secara berdampingan.</p>
                    </div>
                    <div class="compare-controls">
                        <div class="compare-select-group">
                            <label for="pilih-komparasi-a" class="mono-label label-a">Wilayah A</label>
                            <select id="pilih-komparasi-a" class="select-control"></select>
                        </div>
                        <button type="button" id="btn-tukar-komparasi" class="btn btn-ghost btn-swap" aria-label="Tukar Wilayah A dan Wilayah B">
                            <svg class="icon-swap" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <polyline points="17 1 21 5 17 9"></polyline>
                                <path d="M3 11V9a4 4 0 0 1 4-4h14"></path>
                                <polyline points="7 23 3 19 7 15"></polyline>
                                <path d="M21 13v2a4 4 0 0 1-4 4H3"></path>
                            </svg>
                            <span>Tukar</span>
                        </button>
                        <div class="compare-select-group">
                            <label for="pilih-komparasi-b" class="mono-label label-b">Wilayah B</label>
                            <select id="pilih-komparasi-b" class="select-control"></select>
                        </div>
                    </div>
                </div>

                <div class="compare-grid">
                    <article class="panel compare-card compare-card-a" id="kartu-komparasi-a" aria-label="Detail Wilayah A"></article>
                    <article class="panel compare-card compare-card-b" id="kartu-komparasi-b" aria-label="Detail Wilayah B"></article>
                </div>

                <div class="delta-strip" id="matriks-selisih" aria-label="Ringkasan selisih dua wilayah"></div>
            </div>
        </section>

        <section id="katalog-wilayah" class="section-band section-alt" aria-labelledby="heading-katalog">
            <div class="container">
                <div class="section-head">
                    <div>
                        <h2 id="heading-katalog" class="section-title">Katalog Kabupaten &amp; Kota</h2>
                        <p class="section-desc">Menampilkan <strong id="jumlah-hasil-katalog">0</strong> dari <strong id="total-hasil-katalog">0</strong> kabupaten dan kota di Sumatera.</p>
                    </div>
                    <div class="catalog-tools">
                        <div class="catalog-search-wrap">
                            <label class="sr-only" for="filter-katalog">Filter nama atau kode wilayah</label>
                            <svg class="search-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <circle cx="11" cy="11" r="7"></circle>
                                <line x1="20" y1="20" x2="16.65" y2="16.65"></line>
                            </svg>
                            <input id="filter-katalog" type="search" class="search-input" placeholder="Cari nama daerah, kode, atau provinsi..." autocomplete="off">
                            <button type="button" id="btn-clear-filter-katalog" class="search-clear" aria-label="Hapus filter pencarian" hidden>
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                    <line x1="18" y1="6" x2="6" y2="18"></line>
                                    <line x1="6" y1="6" x2="18" y2="18"></line>
                                </svg>
                            </button>
                        </div>
                        <label class="sr-only" for="filter-status-data">Filter kondisi laporan</label>
                        <select id="filter-status-data" class="select-control">
                            <option value="all">Semua Wilayah</option>
                            <option value="weather">Memiliki Info Cuaca</option>
                            <option value="quake">Dekat Titik Gempa</option>
                            <option value="no_weather">Belum Ada Info Cuaca</option>
                        </select>
                        <div class="view-switch" role="group" aria-label="Mode tampilan katalog">
                            <button type="button" id="btn-view-kartu" class="chip chip-active" aria-pressed="true">Kartu</button>
                            <button type="button" id="btn-view-tabel" class="chip" aria-pressed="false">Tabel</button>
                        </div>
                    </div>
                </div>

                <div id="wadah-kartu-katalog" class="catalog-grid"></div>

                <div id="wadah-tabel-katalog" class="table-scroll" hidden>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th scope="col">Kode</th>
                                <th scope="col">Kabupaten / Kota</th>
                                <th scope="col">Provinsi</th>
                                <th scope="col">Koordinat</th>
                                <th scope="col">Cuaca Terkini</th>
                                <th scope="col">Gempa Terdekat</th>
                                <th scope="col">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="tbody-katalog"></tbody>
                    </table>
                </div>

                <div id="katalog-kosong" class="empty-box" hidden>
                    <p class="empty-title">Tidak ada wilayah yang cocok dengan pencarian Anda.</p>
                    <p class="empty-desc">Coba kata kunci lain atau ubah pilihan provinsi untuk melihat seluruh wilayah.</p>
                    <button type="button" id="btn-reset-filter" class="btn btn-secondary">Tampilkan Semua Wilayah</button>
                </div>

                <div class="catalog-pagination" id="nav-halaman-katalog">
                    <span class="mono-meta" id="info-halaman-katalog"></span>
                    <div class="pagination-btns">
                        <button type="button" id="btn-hal-sebelumnya" class="btn btn-ghost btn-sm">Sebelumnya</button>
                        <button type="button" id="btn-hal-berikutnya" class="btn btn-ghost btn-sm">Berikutnya</button>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <footer class="site-footer">
        <div class="container footer-inner">
            <p class="footer-brand">
                <strong>WilayahSumatera</strong> &middot; Portal Informasi Wilayah, Cuaca, dan Pemantauan Gempa
            </p>
            <p class="footer-meta">
                Cakupan Aceh, Sumatera Utara, dan Sumatera Barat
            </p>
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

    <div id="modal-login-admin" class="modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="judul-modal-login" hidden>
        <div class="modal-card modal-card-sm">
            <div class="modal-header">
                <div>
                    <h2 id="judul-modal-login" class="modal-title">Masuk Pengurus</h2>
                    <p class="section-desc">Khusus admin terdaftar untuk menambah atau menghapus data wilayah.</p>
                </div>
                <button type="button" id="btn-tutup-login" class="btn btn-ghost btn-icon btn-close-modal" aria-label="Tutup dialog masuk admin">
                    <svg class="icon-close" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <line x1="18" y1="6" x2="6" y2="18"></line>
                        <line x1="6" y1="6" x2="18" y2="18"></line>
                    </svg>
                </button>
            </div>

            <form id="form-login-admin" class="modal-form" novalidate>
                <div id="error-login-umum" class="alert-banner alert-error" role="alert" hidden></div>

                <div class="field-group">
                    <label for="login-username">Username</label>
                    <input id="login-username" name="username" type="text" maxlength="50" class="text-input" placeholder="Masukkan username admin" autocomplete="username" aria-describedby="err-login-username" required>
                    <span class="field-error" id="err-login-username" role="alert"></span>
                </div>

                <div class="field-group">
                    <label for="login-password">Kata Sandi</label>
                    <div class="password-input-wrap">
                        <input id="login-password" name="password" type="password" maxlength="100" class="text-input" placeholder="Masukkan kata sandi" autocomplete="current-password" aria-describedby="err-login-password" required>
                        <button type="button" id="btn-toggle-password" class="password-toggle" aria-label="Tampilkan kata sandi" aria-pressed="false">
                            <svg id="ikon-pass-lihat" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                            </svg>
                            <svg id="ikon-pass-sembunyi" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" hidden>
                                <path d="M17.94 17.94A10.94 10.94 0 0 1 12 19c-7 0-11-7-11-7a21.77 21.77 0 0 1 5.06-5.94"></path>
                                <path d="M9.9 4.24A10.94 10.94 0 0 1 12 5c7 0 11 7 11 7a21.8 21.8 0 0 1-3.17 4.49"></path>
                                <line x1="1" y1="1" x2="23" y2="23"></line>
                            </svg>
                        </button>
                    </div>
                    <span class="field-error" id="err-login-password" role="alert"></span>
                </div>

                <p class="auth-note">Akun pengurus hanya didaftarkan oleh pengelola sistem. Pengunjung umum dapat memantau peta, cuaca, dan gempa tanpa masuk.</p>

                <div class="modal-actions">
                    <button type="button" id="btn-batal-login" class="btn btn-ghost">Batal</button>
                    <button type="submit" id="btn-submit-login" class="btn btn-primary">
                        <span class="btn-spinner" aria-hidden="true" hidden></span>
                        <span class="btn-label">Masuk</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script id="initial-snapshot" type="application/json"><?= $jsonAwal ?></script>
    <script>
        window.WILAYAH_BASE_URL = <?= json_encode(rtrim(base_url('/'), '/')) ?>;
    </script>
    <script src="<?= base_url('assets/js/wilayah.js?v=6') ?>" defer></script>
</body>
</html>

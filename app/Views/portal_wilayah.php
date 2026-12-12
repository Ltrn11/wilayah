<?php
/** @var array<string, mixed> $snapshot */
$statusLayanan = $snapshot['status_layanan'];
$stats         = $snapshot['statistik'];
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
    <link rel="icon" type="image/svg+xml" href="<?= base_url('favicon.svg?v=1') ?>">
    <link rel="shortcut icon" href="<?= base_url('favicon.ico?v=2') ?>">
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
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" media="print" onload="this.media='all'">
    <noscript><link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"></noscript>
    <link rel="stylesheet" href="<?= base_url('assets/css/wilayah.css?v=21') ?>">
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" defer></script>
</head>
<body>
    <a href="#konten-utama" class="skip-link">Langsung ke konten utama</a>

    <header class="site-header" id="site-header">
        <div class="container header-inner">
            <a class="brand" href="#peta" data-view-link="peta">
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
                <input id="cari-global" type="search" class="search-input" placeholder="Cari daerah atau kode..." autocomplete="off">
                <button type="button" id="btn-clear-cari-global" class="search-clear" aria-label="Hapus kata pencarian" hidden>
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                        <line x1="18" y1="6" x2="6" y2="18"></line>
                        <line x1="6" y1="6" x2="18" y2="18"></line>
                    </svg>
                </button>
            </div>

            <nav class="primary-nav" aria-label="Navigasi utama">
                <a href="#peta" class="nav-link is-active" data-nav-target="peta" aria-current="page">Peta Wilayah</a>
                <a href="#pantauan" class="nav-link" data-nav-target="pantauan">Pantauan</a>
                <a href="#komparasi" class="nav-link" data-nav-target="komparasi">Komparasi</a>
                <a href="#katalog" class="nav-link" data-nav-target="katalog">Katalog Daerah</a>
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

        <nav class="mobile-view-tabs" aria-label="Pilihan halaman">
            <div class="container mobile-view-tabs-inner">
                <a href="#peta" class="mobile-tab-link is-active" data-nav-target="peta" aria-current="page">Peta</a>
                <a href="#pantauan" class="mobile-tab-link" data-nav-target="pantauan">Pantauan</a>
                <a href="#komparasi" class="mobile-tab-link" data-nav-target="komparasi">Komparasi</a>
                <a href="#katalog" class="mobile-tab-link" data-nav-target="katalog">Katalog</a>
            </div>
        </nav>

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
                    <a href="#peta" data-nav-target="peta">Peta Wilayah</a>
                    <a href="#pantauan" data-nav-target="pantauan">Pantauan</a>
                    <a href="#komparasi" data-nav-target="komparasi">Komparasi</a>
                    <a href="#katalog" data-nav-target="katalog">Katalog Daerah</a>
                </nav>
            </div>
        </div>
    </header>

    <main id="konten-utama" tabindex="-1">
        <div class="container feedback-container">
            <div id="status-aksi" class="action-feedback" role="status" aria-live="polite" aria-atomic="true" hidden></div>
        </div>

        <div class="portal-view" data-view="peta">
            <section class="section-command" aria-labelledby="judul-halaman">
                <svg class="hero-topo-motif" viewBox="0 0 640 320" fill="none" aria-hidden="true" focusable="false">
                    <path d="M54 310 C 122 252, 198 242, 266 196 C 338 148, 392 94, 488 64 C 546 46, 594 34, 640 16" stroke="currentColor" stroke-width="1.2" opacity="0.65"/>
                    <path d="M112 320 C 176 268, 246 254, 314 210 C 384 164, 444 114, 536 86 C 578 72, 612 62, 644 48" stroke="currentColor" stroke-width="1.15" opacity="0.55"/>
                    <path d="M174 322 C 234 276, 302 262, 366 222 C 430 182, 492 138, 578 112 C 606 104, 628 96, 650 86" stroke="currentColor" stroke-width="1.1" opacity="0.48"/>
                    <path d="M242 324 C 296 286, 358 274, 418 238 C 478 202, 538 164, 616 142" stroke="currentColor" stroke-width="1" opacity="0.4"/>
                    <ellipse cx="478" cy="148" rx="92" ry="44" transform="rotate(-18 478 148)" stroke="currentColor" stroke-width="1.15" opacity="0.5"/>
                    <ellipse cx="478" cy="148" rx="56" ry="26" transform="rotate(-18 478 148)" stroke="currentColor" stroke-width="1.05" opacity="0.45"/>
                    <ellipse cx="478" cy="148" rx="24" ry="11" transform="rotate(-18 478 148)" stroke="currentColor" stroke-width="1" opacity="0.4"/>
                    <circle cx="478" cy="148" r="2.8" fill="currentColor" opacity="0.65"/>
                </svg>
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
                            <a href="#katalog" class="btn btn-secondary" data-view-link="katalog">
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
                            <span class="mono-meta">Aceh, Sumatera Utara &amp; Sumatera Barat</span>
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
                                        Aceh <?= (int) ($perProv['ACEH'] ?? 0) ?> &middot; Sumatera Utara <?= (int) ($perProv['SUMATERA UTARA'] ?? 0) ?> &middot; Sumatera Barat <?= (int) ($perProv['SUMATERA BARAT'] ?? 0) ?>
                                    </span>
                                    <?php
                                        $totKota   = max(1, (int) ($stats['total_kota'] ?? 1));
                                        $pctAceh   = round(((int) ($perProv['ACEH'] ?? 0) / $totKota) * 100, 1);
                                        $pctSumut  = round(((int) ($perProv['SUMATERA UTARA'] ?? 0) / $totKota) * 100, 1);
                                        $pctSumbar = max(0, round(100 - $pctAceh - $pctSumut, 1));
                                    ?>
                                    <div class="prov-distribution" role="group" aria-label="Proporsi kabupaten dan kota per provinsi">
                                        <button type="button" id="prov-bar-aceh" class="prov-seg prov-seg-aceh" data-prov-bar="ACEH" aria-pressed="false" style="width: <?= $pctAceh ?>%" title="Aceh: <?= (int) ($perProv['ACEH'] ?? 0) ?> daerah (klik untuk filter peta)" aria-label="Filter peta ke Aceh, <?= (int) ($perProv['ACEH'] ?? 0) ?> daerah"></button>
                                        <button type="button" id="prov-bar-sumut" class="prov-seg prov-seg-sumut" data-prov-bar="SUMATERA UTARA" aria-pressed="false" style="width: <?= $pctSumut ?>%" title="Sumatera Utara: <?= (int) ($perProv['SUMATERA UTARA'] ?? 0) ?> daerah (klik untuk filter peta)" aria-label="Filter peta ke Sumatera Utara, <?= (int) ($perProv['SUMATERA UTARA'] ?? 0) ?> daerah"></button>
                                        <button type="button" id="prov-bar-sumbar" class="prov-seg prov-seg-sumbar" data-prov-bar="SUMATERA BARAT" aria-pressed="false" style="width: <?= $pctSumbar ?>%" title="Sumatera Barat: <?= (int) ($perProv['SUMATERA BARAT'] ?? 0) ?> daerah (klik untuk filter peta)" aria-label="Filter peta ke Sumatera Barat, <?= (int) ($perProv['SUMATERA BARAT'] ?? 0) ?> daerah"></button>
                                    </div>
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

            <section id="peta-wilayah" class="section-band section-view-end" aria-labelledby="heading-peta">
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
                                Sumatera Utara (<span id="count-sumut"><?= (int) ($perProv['SUMATERA UTARA'] ?? 0) ?></span>)
                            </button>
                            <button type="button" class="chip" data-prov-filter="SUMATERA BARAT" aria-pressed="false">
                                Sumatera Barat (<span id="count-sumbar"><?= (int) ($perProv['SUMATERA BARAT'] ?? 0) ?></span>)
                            </button>
                        </div>
                    </div>

                    <div class="map-shell">
                        <div class="map-toolbar">
                            <div class="map-focus-info">
                                <span class="mono-label">Lokasi dipilih:</span>
                                <strong id="peta-fokus-nama">Memuat data wilayah...</strong>
                                <span class="code-chip" id="peta-fokus-koordinat">-</span>
                                <button type="button" id="btn-buka-pantauan" class="btn btn-secondary btn-sm">Lihat Pantauan</button>
                            </div>
                            <div class="map-legend">
                                <span class="legend-item"><span class="legend-swatch swatch-city" aria-hidden="true"></span>Wilayah</span>
                                <span class="legend-item"><span class="legend-swatch swatch-weather" aria-hidden="true"></span>Cuaca</span>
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
                            <span class="map-tick map-tick-tl" aria-hidden="true"></span>
                            <span class="map-tick map-tick-tr" aria-hidden="true"></span>
                            <span class="map-tick map-tick-bl" aria-hidden="true"></span>
                            <span class="map-tick map-tick-br" aria-hidden="true"></span>

                            <div id="peta-leaflet" class="map-canvas" role="region" aria-label="Peta interaktif kabupaten dan kota Sumatera"></div>
                            <div id="peta-svg-fallback" class="map-fallback" hidden></div>

                            <div class="map-coord-readout" id="peta-koordinat-kursor" aria-live="off">
                                <span class="coord-axis-label">Koordinat</span>
                                <span class="mono-val" id="peta-koordinat-nilai">2.0500, 98.4500</span>
                            </div>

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
        </div>

        <div class="portal-view" data-view="pantauan" hidden>
            <section id="pantauan-terpadu" class="section-band section-view-page" aria-labelledby="heading-pantauan">
                <div class="container">
                    <div class="section-head">
                        <div>
                            <h2 id="heading-pantauan" class="section-title">Pantauan Wilayah Terpilih</h2>
                            <p class="section-desc">Ringkasan profil geografis, laporan cuaca terbaru, serta catatan aktivitas gempa di sekitar daerah yang dipilih.</p>
                        </div>
                        <div class="selector-inline">
                            <label for="pilih-kota-detail" class="field-kicker">Pilih daerah:</label>
                            <select id="pilih-kota-detail" class="select-control"></select>
                        </div>
                    </div>

                    <div class="inspector-grid" id="grid-pantauan">
                        <article class="panel panel-dominant" aria-labelledby="panel-induk-judul">
                            <div class="panel-header">
                                <h3 id="panel-induk-judul" class="col-heading">Profil Wilayah</h3>
                                <span class="code-chip" id="detail-kode">Kode -</span>
                            </div>
                            <div class="panel-body">
                                <p class="province-label" id="detail-provinsi">-</p>
                                <h3 class="detail-name" id="detail-nama">Pilih wilayah dari peta atau katalog</h3>

                                <dl class="kv-ledger">
                                    <div class="kv-row">
                                        <dt>Garis Lintang</dt>
                                        <dd class="mono-val" id="detail-lat">-</dd>
                                    </div>
                                    <div class="kv-row">
                                        <dt>Garis Bujur</dt>
                                        <dd class="mono-val" id="detail-lon">-</dd>
                                    </div>
                                    <div class="kv-row">
                                        <dt>Provinsi</dt>
                                        <dd id="detail-prov-box">-</dd>
                                    </div>
                                    <div class="kv-row">
                                        <dt>Terakhir Diperbarui</dt>
                                        <dd class="mono-val" id="detail-created">-</dd>
                                    </div>
                                </dl>
                            </div>
                            <div class="panel-footer">
                                <button type="button" id="btn-set-komparasi-a" class="btn btn-secondary btn-sm">Bandingkan sebagai A</button>
                                <button type="button" id="btn-set-komparasi-b" class="btn btn-ghost btn-sm">Bandingkan sebagai B</button>
                            </div>
                        </article>

                        <article class="panel" aria-labelledby="panel-cuaca-judul">
                            <div class="panel-header">
                                <h3 id="panel-cuaca-judul" class="col-heading">Cuaca Terkini</h3>
                                <span class="status-pill status-neutral" id="cuaca-status-badge">Menunggu</span>
                            </div>
                            <div class="panel-body" id="konten-cuaca-detail"></div>
                            <div class="panel-footer panel-footer-meta">
                                <span>Sumber: Open-Meteo</span>
                                <span class="mono-meta" id="cuaca-waktu-terima">-</span>
                            </div>
                        </article>

                        <article class="panel" aria-labelledby="panel-gempa-judul">
                            <div class="panel-header">
                                <h3 id="panel-gempa-judul" class="col-heading">Gempa Terdekat</h3>
                                <span class="status-pill status-neutral" id="gempa-status-badge">Menunggu</span>
                            </div>
                            <div class="panel-body" id="konten-gempa-detail"></div>
                            <div class="panel-footer panel-footer-meta">
                                <span>Sumber: BMKG</span>
                                <span class="mono-meta" id="gempa-waktu-terima">-</span>
                            </div>
                        </article>
                    </div>

                    <div class="ringkasan-block">
                        <div class="ledger-head">
                            <div>
                                <h3 class="subsection-title">Catatan Kejadian Gempa Terkini</h3>
                                <p class="section-desc">Urutan kejadian terbaru dari BMKG beserta jaraknya terhadap kabupaten atau kota terdekat di Sumatera dan kondisi cuaca di sekitarnya.</p>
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
        </div>

        <div class="portal-view" data-view="komparasi" hidden>
            <section id="komparasi-wilayah" class="section-band section-view-page" aria-labelledby="heading-komparasi">
                <div class="container">
                    <div class="section-head">
                        <div>
                            <h2 id="heading-komparasi" class="section-title">Komparasi Dua Wilayah</h2>
                            <p class="section-desc">Bandingkan lokasi geografis, jarak antar daerah, suhu, curah hujan, dan jarak terhadap gempa terdekat secara berdampingan.</p>
                        </div>
                        <div class="compare-controls">
                            <div class="compare-select-group">
                                <label for="pilih-komparasi-a" class="field-kicker label-a">Wilayah A</label>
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
                                <label for="pilih-komparasi-b" class="field-kicker label-b">Wilayah B</label>
                                <select id="pilih-komparasi-b" class="select-control"></select>
                            </div>
                        </div>
                    </div>

                    <div class="compare-sheet">
                        <article class="compare-pane compare-card-a panel" id="kartu-komparasi-a" aria-label="Detail Wilayah A"></article>
                        <article class="compare-pane compare-card-b panel" id="kartu-komparasi-b" aria-label="Detail Wilayah B"></article>
                    </div>

                    <div class="delta-ledger" id="matriks-selisih" aria-label="Ringkasan selisih dua wilayah"></div>
                </div>
            </section>
        </div>

        <div class="portal-view" data-view="katalog" hidden>
            <section id="katalog-wilayah" class="section-band section-view-page" aria-labelledby="heading-katalog">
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
                            <label class="sr-only" for="filter-provinsi-katalog">Filter provinsi</label>
                            <select id="filter-provinsi-katalog" class="select-control">
                                <option value="ALL">Semua Provinsi</option>
                                <option value="ACEH">Aceh</option>
                                <option value="SUMATERA UTARA">Sumatera Utara</option>
                                <option value="SUMATERA BARAT">Sumatera Barat</option>
                            </select>
                            <label class="sr-only" for="filter-status-data">Filter kondisi cuaca dan gempa</label>
                            <select id="filter-status-data" class="select-control">
                                <option value="all">Semua Kondisi</option>
                                <option value="rain">Sedang Hujan</option>
                                <option value="clear">Tidak Hujan</option>
                                <option value="quake">Dekat Gempa</option>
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
                        <p class="empty-desc">Coba kata kunci lain atau ubah pilihan provinsi dan kondisi untuk melihat seluruh wilayah.</p>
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
        </div>
    </main>

    <footer class="site-footer">
        <div class="container footer-inner">
            <p class="footer-brand">
                <strong>WilayahSumatera</strong> &middot; Portal Informasi Wilayah, Cuaca, dan Pemantauan Gempa
            </p>
            <p class="footer-meta">
                Cakupan Aceh, Sumatera Utara, dan Sumatera Barat &middot; Data cuaca Open-Meteo &amp; gempa BMKG
            </p>
        </div>
    </footer>

    <script id="initial-snapshot" type="application/json"><?= $jsonAwal ?></script>
    <script>
        window.WILAYAH_BASE_URL = <?= json_encode(rtrim(base_url('/'), '/')) ?>;
    </script>
    <script src="<?= base_url('assets/js/wilayah.js?v=21') ?>" defer></script>
</body>
</html>

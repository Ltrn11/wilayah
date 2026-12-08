(function () {
    'use strict';

    const BASE_URL = (window.WILAYAH_BASE_URL || '').replace(/\/$/, '');
    const initialEl = document.getElementById('initial-snapshot');
    let snapshot = initialEl ? JSON.parse(initialEl.textContent || '{}') : { kota: [], ringkasan: [], statistik: {}, status_layanan: {}, batas_km: 500 };

    const state = {
        selectedCityId: null,
        compAId: null,
        compBId: null,
        provFilter: 'ALL',
        searchQuery: '',
        dataFilter: 'all',
        viewMode: 'card',
        mapStyle: 'map',
        page: 1,
        showOverlay: true,
        lastFocusBeforeModal: null,
        isUpdatingData: false,
        admin: (snapshot && snapshot.admin) ? snapshot.admin : { logged_in: false, username: null, nama: null },
    };

    let mapInstance = null;
    let tileLayer = null;
    let labelLayer = null;
    let cityLayer = null;
    let quakeLayer = null;
    let overlayLayer = null;
    let usingSvgFallback = false;
    let svgZoom = 1;
    let feedbackTimer = null;
    let releaseModalFocusTrap = null;
    let modalCloseTimer = null;
    let loginCloseTimer = null;
    let drawerCloseTimer = null;

    const prefersReducedMotion = () => window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function apiUrl(path) {
        return BASE_URL + path;
    }

    function escapeHtml(value) {
        return String(value ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function formatCoord(lat, lon) {
        if (lat === null || lon === null || lat === undefined || lon === undefined) {
            return 'Belum tersedia';
        }
        return `${Number(lat).toFixed(4)}, ${Number(lon).toFixed(4)}`;
    }

    function haversineKm(lat1, lon1, lat2, lon2) {
        const R = 6371;
        const toRad = (deg) => (deg * Math.PI) / 180;
        const dLat = toRad(lat2 - lat1);
        const dLon = toRad(lon2 - lon1);
        const a = Math.sin(dLat / 2) ** 2
            + Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) * Math.sin(dLon / 2) ** 2;
        return R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
    }

    function getKotaList() {
        return Array.isArray(snapshot.kota) ? snapshot.kota : [];
    }

    function getRingkasanList() {
        return Array.isArray(snapshot.ringkasan) ? snapshot.ringkasan : [];
    }

    function findCityById(id) {
        return getKotaList().find((k) => Number(k.id) === Number(id)) || null;
    }

    function pickInitialIds() {
        const list = getKotaList();
        if (list.length === 0) {
            state.selectedCityId = null;
            state.compAId = null;
            state.compBId = null;
            return;
        }

        if (!findCityById(state.selectedCityId)) {
            const withBoth = list.find((k) => k.cuaca && k.gempa && k.gempa.length > 0);
            const withWeather = list.find((k) => k.cuaca);
            state.selectedCityId = (withBoth || withWeather || list[0]).id;
        }

        if (!findCityById(state.compAId)) {
            state.compAId = state.selectedCityId;
        }

        if (!findCityById(state.compBId) || Number(state.compBId) === Number(state.compAId)) {
            const altWeather = list.find((k) => k.cuaca && Number(k.id) !== Number(state.compAId));
            const altAny = list.find((k) => Number(k.id) !== Number(state.compAId));
            state.compBId = (altWeather || altAny || list[0]).id;
        }
    }

    function getFeedbackIconSvg(type) {
        if (type === 'loading') {
            return '<span class="btn-spinner" aria-hidden="true"></span>';
        }
        if (type === 'ok') {
            return '<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><circle cx="12" cy="12" r="9"></circle><polyline points="9 12 11.2 14.2 15.5 9.8"></polyline></svg>';
        }
        if (type === 'warning') {
            return '<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" aria-hidden="true"><path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path><line x1="12" y1="9" x2="12" y2="13"></line><line x1="12" y1="17" x2="12.01" y2="17"></line></svg>';
        }
        return '<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" aria-hidden="true"><circle cx="12" cy="12" r="9"></circle><line x1="15" y1="9" x2="9" y2="15"></line><line x1="9" y1="9" x2="15" y2="15"></line></svg>';
    }

    function hideFeedback() {
        const el = document.getElementById('status-aksi');
        if (!el) return;
        if (feedbackTimer) {
            clearTimeout(feedbackTimer);
            feedbackTimer = null;
        }
        el.hidden = true;
        el.innerHTML = '';
    }

    function showFeedback(type, message) {
        const el = document.getElementById('status-aksi');
        if (!el) return;
        if (feedbackTimer) {
            clearTimeout(feedbackTimer);
            feedbackTimer = null;
        }

        // Clear first so screen readers re-announce repeated identical status messages.
        el.innerHTML = '';
        el.hidden = false;
        el.className = 'action-feedback is-' + type;

        const dismissHtml = type !== 'loading'
            ? '<button type="button" class="feedback-dismiss" aria-label="Tutup pemberitahuan"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg></button>'
            : '';

        requestAnimationFrame(() => {
            el.innerHTML = `<div class="feedback-content"><span class="feedback-icon">${getFeedbackIconSvg(type)}</span><span>${escapeHtml(message)}</span></div>${dismissHtml}`;
            el.querySelector('.feedback-dismiss')?.addEventListener('click', hideFeedback);
        });

        if (type === 'ok') {
            feedbackTimer = setTimeout(() => {
                if (!el.matches(':hover') && !el.contains(document.activeElement)) {
                    hideFeedback();
                }
            }, 6000);
        }
    }

    function flashPanels(elements) {
        if (prefersReducedMotion()) return;
        elements.forEach((panel) => {
            if (!panel) return;
            panel.classList.remove('panel-refreshed');
            void panel.offsetWidth;
            panel.classList.add('panel-refreshed');
        });
    }

    function pulseSelectControl(selectEl) {
        if (!selectEl || prefersReducedMotion()) return;
        selectEl.classList.add('is-changed');
        setTimeout(() => selectEl.classList.remove('is-changed'), 420);
    }

    function getThemeColors() {
        const theme = document.documentElement.getAttribute('data-theme') || 'dark';
        if (theme === 'light') {
            return {
                city: '#0c687a',
                weather: '#0b5d42',
                quake: '#b45d14',
                selected: '#141c24',
                svgBg: '#e4eae7',
                svgGrid: '#9aa8b3',
                svgText: '#374553',
            };
        }
        return {
            city: '#38bcd3',
            weather: '#43d99d',
            quake: '#f6b35b',
            selected: '#eef2f6',
            svgBg: '#0b1016',
            svgGrid: '#253140',
            svgText: '#97a6b6',
        };
    }

    function syncThemeButton() {
        const theme = document.documentElement.getAttribute('data-theme') || 'dark';
        const btn = document.getElementById('btn-tema');
        const label = document.getElementById('label-tema');
        const iconDark = document.getElementById('ikon-tema-gelap');
        const iconLight = document.getElementById('ikon-tema-terang');
        if (!btn) return;

        const isLight = theme === 'light';
        btn.setAttribute('aria-pressed', String(isLight));
        btn.setAttribute('aria-label', isLight ? 'Ubah ke mode gelap' : 'Ubah ke mode terang');
        if (label) label.textContent = isLight ? 'Gelap' : 'Terang';
        if (iconDark) iconDark.hidden = isLight;
        if (iconLight) iconLight.hidden = !isLight;
    }

    function toggleTheme() {
        const btn = document.getElementById('btn-tema');
        if (btn && !prefersReducedMotion()) {
            btn.classList.add('is-switching');
            setTimeout(() => btn.classList.remove('is-switching'), 260);
        }

        const current = document.documentElement.getAttribute('data-theme') || 'dark';
        const next = current === 'dark' ? 'light' : 'dark';
        document.documentElement.setAttribute('data-theme', next);
        try {
            localStorage.setItem('wilayah-theme', next);
        } catch (e) {}
        syncThemeButton();
        updateMapTheme();
        renderMapData();
    }

    function updateMapTheme() {
        if (!mapInstance || !window.L) return;
        const theme = document.documentElement.getAttribute('data-theme') || 'dark';

        if (tileLayer) {
            mapInstance.removeLayer(tileLayer);
            tileLayer = null;
        }
        if (labelLayer) {
            mapInstance.removeLayer(labelLayer);
            labelLayer = null;
        }

        if (state.mapStyle === 'satellite') {
            tileLayer = window.L.tileLayer(
                'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}',
                { maxZoom: 18, attribution: 'Tiles &copy; Esri' }
            ).addTo(mapInstance);
            labelLayer = window.L.tileLayer(
                'https://server.arcgisonline.com/ArcGIS/rest/services/Canvas/World_Dark_Gray_Reference/MapServer/tile/{z}/{y}/{x}',
                { maxZoom: 16, opacity: 0.9 }
            ).addTo(mapInstance);
            return;
        }

        if (theme === 'light') {
            tileLayer = window.L.tileLayer(
                'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
                { maxZoom: 18, attribution: '&copy; OpenStreetMap contributors' }
            ).addTo(mapInstance);
        } else {
            tileLayer = window.L.tileLayer(
                'https://server.arcgisonline.com/ArcGIS/rest/services/Canvas/World_Dark_Gray_Base/MapServer/tile/{z}/{y}/{x}',
                { maxZoom: 16, attribution: 'Tiles &copy; Esri' }
            ).addTo(mapInstance);
            labelLayer = window.L.tileLayer(
                'https://server.arcgisonline.com/ArcGIS/rest/services/Canvas/World_Dark_Gray_Reference/MapServer/tile/{z}/{y}/{x}',
                { maxZoom: 16 }
            ).addTo(mapInstance);
        }
    }

    function initMap() {
        const container = document.getElementById('peta-leaflet');
        const fallback = document.getElementById('peta-svg-fallback');
        if (!container) return;

        if (typeof window.L === 'undefined') {
            usingSvgFallback = true;
            container.hidden = true;
            if (fallback) fallback.hidden = false;
            renderSvgFallbackMap();
            return;
        }

        usingSvgFallback = false;
        container.hidden = false;
        if (fallback) fallback.hidden = true;

        mapInstance = window.L.map(container, {
            center: [2.05, 98.45],
            zoom: 6,
            zoomControl: false,
            scrollWheelZoom: false,
        });

        updateMapTheme();
        overlayLayer = window.L.layerGroup().addTo(mapInstance);
        cityLayer = window.L.layerGroup().addTo(mapInstance);
        quakeLayer = window.L.layerGroup().addTo(mapInstance);

        renderMapData();
        fitMapToFilter();
    }

    function getFilteredCitiesForMap() {
        const list = getKotaList();
        if (state.provFilter === 'ALL') return list;
        return list.filter((k) => k.provinsi === state.provFilter);
    }

    function renderMapData() {
        if (usingSvgFallback) {
            renderSvgFallbackMap();
            return;
        }
        if (!mapInstance || !window.L) return;

        const colors = getThemeColors();
        const cities = getFilteredCitiesForMap();
        const quakes = getRingkasanList();
        const selected = findCityById(state.selectedCityId);

        cityLayer.clearLayers();
        quakeLayer.clearLayers();
        overlayLayer.clearLayers();

        if (state.showOverlay && selected && selected.latitude !== null && selected.longitude !== null) {
            const batasKm = Number(snapshot.batas_km || 500);
            const rings = [
                { km: 50, dash: '3 5', weight: 1.5, fillOpacity: 0.04 },
                { km: 200, dash: '5 6', weight: 1.5, fillOpacity: 0.03 },
                { km: batasKm, dash: '8 6', weight: 2, fillOpacity: 0.07 },
            ];

            rings.forEach((ring) => {
                window.L.circle([selected.latitude, selected.longitude], {
                    radius: ring.km * 1000,
                    color: colors.city,
                    weight: ring.weight,
                    dashArray: ring.dash,
                    fillColor: colors.city,
                    fillOpacity: ring.fillOpacity,
                    interactive: false,
                }).addTo(overlayLayer);

                const northLat = selected.latitude + (ring.km / 111.32);
                window.L.marker([northLat, selected.longitude], {
                    interactive: false,
                    icon: window.L.divIcon({
                        className: '',
                        html: `<span class="map-radius-tag">${ring.km} km</span>`,
                        iconSize: null,
                    }),
                }).addTo(overlayLayer);
            });

            const nearestMatch = findNearestQuakeForCity(selected);
            if (nearestMatch && nearestMatch.quake) {
                const q = nearestMatch.quake;
                window.L.polyline(
                    [[selected.latitude, selected.longitude], [q.latitude, q.longitude]],
                    {
                        color: colors.quake,
                        weight: 2.5,
                        dashArray: '6 5',
                        interactive: false,
                    }
                ).addTo(overlayLayer);

                const midLat = (selected.latitude + q.latitude) / 2;
                const midLon = (selected.longitude + q.longitude) / 2;
                window.L.marker([midLat, midLon], {
                    interactive: false,
                    icon: window.L.divIcon({
                        className: '',
                        html: `<span class="map-distance-badge">${nearestMatch.distanceKm} km &middot; M ${escapeHtml(q.magnitudo)}</span>`,
                        iconSize: null,
                    }),
                }).addTo(overlayLayer);
            }
        }

        cities.forEach((k) => {
            if (k.latitude === null || k.longitude === null) return;
            const isSelected = Number(k.id) === Number(state.selectedCityId);
            const hasWeather = Boolean(k.cuaca);
            const fillColor = hasWeather ? colors.weather : colors.city;

            const marker = window.L.circleMarker([k.latitude, k.longitude], {
                radius: isSelected ? 9 : (hasWeather ? 7 : 5),
                color: isSelected ? colors.selected : fillColor,
                weight: isSelected ? 2.5 : 1.5,
                fillColor: fillColor,
                fillOpacity: isSelected ? 0.95 : 0.78,
            });

            const cuacaLine = k.cuaca
                ? `Suhu ${k.cuaca.suhu}&deg;C &middot; Hujan ${k.cuaca.hujan} mm`
                : 'Belum ada laporan cuaca';

            marker.bindPopup(
                `<strong>${escapeHtml(k.nama)}</strong><br>` +
                `<span>${escapeHtml(k.provinsi)} (${escapeHtml(k.kode)})</span><br>` +
                `<span>${cuacaLine}</span>`
            );
            marker.on('click', () => {
                selectCity(k.id, false);
            });
            marker.addTo(cityLayer);
        });

        quakes.forEach((g) => {
            const marker = window.L.circleMarker([g.latitude, g.longitude], {
                radius: Math.max(7, Math.min(14, g.magnitudo * 1.9)),
                color: colors.quake,
                weight: 2,
                fillColor: colors.quake,
                fillOpacity: 0.45,
            });

            const targetText = g.kota
                ? `Wilayah terdekat: ${escapeHtml(g.kota)} (${g.jarak_km} km)`
                : `Di luar radius pantauan (${g.jarak_km} km)`;

            marker.bindPopup(
                `<strong>Gempa M ${escapeHtml(g.magnitudo)}</strong><br>` +
                `<span>${escapeHtml(g.wilayah)}</span><br>` +
                `<span>${targetText}</span>`
            );
            marker.on('click', () => {
                if (g.kota_id) {
                    selectCity(g.kota_id, false);
                }
            });
            marker.addTo(quakeLayer);

            if (state.showOverlay && g.kota_lat !== null && g.kota_lon !== null) {
                window.L.polyline(
                    [[g.latitude, g.longitude], [g.kota_lat, g.kota_lon]],
                    {
                        color: colors.quake,
                        weight: 2,
                        dashArray: '5 5',
                        interactive: false,
                    }
                ).addTo(overlayLayer);
            }
        });
    }

    function renderSvgFallbackMap() {
        const container = document.getElementById('peta-svg-fallback');
        if (!container) return;

        const colors = getThemeColors();
        const cities = getFilteredCitiesForMap().filter((k) => k.latitude !== null && k.longitude !== null);
        const quakes = getRingkasanList();

        const minLon = 94.5;
        const maxLon = 102.8;
        const minLat = -3.6;
        const maxLat = 6.4;
        const width = 900;
        const height = 440;

        const projX = (lon) => ((lon - minLon) / (maxLon - minLon)) * (width - 90) + 45;
        const projY = (lat) => height - (((lat - minLat) / (maxLat - minLat)) * (height - 70) + 35);

        const vbW = width / svgZoom;
        const vbH = height / svgZoom;
        const vbX = (width - vbW) / 2;
        const vbY = (height - vbH) / 2;

        let gridLines = '';
        for (let lat = -2; lat <= 6; lat += 2) {
            const y = projY(lat).toFixed(1);
            gridLines += `<line x1="0" y1="${y}" x2="${width}" y2="${y}" stroke="${colors.svgGrid}" stroke-dasharray="4 4" stroke-width="1" />`;
            gridLines += `<text x="10" y="${Number(y) - 4}" fill="${colors.svgText}" font-size="11" font-family="IBM Plex Mono, monospace">${lat}&deg;</text>`;
        }

        let lines = '';
        let dots = '';
        cities.forEach((k) => {
            const cx = projX(k.longitude).toFixed(1);
            const cy = projY(k.latitude).toFixed(1);
            const isSelected = Number(k.id) === Number(state.selectedCityId);
            const fill = k.cuaca ? colors.weather : colors.city;
            const r = isSelected ? 8 : (k.cuaca ? 6 : 4.5);
            dots += `<circle cx="${cx}" cy="${cy}" r="${r}" fill="${fill}" stroke="${isSelected ? colors.selected : fill}" stroke-width="${isSelected ? 2.5 : 1}" data-svg-city="${k.id}" style="cursor:pointer"><title>${escapeHtml(k.nama)} (${escapeHtml(k.kode)})</title></circle>`;
        });

        quakes.forEach((g) => {
            if (g.longitude < minLon || g.longitude > maxLon || g.latitude < minLat || g.latitude > maxLat) {
                return;
            }
            const qx = projX(g.longitude).toFixed(1);
            const qy = projY(g.latitude).toFixed(1);
            if (state.showOverlay && g.kota_lat !== null && g.kota_lon !== null) {
                lines += `<line x1="${qx}" y1="${qy}" x2="${projX(g.kota_lon).toFixed(1)}" y2="${projY(g.kota_lat).toFixed(1)}" stroke="${colors.quake}" stroke-width="2" stroke-dasharray="5 5" />`;
            }
            dots += `<circle cx="${qx}" cy="${qy}" r="9" fill="${colors.quake}" fill-opacity="0.5" stroke="${colors.quake}" stroke-width="2" data-svg-quake="${g.kota_id || ''}" style="cursor:pointer"><title>Gempa M ${g.magnitudo}: ${escapeHtml(g.wilayah)}</title></circle>`;
        });

        container.innerHTML = `<svg viewBox="${vbX.toFixed(1)} ${vbY.toFixed(1)} ${vbW.toFixed(1)} ${vbH.toFixed(1)}" width="100%" height="100%" role="img" aria-label="Peta sebaran wilayah Sumatera" style="background:${colors.svgBg};display:block">${gridLines}${lines}${dots}</svg>`;

        container.querySelectorAll('[data-svg-city]').forEach((el) => {
            el.addEventListener('click', () => selectCity(Number(el.getAttribute('data-svg-city')), false));
        });
        container.querySelectorAll('[data-svg-quake]').forEach((el) => {
            const kid = Number(el.getAttribute('data-svg-quake'));
            if (kid) el.addEventListener('click', () => selectCity(kid, false));
        });
    }

    function fitMapToFilter() {
        if (!mapInstance || !window.L) return;
        const cities = getFilteredCitiesForMap().filter((k) => k.latitude !== null && k.longitude !== null);
        if (cities.length === 0) {
            mapInstance.setView([2.05, 98.45], 6);
            return;
        }
        const bounds = window.L.latLngBounds(cities.map((k) => [k.latitude, k.longitude]));
        mapInstance.fitBounds(bounds, { padding: [36, 36], maxZoom: 9 });
    }

    function renderStats() {
        const stats = snapshot.statistik || {};
        const perProv = stats.per_provinsi || {};
        const layanan = snapshot.status_layanan || {};
        const batas = Number(snapshot.batas_km || 500);

        const setText = (id, val) => {
            const el = document.getElementById(id);
            if (el) el.textContent = String(val);
        };

        setText('stat-total-kota', stats.total_kota ?? 0);
        setText('stat-rincian-prov', `Aceh ${perProv['ACEH'] ?? 0} · Sumut ${perProv['SUMATERA UTARA'] ?? 0} · Sumbar ${perProv['SUMATERA BARAT'] ?? 0}`);
        setText('stat-total-cuaca', stats.total_rekam_cuaca ?? 0);
        setText('stat-kota-cuaca', `${stats.kota_dengan_cuaca ?? 0} daerah terpantau`);
        setText('stat-total-gempa', stats.total_gempa ?? 0);
        setText('stat-cakupan-gempa', `${stats.gempa_dalam_cakupan ?? 0} dalam radius ${batas} km`);
        setText('count-all', stats.total_kota ?? 0);
        setText('count-aceh', perProv['ACEH'] ?? 0);
        setText('count-sumut', perProv['SUMATERA UTARA'] ?? 0);
        setText('count-sumbar', perProv['SUMATERA BARAT'] ?? 0);

        const badge = document.getElementById('badge-status-layanan');
        const teks = document.getElementById('teks-status-layanan');
        if (badge && teks) {
            badge.className = 'status-pill ' + (layanan.siap ? 'status-ok' : 'status-error');
            teks.textContent = layanan.siap ? 'Pantauan Aktif' : 'Data Belum Tersedia';
        }
    }

    function populateCitySelects() {
        const list = getKotaList();
        const selects = [
            { el: document.getElementById('pilih-kota-detail'), value: state.selectedCityId },
            { el: document.getElementById('pilih-komparasi-a'), value: state.compAId },
            { el: document.getElementById('pilih-komparasi-b'), value: state.compBId },
        ];

        selects.forEach(({ el, value }) => {
            if (!el) return;
            el.innerHTML = list.map((k) => {
                const selectedAttr = Number(k.id) === Number(value) ? ' selected' : '';
                return `<option value="${k.id}"${selectedAttr}>${escapeHtml(k.nama)} (${escapeHtml(k.kode)})</option>`;
            }).join('');
        });
    }

    function findNearestQuakeForCity(city) {
        const quakes = getRingkasanList();
        if (!city || city.latitude === null || city.longitude === null || quakes.length === 0) {
            return null;
        }
        const direct = quakes.find((q) => Number(q.kota_id) === Number(city.id));
        if (direct) {
            return { quake: direct, distanceKm: Number(direct.jarak_km), directMatch: true };
        }
        let nearest = null;
        let minKm = Infinity;
        quakes.forEach((q) => {
            const d = haversineKm(city.latitude, city.longitude, q.latitude, q.longitude);
            if (d < minKm) {
                minKm = d;
                nearest = q;
            }
        });
        return nearest ? { quake: nearest, distanceKm: Math.round(minKm * 10) / 10, directMatch: false } : null;
    }

    function renderSelectedInspector() {
        const city = findCityById(state.selectedCityId);
        const focusName = document.getElementById('peta-fokus-nama');
        const focusCoord = document.getElementById('peta-fokus-koordinat');
        const cuacaEl = document.getElementById('konten-cuaca-detail');
        const cuacaBadge = document.getElementById('cuaca-status-badge');
        const cuacaWaktu = document.getElementById('cuaca-waktu-terima');
        const gempaEl = document.getElementById('konten-gempa-detail');
        const gempaBadge = document.getElementById('gempa-status-badge');
        const gempaWaktu = document.getElementById('gempa-waktu-terima');
        const hapusBtn = document.getElementById('btn-hapus-kota-aktif');

        if (!city) {
            if (focusName) focusName.textContent = 'Belum ada wilayah terpilih';
            if (focusCoord) focusCoord.textContent = '-';
            if (hapusBtn) hapusBtn.disabled = true;
            if (cuacaEl) {
                cuacaEl.innerHTML = `<div class="empty-inline"><p>Belum ada data wilayah. Tambahkan wilayah baru atau perbarui data.</p></div>`;
            }
            if (gempaEl) {
                gempaEl.innerHTML = `<div class="empty-inline"><p>Belum ada catatan gempa yang dapat ditampilkan.</p></div>`;
            }
            return;
        }

        if (hapusBtn) hapusBtn.disabled = false;
        if (focusName) focusName.textContent = `${city.nama} (${city.provinsi})`;
        if (focusCoord) focusCoord.textContent = `${city.kode} · ${formatCoord(city.latitude, city.longitude)}`;

        document.getElementById('detail-kode').textContent = `Kode ${city.kode}`;
        document.getElementById('detail-provinsi').textContent = city.provinsi;
        document.getElementById('detail-nama').textContent = city.nama;
        document.getElementById('detail-lat').textContent = city.latitude !== null ? Number(city.latitude).toFixed(4) : '-';
        document.getElementById('detail-lon').textContent = city.longitude !== null ? Number(city.longitude).toFixed(4) : '-';
        document.getElementById('detail-prov-box').textContent = city.provinsi;
        document.getElementById('detail-created').textContent = city.created_at || '-';

        const selDetail = document.getElementById('pilih-kota-detail');
        if (selDetail) selDetail.value = String(city.id);

        if (city.cuaca) {
            cuacaBadge.className = 'status-pill status-ok';
            cuacaBadge.innerHTML = '<span class="status-dot" aria-hidden="true"></span><span>Tersedia</span>';
            cuacaWaktu.textContent = city.cuaca.created_at || '-';

            const historyItems = (city.riwayat_cuaca || []).slice(0, 3).map((item) =>
                `<li><span class="mono-val">${escapeHtml(item.waktu || '-')}</span><span>${item.suhu ?? '-'}&deg;C &middot; ${item.hujan ?? '-'} mm</span></li>`
            ).join('');

            cuacaEl.innerHTML = `
                <div class="reading-hero">
                    <div>
                        <div class="reading-big">${escapeHtml(city.cuaca.suhu)}&deg;C</div>
                        <div class="reading-sub">Curah hujan: <strong>${escapeHtml(city.cuaca.hujan)} mm</strong></div>
                    </div>
                    <span class="code-chip">${escapeHtml(city.cuaca.waktu || 'Waktu pengamatan')}</span>
                </div>
                <dl class="detail-facts">
                    <div class="fact-box">
                        <dt>Riwayat Tercatat</dt>
                        <dd class="mono-val">${(city.riwayat_cuaca || []).length} pengamatan</dd>
                    </div>
                    <div class="fact-box">
                        <dt>Kondisi Hujan</dt>
                        <dd>${Number(city.cuaca.hujan) > 0 ? 'Terdeteksi hujan' : 'Tidak ada hujan'}</dd>
                    </div>
                </dl>
                ${historyItems ? `<ul class="history-list" aria-label="Riwayat pengamatan cuaca">${historyItems}</ul>` : ''}
            `;
        } else {
            cuacaBadge.className = 'status-pill status-neutral';
            cuacaBadge.innerHTML = '<span class="status-dot" aria-hidden="true"></span><span>Belum Tersedia</span>';
            cuacaWaktu.textContent = 'Menunggu pembaruan';
            cuacaEl.innerHTML = `
                <div class="empty-inline">
                    <p>Laporan cuaca untuk <strong>${escapeHtml(city.nama)}</strong> belum tersedia saat ini.</p>
                    <p>Perbarui data terkini untuk mengambil informasi cuaca terbaru dari stasiun pemantauan.</p>
                    <div>
                        <button type="button" class="btn btn-secondary btn-sm" data-trigger-perbarui${state.isUpdatingData ? ' disabled' : ''}>Perbarui Data Terkini</button>
                    </div>
                </div>
            `;
            const triggerBtn = cuacaEl.querySelector('[data-trigger-perbarui]');
            if (triggerBtn) triggerBtn.addEventListener('click', handlePerbaruiData);
        }

        const quakeMatch = findNearestQuakeForCity(city);
        if (quakeMatch) {
            const q = quakeMatch.quake;
            const batasKm = Number(snapshot.batas_km || 500);
            const inRange = quakeMatch.distanceKm <= batasKm;

            gempaBadge.className = 'status-pill ' + (quakeMatch.directMatch ? 'status-seismic' : (inRange ? 'status-ok' : 'status-neutral'));
            gempaBadge.innerHTML = `<span class="status-dot" aria-hidden="true"></span><span>${quakeMatch.directMatch ? 'Wilayah Terdekat' : (inRange ? 'Dalam Radius 500 km' : 'Di Luar Radius 500 km')}</span>`;
            gempaWaktu.textContent = q.waktu || '-';

            gempaEl.innerHTML = `
                <div class="reading-hero">
                    <div>
                        <div class="reading-big metric-seismic">M ${escapeHtml(q.magnitudo)}</div>
                        <div class="reading-sub">${escapeHtml(q.wilayah)}</div>
                    </div>
                    <span class="code-chip">${quakeMatch.distanceKm} km</span>
                </div>
                <dl class="detail-facts">
                    <div class="fact-box">
                        <dt>Waktu Kejadian</dt>
                        <dd class="mono-val">${escapeHtml(q.waktu)}</dd>
                    </div>
                    <div class="fact-box">
                        <dt>Status Radius</dt>
                        <dd>${q.status === 'dalam_cakupan' ? 'Dalam radius pantauan' : 'Di luar radius pantauan'}</dd>
                    </div>
                    <div class="fact-box">
                        <dt>Titik Episenter</dt>
                        <dd class="mono-val">${formatCoord(q.latitude, q.longitude)}</dd>
                    </div>
                    <div class="fact-box">
                        <dt>Keterangan Jarak</dt>
                        <dd>${quakeMatch.directMatch ? 'Lokasi terdekat dari episenter' : 'Dihitung dari koordinat wilayah'}</dd>
                    </div>
                </dl>
            `;
        } else {
            gempaBadge.className = 'status-pill status-neutral';
            gempaBadge.innerHTML = '<span class="status-dot" aria-hidden="true"></span><span>Belum Ada Catatan</span>';
            gempaWaktu.textContent = '-';
            gempaEl.innerHTML = `
                <div class="empty-inline">
                    <p>Belum ada catatan gempa yang masuk saat ini.</p>
                    <p>Tekan tombol Perbarui Data Terkini untuk menarik pembaruan catatan gempa terbaru.</p>
                </div>
            `;
        }
    }

    function renderRingkasanTable() {
        const tbody = document.getElementById('tbody-ringkasan');
        if (!tbody) return;
        const rows = getRingkasanList();

        if (rows.length === 0) {
            tbody.innerHTML = `<tr><td colspan="7">Belum ada catatan kejadian gempa yang tersedia.</td></tr>`;
            return;
        }

        tbody.innerHTML = rows.map((r) => {
            const statusClass = r.status === 'dalam_cakupan' ? 'status-seismic' : 'status-neutral';
            const statusText = r.status === 'dalam_cakupan' ? 'Dalam Radius' : 'Di Luar Radius';
            const kotaCell = r.kota
                ? `<strong>${escapeHtml(r.kota)}</strong><br><span class="mono-meta">${escapeHtml(r.provinsi || '')}</span>`
                : '<span class="mono-meta">Di luar wilayah pantauan</span>';
            const cuacaCell = r.suhu !== null
                ? `<span class="mono-val">${r.suhu}&deg;C / ${r.hujan ?? 0} mm</span>`
                : '<span class="mono-meta">Belum tersedia</span>';

            return `
                <tr>
                    <td>
                        <strong>${escapeHtml(r.wilayah)}</strong><br>
                        <span class="mono-meta">${escapeHtml(r.waktu)} &middot; ${formatCoord(r.latitude, r.longitude)}</span>
                    </td>
                    <td><span class="code-chip">M ${escapeHtml(r.magnitudo)}</span></td>
                    <td>${kotaCell}</td>
                    <td class="mono-val">${r.jarak_km !== null ? `${r.jarak_km} km` : '-'}</td>
                    <td>${cuacaCell}</td>
                    <td><span class="status-pill ${statusClass}"><span class="status-dot" aria-hidden="true"></span><span>${statusText}</span></span></td>
                    <td>
                        <button type="button" class="btn btn-ghost btn-sm" data-focus-quake-lat="${r.latitude}" data-focus-quake-lon="${r.longitude}" data-focus-quake-city="${r.kota_id || ''}">
                            Lihat di Peta
                        </button>
                    </td>
                </tr>
            `;
        }).join('');

        tbody.querySelectorAll('[data-focus-quake-lat]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const lat = Number(btn.getAttribute('data-focus-quake-lat'));
                const lon = Number(btn.getAttribute('data-focus-quake-lon'));
                const cityId = Number(btn.getAttribute('data-focus-quake-city'));
                if (cityId) selectCity(cityId, false);
                if (mapInstance && window.L) {
                    mapInstance.setView([lat, lon], 7);
                }
                document.getElementById('peta-wilayah')?.scrollIntoView({ behavior: prefersReducedMotion() ? 'auto' : 'smooth', block: 'start' });
            });
        });
    }

    function buildCompareCardHtml(city, labelRole, swatchClass) {
        if (!city) {
            return `<div class="panel-body"><p class="section-desc">Pilih wilayah untuk melihat perbandingan.</p></div>`;
        }
        const nearest = findNearestQuakeForCity(city);
        const cuacaHtml = city.cuaca
            ? `<div class="fact-box"><dt>Suhu Terkini</dt><dd class="mono-val">${city.cuaca.suhu}&deg;C</dd></div>
               <div class="fact-box"><dt>Curah Hujan</dt><dd class="mono-val">${city.cuaca.hujan} mm</dd></div>`
            : `<div class="fact-box"><dt>Suhu Terkini</dt><dd class="mono-meta">Belum tersedia</dd></div>
               <div class="fact-box"><dt>Curah Hujan</dt><dd class="mono-meta">Belum tersedia</dd></div>`;

        const quakeHtml = nearest
            ? `<div class="fact-box"><dt>Gempa Terdekat</dt><dd class="mono-val">M ${nearest.quake.magnitudo} (${nearest.distanceKm} km)</dd></div>
               <div class="fact-box"><dt>Lokasi Episenter</dt><dd>${escapeHtml(nearest.quake.wilayah)}</dd></div>`
            : `<div class="fact-box"><dt>Gempa Terdekat</dt><dd class="mono-meta">Belum ada catatan</dd></div>
               <div class="fact-box"><dt>Lokasi Episenter</dt><dd class="mono-meta">-</dd></div>`;

        return `
            <div class="panel-header">
                <span class="panel-kicker compare-role-badge">
                    <span class="role-swatch ${swatchClass}" aria-hidden="true"></span>
                    <span>${escapeHtml(labelRole)} &middot; ${escapeHtml(city.provinsi)}</span>
                </span>
                <span class="code-chip">Kode ${escapeHtml(city.kode)}</span>
            </div>
            <div class="panel-body">
                <h3 class="detail-name">${escapeHtml(city.nama)}</h3>
                <dl class="detail-facts">
                    <div class="fact-box">
                        <dt>Koordinat Wilayah</dt>
                        <dd class="mono-val">${formatCoord(city.latitude, city.longitude)}</dd>
                    </div>
                    <div class="fact-box">
                        <dt>Pengamatan Cuaca</dt>
                        <dd class="mono-val">${(city.riwayat_cuaca || []).length} laporan</dd>
                    </div>
                    ${cuacaHtml}
                    ${quakeHtml}
                </dl>
            </div>
        `;
    }

    function renderComparator(animate) {
        const cardA = document.getElementById('kartu-komparasi-a');
        const cardB = document.getElementById('kartu-komparasi-b');
        const deltaEl = document.getElementById('matriks-selisih');
        const cityA = findCityById(state.compAId);
        const cityB = findCityById(state.compBId);

        if (cardA) cardA.innerHTML = buildCompareCardHtml(cityA, 'Wilayah A', 'role-swatch-a');
        if (cardB) cardB.innerHTML = buildCompareCardHtml(cityB, 'Wilayah B', 'role-swatch-b');
        if (animate) flashPanels([cardA, cardB]);

        if (!deltaEl || !cityA || !cityB) return;

        const jarakAB = (cityA.latitude !== null && cityB.latitude !== null)
            ? `${haversineKm(cityA.latitude, cityA.longitude, cityB.latitude, cityB.longitude).toFixed(1)} km`
            : 'Koordinat belum lengkap';

        const suhuA = cityA.cuaca ? Number(cityA.cuaca.suhu) : null;
        const suhuB = cityB.cuaca ? Number(cityB.cuaca.suhu) : null;
        let suhuTitle = 'Data belum lengkap';
        let suhuPctA = 50;
        if (suhuA !== null && suhuB !== null) {
            const diff = Math.abs(suhuA - suhuB).toFixed(1);
            suhuTitle = suhuA === suhuB ? 'Suhu sama' : `Selisih ${diff}°C`;
            const total = Math.max(1, suhuA + suhuB);
            suhuPctA = Math.round((suhuA / total) * 100);
        }

        const hujanA = cityA.cuaca ? Number(cityA.cuaca.hujan) : null;
        const hujanB = cityB.cuaca ? Number(cityB.cuaca.hujan) : null;
        let hujanTitle = 'Data belum lengkap';
        let hujanPctA = 50;
        if (hujanA !== null && hujanB !== null) {
            const diff = Math.abs(hujanA - hujanB).toFixed(1);
            hujanTitle = hujanA === hujanB ? 'Curah hujan sama' : `Selisih ${diff} mm`;
            const total = hujanA + hujanB;
            hujanPctA = total > 0 ? Math.round((hujanA / total) * 100) : 50;
        }

        const qA = findNearestQuakeForCity(cityA);
        const qB = findNearestQuakeForCity(cityB);
        let qTitle = 'Belum ada catatan';
        let qPctA = 50;
        if (qA && qB) {
            const diff = Math.abs(qA.distanceKm - qB.distanceKm).toFixed(1);
            qTitle = qA.distanceKm < qB.distanceKm ? `A lebih dekat (${diff} km)` : `B lebih dekat (${diff} km)`;
            const total = Math.max(1, qA.distanceKm + qB.distanceKm);
            qPctA = Math.round((qA.distanceKm / total) * 100);
        }

        // Reuse the delta DOM structure so bar width transitions animate cleanly on changes.
        if (!deltaEl.querySelector('[data-delta-key="jarak"]')) {
            deltaEl.innerHTML = `
                <div class="delta-card" data-delta-key="jarak">
                    <div class="delta-head"><span class="delta-title">Jarak Antar Wilayah</span><span class="delta-highlight" data-delta-val></span></div>
                    <div class="delta-values"><span data-delta-a></span><span data-delta-b></span></div>
                </div>
                <div class="delta-card" data-delta-key="suhu">
                    <div class="delta-head"><span class="delta-title">Perbandingan Suhu</span><span class="delta-highlight" data-delta-val></span></div>
                    <div class="delta-bar"><span class="delta-bar-a"></span><span class="delta-bar-b"></span></div>
                    <div class="delta-values"><span data-delta-a></span><span data-delta-b></span></div>
                </div>
                <div class="delta-card" data-delta-key="hujan">
                    <div class="delta-head"><span class="delta-title">Curah Hujan</span><span class="delta-highlight" data-delta-val></span></div>
                    <div class="delta-bar"><span class="delta-bar-a"></span><span class="delta-bar-b"></span></div>
                    <div class="delta-values"><span data-delta-a></span><span data-delta-b></span></div>
                </div>
                <div class="delta-card" data-delta-key="gempa">
                    <div class="delta-head"><span class="delta-title">Jarak ke Gempa Terdekat</span><span class="delta-highlight" data-delta-val></span></div>
                    <div class="delta-bar"><span class="delta-bar-a"></span><span class="delta-bar-b"></span></div>
                    <div class="delta-values"><span data-delta-a></span><span data-delta-b></span></div>
                </div>
            `;
        }

        const updateCard = (key, title, valA, valB, pctA) => {
            const card = deltaEl.querySelector(`[data-delta-key="${key}"]`);
            if (!card) return;
            card.querySelector('[data-delta-val]').textContent = title;
            card.querySelector('[data-delta-a]').textContent = valA;
            card.querySelector('[data-delta-b]').textContent = valB;
            const barA = card.querySelector('.delta-bar-a');
            const barB = card.querySelector('.delta-bar-b');
            if (barA && barB && typeof pctA === 'number') {
                barA.style.width = `${pctA}%`;
                barB.style.width = `${100 - pctA}%`;
            }
        };

        updateCard('jarak', jarakAB, String(cityA.kode), String(cityB.kode));
        updateCard('suhu', suhuTitle, suhuA !== null ? `${suhuA}°C` : 'Kosong', suhuB !== null ? `${suhuB}°C` : 'Kosong', suhuPctA);
        updateCard('hujan', hujanTitle, hujanA !== null ? `${hujanA} mm` : 'Kosong', hujanB !== null ? `${hujanB} mm` : 'Kosong', hujanPctA);
        updateCard('gempa', qTitle, qA ? `${qA.distanceKm} km` : '-', qB ? `${qB.distanceKm} km` : '-', qPctA);
    }

    function getFilteredCatalog() {
        const q = state.searchQuery.trim().toLowerCase();
        return getKotaList().filter((k) => {
            if (state.provFilter !== 'ALL' && k.provinsi !== state.provFilter) {
                return false;
            }
            if (state.dataFilter === 'weather' && !k.cuaca) return false;
            if (state.dataFilter === 'quake' && (!k.gempa || k.gempa.length === 0)) return false;
            if (state.dataFilter === 'no_weather' && k.cuaca) return false;

            if (q !== '') {
                const hay = `${k.kode} ${k.nama} ${k.provinsi}`.toLowerCase();
                if (!hay.includes(q)) return false;
            }
            return true;
        });
    }

    function renderCatalog() {
        const allFiltered = getFilteredCatalog();
        const totalAll = getKotaList().length;
        const perPage = state.viewMode === 'table' ? 15 : 12;
        const totalPages = Math.max(1, Math.ceil(allFiltered.length / perPage));
        if (state.page > totalPages) state.page = totalPages;

        const start = (state.page - 1) * perPage;
        const pageItems = allFiltered.slice(start, start + perPage);

        const countEl = document.getElementById('jumlah-hasil-katalog');
        const totalEl = document.getElementById('total-hasil-katalog');
        if (countEl) countEl.textContent = String(allFiltered.length);
        if (totalEl) totalEl.textContent = String(totalAll);

        const gridWrap = document.getElementById('wadah-kartu-katalog');
        const tableWrap = document.getElementById('wadah-tabel-katalog');
        const tbody = document.getElementById('tbody-katalog');
        const emptyBox = document.getElementById('katalog-kosong');
        const pager = document.getElementById('nav-halaman-katalog');
        const pageInfo = document.getElementById('info-halaman-katalog');
        const btnPrev = document.getElementById('btn-hal-sebelumnya');
        const btnNext = document.getElementById('btn-hal-berikutnya');

        if (allFiltered.length === 0) {
            if (gridWrap) gridWrap.hidden = true;
            if (tableWrap) tableWrap.hidden = true;
            if (emptyBox) emptyBox.hidden = false;
            if (pager) pager.hidden = true;
            return;
        }

        if (emptyBox) emptyBox.hidden = true;
        if (pager) pager.hidden = false;
        if (pageInfo) {
            pageInfo.textContent = `Halaman ${state.page} dari ${totalPages} (${start + 1}-${start + pageItems.length} dari ${allFiltered.length})`;
        }
        if (btnPrev) btnPrev.disabled = state.page <= 1;
        if (btnNext) btnNext.disabled = state.page >= totalPages;

        if (state.viewMode === 'card') {
            if (gridWrap) gridWrap.hidden = false;
            if (tableWrap) tableWrap.hidden = true;

            gridWrap.innerHTML = pageItems.map((k) => {
                const isSelected = Number(k.id) === Number(state.selectedCityId);
                const selectedBadge = isSelected
                    ? '<span class="status-pill status-active-tag">Dipantau</span>'
                    : '';
                const weatherPill = k.cuaca
                    ? `<span class="status-pill status-ok"><span class="status-dot" aria-hidden="true"></span><span>${k.cuaca.suhu}&deg;C &middot; ${k.cuaca.hujan} mm</span></span>`
                    : `<span class="status-pill status-neutral">Belum ada info cuaca</span>`;
                const quakePill = k.gempa && k.gempa.length > 0
                    ? `<span class="status-pill status-seismic">Gempa M ${k.gempa[0].magnitudo} (${k.gempa[0].jarak_km} km)</span>`
                    : '';

                return `
                    <article class="city-card${isSelected ? ' is-selected' : ''}">
                        <div>
                            <div class="city-card-top">
                                <span class="code-chip">${escapeHtml(k.kode)}</span>
                                <span class="mono-meta">${escapeHtml(k.provinsi)}</span>
                            </div>
                            <h3 class="city-card-name">${escapeHtml(k.nama)}</h3>
                            <div class="city-card-meta">
                                <span class="mono-meta">${formatCoord(k.latitude, k.longitude)}</span>
                            </div>
                            <div class="city-card-meta city-card-badges">
                                ${selectedBadge}
                                ${weatherPill}
                                ${quakePill}
                            </div>
                        </div>
                        <div class="city-card-actions">
                            <button type="button" class="btn btn-secondary btn-sm" data-select-city="${k.id}" aria-pressed="${isSelected ? 'true' : 'false'}">${isSelected ? 'Sedang Dipantau' : 'Pantau'}</button>
                            <button type="button" class="btn btn-ghost btn-sm" data-compare-city="${k.id}">Bandingkan</button>
                        </div>
                    </article>
                `;
            }).join('');
        } else {
            if (gridWrap) gridWrap.hidden = true;
            if (tableWrap) tableWrap.hidden = false;

            tbody.innerHTML = pageItems.map((k) => {
                const isSelected = Number(k.id) === Number(state.selectedCityId);
                const weatherText = k.cuaca ? `${k.cuaca.suhu}&deg;C / ${k.cuaca.hujan} mm` : 'Belum tersedia';
                const quakeText = k.gempa && k.gempa.length > 0
                    ? `M ${k.gempa[0].magnitudo} (${k.gempa[0].jarak_km} km)`
                    : '-';

                return `
                    <tr class="${isSelected ? 'is-selected-row' : ''}">
                        <td class="mono-val">${escapeHtml(k.kode)}</td>
                        <td><strong>${escapeHtml(k.nama)}</strong>${isSelected ? ' <span class="status-pill status-active-tag">Dipantau</span>' : ''}</td>
                        <td>${escapeHtml(k.provinsi)}</td>
                        <td class="mono-val">${formatCoord(k.latitude, k.longitude)}</td>
                        <td class="mono-val">${weatherText}</td>
                        <td class="mono-val">${quakeText}</td>
                        <td>
                            <div class="table-actions">
                                <button type="button" class="btn btn-secondary btn-sm" data-select-city="${k.id}">${isSelected ? 'Dipantau' : 'Pantau'}</button>
                                <button type="button" class="btn btn-ghost btn-sm" data-compare-city="${k.id}">Bandingkan</button>
                            </div>
                        </td>
                    </tr>
                `;
            }).join('');
        }

        document.querySelectorAll('[data-select-city]').forEach((btn) => {
            btn.addEventListener('click', () => {
                selectCity(Number(btn.getAttribute('data-select-city')), true);
            });
        });

        document.querySelectorAll('[data-compare-city]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const id = Number(btn.getAttribute('data-compare-city'));
                const targetCity = findCityById(id);
                state.compBId = id;
                const selB = document.getElementById('pilih-komparasi-b');
                if (selB) {
                    selB.value = String(id);
                    pulseSelectControl(selB);
                }
                renderComparator(true);
                if (targetCity) {
                    showFeedback('ok', `${targetCity.nama} ditetapkan sebagai Wilayah B pada panel komparasi.`);
                }
                document.getElementById('komparasi-wilayah')?.scrollIntoView({ behavior: prefersReducedMotion() ? 'auto' : 'smooth', block: 'start' });
            });
        });
    }

    function selectCity(id, shouldScroll) {
        const city = findCityById(id);
        if (!city) return;
        state.selectedCityId = city.id;
        renderSelectedInspector();
        flashPanels([...document.querySelectorAll('#grid-pantauan .panel')]);
        renderMapData();
        renderCatalog();

        if (mapInstance && window.L && city.latitude !== null && city.longitude !== null) {
            mapInstance.setView([city.latitude, city.longitude], Math.max(mapInstance.getZoom(), 8));
        }
        if (shouldScroll) {
            document.getElementById('pantauan-terpadu')?.scrollIntoView({ behavior: prefersReducedMotion() ? 'auto' : 'smooth', block: 'start' });
        }
    }

    function syncAdminUi() {
        const isAdmin = Boolean(state.admin && state.admin.logged_in);
        const username = (state.admin && state.admin.username) ? state.admin.username : '';

        const setHidden = (id, hidden) => {
            const el = document.getElementById(id);
            if (el) el.hidden = hidden;
        };

        setHidden('btn-masuk-admin', isAdmin);
        setHidden('btn-masuk-admin-mobile', isAdmin);
        setHidden('btn-buka-modal', !isAdmin);
        setHidden('btn-buka-modal-mobile', !isAdmin);
        setHidden('btn-keluar-admin', !isAdmin);
        setHidden('btn-keluar-admin-mobile', !isAdmin);
        setHidden('mobile-admin-bar', !isAdmin);
        setHidden('badge-mode-admin', !isAdmin);
        setHidden('teks-cakupan-header', isAdmin);
        setHidden('btn-hapus-kota-aktif', !isAdmin);

        const adminBadgeText = document.getElementById('teks-mode-admin');
        const mobileAdminLabel = document.getElementById('mobile-admin-label');
        if (adminBadgeText) adminBadgeText.textContent = isAdmin ? `Admin: ${username}` : '';
        if (mobileAdminLabel) mobileAdminLabel.textContent = isAdmin ? `Admin: ${username}` : '';

        const logoutBtn = document.getElementById('btn-keluar-admin');
        if (logoutBtn && isAdmin) {
            logoutBtn.title = `Keluar dari mode admin (${username})`;
        }
    }

    function renderAll() {
        if (snapshot && snapshot.admin) {
            state.admin = snapshot.admin;
        }
        syncAdminUi();
        pickInitialIds();
        renderStats();
        populateCitySelects();
        renderSelectedInspector();
        renderRingkasanTable();
        renderComparator(false);
        renderCatalog();
        renderMapData();
    }

    function setUpdateButtonState(isLoading) {
        state.isUpdatingData = isLoading;
        const btn = document.getElementById('btn-perbarui-data');
        const summaryPanel = document.getElementById('panel-ringkasan-utama');

        if (btn) {
            btn.disabled = isLoading;
            btn.classList.toggle('is-loading', isLoading);
            btn.setAttribute('aria-busy', String(isLoading));
            const label = btn.querySelector('.btn-label');
            if (label) {
                label.textContent = isLoading ? 'Memperbarui data...' : 'Perbarui Data Terkini';
            }
        }
        if (summaryPanel) {
            summaryPanel.classList.toggle('is-syncing', isLoading);
        }
        document.querySelectorAll('[data-trigger-perbarui]').forEach((b) => {
            b.disabled = isLoading;
        });
    }

    async function handlePerbaruiData() {
        if (state.isUpdatingData) return;
        setUpdateButtonState(true);
        showFeedback('loading', 'Mengambil pembaruan data cuaca dan gempa terkini...');
        try {
            const res = await fetch(apiUrl('/panel/perbarui'), {
                method: 'POST',
                headers: { Accept: 'application/json' },
            });
            const data = await res.json();
            if (data.snapshot) snapshot = data.snapshot;
            renderAll();
            showFeedback(data.status === 'ok' ? 'ok' : 'warning', data.message || 'Data berhasil diperbarui.');
        } catch (err) {
            showFeedback('error', 'Pembaruan gagal dijalankan. Periksa koneksi jaringan lalu coba kembali.');
        } finally {
            setUpdateButtonState(false);
        }
    }

    async function handleHapusKotaAktif() {
        if (!state.admin || !state.admin.logged_in) {
            showFeedback('warning', 'Masuk sebagai admin terlebih dahulu untuk menghapus data wilayah.');
            openLoginModal();
            return;
        }
        const city = findCityById(state.selectedCityId);
        if (!city) return;
        const confirmed = window.confirm(`Hapus wilayah ${city.nama} (${city.kode})?`);
        if (!confirmed) return;

        const hapusBtn = document.getElementById('btn-hapus-kota-aktif');
        if (hapusBtn) {
            hapusBtn.disabled = true;
            hapusBtn.setAttribute('aria-busy', 'true');
            hapusBtn.textContent = 'Menghapus...';
        }
        showFeedback('loading', `Menghapus ${city.nama}...`);
        try {
            const res = await fetch(apiUrl(`/panel/kota/${city.id}`), {
                method: 'DELETE',
                headers: { Accept: 'application/json' },
            });
            const data = await res.json();
            if (res.status === 401) {
                state.admin = { logged_in: false, username: null, nama: null };
                syncAdminUi();
                openLoginModal();
                throw new Error(data.message || 'Sesi admin berakhir. Silakan masuk kembali.');
            }
            if (!res.ok || data.status === 'error') {
                throw new Error(data.message || 'Gagal menghapus wilayah.');
            }
            if (data.snapshot) snapshot = data.snapshot;
            state.selectedCityId = null;
            renderAll();
            showFeedback('ok', data.message || 'Data wilayah telah dihapus.');
        } catch (err) {
            showFeedback('error', err.message || 'Gagal menghapus wilayah.');
        } finally {
            if (hapusBtn) {
                hapusBtn.textContent = 'Hapus';
                hapusBtn.removeAttribute('aria-busy');
                hapusBtn.disabled = !findCityById(state.selectedCityId);
            }
        }
    }

    const MODAL_FIELD_MAP = {
        kode: 'input-kode',
        nama: 'input-nama',
        provinsi: 'input-provinsi',
        latitude: 'input-lat',
        longitude: 'input-lon',
    };

    function clearFieldError(fieldKey) {
        const inputId = MODAL_FIELD_MAP[fieldKey];
        const inputEl = inputId ? document.getElementById(inputId) : null;
        const errEl = document.getElementById('err-' + fieldKey);
        if (inputEl) {
            inputEl.classList.remove('is-invalid', 'is-shake');
            inputEl.removeAttribute('aria-invalid');
        }
        if (errEl) errEl.textContent = '';
    }

    function markFieldError(fieldKey, message) {
        const inputId = MODAL_FIELD_MAP[fieldKey];
        const inputEl = inputId ? document.getElementById(inputId) : null;
        const errEl = document.getElementById('err-' + fieldKey);
        if (errEl) errEl.textContent = message;
        if (inputEl) {
            inputEl.setAttribute('aria-invalid', 'true');
            inputEl.classList.add('is-invalid');
            if (!prefersReducedMotion()) {
                inputEl.classList.remove('is-shake');
                void inputEl.offsetWidth;
                inputEl.classList.add('is-shake');
            }
        }
        return inputEl;
    }

    function clearModalErrors() {
        const errBox = document.getElementById('error-modal-umum');
        if (errBox) {
            errBox.hidden = true;
            errBox.textContent = '';
        }
        Object.keys(MODAL_FIELD_MAP).forEach(clearFieldError);
    }

    function trapModalFocus(modal) {
        const selector = 'button:not(:disabled), [href], input:not(:disabled), select:not(:disabled), textarea:not(:disabled), [tabindex]:not([tabindex="-1"])';
        const onKeydown = (e) => {
            if (e.key !== 'Tab') return;
            const focusable = [...modal.querySelectorAll(selector)].filter((el) => !el.hidden && el.offsetParent !== null);
            if (focusable.length === 0) return;
            const first = focusable[0];
            const last = focusable[focusable.length - 1];
            if (e.shiftKey && document.activeElement === first) {
                e.preventDefault();
                last.focus();
            } else if (!e.shiftKey && document.activeElement === last) {
                e.preventDefault();
                first.focus();
            }
        };
        modal.addEventListener('keydown', onKeydown);
        return () => modal.removeEventListener('keydown', onKeydown);
    }

    function openModal() {
        if (!state.admin || !state.admin.logged_in) {
            showFeedback('warning', 'Masuk sebagai admin terlebih dahulu untuk menambah data wilayah.');
            openLoginModal();
            return;
        }
        const modal = document.getElementById('modal-tambah-kota');
        if (!modal) return;
        if (modalCloseTimer) {
            clearTimeout(modalCloseTimer);
            modalCloseTimer = null;
        }
        state.lastFocusBeforeModal = document.activeElement;
        clearModalErrors();
        modal.hidden = false;
        document.body.classList.add('modal-open');

        if (releaseModalFocusTrap) releaseModalFocusTrap();
        releaseModalFocusTrap = trapModalFocus(modal);

        requestAnimationFrame(() => {
            modal.classList.add('is-open');
            document.getElementById('input-kode')?.focus();
        });
    }

    function closeModal() {
        const modal = document.getElementById('modal-tambah-kota');
        if (!modal || modal.hidden) return;

        modal.classList.remove('is-open');
        document.body.classList.remove('modal-open');
        if (releaseModalFocusTrap) {
            releaseModalFocusTrap();
            releaseModalFocusTrap = null;
        }

        const finishClose = () => {
            modal.hidden = true;
            if (state.lastFocusBeforeModal && typeof state.lastFocusBeforeModal.focus === 'function') {
                state.lastFocusBeforeModal.focus();
            }
        };

        if (prefersReducedMotion()) {
            finishClose();
            return;
        }
        modalCloseTimer = setTimeout(finishClose, 220);
    }

    const LOGIN_FIELD_MAP = {
        username: { input: 'login-username', err: 'err-login-username' },
        password: { input: 'login-password', err: 'err-login-password' },
    };

    function clearLoginFieldError(fieldKey) {
        const meta = LOGIN_FIELD_MAP[fieldKey];
        if (!meta) return;
        const inputEl = document.getElementById(meta.input);
        const errEl = document.getElementById(meta.err);
        if (inputEl) {
            inputEl.classList.remove('is-invalid', 'is-shake');
            inputEl.removeAttribute('aria-invalid');
        }
        if (errEl) errEl.textContent = '';
    }

    function markLoginFieldError(fieldKey, message) {
        const meta = LOGIN_FIELD_MAP[fieldKey];
        if (!meta) return null;
        const inputEl = document.getElementById(meta.input);
        const errEl = document.getElementById(meta.err);
        if (errEl) errEl.textContent = message;
        if (inputEl) {
            inputEl.setAttribute('aria-invalid', 'true');
            inputEl.classList.add('is-invalid');
            if (!prefersReducedMotion()) {
                inputEl.classList.remove('is-shake');
                void inputEl.offsetWidth;
                inputEl.classList.add('is-shake');
            }
        }
        return inputEl;
    }

    function clearLoginErrors() {
        const errBox = document.getElementById('error-login-umum');
        if (errBox) {
            errBox.hidden = true;
            errBox.textContent = '';
        }
        Object.keys(LOGIN_FIELD_MAP).forEach(clearLoginFieldError);
    }

    function openLoginModal() {
        const modal = document.getElementById('modal-login-admin');
        if (!modal) return;
        if (loginCloseTimer) {
            clearTimeout(loginCloseTimer);
            loginCloseTimer = null;
        }
        state.lastFocusBeforeModal = document.activeElement;
        clearLoginErrors();
        modal.hidden = false;
        document.body.classList.add('modal-open');

        if (releaseModalFocusTrap) releaseModalFocusTrap();
        releaseModalFocusTrap = trapModalFocus(modal);

        requestAnimationFrame(() => {
            modal.classList.add('is-open');
            document.getElementById('login-username')?.focus();
        });
    }

    function closeLoginModal() {
        const modal = document.getElementById('modal-login-admin');
        if (!modal || modal.hidden) return;

        modal.classList.remove('is-open');
        document.body.classList.remove('modal-open');
        if (releaseModalFocusTrap) {
            releaseModalFocusTrap();
            releaseModalFocusTrap = null;
        }

        const finishClose = () => {
            modal.hidden = true;
            if (state.lastFocusBeforeModal && typeof state.lastFocusBeforeModal.focus === 'function') {
                state.lastFocusBeforeModal.focus();
            }
        };

        if (prefersReducedMotion()) {
            finishClose();
            return;
        }
        loginCloseTimer = setTimeout(finishClose, 220);
    }

    async function handleLoginAdmin(event) {
        event.preventDefault();
        clearLoginErrors();

        const payload = {
            username: document.getElementById('login-username').value.trim(),
            password: document.getElementById('login-password').value,
        };

        const btn = document.getElementById('btn-submit-login');
        const btnLabel = btn?.querySelector('.btn-label');
        const btnSpinner = btn?.querySelector('.btn-spinner');

        if (btn) {
            btn.disabled = true;
            btn.setAttribute('aria-busy', 'true');
        }
        if (btnSpinner) btnSpinner.hidden = false;
        if (btnLabel) btnLabel.textContent = 'Memeriksa...';

        try {
            const res = await fetch(apiUrl('/panel/admin/login'), {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
                body: JSON.stringify(payload),
            });
            const data = await res.json();

            if (!res.ok || data.status === 'error') {
                const errBox = document.getElementById('error-login-umum');
                if (errBox) {
                    errBox.hidden = false;
                    errBox.textContent = data.message || 'Gagal masuk sebagai admin.';
                }
                if (data.errors) {
                    let firstInvalidEl = null;
                    Object.entries(data.errors).forEach(([k, v]) => {
                        const fieldEl = markLoginFieldError(k, v);
                        if (!firstInvalidEl && fieldEl) firstInvalidEl = fieldEl;
                    });
                    firstInvalidEl?.focus();
                } else {
                    markLoginFieldError('password', '');
                    document.getElementById('login-password')?.focus();
                }
                return;
            }

            state.admin = data.admin || { logged_in: true, username: payload.username, nama: payload.username };
            document.getElementById('form-login-admin')?.reset();
            closeLoginModal();
            syncAdminUi();
            showFeedback('ok', data.message || 'Berhasil masuk ke mode admin.');
        } catch (err) {
            const errBox = document.getElementById('error-login-umum');
            if (errBox) {
                errBox.hidden = false;
                errBox.textContent = 'Koneksi gagal. Periksa jaringan lalu coba lagi.';
            }
        } finally {
            if (btn) {
                btn.disabled = false;
                btn.removeAttribute('aria-busy');
            }
            if (btnSpinner) btnSpinner.hidden = true;
            if (btnLabel) btnLabel.textContent = 'Masuk';
        }
    }

    async function handleLogoutAdmin() {
        showFeedback('loading', 'Mengakhiri sesi admin...');
        try {
            const res = await fetch(apiUrl('/panel/admin/logout'), {
                method: 'POST',
                headers: { Accept: 'application/json' },
            });
            const data = await res.json();
            state.admin = data.admin || { logged_in: false, username: null, nama: null };
            closeModal();
            syncAdminUi();
            showFeedback('ok', data.message || 'Sesi admin telah diakhiri.');
        } catch (err) {
            showFeedback('error', 'Gagal mengakhiri sesi admin. Coba ulangi.');
        }
    }

    function setMobileDrawerOpen(willOpen) {
        const drawer = document.getElementById('panel-nav-mobile');
        const menuBtn = document.getElementById('btn-menu-mobile');
        if (!drawer) return;

        if (drawerCloseTimer) {
            clearTimeout(drawerCloseTimer);
            drawerCloseTimer = null;
        }

        menuBtn?.setAttribute('aria-expanded', String(willOpen));

        if (willOpen) {
            drawer.hidden = false;
            requestAnimationFrame(() => drawer.classList.add('is-open'));
            return;
        }

        drawer.classList.remove('is-open');
        if (prefersReducedMotion()) {
            drawer.hidden = true;
            return;
        }
        drawerCloseTimer = setTimeout(() => {
            drawer.hidden = true;
        }, 200);
    }

    async function handleTambahKota(event) {
        event.preventDefault();
        clearModalErrors();

        const payload = {
            kode: document.getElementById('input-kode').value.trim(),
            nama: document.getElementById('input-nama').value.trim(),
            provinsi: document.getElementById('input-provinsi').value,
            latitude: document.getElementById('input-lat').value.trim(),
            longitude: document.getElementById('input-lon').value.trim(),
        };

        const btn = document.getElementById('btn-simpan-kota');
        const btnLabel = btn?.querySelector('.btn-label');
        const btnSpinner = btn?.querySelector('.btn-spinner');

        if (btn) {
            btn.disabled = true;
            btn.setAttribute('aria-busy', 'true');
        }
        if (btnSpinner) btnSpinner.hidden = false;
        if (btnLabel) btnLabel.textContent = 'Menyimpan...';

        try {
            const res = await fetch(apiUrl('/panel/kota'), {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
                body: JSON.stringify(payload),
            });
            const data = await res.json();

            if (res.status === 401) {
                state.admin = { logged_in: false, username: null, nama: null };
                closeModal();
                syncAdminUi();
                showFeedback('warning', data.message || 'Sesi admin berakhir. Masuk kembali untuk menyimpan.');
                openLoginModal();
                return;
            }

            if (!res.ok || data.status === 'error') {
                const errBox = document.getElementById('error-modal-umum');
                if (errBox) {
                    errBox.hidden = false;
                    errBox.textContent = data.message || 'Gagal menyimpan data wilayah.';
                }
                if (data.errors) {
                    let firstInvalidEl = null;
                    Object.entries(data.errors).forEach(([k, v]) => {
                        const fieldEl = markFieldError(k, v);
                        if (!firstInvalidEl && fieldEl) firstInvalidEl = fieldEl;
                    });
                    firstInvalidEl?.focus();
                }
                return;
            }

            if (data.snapshot) snapshot = data.snapshot;
            if (data.kota && data.kota.id) {
                state.selectedCityId = Number(data.kota.id);
            }
            document.getElementById('form-tambah-kota').reset();
            closeModal();
            renderAll();
            showFeedback('ok', data.message || 'Wilayah baru berhasil ditambahkan.');
        } catch (err) {
            const errBox = document.getElementById('error-modal-umum');
            if (errBox) {
                errBox.hidden = false;
                errBox.textContent = 'Gagal menyimpan data wilayah. Coba lagi beberapa saat.';
            }
        } finally {
            if (btn) {
                btn.disabled = false;
                btn.removeAttribute('aria-busy');
            }
            if (btnSpinner) btnSpinner.hidden = true;
            if (btnLabel) btnLabel.textContent = 'Simpan Wilayah';
        }
    }

    function syncSearchInputs(value) {
        state.searchQuery = value;
        state.page = 1;
        ['cari-global', 'cari-mobile', 'filter-katalog'].forEach((id) => {
            const el = document.getElementById(id);
            if (el && el.value !== value) el.value = value;
        });

        const hasQuery = value.trim().length > 0;
        const clearGlobal = document.getElementById('btn-clear-cari-global');
        const clearCatalog = document.getElementById('btn-clear-filter-katalog');
        if (clearGlobal) clearGlobal.hidden = !hasQuery;
        if (clearCatalog) clearCatalog.hidden = !hasQuery;

        renderCatalog();
    }

    function initScrollBehavior() {
        const header = document.getElementById('site-header');
        const updateHeaderScroll = () => {
            if (!header) return;
            header.classList.toggle('is-scrolled', window.scrollY > 8);
        };
        updateHeaderScroll();
        window.addEventListener('scroll', updateHeaderScroll, { passive: true });

        const sectionIds = ['peta-wilayah', 'pantauan-terpadu', 'komparasi-wilayah', 'katalog-wilayah'];
        const navLinks = [...document.querySelectorAll('[data-nav-target]')];

        const setActiveNav = (activeId) => {
            navLinks.forEach((link) => {
                const active = link.getAttribute('data-nav-target') === activeId;
                link.classList.toggle('is-active', active);
                if (active) {
                    link.setAttribute('aria-current', 'location');
                } else {
                    link.removeAttribute('aria-current');
                }
            });
        };

        if (typeof window.IntersectionObserver === 'function') {
            const visibleMap = new Map();
            const observer = new IntersectionObserver(
                (entries) => {
                    entries.forEach((entry) => {
                        visibleMap.set(entry.target.id, entry.isIntersecting ? entry.intersectionRatio : 0);
                    });
                    let bestId = null;
                    let bestRatio = 0;
                    sectionIds.forEach((id) => {
                        const r = visibleMap.get(id) || 0;
                        if (r > bestRatio) {
                            bestRatio = r;
                            bestId = id;
                        }
                    });
                    if (bestId) setActiveNav(bestId);
                },
                { rootMargin: '-20% 0px -55% 0px', threshold: [0, 0.2, 0.5] }
            );

            sectionIds.forEach((id) => {
                const sec = document.getElementById(id);
                if (sec) observer.observe(sec);
            });
        }
    }

    function bindEvents() {
        document.getElementById('btn-tema')?.addEventListener('click', toggleTheme);
        document.getElementById('btn-masuk-admin')?.addEventListener('click', openLoginModal);
        document.getElementById('btn-masuk-admin-mobile')?.addEventListener('click', () => {
            setMobileDrawerOpen(false);
            openLoginModal();
        });
        document.getElementById('btn-keluar-admin')?.addEventListener('click', handleLogoutAdmin);
        document.getElementById('btn-keluar-admin-mobile')?.addEventListener('click', () => {
            setMobileDrawerOpen(false);
            handleLogoutAdmin();
        });
        document.getElementById('btn-tutup-login')?.addEventListener('click', closeLoginModal);
        document.getElementById('btn-batal-login')?.addEventListener('click', closeLoginModal);
        document.getElementById('form-login-admin')?.addEventListener('submit', handleLoginAdmin);

        document.getElementById('btn-toggle-password')?.addEventListener('click', (e) => {
            const input = document.getElementById('login-password');
            const iconLihat = document.getElementById('ikon-pass-lihat');
            const iconSembunyi = document.getElementById('ikon-pass-sembunyi');
            if (!input) return;
            const willShow = input.type === 'password';
            input.type = willShow ? 'text' : 'password';
            e.currentTarget.setAttribute('aria-pressed', String(willShow));
            e.currentTarget.setAttribute('aria-label', willShow ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
            if (iconLihat) iconLihat.hidden = willShow;
            if (iconSembunyi) iconSembunyi.hidden = !willShow;
        });

        Object.entries(LOGIN_FIELD_MAP).forEach(([fieldKey, meta]) => {
            document.getElementById(meta.input)?.addEventListener('input', () => clearLoginFieldError(fieldKey));
        });

        const loginModal = document.getElementById('modal-login-admin');
        loginModal?.addEventListener('click', (e) => {
            if (e.target === loginModal) closeLoginModal();
        });

        document.getElementById('btn-buka-modal')?.addEventListener('click', openModal);
        document.getElementById('btn-buka-modal-mobile')?.addEventListener('click', () => {
            setMobileDrawerOpen(false);
            openModal();
        });
        document.getElementById('btn-tutup-modal')?.addEventListener('click', closeModal);
        document.getElementById('btn-batal-modal')?.addEventListener('click', closeModal);
        document.getElementById('form-tambah-kota')?.addEventListener('submit', handleTambahKota);

        Object.entries(MODAL_FIELD_MAP).forEach(([fieldKey, inputId]) => {
            const el = document.getElementById(inputId);
            if (!el) return;
            const eventName = el.tagName === 'SELECT' ? 'change' : 'input';
            el.addEventListener(eventName, () => clearFieldError(fieldKey));
        });

        const modal = document.getElementById('modal-tambah-kota');
        modal?.addEventListener('click', (e) => {
            if (e.target === modal) closeModal();
        });

        const menuBtn = document.getElementById('btn-menu-mobile');
        const mobileDrawer = document.getElementById('panel-nav-mobile');
        menuBtn?.addEventListener('click', () => {
            const isOpen = mobileDrawer && !mobileDrawer.hidden && mobileDrawer.classList.contains('is-open');
            setMobileDrawerOpen(!isOpen);
        });
        mobileDrawer?.querySelectorAll('a').forEach((link) => {
            link.addEventListener('click', () => setMobileDrawerOpen(false));
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                closeModal();
                closeLoginModal();
                if (mobileDrawer && !mobileDrawer.hidden) {
                    setMobileDrawerOpen(false);
                }
            }
        });

        document.getElementById('btn-perbarui-data')?.addEventListener('click', handlePerbaruiData);
        document.getElementById('btn-hapus-kota-aktif')?.addEventListener('click', handleHapusKotaAktif);

        ['cari-global', 'cari-mobile', 'filter-katalog'].forEach((id) => {
            document.getElementById(id)?.addEventListener('input', (e) => {
                syncSearchInputs(e.target.value);
            });
        });

        document.getElementById('btn-clear-cari-global')?.addEventListener('click', () => {
            syncSearchInputs('');
            document.getElementById('cari-global')?.focus();
        });

        document.getElementById('btn-clear-filter-katalog')?.addEventListener('click', () => {
            syncSearchInputs('');
            document.getElementById('filter-katalog')?.focus();
        });

        document.querySelectorAll('[data-prov-filter]').forEach((btn) => {
            btn.addEventListener('click', () => {
                state.provFilter = btn.getAttribute('data-prov-filter') || 'ALL';
                state.page = 1;
                document.querySelectorAll('[data-prov-filter]').forEach((b) => {
                    const active = b === btn;
                    b.classList.toggle('chip-active', active);
                    b.setAttribute('aria-pressed', String(active));
                });
                renderMapData();
                fitMapToFilter();
                renderCatalog();
            });
        });

        document.getElementById('cek-radius-cakupan')?.addEventListener('change', (e) => {
            state.showOverlay = e.target.checked;
            renderMapData();

            if (state.showOverlay && mapInstance && window.L) {
                const selected = findCityById(state.selectedCityId);
                if (selected && selected.latitude !== null && selected.longitude !== null) {
                    const points = [[selected.latitude, selected.longitude]];
                    const nearest = findNearestQuakeForCity(selected);
                    if (nearest && nearest.quake && nearest.distanceKm <= 800) {
                        points.push([nearest.quake.latitude, nearest.quake.longitude]);
                    }
                    if (points.length > 1) {
                        mapInstance.fitBounds(window.L.latLngBounds(points), { padding: [70, 70], maxZoom: 8 });
                    } else {
                        mapInstance.setView([selected.latitude, selected.longitude], 7);
                    }
                }
            }
        });

        document.getElementById('btn-layer-peta')?.addEventListener('click', () => {
            state.mapStyle = 'map';
            document.getElementById('btn-layer-peta').classList.add('chip-active');
            document.getElementById('btn-layer-peta').setAttribute('aria-pressed', 'true');
            document.getElementById('btn-layer-satelit').classList.remove('chip-active');
            document.getElementById('btn-layer-satelit').setAttribute('aria-pressed', 'false');
            updateMapTheme();
        });

        document.getElementById('btn-layer-satelit')?.addEventListener('click', () => {
            state.mapStyle = 'satellite';
            document.getElementById('btn-layer-satelit').classList.add('chip-active');
            document.getElementById('btn-layer-satelit').setAttribute('aria-pressed', 'true');
            document.getElementById('btn-layer-peta').classList.remove('chip-active');
            document.getElementById('btn-layer-peta').setAttribute('aria-pressed', 'false');
            updateMapTheme();
        });

        document.getElementById('btn-zoom-in')?.addEventListener('click', () => {
            if (usingSvgFallback) {
                svgZoom = Math.min(3, svgZoom + 0.35);
                renderSvgFallbackMap();
            } else if (mapInstance) {
                mapInstance.zoomIn();
            }
        });

        document.getElementById('btn-zoom-out')?.addEventListener('click', () => {
            if (usingSvgFallback) {
                svgZoom = Math.max(1, svgZoom - 0.35);
                renderSvgFallbackMap();
            } else if (mapInstance) {
                mapInstance.zoomOut();
            }
        });

        document.getElementById('btn-reset-peta')?.addEventListener('click', () => {
            if (usingSvgFallback) {
                svgZoom = 1;
                renderSvgFallbackMap();
            } else if (mapInstance) {
                mapInstance.setView([2.05, 98.45], 6);
            }
        });

        document.getElementById('pilih-kota-detail')?.addEventListener('change', (e) => {
            pulseSelectControl(e.target);
            selectCity(Number(e.target.value), false);
        });

        document.getElementById('btn-set-komparasi-a')?.addEventListener('click', () => {
            if (!state.selectedCityId) return;
            const city = findCityById(state.selectedCityId);
            state.compAId = state.selectedCityId;
            const selA = document.getElementById('pilih-komparasi-a');
            if (selA) {
                selA.value = String(state.compAId);
                pulseSelectControl(selA);
            }
            renderComparator(true);
            if (city) showFeedback('ok', `${city.nama} ditetapkan sebagai Wilayah A.`);
            document.getElementById('komparasi-wilayah')?.scrollIntoView({ behavior: prefersReducedMotion() ? 'auto' : 'smooth', block: 'start' });
        });

        document.getElementById('btn-set-komparasi-b')?.addEventListener('click', () => {
            if (!state.selectedCityId) return;
            const city = findCityById(state.selectedCityId);
            state.compBId = state.selectedCityId;
            const selB = document.getElementById('pilih-komparasi-b');
            if (selB) {
                selB.value = String(state.compBId);
                pulseSelectControl(selB);
            }
            renderComparator(true);
            if (city) showFeedback('ok', `${city.nama} ditetapkan sebagai Wilayah B.`);
            document.getElementById('komparasi-wilayah')?.scrollIntoView({ behavior: prefersReducedMotion() ? 'auto' : 'smooth', block: 'start' });
        });

        document.getElementById('pilih-komparasi-a')?.addEventListener('change', (e) => {
            state.compAId = Number(e.target.value);
            pulseSelectControl(e.target);
            renderComparator(true);
        });

        document.getElementById('pilih-komparasi-b')?.addEventListener('change', (e) => {
            state.compBId = Number(e.target.value);
            pulseSelectControl(e.target);
            renderComparator(true);
        });

        document.getElementById('btn-tukar-komparasi')?.addEventListener('click', (e) => {
            const btn = e.currentTarget;
            btn.classList.toggle('is-flipped');

            const temp = state.compAId;
            state.compAId = state.compBId;
            state.compBId = temp;
            const selA = document.getElementById('pilih-komparasi-a');
            const selB = document.getElementById('pilih-komparasi-b');
            if (selA) selA.value = String(state.compAId);
            if (selB) selB.value = String(state.compBId);
            renderComparator(true);
        });

        document.getElementById('filter-status-data')?.addEventListener('change', (e) => {
            state.dataFilter = e.target.value;
            state.page = 1;
            pulseSelectControl(e.target);
            renderCatalog();
        });

        document.getElementById('btn-view-kartu')?.addEventListener('click', () => {
            state.viewMode = 'card';
            state.page = 1;
            document.getElementById('btn-view-kartu').classList.add('chip-active');
            document.getElementById('btn-view-kartu').setAttribute('aria-pressed', 'true');
            document.getElementById('btn-view-tabel').classList.remove('chip-active');
            document.getElementById('btn-view-tabel').setAttribute('aria-pressed', 'false');
            renderCatalog();
        });

        document.getElementById('btn-view-tabel')?.addEventListener('click', () => {
            state.viewMode = 'table';
            state.page = 1;
            document.getElementById('btn-view-tabel').classList.add('chip-active');
            document.getElementById('btn-view-tabel').setAttribute('aria-pressed', 'true');
            document.getElementById('btn-view-kartu').classList.remove('chip-active');
            document.getElementById('btn-view-kartu').setAttribute('aria-pressed', 'false');
            renderCatalog();
        });

        document.getElementById('btn-reset-filter')?.addEventListener('click', () => {
            state.provFilter = 'ALL';
            state.dataFilter = 'all';
            document.getElementById('filter-status-data').value = 'all';
            document.querySelectorAll('[data-prov-filter]').forEach((b) => {
                const isAll = b.getAttribute('data-prov-filter') === 'ALL';
                b.classList.toggle('chip-active', isAll);
                b.setAttribute('aria-pressed', String(isAll));
            });
            syncSearchInputs('');
            renderMapData();
            fitMapToFilter();
        });

        document.getElementById('btn-hal-sebelumnya')?.addEventListener('click', () => {
            if (state.page > 1) {
                state.page--;
                renderCatalog();
            }
        });

        document.getElementById('btn-hal-berikutnya')?.addEventListener('click', () => {
            state.page++;
            renderCatalog();
        });
    }

    document.addEventListener('DOMContentLoaded', () => {
        syncThemeButton();
        bindEvents();
        initScrollBehavior();
        renderAll();
        initMap();
    });
})();

(function () {
    'use strict';

    const BASE_URL = (window.WILAYAH_BASE_URL || '').replace(/\/$/, '');
    const initialEl = document.getElementById('initial-snapshot');
    let snapshot = initialEl ? JSON.parse(initialEl.textContent || '{}') : { kota: [], ringkasan: [], statistik: {}, status_layanan: {}, batas_km: 500 };

    const VIEW_ALIASES = {
        peta: 'peta',
        'peta-wilayah': 'peta',
        pantauan: 'pantauan',
        'pantauan-terpadu': 'pantauan',
        komparasi: 'komparasi',
        'komparasi-wilayah': 'komparasi',
        katalog: 'katalog',
        'katalog-wilayah': 'katalog',
    };

    const state = {
        activeView: 'peta',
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
        isUpdatingData: false,
    };

    let mapInstance = null;
    let mapInitialized = false;
    let tileLayer = null;
    let labelLayer = null;
    let cityLayer = null;
    let quakeLayer = null;
    let overlayLayer = null;
    let usingSvgFallback = false;
    let svgZoom = 1;
    let feedbackTimer = null;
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

    const BULAN_ID = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

    function formatWaktuWib(raw, options = {}) {
        if (!raw) return '-';
        const { assumeUtc = false, withSeconds = false } = options;
        const text = String(raw).trim();
        if (!text || text === '-') return '-';

        let iso = text;
        if (/^\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}(:\d{2})?$/.test(text)) {
            const normalized = text.replace(' ', 'T');
            iso = assumeUtc ? `${normalized}Z` : `${normalized}+07:00`;
        }

        const dt = new Date(iso);
        if (Number.isNaN(dt.getTime())) {
            return text.replace('T', ' ');
        }

        // Convert UTC epoch to WIB (UTC+7) reliably regardless of client OS timezone.
        const wib = new Date(dt.getTime() + 7 * 60 * 60 * 1000);
        const pad = (n) => String(n).padStart(2, '0');
        const dd = pad(wib.getUTCDate());
        const mon = BULAN_ID[wib.getUTCMonth()] || '';
        const yyyy = wib.getUTCFullYear();
        const hh = pad(wib.getUTCHours());
        const mm = pad(wib.getUTCMinutes());
        const ss = pad(wib.getUTCSeconds());
        return withSeconds
            ? `${dd} ${mon} ${yyyy}, ${hh}:${mm}:${ss} WIB`
            : `${dd} ${mon} ${yyyy}, ${hh}:${mm} WIB`;
    }

    function classifyRain(mm) {
        if (mm === null || mm === undefined || mm === '') return 'Belum tersedia';
        const val = Number(mm);
        if (Number.isNaN(val)) return 'Belum tersedia';
        if (val <= 0) return 'Tidak ada hujan';
        if (val < 0.5) return 'Gerimis sangat ringan';
        if (val < 5) return 'Hujan ringan';
        if (val < 10) return 'Hujan sedang';
        return 'Hujan lebat';
    }

    function classifyTempZone(suhu) {
        const val = Number(suhu);
        if (Number.isNaN(val)) return { pct: 50, label: 'Suhu terpantau' };
        const pct = Math.max(4, Math.min(96, Math.round(((val - 15) / (38 - 15)) * 100)));
        if (val <= 22) return { pct, label: 'Sejuk dataran tinggi' };
        if (val < 28) return { pct, label: 'Hangat tropis' };
        if (val < 32) return { pct, label: 'Cerah hangat' };
        return { pct, label: 'Panas pesisir' };
    }

    function classifyMagnitudeTier(mag) {
        const val = Number(mag);
        if (Number.isNaN(val) || val < 3.0) return { level: 1, label: 'Ringan (< M 3.0)' };
        if (val < 4.5) return { level: 2, label: 'Terasa (M 3.0 - 4.4)' };
        if (val < 5.5) return { level: 3, label: 'Sedang (M 4.5 - 5.4)' };
        if (val < 6.5) return { level: 4, label: 'Kuat (M 5.5 - 6.4)' };
        return { level: 5, label: 'Besar (>= M 6.5)' };
    }

    function animateMetricElement(el, targetValue) {
        if (!el) return;
        const target = Number(targetValue ?? 0);
        if (Number.isNaN(target) || prefersReducedMotion()) {
            el.textContent = String(targetValue ?? 0);
            return;
        }
        const from = Number(String(el.textContent || '').replace(/[^\d.-]/g, ''));
        const start = Number.isNaN(from) ? 0 : from;
        const duration = 420;
        const startTime = performance.now();

        el.classList.remove('is-updated');
        void el.offsetWidth;
        el.classList.add('is-updated');

        if (start === target) {
            el.textContent = String(target);
            return;
        }

        const tick = (now) => {
            const progress = Math.min(1, (now - startTime) / duration);
            const eased = 1 - Math.pow(1 - progress, 3);
            el.textContent = String(Math.round(start + (target - start) * eased));
            if (progress < 1) {
                requestAnimationFrame(tick);
            } else {
                el.textContent = String(target);
            }
        };
        requestAnimationFrame(tick);
    }

    function updateMapCoordReadout(lat, lon) {
        const el = document.getElementById('peta-koordinat-nilai');
        if (!el) return;
        if (lat === null || lon === null || lat === undefined || lon === undefined) {
            el.textContent = '2.0500, 98.4500';
            return;
        }
        el.textContent = `${Number(lat).toFixed(4)}, ${Number(lon).toFixed(4)}`;
    }

    function getLastUpdatedText(city) {
        if (!city) return '-';
        if (city.cuaca && city.cuaca.waktu) {
            return formatWaktuWib(city.cuaca.waktu, { assumeUtc: false });
        }
        if (city.cuaca && city.cuaca.created_at) {
            return formatWaktuWib(city.cuaca.created_at, { assumeUtc: true });
        }
        if (city.gempa && city.gempa.length > 0) {
            const g = city.gempa[0];
            return formatWaktuWib(g.waktu || g.created_at, { assumeUtc: !g.waktu });
        }
        if (city.created_at) {
            return formatWaktuWib(city.created_at, { assumeUtc: false });
        }
        return '-';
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
                city: '#475569',
                weather: '#1d4ed8',
                markerHalo: '#ffffff',
                quake: '#dc2626',
                radiusRing: '#0b6677',
                selected: '#0f172a',
                svgBg: '#ebe6dc',
                svgGrid: '#b6afa2',
                svgText: '#38444e',
            };
        }
        return {
            city: '#cbd5e1',
            weather: '#38bdf8',
            markerHalo: '#080d12',
            quake: '#ff6b57',
            radiusRing: '#35c0d6',
            selected: '#ffffff',
            svgBg: '#080d12',
            svgGrid: '#223142',
            svgText: '#8fa3b7',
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
        if (mapInitialized) return;
        const container = document.getElementById('peta-leaflet');
        const fallback = document.getElementById('peta-svg-fallback');
        if (!container) return;

        mapInitialized = true;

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

        mapInstance.on('mousemove', (e) => {
            if (e && e.latlng) {
                updateMapCoordReadout(e.latlng.lat, e.latlng.lng);
            }
        });
        mapInstance.on('mouseout', () => {
            const selected = findCityById(state.selectedCityId);
            if (selected && selected.latitude !== null && selected.longitude !== null) {
                updateMapCoordReadout(selected.latitude, selected.longitude);
            }
        });
        mapInstance.on('popupopen', (e) => {
            const popupEl = e.popup && e.popup.getElement ? e.popup.getElement() : null;
            if (!popupEl) return;
            popupEl.querySelectorAll('[data-popup-pantauan]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const id = Number(btn.getAttribute('data-popup-pantauan'));
                    if (id) selectCity(id, true);
                });
            });
        });

        renderMapData();
        fitMapToFilter();
    }

    function getFilteredCitiesForMap() {
        const list = getKotaList();
        if (state.provFilter === 'ALL') return list;
        return list.filter((k) => k.provinsi === state.provFilter);
    }

    function renderMapData(popupTarget = null) {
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
                { km: batasKm, dash: '8 6', weight: 2, fillOpacity: 0.06 },
            ];

            rings.forEach((ring) => {
                window.L.circle([selected.latitude, selected.longitude], {
                    radius: ring.km * 1000,
                    color: colors.radiusRing,
                    weight: ring.weight,
                    dashArray: ring.dash,
                    fillColor: colors.radiusRing,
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

        let selectedMarker = null;

        if (!prefersReducedMotion() && selected && selected.latitude !== null && selected.longitude !== null) {
            window.L.marker([selected.latitude, selected.longitude], {
                interactive: false,
                icon: window.L.divIcon({
                    className: '',
                    html: '<span class="map-selected-ripple" aria-hidden="true"></span>',
                    iconSize: [0, 0],
                }),
            }).addTo(overlayLayer);
        }

        cities.forEach((k) => {
            if (k.latitude === null || k.longitude === null) return;
            const isSelected = Number(k.id) === Number(state.selectedCityId);
            const hasWeather = Boolean(k.cuaca);
            const fillColor = hasWeather ? colors.weather : colors.city;

            const marker = window.L.circleMarker([k.latitude, k.longitude], {
                radius: isSelected ? 10 : (hasWeather ? 7 : 5.5),
                color: isSelected ? colors.selected : colors.markerHalo,
                weight: isSelected ? 3 : 2,
                fillColor: fillColor,
                fillOpacity: 0.96,
            });

            const cuacaLine = k.cuaca
                ? `${escapeHtml(k.cuaca.suhu)}&deg;C &middot; Hujan ${escapeHtml(k.cuaca.hujan)} mm (${escapeHtml(classifyRain(k.cuaca.hujan))})`
                : 'Belum ada laporan cuaca';

            marker.bindPopup(
                `<div class="map-popup-card">` +
                `<span class="map-popup-meta">${escapeHtml(k.provinsi)} &middot; Kode ${escapeHtml(k.kode)}</span>` +
                `<strong class="map-popup-title">${escapeHtml(k.nama)}</strong>` +
                `<span class="map-popup-reading">${cuacaLine}</span>` +
                `<button type="button" class="map-popup-btn" data-popup-pantauan="${k.id}">Lihat Pantauan</button>` +
                `</div>`
            );
            marker.on('click', () => {
                selectCity(k.id, false, { fromMap: true });
            });
            marker.addTo(cityLayer);
            if (isSelected) {
                selectedMarker = marker;
            }
        });

        if (selectedMarker && typeof selectedMarker.bringToFront === 'function') {
            selectedMarker.bringToFront();
        }

        let targetQuakeMarker = null;

        quakes.forEach((g) => {
            const marker = window.L.circleMarker([g.latitude, g.longitude], {
                radius: Math.max(8, Math.min(14, g.magnitudo * 1.9)),
                color: colors.quake,
                weight: 2.2,
                fillColor: colors.quake,
                fillOpacity: 0.28,
            });

            const targetText = g.kota
                ? `Terdekat: ${escapeHtml(g.kota)} (${g.jarak_km} km)`
                : `Di luar radius pantauan (${g.jarak_km} km)`;
            const popupAction = g.kota_id
                ? `<button type="button" class="map-popup-btn" data-popup-pantauan="${g.kota_id}">Buka Pantauan ${escapeHtml(g.kota || '')}</button>`
                : '';

            marker.bindPopup(
                `<div class="map-popup-card">` +
                `<span class="map-popup-meta">BMKG &middot; ${escapeHtml(formatWaktuWib(g.waktu, { assumeUtc: true }))}</span>` +
                `<strong class="map-popup-title">Gempa M ${escapeHtml(g.magnitudo)}</strong>` +
                `<span class="map-popup-reading">${escapeHtml(g.wilayah)}</span>` +
                `<span class="map-popup-reading">${targetText}</span>` +
                popupAction +
                `</div>`
            );
            marker.on('click', () => {
                if (g.kota_id) {
                    selectCity(g.kota_id, false, { fromMapQuakeId: g.gempa_id });
                }
            });
            marker.addTo(quakeLayer);
            if (popupTarget && popupTarget.quakeId && Number(g.gempa_id) === Number(popupTarget.quakeId)) {
                targetQuakeMarker = marker;
            }

            window.L.circleMarker([g.latitude, g.longitude], {
                radius: 3,
                stroke: false,
                fillColor: colors.quake,
                fillOpacity: 0.95,
                interactive: false,
            }).addTo(quakeLayer);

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

        if (targetQuakeMarker) {
            targetQuakeMarker.openPopup();
        } else if (popupTarget && popupTarget.city && selectedMarker) {
            selectedMarker.openPopup();
        }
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
        let selectedDot = '';
        cities.forEach((k) => {
            const cx = projX(k.longitude).toFixed(1);
            const cy = projY(k.latitude).toFixed(1);
            const isSelected = Number(k.id) === Number(state.selectedCityId);
            const hasWeather = Boolean(k.cuaca);
            const fill = hasWeather ? colors.weather : colors.city;
            const stroke = isSelected ? colors.selected : colors.markerHalo;
            const sw = isSelected ? 3 : 1.8;
            const r = isSelected ? 9 : (hasWeather ? 6.5 : 5);
            const circle = `<circle cx="${cx}" cy="${cy}" r="${r}" fill="${fill}" stroke="${stroke}" stroke-width="${sw}" data-svg-city="${k.id}" style="cursor:pointer"><title>${escapeHtml(k.nama)} (${escapeHtml(k.kode)})</title></circle>`;
            if (isSelected) {
                selectedDot = circle;
            } else {
                dots += circle;
            }
        });
        dots += selectedDot;

        quakes.forEach((g) => {
            if (g.longitude < minLon || g.longitude > maxLon || g.latitude < minLat || g.latitude > maxLat) {
                return;
            }
            const qx = projX(g.longitude).toFixed(1);
            const qy = projY(g.latitude).toFixed(1);
            if (state.showOverlay && g.kota_lat !== null && g.kota_lon !== null) {
                lines += `<line x1="${qx}" y1="${qy}" x2="${projX(g.kota_lon).toFixed(1)}" y2="${projY(g.kota_lat).toFixed(1)}" stroke="${colors.quake}" stroke-width="2" stroke-dasharray="5 5" />`;
            }
            dots += `<circle cx="${qx}" cy="${qy}" r="9" fill="${colors.quake}" fill-opacity="0.28" stroke="${colors.quake}" stroke-width="2.2" data-svg-quake="${g.kota_id || ''}" style="cursor:pointer"><title>Gempa M ${g.magnitudo}: ${escapeHtml(g.wilayah)}</title></circle>`;
            dots += `<circle cx="${qx}" cy="${qy}" r="2.8" fill="${colors.quake}" pointer-events="none" />`;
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

    function renderStats(animate = false) {
        const stats = snapshot.statistik || {};
        const perProv = stats.per_provinsi || {};
        const layanan = snapshot.status_layanan || {};
        const batas = Number(snapshot.batas_km || 500);

        const setText = (id, val) => {
            const el = document.getElementById(id);
            if (el) el.textContent = String(val);
        };

        const setMetric = (id, val) => {
            const el = document.getElementById(id);
            if (!el) return;
            if (animate) {
                animateMetricElement(el, val);
            } else {
                el.textContent = String(val);
            }
        };

        const totalKota = Number(stats.total_kota ?? 0);
        const countAceh = Number(perProv['ACEH'] ?? 0);
        const countSumut = Number(perProv['SUMATERA UTARA'] ?? 0);
        const countSumbar = Number(perProv['SUMATERA BARAT'] ?? 0);

        setMetric('stat-total-kota', totalKota);
        setText('stat-rincian-prov', `Aceh ${countAceh} · Sumatera Utara ${countSumut} · Sumatera Barat ${countSumbar}`);
        setMetric('stat-total-cuaca', stats.total_rekam_cuaca ?? 0);
        setText('stat-kota-cuaca', `${stats.kota_dengan_cuaca ?? 0} daerah terpantau`);
        setMetric('stat-total-gempa', stats.total_gempa ?? 0);
        setText('stat-cakupan-gempa', `${stats.gempa_dalam_cakupan ?? 0} dalam radius ${batas} km`);
        setText('count-all', totalKota);
        setText('count-aceh', countAceh);
        setText('count-sumut', countSumut);
        setText('count-sumbar', countSumbar);

        const denom = Math.max(1, totalKota);
        const pctAceh = ((countAceh / denom) * 100).toFixed(1);
        const pctSumut = ((countSumut / denom) * 100).toFixed(1);
        const pctSumbar = Math.max(0, 100 - Number(pctAceh) - Number(pctSumut)).toFixed(1);
        const barConfig = [
            { id: 'prov-bar-aceh', pct: pctAceh, name: 'Aceh', count: countAceh },
            { id: 'prov-bar-sumut', pct: pctSumut, name: 'Sumatera Utara', count: countSumut },
            { id: 'prov-bar-sumbar', pct: pctSumbar, name: 'Sumatera Barat', count: countSumbar },
        ];
        barConfig.forEach((b) => {
            const el = document.getElementById(b.id);
            if (!el) return;
            el.style.width = `${b.pct}%`;
            el.title = `${b.name}: ${b.count} daerah (klik untuk filter peta)`;
            el.setAttribute('aria-label', `Filter peta ke ${b.name}, ${b.count} daerah`);
        });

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
        const focusBrief = document.getElementById('peta-fokus-ringkas');
        const cuacaEl = document.getElementById('konten-cuaca-detail');
        const cuacaBadge = document.getElementById('cuaca-status-badge');
        const cuacaWaktu = document.getElementById('cuaca-waktu-terima');
        const gempaEl = document.getElementById('konten-gempa-detail');
        const gempaBadge = document.getElementById('gempa-status-badge');
        const gempaWaktu = document.getElementById('gempa-waktu-terima');

        if (!city) {
            if (focusName) focusName.textContent = 'Belum ada wilayah terpilih';
            if (focusCoord) focusCoord.textContent = '-';
            if (focusBrief) focusBrief.textContent = 'Belum ada data wilayah.';
            if (cuacaEl) {
                cuacaEl.innerHTML = `<div class="empty-inline"><p>Belum ada data wilayah. Perbarui data untuk memuat daftar wilayah.</p></div>`;
            }
            if (gempaEl) {
                gempaEl.innerHTML = `<div class="empty-inline"><p>Belum ada catatan gempa yang dapat ditampilkan.</p></div>`;
            }
            return;
        }

        const quakeMatch = findNearestQuakeForCity(city);

        if (focusName) focusName.textContent = `${city.nama} (${city.provinsi})`;
        if (focusCoord) focusCoord.textContent = `${city.kode} · ${formatCoord(city.latitude, city.longitude)}`;
        updateMapCoordReadout(city.latitude, city.longitude);
        if (focusBrief) {
            const briefParts = [];
            if (city.cuaca) {
                briefParts.push(`${city.cuaca.suhu}°C · ${city.cuaca.hujan} mm`);
            } else {
                briefParts.push('Cuaca belum tersedia');
            }
            if (quakeMatch) {
                briefParts.push(`Gempa terdekat ${quakeMatch.distanceKm} km (M ${quakeMatch.quake.magnitudo})`);
            }
            focusBrief.textContent = briefParts.join(' · ');
        }

        document.getElementById('detail-kode').textContent = `Kode ${city.kode}`;
        document.getElementById('detail-provinsi').textContent = city.provinsi;
        document.getElementById('detail-nama').textContent = city.nama;
        document.getElementById('detail-lat').textContent = city.latitude !== null ? Number(city.latitude).toFixed(4) : '-';
        document.getElementById('detail-lon').textContent = city.longitude !== null ? Number(city.longitude).toFixed(4) : '-';
        document.getElementById('detail-prov-box').textContent = city.provinsi;
        document.getElementById('detail-created').textContent = getLastUpdatedText(city);

        const selDetail = document.getElementById('pilih-kota-detail');
        if (selDetail) selDetail.value = String(city.id);

        if (city.cuaca) {
            cuacaBadge.className = 'status-pill status-ok';
            cuacaBadge.innerHTML = '<span class="status-dot" aria-hidden="true"></span><span>Tersedia</span>';
            cuacaWaktu.textContent = city.cuaca.created_at
                ? formatWaktuWib(city.cuaca.created_at, { assumeUtc: true })
                : '-';

            const thermal = classifyTempZone(city.cuaca.suhu);
            const rawHistory = (city.riwayat_cuaca || []).slice(0, 3);
            const historyItems = rawHistory.map((item, idx) => {
                const nextOlder = rawHistory[idx + 1];
                let deltaHtml = '';
                if (nextOlder && item.suhu !== null && nextOlder.suhu !== null) {
                    const diff = Number(item.suhu) - Number(nextOlder.suhu);
                    if (!Number.isNaN(diff)) {
                        if (Math.abs(diff) < 0.05) {
                            deltaHtml = '<span class="history-delta is-flat">stabil</span>';
                        } else {
                            const sign = diff > 0 ? '+' : '';
                            const cls = diff > 0 ? 'is-up' : 'is-down';
                            deltaHtml = `<span class="history-delta ${cls}">${sign}${diff.toFixed(1)}&deg;</span>`;
                        }
                    }
                }
                return `<li${idx === 0 ? ' class="is-latest"' : ''}><span class="timeline-dot" aria-hidden="true"></span><span class="mono-val">${escapeHtml(formatWaktuWib(item.waktu, { assumeUtc: false }))}</span><span class="timeline-val">${item.suhu ?? '-'}&deg;C &middot; ${item.hujan ?? '-'} mm${deltaHtml}</span></li>`;
            }).join('');

            cuacaEl.innerHTML = `
                <div class="reading-hero">
                    <div>
                        <div class="reading-big">${escapeHtml(city.cuaca.suhu)}<span class="reading-unit">&deg;C</span></div>
                        <div class="reading-sub">Curah hujan <strong>${escapeHtml(city.cuaca.hujan)} mm</strong> &middot; ${escapeHtml(classifyRain(city.cuaca.hujan))}</div>
                    </div>
                    <span class="code-chip">${escapeHtml(formatWaktuWib(city.cuaca.waktu, { assumeUtc: false }))}</span>
                </div>
                <div class="thermal-meter" aria-label="Posisi suhu ${escapeHtml(city.cuaca.suhu)} derajat Celsius pada rentang iklim Sumatera 15 hingga 38 derajat Celsius">
                    <div class="thermal-head">
                        <span>Rentang suhu Sumatera</span>
                        <span class="thermal-zone-label">${escapeHtml(thermal.label)}</span>
                    </div>
                    <div class="thermal-track">
                        <span class="thermal-pin" style="left:${thermal.pct}%"></span>
                    </div>
                    <div class="thermal-ticks">
                        <span>15&deg;C (tinggi)</span>
                        <span>26&deg;C</span>
                        <span>38&deg;C (pesisir)</span>
                    </div>
                </div>
                <dl class="kv-ledger">
                    <div class="kv-row">
                        <dt>Kondisi Hujan</dt>
                        <dd>${escapeHtml(classifyRain(city.cuaca.hujan))}</dd>
                    </div>
                    <div class="kv-row">
                        <dt>Riwayat Tercatat</dt>
                        <dd class="mono-val">${(city.riwayat_cuaca || []).length} pengamatan</dd>
                    </div>
                </dl>
                ${historyItems ? `<div class="history-wrap"><p class="history-caption">Pengamatan terbaru</p><ul class="history-ledger" aria-label="Riwayat pengamatan cuaca">${historyItems}</ul></div>` : ''}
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

        if (quakeMatch) {
            const q = quakeMatch.quake;
            const batasKm = Number(snapshot.batas_km || 500);
            const inRange = quakeMatch.distanceKm <= batasKm;
            const proximityPct = Math.max(3, Math.min(100, Math.round((quakeMatch.distanceKm / batasKm) * 100)));

            gempaBadge.className = 'status-pill ' + (quakeMatch.directMatch ? 'status-seismic' : (inRange ? 'status-ok' : 'status-neutral'));
            gempaBadge.innerHTML = `<span class="status-dot" aria-hidden="true"></span><span>${quakeMatch.directMatch ? 'Lokasi Terdekat' : (inRange ? 'Dalam Radius' : 'Di Luar Radius')}</span>`;
            gempaWaktu.textContent = formatWaktuWib(q.waktu, { assumeUtc: true, withSeconds: false });

            const magTier = classifyMagnitudeTier(q.magnitudo);
            const magSegments = [1, 2, 3, 4, 5].map((step) => {
                const filled = step <= magTier.level;
                const high = filled && step >= 4;
                return `<span class="mag-seg${filled ? ' is-filled' : ''}${high ? ' is-high' : ''}"></span>`;
            }).join('');

            gempaEl.innerHTML = `
                <div class="reading-hero">
                    <div>
                        <div class="reading-big metric-seismic"><span class="reading-prefix">M</span>${escapeHtml(q.magnitudo)}</div>
                        <div class="reading-sub">${escapeHtml(q.wilayah)}</div>
                    </div>
                    <span class="code-chip">${quakeMatch.distanceKm} km</span>
                </div>
                <div class="mag-scale" aria-label="Tingkat magnitudo ${escapeHtml(magTier.label)}">
                    <span class="mag-scale-label">Skala ${escapeHtml(magTier.label)}</span>
                    <span class="mag-segments" aria-hidden="true">${magSegments}</span>
                </div>
                <div class="proximity-meter" aria-label="Jarak episenter ${quakeMatch.distanceKm} km dari batas pantauan ${batasKm} km">
                    <div class="proximity-scale-head">
                        <span>Posisi episenter pada radius pantauan</span>
                        <span class="mono-val">${quakeMatch.distanceKm} / ${batasKm} km</span>
                    </div>
                    <div class="proximity-track">
                        <span class="proximity-fill${inRange ? '' : ' is-outside'}" style="width:${proximityPct}%"></span>
                        <span class="proximity-pin${inRange ? '' : ' is-outside'}" style="left:${proximityPct}%"></span>
                    </div>
                    <div class="proximity-ticks">
                        <span>0 km (wilayah ini)</span>
                        <span>${Math.round(batasKm / 2)} km</span>
                        <span>${batasKm} km</span>
                    </div>
                </div>
                <dl class="kv-ledger">
                    <div class="kv-row">
                        <dt>Waktu Kejadian</dt>
                        <dd class="mono-val">${escapeHtml(formatWaktuWib(q.waktu, { assumeUtc: true, withSeconds: true }))}</dd>
                    </div>
                    <div class="kv-row">
                        <dt>Status Radius</dt>
                        <dd>${inRange ? 'Dalam radius pantauan' : 'Di luar radius pantauan'}</dd>
                    </div>
                    <div class="kv-row">
                        <dt>Titik Episenter</dt>
                        <dd class="mono-val">${formatCoord(q.latitude, q.longitude)}</dd>
                    </div>
                    <div class="kv-row">
                        <dt>Keterangan Jarak</dt>
                        <dd>${quakeMatch.directMatch ? 'Lokasi terdekat dari episenter' : `Episenter berjarak ${quakeMatch.distanceKm} km dari wilayah ini`}</dd>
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
                        <span class="mono-meta">${escapeHtml(formatWaktuWib(r.waktu, { assumeUtc: true, withSeconds: true }))} &middot; ${formatCoord(r.latitude, r.longitude)}</span>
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
                setActiveView('peta', { focusLatLng: [lat, lon] });
            });
        });
    }

    function buildCompareCardHtml(city, labelRole, swatchClass) {
        if (!city) {
            return `<div class="panel-body"><p class="section-desc">Pilih wilayah untuk melihat perbandingan.</p></div>`;
        }
        const nearest = findNearestQuakeForCity(city);
        const heroSub = city.cuaca
            ? `Curah hujan ${city.cuaca.hujan} mm &middot; ${escapeHtml(classifyRain(city.cuaca.hujan))}`
            : 'Laporan cuaca belum tersedia';

        const quakeVal = nearest
            ? `M ${nearest.quake.magnitudo} (${nearest.distanceKm} km)`
            : 'Belum ada catatan';
        const quakeLoc = nearest
            ? escapeHtml(nearest.quake.wilayah)
            : '-';

        return `
            <div class="compare-pane-head">
                <span class="compare-role-badge">
                    <span class="role-swatch ${swatchClass}" aria-hidden="true"></span>
                    <span>${escapeHtml(labelRole)} &middot; ${escapeHtml(city.provinsi)}</span>
                </span>
                <span class="code-chip">Kode ${escapeHtml(city.kode)}</span>
            </div>
            <div class="compare-pane-body panel-body">
                <div class="compare-hero-row">
                    <div>
                        <h3 class="detail-name">${escapeHtml(city.nama)}</h3>
                        <p class="reading-sub">${heroSub}</p>
                    </div>
                    <div class="compare-temp">${city.cuaca ? `${escapeHtml(city.cuaca.suhu)}<span class="compare-temp-unit">&deg;C</span>` : '-'}</div>
                </div>
                <dl class="kv-ledger">
                    <div class="kv-row">
                        <dt>Koordinat Wilayah</dt>
                        <dd class="mono-val">${formatCoord(city.latitude, city.longitude)}</dd>
                    </div>
                    <div class="kv-row">
                        <dt>Pengamatan Cuaca</dt>
                        <dd class="mono-val">${(city.riwayat_cuaca || []).length} laporan</dd>
                    </div>
                    <div class="kv-row">
                        <dt>Curah Hujan</dt>
                        <dd class="mono-val">${city.cuaca ? `${city.cuaca.hujan} mm` : 'Belum tersedia'}</dd>
                    </div>
                    <div class="kv-row">
                        <dt>Gempa Terdekat</dt>
                        <dd class="mono-val">${quakeVal}</dd>
                    </div>
                    <div class="kv-row">
                        <dt>Lokasi Episenter</dt>
                        <dd>${quakeLoc}</dd>
                    </div>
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
                    <div class="delta-route" aria-hidden="true"><span class="route-node route-node-a"></span><span class="route-line"></span><span class="route-node route-node-b"></span></div>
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
            if (state.dataFilter === 'rain' && (!k.cuaca || Number(k.cuaca.hujan) <= 0)) return false;
            if (state.dataFilter === 'clear' && (!k.cuaca || Number(k.cuaca.hujan) > 0)) return false;
            if (state.dataFilter === 'quake' && (!k.gempa || k.gempa.length === 0)) return false;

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
                const weatherLine = k.cuaca
                    ? `<div class="city-reading"><span class="city-temp">${k.cuaca.suhu}&deg;C</span><span class="city-rain">${k.cuaca.hujan} mm &middot; ${escapeHtml(classifyRain(k.cuaca.hujan))}</span></div>`
                    : `<div class="city-reading"><span class="mono-meta">Cuaca belum tersedia</span></div>`;
                const quakeNote = k.gempa && k.gempa.length > 0
                    ? `<p class="city-seismic-note">Gempa terdekat M ${k.gempa[0].magnitudo} (${k.gempa[0].jarak_km} km)</p>`
                    : '';

                return `
                    <article class="city-card${isSelected ? ' is-selected' : ''}">
                        <div class="city-card-head">
                            <span class="city-prov">${escapeHtml(k.provinsi)}</span>
                            <span class="code-chip">${escapeHtml(k.kode)}</span>
                        </div>
                        <div class="city-card-main">
                            <h3 class="city-card-name">${escapeHtml(k.nama)}</h3>
                            <p class="city-coord mono-meta">${formatCoord(k.latitude, k.longitude)}</p>
                            ${weatherLine}
                            ${quakeNote}
                        </div>
                        <div class="city-card-actions">
                            <button type="button" class="btn ${isSelected ? 'btn-primary' : 'btn-secondary'} btn-sm" data-select-city="${k.id}" aria-pressed="${isSelected ? 'true' : 'false'}">${isSelected ? 'Sedang Dipantau' : 'Pantau'}</button>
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
                setActiveView('komparasi');
            });
        });
    }

    function selectCity(id, shouldOpenPantauan, options = {}) {
        const city = findCityById(id);
        if (!city) return;
        const { fromMap = false, fromMapQuakeId = null } = options;
        state.selectedCityId = city.id;
        renderSelectedInspector();
        flashPanels([...document.querySelectorAll('#grid-pantauan .panel')]);
        const popupTarget = fromMapQuakeId
            ? { quakeId: fromMapQuakeId }
            : (fromMap ? { city: true } : null);
        renderMapData(popupTarget);
        renderCatalog();

        if (mapInstance && window.L && city.latitude !== null && city.longitude !== null) {
            if (fromMapQuakeId) {
                // Keep camera anchored around clicked earthquake popup.
            } else if (fromMap) {
                mapInstance.panTo([city.latitude, city.longitude], { animate: !prefersReducedMotion(), duration: 0.45 });
            } else {
                const targetZoom = Math.max(mapInstance.getZoom(), 8);
                if (prefersReducedMotion()) {
                    mapInstance.setView([city.latitude, city.longitude], targetZoom);
                } else {
                    mapInstance.flyTo([city.latitude, city.longitude], targetZoom, { duration: 0.7, easeLinearity: 0.25 });
                }
            }
        }
        if (shouldOpenPantauan) {
            setActiveView('pantauan');
        }
    }

    function renderAll(animateMetrics = false) {
        pickInitialIds();
        renderStats(animateMetrics);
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
            renderAll(true);
            showFeedback(data.status === 'ok' ? 'ok' : 'warning', data.message || 'Data berhasil diperbarui.');
        } catch (err) {
            showFeedback('error', 'Pembaruan gagal dijalankan. Periksa koneksi jaringan lalu coba kembali.');
        } finally {
            setUpdateButtonState(false);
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

    function resolveViewFromHash() {
        const raw = (window.location.hash || '').replace(/^#/, '').trim().toLowerCase();
        return VIEW_ALIASES[raw] || 'peta';
    }

    function setActiveView(viewName, options = {}) {
        const nextView = VIEW_ALIASES[String(viewName || '').toLowerCase()] || 'peta';
        const { updateHash = true, scrollTop = true, focusLatLng = null } = options;

        state.activeView = nextView;

        document.querySelectorAll('.portal-view[data-view]').forEach((panel) => {
            const isTarget = panel.getAttribute('data-view') === nextView;
            panel.hidden = !isTarget;
            if (isTarget && !prefersReducedMotion()) {
                panel.classList.remove('is-entering');
                void panel.offsetWidth;
                panel.classList.add('is-entering');
                setTimeout(() => panel.classList.remove('is-entering'), 460);
            }
        });

        document.querySelectorAll('[data-nav-target]').forEach((link) => {
            const active = link.getAttribute('data-nav-target') === nextView;
            link.classList.toggle('is-active', active);
            if (active) {
                link.setAttribute('aria-current', 'page');
            } else {
                link.removeAttribute('aria-current');
            }
        });

        setMobileDrawerOpen(false);

        if (updateHash && window.location.hash !== `#${nextView}`) {
            try {
                history.pushState(null, '', `#${nextView}`);
            } catch (e) {
                window.location.hash = nextView;
            }
        }

        if (scrollTop) {
            window.scrollTo({ top: 0, behavior: 'auto' });
        }

        if (nextView === 'peta') {
            requestAnimationFrame(() => {
                if (!mapInitialized) {
                    initMap();
                } else if (mapInstance && window.L) {
                    mapInstance.invalidateSize();
                }
                if (focusLatLng && mapInstance && window.L) {
                    if (prefersReducedMotion()) {
                        mapInstance.setView(focusLatLng, 7);
                    } else {
                        mapInstance.flyTo(focusLatLng, 7, { duration: 0.75, easeLinearity: 0.25 });
                    }
                }
            });
        }
    }

    function applyProvinceFilter(prov) {
        state.provFilter = prov || 'ALL';
        state.page = 1;
        document.querySelectorAll('[data-prov-filter]').forEach((b) => {
            const active = (b.getAttribute('data-prov-filter') || 'ALL') === state.provFilter;
            b.classList.toggle('chip-active', active);
            b.setAttribute('aria-pressed', String(active));
        });
        document.querySelectorAll('[data-prov-bar]').forEach((seg) => {
            const provName = seg.getAttribute('data-prov-bar') || '';
            const active = state.provFilter !== 'ALL' && provName === state.provFilter;
            const dimmed = state.provFilter !== 'ALL' && provName !== state.provFilter;
            seg.classList.toggle('is-active', active);
            seg.classList.toggle('is-dimmed', dimmed);
            seg.setAttribute('aria-pressed', String(active));
        });
        const provSelect = document.getElementById('filter-provinsi-katalog');
        if (provSelect && provSelect.value !== state.provFilter) {
            provSelect.value = state.provFilter;
        }
        renderMapData();
        if (state.activeView === 'peta') {
            fitMapToFilter();
        }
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
    }

    function bindEvents() {
        document.getElementById('btn-tema')?.addEventListener('click', toggleTheme);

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
            if (e.key === 'Escape' && mobileDrawer && !mobileDrawer.hidden) {
                setMobileDrawerOpen(false);
            }
        });

        document.querySelectorAll('[data-nav-target], [data-view-link]').forEach((link) => {
            link.addEventListener('click', (e) => {
                const target = link.getAttribute('data-nav-target') || link.getAttribute('data-view-link');
                if (!target) return;
                e.preventDefault();
                setActiveView(target);
            });
        });

        window.addEventListener('hashchange', () => {
            setActiveView(resolveViewFromHash(), { updateHash: false });
        });

        window.addEventListener('popstate', () => {
            const target = resolveViewFromHash();
            if (target !== state.activeView) {
                setActiveView(target, { updateHash: false });
            }
        });

        document.getElementById('btn-buka-pantauan')?.addEventListener('click', () => {
            setActiveView('pantauan');
        });

        document.getElementById('btn-perbarui-data')?.addEventListener('click', handlePerbaruiData);

        ['cari-global', 'cari-mobile', 'filter-katalog'].forEach((id) => {
            const el = document.getElementById(id);
            el?.addEventListener('input', (e) => {
                syncSearchInputs(e.target.value);
                if (id === 'cari-global' && e.target.value.trim().length > 0 && state.activeView !== 'katalog') {
                    setActiveView('katalog', { scrollTop: false });
                }
            });
            if (id !== 'filter-katalog') {
                el?.addEventListener('keydown', (e) => {
                    if (e.key === 'Enter') {
                        e.preventDefault();
                        if (id === 'cari-mobile') setMobileDrawerOpen(false);
                        setActiveView('katalog');
                    }
                });
            }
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
                applyProvinceFilter(btn.getAttribute('data-prov-filter') || 'ALL');
            });
        });

        document.querySelectorAll('[data-prov-bar]').forEach((seg) => {
            seg.addEventListener('click', () => {
                const targetProv = seg.getAttribute('data-prov-bar') || 'ALL';
                applyProvinceFilter(state.provFilter === targetProv ? 'ALL' : targetProv);
            });
        });

        document.getElementById('filter-provinsi-katalog')?.addEventListener('change', (e) => {
            pulseSelectControl(e.target);
            applyProvinceFilter(e.target.value);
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
            setActiveView('komparasi');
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
            setActiveView('komparasi');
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
            state.dataFilter = 'all';
            document.getElementById('filter-status-data').value = 'all';
            syncSearchInputs('');
            applyProvinceFilter('ALL');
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
        setActiveView(resolveViewFromHash(), { updateHash: false, scrollTop: false });
    });
})();

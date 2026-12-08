(function () {
    'use strict';

    const BASE_URL = (window.WILAYAH_BASE_URL || '').replace(/\/$/, '');
    const initEl = document.getElementById('initial-favorit');
    let favoritList = initEl ? JSON.parse(initEl.textContent || '[]') : [];
    let feedbackTimer = null;

    const apiUrl = (path) => BASE_URL + path;

    function escapeHtml(val) {
        return String(val ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function showFeedback(type, message) {
        const el = document.getElementById('status-aksi');
        if (!el) return;
        if (feedbackTimer) clearTimeout(feedbackTimer);
        el.hidden = false;
        el.className = 'action-feedback is-' + type;
        const dismiss = type !== 'loading'
            ? '<button type="button" class="feedback-dismiss" aria-label="Tutup pemberitahuan"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg></button>'
            : '';
        el.innerHTML = `<div class="feedback-content"><span>${escapeHtml(message)}</span></div>${dismiss}`;
        el.querySelector('.feedback-dismiss')?.addEventListener('click', () => {
            el.hidden = true;
            el.innerHTML = '';
        });
        if (type === 'ok') {
            feedbackTimer = setTimeout(() => { el.hidden = true; }, 6000);
        }
    }

    function syncTheme() {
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

    function renderFavorit() {
        const grid = document.getElementById('wadah-favorit');
        const empty = document.getElementById('favorit-kosong');
        const stat = document.getElementById('konsumen-stat-fav');
        if (stat) stat.textContent = String(favoritList.length);
        if (!grid || !empty) return;

        if (favoritList.length === 0) {
            grid.hidden = true;
            empty.hidden = false;
            return;
        }

        empty.hidden = true;
        grid.hidden = false;
        grid.innerHTML = favoritList.map((f) => {
            const cuacaHtml = f.cuaca
                ? `<span class="status-pill status-ok"><span class="status-dot" aria-hidden="true"></span><span>${escapeHtml(f.cuaca.suhu)}&deg;C &middot; Hujan ${escapeHtml(f.cuaca.hujan)} mm</span></span>`
                : '<span class="status-pill status-neutral">Belum ada laporan cuaca</span>';
            const gempaHtml = f.gempa_terdekat
                ? `<span class="status-pill ${f.gempa_terdekat.status === 'dalam_cakupan' ? 'status-seismic' : 'status-neutral'}">Gempa M ${escapeHtml(f.gempa_terdekat.magnitudo)} (${escapeHtml(f.gempa_terdekat.jarak_km)} km)</span>`
                : '<span class="status-pill status-neutral">Belum ada catatan gempa</span>';
            const catatanHtml = f.catatan
                ? `<p class="fav-note">${escapeHtml(f.catatan)}</p>`
                : '';
            return `
                <article class="city-card">
                    <div>
                        <div class="city-card-top">
                            <span class="code-chip">${escapeHtml(f.kode)}</span>
                            <span class="mono-meta">${escapeHtml(f.provinsi)}</span>
                        </div>
                        <h3 class="city-card-name">${escapeHtml(f.nama)}</h3>
                        ${catatanHtml}
                        <div class="city-card-meta city-card-badges">
                            ${cuacaHtml}
                            ${gempaHtml}
                        </div>
                    </div>
                    <div class="city-card-actions">
                        <a href="${BASE_URL}/" class="btn btn-secondary btn-sm">Lihat di Peta</a>
                        <button type="button" class="btn btn-danger-ghost btn-sm" data-hapus-fav="${f.kota_id}">Hapus Pantauan</button>
                    </div>
                </article>
            `;
        }).join('');

        grid.querySelectorAll('[data-hapus-fav]').forEach((btn) => {
            btn.addEventListener('click', () => handleHapusFavorit(btn));
        });
    }

    async function handleHapusFavorit(btn) {
        const kotaId = Number(btn.getAttribute('data-hapus-fav'));
        btn.disabled = true;
        btn.textContent = 'Menghapus...';
        try {
            const res = await fetch(apiUrl(`/dashboard/favorit/${kotaId}`), {
                method: 'DELETE',
                headers: { Accept: 'application/json' },
            });
            const data = await res.json();
            if (res.status === 401 && data.redirect) {
                window.location.href = data.redirect;
                return;
            }
            if (!res.ok || data.status === 'error') {
                throw new Error(data.message || 'Gagal menghapus pantauan.');
            }
            if (Array.isArray(data.favorit)) favoritList = data.favorit;
            renderFavorit();
            showFeedback('ok', data.message || 'Daerah dihapus dari daftar pantauan.');
        } catch (err) {
            showFeedback('error', err.message || 'Gagal menghapus pantauan.');
            btn.disabled = false;
            btn.textContent = 'Hapus Pantauan';
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        syncTheme();
        renderFavorit();

        document.getElementById('btn-tema')?.addEventListener('click', () => {
            const cur = document.documentElement.getAttribute('data-theme') || 'dark';
            const next = cur === 'dark' ? 'light' : 'dark';
            document.documentElement.setAttribute('data-theme', next);
            try { localStorage.setItem('wilayah-theme', next); } catch (e) {}
            syncTheme();
        });

        const menuBtn = document.getElementById('btn-menu-mobile');
        const drawer = document.getElementById('panel-nav-mobile');
        menuBtn?.addEventListener('click', () => {
            const willOpen = drawer.hidden;
            drawer.hidden = !willOpen;
            drawer.classList.toggle('is-open', willOpen);
            menuBtn.setAttribute('aria-expanded', String(willOpen));
        });

        document.getElementById('form-tambah-favorit')?.addEventListener('submit', async (e) => {
            e.preventDefault();
            const btn = document.getElementById('btn-simpan-favorit');
            const label = btn?.querySelector('.btn-label');
            const spinner = btn?.querySelector('.btn-spinner');
            const kotaId = Number(document.getElementById('fav-kota-id').value);
            const catatan = document.getElementById('fav-catatan').value.trim();

            if (btn) btn.disabled = true;
            if (spinner) spinner.hidden = false;
            if (label) label.textContent = 'Menyimpan...';

            try {
                const res = await fetch(apiUrl('/dashboard/favorit'), {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
                    body: JSON.stringify({ kota_id: kotaId, catatan }),
                });
                const data = await res.json();
                if (res.status === 401 && data.redirect) {
                    window.location.href = data.redirect;
                    return;
                }
                if (!res.ok || data.status === 'error') {
                    throw new Error(data.message || 'Gagal menyimpan daerah.');
                }
                if (Array.isArray(data.favorit)) favoritList = data.favorit;
                document.getElementById('fav-catatan').value = '';
                renderFavorit();
                showFeedback('ok', data.message || 'Daerah ditambahkan ke daftar pantauan.');
            } catch (err) {
                showFeedback('error', err.message || 'Gagal menyimpan daerah.');
            } finally {
                if (btn) btn.disabled = false;
                if (spinner) spinner.hidden = true;
                if (label) label.textContent = 'Simpan ke Pantauan';
            }
        });

        document.getElementById('btn-konsumen-perbarui')?.addEventListener('click', async (e) => {
            const btn = e.currentTarget;
            const label = btn.querySelector('.btn-label');
            const spinner = btn.querySelector('.btn-spinner');
            btn.disabled = true;
            if (spinner) spinner.hidden = false;
            if (label) label.textContent = 'Memperbarui...';
            showFeedback('loading', 'Mengambil pembaruan cuaca dan gempa terkini...');
            try {
                const res = await fetch(apiUrl('/panel/perbarui'), {
                    method: 'POST',
                    headers: { Accept: 'application/json' },
                });
                const data = await res.json();
                showFeedback(data.status === 'ok' ? 'ok' : 'warning', data.message || 'Pembaruan selesai.');
                setTimeout(() => window.location.reload(), 900);
            } catch (err) {
                showFeedback('error', 'Pembaruan gagal dijalankan. Periksa koneksi jaringan.');
                btn.disabled = false;
                if (spinner) spinner.hidden = true;
                if (label) label.textContent = 'Perbarui Cuaca & Gempa';
            }
        });
    });
})();

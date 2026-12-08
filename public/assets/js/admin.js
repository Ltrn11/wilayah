(function () {
    'use strict';

    const BASE_URL = (window.WILAYAH_BASE_URL || '').replace(/\/$/, '');
    const initEl = document.getElementById('admin-snapshot');
    let snapshot = initEl ? JSON.parse(initEl.textContent || '{}') : { kota: [], statistik: {} };

    const state = {
        query: '',
        prov: 'ALL',
        page: 1,
        perPage: 15,
        lastFocus: null,
    };

    let releaseTrap = null;
    let closeTimer = null;
    let feedbackTimer = null;

    const prefersReducedMotion = () => window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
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

    function renderStats() {
        const stats = snapshot.statistik || {};
        const perProv = stats.per_provinsi || {};
        const set = (id, text) => { const el = document.getElementById(id); if (el) el.textContent = String(text); };
        set('admin-stat-kota', stats.total_kota ?? 0);
        set('admin-stat-prov', `Aceh ${perProv['ACEH'] ?? 0} · Sumut ${perProv['SUMATERA UTARA'] ?? 0} · Sumbar ${perProv['SUMATERA BARAT'] ?? 0}`);
        set('admin-stat-cuaca', stats.total_rekam_cuaca ?? 0);
        set('admin-stat-cuaca-kota', `${stats.kota_dengan_cuaca ?? 0} daerah terpantau`);
        set('admin-stat-gempa', stats.total_gempa ?? 0);
    }

    function renderTable() {
        const list = Array.isArray(snapshot.kota) ? snapshot.kota : [];
        const q = state.query.trim().toLowerCase();
        const filtered = list.filter((k) => {
            if (state.prov !== 'ALL' && k.provinsi !== state.prov) return false;
            if (q !== '') {
                const hay = `${k.kode} ${k.nama} ${k.provinsi}`.toLowerCase();
                if (!hay.includes(q)) return false;
            }
            return true;
        });

        const totalPages = Math.max(1, Math.ceil(filtered.length / state.perPage));
        if (state.page > totalPages) state.page = totalPages;
        const start = (state.page - 1) * state.perPage;
        const items = filtered.slice(start, start + state.perPage);

        const countEl = document.getElementById('admin-jumlah-hasil');
        const totalEl = document.getElementById('admin-total-hasil');
        if (countEl) countEl.textContent = String(filtered.length);
        if (totalEl) totalEl.textContent = String(list.length);

        const tbody = document.getElementById('admin-tbody-kota');
        if (!tbody) return;

        if (items.length === 0) {
            tbody.innerHTML = '<tr><td colspan="6">Tidak ada wilayah yang cocok dengan filter.</td></tr>';
        } else {
            tbody.innerHTML = items.map((k) => {
                const coord = k.latitude !== null && k.longitude !== null
                    ? `${Number(k.latitude).toFixed(4)}, ${Number(k.longitude).toFixed(4)}`
                    : '-';
                const cuaca = k.cuaca ? `${k.cuaca.suhu}&deg;C / ${k.cuaca.hujan} mm` : 'Belum tersedia';
                return `
                    <tr>
                        <td class="mono-val">${escapeHtml(k.kode)}</td>
                        <td><strong>${escapeHtml(k.nama)}</strong></td>
                        <td>${escapeHtml(k.provinsi)}</td>
                        <td class="mono-val">${coord}</td>
                        <td class="mono-val">${cuaca}</td>
                        <td>
                            <button type="button" class="btn btn-danger-ghost btn-sm" data-hapus-kota="${k.id}" data-hapus-nama="${escapeHtml(k.nama)}">Hapus</button>
                        </td>
                    </tr>
                `;
            }).join('');
        }

        const info = document.getElementById('admin-info-halaman');
        const prev = document.getElementById('admin-btn-prev');
        const next = document.getElementById('admin-btn-next');
        if (info) info.textContent = filtered.length ? `Halaman ${state.page} dari ${totalPages}` : '';
        if (prev) prev.disabled = state.page <= 1;
        if (next) next.disabled = state.page >= totalPages;

        tbody.querySelectorAll('[data-hapus-kota]').forEach((btn) => {
            btn.addEventListener('click', () => handleHapusKota(btn));
        });
    }

    async function handleHapusKota(btn) {
        const id = Number(btn.getAttribute('data-hapus-kota'));
        const nama = btn.getAttribute('data-hapus-nama') || 'wilayah ini';
        if (!window.confirm(`Hapus wilayah ${nama}?`)) return;

        btn.disabled = true;
        btn.textContent = 'Menghapus...';
        showFeedback('loading', `Menghapus ${nama}...`);

        try {
            const res = await fetch(apiUrl(`/panel/kota/${id}`), {
                method: 'DELETE',
                headers: { Accept: 'application/json' },
            });
            const data = await res.json();
            if (res.status === 401 && data.redirect) {
                window.location.href = data.redirect;
                return;
            }
            if (!res.ok || data.status === 'error') {
                throw new Error(data.message || 'Gagal menghapus wilayah.');
            }
            if (data.snapshot) snapshot = data.snapshot;
            renderStats();
            renderTable();
            showFeedback('ok', data.message || 'Wilayah telah dihapus.');
        } catch (err) {
            showFeedback('error', err.message || 'Gagal menghapus wilayah.');
            btn.disabled = false;
            btn.textContent = 'Hapus';
        }
    }

    const FIELD_MAP = {
        kode: 'input-kode',
        nama: 'input-nama',
        provinsi: 'input-provinsi',
        latitude: 'input-lat',
        longitude: 'input-lon',
    };

    function clearErrors() {
        const box = document.getElementById('error-modal-umum');
        if (box) { box.hidden = true; box.textContent = ''; }
        Object.entries(FIELD_MAP).forEach(([k, id]) => {
            const inp = document.getElementById(id);
            const err = document.getElementById('err-' + k);
            if (inp) { inp.classList.remove('is-invalid'); inp.removeAttribute('aria-invalid'); }
            if (err) err.textContent = '';
        });
    }

    function openModal() {
        const modal = document.getElementById('modal-tambah-kota');
        if (!modal) return;
        if (closeTimer) clearTimeout(closeTimer);
        state.lastFocus = document.activeElement;
        clearErrors();
        modal.hidden = false;
        document.body.classList.add('modal-open');

        const selector = 'button:not(:disabled), input:not(:disabled), select:not(:disabled)';
        const onKeydown = (e) => {
            if (e.key !== 'Tab') return;
            const list = [...modal.querySelectorAll(selector)].filter((el) => !el.hidden);
            if (list.length === 0) return;
            const first = list[0];
            const last = list[list.length - 1];
            if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
            else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
        };
        modal.addEventListener('keydown', onKeydown);
        releaseTrap = () => modal.removeEventListener('keydown', onKeydown);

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
        if (releaseTrap) { releaseTrap(); releaseTrap = null; }
        const done = () => {
            modal.hidden = true;
            state.lastFocus?.focus?.();
        };
        if (prefersReducedMotion()) done();
        else closeTimer = setTimeout(done, 200);
    }

    async function handleTambahKota(e) {
        e.preventDefault();
        clearErrors();
        const payload = {
            kode: document.getElementById('input-kode').value.trim(),
            nama: document.getElementById('input-nama').value.trim(),
            provinsi: document.getElementById('input-provinsi').value,
            latitude: document.getElementById('input-lat').value.trim(),
            longitude: document.getElementById('input-lon').value.trim(),
        };

        const btn = document.getElementById('btn-simpan-kota');
        const label = btn?.querySelector('.btn-label');
        const spinner = btn?.querySelector('.btn-spinner');
        if (btn) btn.disabled = true;
        if (spinner) spinner.hidden = false;
        if (label) label.textContent = 'Menyimpan...';

        try {
            const res = await fetch(apiUrl('/panel/kota'), {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
                body: JSON.stringify(payload),
            });
            const data = await res.json();
            if (res.status === 401 && data.redirect) {
                window.location.href = data.redirect;
                return;
            }
            if (!res.ok || data.status === 'error') {
                const box = document.getElementById('error-modal-umum');
                if (box) { box.hidden = false; box.textContent = data.message || 'Gagal menyimpan wilayah.'; }
                if (data.errors) {
                    let first = null;
                    Object.entries(data.errors).forEach(([k, v]) => {
                        const err = document.getElementById('err-' + k);
                        const inp = FIELD_MAP[k] ? document.getElementById(FIELD_MAP[k]) : null;
                        if (err) err.textContent = v;
                        if (inp) {
                            inp.classList.add('is-invalid');
                            inp.setAttribute('aria-invalid', 'true');
                            if (!first) first = inp;
                        }
                    });
                    first?.focus();
                }
                return;
            }
            if (data.snapshot) snapshot = data.snapshot;
            document.getElementById('form-tambah-kota')?.reset();
            closeModal();
            renderStats();
            renderTable();
            showFeedback('ok', data.message || 'Wilayah berhasil ditambahkan.');
        } catch (err) {
            const box = document.getElementById('error-modal-umum');
            if (box) { box.hidden = false; box.textContent = 'Koneksi gagal. Coba lagi.'; }
        } finally {
            if (btn) btn.disabled = false;
            if (spinner) spinner.hidden = true;
            if (label) label.textContent = 'Simpan Wilayah';
        }
    }

    async function runAdminPost(btn, url, loadingText, idleText) {
        const label = btn?.querySelector('.btn-label');
        const spinner = btn?.querySelector('.btn-spinner');
        if (btn) btn.disabled = true;
        if (spinner) spinner.hidden = false;
        if (label) label.textContent = loadingText;
        showFeedback('loading', loadingText);
        try {
            const res = await fetch(apiUrl(url), {
                method: 'POST',
                headers: { Accept: 'application/json' },
            });
            const data = await res.json();
            if (data.snapshot) snapshot = data.snapshot;
            renderStats();
            renderTable();
            showFeedback(data.status === 'ok' ? 'ok' : 'warning', data.message || 'Proses selesai.');
        } catch (err) {
            showFeedback('error', 'Permintaan gagal dijalankan. Periksa koneksi jaringan.');
        } finally {
            if (btn) btn.disabled = false;
            if (spinner) spinner.hidden = true;
            if (label) label.textContent = idleText;
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        syncTheme();
        renderStats();
        renderTable();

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

        ['btn-buka-modal', 'btn-buka-modal-hero', 'btn-buka-modal-mobile'].forEach((id) => {
            document.getElementById(id)?.addEventListener('click', () => {
                if (drawer && !drawer.hidden) { drawer.hidden = true; drawer.classList.remove('is-open'); }
                openModal();
            });
        });

        document.getElementById('btn-tutup-modal')?.addEventListener('click', closeModal);
        document.getElementById('btn-batal-modal')?.addEventListener('click', closeModal);
        document.getElementById('modal-tambah-kota')?.addEventListener('click', (e) => {
            if (e.target.id === 'modal-tambah-kota') closeModal();
        });
        document.addEventListener('keydown', (e) => { if (e.key === 'Escape') closeModal(); });
        document.getElementById('form-tambah-kota')?.addEventListener('submit', handleTambahKota);

        document.getElementById('admin-cari-kota')?.addEventListener('input', (e) => {
            state.query = e.target.value;
            state.page = 1;
            renderTable();
        });
        document.getElementById('admin-filter-prov')?.addEventListener('change', (e) => {
            state.prov = e.target.value;
            state.page = 1;
            renderTable();
        });
        document.getElementById('admin-btn-prev')?.addEventListener('click', () => {
            if (state.page > 1) { state.page--; renderTable(); }
        });
        document.getElementById('admin-btn-next')?.addEventListener('click', () => {
            state.page++;
            renderTable();
        });

        document.getElementById('btn-admin-perbarui')?.addEventListener('click', (e) => {
            runAdminPost(e.currentTarget, '/panel/perbarui', 'Memperbarui data...', 'Perbarui Cuaca & Gempa');
        });
        document.getElementById('btn-admin-kirim-cuaca')?.addEventListener('click', (e) => {
            runAdminPost(e.currentTarget, '/panel/kirim-cuaca', 'Mengirim daftar kota...', 'Kirim Daftar Wilayah ke Layanan Cuaca');
        });

        document.querySelectorAll('[data-toggle-user]').forEach((btn) => {
            btn.addEventListener('click', async () => {
                const uid = Number(btn.getAttribute('data-toggle-user'));
                btn.disabled = true;
                try {
                    const res = await fetch(apiUrl(`/admin/users/${uid}/toggle-aktif`), {
                        method: 'POST',
                        headers: { Accept: 'application/json' },
                    });
                    const data = await res.json();
                    if (!res.ok || data.status === 'error') {
                        throw new Error(data.message || 'Gagal mengubah status akun.');
                    }
                    const badge = document.querySelector(`[data-user-status="${uid}"]`);
                    if (badge) {
                        badge.className = 'status-pill ' + (data.aktif ? 'status-ok' : 'status-error');
                        badge.textContent = data.aktif ? 'Aktif' : 'Nonaktif';
                    }
                    btn.textContent = data.aktif ? 'Nonaktifkan' : 'Aktifkan';
                    showFeedback('ok', data.message);
                } catch (err) {
                    showFeedback('error', err.message || 'Gagal mengubah status akun.');
                } finally {
                    btn.disabled = false;
                }
            });
        });
    });
})();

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
        editingId: null,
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

    function findCity(id) {
        const list = Array.isArray(snapshot.kota) ? snapshot.kota : [];
        return list.find((k) => Number(k.id) === Number(id)) || null;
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
        set('admin-stat-prov', `Aceh ${perProv['ACEH'] ?? 0} · Sumatera Utara ${perProv['SUMATERA UTARA'] ?? 0} · Sumatera Barat ${perProv['SUMATERA BARAT'] ?? 0}`);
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
                            <div class="table-actions">
                                <button type="button" class="btn btn-secondary btn-sm" data-edit-kota="${k.id}">Ubah</button>
                                <button type="button" class="btn btn-danger-ghost btn-sm" data-hapus-kota="${k.id}" data-hapus-nama="${escapeHtml(k.nama)}">Hapus</button>
                            </div>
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

        tbody.querySelectorAll('[data-edit-kota]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const city = findCity(Number(btn.getAttribute('data-edit-kota')));
                if (city) openModal(city);
            });
        });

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

    function openModal(cityToEdit) {
        const modal = document.getElementById('modal-tambah-kota');
        if (!modal) return;
        if (closeTimer) clearTimeout(closeTimer);
        state.lastFocus = document.activeElement;
        state.editingId = cityToEdit ? Number(cityToEdit.id) : null;
        clearErrors();

        const titleEl = document.getElementById('judul-modal-kota');
        const subEl = document.getElementById('subjudul-modal-kota');
        const submitLabel = document.querySelector('#btn-simpan-kota .btn-label');

        if (cityToEdit) {
            if (titleEl) titleEl.textContent = 'Ubah Kabupaten / Kota';
            if (subEl) subEl.textContent = 'Perbarui identitas atau koordinat wilayah yang dipilih.';
            if (submitLabel) submitLabel.textContent = 'Simpan Perubahan';
            document.getElementById('input-kode').value = cityToEdit.kode ?? '';
            document.getElementById('input-nama').value = cityToEdit.nama ?? '';
            document.getElementById('input-provinsi').value = cityToEdit.provinsi ?? 'SUMATERA UTARA';
            document.getElementById('input-lat').value = cityToEdit.latitude ?? '';
            document.getElementById('input-lon').value = cityToEdit.longitude ?? '';
        } else {
            if (titleEl) titleEl.textContent = 'Tambah Kabupaten / Kota';
            if (subEl) subEl.textContent = 'Masukkan identitas wilayah beserta koordinat geografisnya.';
            if (submitLabel) submitLabel.textContent = 'Simpan Wilayah';
            document.getElementById('form-tambah-kota')?.reset();
        }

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
        state.editingId = null;
        if (releaseTrap) { releaseTrap(); releaseTrap = null; }
        const done = () => {
            modal.hidden = true;
            state.lastFocus?.focus?.();
        };
        if (prefersReducedMotion()) done();
        else closeTimer = setTimeout(done, 200);
    }

    async function handleSimpanKota(e) {
        e.preventDefault();
        clearErrors();

        const isEdit = state.editingId !== null;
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
            const endpoint = isEdit ? `/panel/kota/${state.editingId}` : '/panel/kota';
            const method = isEdit ? 'PUT' : 'POST';
            const res = await fetch(apiUrl(endpoint), {
                method,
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
            showFeedback('ok', data.message || (isEdit ? 'Data wilayah berhasil diperbarui.' : 'Wilayah berhasil ditambahkan.'));
        } catch (err) {
            const box = document.getElementById('error-modal-umum');
            if (box) { box.hidden = false; box.textContent = 'Koneksi gagal. Coba lagi.'; }
        } finally {
            if (btn) btn.disabled = false;
            if (spinner) spinner.hidden = true;
            if (label) label.textContent = state.editingId !== null ? 'Simpan Perubahan' : 'Simpan Wilayah';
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
            if (res.status === 401 && data.redirect) {
                window.location.href = data.redirect;
                return;
            }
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

    function initScrollBehavior() {
        const header = document.getElementById('site-header');
        const onScroll = () => header?.classList.toggle('is-scrolled', window.scrollY > 8);
        onScroll();
        window.addEventListener('scroll', onScroll, { passive: true });

        const ids = ['ringkasan-admin', 'kelola-wilayah', 'sinkronisasi-data', 'daftar-akun'];
        const links = [...document.querySelectorAll('[data-nav-target]')];
        if (typeof window.IntersectionObserver !== 'function') return;

        const ratios = new Map();
        const obs = new IntersectionObserver((entries) => {
            entries.forEach((entry) => ratios.set(entry.target.id, entry.isIntersecting ? entry.intersectionRatio : 0));
            let bestId = null;
            let bestVal = 0;
            ids.forEach((id) => {
                const v = ratios.get(id) || 0;
                if (v > bestVal) { bestVal = v; bestId = id; }
            });
            if (!bestId) return;
            links.forEach((a) => {
                const active = a.getAttribute('data-nav-target') === bestId;
                a.classList.toggle('is-active', active);
                if (active) a.setAttribute('aria-current', 'location');
                else a.removeAttribute('aria-current');
            });
        }, { rootMargin: '-18% 0px -55% 0px', threshold: [0, 0.25, 0.5] });

        ids.forEach((id) => {
            const el = document.getElementById(id);
            if (el) obs.observe(el);
        });
    }

    document.addEventListener('DOMContentLoaded', () => {
        syncTheme();
        renderStats();
        renderTable();
        initScrollBehavior();

        document.getElementById('btn-tema')?.addEventListener('click', () => {
            const cur = document.documentElement.getAttribute('data-theme') || 'dark';
            const next = cur === 'dark' ? 'light' : 'dark';
            document.documentElement.setAttribute('data-theme', next);
            try { localStorage.setItem('wilayah-theme', next); } catch (e) {}
            syncTheme();
        });

        const menuBtn = document.getElementById('btn-menu-mobile');
        const drawer = document.getElementById('panel-nav-mobile');
        const closeDrawer = () => {
            if (!drawer) return;
            drawer.hidden = true;
            drawer.classList.remove('is-open');
            menuBtn?.setAttribute('aria-expanded', 'false');
        };

        menuBtn?.addEventListener('click', () => {
            const willOpen = drawer.hidden;
            drawer.hidden = !willOpen;
            drawer.classList.toggle('is-open', willOpen);
            menuBtn.setAttribute('aria-expanded', String(willOpen));
        });
        drawer?.querySelectorAll('a').forEach((link) => link.addEventListener('click', closeDrawer));

        ['btn-buka-modal', 'btn-buka-modal-hero', 'btn-buka-modal-mobile'].forEach((id) => {
            document.getElementById(id)?.addEventListener('click', () => {
                closeDrawer();
                openModal(null);
            });
        });

        Object.entries(FIELD_MAP).forEach(([k, id]) => {
            const el = document.getElementById(id);
            el?.addEventListener(el.tagName === 'SELECT' ? 'change' : 'input', () => {
                el.classList.remove('is-invalid');
                el.removeAttribute('aria-invalid');
                const err = document.getElementById('err-' + k);
                if (err) err.textContent = '';
            });
        });

        document.getElementById('btn-tutup-modal')?.addEventListener('click', closeModal);
        document.getElementById('btn-batal-modal')?.addEventListener('click', closeModal);
        document.getElementById('modal-tambah-kota')?.addEventListener('click', (e) => {
            if (e.target.id === 'modal-tambah-kota') closeModal();
        });
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') { closeModal(); closeDrawer(); }
        });
        document.getElementById('form-tambah-kota')?.addEventListener('submit', handleSimpanKota);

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
    });
})();

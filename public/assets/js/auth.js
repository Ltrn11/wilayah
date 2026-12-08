(function () {
    'use strict';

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

    document.addEventListener('DOMContentLoaded', () => {
        syncTheme();

        document.getElementById('btn-tema')?.addEventListener('click', () => {
            const current = document.documentElement.getAttribute('data-theme') || 'dark';
            const next = current === 'dark' ? 'light' : 'dark';
            document.documentElement.setAttribute('data-theme', next);
            try { localStorage.setItem('wilayah-theme', next); } catch (e) {}
            syncTheme();
        });

        document.querySelectorAll('[data-toggle-pass]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const targetId = btn.getAttribute('data-toggle-pass');
                const input = targetId ? document.getElementById(targetId) : null;
                if (!input) return;
                const willShow = input.type === 'password';
                input.type = willShow ? 'text' : 'password';
                btn.setAttribute('aria-pressed', String(willShow));
                btn.setAttribute('aria-label', willShow ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
                const lihat = btn.querySelector('.ikon-lihat');
                const sembunyi = btn.querySelector('.ikon-sembunyi');
                if (lihat) lihat.hidden = willShow;
                if (sembunyi) sembunyi.hidden = !willShow;
            });
        });

        document.querySelectorAll('.auth-form .text-input').forEach((input) => {
            input.addEventListener('input', () => {
                input.classList.remove('is-invalid');
                input.removeAttribute('aria-invalid');
                const errId = input.getAttribute('aria-describedby');
                const errEl = errId ? document.getElementById(errId) : null;
                if (errEl) errEl.textContent = '';
            });
        });
    });
})();

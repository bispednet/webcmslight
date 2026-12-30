document.addEventListener('DOMContentLoaded', () => {
    // Do not hide above-the-fold content or depend on a JS bundle to reveal it.
    if ('IntersectionObserver' in window && !matchMedia('(prefers-reduced-motion: reduce)').matches) {
        const obs = new IntersectionObserver(entries => {
            entries.forEach(({target, isIntersecting}) => {
                if (!isIntersecting) return;
                target.style.animationDelay = (Number(target.dataset.animateDelay) || 0) + 'ms';
                target.classList.add('animate-visible');
                obs.unobserve(target);
            });
        });
        document.querySelectorAll('[data-animate]').forEach(el => {
            if (el.getBoundingClientRect().top >= window.innerHeight) obs.observe(el);
        });
    }

    function disclosure(button, panel) {
        if (!button || !panel) return;
        function set(open) {
            button.setAttribute('aria-expanded', String(open));
            panel.classList.toggle('hidden', !open);
        }
        button.addEventListener('click', () => set(panel.classList.contains('hidden')));
        function closeOutside(event) {
            if (!panel.contains(event.target) && !button.contains(event.target)) set(false);
        }
        document.addEventListener('click', closeOutside);
        document.addEventListener('focusin', closeOutside);
        document.addEventListener('keydown', event => {
            if (event.key === 'Escape' && !panel.classList.contains('hidden')) {
                set(false);
                button.focus();
            }
        });
    }
    disclosure(document.querySelector('[data-toggle-mobile-nav]'), document.querySelector('[data-mobile-nav]'));
    document.querySelectorAll('[data-dropdown]').forEach(dd => {
        disclosure(dd.querySelector('[data-dropdown-toggle]'), dd.querySelector('[data-dropdown-panel]'));
    });

    // ── Theme toggle ─────────────────────────────────────────────────────────
    function applyThemeIcons(theme) {
        document.querySelectorAll('#icon-sun').forEach(el => el.classList.toggle('hidden', theme !== 'dark'));
        document.querySelectorAll('#icon-moon').forEach(el => el.classList.toggle('hidden', theme === 'dark'));
    }

    applyThemeIcons(document.documentElement.dataset.theme);
    document.querySelectorAll('[data-theme-toggle]').forEach(btn => {
        btn.addEventListener('click', () => {
            const cur  = document.documentElement.dataset.theme;
            const next = cur === 'light' ? 'dark' : 'light';
            document.documentElement.dataset.theme = next;
            try { localStorage.setItem('bisped-theme', next); } catch { /* Page only */ }
            applyThemeIcons(next);
        });
    });

    // ── Clipboard copy ───────────────────────────────────────────────────────
    document.querySelectorAll('[data-copy-text]').forEach(btn => {
        btn.addEventListener('click', async () => {
            const text = btn.getAttribute('data-copy-text');
            if (!text) return;
            try {
                await (navigator.clipboard?.writeText
                    ? navigator.clipboard.writeText(text)
                    : Promise.resolve(document.execCommand('copy')));
                const orig = btn.innerHTML;
                btn.innerHTML = '✓ Copiato';
                setTimeout(() => { btn.innerHTML = orig; }, 2000);
            } catch (err) { console.error('Copy failed', err); }
        });
    });

    // ── Category pill scroll spy ─────────────────────────────────────────────
    const catPills = document.querySelectorAll('.cat-pill[href^="#"]');
    if (catPills.length > 0) {
        catPills.forEach(pill => {
            pill.addEventListener('click', () => {
                catPills.forEach(p => p.classList.remove('active'));
                pill.classList.add('active');
            });
        });
    }
});

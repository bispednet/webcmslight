(() => {
    'use strict';
    const key = 'bisped-cookie-consent';
    const banner = document.getElementById('cookie-banner');
    const preferences = document.getElementById('cookie-preferences');
    const root = document.documentElement;
    if (!banner || !preferences) return;
    let previous;
    let choice;
    try { choice = localStorage.getItem(key); } catch { /* browser blocks storage */ }

    function reserveSpace() {
        const height = banner.hidden ? 0 : Math.ceil(banner.getBoundingClientRect().height);
        root.style.setProperty('--cookie-space', height + 'px');
    }
    function show(open) {
        banner.hidden = !open;
        reserveSpace();
        if (open && previous) {
            banner.querySelector('[data-consent="' + (choice === 'all' ? 'all' : 'essential') + '"]').focus();
        } else if (!open && previous) {
            previous.focus({preventScroll: true});
            previous = null;
        }
    }

    function withdraw() {
        const cfg = window.BISPED_ANALYTICS || {};
        if (cfg.ga4) window['ga-disable-' + cfg.ga4] = true;
        if (window.gtag) window.gtag('consent', 'update', {
            ad_storage: 'denied', ad_user_data: 'denied', ad_personalization: 'denied', analytics_storage: 'denied'
        });
        if (window.fbq) window.fbq('consent', 'revoke');
        // Only first-party analytics cookies can be removed by this origin.
        try {
            for (const cookie of document.cookie.split(';')) {
                const name = cookie.split('=')[0].trim();
                if (!/^(_ga(_[a-z0-9]+)?|_fbp|_fbc)$/i.test(name)) continue;
                document.cookie = name + '=; Max-Age=0; Path=/';
                document.cookie = name + '=; Max-Age=0; Path=/; Domain=' + location.hostname;
            }
        } catch { /* cookies disabled */ }
    }
    function apply(next) {
        const old = choice;
        choice = next;
        show(!['all', 'essential'].includes(choice));
        if (next === 'all') {
            const cfg = window.BISPED_ANALYTICS || {};
            if (cfg.ga4) window['ga-disable-' + cfg.ga4] = false;
            if (window.__bispedAnalyticsLoaded) {
                if (window.gtag) window.gtag('consent', 'update', {
                    ad_storage: 'granted', ad_user_data: 'granted', ad_personalization: 'granted', analytics_storage: 'granted'
                });
                if (window.fbq) window.fbq('consent', 'grant');
            } else {
                // Let the browser finish the click and restore keyboard focus
                // before creating third-party tags. Respect a rapid revocation.
                setTimeout(() => {
                    if (choice === 'all') window.bispedLoadAnalytics?.();
                }, 0);
            }
        } else if (old === 'all') {
            withdraw();
        }
    }

    preferences.hidden = false;
    // Measure intent only. Never include a phone number, a URL, a message or a booking reference.
    document.addEventListener('click', event => {
        if (choice !== 'all' || !window.__bispedAnalyticsLoaded) return;
        const anchor = event.target.closest?.('a[href]');
        if (!anchor) return;
        const target = new URL(anchor.href, location.href);
        const kind = target.protocol === 'tel:' ? 'phone'
            : target.hostname === 'wa.me' ? 'whatsapp'
            : target.origin === location.origin && ['/appuntamenti', '/en/appointments'].includes(target.pathname) ? 'appointment'
            : target.origin === location.origin && ['/aiuto', '/en/help'].includes(target.pathname) ? 'birdesk'
            : target.origin === location.origin && target.pathname === '/media/bisped/guida-ospitalita.pdf' ? 'hospitality_guide'
            : null;
        if (!kind) return;
        const cfg = window.BISPED_ANALYTICS || {};
        if (cfg.ga4 && window.gtag) window.gtag('event', 'contact_click', {contact_method:kind});
        if (cfg.metaPixel && window.fbq) window.fbq('trackCustom', 'ContactClick', {channel:kind});
    });
    preferences.addEventListener('click', () => { previous = preferences; show(true); });
    banner.querySelectorAll('[data-consent]').forEach(button => button.addEventListener('click', () => {
        try { localStorage.setItem(key, button.dataset.consent); } catch { /* page-only preference */ }
        apply(button.dataset.consent);
    }));
    banner.addEventListener('keydown', event => {
        if (event.key === 'Escape' && previous) show(false);
    });
    window.addEventListener('storage', event => {
        if (event.key === key || event.key === null) apply(event.newValue);
    });
    if ('ResizeObserver' in window) new ResizeObserver(reserveSpace).observe(banner);
    window.addEventListener('resize', reserveSpace);
    apply(choice);
})();

(() => {
    'use strict';
    const get = id => document.getElementById(id);
    const config = JSON.parse(get('catalog-data').textContent);
    const form = get('catalog-search');
    const search = get('product-search');
    const sort = get('product-sort');
    const categories = get('cat-pills');
    const subs = get('sub-pills');
    const grid = get('product-grid');
    const more = get('load-more');
    const previous = get('previous-page');
    const defaults = {cat: 'all', sub: 'all', q: '', sort: 'featured', page: 1};
    const en = document.documentElement.lang === 'en';
    let state = config.filters;
    let firstPage = state.page;
    let timer;
    let pending;
    let retry;

    function urlFor(next) {
        const url = new URL(config.base, location.origin);
        url.search = location.search;
        for (const [key, value] of Object.entries(next)) {
            if (value === defaults[key]) url.searchParams.delete(key);
            else url.searchParams.set(key, value);
        }
        return url;
    }

    function readUrl() {
        const params = new URLSearchParams(location.search);
        const next = {...defaults};
        for (const key of Object.keys(defaults)) next[key] = params.get(key) || defaults[key];
        next.page = Math.min(100000, Math.max(1, Number.parseInt(next.page, 10) || 1));
        const legacy = location.hash.slice(1).toLowerCase();
        if (legacy === 'informatica' || Object.hasOwn(config.macros, legacy)) {
            next.cat = legacy === 'informatica' ? 'componenti' : legacy;
            next.sub = 'all';
            next.page = 1;
        }
        return next;
    }

    function active(link, selected) {
        link.classList.toggle('active', selected);
        if (selected) link.setAttribute('aria-current', 'true');
        else link.removeAttribute('aria-current');
    }

    function syncFilters(next) {
        const category = Object.hasOwn(config.macros, next.cat) ? config.macros[next.cat] : null;
        get('reparto-head').hidden = !category;
        get('reparto-label').textContent = category?.label || '';
        get('reparto-sub').textContent = category?.sub || '';
        form.elements.cat.value = next.cat;
        form.elements.sub.value = next.sub;
        if (search.value.trim() !== next.q) search.value = next.q;
        sort.value = next.sort;
        for (const link of categories.querySelectorAll('[data-filter]')) {
            active(link, link.dataset.filter === next.cat);
            link.href = urlFor({...next, cat: link.dataset.filter, sub: 'all', page: 1});
        }
        const options = Object.hasOwn(config.subcats, next.cat) ? config.subcats[next.cat] : [];
        const focused = document.activeElement?.dataset?.sub;
        subs.replaceChildren();
        subs.hidden = options.length < 2;
        if (!subs.hidden) {
            for (const option of [{slug: 'all', label: config.all}, ...options]) {
                const link = document.createElement('a');
                link.className = 'cat-pill cat-pill--sub';
                link.dataset.sub = option.slug;
                link.textContent = option.label + (option.n ? ' (' + option.n + ')' : '');
                link.href = urlFor({...next, sub: option.slug, page: 1});
                active(link, option.slug === next.sub);
                subs.appendChild(link);
                if (option.slug === focused) link.focus({preventScroll: true});
            }
        }
        document.querySelectorAll('a[data-language]').forEach(link => {
            const target = new URL(link.href);
            target.search = urlFor(next).search;
            if (link.dataset.language === 'it') target.searchParams.set('lang', 'it');
            else target.searchParams.delete('lang');
            link.href = target;
        });
    }

    async function load(next, {append = false, historyMode = 'pushState'} = {}) {
        clearTimeout(timer);
        pending?.abort();
        const controller = new AbortController();
        const timeout = setTimeout(() => controller.abort(), 25000);
        pending = controller;
        get('catalog-error').hidden = true;
        get('no-results').hidden = true;
        get('grid-loading').hidden = false;
        more.hidden = previous.hidden = true;
        grid.setAttribute('aria-busy', 'true');
        const target = urlFor(next);
        if (!append) {
            state = next;
            syncFilters(next);
            grid.replaceChildren();
            if (target.href !== location.href) history[historyMode](null, '', target);
        }
        const url = new URL(config.base + '/load', location.origin);
        url.search = new URLSearchParams(next).toString();
        try {
            const response = await fetch(url, {headers: {Accept: 'application/json'}, signal: controller.signal});
            if (!response.ok) throw new Error('Load failed');
            const result = await response.json();
            if (controller !== pending) return;
            if (typeof result.html !== 'string' || typeof result.hasMore !== 'boolean') throw new Error('Invalid response');
            const template = document.createElement('template');
            template.innerHTML = result.html;
            const known = new Set(Array.from(grid.querySelectorAll('.product-item'), item => item.href));
            for (const item of template.content.querySelectorAll('.product-item')) {
                if (known.has(item.href)) item.remove();
                else known.add(item.href);
            }
            const first = template.content.querySelector('.product-item');
            grid.appendChild(template.content);
            if (append) {
                history[historyMode](null, '', target);
                state = next;
                syncFilters(next);
                first?.focus({preventScroll: true});
            } else {
                firstPage = next.page;
            }
            more.href = urlFor({...next, page: next.page + 1});
            more.hidden = !result.hasMore;
            previous.href = urlFor({...next, page: Math.max(1, firstPage - 1)});
            previous.hidden = firstPage <= 1;
            get('no-results').hidden = !!grid.childElementCount;
            get('grid-count').textContent = String(result.total) + (en ? ' products' : ' prodotti');
            retry = null;
        } catch {
            if (controller !== pending) return;
            get('catalog-error').hidden = false;
            retry = () => load(next, {append, historyMode});
        } finally {
            clearTimeout(timeout);
            if (controller === pending) {
                pending = null;
                get('grid-loading').hidden = true;
                grid.setAttribute('aria-busy', 'false');
            }
        }
    }

    const filters = () => ({...state, page: 1, q: search.value.trim(), sort: sort.value});
    const plainClick = event => !event.ctrlKey && !event.metaKey && !event.shiftKey && !event.altKey && event.button === 0;
    [categories, subs].forEach(container => container.addEventListener('click', event => {
        const link = event.target.closest('a');
        if (!link || !plainClick(event)) return;
        event.preventDefault();
        if (link.dataset.filter) {
            load({...filters(), cat: link.dataset.filter, sub: 'all'});
            (get('reparto-head').hidden ? grid : get('reparto-head')).scrollIntoView();
        } else {
            load({...filters(), sub: link.dataset.sub});
        }
    }));
    form.addEventListener('submit', event => { event.preventDefault(); load(filters()); });
    search.addEventListener('input', () => {
        clearTimeout(timer);
        pending?.abort();
        pending = null;
        more.hidden = previous.hidden = true;
        timer = setTimeout(() => load(filters()), 300);
    });
    sort.addEventListener('change', () => load(filters()));
    more.addEventListener('click', event => {
        if (!plainClick(event)) return;
        event.preventDefault();
        if (!pending) load({...state, page: state.page + 1}, {append: true});
    });
    get('catalog-retry').addEventListener('click', () => retry?.());
    function restore() {
        clearTimeout(timer);
        const next = readUrl();
        if (Object.keys(defaults).some(key => next[key] !== state[key]) || pending) {
            load(next, {historyMode: 'replaceState'});
        } else {
            syncFilters(next);
        }
    }
    window.addEventListener('popstate', restore);
    window.addEventListener('hashchange', restore);
    if (location.hash) restore();
})();

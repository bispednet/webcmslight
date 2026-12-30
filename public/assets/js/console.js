(() => {
    'use strict';
    const find = s => document.querySelector(s);
    const sidebar = find('#cms-sidebar');
    const nav = find('#cms-nav');
    const search = find('#cms-search');
    const trigger = find('[data-open-menu]');
    const close = find('[data-close-menu]');
    const veil = find('#cms-veil');
    const work = find('.cms-work');
    const theme = find('[data-theme]');
    const compact = matchMedia('(max-width: 979px)');
    const links = Array.from(nav.querySelectorAll('a'));
    const fold = s => s.normalize('NFD').replace(/\p{Diacritic}/gu,'').toLowerCase().trim();
    const updateFilter = () => {
        const q = fold(search.value);
        for (const link of links) link.hidden = !fold(link.textContent+' '+link.pathname).includes(q);
        nav.querySelectorAll('section').forEach(section => {
            section.hidden = !section.querySelector('a:not([hidden])');
        });
        nav.querySelector('p').hidden = !!nav.querySelector('a:not([hidden])');
        nav.scrollTop = 0;
    };
    const resetFilter = () => {search.value=''; updateFilter()};
    const showActive = () => {
        const link = nav.querySelector('[aria-current]');
        if (link && (link.offsetTop-nav.offsetTop+link.offsetHeight > nav.clientHeight)) {
            nav.scrollTop = link.getBoundingClientRect().top - nav.getBoundingClientRect().top + nav.scrollTop - nav.clientHeight/2;
        }
    };
    const setMenu = open => {
        open = open && compact.matches;
        document.body.classList.toggle('cms-open', open);
        trigger.setAttribute('aria-expanded', String(open));
        sidebar.inert = compact.matches && !open;
        work.inert = open;
        veil.hidden = !open;
        if (open) {
            sidebar.setAttribute('role','dialog');
            sidebar.setAttribute('aria-modal','true');
            close.focus();
            showActive();
        } else {
            sidebar.removeAttribute('role');
            sidebar.removeAttribute('aria-modal');
            if (compact.matches && document.activeElement!==trigger && sidebar.contains(document.activeElement)) trigger.focus();
        }
    };
    const dismiss = () => {setMenu(false);trigger.focus()};
    trigger.addEventListener('click', () => setMenu(true));
    close.addEventListener('click', dismiss);
    veil.addEventListener('click', dismiss);
    compact.addEventListener('change', () => {setMenu(false);showActive()});
    search.addEventListener('input', updateFilter);
    document.addEventListener('keydown', e => {
        if (e.key==='k' && (e.ctrlKey || e.metaKey)) {
            e.preventDefault();
            if(compact.matches) setMenu(true);
            search.focus(); search.select();
        } else if (e.key==='Escape' && sidebar.contains(e.target)) {
            e.preventDefault();
            if (search.value) {resetFilter();search.focus()}
            else if (!veil.hidden) dismiss();
            else find('#cms-main').focus();
        } else if ((e.key==='Enter'||e.key==='ArrowDown') && e.target===search) {
            e.preventDefault();
            const link = nav.querySelector('a:not([hidden])');
            if (e.key==='Enter') link?.click(); else link?.focus();
        } else if (e.key==='Tab' && !veil.hidden) {
            const focusable = Array.from(sidebar.querySelectorAll('a,button,input:not([type=hidden])')).filter(n=>n.getClientRects().length);
            const first=focusable[0],last=focusable.at(-1);
            if (e.shiftKey && e.target===first) {e.preventDefault();last.focus()}
            else if (!e.shiftKey && e.target===last) {e.preventDefault();first.focus()}
        }
    });
    const setTheme = light => {
        document.body.classList.toggle('cms-light', light);
        theme.setAttribute('aria-pressed',String(light));
    };
    try {setTheme(localStorage.getItem('bisped.cms.theme')==='light')} catch {}
    theme.addEventListener('click', () => {
        const light = !document.body.classList.contains('cms-light');
        setTheme(light);
        try {localStorage.setItem('bisped.cms.theme',light?'light':'dark')} catch {}
    });
    // Preserve native validation and reveal hidden invalid fields in the settings panels.
    document.addEventListener('invalid', event => {
        for(let d=event.target.closest('details');d;d=d.parentElement?.closest('details')) d.open=true;
    },true);
    document.querySelectorAll('.cms-main .overflow-x-auto:has(table)').forEach(box=>{
        box.tabIndex=0;
        box.setAttribute('role','region');
        box.setAttribute('aria-label','Tabella scorrevole');
    });
    // Native menus keep their plain options without JS. Group long lists by offer on first use.
    function groupCampaigns(select) {
        if(select.dataset.grouped) return;
        const groups = new Map();
        for (const option of Array.from(select.options)) {
            if (!/^[A-Z]{2}-[A-Z]{2}[0-9]{2}$/.test(option.value)) continue;
            const key = option.text.split(' · ')[1];
            if (!groups.has(key)) {
                const group = document.createElement('optgroup');
                group.label = key;
                groups.set(key,group);
                select.append(group);
            }
            groups.get(key).append(option);
        }
        select.dataset.grouped='true';
    }
    for (const select of document.querySelectorAll('select[name="campaign"],select[name="campaign_override"]')) {
        const organize=()=>{
            const value=select.value;
            groupCampaigns(select);
            select.value=value;
        };
        const section=select.closest('details');
        if(!section || section.open) organize();
        else section.addEventListener('toggle',organize,{once:true});
    }
    document.body.classList.add('cms-ready');
    setMenu(false);
    showActive();
})();

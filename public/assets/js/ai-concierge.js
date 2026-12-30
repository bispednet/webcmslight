(() => {
    'use strict';
    const root = document.querySelector('[data-ai-concierge]');
    if (!root) return;
    const find = selector => root.querySelector(selector);
    const panel = find('[data-ai-panel]');
    const messages = find('[data-ai-messages]');
    const status = find('[data-ai-status]');
    const form = find('[data-ai-form]');
    const input = form.querySelector('input');
    const submit = form.querySelector('button');
    const consent = find('[name="consent_privacy"]');
    const handoffLink = find('[data-ai-handoff]');
    const openButton = find('[data-ai-open]');
    const en = document.documentElement.lang === 'en';
    const tr = (it, english) => en ? english : it;
    const sectors = {
        serenai: tr('Linea e telefonia', 'Connectivity and phone'),
        andreai: tr('Assistenza tecnica', 'Technical support'),
        sarai: tr('Energia e pratiche', 'Energy and contracts'),
        router: tr('WhatsApp guidato', 'Guided WhatsApp')
    };
    let csrf = '';
    let conversationId = '';
    let busy = false;
    let handoff = false;
    let draft = null;
    function draftId(text) {
        if (!draft || draft.text !== text || draft.consent !== consent.checked) {
            const bytes = crypto.getRandomValues(new Uint8Array(16));
            draft = {text, consent: consent.checked, id: Array.from(bytes, b => b.toString(16).padStart(2, '0')).join('')};
        }
        return draft.id;
    }

    // Only assistant copy can contain actions. Match complete, known tokens so
    // names, private messages and arbitrary HTML/URLs are always plain text.
    const destinations = new Map([
        ['/contatti?topic=Preventivo+prodotto', 'Chiedi un preventivo'],
        ['/en/contact?topic=Preventivo+prodotto', 'Request a quote'],
        ['/appuntamenti?service_type=Energia', 'Richiedi un appuntamento'],
        ['/en/appointments?service_type=Energia', 'Request an appointment'],
        ['/energia', 'Energia da Bisped'],
        ['/en/energy', 'Energy at Bisped'],
        ['/telefonia', 'Telefonia da Bisped'],
        ['/en/mobile-services', 'Mobile services at Bisped'],
        ['/telefonia#dispositivi', 'Scopri i dispositivi'],
        ['/en/mobile-services#dispositivi', 'Browse devices']
    ]);
    const brands = {tim:'TIM', fastweb:'Fastweb', sky:'Sky', windtre:'WINDTRE', iliad:'iliad', kena:'Kena Mobile', 'very-mobile':'Very Mobile'};
    for (const [slug, name] of Object.entries(brands)) {
        destinations.set('/telefonia/' + slug, 'Consulenza ' + name);
        destinations.set('/en/mobile-services/' + slug, name + ' advice');
    }

    function assistantText(node, text) {
        for (const token of text.split(/(\s+)/)) {
            const url = token.replace(/[.,;!]$/, '');
            const path = url.replace(/^https:\/\/(?:www\.)?bisped\.net(?=\/)/, '');
            const product = /^\/(?:en\/)?products\/[a-zA-Z0-9][a-zA-Z0-9_-]*$/.test(path);
            const label = product ? tr('Scheda prodotto', 'View product') : destinations.get(path);
            if (!label) {
                node.append(token);
                continue;
            }
            const link = document.createElement('a');
            link.href = path;
            link.className = 'font-semibold underline';
            link.textContent = label;
            node.append(link, token.slice(url.length));
        }
    }

    function bubble(role, text) {
        const node = document.createElement('p');
        node.className = 'ai-concierge__message ai-concierge__message--' + role;
        if (role === 'bot') assistantText(node, String(text));
        else node.textContent = text;
        messages.appendChild(node);
        messages.scrollTop = messages.scrollHeight;
    }
    function openWhatsApp(url) {
        if (!/^https:\/\/wa\.me\/[0-9]+(?:\?|$)/i.test(url)) return;
        handoff = true;
        form.hidden = true;
        consent.disabled = true;
        handoffLink.href = url;
        find('[data-ai-handoff-container]').hidden = false;
        // A popup can be blocked even when window.open returns no error.
        // Always leave a manual link, including if the visitor returns on mobile.
        if (panel.hidden) return;
        handoffLink.focus();
        try {
            if (/Android|iPhone|iPad|iPod/i.test(navigator.userAgent)) {
                location.assign(url);
            } else {
                window.open(url, '_blank', 'noopener,noreferrer');
            }
        } catch { /* The manual link is already visible. */ }
    }
    async function request(text = '') {
        if (busy || handoff) return;
        const starting = !text;
        const controller = new AbortController();
        const timer = setTimeout(() => controller.abort(), starting ? 20000 : 60000);
        busy = true;
        submit.disabled = true;
        input.readOnly = !starting;
        form.setAttribute('aria-busy', 'true');
        status.textContent = starting ? tr('Connessione…', 'Connecting…') : tr('Attendo la risposta…', 'Waiting for a reply…');
        try {
            const response = await fetch('/ai/concierge/' + (starting ? 'bootstrap' : 'message'), {
                signal: controller.signal,
                cache: 'no-store',
                ...(starting ? {} : {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({
                        csrf, conversation_id: conversationId, message: text, request_id: draftId(text),
                        consent_privacy: consent.checked
                    })
                })
            });
            const data = await response.json();
            if (data.csrf) csrf = data.csrf;
            if (data.conversation_id) conversationId = data.conversation_id;
            if (!response.ok || data.error || !csrf || !conversationId || (!data.reply && !data.handoff?.url)) {
                throw new Error('Empty or invalid reply');
            }
            if (!starting) {
                draft = null;
                bubble('user', text);
                input.value = '';
            }
            status.textContent = '';
            if (data.reply) bubble('bot', data.reply);
            find('[data-ai-agent-subtitle]').textContent = sectors[data.agent?.key] || sectors.router;
            if (data.action === 'redirect_whatsapp' && data.handoff?.url) openWhatsApp(data.handoff.url);
        } catch {
            // A lost response is ambiguous. Never retry a POST automatically.
            status.textContent = starting
                ? tr('Connessione non riuscita. ', 'Could not connect. ')
                : tr('Risposta non ricevuta. La bozza è qui. ', 'No reply received. Your draft is still here. ');
            const retry = document.createElement('button');
            retry.type = 'button';
            retry.textContent = tr('Riprova', 'Retry');
            retry.addEventListener('click', () => starting ? request() : form.requestSubmit());
            status.appendChild(retry);
        } finally {
            clearTimeout(timer);
            busy = false;
            form.setAttribute('aria-busy', 'false');
            input.readOnly = false;
            submit.disabled = handoff || !csrf || !conversationId;
            if (!panel.hidden && !handoff && (document.activeElement === submit || document.activeElement === document.body)) {
                input.focus();
            }
        }
    }

    function close() {
        panel.hidden = true;
        openButton.setAttribute('aria-expanded', 'false');
        openButton.focus();
    }
    openButton.addEventListener('click', () => {
        if (!panel.hidden) return close();
        panel.hidden = false;
        openButton.setAttribute('aria-expanded', 'true');
        if (!conversationId || !csrf) request();
        (handoff ? handoffLink : input).focus();
    });
    find('[data-ai-close]').addEventListener('click', close);
    form.addEventListener('submit', event => {
        event.preventDefault();
        const text = input.value.trim();
        if (text && !busy && conversationId && csrf) request(text);
    });
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && !panel.hidden) close();
    });
})();

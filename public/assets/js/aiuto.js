'use strict';
const phone = document.getElementById('phone');
if (phone && (/Android|iPhone|iPad|iPod/i.test(navigator.userAgent) ||
    (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1))) {
    phone.hidden = false;
    document.getElementById('computer').hidden = true;
}
const copy = document.getElementById('copy');
if (copy) {
    const message = document.getElementById('message');
    const status = document.getElementById('status');
    const en = document.documentElement.lang === 'en';
    copy.hidden = false;
    copy.addEventListener('click', async () => {
        try {
            await navigator.clipboard.writeText(message.textContent);
            status.textContent = en ? 'Message copied.' : 'Messaggio copiato.';
        } catch {
            const range = document.createRange();
            range.selectNodeContents(message);
            const selection = window.getSelection();
            selection.removeAllRanges();
            selection.addRange(range);
            status.textContent = en ? 'Text selected. Copy it to your email.' : 'Testo selezionato. Copialo nella tua email.';
        }
    });
}

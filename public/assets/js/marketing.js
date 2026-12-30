(() => {
    'use strict';
    const report = text => document.getElementById('mk-status').textContent = text;
    for (const button of document.querySelectorAll('.marketing [data-copy]')) {
        button.addEventListener('click', async () => {
            const field = document.getElementById(button.dataset.copy);
            try {
                await navigator.clipboard.writeText(field.value);
                report('Copiato negli appunti.');
                button.textContent = 'Copiato';
            } catch {
                field.focus();
                field.select();
                report('Selezione pronta. Usa Copia sul dispositivo.');
            }
        });
    }
    const edit = document.querySelector('.marketing textarea[name=body]')?.form;
    edit?.addEventListener('input', () => {
        for (const field of document.querySelectorAll('.mk-actions button, .marketing [data-copy]')) field.disabled = true;
        report('Salva le modifiche prima di approvare o usare il materiale.');
        const group = document.querySelector('.mk-actions');
        if (group && !group.dataset.changed) {
            group.dataset.changed = 'true';
            group.prepend('Salva prima le modifiche. I controlli si riferiscono alla versione salvata.');
        }
    });
    for (const box of document.querySelectorAll('.marketing [data-qr]')) {
        try {
            const code = qrcode(0, 'M');
            code.addData(box.dataset.qr);
            code.make();
            const svg = code.createSvgTag(5, 20);
            const image = new Image();
            image.alt = 'QR per ' + box.dataset.file;
            image.src = 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent(svg);
            const link = document.createElement('a');
            link.textContent = 'Scarica QR da stampare';
            link.download = box.dataset.file + '.svg';
            link.href = image.src;
            box.append(image, link);
        } catch {
            box.textContent = 'QR non disponibile. Verifica il link o usa il testo.';
        }
    }
})();

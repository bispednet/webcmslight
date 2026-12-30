<section class="card space-y-4" id="listino" hidden aria-labelledby="titolo-listino">
    <h2 class="text-lg font-semibold" id="titolo-listino">Parti da una circolare o da un listino</h2>
    <p class="text-muted" id="uso-listino">Il file resta su questo dispositivo. Seleziona un’offerta alla volta e controlla i dati prima di salvarla.</p>
    <label class="form-label">PDF, Excel o CSV · massimo 15 MB
        <input class="form-input" type="file" aria-describedby="uso-listino" accept=".pdf,.xls,.xlsx,.csv" data-list-file>
    </label>
    <p role="status" aria-live="polite" data-list-status></p>
    <div hidden data-list-view class="space-y-4">
        <div class="grid gap-3 md:grid-cols-2">
            <label class="form-label">Pagina o foglio<select class="form-select" data-list-page></select></label>
            <label class="form-label" data-list-row-label hidden>Riga dell’offerta<select class="form-select" data-list-row></select></label>
        </div>
        <label class="form-label">Testo della fonte
            <textarea rows="7" readonly data-list-text></textarea>
        </label>
        <div class="flex flex-wrap gap-3">
            <button type="button" class="btn-outline" data-list-review>Analizza la selezione o la pagina</button>
            <button type="button" class="btn-outline" data-list-clear>Chiudi documento</button>
        </div>
        <div hidden data-list-preview class="space-y-4">
            <p class="text-muted" id="istruzioni-campi">Spunta solo i dati da riportare nella bozza. I campi scelti sostituiranno i valori presenti. Non trasferire note interne nei testi pubblici.</p>
            <div class="grid gap-3 md:grid-cols-2" role="group" aria-labelledby="istruzioni-campi" data-list-fields></div>
            <button type="button" class="btn-primary" data-list-apply>Compila i campi selezionati</button>
        </div>
    </div>
</section>
<script type="module" src="/assets/js/price-list.js?v=2"></script>

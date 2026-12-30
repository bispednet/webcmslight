<?php
$steps = $local ? ($en ? [
    ['A realistic trial','Use sample files to test document search, transcription or drafting. Leave confidential information out of the first test.'],
    ['A hardware check','We check RAM, graphics memory, storage and power consumption, then compare response times with the budget you set.'],
    ['Where data goes','We map access, updates, backups and any external connections before deciding what can run offline.'],
] : [
    ['Una prova concreta','Usiamo file di esempio per cercare informazioni, trascrivere o preparare bozze. Per la prima prova lascia fuori i dati riservati.'],
    ['Il PC adatto','Verifichiamo RAM, memoria video, spazio e consumi. Confrontiamo i tempi di risposta con il budget che hai a disposizione.'],
    ['Dove vanno i dati','Prima di decidere cosa tenere offline, controlliamo chi può accedere ai dati, i backup, gli aggiornamenti e i collegamenti esterni.'],
]) : ($en ? [
    ['Choose a task','How long does it take to find a price, reply to a request or compare two documents? We measure your current process.'],
    ['Try a small example','We test an assistant with approved material and sample questions. You check the sources and decide what needs human review.'],
    ['Estimate the return','We compare time saved with setup, ongoing maintenance and operating costs. You decide whether to expand the trial.'],
] : [
    ['Scegli un’attività','Quanto tempo serve per cercare un prezzo, rispondere a una richiesta o confrontare due documenti? Misuriamo il lavoro di oggi.'],
    ['Prova con un esempio','Testiamo un assistente con fonti approvate e domande campione. Verifichi le fonti e decidi quali risposte richiedono un controllo umano.'],
    ['Valuta il risultato','Confrontiamo il tempo risparmiato con i costi di avvio, manutenzione e utilizzo. Decidi tu se estendere la prova.'],
]);
?>
<div class="space-y-10">
    <section class="tech-grid rounded-lg border p-6 md:p-16" style="border-color:var(--c-border);background:var(--c-surface)">
        <p class="section-label mb-5"><a href="/servizi#ai" style="display:inline-flex;align-items:center;min-height:28px"><?= $en ? 'Services' : 'Servizi' ?> / AI &amp; Software</a></p>
        <h1 class="max-w-4xl font-display text-4xl font-black tracking-tight md:text-5xl" style="color:var(--c-acc)"><?= $title ?></h1>
        <p class="mt-6 max-w-3xl text-lg leading-8" style="color:var(--c-muted)"><?= $intro ?></p>
        <div class="mt-6 flex flex-wrap items-center gap-5">
            <a class="btn-primary" href="<?= htmlspecialchars(\App\Services\Commercial\Campaigns::url(($en?'/en/contact':'/contatti').'?topic=AI+Agent&service=AI','AI-SN01'),ENT_QUOTES,'UTF-8') ?>"><?= $en ? 'Request a consultation' : 'Richiedi una consulenza' ?></a>
            <a class="font-bold underline" href="<?= htmlspecialchars(\App\Services\Commercial\Campaigns::carry($local ? '/ai' : '/ai-locale'),ENT_QUOTES,'UTF-8') ?>"><?= $local ? ($en ? 'AI consulting' : 'Consulenza AI') : ($en ? 'Explore local AI' : 'Scopri l’AI locale') ?></a>
        </div>
    </section>
    <div class="grid gap-5 lg:grid-cols-3">
        <?php foreach ($steps as $i=>[$heading,$detail]): ?>
        <article class="service-card">
            <p class="section-label mb-4">0<?= $i+1 ?></p>
            <h2 class="font-display text-lg font-black mb-3" style="color:var(--c-acc)"><?= $heading ?></h2>
            <p class="text-base leading-7" style="color:var(--c-muted)"><?= $detail ?></p>
        </article>
        <?php endforeach; ?>
    </div>
</div>

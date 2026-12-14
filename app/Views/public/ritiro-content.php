<?php
/** @var bool $isEnglish */
/** @var string $title */
use App\Core\Container;

$config = Container::get('config', []);
$business = $config['company']['legal_name'] ?? 'bisp&d s.r.l.';
$escape = static fn(string $text): string => htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
$steps = $isEnglish ? [
    ['Collection notice', 'We let you know when your device is available, even if it could not be repaired. The time limits run from this notice.'],
    ['Day 90', 'If the device is still here, we send a final reminder using the contact details on the service record.'],
    ['After 120 days', 'For unrepaired devices still awaiting collection, we check the notices and the legal basis for any further action.'],
] : [
    ['Avviso di ritiro', 'Ti comunichiamo quando il dispositivo è disponibile, anche se la riparazione non è riuscita. I termini decorrono da questo avviso.'],
    ['Al 90° giorno', 'Se il dispositivo è ancora in laboratorio, inviamo un ultimo sollecito ai recapiti indicati sulla scheda.'],
    ['Dopo 120 giorni', 'Solo per i beni non riparati e non ritirati, verifichiamo gli avvisi e i presupposti di legge per procedere.'],
];
$terms = $isEnglish ? [
    ['Leaving a device with us', 'These terms apply to devices brought to our Piombino workshop. You must own the device or have permission to bring it in. Check that the service record lists the device, accessories, reported fault, visible damage and your contact details. Tell us about any previous work or exposure to liquids.'],
    ['Diagnosis and estimate', 'We agree on the checks and any diagnostic charge with you in advance. You can decline the repair. Charges agreed for work already performed, including any agreed diagnostic fee, remain payable even if the device cannot be repaired.'],
    ['Approval, parts and timing', 'We carry out the work you approve on the service record or by a verifiable message. If additional faults, different parts or extra costs arise, we will ask for your approval before proceeding. Completion dates are estimates and depend on testing and parts availability. Contact us promptly if you want to change the work.'],
    ['Files and access', 'Back up your files if possible. Tell us about important files and any backup or recovery you need. We agree on those tasks separately and cannot guarantee recovery. We ask only for access needed for the work. Use a temporary code if possible, change it after collection and do not send passwords by email or chat. We ask before erasing or resetting a device unless you already authorised it.'],
    ['Collection and payment', 'Bring your receipt and settle the agreed balance after any advance payment. Contact us if someone else will collect the device, you have lost your receipt or you need to agree on a different date. We may check the identity or authority of the person collecting it. Keep your contact details up to date.'],
    ['Uncollected devices', 'After 120 days from the collection notice and a final reminder on day 90, the workshop will start the procedures permitted by law for unrepaired and uncollected devices. A reminder does not restart the period. If the reminder is missing, we check the case before going further. Repaired devices are excluded from this disposal procedure. Agreed charges remain payable.'],
    ['Disposal and stored data', 'Time alone does not transfer ownership or authorise destruction. Disposal requires specific documented authorisation from the owner or another valid legal basis. Before handing over equipment, we address any stored data separately. Discarded electronics go through authorised electrical and electronic waste channels.'],
    ['Assistance after collection', 'If the problem returns, tell us the service record number and describe what happened. We will check the work and the parts with you. Your statutory rights, including mandatory consumer protections, are unaffected.'],
] : [
    ['Consegna al laboratorio', 'Queste condizioni riguardano i dispositivi affidati al laboratorio di Piombino. Puoi consegnare un bene di tua proprietà o per cui hai l’autorizzazione del proprietario. Verifica sulla scheda il dispositivo, gli accessori, il difetto segnalato, gli eventuali danni visibili e i tuoi recapiti. Segnalaci interventi precedenti o contatti con liquidi.'],
    ['Diagnosi e preventivo', 'Prima dei controlli concordiamo con te le verifiche e l’eventuale costo della diagnosi. Puoi rifiutare il preventivo. Restano dovuti i corrispettivi pattuiti per le attività svolte, compresa l’eventuale diagnosi concordata, anche se il dispositivo risulta non riparabile.'],
    ['Autorizzazione, ricambi e tempi', 'Eseguiamo i lavori che autorizzi sulla scheda o con una comunicazione verificabile. Se emergono altri guasti, servono ricambi diversi o il costo aumenta, chiediamo la tua approvazione prima di proseguire. I tempi indicati sono stime e dipendono dalle prove e dalla disponibilità dei ricambi. Contattaci subito se vuoi modificare l’incarico.'],
    ['File e accesso al dispositivo', 'Se possibile, fai una copia dei file prima della consegna. Indicaci i dati da preservare e le esigenze di backup o recupero. Queste attività si concordano a parte e il recupero può non riuscire. Chiediamo soltanto gli accessi necessari al lavoro. Se puoi, usa un codice temporaneo e cambialo al ritiro. Evita di inviare password via email o chat. Prima di cancellare dati o ripristinare il dispositivo chiediamo il tuo consenso, salvo che tu abbia già autorizzato l’operazione.'],
    ['Riconsegna e saldo', 'Porta la ricevuta e salda l’importo concordato, al netto degli acconti. Se deleghi un’altra persona, hai perso la ricevuta o ti serve più tempo, contattaci per concordare il ritiro. Possiamo verificare l’identità o la delega di chi ritira. Avvisaci se cambiano i tuoi recapiti.'],
    ['Mancato ritiro', 'Trascorsi 120 giorni dalla comunicazione di disponibilità al ritiro, previo ultimo sollecito al 90° giorno, il laboratorio avvierà le procedure consentite dalla legge per la dismissione dei beni non riparati e non ritirati. Il sollecito non riavvia il conteggio. Se manca, la pratica resta da verificare. I dispositivi riparati sono esclusi da questa procedura di dismissione. Restano dovuti i corrispettivi pattuiti.'],
    ['Smaltimento e dati presenti', 'Il decorso del tempo non trasferisce la proprietà del bene né autorizza da solo la sua distruzione. Per lo smaltimento occorre un’autorizzazione specifica e documentata del proprietario o un altro titolo di legge. Prima del conferimento verifichiamo separatamente come gestire gli eventuali dati presenti. Le apparecchiature dismesse seguono i canali autorizzati per i rifiuti elettrici ed elettronici (RAEE).'],
    ['Assistenza dopo il ritiro', 'Se il problema si ripresenta, indicaci il numero di scheda e descrivi il difetto. Verificheremo insieme l’intervento e i ricambi utilizzati. Restano salvi tutti i diritti previsti dalla legge, comprese le tutele inderogabili del consumatore.'],
];
?>
<link rel="stylesheet" href="/assets/css/ritiro.css?v=20261214-2">
<article class="workshop-terms">
    <p class="section-label"><?= $isEnglish ? 'Piombino workshop' : 'Laboratorio di Piombino' ?></p>
    <h1><?= $escape($title) ?></h1>
    <p class="wt-lead"><?= $isEnglish
        ? 'Bring your receipt when collecting your device. If you need more time, contact us with your service record number.'
        : 'Porta la ricevuta quando passi a ritirare il dispositivo. Se hai bisogno di più tempo, contattaci indicando il numero di scheda.' ?></p>
    <div class="wt-contact">
        <a class="btn-primary" href="tel:+39056531136"><?= $isEnglish ? 'Call' : 'Chiama' ?> 0565 31136</a>
        <a class="btn-outline" href="mailto:negozio@bisped.net">negozio@bisped.net</a>
    </div>
    <ol class="wt-steps">
        <?php foreach ($steps as [$label, $note]): ?>
            <li><strong><?= $escape($label) ?></strong><?= $escape($note) ?></li>
        <?php endforeach; ?>
    </ol>
    <p class="wt-notice"><strong><?= $isEnglish ? 'No automatic disposal.' : 'Nessuno smaltimento automatico.' ?></strong>
        <?= $isEnglish ? 'Specific permission from the owner or another legal basis is required.' : 'Serve l’autorizzazione specifica del proprietario o un altro titolo di legge.' ?>
    </p>
    <div class="wt-conditions">
        <?php foreach ($terms as $i => [$heading, $text]): ?>
            <section id="art-<?= $i + 1 ?>">
                <h2><span><?= sprintf('%02d', $i + 1) ?></span><?= $escape($heading) ?></h2>
                <p><?= $escape($text) ?></p>
            </section>
        <?php endforeach; ?>
    </div>
    <div class="wt-foot">
        <strong><?= $escape($business) ?></strong> · Piazza della Costituzione, 68 · 57025 Piombino (LI)<br>
        <time datetime="2026-12-14"><?= $isEnglish ? 'Version of 14 December 2026' : 'Versione del 14 dicembre 2026' ?></time>
        · <a href="/legal#privacy-policy"><?= $isEnglish ? 'Website privacy policy' : 'Privacy del sito' ?></a>
        · <a href="/ritiro">bisped.net/ritiro</a>
    </div>
</article>

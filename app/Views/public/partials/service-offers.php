<?php
use App\Services\Commercial\Campaigns;
use App\Support\I18n;

// One set of destinations for the service cards, homepage and in-store guidance.
// The public form keeps its canonical Italian option values in either language.
return (static function (): array {
    $locale = I18n::currentLocale();
    $en = $locale === 'en';
    $offers = [
        'PC' => [
            'id' => 'assistenza',
            'label' => $en ? 'Windows support' : 'Aiuto PC Windows',
            'title' => $en ? 'Can we fix it remotely?' : 'Possiamo risolvere a distanza?',
            'text' => $en
                ? 'Tell us by phone what went wrong. We agree on the cost before starting. For suitable Windows issues we use Birdesk Lite. If the PC needs hands-on work, we arrange a workshop visit.'
                : 'Raccontaci il problema al telefono. Concordiamo il costo prima di iniziare. Su Windows possiamo usare Birdesk Lite se il caso lo permette. Se serve un controllo fisico, ti aspettiamo in laboratorio.',
            'path' => '/teleassistenza',
            'cta' => $en ? 'Request remote support' : 'Chiedi teleassistenza',
        ],
        'NU' => [
            'id' => 'dal-vecchio-al-nuovo',
            'label' => $en ? 'Device setup' : 'Cambio dispositivo',
            'title' => $en ? 'From your old device to your new one' : 'Dal vecchio al nuovo',
            'text' => $en
                ? 'Tell us both models and what you want to move. At handover we check photos, email and sign-ins together using a checklist. We quote the transfer separately from the device.'
                : 'Indicaci i due modelli e cosa vuoi trasferire. Al ritiro controlliamo insieme foto, posta e accessi con una lista di verifica. Il trasferimento ha un preventivo separato dal prezzo del dispositivo.',
            'path' => '/appuntamenti?service_type=Assistenza%20tecnica',
            'cta' => $en ? 'Plan the transfer' : 'Pianifica il passaggio',
        ],
        'GM' => [
            'id' => 'gaming',
            'label' => $en ? 'Gaming and hardware' : 'Gaming e hardware',
            'title' => $en ? 'A PC built for your screen' : 'Un PC su misura per il tuo monitor',
            'text' => $en
                ? 'Which games or apps do you use? Share your monitor model and budget. We check availability and compatibility before comparing two builds and specifying how long the quote is valid.'
                : 'Quali giochi o programmi usi? Indicaci monitor e budget. Verifichiamo scorte e compatibilità, poi confrontiamo due configurazioni e indichiamo la validità del preventivo.',
            'path' => '/contatti?topic=Preventivo%20prodotto',
            'cta' => $en ? 'Compare two PC builds' : 'Confronta due configurazioni',
        ],
        'WF' => [
            'id' => 'connettivita',
            'label' => $en ? 'Connectivity and calls' : 'Connettività e fonia',
            'title' => $en ? 'The line or the Wi-Fi?' : 'È la linea o il Wi-Fi?',
            'text' => $en
                ? 'Does the connection drop near the router or only in one room? We check indoor coverage, the internet line and phone calls before suggesting changes to your network or a new connection.'
                : 'La connessione cade vicino al router o solo in una stanza? Controlliamo copertura interna, linea e chiamate prima di proporti un intervento sulla rete o una nuova attivazione.',
            'path' => '/contatti?topic=Connettivit%C3%A0',
            'cta' => $en ? 'Request a network check' : 'Chiedi una verifica della rete',
        ],
        'BB' => [
            'id' => 'ospitalita',
            'label' => $en ? 'Hospitality' : 'Ospitalità',
            'title' => $en ? 'Guest Wi-Fi before check-in' : 'Wi-Fi ospiti prima del check-in',
            'text' => $en
                ? 'For hotels and B&Bs we can check guest and office network separation and a backup connection on site. Ask for a report, guest instructions in Italian and English, and seasonal support options.'
                : 'Per B&B e alberghi possiamo verificare sul posto la separazione fra rete ospiti e ufficio e la connessione di riserva. Chiedi un rapporto, istruzioni in italiano e inglese e assistenza stagionale.',
            'path' => '/contatti?topic=Soluzioni%20aziendali',
            'cta' => $en ? 'Discuss a site visit' : 'Richiedi un sopralluogo',
        ],
        'EN' => [
            'id' => 'energia',
            'label' => $en ? 'Energy' : 'Energia',
            'title' => $en ? 'Read your bill with us' : 'Leggiamo insieme la bolletta',
            'text' => $en
                ? 'Bring your bill to the shop. We look at the billing period, usage and fixed charges with you. Keep documents and account details off social media and chat.'
                : 'Porta la bolletta in negozio. Confrontiamo periodo di fatturazione, consumi e costi fissi prima di valutare un’offerta. Evita di inviare documenti e codici cliente via chat o social.',
            'path' => '/appuntamenti?service_type=Energia',
            'cta' => $en ? 'Request an in-store review' : 'Prenota un incontro in negozio',
        ],
        'IT' => [
            'id' => 'aziende',
            'label' => $en ? 'Offices and shops' : 'Studi e negozi',
            'title' => $en ? 'Could you restore a file today?' : 'Riusciresti a recuperare un file oggi?',
            'text' => $en
                ? 'Start with an equipment inventory and a test restore. For ongoing support we can set out the fee, included hours, coverage and exclusions in writing, with a monthly report on work and time spent.'
                : 'Partiamo dall’inventario e da una prova di ripristino. Per l’assistenza continuativa possiamo definire per iscritto canone, ore, orari ed esclusioni, con un rapporto mensile su attività e tempi.',
            'path' => '/contatti?topic=Soluzioni%20aziendali',
            'cta' => $en ? 'Plan a restore test' : 'Pianifica una prova di ripristino',
        ],
        'AI' => [
            'id' => 'ai',
            'label' => $en ? 'AI and software' : 'AI e software',
            'title' => $en ? 'What do you enter twice?' : 'Quali dati ricopi ogni giorno?',
            'text' => $en
                ? 'We use sample data to compare a simple rule, your business software and local AI. We look at time, errors and cost before recommending whether to proceed.'
                : 'Con dati fittizi confrontiamo una regola automatica, il gestionale e l’AI locale. Misuriamo tempi, errori e costi prima di valutare insieme se conviene procedere.',
            'path' => '/contatti?topic=AI%20Agent',
            'cta' => $en ? 'Request a workflow demo' : 'Chiedi una demo sul tuo processo',
        ],
        'SA' => [
            'id' => 'smartassist',
            'label' => $en ? 'Repair shops' : 'Laboratori',
            'title' => $en ? 'SmartAssist from intake to pickup' : 'SmartAssist dalla consegna al ritiro',
            'text' => $en
                ? 'Run a repair shop? See how to follow a quote, a spare part and a pickup using fictional jobs. We can then assess installation, training and support with your team.'
                : 'Gestisci un laboratorio? Con pratiche simulate ti mostriamo come seguire un preventivo, un ricambio e un ritiro. Valutiamo insieme installazione, formazione e assistenza.',
            'path' => '/contatti?topic=Soluzioni%20aziendali',
            'cta' => $en ? 'Request a SmartAssist demo' : 'Richiedi la demo SmartAssist',
        ],
    ];
    foreach ($offers as $code => $offer) {
        $path = $offer['path'];
        if (str_contains($path, '?')) {
            $path .= '&service=' . $code;
        }
        $offers[$code]['href'] = Campaigns::url(I18n::localizedUrl($path, $locale), $code . '-SN01');
    }
    return $offers;
})();

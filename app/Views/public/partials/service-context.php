<?php
use App\Services\Commercial\Campaigns;
use App\Services\Contact\PublicForm;

// Service intent is separate from the referring campaign. A customer who arrived
// via a PC advert can still choose a different service without losing attribution.
return (static function (): array {
    $source = substr(Campaigns::fromUtm($_GET), 0, 2);
    $code = is_string($_GET['service'] ?? null) ? $_GET['service'] : $source;
    return match ($code) {
        'NU' => ['Assistenza tecnica', PublicForm::text(
            'Dal vecchio al nuovo. Indica i due modelli e cosa vuoi trasferire. Porta entrambi i dispositivi al banco.',
            'Moving to a new device? List both models and what you want to transfer. Bring both devices to the shop.'
        )],
        'GM' => ['Preventivo prodotto', PublicForm::text(
            'Per il PC su misura indica giochi o programmi, monitor e budget.',
            'For a custom PC, list your games or applications, monitor and budget.'
        )],
        'WF' => ['Connettività', PublicForm::text(
            'Descrivi dove cade il Wi-Fi, se succede anche via cavo e se il telefono funziona.',
            'Tell us where Wi-Fi drops, whether a wired connection also fails and whether calls work.'
        )],
        'BB' => ['Soluzioni aziendali', PublicForm::text(
            'Per il sopralluogo indica il tipo di struttura, il numero di camere e dove il Wi-Fi crea problemi.',
            'For a site visit, tell us the type of accommodation, room count and where Wi-Fi problems occur.'
        )],
        'EN' => ['Energia', PublicForm::text(
            'Porta la bolletta in negozio. Lascia fuori dal messaggio documenti e codici cliente.',
            'Bring the bill to the shop. Leave account numbers and documents out of your message.'
        )],
        'IT' => ['Soluzioni aziendali', PublicForm::text(
            'Per la prova di ripristino indica quante postazioni usi e quali attività devono ripartire per prime.',
            'For a restore test, tell us how many workstations you have and what needs to run again first.'
        )],
        'AI' => ['AI Agent', PublicForm::text(
            'Descrivi un’attività ripetitiva da provare in demo. Usa solo dati inventati.',
            'Describe a repetitive task for the demo. Use fictional data only.'
        )],
        'SA' => ['Soluzioni aziendali', PublicForm::text(
            'Per la demo SmartAssist indica quali passaggi del tuo laboratorio vuoi vedere. Usa pratiche simulate.',
            'For the SmartAssist demo, tell us which steps in your repair process you want to see. Use fictional jobs only.'
        )],
        default => ['', ''],
    };
})();

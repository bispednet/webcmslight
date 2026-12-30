<?php
use App\Services\Commercial\Campaigns;
use App\Services\Contact\PublicForm;

// Service intent is separate from the referring campaign. A customer who arrived
// via a PC advert can still choose a different service without losing attribution.
$advice = \App\Services\Telephony\Advisor::request($_GET,\App\Support\I18n::currentLocale());
return (static function () use ($advice): array {
    if ($advice) return [$advice['topic'],$advice['hint']];
    $source = substr(Campaigns::fromUtm($_GET), 0, 2);
    $code = is_string($_GET['service'] ?? null) ? $_GET['service'] : $source;
    return match ($code) {
        'NU' => ['Assistenza tecnica', PublicForm::text(
            'Quali modelli hai e cosa vuoi trasferire?',
            'Which models do you have? What would you like to move?'
        )],
        'GM' => ['Preventivo prodotto', PublicForm::text(
            'Indica giochi o programmi, monitor e budget.',
            'List your games or apps, monitor and budget.'
        )],
        'MB' => ['Telefonia', PublicForm::text('Quale tariffa vuoi cambiare?', 'Which plan would you like to change?')],
        'WF' => ['Connettività', PublicForm::text(
            'Dove cade la connessione? Le chiamate funzionano?',
            'Where does the connection drop? Do calls work?'
        )],
        'BB' => ['Soluzioni aziendali', PublicForm::text(
            'Quante camere hai? Dove manca il segnale?',
            'How many rooms do you have? Where is the signal weak?'
        )],
        'EN' => ['Energia', PublicForm::text(
            'Porta la bolletta in negozio. Evita i codici cliente nel messaggio.',
            'Bring your bill to the shop. Leave account numbers out of the message.'
        )],
        'IT' => ['Soluzioni aziendali', PublicForm::text(
            'Quanti PC usi? Quali file sono indispensabili?',
            'How many computers do you use? Which files are essential?'
        )],
        'AI' => ['AI Agent', PublicForm::text(
            'Descrivi una sola attività con dati fittizi.',
            'Describe one task using fictional data.'
        )],
        'SA' => ['Soluzioni aziendali', PublicForm::text(
            'Cosa vorresti gestire con Birdesk nel tuo laboratorio?',
            'What would you like to manage with Birdesk in your workshop?'
        )],
        default => ['', ''],
    };
})();

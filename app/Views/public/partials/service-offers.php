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
            'label' => $en ? 'Windows PC' : 'PC Windows',
            'title' => $en ? 'Remote support' : 'Aiuto a distanza',
            'text' => $en
                ? 'Call us about your PC. We’ll confirm whether we can help remotely and what it costs.'
                : 'Chiamaci per capire se possiamo intervenire a distanza e a quale costo.',
            'path' => '/teleassistenza',
            'cta' => $en ? 'Get PC help' : 'Chiedi assistenza',
        ],
        'NU' => [
            'id' => 'dal-vecchio-al-nuovo',
            'label' => $en ? 'Data transfer' : 'Trasferimento dati',
            'title' => $en ? 'Switching devices?' : 'Dal vecchio al nuovo',
            'text' => $en
                ? 'Bring both devices. We’ll check photos, email and logins with you.'
                : 'Porta entrambi i dispositivi. Verifichiamo insieme foto, posta e accessi.',
            'path' => '/appuntamenti?service_type=Assistenza%20tecnica',
            'cta' => $en ? 'Plan a transfer' : 'Prenota il passaggio',
        ],
        'GM' => [
            'id' => 'gaming',
            'label' => $en ? 'Gaming' : 'Gaming',
            'title' => $en ? 'Custom PCs' : 'PC su misura',
            'text' => $en
                ? 'Tell us your games, monitor and budget. We’ll compare two builds.'
                : 'Indicaci giochi, monitor e budget. Confrontiamo due configurazioni.',
            'path' => '/contatti?topic=Preventivo%20prodotto',
            'cta' => $en ? 'Get a quote' : 'Chiedi un preventivo',
        ],
        'WF' => [
            'id' => 'connettivita',
            'label' => $en ? 'Connectivity' : 'Connettività',
            'title' => $en ? 'Line or Wi-Fi?' : 'Linea o Wi-Fi?',
            'text' => $en
                ? 'We check the line, calls and Wi-Fi coverage in each room.'
                : 'Controlliamo linea, chiamate e copertura Wi-Fi nelle stanze.',
            'path' => '/contatti?topic=Connettivit%C3%A0',
            'cta' => $en ? 'Request a check' : 'Chiedi una verifica',
        ],
        'BB' => [
            'id' => 'ospitalita',
            'label' => $en ? 'Hotels and B&Bs' : 'Hotel e B&B',
            'title' => $en ? 'Guest Wi-Fi' : 'Wi-Fi per gli ospiti',
            'text' => $en
                ? 'We check guest coverage, your private network and backup line on site.'
                : 'Verifichiamo sul posto copertura, rete privata e linea di riserva.',
            'path' => '/contatti?topic=Soluzioni%20aziendali',
            'cta' => $en ? 'Request a site visit' : 'Chiedi un sopralluogo',
        ],
        'EN' => [
            'id' => 'energia',
            'label' => $en ? 'Energy' : 'Energia',
            'title' => $en ? 'Electricity and gas' : 'Luce e gas',
            'text' => $en
                ? 'Bring a bill to the shop to compare usage and fixed charges.'
                : 'Porta la bolletta in negozio per confrontare consumi e costi fissi.',
            'path' => '/appuntamenti?service_type=Energia',
            'cta' => $en ? 'Book a visit' : 'Prenota in negozio',
        ],
        'IT' => [
            'id' => 'aziende',
            'label' => $en ? 'Business support' : 'Aziende',
            'title' => $en ? 'Test your backups' : 'Verifica dei backup',
            'text' => $en
                ? 'We test file recovery and plan ongoing support for your office or shop.'
                : 'Proviamo a recuperare un file e pianifichiamo l’assistenza al tuo ufficio o negozio.',
            'path' => '/contatti?topic=Soluzioni%20aziendali',
            'cta' => $en ? 'Plan a test' : 'Prenota una prova',
        ],
        'AI' => [
            'id' => 'ai',
            'label' => $en ? 'Software and AI' : 'Software e AI',
            'title' => $en ? 'Repetitive tasks' : 'Attività ripetitive',
            'text' => $en
                ? 'Try a task with sample data and see how much time you could save.'
                : 'Usiamo dati di esempio per misurare il tempo che puoi risparmiare.',
            'path' => '/contatti?topic=AI%20Agent',
            'cta' => $en ? 'Request a demo' : 'Chiedi una demo',
        ],
        'SA' => [
            'id' => 'smartassist',
            'label' => $en ? 'Workshop' : 'Laboratorio',
            'title' => $en ? 'Repair updates' : 'La tua riparazione',
            'text' => $en
                ? 'Have your receipt handy when you call about collection or a quote.'
                : 'Per notizie sul preventivo o sul ritiro, chiamaci con la ricevuta a portata di mano.',
            'path' => 'tel:+39056531136',
            'cta' => $en ? 'Call +39 0565 31136' : 'Chiama 0565 31136',
        ],
    ];
    foreach ($offers as $code => $offer) {
        $path = $offer['path'];
        if (str_contains($path, '?')) {
            $path .= '&service=' . $code;
        }
        $offers[$code]['href'] = str_starts_with($path, 'tel:')
            ? $path
            : Campaigns::url(I18n::localizedUrl($path, $locale), $code . '-SN01');
    }
    return $offers;
})();

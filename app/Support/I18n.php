<?php
declare(strict_types=1);

namespace App\Support;

final class I18n
{
    /** Canonical public routes. Do not invent translations for brand pages. */
    private const ROUTES = [
        '/' => '/en/',
        '/azienda' => '/en/company',
        '/dove' => '/en/find-us',
        '/servizi' => '/en/services',
        '/telefonia' => '/en/mobile-services',
        '/energia' => '/en/energy',
        '/ai' => '/en/ai',
        '/ai-locale' => '/en/local-ai',
        '/sostenibilita' => '/en/sustainability',
        '/contatti' => '/en/contact',
        '/appuntamenti' => '/en/appointments',
        '/teleassistenza' => '/en/remote-support',
        '/aiuto' => '/en/help',
        '/riparazioni' => '/en/repairs',
        '/invita' => '/en/invite',
        '/area-clienti' => '/en/customer-area',
        '/products' => '/en/products',
        '/register' => '/en/register',
        '/login' => '/en/login',
        '/legal' => '/en/legal',
        '/ritiro' => '/en/ritiro',
        '/recesso' => '/en/withdrawal',
        '/blog' => '/en/blog',
        '/faq' => '/en/faq',
        '/newsletter' => '/en/newsletter',
        '/newsletter/confirm' => '/en/newsletter/confirm',
        '/newsletter/unsubscribe' => '/en/newsletter/unsubscribe',
    ];

    private const ALIASES = [
        '/it' => '/', '/chi-siamo' => '/azienda', '/dove-siamo' => '/dove',
        '/negozio' => '/products', '/prodotti' => '/products',
        '/contact' => '/contatti', '/appointments' => '/appuntamenti',
    ];

    public static function currentLocale(): string
    {
        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        return $path === '/en' || str_starts_with($path, '/en/') ? 'en' : 'it';
    }

    /** @return array{it:string,en:string}|null */
    public static function routePair(string $url): ?array
    {
        if (!str_starts_with($url, '/') || str_starts_with($url, '//')) {
            return null;
        }
        $path = rtrim(substr($url, 0, strcspn($url, '?#')), '/') ?: '/';
        if (str_starts_with($path, '/it/')) {
            $path = substr($path, 3);
        }
        $path = self::ALIASES[$path] ?? $path;
        if (preg_match('~^/(?:telefonia|en/mobile-services)/([a-z0-9-]+)$~D',$path,$match)
            && isset(\App\Services\Telephony\Operators::all()[$match[1]])) {
            return ['it'=>'/telefonia/'.$match[1], 'en'=>'/en/mobile-services/'.$match[1]];
        }
        if ($path === '/en') {
            $path = '/en/';
        }
        if (preg_match('~^/(?:en/)?(products|prodotti|blog)/([^/]+)(/quote)?$~D', $path, $parts)) {
            if ($parts[1] === 'blog' && isset($parts[3])) {
                return null;
            }
            $it = ($parts[1] === 'blog' ? '/blog/' : '/products/') . $parts[2] . ($parts[3] ?? '');
            return ['it' => $it, 'en' => '/en' . $it];
        }
        $it = isset(self::ROUTES[$path]) ? $path : array_search($path, self::ROUTES, true);
        return $it === false ? null : ['it' => $it, 'en' => self::ROUTES[$it]];
    }

    public static function localizedUrl(string $url, string $locale): string
    {
        $pair = self::routePair($url);
        return isset($pair[$locale]) ? $pair[$locale] . substr($url, strcspn($url, '?#')) : $url;
    }

    public static function translateHtml(string $html): string
    {
        if (self::currentLocale() !== 'en') {
            return $html;
        }

        // Translate legacy labels without changing scripts, form values, signed
        // links, product identifiers or text typed into a textarea.
        $dictionary = self::dictionary();
        $dictionary['Altro'] = 'More';
        $dictionary += [
            'Bisped WhatsApp guidato' => 'Bisped guided WhatsApp',
            'WhatsApp guidato' => 'Guided WhatsApp',
            'Apri WhatsApp' => 'Open WhatsApp',
            'Scrivici su WhatsApp' => 'Contact us on WhatsApp',
            'Scrivi il problema...' => 'Describe the issue...',
            'Chiudi' => 'Close',
            'Invia' => 'Send',
        ];
        return preg_replace_callback(
            '~<(script|style|textarea)\b[^>]*>.*?</\1\s*>|<[^>]+>|[^<]+~is',
            static function (array $match) use ($dictionary): string {
                $part = $match[0];
                if (isset($match[1])) {
                    return $part;
                }
                if ($part[0] !== '<') {
                    $text = trim($part);
                    if ($text === '') return $part;
                    if (isset($dictionary[$text])) {
                        return str_replace($text, $dictionary[$text], $part);
                    }
                    // English copy and product model numbers can contain words
                    // from the old UI dictionary (e.g. Smartphone, Data, Ora).
                    $part = strtr($part, self::phrases());
                    if (str_contains($part, ' · ') || str_contains($part, ' | ')) {
                        $parts = preg_split('/( [·|] )/u', $part, -1, PREG_SPLIT_DELIM_CAPTURE);
                        if ($parts !== false) {
                            foreach ($parts as $index => $segment) {
                                $key = trim($segment);
                                if (isset($dictionary[$key])) {
                                    $parts[$index] = str_replace($key, $dictionary[$key], $segment);
                                }
                            }
                            return implode('', $parts);
                        }
                    }
                    return $part;
                }
                return preg_replace_callback(
                    '/\s(href|action|placeholder|aria-label|alt|title|content)="([^"]*)"/',
                    static function (array $attr) use ($dictionary): string {
                        [$all, $name, $value] = $attr;
                        if ($name === 'href' || $name === 'action') {
                            if (str_contains($value, 'lang=it')) {
                                return $all;
                            }
                            $value = self::localizedUrl($value, 'en');
                        } else {
                            $value = $dictionary[$value] ?? $value;
                        }
                        return ' ' . $name . '="' . $value . '"';
                    },
                    $part
                ) ?? $part;
            },
            $html
        ) ?? $html;
    }

    /** Translate multi-word fragments in legacy paragraphs only. */
    private static function phrases(): array
    {
        static $phrases;
        return $phrases ??= array_filter(self::dictionary(), static fn(string $key): bool =>
            str_contains($key, ' ') && !str_contains($key, '<'), ARRAY_FILTER_USE_KEY);
    }

    /**
     * Static-page dictionary. It intentionally targets visible CMS copy rather
     * than admin/forms internals, so untranslated dynamic content remains safe.
     *
     * @return array<string,string>
     */
    private static function dictionary(): array
    {
        return [
            '<html lang="it">' => '<html lang="en">',
            'Assistenza e ritiro' => 'Repairs and collection',
            'Home | Bisped Piombino | Computer, smartphone, gaming e assistenza tecnica' => 'Home | Bisped Piombino | Computers, smartphones, gaming and technical support',
            'Bisped Piombino | Computer, smartphone, gaming e assistenza tecnica' => 'Bisped Piombino | Computers, smartphones, gaming and technical support',
            'Sostenibilita' => 'Sustainability',
            'Computer, smartphone, gaming e assistenza tecnica a Piombino (LI).' => 'Computers, smartphones, gaming and technical support in Piombino (LI).',
            'Area riservata' => 'Reserved area',
            'Accedi al tuo account' => 'Sign in to your account',
            'Clienti, commessi e amministratori: un unico accesso per seguire richieste, gestire catalogo e storico ordini.' => 'Customers, shop staff and administrators: one access point for requests, catalog management and order history.',
            'Accedi con Google' => 'Sign in with Google',
            'Accedi' => 'Sign in',
            'Registrati' => 'Register',
            'Registrazione' => 'Registration',
            'Crea account' => 'Create account',
            'Nuovo account' => 'New account',
            'Crea il tuo account.' => 'Create your account.',
            'Registrati per seguire richieste, appuntamenti e comunicazioni con bisp&amp;d.' => 'Register to follow requests, appointments and communications with bisp&amp;d.',
            'Registrati con Google' => 'Register with Google',
            'Hai gia un account?' => 'Already have an account?',
            'Non hai un account?' => 'No account yet?',
            'Nome' => 'Name',
            'Email' => 'Email',
            'Password' => 'Password',
            'oppure' => 'or',
            'Area personale' => 'Personal area',
            'Nuova richiesta' => 'New request',
            'Catalogo prodotti' => 'Product catalog',
            'Dove siamo' => 'Find us',
            'Esci dall\'account' => 'Sign out',
            'Contatti' => 'Contact',
            'Contattaci' => 'Contact us',
            'Catalogo' => 'Catalog',
            'Azienda' => 'Company',
            'Assistenza' => 'Support',
            'Area clienti' => 'Customer area',
            'Cambia tema' => 'Switch theme',
            'Navigazione principale' => 'Main navigation',
            'Teleassistenza remota' => 'Remote support',
            'Supporto remoto' => 'Remote support',
            'Teleassistenza' => 'Remote support',
            'Raccontaci cosa ti serve.' => 'Tell us what you need.',
            'Invia una richiesta' => 'Send a request',
            'Nome e cognome' => 'Full name',
            'Telefono' => 'Phone',
            'Tipo richiesta' => 'Request type',
            'Messaggio' => 'Message',
            'Invia richiesta' => 'Send request',
            'Cosa succede dopo' => 'What happens next',
            'Prenota appuntamento' => 'Book an appointment',
            'Prenota una visita o una call.' => 'Book an in-store visit or a call.',
            'Agenda bisp&amp;d' => 'bisp&amp;d calendar',
            'Richiedi appuntamento' => 'Request appointment',
            'Telefono / WhatsApp' => 'Phone / WhatsApp',
            'Motivo' => 'Reason',
            'Modalita' => 'Mode',
            'In negozio' => 'In store',
            'Data' => 'Date',
            'Ora' => 'Time',
            'Note utili' => 'Useful notes',
            'Invia richiesta appuntamento' => 'Send appointment request',
            'Scegli una fascia indicativa: il team controlla l’agenda Google condivisa e conferma l’appuntamento in negozio, su Google Meet o via WhatsApp Business.' => 'Choose an indicative slot: the team checks the shared Google Calendar and confirms the appointment in store, on Google Meet or via WhatsApp Business.',
            'Come funziona' => 'How it works',
            'L’agente del sito raccoglie la richiesta, la mette in coda per il negozio e, appena il calendario e configurato con accesso offline, puo creare direttamente l’evento nel Google Calendar usato dagli umani.' => 'The website agent collects the request, queues it for the store team and, once offline calendar access is configured, can create the event directly in the Google Calendar used by the human staff.',
            'Shop' => 'Shop',
            'Servizi' => 'Services',
            'Chi siamo' => 'About',
            'Blog' => 'Blog',
            '>Altro<' => '>More<',
            'Teleassistenza' => 'Remote support',
            'Sostenibilità' => 'Sustainability',
            'Prodotti' => 'Products',
            'Tutto il catalogo' => 'Full catalog',
            'Assistenza PC' => 'PC support',
            'Connettività' => 'Connectivity',
            'Fonia' => 'Voice services',
            'Energia' => 'Energy',
            'Azienda' => 'Company',
            'News & Blog' => 'News & Blog',
            'News & Approfondimenti' => 'News & Insights',
            'Guide pratiche per comprare meglio, far durare i dispositivi e orientarsi tra informatica, smartphone, gaming, connettività ed energia.' => 'Practical guides to buy better, make devices last longer and navigate computing, smartphones, gaming, connectivity and energy.',
            'Nessun articolo pubblicato' => 'No articles published',
            'Torna presto per nuovi contenuti.' => 'Check back soon for new content.',
            'Leggi →' => 'Read →',
            'Torna al blog' => 'Back to the blog',
            'Tutti gli articoli' => 'All articles',
            'Prodotti correlati' => 'Related products',
            'Appuntamenti' => 'Appointments',
            'Area legale' => 'Legal area',
            'Trasparenza' => 'Transparency',
            'Privacy, cookie e condizioni di utilizzo: informazioni chiare per usare il sito e contattare bisp&amp;d con consapevolezza.' => 'Privacy, cookies and terms of use: clear information to use the website and contact bisp&amp;d with confidence.',
            'Informazioni societarie' => 'Company information',
            'Privacy e contatti' => 'Privacy and contact',
            'Cookie e navigazione' => 'Cookies and browsing',
            'Prodotti, prezzi e disponibilita' => 'Products, prices and availability',
            'Appuntamenti e calendario' => 'Appointments and calendar',
            'Per richieste relative a privacy, dati personali, ordini, appuntamenti o assistenza puoi scrivere a' => 'For privacy, personal data, orders, appointments or support requests you can write to',
            'I dati inviati tramite form vengono usati esclusivamente per gestire la richiesta e ricontattarti.' => 'Data submitted through forms is used only to manage the request and contact you back.',
            'Il sito usa solo strumenti tecnici necessari al funzionamento, alla sicurezza e alla gestione delle sessioni.' => 'The website only uses technical tools required for operation, security and session management.',
            'Eventuali strumenti statistici o marketing dovranno essere attivati solo dopo configurazione di consenso e cookie policy definitiva.' => 'Analytics or marketing tools must only be activated after consent management and the final cookie policy are configured.',
            'Prezzi, disponibilita, campagne e promozioni possono variare.' => 'Prices, availability, campaigns and promotions may vary.',
            'Le schede online aiutano a orientarsi, ma la conferma finale avviene sempre tramite negozio, preventivo o contatto diretto con bisp&amp;d.' => 'Online product pages help orientation, but final confirmation always happens through the store, a quote or direct contact with bisp&amp;d.',
            'Le richieste di appuntamento inviate dal sito vengono validate dal team bisp&amp;d e possono essere integrate nel Google Calendar aziendale per visite in negozio, call Google Meet o contatti WhatsApp Business.' => 'Appointment requests submitted from the website are validated by the bisp&amp;d team and can be integrated into the company Google Calendar for in-store visits, Google Meet calls or WhatsApp Business contacts.',
            'Codice SDI' => 'SDI code',
            'Capitale sociale' => 'Share capital',
            'interamente versato' => 'fully paid up',
            'Per l’invio delle fatture elettroniche preferiamo il canale SDI.' => 'For electronic invoices we prefer the SDI channel.',
            'Il punto di riferimento tech a Piombino: negozio, laboratorio e consulenza digitale per privati, professionisti e aziende.' => 'The tech reference point in Piombino: store, workshop and digital consulting for private customers, professionals and companies.',
            'Tutti i diritti riservati.' => 'All rights reserved.',
            'Usiamo cookie tecnici necessari al funzionamento. Nessun tracciamento marketing senza il tuo consenso.' => 'We use technical cookies required for the website to work. No marketing tracking without your consent.',
            'Cookie policy' => 'Cookie policy',
            'Accetta' => 'Accept',
            'Solo necessari' => 'Necessary only',
            'Contattaci su WhatsApp' => 'Contact us on WhatsApp',
            'Raggiungi il negozio con Google Maps' => 'Get directions with Google Maps',
            'Le nostre recensioni Google' => 'Our Google reviews',
            'su Google Reviews' => 'on Google Reviews',
            'Informatica' => 'Computing',
            'Smartphone' => 'Smartphones',
            'Gaming' => 'Gaming',
            'Assistenza tecnica' => 'Technical support',
            'Consulenza acquisto' => 'Buying advice',
            'Telefonia' => 'Mobile services',
            'Soluzioni aziendali' => 'Business solutions',
            'Soluzioni business' => 'Business solutions',
            'Preventivo prodotto' => 'Product quote',
            '<option value="Altro">Altro</option>' => '<option value="Altro">Other</option>',
            'Condizioni di vendita' => 'Terms of sale',
            'Tecnologia scelta bene. Installata meglio.' => 'Technology chosen well. Installed even better.',
            'Entra con un dubbio, esci con una soluzione: prodotti selezionati, assistenza tecnica, telefonia, connettivita, energia e supporto per casa, professionisti e aziende.' => 'Come in with a question, leave with a solution: selected products, technical support, mobile services, connectivity, energy and practical help for homes, professionals and businesses.',
            'Vedi il catalogo' => 'Browse the catalog',
            'Apri un ticket' => 'Open a ticket',
            'Garanzia ufficiale' => 'Official warranty',
            'Spedizione disponibile' => 'Shipping available',
            'Assistenza tecnica locale' => 'Local technical support',
            'Consulenza gratuita' => 'Free advice',
            'Partner ufficiali' => 'Official partners',
            'Reparti' => 'Departments',
            'Trova subito il banco giusto.' => 'Find the right department immediately.',
            'Ogni reparto porta a una scelta utile: un prodotto da valutare, un servizio da richiedere, una persona con cui parlare.' => 'Each department leads to a useful choice: a product to evaluate, a service to request, a person to speak with.',
            'Apri reparto' => 'Explore department',
            'In evidenza' => 'Featured',
            'Prodotti da negozio,' => 'Store products,',
            'con consulenza da laboratorio.' => 'with workshop-level advice.',
            'IVA incl.' => 'VAT incl.',
            'Disponibile' => 'Available',
            'Dettagli' => 'Details',
            'Dal territorio al digitale' => 'From local roots to digital solutions',
            'bisp&amp;d unisce negozio, laboratorio e consulenza IT.' => 'bisp&amp;d brings together a store, a workshop and IT consulting.',
            'Siamo un punto di riferimento per informatica, telefonia, assistenza tecnica e soluzioni digitali. Qui trovi prodotti selezionati, consulenza comprensibile e un laboratorio capace di seguire il dopo-vendita.' => 'We are a reference point for computing, mobile services, technical support and digital solutions. Here you will find selected products, clear advice and a workshop that supports you after your purchase.',
            'Scopri i servizi' => 'Explore services',
            'Parla con noi' => 'Talk to us',
            'Come lavoriamo' => 'How we work',
            'Competenza concreta' => 'Practical expertise',
            'Vendita assistita' => 'Assisted sales',
            'Relazione locale' => 'Local relationship',
            'Vieni a trovarci a Piombino' => 'Visit us in Piombino',
            'In negozio o in laboratorio: siamo qui per ascoltare e proporre la soluzione giusta.' => 'In store or in the workshop: we are here to listen and recommend the right solution.',
            'Chiama' => 'Call',
            'Vendiamo tecnologia, ma soprattutto la facciamo funzionare.' => 'We sell technology, but above all we make it work.',
            'Il valore non è solo nel prodotto sullo scaffale. È nella persona che ti ascolta, nella diagnosi corretta, nella configurazione fatta bene e nel supporto quando qualcosa non va.' => 'Value is not only in the product on the shelf. It is in the person who listens, the right diagnosis, a proper setup and support when something goes wrong.',
            'Cosa facciamo' => 'What we do',
            'Assistenza residenziale' => 'Home support',
            'Riceviamo la richiesta, la leggiamo e ti ricontattiamo per capire priorità, tempi e soluzione più adatta.' => 'We read your request and contact you to understand priorities, timing and the most suitable solution.',
            'Meglio una domanda in più che un acquisto sbagliato' => 'One extra question is better than a wrong purchase',
            'Se hai dubbi su compatibilità, disponibilità o prezzo aggiornato, chiedi prima: ti aiutiamo a scegliere con calma.' => 'If you have doubts about compatibility, availability or current pricing, ask first: we will help you choose calmly.',
            'Connettivita' => 'Connectivity',
            'Punto vendita' => 'Store',
            'Vieni a trovarci in negozio a Piombino: vendiamo, ripariamo e consigliamo di persona. Nessun bot, nessun form obbligatorio.' => 'Visit our store in Piombino: we sell, repair and advise in person. No bots, no mandatory forms.',
            'Vedi su Google Maps' => 'View on Google Maps',
            'Orari di apertura' => 'Opening hours',
            'Domenica' => 'Sunday',
            'Chiuso' => 'Closed',
            'Leggi cosa dicono i nostri clienti' => 'Read what our customers say',
            'Il nostro approccio' => 'Our approach',
            'Riparare, riusare,' => 'Repair, reuse,',
            'scegliere meglio.' => 'choose better.',
            'Il tuo dispositivo ha ancora vita utile?' => 'Does your device still have useful life?',
            'Richiedi valutazione' => 'Request an evaluation',
            'Supporto' => 'Support',
            'Domande frequenti' => 'Frequently asked questions',
            'Risposte rapide su acquisti, assistenza, disponibilità prodotti e richieste online.' => 'Quick answers about purchases, support, product availability and online requests.',
            'Non trovi risposta?' => 'Cannot find an answer?',
            'Scrivici direttamente: ti risponderemo nel più breve tempo possibile.' => 'Write to us directly: we will reply as soon as possible.',
            'immediata.' => 'right away.',
            'Aiuto PC · Birdesk Lite' => 'PC help · Birdesk Lite',
            'WhatsApp immediato' => 'WhatsApp now',
            'Cosa risolviamo da remoto' => 'What we solve remotely',
            'Tariffe orientative' => 'Indicative pricing',
            'Richiedi teleassistenza' => 'Request remote support',
            'Sistema operativo' => 'Operating system',
            'Descrivi il problema' => 'Describe the issue',
            'Invia richiesta teleassistenza' => 'Send remote support request',
            'Computer, telefonia, connettività, energia e assistenza tecnica a Piombino (LI).' => 'Computers, mobile services, connectivity, energy and technical support in Piombino (LI).',
            'Telefonia pronta all’uso' => 'Mobile services ready to use',
            'PC, notebook, monitor e componenti' => 'PCs, notebooks, monitors and components',
            'Soluzioni selezionate per lavoro, studio e postazioni professionali.' => 'Selected solutions for work, study and professional workstations.',
            'Dispositivi, SIM, trasferimento dati, accessori e configurazioni senza stress.' => 'Devices, SIM cards, data transfer, accessories and stress-free setup.',
            'Setup, rig e periferiche' => 'Setups, rigs and peripherals',
            'Dal PC assemblato al dettaglio che cambia la partita: prestazioni, estetica, affidabilità.' => 'From a custom-built PC to the detail that changes the game: performance, design and reliability.',
            'Laboratorio e supporto remoto' => 'Workshop and remote support',
            'Diagnosi, riparazione, recupero dati, upgrade e manutenzione programmata.' => 'Diagnostics, repairs, data recovery, upgrades and scheduled maintenance.',
            'Fibra, FWA, reti e Wi-Fi' => 'Fiber, FWA, networks and Wi-Fi',
            'Verifica copertura, attivazioni, router, rete domestica e piccoli uffici.' => 'Coverage checks, activations, routers, home networks and small offices.',
            'Luce, gas e risparmio' => 'Electricity, gas and savings',
            'Consulenza commerciale chiara per scegliere offerte adatte a casa e impresa.' => 'Clear commercial advice to choose offers suited to homes and businesses.',
            'Supporto su PC, notebook, reti, periferiche, telefonia e configurazioni per privati, professionisti e aziende.' => 'Support for PCs, notebooks, networks, peripherals, mobile services and configurations for individuals, professionals and businesses.',
            'Il catalogo non deve essere un elenco freddo: ogni prodotto va scelto in base a utilizzo, budget e disponibilità reale.' => 'A catalog should not be a cold list: every product must be chosen according to use, budget and actual availability.',
            'La tecnologia funziona meglio quando c’è continuità: diagnosi, preventivo, consegna, assistenza e post vendita.' => 'Technology works better with continuity: diagnostics, quotations, delivery, support and after-sales care.',
            'Assistenza tecnica, disponibilità prodotto, telefonia, connettività, energia o supporto aziendale: scrivici cosa ti serve e ti richiamiamo con un riscontro concreto.' => 'Technical support, product availability, mobile services, connectivity, energy or business support: tell us what you need and we will call you back with a practical answer.',
            'Quando la tecnologia si ferma, non devi arrangiarti.' => 'When technology stops, you should not have to figure it out alone.',
            'PC lento, notebook che scalda, stampante ostinata, Wi-Fi instabile, backup da recuperare: partiamo dal problema e ti diciamo con chiarezza se conviene riparare, aggiornare o sostituire.' => 'Slow PCs, overheating notebooks, stubborn printers, unstable Wi-Fi and backups to recover: we start from the problem and clearly explain whether repairing, upgrading or replacing is the best choice.',
            'La connessione giusta per casa, negozio e ufficio.' => 'The right connection for your home, store or office.',
            'Fibra, FWA, SIM dati, router e copertura reale: confrontiamo le opzioni disponibili e ti aiutiamo a scegliere una soluzione stabile, proporzionata e installabile senza sorprese.' => 'Fiber, FWA, data SIMs, routers and real coverage: we compare available options and help you choose a stable, proportionate solution without surprises.',
            'Bollette più leggibili, scelte più consapevoli.' => 'Clearer bills, more informed choices.',
            'Tecnologia ordinata per chi lavora.' => 'Well-organized technology for your business.',
            'Vieni a trovarci in negozio a Piombino: vendiamo, ripariamo e consigliamo di persona. Nessun bot, nessun form obbligatorio.' => 'Visit our store in Piombino: we sell, repair and advise in person. No bots, no mandatory forms.',
            'Teleassistenza disponibile anche fuori orario su appuntamento.' => 'Remote support is also available outside opening hours by appointment.',
            'Anche tu sei stato da noi?' => 'Have you visited us too?',
            'Lascia la tua recensione' => 'Leave your review',
            'Vieni di persona, senza appuntamento' => 'Visit us in person, without an appointment',
            'Nel mondo IT la sostenibilità non è uno slogan: significa allungare la vita dei dispositivi, consigliare acquisti proporzionati, recuperare quando conviene e smaltire correttamente quando non conviene più. bisp&amp;d porta questa filosofia nel modo in cui consiglia, ripara e accompagna ogni scelta tecnologica.' => 'In IT, sustainability is not a slogan: it means extending device life, recommending proportionate purchases, recovering equipment when worthwhile and disposing of it correctly when it is not. bisp&amp;d brings this approach to every recommendation, repair and technology choice.',
            'Diagnosi prima della sostituzione' => 'Diagnostics before replacement',
            'Prima di proporre un acquisto nuovo, valutiamo sempre se il dispositivo esistente può essere riparato o aggiornato per altri anni di vita utile.' => 'Before suggesting a new purchase, we always assess whether the existing device can be repaired or upgraded for more years of useful life.',
            'Consulenza sul consumo energetico' => 'Energy consumption advice',
            'Aiutiamo privati e aziende a scegliere dispositivi ed offerte energetiche che riducono i costi fissi senza rinunciare alle prestazioni.' => 'We help individuals and businesses choose devices and energy offers that reduce fixed costs without sacrificing performance.',
            'Smaltimento RAEE responsabile' => 'Responsible WEEE disposal',
            'I dispositivi che non possono essere riparati vengono avviati verso filiere certificate di smaltimento RAEE, senza finire in discarica.' => 'Devices that cannot be repaired are sent to certified WEEE disposal channels instead of ending up in landfill.',
            'Portalo in laboratorio: lo valutiamo gratuitamente e ti diciamo con chiarezza cosa conviene fare.' => 'Bring it to our workshop: we will assess it free of charge and clearly explain the best option.',
            'Posso chiedere disponibilita prima di passare in negozio?' => 'Can I check availability before visiting the store?',
            'Si. Dalla scheda prodotto o dal form contatti puoi chiederci conferma di disponibilita, prezzo aggiornato e alternative consigliate.' => 'Yes. From the product page or contact form you can ask us to confirm availability, current pricing and recommended alternatives.',
            'Bisped fa assistenza a domicilio?' => 'Does Bisped provide on-site support?',
            'Posso ricevere aiuto per trasferire dati su uno smartphone nuovo?' => 'Can I get help transferring data to a new smartphone?',
            'Sono previsti accessi diversi per admin, commessi e clienti?' => 'Are there different access levels for admins, store staff and customers?',
            'Problemi con il PC, lo smartphone o la rete? I nostri tecnici si collegano da remoto e risolvono in tempo reale — senza che tu debba uscire di casa.' => 'Problems with your PC, smartphone or network? Our technicians connect remotely and solve them in real time, without you having to leave home.',
            'Scrivi via WhatsApp, chiama o compila il form qui sotto. Descrivi il problema in 2 righe.' => 'Write on WhatsApp, call us or fill in the form below. Describe the issue in two lines.',
            'Ci colleghiamo' => 'We connect',
            'Premi Aiuto PC e apri Birdesk Lite sul computer Windows da assistere.' => 'Click PC help and open Birdesk Lite on the Windows computer that needs help.',
            'Problema risolto' => 'Problem solved',
            'Il tecnico lavora sul tuo schermo in tempo reale. Vedi tutto quello che fa. Al termine ti spieghiamo cosa è successo.' => 'The technician works on your screen in real time. You can see every action. At the end, we explain what happened.',
            'Rimozione completa, scansione profonda, ripristino sistema.' => 'Complete removal, deep scan and system recovery.',
            'Ottimizzazione avvio, pulizia disco, aggiornamenti.' => 'Startup optimization, disk cleanup and updates.',
            'Problemi stampante' => 'Printer issues',
            'Driver, condivisione rete, stampa da remoto.' => 'Drivers, network sharing and remote printing.',
            'Configurazione email' => 'Email setup',
            'Wi-Fi e rete' => 'Wi-Fi and networking',
            'Backup e recupero' => 'Backup and recovery',
            'Aggiornamenti software' => 'Software updates',
            'Configurazione app, trasferimento dati, reset.' => 'App setup, data transfer and resets.',
            'Gratis' => 'Free',
            'Diagnosi' => 'Diagnostics',
            'Colloquio iniziale e analisi del problema. Nessun impegno.' => 'Initial conversation and issue analysis. No commitment.',
            'Pagamento al termine dell’intervento via Satispay, bonifico o contanti. Fattura disponibile.' => 'Payment after the service via Satispay, bank transfer or cash. Invoice available.',
            'ANNI' => 'YEARS',
            'RIPARAZIONI' => 'REPAIRS',
            'PROMOZIONE' => 'PROMOTION',
            'Scegli le nostre' => 'Choose our',
            'Build specifiche' => 'purpose-built setups',
            'per il Gaming' => 'for Gaming',
            'Scopri →' => 'Discover →',
            'Scopri' => 'Discover',
            'Vedi smartphone' => 'View smartphones',
            'Ricarica ultra-rapida' => 'Ultra-fast charging',
            'Telefonia pronta all\'uso' => 'Mobile services ready to use',
            'bisp&amp;d unisce negozio,' => 'bisp&amp;d brings together a store,',
            'laboratorio e consulenza IT.' => 'a workshop and IT consulting.',
            'Siamo un punto di riferimento per informatica, telefonia, assistenza tecnica e soluzioni digitali.' => 'We are a reference point for computing, mobile services, technical support and digital solutions.',
            'Qui trovi prodotti selezionati, consulenza comprensibile e un laboratorio capace di seguire il dopo-vendita.' => 'Here you will find selected products, clear advice and a workshop that supports you after your purchase.',
            'La tecnologia funziona meglio quando c\'è continuità: diagnosi, preventivo, consegna, assistenza e post vendita.' => 'Technology works better with continuity: diagnostics, quotations, delivery, support and after-sales care.',
            'Vendiamo tecnologia, ma soprattutto' => 'We sell technology, but above all',
            'la facciamo funzionare.' => 'we make it work.',
            'Il valore non è solo nel prodotto sullo scaffale.' => 'Value is not only in the product on the shelf.',
            'È nella persona che ti ascolta, nella diagnosi corretta, nella configurazione fatta bene e nel supporto quando qualcosa non va.' => 'It is in the person who listens, the right diagnosis, a proper setup and support when something goes wrong.',
            'È nella persona che ti ascolta, nella diagnosi corretta,' => 'It is in the person who listens, the right diagnosis,',
            'nella configurazione fatta bene e nel supporto quando qualcosa non va.' => 'a proper setup and support when something goes wrong.',
            'Phone, centralino e continuità di lavoro.' => 'Phones, switchboards and business continuity.',
            'centralino e continuità di lavoro.' => 'switchboards and business continuity.',
            'Gestione linee, trasferimenti, configurazioni smartphone e soluzioni voce per chi lavora con il telefono ogni giorno e non può perdere chiamate importanti.' => 'Line management, transfers, smartphone setup and voice solutions for people who work on the phone every day and cannot miss important calls.',
            'Ti aiutiamo a orientarti tra offerte e consumi, con un approccio pratico: meno promesse generiche, più attenzione a cosa serve davvero alla tua casa o alla tua attività.' => 'We help you navigate offers and consumption with a practical approach: fewer generic promises and more attention to what your home or business actually needs.',
            'Prestazioni, componenti e postazioni fatte con criterio.' => 'Performance, components and workstations designed with care.',
            'Build gaming, upgrade, monitor, cuffie, tastiere e periferiche: scegliamo componenti coerenti tra loro, pensando a budget, giochi, raffreddamento e possibilità di crescita.' => 'Gaming builds, upgrades, monitors, headsets, keyboards and peripherals: we choose coherent components with budget, games, cooling and future growth in mind.',
            'Fornitura, configurazione, reti, sicurezza, backup e supporto continuativo per professionisti e aziende che vogliono ridurre fermi macchina e improvvisazioni.' => 'Supply, setup, networking, security, backups and ongoing support for professionals and businesses that want to reduce downtime and improvisation.',
            'Dal servizio al prodotto' => 'From service to product',
            'Se serve acquistare, si sceglie meglio.' => 'When a purchase is needed, choose better.',
            'Prima capiamo l\'uso, poi proponiamo una macchina, uno smartphone, una periferica o un piano di intervento coerente.' => 'First we understand the use case, then we recommend a suitable computer, smartphone, peripheral or service plan.',
            'Vai allo shop' => 'Go to the shop',
            'Cosa dicono di noi' => 'What customers say about us',
            'Leggi tutte le recensioni' => 'Read all reviews',
            'Hai un dispositivo da riparare, un acquisto da valutare o vuoi semplicemente capire cosa ti serve? Il banco è aperto: nessun ticket obbligatorio, nessuna attesa telefonica.' => 'Do you have a device to repair, a purchase to evaluate or simply want to understand what you need? The counter is open: no mandatory ticket and no phone queue.',
            'Scrivi online' => 'Write online',
            'Nel mondo IT la sostenibilità non è uno slogan:' => 'In IT, sustainability is not a slogan:',
            'significa allungare la vita dei dispositivi, consigliare acquisti proporzionati, recuperare quando conviene e smaltire correttamente quando non conviene più.' => 'it means extending device life, recommending proportionate purchases, recovering equipment when worthwhile and disposing of it correctly when it is not.',
            'significa allungare la vita dei dispositivi,' => 'it means extending device life,',
            'consigliare acquisti proporzionati, recuperare quando conviene' => 'recommending proportionate purchases, recovering equipment when worthwhile',
            'e smaltire correttamente quando non conviene più.' => 'and disposing of it correctly when it is not.',
            'bisp&amp;d porta questa filosofia nel modo in cui consiglia, ripara e accompagna ogni scelta tecnologica.' => 'bisp&amp;d brings this approach to every recommendation, repair and technology choice.',
            'Windows lento' => 'Slow Windows',
            'Outlook, Thunderbird, Gmail su client — tutti i provider.' => 'Outlook, Thunderbird and Gmail clients for every provider.',
            'Problemi di connessione, router, VPN, accesso condiviso.' => 'Connection issues, routers, VPNs and shared access.',
            'Impostazione backup automatico, recupero file cancellati.' => 'Automatic backup setup and deleted file recovery.',
            'Formule Excel, Word, conversioni, firme digitali.' => 'Excel formulas, Word, conversions and digital signatures.',
            'Sessione 30 min' => '30-minute session',
            'Sessione 60 min' => '60-minute session',
            'Problemi semplici: virus, email, stampante, Wi-Fi.' => 'Simple issues: viruses, email, printers and Wi-Fi.',
            'Interventi complessi, configurazioni, ripristino sistema.' => 'Complex work, configurations and system recovery.',
            'Pagamento al termine dell\'intervento via Satispay, bonifico o contanti. Fattura disponibile.' => 'Payment after the service via Satispay, bank transfer or cash. Invoice available.',
            'Telefono (per ricontattarti)' => 'Phone (for us to call you back)',
            '— seleziona —' => '— select —',
            'Ti ricontatteremo entro 2 ore negli orari di apertura (Lun-Sab 9-19).' => 'We will contact you within two hours during opening hours (Mon-Sat 9-19).',
            'Orari disponibilità' => 'Availability hours',
            'Lun – Ven' => 'Mon – Fri',
            'Sabato' => 'Saturday',
            'Contatti diretti' => 'Direct contacts',
            'Cosa ci serve da te' => 'What we need from you',
            'PC acceso e connesso a Internet' => 'PC switched on and connected to the Internet',
            'Birdesk Lite aperto sul PC Windows' => 'Birdesk Lite open on the Windows PC',
            'ID e password monouso da leggere solo al tecnico che hai chiamato' => 'ID and one-time password to read only to the technician you called',
            'Nessun altro uso del PC durante la sessione' => 'No other PC use during the session',

            // ── Servizi: label e sezione AI ─────────────────────────────────
            'Connettività e fonia' => 'Connectivity &amp; voice',
            'Applicativi su misura e intelligenza artificiale per le aziende.' => 'Custom apps and artificial intelligence for businesses.',
            'Sviluppiamo software gestionale, chatbot, AI Agent e automazioni che lavorano per te: dalla gestione clienti alla presenza online, fino agli assistenti virtuali che rispondono al posto tuo.' => 'We build management software, chatbots, AI Agents and automations that work for you: from customer management to online presence, all the way to virtual assistants that reply on your behalf.',
            'Intelligenza artificiale' => 'Artificial intelligence',
            'Non solo tecnologia da scaffale:' => 'Not just off-the-shelf technology:',
            'software e AI che lavorano per la tua azienda.' => 'software and AI that work for your business.',
            'Progettiamo applicativi su misura e soluzioni di intelligenza artificiale pensate per i processi reali delle imprese: automatizzare attività ripetitive, rispondere ai clienti, presidiare i canali online e liberare tempo alle persone. Dall\'idea al rilascio, seguiamo tutto noi.' => 'We design custom apps and artificial intelligence solutions built around real business processes: automating repetitive tasks, answering customers, covering online channels and freeing up people\'s time. From idea to release, we handle it all.',
            'Software costruito intorno al tuo lavoro.' => 'Software built around the way you work.',
            'Gestionali, portali, integrazioni e automazioni progettati sulle tue procedure, non il contrario. Veloci, sicuri e amministrabili da te.' => 'Management systems, portals, integrations and automations designed around your procedures, not the other way round. Fast, secure and manageable by you.',
            'Risposte ai clienti, giorno e notte.' => 'Answers for customers, day and night.',
            'Assistenti conversazionali addestrati sui tuoi prodotti e servizi, integrati su sito, WhatsApp e social. Qualificano le richieste e passano al team i contatti pronti.' => 'Conversational assistants trained on your products and services, integrated on your website, WhatsApp and social media. They qualify requests and hand ready leads to your team.',
            'Agenti che eseguono, non solo rispondono.' => 'Agents that act, not just answer.',
            'Agenti autonomi che svolgono attività concrete: smistano richieste, aggiornano dati, generano documenti e coordinano più passaggi al posto tuo.' => 'Autonomous agents that carry out concrete tasks: they route requests, update data, generate documents and coordinate multiple steps on your behalf.',
            'Una presenza sui social sempre attiva.' => 'An always-on presence on social media.',
            'Personaggi digitali coerenti col tuo brand che producono contenuti e animano i canali con continuità, mantenendo tono e identità sotto il tuo controllo.' => 'Digital characters consistent with your brand that create content and keep your channels active over time, with tone and identity always under your control.',
            'Un volto digitale per la tua azienda.' => 'A digital face for your business.',
            'Avatar tridimensionali realistici per accoglienza, formazione, video e assistenza: parlano, presentano e interagiscono con i tuoi clienti.' => 'Realistic three-dimensional avatars for welcome, training, video and support: they speak, present and interact with your customers.',
            'Consulenza e integrazione, passo dopo passo.' => 'Consulting and integration, step by step.',
            'Ti aiutiamo a capire dove l\'AI conviene davvero e a integrarla nei tuoi strumenti, con un percorso concreto e misurabile, senza inseguire le mode.' => 'We help you understand where AI truly pays off and integrate it into your tools, with a concrete, measurable path and without chasing hype.',
            'Parliamo del tuo progetto AI' => 'Let\'s talk about your AI project',
            'Una prima call gratuita per capire cosa ha senso fare, e cosa no.' => 'A free first call to understand what makes sense to do, and what does not.',
            'Applicativi su misura' => 'Custom apps',
            'AI per le aziende' => 'AI for businesses',

            // ── Contatti: opzione AI ────────────────────────────────────────
            'AI Agent, chatbot e applicativi su misura' => 'AI Agent, chatbots and custom apps',

            // ── FAQ definitive ──────────────────────────────────────────────
            'Fate spedizioni o solo ritiro in negozio?' => 'Do you ship or only offer in-store pickup?',
            'Entrambi. Spediamo in tutta Italia tramite corriere oppure puoi ritirare comodamente presso il nostro punto vendita a Piombino.' => 'Both. We ship throughout Italy by courier, or you can conveniently pick up at our store in Piombino.',
            'Quali metodi di pagamento accettate?' => 'Which payment methods do you accept?',
            'Bonifico bancario, carte di credito e debito, Satispay e pagamento direttamente presso il punto vendita.' => 'Bank transfer, credit and debit cards, Satispay and payment directly at the store.',
            'Riparate anche dispositivi non acquistati da voi?' => 'Do you also repair devices not purchased from you?',
            'Sì. In laboratorio valutiamo PC, notebook, smartphone e periferiche di qualsiasi provenienza: facciamo prima una diagnosi, poi ti diciamo con chiarezza se conviene riparare o sostituire.' => 'Yes. In our workshop we assess PCs, notebooks, smartphones and peripherals of any origin: we run a diagnosis first, then clearly tell you whether repairing or replacing is the better choice.',
            'Il preventivo e la diagnosi sono a pagamento?' => 'Are the quote and the diagnosis chargeable?',
            'Il preventivo è gratuito e senza impegno. Ti spieghiamo il problema e i costi prima di procedere: decidi tu con tutte le informazioni in mano.' => 'The quote is free and without obligation. We explain the problem and the costs before proceeding: you decide with all the information in hand.',
            'I prodotti hanno garanzia?' => 'Do products come with a warranty?',
            'Sì. Tutti i prodotti sono coperti dalla garanzia legale di conformità di 24 mesi prevista per i consumatori, oltre alle eventuali garanzie del produttore.' => 'Yes. All products are covered by the 24-month legal guarantee of conformity for consumers, in addition to any manufacturer warranties.',
            'Il catalogo prodotti è aggiornato?' => 'Is the product catalog up to date?',
            'Sì. Il catalogo è collegato al nostro distributore e aggiornato più volte al giorno con prezzi e disponibilità reali. Se cerchi un prodotto che non trovi, contattaci: possiamo ordinarlo.' => 'Yes. The catalog is connected to our distributor and updated several times a day with real prices and availability. If you cannot find the product you are looking for, contact us: we can order it.',
            'Vi occupate anche di connettività ed energia?' => 'Do you also handle connectivity and energy?',
            'Sì. Ti aiutiamo a confrontare e scegliere offerte di fibra, FWA e mobile per la connettività, e di luce e gas per l&#039;energia, con un approccio pratico e senza promesse generiche.' => 'Yes. We help you compare and choose fiber, FWA and mobile offers for connectivity, and electricity and gas for energy, with a practical approach and no generic promises.',
            'Lavorate anche con le aziende?' => 'Do you also work with businesses?',
            'Sì. Seguiamo professionisti e imprese con fornitura, configurazione, reti, sicurezza, backup e assistenza continuativa, oltre a soluzioni digitali su misura.' => 'Yes. We support professionals and businesses with supply, setup, networking, security, backups and ongoing assistance, plus custom digital solutions.',
            'Sviluppate davvero soluzioni di intelligenza artificiale?' => 'Do you really develop artificial intelligence solutions?',
            'Sì. Realizziamo applicativi su misura, chatbot e AI Agent per automatizzare attività, rispondere ai clienti e presidiare i canali online. Raccontaci l&#039;esigenza e troviamo la soluzione giusta.' => 'Yes. We build custom apps, chatbots and AI Agents to automate tasks, answer customers and cover online channels. Tell us your need and we will find the right solution.',

            // ── Sostenibilità: alt immagine ─────────────────────────────────
            'Tecnico Bisped ripara una scheda al microscopio: diagnosi e riparazione prima della sostituzione' => 'Bisped technician repairing a board under a microscope: diagnosis and repair before replacement',
        ];
    }
}

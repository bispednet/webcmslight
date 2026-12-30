<?php
declare(strict_types=1);

use App\Core\Autoloader;
use App\Services\Ai\BispedBusinessContext;
use App\Services\Ai\CommercialReportBuilder;
use App\Services\Ai\ConversationMemory;
use App\Services\Ai\ConversationSupervisor;
use App\Services\Ai\LeadExtractor;
use App\Services\Ai\NeedClassifier;
use App\Services\Ai\ResponseComposer;
use App\Services\Ai\TelephonyIntent;
use App\Services\Marketing\Content;
use App\Services\Marketing\StoreCopy;

if (PHP_SAPI !== 'cli') exit(1);
define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/app/Core/Autoloader.php';
Autoloader::register();

$count = 0;
$check = static function (bool $valid, string $test) use (&$count): void {
    if (!$valid) throw new RuntimeException($test);
    ++$count;
};
$classifier = new NeedClassifier();
$extractor = new LeadExtractor($classifier);
$supervisor = new ConversationSupervisor();
$base = ['structured_data'=>'{}', 'locale'=>'it'];
$check(TelephonyIntent::brands() === ['TIM','Fastweb','Sky','WINDTRE','iliad','Kena Mobile','Very Mobile'], 'Ordine dei banchi Bisped');
foreach (['it'=>'Quali operatori trattate?', 'en'=>'Which mobile networks do you offer?'] as $locale=>$input) {
    $reply = $supervisor->handleTurn(['locale'=>$locale] + $base, $input);
    $check(str_contains($reply['message'],implode(', ', TelephonyIntent::brands())) && !str_contains($reply['message'],'Vodafone'), 'Marchi al banco in ordine · '.$locale);
}
$brands = [
    'TIM'=>'TIM','Wind Tre'=>'WINDTRE','wind3'=>'WINDTRE','iliad'=>'iliad','Very Mobile'=>'Very Mobile',
    'Kena'=>'Kena Mobile','Fastweb'=>'Fastweb','Vodafone'=>'Vodafone','Sky Mobile'=>'Sky','Sky WiFi'=>'Sky',
];
foreach ($brands as $alias => $brand) {
    $data = $extractor->extract("Sono con {$alias}");
    $check(($data['operator'] ?? '') === $brand, 'Gestore ' . $alias);
    $check(($data['detected_sector'] ?? '') === 'tlc', 'Settore ' . $alias);
}
foreach (['settimana','ottimo','un attimo','ultimamente','simile','semplicissimo','a very slow laptop','possibile','simulazione'] as $plain) {
    $check($classifier->classify($plain) !== 'tlc' && empty($extractor->extract($plain)['operator']), 'Falso positivo ' . $plain);
}
foreach (['EOLO','Linkem','OpNet'] as $brand) {
    $check(($extractor->extract('Ho '.$brand)['operator'] ?? '') === $brand, 'Rete di provenienza');
    $check(!in_array($brand, TelephonyIntent::brands(), true), 'Esclusione commerciale');
    $check(empty($extractor->extract('Vorrei passare a '.$brand)['requested_operator']), 'Nessuna proposta commerciale');
    $check(!str_contains($supervisor->handleTurn($base, 'Fate assistenza ufficiale '.$brand.'?')['message'], $brand), 'Nessuna affiliazione');
}
foreach ([
    'Vorrei cambiare tariffa mobile'=>'mobile_plan',
    'Devo passare da TIM a Very Mobile mantenendo il numero'=>'portability',
    'Vorrei un telefono a rate'=>'phone_installments',
    'iPhone in 24 rate'=>'phone_installments',
    'TIM a rate'=>'phone_installments',
    'SIM per mia figlia'=>'mobile_info',
    'Offerte Kena Mobile'=>'mobile_plan',
    'Portabilità da iliad a Vodafone'=>'portability',
] as $input => $intent) {
    $reply = $supervisor->handleTurn($base, $input);
    $data = json_decode($reply['updates']['structured_data'], true, 512, JSON_THROW_ON_ERROR);
    $check($reply['agent']['key'] === 'serenai' && $data['facts']['request_type'] === $intent, $input);
    $check(str_contains($reply['message'], '/telefonia') && !str_contains($reply['message'], '€'), 'Indicazioni verificabili ' . $input);
    $memory = ConversationMemory::fromConversation($reply['updates']);
    $report = (new CommercialReportBuilder())->buildReport($memory, []);
    $check(!str_contains($report, 'fibra/FWA/ADSL') && !str_contains($report, 'Indirizzo/zona'), 'Nessuna diagnosi di linea fissa');
}
$source = $extractor->extract('Vorrei passare da Vodafone a TIM');
$check($source['operator'] === 'Vodafone' && $source['requested_operator'] === 'TIM', 'Vodafone come provenienza');
foreach (['Vorrei passare a Vodafone','Offerte Vodafone','Vodafone tariffe','Portabilità da iliad a Vodafone','Switch to Vodafone'] as $input) {
    $reply = $supervisor->handleTurn($base, $input);
    $facts = json_decode($reply['updates']['structured_data'], true, 512, JSON_THROW_ON_ERROR)['facts'];
    $check(($facts['requested_operator'] ?? '') === 'Fastweb' && ($facts['operator'] ?? '') !== 'Vodafone', 'Banco Fastweb · '.$input);
    $check(str_contains($reply['message'], '/telefonia/fastweb') && !str_contains($reply['message'], 'Vodafone'), 'Nessuna destinazione Vodafone');
}
$wa = $supervisor->handleTurn($base, 'Offerta Vodafone voglio parlare su WhatsApp', 'Condizioni da verificare');
$check($wa['ready'] && str_contains($wa['message'],'WhatsApp'), 'WhatsApp esplicito precede le indicazioni commerciali');
$port = $extractor->extract('Passaggio da TIM a Kena Mobile');
$check($port['operator'] === 'TIM' && $port['requested_operator'] === 'Kena Mobile', 'Origine e destinazione distinte');
$reply = $supervisor->handleTurn($base, 'Vorrei passare da TIM a Kena');
$portData = json_decode($reply['updates']['structured_data'], true, 512, JSON_THROW_ON_ERROR);
$check($portData['operator'] === 'TIM' && $portData['requested_operator'] === 'Kena Mobile', 'Portabilità persistita');
$check(!str_contains($reply['message'], 'nuovo gestore'), 'Destinazione già nota');
$check(($extractor->extract('Ho la fibra Linkem')['operator'] ?? '') === 'Linkem', 'Rete fissa di provenienza');
$check(!TelephonyIntent::detect('Sono con EOLO, quali offerte Very Mobile?')['network_only'], 'Operatore attuale distinto dalle offerte richieste');
$check($classifier->classify('tariffa luce e gas') === 'energia_amministrativo', 'Energia invariata');
$check($classifier->classify('smartphone con schermo rotto') === 'informatica', 'Riparazione invariata');
$check(empty($extractor->extract('Sono TIM')['name']), 'Operatore non scambiato per nome');
$en = $supervisor->handleTurn(['locale'=>'en'] + $base, 'Can I buy a phone in instalments?');
$check(str_contains($en['message'], '/en/mobile-services#dispositivi'), 'Percorso inglese');
$verified = $supervisor->handleTurn($base, 'Offerta TIM', 'Condizioni verificate dal negozio');
$check($verified['message'] === 'Condizioni verificate dal negozio', 'Precedenza della fonte verificata');
$context = BispedBusinessContext::forAgent('serenai') . BispedBusinessContext::forAgent('andreai');
$check(!TelephonyIntent::mentionsOtherNetwork($context) && !preg_match('/€|rivenditori autorizzati|costa molto meno/iu', $context), 'Contesto senza promesse');
$memory = new ConversationMemory();
$memory->facts = ['device_type'=>'foldable'];
foreach (['collect_budget','collect_purchase_method'] as $intent) {
    $answer = (new ResponseComposer())->composeAndreAI($memory, ['question_intent'=>$intent]);
    $check(!preg_match('/€|scende parecchio|risparmio/iu', $answer), 'Risposta senza prezzo inventato');
}
foreach ([
    'Consulta il sito del gestore', 'Rivolgiti al tuo operatore', 'Passa da MIRA', 'Confronta sul comparatore',
    'Vai su www.tim.it', 'https://fastweb.it', 'https://bisped.net.example.org', 'Visita il sito ufficiale',
    'Check your provider’s website', 'Contact your current provider', '/telefonia/vodafone', '/en/mobile-services/vodafone',
    'https://bisped.net/telefonia/vodafone', 'Chiama direttamente WINDTRE', 'Apri sky.it', 'Visita il sito dell’operatore',
] as $copy) {
    $check(StoreCopy::redirectsAway($copy), 'Rinvio bloccato · '.$copy);
    $answer = $supervisor->handleTurn($base, 'Offerta TIM', $copy);
    $check(!StoreCopy::redirectsAway($answer['message']) && str_contains($answer['message'], 'Bisped'), 'Risposta interna di riserva');
}
foreach (['https://bisped.net/products/test', 'https://www.bisped.net/en/mobile-services', 'Al banco Bisped verifichiamo la provenienza da TIM.'] as $copy) {
    $check(!StoreCopy::redirectsAway($copy), 'Percorso locale · '.$copy);
}
foreach ([
    ['it','Vorrei un PC gaming','/contatti?topic=Preventivo+prodotto'],
    ['it','Quanto costa un PC da gaming?', '/contatti?topic=Preventivo+prodotto'],
    ['it','Preventivo per un nuovo notebook','/contatti?topic=Preventivo+prodotto'],
    ['en','Can I get a quote for a gaming PC?','/en/contact?topic=Preventivo+prodotto'],
    ['it','Confronto bollette luce e gas','/appuntamenti?service_type=Energia'],
    ['it','Usate MIRA per risparmiare in bolletta?','/appuntamenti?service_type=Energia'],
    ['en','My electricity bill','/en/appointments?service_type=Energia'],
] as [$locale,$input,$path]) {
    $reply = $supervisor->handleTurn(['locale'=>$locale] + $base, $input);
    $check(str_contains($reply['message'],'Bisped') && str_contains($reply['message'],$path), 'Consulenza al banco · '.$input);
    $check(!StoreCopy::redirectsAway($reply['message']) && !str_contains($reply['message'],'€'), 'Nessuna promessa o comparatore');
}
$check(empty($extractor->extract('Analisi della bolletta')['commodity']), 'Nessuna fornitura presunta');
$pc = $supervisor->handleTurn($base, 'Preventivo PC gaming con budget di 1200 euro');
$pcMemory = ConversationMemory::fromConversation($pc['updates']);
$check(empty($pcMemory->painPoints['stabilita_ping']), 'Acquisto gaming senza guasto presunto');
$report = (new CommercialReportBuilder())->buildReport($pcMemory, []);
$check(str_contains($report, 'preventivo Bisped') && str_contains($report,'Budget dichiarato: 1200'), 'Preventivo operativo con budget cliente');
$check(empty($extractor->extract('Il mio PC gaming scalda')['it_request']), 'Diagnosi distinta dalla vendita');
foreach (['PC','GM','MB','EN'] as $theme) {
    $topic = Content::topics()[$theme];
    $check(str_contains($topic['body'],'Bisped') && str_starts_with($topic['path'],'/') && !StoreCopy::redirectsAway(implode(' ', $topic)), 'Campagna interna · '.$theme);
}
echo "Telefonia e consulenza Bisped · {$count} verifiche superate senza database o chiamate esterne.\n";

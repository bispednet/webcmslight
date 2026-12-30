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
echo "Telefonia AI · {$count} verifiche superate senza database o chiamate esterne.\n";

<?php
declare(strict_types=1);

use App\Core\Database;
use App\Services\Telephony\Offers;

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$options = getopt('', ['file:','authorized','apply']);
$path = $options['file'] ?? null;
if (!isset($options['authorized']) || !is_string($path) || $path==='' || preg_match('~^[a-zA-Z][\w+.-]*://|^[/\\\\]{2}~',$path)
    || strtolower(pathinfo($path, PATHINFO_EXTENSION))!=='json' || !is_file($path) || !is_readable($path)) {
    fwrite(STDERR,"Uso: php scripts/import-telephony-offers.php --authorized --file=offerte.json [--apply]\n");
    exit(2);
}
try {
    $json = file_get_contents($path, false, null, 0, 2097153);
    if ($json === false || strlen($json)>2097152) throw new InvalidArgumentException('File non leggibile o oltre 2 MiB.');
    $items = json_decode($json,true,8,JSON_THROW_ON_ERROR);
    if (!is_array($items) || !str_starts_with(ltrim($json),'[')) throw new InvalidArgumentException('Serve una lista JSON di offerte.');
    require dirname(__DIR__).'/app/bootstrap.php';
    $apply = isset($options['apply']);
    $counts = (new Offers(Database::connection()))->import($items,$apply);
    echo ($apply ? 'IMPORT' : 'SIMULAZIONE').' '.json_encode($counts,JSON_THROW_ON_ERROR).PHP_EOL;
} catch (Throwable $e) {
    $message = $e instanceof InvalidArgumentException ? $e->getMessage()
        : ($e instanceof JsonException ? 'JSON non valido.' : 'Importazione non riuscita. Verifica database e migrazioni.');
    fwrite(STDERR,$message.PHP_EOL);
    exit(1);
}

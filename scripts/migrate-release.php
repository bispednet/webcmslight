<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__) . '/app/bootstrap.php';
$db = App\Core\Database::connection();
$lock = 'bisped-release-' . substr(hash('sha256', $db->query('SELECT DATABASE()')->fetchColumn()),0,24);
if (!$db->query("SELECT GET_LOCK('$lock', 5)")->fetchColumn()) {
    throw new RuntimeException('Migrazione già in corso.');
}
try {
    $db->exec("CREATE TABLE IF NOT EXISTS schema_migrations (
        version VARCHAR(160) PRIMARY KEY,
        checksum CHAR(64) NOT NULL,
        applied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $known = $db->query('SELECT version,checksum FROM schema_migrations')->fetchAll(PDO::FETCH_KEY_PAIR);
    $mark = $db->prepare('INSERT INTO schema_migrations (version,checksum) VALUES (?,?)');
    $files = glob(dirname(__DIR__) . '/database/migrations/[0-9]*.php') ?: [];
    sort($files, SORT_STRING);
    if (!$files) throw new RuntimeException('Nessuna migrazione disponibile');
    foreach ($files as $file) {
        $version = basename($file);
        $checksum = hash('sha256', str_replace("\r\n","\n",file_get_contents($file)));
        if (isset($known[$version])) {
            if ($checksum !== $known[$version]) throw new RuntimeException("Migrazione già applicata ma modificata: $version");
            echo "OK $version\n";
            continue;
        }
        $migration = require $file;
        $migration($db);
        $mark->execute([$version,$checksum]);
        echo "APPLIED $version\n";
    }
} finally {
    $db->query("SELECT RELEASE_LOCK('$lock')");
}

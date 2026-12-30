<?php
declare(strict_types=1);

use App\Services\Cms\EditorialCover;
use App\Services\Cms\EditorialEvidence;

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$root = dirname(__DIR__, 2);
require $root . '/app/Services/Cms/EditorialCover.php';

function checkCover(bool $ok, string $test): void
{
    if (!$ok) throw new RuntimeException("Copertina: $test");
}

require $root . '/app/Services/Cms/EditorialEvidence.php';
checkCover(!EditorialEvidence::supported('Apple Health', 'iOS 27.3', 'iOS 27.3'), 'versione assente');
checkCover(!EditorialEvidence::supported('Android 16', 'Android 16', 'Android 15'), 'versione in traduzione');
checkCover(EditorialEvidence::supported('iOS 17.1', '<p>iOS 17.1</p>', 'iOS 17.1'), 'versione confermata');
$covers = new EditorialCover($root . '/public');
foreach ([
    ['Google', 'smartphone', 'New software features', EditorialCover::ANDROID],
    ['Mobile', 'smartphone', 'Pixel 11 software update', EditorialCover::ANDROID],
    ['Mobile', 'smartphone', 'Android updates', EditorialCover::ANDROID],
    ['Samsung', 'smartphone', 'Galaxy Watch and sleep', EditorialCover::WATCH],
    ['Samsung', 'smartphone', 'Sleep apnea detection', EditorialCover::WATCH],
    ['Samsung', 'smartphone', 'Apnee notturne', EditorialCover::WATCH],
    ['Google', 'smartphone', 'Pixel Watch smartwatch', EditorialCover::WATCH],
    ['Apple', 'smartphone', 'iPhone 16', '/media/products/apple-iphone-16-128gb.jpg'],
    ['Apple', 'smartphone', 'iPhone 16 Pro', '/media/banners/banner-smartphone.jpg'],
    ['Apple', 'smartphone', 'iPhone 16e', '/media/banners/banner-smartphone.jpg'],
    ['Apple', 'smartphone', 'MacBook Air M5', '/media/banners/banner-notebook.jpg'],
    ['Lenovo', 'informatica', 'ThinkPad e portatili', '/media/banners/banner-notebook.jpg'],
    ['NVIDIA', 'gaming', 'GeForce NOW in streaming', '/media/banners/banner-gaming.jpg'],
    ['NVIDIA', 'gaming', 'La progettazione di una GPU', '/media/banners/banner-gaming-rig.jpg'],
    ['Iren', 'energia', 'Bolletta della luce', EditorialCover::SHOP],
    ['Enel', 'energia', 'Nuovi contratti', '/media/brands/enel.png'],
    ['Iliad', 'connettivita', 'Fibra a casa', '/media/banners/banner-teleassistenza.jpg'],
    ['TIM', 'connettivita', 'Connessione dati', '/media/brands/tim.jpg'],
] as [$brand, $category, $title, $expected]) {
    checkCover($covers->choose($title, $category, $brand) === $expected, $title);
}

foreach ([EditorialCover::ANDROID, EditorialCover::WATCH] as $path) {
    $image = getimagesize($root . '/public' . $path);
    checkCover($image[0] === 1200 && $image[1] === 750 && $image[2] === IMAGETYPE_PNG, $path);
}
$shop = EditorialCover::SHOP;
checkCover($covers->choose('iPhone 16', 'smartphone', 'Apple', $shop) === $shop, 'precedenza della scelta approvata');
foreach (['', '//example.invalid/x.jpg', 'https://example.invalid/x.jpg', '/media/../assets/storefront/store-840.webp',
    '/media/test.jpg', '/media/banners/banner-smartphone.jpg?x', '/media/svg/logo/site-logo.svg'] as $path) {
    checkCover(!$covers->usable($path), "rifiuto $path");
}

// Never write test content under the real document root.
$tmp = $root . '/.local/editorial-' . bin2hex(random_bytes(6));
mkdir($tmp . '/media', 0700, true);
try {
    $fixture = new EditorialCover($tmp);
    $bytes = file_get_contents($root . '/public/media/banners/banner-gaming.jpg');
    $invalid = [
        'mock.jpg' => '<html>conferma</html>',
        'empty.jpg' => '',
        'wrong.png' => $bytes,
        'partial.jpg' => substr($bytes, 0, 2048),
        'huge.jpg' => str_repeat('x', EditorialCover::MAX_BYTES + 1),
    ];
    foreach ($invalid as $name => $body) {
        file_put_contents($tmp . '/media/' . $name, $body);
        checkCover(!$fixture->usable('/media/' . $name), $name);
    }
    checkCover($fixture->choose('Giochi', 'gaming', 'NVIDIA') === null, 'nessuna immagine disponibile');
    $approval = ['url' => 'https://example.invalid/approved.jpg', 'sha256' => hash('sha256', $bytes)];
    $calls = 0;
    $read = static function (string $url) use ($bytes, &$calls, $approval): string {
        $calls++;
        checkCover($url === $approval['url'], 'URL inaspettato');
        return $bytes;
    };
    $select = static fn($permit, $reader) => $fixture->choose('Giochi', 'gaming', 'NVIDIA', $permit, $reader);
    checkCover($select(null, $read) === null && $calls === 0, 'nessuna approvazione');
    checkCover($select(['url' => $approval['url']], $read) === null && $calls === 0, 'impronta assente');
    checkCover($select($approval, static fn() => 'errato') === null, 'impronta errata');
    checkCover($select($approval, static fn() => throw new RuntimeException()) === null, 'lettura fallita');
    $path = $select($approval, $read);
    checkCover($path !== null && $fixture->usable($path), 'immagine esplicitamente autorizzata');
    checkCover($select($approval, $read) === $path && $calls === 1, 'riuso senza seconda lettura');
    checkCover(hash_file('sha256', $tmp . $path) === $approval['sha256'], 'file salvato verificabile');
} finally {
    foreach (array_keys($invalid ?? []) as $name) {
        if (is_file($tmp . '/media/' . $name)) unlink($tmp . '/media/' . $name);
    }
    foreach (glob($tmp . '/media/blog/approved-*') ?: [] as $path) unlink($path);
    if (is_dir($tmp . '/media/blog')) rmdir($tmp . '/media/blog');
    rmdir($tmp . '/media');
    rmdir($tmp);
}
echo "OK copertine per modello e categoria, file integri e autorizzazioni\n";

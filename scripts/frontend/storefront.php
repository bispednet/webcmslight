<?php
declare(strict_types=1);

// Offline build step. Publish the generated files, never run GD on a page view.
if (PHP_SAPI !== 'cli' || !function_exists('imagewebp')) {
    throw new RuntimeException('Run with PHP CLI and GD WebP support.');
}
$public = dirname(__DIR__, 2) . '/public';
$input = $public . '/media/bisped/fronte_negozio_bisped.png';
$image = imagecreatefrompng($input);
$directory = $public . '/assets/storefront';
if (!is_dir($directory) && !mkdir($directory, 0755, true)) {
    throw new RuntimeException('Cannot create output directory.');
}
foreach ([480, 840, 1280] as $width) {
    $target = $directory . "/store-{$width}.webp";
    $resized = imagescale($image, $width, -1, IMG_BICUBIC_FIXED);
    if (!$resized || !imagewebp($resized, $target, 86) || !is_file($target) || filesize($target) === 0) {
        throw new RuntimeException("Cannot create {$target}.");
    }
}

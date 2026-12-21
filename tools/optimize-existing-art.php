<?php
declare(strict_types=1);
// Format conversion only: keep the original artwork and alpha channel intact.
$source = dirname(__DIR__) . '/public/assets/img/krai/premium.png';
$destination = dirname(__DIR__) . '/public/assets/img/krai/premium.webp';
if (!extension_loaded('gd') || !function_exists('imagewebp')) {
    fwrite(STDERR, "PHP GD with WebP support is required.\n");
    exit(1);
}
$image = imagecreatefrompng($source);
if ($image === false) { exit(1); }
imagepalettetotruecolor($image);
imagesavealpha($image, true);
if (!imagewebp($image, $destination, 84)) { exit(1); }
echo 'Existing premium illustration: ' . filesize($source) . ' → ' . filesize($destination) . " bytes\n";
$faviconPng = (string) file_get_contents(dirname(__DIR__) . '/public/assets/img/krai/favicon-32.png');
$faviconPath = dirname(__DIR__) . '/public/favicon.ico';
$previousBytes = filesize($faviconPath);
// ICO is a container. Reuse the exact existing 32px PNG bytes, with no image edits.
$favicon = pack('vvv', 0, 1, 1) . pack('CCCCvvVV', 32, 32, 0, 0, 1, 32, strlen($faviconPng), 22) . $faviconPng;
file_put_contents($faviconPath, $favicon);
echo 'Favicon container: ' . $previousBytes . ' → ' . strlen($favicon) . " bytes\n";
$globePng = dirname(__DIR__) . '/public/assets/img/krai/native-globe.png';
if (is_file($globePng)) {
    $globe = imagecreatefrompng($globePng);
    if (imagesx($globe) > 640) { $globe = imagescale($globe, 640); }
    imagesavealpha($globe, true);
    imagewebp($globe, dirname($globePng) . '/native-globe.webp', 78);
    echo 'Native globe poster: ' . filesize(dirname($globePng) . '/native-globe.webp') . " bytes\n";
}

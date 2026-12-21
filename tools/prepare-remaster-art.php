<?php
declare(strict_types=1);
// Deterministic WebP format conversion and proportional responsive resizing.
// Source artwork is preserved; no cropping, compositing or generative edits.
$root = dirname(__DIR__);
if (!extension_loaded('gd') || !function_exists('imagewebp')) { throw new RuntimeException('PHP GD with WebP is required.'); }
$generated = ['guide-arrival', 'community-campfire', 'world-builder', 'team-studio', 'halloween-pumpkins'];
$sources = [];
foreach ($generated as $name) {
    $sources[] = [$root . '/resources/assets/remaster-art/' . $name . '.png', $root . '/public/assets/img/remaster/' . $name . '.webp'];
}
$existing = [
    'assets/img/krai/modes/survival-plus/survival-community.webp',
    'assets/img/krai/modes/survival-plus/survival-village.webp',
    'assets/img/krai/modes/editorial/rust-core.webp',
    'assets/img/krai/modes/editorial/city-block.webp',
    'assets/img/krai/modes/anarchy-editorial-final.webp',
    'assets/img/krai/modes/anarchy-economy.webp',
    'assets/img/krai/news/krai-network-update.webp',
];
foreach ($existing as $path) { $sources[] = [$root . '/public/' . $path, $root . '/public/' . $path]; }
$manifest = [];
foreach ($sources as [$source, $base]) {
    if (!is_file($source)) { throw new RuntimeException('Missing source: ' . $source); }
    $image = imagecreatefromstring((string) file_get_contents($source));
    if ($image === false) { throw new RuntimeException('Invalid image: ' . $source); }
    $width = imagesx($image); $height = imagesy($image);
    if (!is_dir(dirname($base))) { mkdir(dirname($base), 0775, true); }
    $variants = [];
    $sizes = $source !== $base ? (basename($base) === 'halloween-pumpkins.webp' ? [240, 480, 960, $width] : [480, 960, $width]) : [480, 960];
    foreach (array_unique($sizes) as $target) {
        $target = min($width, $target);
        $destination = $target === $width ? $base : preg_replace('/\.webp$/', '-' . $target . '.webp', $base);
        $scaled = imagescale($image, $target, (int) round($height * $target / $width), IMG_BICUBIC_FIXED);
        imagesavealpha($scaled, true);
        if (!imagewebp($scaled, $destination, $target <= 480 ? 78 : 82)) { throw new RuntimeException('WebP failed.'); }
        $variants[] = ['path' => str_replace($root . '/', '', $destination), 'width' => $target, 'height' => imagesy($scaled), 'bytes' => filesize($destination), 'sha256' => hash_file('sha256', $destination)];
        imagedestroy($scaled);
    }
    $manifest[] = ['source' => str_replace($root . '/', '', $source), 'source_sha256' => hash_file('sha256', $source), 'variants' => $variants];
    imagedestroy($image);
}
file_put_contents($root . '/docs/remaster-art-manifest.json', json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n");
echo json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";

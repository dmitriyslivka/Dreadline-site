<?php

declare(strict_types=1);

// Dev router for the PHP built-in server. Mirrors production .htaccess:
// static files are served from public/, everything else goes to the app.
// Text assets are gzipped so weight budgets measure real transfer size.
$requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$publicDirectory = realpath(dirname(__DIR__) . '/public');
$decodedPath = rawurldecode($requestPath);
$hiddenPath = false;
foreach (explode('/', str_replace('\\', '/', $decodedPath)) as $segment) {
    if (str_starts_with($segment, '.') && $segment !== '.well-known') {
        $hiddenPath = true;
        break;
    }
}
$staticPath = str_contains($decodedPath, "\0") ? false : realpath($publicDirectory . $decodedPath);
$insidePublic = is_string($staticPath) && str_starts_with(strtolower(str_replace('\\', '/', $staticPath)), strtolower(str_replace('\\', '/', $publicDirectory)) . '/');

if ($requestPath !== '/' && !$hiddenPath && $insidePublic && is_file($staticPath) && strtolower(pathinfo($staticPath, PATHINFO_EXTENSION)) !== 'php') {
    $extension = strtolower(pathinfo($staticPath, PATHINFO_EXTENSION));
    $types = [
        'css' => 'text/css; charset=UTF-8',
        'js' => 'application/javascript; charset=UTF-8',
        'mjs' => 'application/javascript; charset=UTF-8',
        'svg' => 'image/svg+xml',
        'json' => 'application/json',
        'xml' => 'application/xml',
        'html' => 'text/html; charset=UTF-8',
        'txt' => 'text/plain; charset=UTF-8',
        'webmanifest' => 'application/manifest+json',
    ];
    $data = (string) file_get_contents($staticPath);
    $fingerprint = (string) filemtime($staticPath);

    if (isset($types[$extension])) {
        // Long cache like production: asset() fingerprints with ?v=mtime.
        header('Cache-Control: public, max-age=31536000, immutable');
        $acceptsGzip = str_contains(strtolower((string) ($_SERVER['HTTP_ACCEPT_ENCODING'] ?? '')), 'gzip');
        if ($acceptsGzip && strlen($data) > 512) {
            $compressed = gzencode($data, 6);
            if (is_string($compressed)) {
                header('Content-Type: ' . $types[$extension]);
                header('Content-Encoding: gzip');
                header('Content-Length: ' . strlen($compressed));
                echo $compressed;
                return true;
            }
        }
        header('Content-Type: ' . $types[$extension]);
        header('Content-Length: ' . strlen($data));
        echo $data;
        return true;
    }

    header('Content-Type: ' . (function_exists('mime_content_type') ? (string) mime_content_type($staticPath) : 'application/octet-stream'));
    header('Content-Length: ' . strlen($data));
    echo $data;
    return true;
}

require dirname(__DIR__) . '/public/index.php';

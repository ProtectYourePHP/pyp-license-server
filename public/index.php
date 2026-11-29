<?php
declare(strict_types=1);

// Built-in server: php -S 127.0.0.1:8080 -t public public/index.php
if (PHP_SAPI === 'cli-server') {
    // let the built-in server deliver the stylesheet and script itself (Apache does this via .htaccess)
    $asset = (string)parse_url((string)($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);
    if (preg_match('#^/assets/[a-z0-9_-]+\.(css|js)$#', $asset) && is_file(__DIR__ . $asset)) {
        header('X-Content-Type-Options: nosniff');
        return false;
    }
}

require __DIR__ . '/../src/bootstrap.php';

(new PypServer\App())->run();

<?php
declare(strict_types=1);

// Shared protocol helpers (canonical JSON, key share, restriction checks) come from the
// PYP loader itself, so server and loader can never disagree. See lib/README.md.
require_once __DIR__ . '/../lib/pyp-loader.php';

spl_autoload_register(static function (string $class): void {
    if (strncmp($class, 'PypServer\\', 10) === 0) {
        $file = __DIR__ . '/' . str_replace('\\', '/', substr($class, 10)) . '.php';
        if (is_file($file)) {
            require $file;
        }
    }
});

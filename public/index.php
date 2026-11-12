<?php
declare(strict_types=1);

// Built-in server: php -S 127.0.0.1:8080 -t public public/index.php
require __DIR__ . '/../src/bootstrap.php';

(new PypServer\App())->run();

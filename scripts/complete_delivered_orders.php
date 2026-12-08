<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$projectRoot = dirname(__DIR__);

spl_autoload_register(function (string $class) use ($projectRoot): void {
    $prefix = 'App\\';
    if (strpos($class, $prefix) !== 0) {
        return;
    }

    $file = $projectRoot . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR
        . str_replace('\\', DIRECTORY_SEPARATOR, substr($class, strlen($prefix))) . '.php';

    if (is_file($file)) {
        require_once $file;
    }
});

$completedCount = (new App\Models\Order())->completeExpiredDeliveries();
echo sprintf("Automatically completed %d delivered order(s).\n", $completedCount);

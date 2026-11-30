<?php
declare(strict_types=1);

define('REDMINE_ROOT', __DIR__);

$appConfig = require REDMINE_ROOT . '/config/app.php';
date_default_timezone_set($appConfig['timezone'] ?? 'UTC');

spl_autoload_register(function (string $class): void {
    $prefix = 'Redmine\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $relative = substr($class, strlen($prefix));
    $path = REDMINE_ROOT . '/app/' . str_replace('\\', '/', $relative) . '.php';
    if (is_file($path)) {
        require_once $path;
    }
});

// Load global template helper functions
require_once REDMINE_ROOT . '/app/Helpers/functions.php';

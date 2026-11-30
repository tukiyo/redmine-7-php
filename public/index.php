<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/bootstrap.php';

use Redmine\Core\Auth;
use Redmine\Core\Migrator;
use Redmine\Core\Request;
use Redmine\Core\Response;
use Redmine\Core\Router;
use Redmine\Core\Session;

try {
    Migrator::ensureInitialized();
    Session::start();
    $request = new Request();
    Auth::initFromRequest($request);

    $router = new Router();
    $registerRoutes = require REDMINE_ROOT . '/config/routes.php';
    $registerRoutes($router);

    $response = $router->dispatch($request);
    $response->send();
} catch (\Throwable $e) {
    error_log('[Redmine-PHP] ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    $html = '<!DOCTYPE html><html><head><meta charset="utf-8"><title>Internal Error - Redmine</title>'
        . '<link rel="stylesheet" href="/assets/stylesheets/application.css"></head>'
        . '<body style="padding:2rem;"><h1>500 Internal Error</h1>'
        . '<p class="errorExplanation">' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</p>'
        . '<pre style="background:#f8f9fa;padding:1rem;border:1px solid #dee2e6;overflow:auto;">'
        . htmlspecialchars($e->getFile() . ':' . $e->getLine() . "\n" . $e->getTraceAsString(), ENT_QUOTES, 'UTF-8')
        . '</pre><p><a href="/">Home</a></p></body></html>';
    Response::html($html, 500)->send();
}

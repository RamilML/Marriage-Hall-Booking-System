<?php

declare(strict_types=1);

use App\Autoloader;
use App\Core\Application;
use App\Core\Request;
use App\Security\Sanitizer;

$basePath = dirname(__DIR__);
require_once $basePath . '/src/Autoloader.php';
Autoloader::register($basePath);
require_once __DIR__ . '/language.php';

$app = new Application($basePath);
toizal_translator($app->translator());

if (!function_exists('e')) {
    function e(mixed $val): string
    {
        return Sanitizer::e($val);
    }
}

if (!function_exists('app_url')) {
    function app_url(string $path = '/'): string
    {
        global $app;
        return $app instanceof Application ? $app->url($path) : $path;
    }
}

if (!function_exists('handle_entrypoint')) {
    function handle_entrypoint(Application $app): void
    {
        $response = $app->handle(Request::fromGlobals($app->baseUrl()));
        $response->send();
    }
}

<?php

declare(strict_types=1);

use Symfony\Component\Dotenv\Dotenv;

require dirname(__DIR__).'/vendor/autoload.php';

// PHPUnit + Docker env_file: force test env so we never use APP_ENV=dev.
$_SERVER['APP_ENV'] = $_ENV['APP_ENV'] = 'test';
putenv('APP_ENV=test');

if (method_exists(Dotenv::class, 'bootEnv')) {
    (new Dotenv())->bootEnv(dirname(__DIR__).'/.env');
}

$_SERVER['APP_ENV'] = $_ENV['APP_ENV'] = 'test';
putenv('APP_ENV=test');

// Isolate DB name to symfony_twig_testing while preserving host/port from the
// environment (Docker hostname `postgres`, GitHub Actions `127.0.0.1`, etc.).
$currentUrl = $_SERVER['DATABASE_URL'] ?? $_ENV['DATABASE_URL'] ?? getenv('DATABASE_URL') ?: '';
if (!is_string($currentUrl) || '' === $currentUrl) {
    $currentUrl = 'postgresql://symfony:secret@postgres:5432/symfony_twig?serverVersion=18&charset=utf8';
}

if (!str_contains($currentUrl, '/symfony_twig_testing')) {
    $testDbUrl = preg_replace(
        '#(/symfony_twig)(\?|$)#',
        '/symfony_twig_testing$2',
        $currentUrl,
        1
    );

    if (!is_string($testDbUrl) || $testDbUrl === $currentUrl) {
        // Fallback: rewrite path segment after host:port
        $testDbUrl = preg_replace(
            '#(postgresql://[^/]+)/[^?]+#',
            '$1/symfony_twig_testing',
            $currentUrl,
            1
        ) ?? $currentUrl;
    }

    $_SERVER['DATABASE_URL'] = $_ENV['DATABASE_URL'] = $testDbUrl;
    putenv('DATABASE_URL='.$testDbUrl);
}

if ($_SERVER['APP_DEBUG'] ?? false) {
    umask(0000);
}

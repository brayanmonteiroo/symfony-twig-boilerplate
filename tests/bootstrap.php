<?php

declare(strict_types=1);

use Symfony\Component\Dotenv\Dotenv;

require dirname(__DIR__).'/vendor/autoload.php';

// PHPUnit + Docker env_file: force test env/DB so we never touch the dev database.
$_SERVER['APP_ENV'] = $_ENV['APP_ENV'] = 'test';
putenv('APP_ENV=test');

if (method_exists(Dotenv::class, 'bootEnv')) {
    (new Dotenv())->bootEnv(dirname(__DIR__).'/.env');
}

$_SERVER['APP_ENV'] = $_ENV['APP_ENV'] = 'test';
putenv('APP_ENV=test');

$testDbUrl = 'postgresql://symfony:secret@postgres:5432/symfony_twig_testing?serverVersion=18&charset=utf8';
if (is_readable(dirname(__DIR__).'/.env.test')) {
    $testEnv = file_get_contents(dirname(__DIR__).'/.env.test') ?: '';
    if (preg_match('/^DATABASE_URL=(.*)$/m', $testEnv, $matches)) {
        $testDbUrl = trim($matches[1], " \t\"'");
    }
}

$_SERVER['DATABASE_URL'] = $_ENV['DATABASE_URL'] = $testDbUrl;
putenv('DATABASE_URL='.$testDbUrl);

if ($_SERVER['APP_DEBUG'] ?? false) {
    umask(0000);
}

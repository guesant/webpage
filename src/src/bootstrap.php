<?php

declare(strict_types=1);

use App\Environment;

$composerLoader = '/vendor/autoload.php';
require_once dirname(__DIR__) . $composerLoader;

// Load .env for non-container environments.
// Existing process environment variables take precedence (container runtime, CI, server config).
// phpdotenv is a dev dependency — not available in production (composer install --no-dev).
if (empty($_ENV[Environment::APP_ENV]) && class_exists(\Dotenv\Dotenv::class)) {
    \Dotenv\Dotenv::createImmutable(dirname(__DIR__))->safeLoad();
}

Environment::prepare();

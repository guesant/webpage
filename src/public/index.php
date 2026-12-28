<?php

declare(strict_types=1);

use App\Environment;
use Psr\Log\LogLevel;
use Yiisoft\ErrorHandler\ErrorHandler;
use Yiisoft\ErrorHandler\Renderer\HtmlRenderer;
use Yiisoft\Log\Logger;
use Yiisoft\Log\StreamTarget;
use Yiisoft\Yii\Runner\Http\HttpApplicationRunner;

$root = dirname(__DIR__);
$bootstrapFile = '/src/bootstrap.php';
$coverageHook = '/c3.php';
$developmentServer = 'cli-server';
$requestUriKey = 'REQUEST_URI';
$scriptNameKey = 'SCRIPT_NAME';
$frontController = '/index.php';

require_once $root . $bootstrapFile;

if (Environment::appC3()) {
    $c3 = $root . $coverageHook;
    if (file_exists($c3)) {
        require_once $c3;
    }
}

// PHP built-in server routing.
if (PHP_SAPI === $developmentServer) {
    // Serve static files as is.
    $requestUri = $_SERVER[$requestUriKey] ?? $frontController;
    if (!is_string($requestUri)) {
        throw new UnexpectedValueException($requestUriKey);
    }
    /** @var string $path */
    $path = parse_url(
        $requestUri,
        PHP_URL_PATH,
    );
    if (is_file(__DIR__ . $path)) {
        return false;
    }

    // Explicitly set for URLs with dot.
    $_SERVER[$scriptNameKey] = $frontController;
}

// Run HTTP application runner
$runner = new HttpApplicationRunner(
    rootPath: $root,
    debug: Environment::appDebug(),
    checkEvents: Environment::appDebug(),
    environment: Environment::appEnv(),
    temporaryErrorHandler: new ErrorHandler(
        new Logger(
            [
                (new StreamTarget())->setLevels([
                    LogLevel::EMERGENCY,
                    LogLevel::ERROR,
                    LogLevel::WARNING,
                ]),
            ],
        ),
        new HtmlRenderer(),
    ),
);
$runner->run();

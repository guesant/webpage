<?php

declare(strict_types=1);

use ShipMonk\ComposerDependencyAnalyser\Config\Configuration;
use ShipMonk\ComposerDependencyAnalyser\Config\ErrorType;

const ANALYSED_EXTENSIONS = ['php'];
const APPLICATION_SOURCES = __DIR__ . '/src';
const BOOTSTRAP_SCRIPT = APPLICATION_SOURCES . '/bootstrap.php';
const RUNTIME_DEFINITIONS = __DIR__ . '/config';
const HTTP_FRONT_CONTROLLER = __DIR__ . '/public/index.php';
const CLI_FRONT_CONTROLLER = __DIR__ . '/yii';
const TEST_SOURCES = __DIR__ . '/tests';

// Packages referenced indirectly through the container and framework configuration.
const INDIRECT_DEPENDENCIES = [
    'psr/container',
    'yiisoft/config',
    'yiisoft/yii-debug',
    'yiisoft/yii-debug-api',
    'yiisoft/di',
    'yiisoft/view',
    'yiisoft/router-fastroute',
];

$configuration = (new Configuration())
    ->disableComposerAutoloadPathScan()
    ->setFileExtensions(ANALYSED_EXTENSIONS)
    ->addPathToScan(
        APPLICATION_SOURCES,
        isDev: false,
    )
    ->addPathToExclude(BOOTSTRAP_SCRIPT)
    ->addPathToScan(
        BOOTSTRAP_SCRIPT,
        isDev: true,
    )
    ->addPathToScan(
        RUNTIME_DEFINITIONS,
        isDev: false,
    )
    ->addPathToScan(
        HTTP_FRONT_CONTROLLER,
        isDev: false,
    )
    ->addPathToScan(
        CLI_FRONT_CONTROLLER,
        isDev: false,
    )
    ->addPathToScan(
        TEST_SOURCES,
        isDev: true,
    );

foreach (INDIRECT_DEPENDENCIES as $package) {
    $configuration = $configuration->ignoreErrorsOnPackage(
        $package,
        [ErrorType::UNUSED_DEPENDENCY],
    );
}

return $configuration;

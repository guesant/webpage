<?php

declare(strict_types=1);

use PhpCsFixer\Config;
use PhpCsFixer\Finder;
use PhpCsFixer\Runner\Parallel\ParallelConfigFactory;

const MULTILINE_FIXER_PATH = __DIR__ . '/tools/MultilineListsFixer.php';
const MIN_ARRAY_ITEMS = 2;
const MIN_CALL_ARGUMENTS = 2;
require_once MULTILINE_FIXER_PATH;

const FIXER_SEARCH_PATHS = [
    __DIR__ . '/config',
    __DIR__ . '/src',
    __DIR__ . '/tests',
];
const CODECEPTION_ARTIFACTS = [
    '_generated',
    '_output',
];
const PROJECT_ENTRY_POINTS = [
    __FILE__,
    __DIR__ . '/composer-dependency-analyser.php',
    __DIR__ . '/public/index.php',
    __DIR__ . '/rector.php',
    __DIR__ . '/yii',
];
const FIXER_RULES = [
    '@PER-CS' => true,
    MultilineListsFixer::RULE_NAME => true,
    'no_unused_imports' => true,
];

$memoryDirective = 'memory_limit';
$fixerMemoryLimit = '512M';
$fixerCache = '/runtime/cache/.php-cs-fixer.cache';
ini_set(
    $memoryDirective,
    $fixerMemoryLimit,
);

$finder = (new Finder())
    ->in(FIXER_SEARCH_PATHS)
    ->exclude(CODECEPTION_ARTIFACTS)
    ->append(PROJECT_ENTRY_POINTS);

return (new Config())
    ->registerCustomFixers([new MultilineListsFixer(
        minArrayItems: MIN_ARRAY_ITEMS,
        minCallArguments: MIN_CALL_ARGUMENTS,
    )])
    ->setCacheFile(__DIR__ . $fixerCache)
    ->setParallelConfig(ParallelConfigFactory::detect())
    ->setRules(FIXER_RULES)
    ->setFinder($finder);

<?php

declare(strict_types=1);

use App\Environment;
use App\I18n\LocaleRegistry;
use App\Shared\SiteIdentity;
use App\Web\Portal\Locale as PortalLocale;
use Yiisoft\Assets\AssetManager;
use Yiisoft\Definitions\Reference;
use Yiisoft\Router\CurrentRoute;
use Yiisoft\Yii\View\Renderer\CsrfViewInjection;

$aliasesFile = '/aliases.php';

$debugEnabled = Environment::isDev() && Environment::appDebug();

return [
    'yiisoft/yii-debug' => [
        'enabled' => $debugEnabled,
        'historySize' => 50,
        'ignoredRequests' => [
            '/',
            '/debug',
            '/debug/api',
            '/debug/api/*',
            '/debug/api/*/*',
            '/debug/api/*/*/*',
        ],
    ],
    'yiisoft/yii-debug-api' => [
        'enabled' => $debugEnabled,
        // The dev service is published on loopback. Docker forwards it via the bridge.
        'allowedIPs' => ['172.16.0.0/12'],
    ],
    'yiisoft/translator' => [
        'locale' => LocaleRegistry::DEFAULT,
        'fallbackLocale' => LocaleRegistry::FALLBACK,
        'defaultCategory' => LocaleRegistry::MESSAGE_CATEGORY,
    ],

    SiteIdentity::APPLICATION_SECTION => [
        SiteIdentity::IDENTITY_SECTION => [
            'name' => 'Guesant',
            'domain' => 'guesant.net',
            'organization' => 'Guesant Industries',
            'author' => 'Gabriel R. Antunes',
            'githubLabel' => 'GitHub',
            'githubUrl' => 'https://github.com/guesant',
            'resumeUrl' => 'https://curriculum.guesant.net/',
        ],
    ],

    'yiisoft/aliases' => [
        'aliases' => require __DIR__ . $aliasesFile,
    ],

    'yiisoft/view' => [
        'basePath' => null,
        'parameters' => [
            'assetManager' => Reference::to(AssetManager::class),
            'currentRoute' => Reference::to(CurrentRoute::class),
            'locale' => Reference::to(PortalLocale::class),
            'siteIdentity' => Reference::to(SiteIdentity::class),
            'customFooter' => '',
        ],
    ],

    'yiisoft/yii-view-renderer' => [
        'viewPath' => null,
        'layout' => '@src/Web/Portal/layout.php',
        'injections' => [
            Reference::to(CsrfViewInjection::class),
        ],
    ],
];

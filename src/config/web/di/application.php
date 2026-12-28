<?php

declare(strict_types=1);

use App\Environment;
use App\Web\RequestProfiler;
use App\I18n\LocaleMiddleware;
use App\Web\CsrfFailureHandler;
use App\Web\NotFound\NotFoundHandler;
use App\Web\OperationalMode\ModeMiddleware;
use Yiisoft\Csrf\CsrfTokenMiddleware;
use Yiisoft\Definitions\ArrayDefinition;
use Yiisoft\Definitions\DynamicReference;
use Yiisoft\Definitions\Reference;
use Yiisoft\ErrorHandler\Middleware\ErrorCatcher;
use Yiisoft\Input\Http\HydratorAttributeParametersResolver;
use Yiisoft\Input\Http\RequestInputParametersResolver;
use Yiisoft\Middleware\Dispatcher\CompositeParametersResolver;
use Yiisoft\Middleware\Dispatcher\MiddlewareDispatcher;
use Yiisoft\Middleware\Dispatcher\ParametersResolverInterface;
use Yiisoft\RequestProvider\RequestCatcherMiddleware;
use Yiisoft\Router\Middleware\Router;
use Yiisoft\Session\SessionMiddleware;
use Yiisoft\Yii\Http\Application;

$configureMiddlewares = 'withMiddlewares()';

/** @var array $params */

return [
    CsrfTokenMiddleware::class => [
        ArrayDefinition::CONSTRUCTOR => [
            'failureHandler' => Reference::to(CsrfFailureHandler::class),
        ],
    ],

    Application::class => [
        ArrayDefinition::CONSTRUCTOR => [
            'dispatcher' => DynamicReference::to([
                ArrayDefinition::CLASS_NAME => MiddlewareDispatcher::class,
                $configureMiddlewares => [
                    [
                        ...(Environment::isDev() && Environment::appDebug() ? [RequestProfiler::class] : []),
                        SessionMiddleware::class,
                        LocaleMiddleware::class,
                        ErrorCatcher::class,
                        ModeMiddleware::class,
                        CsrfTokenMiddleware::class,
                        RequestCatcherMiddleware::class,
                        Router::class,
                    ],
                ],
            ]),
            'fallbackHandler' => Reference::to(NotFoundHandler::class),
        ],
    ],

    ParametersResolverInterface::class => [
        ArrayDefinition::CLASS_NAME => CompositeParametersResolver::class,
        ArrayDefinition::CONSTRUCTOR => [
            Reference::to(HydratorAttributeParametersResolver::class),
            Reference::to(RequestInputParametersResolver::class),
        ],
    ],
];

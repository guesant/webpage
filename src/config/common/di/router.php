<?php

declare(strict_types=1);

use Yiisoft\Config\Config;
use Yiisoft\Definitions\ArrayDefinition;
use Yiisoft\Definitions\DynamicReference;
use Yiisoft\Router\Group;
use Yiisoft\Router\RouteCollection;
use Yiisoft\Router\RouteCollectionInterface;
use Yiisoft\Router\RouteCollector;

/** @var Config $config */

$routeGroup = 'routes';

return [
    RouteCollectionInterface::class => [
        ArrayDefinition::CLASS_NAME => RouteCollection::class,
        ArrayDefinition::CONSTRUCTOR => [
            'collector' => DynamicReference::to(
                static function () use ($config, $routeGroup): RouteCollector {
                    $collector = new RouteCollector();
                    $groupPrefix = 'prefix';
                    $inspector = '/inspect/api';
                    $debugApi = '/debug/api';
                    $loopbackHost = 'localhost';
                    $loopbackIPv4 = '127.0.0.1';
                    $loopbackIPv6 = '[::1]';

                    foreach ($config->get($routeGroup) as $route) {
                        if ($route instanceof Group) {
                            $prefix = $route->getData($groupPrefix);

                            if ($prefix === $inspector) {
                                continue;
                            }

                            if ($prefix === $debugApi) {
                                // The profiler stores raw SQL and request data. Keep its API same-origin.
                                $route = $route->withCors(null)->hosts(
                                    $loopbackHost,
                                    $loopbackIPv4,
                                    $loopbackIPv6,
                                );
                            }
                        }

                        $collector->addRoute($route);
                    }

                    return $collector;
                },
            ),
        ],
    ],
];

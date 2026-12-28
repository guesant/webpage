<?php

declare(strict_types=1);

use App\Cache\RedisHandler;
use App\Environment;
use Predis\Client;
use Psr\Container\ContainerInterface;
use Yiisoft\Cache\Cache;
use Yiisoft\Cache\CacheInterface;

$redisScheme = 'scheme';
$redisHost = 'host';
$redisPort = 'port';

return [
    Client::class => static function () use ($redisScheme, $redisHost, $redisPort): Client {
        $defaultHost = '127.0.0.1';
        $defaultPort = 6379;
        $scheme = 'tcp';
        $host = getenv(Environment::REDIS_HOST) ?: $defaultHost;
        $port = (int) (getenv(Environment::REDIS_PORT) ?: $defaultPort);

        return new Client([
            $redisScheme => $scheme,
            $redisHost => $host,
            $redisPort => $port,
        ]);
    },
    RedisHandler::class => static fn(ContainerInterface $container) => new RedisHandler($container->get(Client::class)),
    CacheInterface::class => static fn(ContainerInterface $container) => new Cache($container->get(RedisHandler::class)),
];

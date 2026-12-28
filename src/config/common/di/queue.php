<?php

declare(strict_types=1);

use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use Yiisoft\Definitions\Reference;
use Yiisoft\Db\Connection\ConnectionInterface;
use Yiisoft\Mutex\MutexFactoryInterface;
use Yiisoft\Mutex\Pgsql\PgsqlMutexFactory;
use Yiisoft\Queue\Adapter\AdapterInterface;
use Yiisoft\Queue\AsyncQueueProducer;
use Yiisoft\Queue\Cli\LoopInterface;
use Yiisoft\Queue\Db\Adapter;
use Yiisoft\Queue\DefaultQueue;
use Yiisoft\Queue\Message\Serializer\MessageSerializerInterface;
use Yiisoft\Queue\Middleware\Push\PushMiddlewareConfig;
use Yiisoft\Queue\QueueConsumer;
use Yiisoft\Queue\QueueConsumerInterface;
use Yiisoft\Queue\QueueProducerInterface;
use Yiisoft\Queue\Provider\PredefinedQueueProvider;
use Yiisoft\Queue\Provider\QueueConsumerProviderInterface;
use Yiisoft\Queue\Provider\QueueProducerProviderInterface;
use Yiisoft\Queue\Worker\WorkerInterface;

return [
    MutexFactoryInterface::class => static function (ContainerInterface $container): MutexFactoryInterface {
        $connection = $container->get(ConnectionInterface::class);
        $connection->open();
        return new PgsqlMutexFactory($connection->getPdo());
    },
    AdapterInterface::class => [
        "class" => Adapter::class,
        "__construct()" => [
            Reference::to(ConnectionInterface::class),
            Reference::to(MessageSerializerInterface::class),
            Reference::to(LoopInterface::class),
            Reference::to(MutexFactoryInterface::class),
        ],
    ],
    QueueProducerInterface::class => [
        "class" => AsyncQueueProducer::class,
        "__construct()" => [
            Reference::to(LoggerInterface::class),
            Reference::to(PushMiddlewareConfig::class),
            Reference::to(AdapterInterface::class),
            DefaultQueue::NAME,
        ],
    ],
    PredefinedQueueProvider::class => ["__construct()" => [[DefaultQueue::NAME => [
        "producer" => Reference::to(QueueProducerInterface::class),
        "consumer" => Reference::to(QueueConsumerInterface::class),
    ]]]],
    QueueConsumerProviderInterface::class => Reference::to(PredefinedQueueProvider::class),
    QueueProducerProviderInterface::class => Reference::to(PredefinedQueueProvider::class),
    QueueConsumerInterface::class => [
        "class" => QueueConsumer::class,
        "__construct()" => [
            Reference::to(WorkerInterface::class),
            Reference::to(LoopInterface::class),
            Reference::to(LoggerInterface::class),
            Reference::to(AdapterInterface::class),
            DefaultQueue::NAME,
        ],
    ],
];

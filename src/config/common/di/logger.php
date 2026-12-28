<?php

declare(strict_types=1);

use Psr\Log\LoggerInterface;
use Yiisoft\Definitions\ArrayDefinition;
use Yiisoft\Definitions\ReferencesArray;
use Yiisoft\Log\Logger;
use Yiisoft\Log\StreamTarget;

/** @var array $params */

return [
    LoggerInterface::class => [
        ArrayDefinition::CLASS_NAME => Logger::class,
        ArrayDefinition::CONSTRUCTOR => [
            'targets' => ReferencesArray::from([
                StreamTarget::class,
            ]),
        ],
    ],
];

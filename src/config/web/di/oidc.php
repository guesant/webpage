<?php

declare(strict_types=1);

use GuzzleHttp\Client;
use Yiisoft\Definitions\ArrayDefinition;

return [
    Client::class => [
        ArrayDefinition::CONSTRUCTOR => [
            'config' => [
                'connect_timeout' => 3,
                'timeout' => 8,
            ],
        ],
    ],
];

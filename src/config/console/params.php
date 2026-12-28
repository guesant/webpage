<?php

declare(strict_types=1);

return [
    'yiisoft/yii-console' => ['commands' => ['queue:consume' => Yiisoft\Queue\Command\ConsumeCommand::class]],
    'yiisoft/db-migration' => [
        'sourceNamespaces' => [
            'App\Blog\Migration',
            'App\Content\Migration',
            'App\Queue\Migration',
        ],
    ],
];

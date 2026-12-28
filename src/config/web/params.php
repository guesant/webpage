<?php

declare(strict_types=1);

use App\Environment;

$secureOriginPrefix = 'https://';

return [
    'yiisoft/session' => [
        'session' => [
            'options' => [
                'cookie_httponly' => true,
                'cookie_samesite' => 'Lax',
                'cookie_secure' => str_starts_with(
                    (string) getenv(Environment::ADMIN_OIDC_REDIRECT_URI),
                    $secureOriginPrefix,
                ),
                'use_strict_mode' => true,
            ],
        ],
    ],
];

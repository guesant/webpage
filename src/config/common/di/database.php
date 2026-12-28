<?php

declare(strict_types=1);

use App\Environment;
use Yiisoft\Db\Cache\SchemaCache;
use Yiisoft\Db\Connection\ConnectionInterface;
use Yiisoft\Db\Pgsql\Connection;
use Yiisoft\Db\Pgsql\Driver;
use Yiisoft\Db\Pgsql\Dsn;
use Yiisoft\Definitions\ArrayDefinition;
use Yiisoft\Definitions\Reference;

return [
    ConnectionInterface::class => [
        ArrayDefinition::CLASS_NAME => Connection::class,
        ArrayDefinition::CONSTRUCTOR => [
            'driver' => Reference::to(Driver::class),
            'schemaCache' => Reference::to(SchemaCache::class),
        ],
    ],
    Driver::class => static function (): Driver {
        $defaultHost = '127.0.0.1';
        $defaultPort = '5432';
        $defaultDatabase = 'lobby';
        $defaultUser = 'lobby';
        $lineEndings = "\r\n";
        $unreadablePasswordFile = 'Cannot read the PostgreSQL password file.';
        $missingPassword = 'Configure POSTGRES_PASSWORD or POSTGRES_PASSWORD_FILE to use PostgreSQL.';

        $emptyCredential = '';
        $passwordFile = getenv(Environment::POSTGRES_PASSWORD_FILE);

        if ($passwordFile !== false && $passwordFile !== $emptyCredential) {
            if (!is_readable($passwordFile)) {
                throw new RuntimeException($unreadablePasswordFile);
            }

            $password = file_get_contents($passwordFile);

            if ($password !== false) {
                $password = rtrim(
                    $password,
                    $lineEndings,
                );
            }
        } else {
            $password = getenv(Environment::POSTGRES_PASSWORD);
        }

        if ($password === false || $password === $emptyCredential) {
            throw new RuntimeException($missingPassword);
        }

        return new Driver(
            new Dsn(
                host: getenv(Environment::DB_HOST) ?: $defaultHost,
                databaseName: getenv(Environment::POSTGRES_DB) ?: $defaultDatabase,
                port: getenv(Environment::DB_PORT) ?: $defaultPort,
            ),
            getenv(Environment::POSTGRES_USER) ?: $defaultUser,
            $password,
        );
    },
];

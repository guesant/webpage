<?php

declare(strict_types=1);

namespace App;

use RuntimeException;

use function in_array;
use function sprintf;

final class Environment
{
    public const DEV = 'dev';
    public const TEST = 'test';
    public const PROD = 'prod';

    public const ENVIRONMENTS = [
        self::DEV,
        self::TEST,
        self::PROD,
    ];

    public const APP_ENV = 'APP_ENV';
    public const APP_DEBUG = 'APP_DEBUG';
    public const APP_C3 = 'APP_C3';
    public const APP_HOST_PATH = 'APP_HOST_PATH';
    public const ADMIN_OIDC_REDIRECT_URI = 'ADMIN_OIDC_REDIRECT_URI';
    public const REDIS_PORT = 'REDIS_PORT';
    public const REDIS_HOST = 'REDIS_HOST';
    public const DB_HOST = 'DB_HOST';
    public const DB_PORT = 'DB_PORT';
    public const POSTGRES_DB = 'POSTGRES_DB';
    public const POSTGRES_USER = 'POSTGRES_USER';
    public const POSTGRES_PASSWORD = 'POSTGRES_PASSWORD';
    public const POSTGRES_PASSWORD_FILE = 'POSTGRES_PASSWORD_FILE';

    private const EMPTY_SETTING = '';
    private const INVALID_ENVIRONMENT = 'APP_ENV="%s" is invalid. Valid values are "%s".';
    private const ENVIRONMENT_SEPARATOR = '", "';

    private static array $values = [];

    public static function prepare(): void
    {
        self::setEnvironment();
        self::setBoolean(
            self::APP_C3,
            false,
        );
        self::setBoolean(
            self::APP_DEBUG,
            false,
        );
        self::setNonEmptyStringOrNull(
            self::APP_HOST_PATH,
            null,
        );
    }

    /**
     * @return non-empty-string
     */
    public static function appEnv(): string
    {
        /** @var non-empty-string */
        return self::$values[self::APP_ENV];
    }

    public static function isDev(): bool
    {
        return self::appEnv() === self::DEV;
    }

    public static function isTest(): bool
    {
        return self::appEnv() === self::TEST;
    }

    public static function isProd(): bool
    {
        return self::appEnv() === self::PROD;
    }

    /**
     * @return non-empty-string|null
     */
    public static function appHostPath(): ?string
    {
        /** @var non-empty-string|null */
        return self::$values[self::APP_HOST_PATH];
    }

    public static function appC3(): bool
    {
        /** @var bool */
        return self::$values[self::APP_C3];
    }

    public static function appDebug(): bool
    {
        /** @var bool */
        return self::$values[self::APP_DEBUG];
    }

    private static function setEnvironment(): void
    {
        $environment = self::getRawValue(self::APP_ENV) ?: self::PROD;

        if (!in_array(
            $environment,
            self::ENVIRONMENTS,
            true,
        )) {
            throw new RuntimeException(
                sprintf(
                    self::INVALID_ENVIRONMENT,
                    $environment,
                    implode(
                        self::ENVIRONMENT_SEPARATOR,
                        self::ENVIRONMENTS,
                    ),
                ),
            );
        }

        self::$values[self::APP_ENV] = $environment;
    }

    private static function setBoolean(string $key, bool $default): void
    {
        $value = self::getRawValue($key);
        self::$values[$key] = $value === null
            ? $default
            : (filter_var(
                $value,
                FILTER_VALIDATE_BOOLEAN,
                FILTER_NULL_ON_FAILURE,
            ) ?? $default);
    }

    private static function setInteger(string $key, int $default): void
    {
        $value = self::getRawValue($key);
        self::$values[$key] = $value === null ? $default : (int) $value;
    }

    private static function setString(string $key, string $default): void
    {
        $value = self::getRawValue($key);
        self::$values[$key] = $value ?? $default;
    }

    private static function setNonEmptyStringOrNull(string $key, ?string $default): void
    {
        $value = self::getRawValue($key);
        self::$values[$key] = $value === null || $value === self::EMPTY_SETTING ? $default : $value;
    }

    private static function getRawValue(string $key): ?string
    {
        $value = getenv(
            $key,
            true,
        );

        if ($value !== false) {
            return $value;
        }

        $value = getenv($key);

        if ($value !== false) {
            return $value;
        }

        return isset($_ENV[$key]) ? (string) $_ENV[$key] : null;
    }
}

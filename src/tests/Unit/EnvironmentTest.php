<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Environment;
use Codeception\Test\Unit;
use RuntimeException;

use function PHPUnit\Framework\assertFalse;
use function PHPUnit\Framework\assertNull;
use function PHPUnit\Framework\assertSame;
use function PHPUnit\Framework\assertTrue;

final class EnvironmentTest extends Unit
{
    private const ENVIRONMENT = 'APP_ENV';
    private const DEBUG = 'APP_DEBUG';
    private const COVERAGE = 'APP_C3';
    private const HOST_PATH = 'APP_HOST_PATH';
    private const MANAGED_KEYS = [
        self::ENVIRONMENT,
        self::DEBUG,
        self::COVERAGE,
        self::HOST_PATH,
    ];
    private const EMPTY_SETTING = '';
    private const TRUE_SETTING = 'true';
    private const FALSE_SETTING = 'false';
    private const TEST_HOST_DIRECTORY = '/projects/myapp';
    private const UNSUPPORTED_ENVIRONMENT = 'APP_ENV=staging';
    private const MISSING_EXCEPTION = 'Expected RuntimeException was not thrown.';
    private const ASSIGNMENT = '=';

    /** @var array<string, string|false> */
    private array $originalEnv = [];

    protected function _before(): void
    {
        foreach (self::MANAGED_KEYS as $key) {
            $this->originalEnv[$key] = getenv($key);
        }
    }

    protected function _after(): void
    {
        foreach ($this->originalEnv as $key => $value) {
            if ($value === false) {
                putenv($key);
                unset($_ENV[$key]);
            } else {
                putenv($key . self::ASSIGNMENT . $value);
                $_ENV[$key] = $value;
            }
        }

        Environment::prepare();
    }

    public function testAppEnvIsReadFromEnvironment(): void
    {
        $this->setEnv(
            self::ENVIRONMENT,
            Environment::TEST,
        );

        assertSame(
            'test',
            Environment::appEnv(),
        );
    }

    public function testAppEnvDefaultsToProdWhenNotSet(): void
    {
        $this->unsetEnv(self::ENVIRONMENT);

        assertSame(
            'prod',
            Environment::appEnv(),
        );
    }

    public function testAppEnvDefaultsToProdWhenEmpty(): void
    {
        $this->setEnv(
            self::ENVIRONMENT,
            self::EMPTY_SETTING,
        );

        assertSame(
            'prod',
            Environment::appEnv(),
        );
    }

    public function testInvalidAppEnvThrows(): void
    {
        $this->unsetEnv(self::ENVIRONMENT);
        putenv(self::UNSUPPORTED_ENVIRONMENT);

        try {
            Environment::prepare();
            $this->fail(self::MISSING_EXCEPTION);
        } catch (RuntimeException $e) {
            assertSame(
                'APP_ENV="staging" is invalid. Valid values are "dev", "test", "prod".',
                $e->getMessage(),
            );
        } finally {
            putenv(self::ENVIRONMENT);
        }
    }

    public function testIsDev(): void
    {
        $this->setEnv(
            self::ENVIRONMENT,
            Environment::DEV,
        );

        assertTrue(Environment::isDev());
        assertFalse(Environment::isTest());
        assertFalse(Environment::isProd());
    }

    public function testIsTest(): void
    {
        $this->setEnv(
            self::ENVIRONMENT,
            Environment::TEST,
        );

        assertTrue(Environment::isTest());
        assertFalse(Environment::isDev());
        assertFalse(Environment::isProd());
    }

    public function testIsProd(): void
    {
        $this->setEnv(
            self::ENVIRONMENT,
            Environment::PROD,
        );

        assertTrue(Environment::isProd());
        assertFalse(Environment::isDev());
        assertFalse(Environment::isTest());
    }

    public function testAppDebugDefaultsToFalse(): void
    {
        $this->unsetEnv(self::DEBUG);

        assertFalse(Environment::appDebug());
    }

    public function testAppDebugTrue(): void
    {
        $this->setEnv(
            self::DEBUG,
            self::TRUE_SETTING,
        );

        assertTrue(Environment::appDebug());
    }

    public function testAppDebugFalse(): void
    {
        $this->setEnv(
            self::DEBUG,
            self::FALSE_SETTING,
        );

        assertFalse(Environment::appDebug());
    }

    public function testAppC3DefaultsToFalse(): void
    {
        $this->unsetEnv(self::COVERAGE);

        assertFalse(Environment::appC3());
    }

    public function testAppC3True(): void
    {
        $this->setEnv(
            self::COVERAGE,
            self::TRUE_SETTING,
        );

        assertTrue(Environment::appC3());
    }

    public function testAppHostPathDefaultsToNull(): void
    {
        $this->unsetEnv(self::HOST_PATH);

        assertNull(Environment::appHostPath());
    }

    public function testAppHostPathIsRead(): void
    {
        $this->setEnv(
            self::HOST_PATH,
            self::TEST_HOST_DIRECTORY,
        );

        assertSame(
            '/projects/myapp',
            Environment::appHostPath(),
        );
    }

    public function testAppHostPathEmptyStringTreatedAsNull(): void
    {
        $this->setEnv(
            self::HOST_PATH,
            self::EMPTY_SETTING,
        );

        assertNull(Environment::appHostPath());
    }

    private function setEnv(string $key, string $value): void
    {
        putenv($key . self::ASSIGNMENT . $value);
        $_ENV[$key] = $value;
        Environment::prepare();
    }

    private function unsetEnv(string $key): void
    {
        putenv($key);
        unset($_ENV[$key]);
        Environment::prepare();
    }
}

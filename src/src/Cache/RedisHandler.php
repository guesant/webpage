<?php

declare(strict_types=1);

namespace App\Cache;

use DateInterval;
use Predis\ClientInterface;
use Psr\SimpleCache\CacheInterface;

final class RedisHandler implements CacheInterface
{
    private const DEFAULT_PREFIX = 'unified:cache:';
    private const EXPIRE_IN_SECONDS = 'EX';
    private const ALL_SUFFIXES = '*';
    private const EXPIRED_TTL_SECONDS = 0;
    private const NO_KEYS = 0;

    public function __construct(private ClientInterface $client, private string $prefix = self::DEFAULT_PREFIX) {}

    public function get(string $key, mixed $default = null): mixed
    {
        $value = $this->client->get($this->prefix . $key);
        return $value === null ? $default : unserialize($value);
    }

    public function set(string $key, mixed $value, int|DateInterval|null $ttl = null): bool
    {
        $seconds = $ttl instanceof DateInterval ? (new \DateTimeImmutable())->add($ttl)->getTimestamp() - time() : $ttl;

        if ($seconds !== null && $seconds <= self::EXPIRED_TTL_SECONDS) {
            $this->delete($key);
            return true;
        }

        $args = [
            $this->prefix . $key,
            serialize($value),
        ];

        if ($seconds !== null) {
            $args = [
                ...$args,
                self::EXPIRE_IN_SECONDS,
                $seconds,
            ];
        }

        return $this->client->set(...$args) !== null;
    }

    public function delete(string $key): bool
    {
        return $this->client->del([$this->prefix . $key]) > self::NO_KEYS;
    }

    public function clear(): bool
    {
        $keys = $this->client->keys($this->prefix . self::ALL_SUFFIXES);
        $stringKeys = array_filter(
            $keys,
            static fn(mixed $key): bool => is_string($key),
        );
        return $stringKeys === [] || $this->client->del($stringKeys) >= self::NO_KEYS;
    }

    public function getMultiple(iterable $keys, mixed $default = null): iterable
    {
        $values = [];

        foreach ($keys as $key) {
            $values[$key] = $this->get(
                $key,
                $default,
            );
        }

        return $values;
    }

    public function setMultiple(iterable $values, int|DateInterval|null $ttl = null): bool
    {
        foreach ($values as $key => $value) {
            $this->set(
                (string) $key,
                $value,
                $ttl,
            );
        }

        return true;
    }

    public function deleteMultiple(iterable $keys): bool
    {
        foreach ($keys as $key) {
            $this->delete($key);
        }

        return true;
    }

    public function has(string $key): bool
    {
        return $this->client->exists($this->prefix . $key) > self::NO_KEYS;
    }
}

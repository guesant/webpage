<?php

declare(strict_types=1);

namespace App\Web;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server;
use Yiisoft\Db\Debug\DatabaseCollector;
use Yiisoft\Http\Header;

final class RequestProfiler implements Server\MiddlewareInterface
{
    private const string HEADER = 'Server-Timing';
    private const string SUMMARY = 'php;dur=%.2F, app;dur=%.2F, db;dur=%.2F;desc="%d queries", views;dur=%.2F';
    private const string DETAIL = ', %s;dur=%.2F;desc="%s"';
    private const string REQUEST_START = 'REQUEST_TIME_FLOAT';
    private const int MILLISECONDS_PER_SECOND = 1000;
    private const float ZERO_MS = 0.0;
    private const int MAX_DETAILS = 12;
    private const int NANOSECONDS_PER_MS = 1_000_000;
    private const string QUERIES = 'queries';
    private const string ACTIONS = 'actions';
    private const string TIMESTAMP = 'time';
    private const int INITIAL_COUNT = 0;
    private const string QUERY = 'sql';
    private const string VIEW = 'view';
    private const string SAFE_LABEL = '/[^a-zA-Z0-9_.-]/';
    private const string REPLACEMENT = '_';

    private int $queryCount = self::INITIAL_COUNT;
    private float $database = self::ZERO_MS;
    private float $views = self::ZERO_MS;
    /** @var list<float> */
    private array $viewStarts = [];
    /** @var list<array{float, string, string}> */
    private array $details = [];

    public function __construct(private readonly DatabaseCollector $collector) {}

    public function process(ServerRequestInterface $request, Server\RequestHandlerInterface $handler): ResponseInterface
    {
        $start = self::now();

        try {
            $response = $handler->handle($request);
            // Yii resolves the view lazily and caches the stream on first access.
            $response->getBody();
            $this->collectQueries();
            $appDuration = self::now() - $start;
            $requestStart = $request->getServerParams()[self::REQUEST_START] ?? null;
            $phpDuration = is_float($requestStart)
                ? (microtime(true) - $requestStart) * self::MILLISECONDS_PER_SECOND
                : $appDuration;
            $timing = sprintf(
                self::SUMMARY,
                $phpDuration,
                $appDuration,
                $this->database,
                $this->queryCount,
                $this->views,
            );
            rsort($this->details);

            foreach (array_slice(
                $this->details,
                self::INITIAL_COUNT,
                self::MAX_DETAILS,
            ) as [$duration, $metric, $label]) {
                $timing .= sprintf(
                    self::DETAIL,
                    $metric,
                    $duration,
                    $label,
                );
            }

            return $response->withHeader(
                self::HEADER,
                $timing,
            );
        } finally {
            $this->details = [];
            $this->viewStarts = [];
            $this->queryCount = self::INITIAL_COUNT;
            $this->database = self::ZERO_MS;
            $this->views = self::ZERO_MS;
        }
    }

    private function collectQueries(): void
    {
        // Keep SQL and bindings in the official collector, never in Server-Timing.
        /** @var array<string, array{actions: list<array{time: float}>}> $commands */
        $commands = $this->collector->getCollected()[self::QUERIES] ?? [];

        foreach ($commands as $command) {
            $times = array_column(
                $command[self::ACTIONS],
                self::TIMESTAMP,
            );
            $end = array_pop($times);
            $start = array_shift($times);

            if ($start === null || $end === null) {
                continue;
            }

            $elapsed = ($end - $start) * self::MILLISECONDS_PER_SECOND;
            $this->database += $elapsed;
            ++$this->queryCount;
            $this->details[] = [
                $elapsed,
                self::QUERY,
                self::QUERY . $this->queryCount,
            ];
        }
    }

    public function startView(): void
    {
        $this->viewStarts[] = self::now();
    }

    public function finishView(string $file): void
    {
        $start = array_pop($this->viewStarts);

        if ($start === null) {
            return;
        }

        $elapsed = self::now() - $start;

        if ($this->viewStarts === []) {
            $this->views += $elapsed;
        }

        $label = preg_replace(
            self::SAFE_LABEL,
            self::REPLACEMENT,
            basename($file),
        );
        $this->details[] = [
            $elapsed,
            self::VIEW,
            $label ?? self::VIEW,
        ];
    }

    private static function now(): float
    {
        return hrtime(true) / self::NANOSECONDS_PER_MS;
    }
}

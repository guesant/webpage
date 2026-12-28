<?php

declare(strict_types=1);

namespace App\Web\OperationalMode;

use App\I18n\LocaleRegistry;
use App\Web\Admin\AdminRoute;
use App\Web\Portal\Locale;
use App\Web\ResponsePolicy;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Yiisoft\Http\Header;
use Yiisoft\Http\Status;

final readonly class ModeMiddleware implements MiddlewareInterface
{
    private const RETRY_AFTER_SECONDS = 3600;
    private const ROBOTS_HEADER = 'X-Robots-Tag';
    private const CRAWLER_POLICY = 'noindex, nofollow';
    private const MAINTENANCE_CACHE_POLICY = 'no-store, max-age=0';
    private const MAINTENANCE_FLAG = 'APP_MAINTENANCE';
    private const MAINTENANCE_NOTICE = 'APP_MAINTENANCE_MESSAGE';
    private const LOCKDOWN_FLAG = 'APP_LOCKDOWN';
    private const LOCKDOWN_NOTICE = 'APP_LOCKDOWN_MESSAGE';
    private const ENABLED = '1';
    private const IDENTITY_PROVIDER_ROOT = '/dex';
    private const IDENTITY_PROVIDER_SUBTREE = self::IDENTITY_PROVIDER_ROOT . '/';
    private const DOCUMENT_ENCODING = 'UTF-8';
    private const UNAVAILABLE_PAGE = <<<'HTML'
        <!doctype html><html lang="%1$s"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>%2$s</title><body style="font:16px/1.5 system-ui,sans-serif;max-width:42rem;margin:12vh auto;padding:0 1.5rem;color:#202124"><main><h1>%2$s</h1><p>%3$s</p></main></body></html>
        HTML;

    public function __construct(
        private ResponseFactoryInterface $responses,
        private Locale $locale,
    ) {}

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        [$mode, $messages] = $this->mode();
        $path = $request->getUri()->getPath();

        if ($mode === Mode::Lockdown) {
            return $this->screen(
                $this->locale->translate('operational.lockdown_title'),
                $messages[$this->locale->language()] ?? $this->locale->translate('operational.lockdown_message'),
                $this->locale->language(),
            );
        }

        if ($mode === Mode::Maintenance && !$this->isAdminPath($path)) {
            return $this->screen(
                $this->locale->translate('operational.maintenance_title'),
                $messages[$this->locale->language()] ?? $this->locale->translate('operational.maintenance_message'),
                $this->locale->language(),
            );
        }

        return $handler->handle($request);
    }

    /** @return array{Mode, array<string, string>} */
    private function mode(): array
    {
        $mode = Mode::Normal;
        $messages = [];
        $modeFile = Mode::stateFile();

        if (is_file($modeFile)) {
            $contents = file_get_contents($modeFile);
            $saved = is_string($contents) ? json_decode(
                $contents,
                true,
            ) : null;
            $name = is_array($saved) ? ($saved[Mode::FIELD] ?? null) : null;
            $stored = is_string($name) ? Mode::tryFrom($name) : null;
            // Normal operation requires removing the file. Fail closed on malformed state.
            if (is_array($saved) && ($stored === Mode::Maintenance || $stored === Mode::Lockdown)) {
                $mode = $stored;
                $messages = Mode::localizedMessages(
                    $saved[Mode::MESSAGES] ?? null,
                    $this->locale->supportedLocales(),
                );
            } else {
                $mode = Mode::Lockdown;
            }
        }

        if (getenv(self::LOCKDOWN_FLAG) === self::ENABLED) {
            return [
                Mode::Lockdown,
                $this->environmentMessage(self::LOCKDOWN_NOTICE),
            ];
        }

        if ($mode === Mode::Normal && getenv(self::MAINTENANCE_FLAG) === self::ENABLED) {
            return [
                Mode::Maintenance,
                $this->environmentMessage(self::MAINTENANCE_NOTICE),
            ];
        }

        return [
            $mode,
            $messages,
        ];
    }

    /** @return array<string, string> */
    private function environmentMessage(string $name): array
    {
        $message = getenv($name);
        return is_string($message) && $message !== Mode::NO_MESSAGE ? [LocaleRegistry::DEFAULT => $message] : [];
    }

    private function isAdminPath(string $path): bool
    {
        return AdminRoute::contains($path)
            || $path === self::IDENTITY_PROVIDER_ROOT || str_starts_with(
                $path,
                self::IDENTITY_PROVIDER_SUBTREE,
            );
    }

    private function screen(string $title, string $message, string $locale): ResponseInterface
    {
        $escape = static fn(string $text): string => htmlspecialchars(
            $text,
            ENT_QUOTES | ENT_SUBSTITUTE,
            self::DOCUMENT_ENCODING,
        );
        $html = sprintf(
            self::UNAVAILABLE_PAGE,
            $escape($locale),
            $escape($title),
            nl2br(
                $escape($message),
                false,
            ),
        );

        $response = $this->responses->createResponse(Status::SERVICE_UNAVAILABLE)
            ->withHeader(
                Header::CONTENT_TYPE,
                ResponsePolicy::HTML,
            )
            ->withHeader(
                Header::CACHE_CONTROL,
                self::MAINTENANCE_CACHE_POLICY,
            )
            ->withHeader(
                Header::RETRY_AFTER,
                (string) self::RETRY_AFTER_SECONDS,
            )
            ->withHeader(
                self::ROBOTS_HEADER,
                self::CRAWLER_POLICY,
            );
        $response->getBody()->write($html);

        return $response;
    }
}

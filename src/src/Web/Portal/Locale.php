<?php

declare(strict_types=1);

namespace App\Web\Portal;

use App\I18n\LocaleRegistry;
use App\Web\Admin\AdminRoute;
use IntlDateFormatter;
use NumberFormatter;
use Yiisoft\Html\Html;
use Yiisoft\I18n\LocaleProvider;
use Yiisoft\Router\CurrentRoute;
use Yiisoft\Router\UrlGeneratorInterface;
use Yiisoft\Translator\TranslatorInterface;

final readonly class Locale
{
    private const NO_QUERY = '';
    private const UNNAMED_ROUTE = '';
    private const MESSAGE_NAMESPACE_SEPARATOR = '.';
    private const MISSING_MESSAGE = 'errors.message_unavailable';
    private const ARCHIVE_MONTH_FORMAT = 'LLLL y';
    private const NO_DATE = '';
    private const EDITORIAL_TIME_ZONE = 'UTC';

    public function __construct(
        private CurrentRoute $route,
        private LocaleProvider $provider,
        private LocaleRegistry $registry,
        private TranslatorInterface $translator,
        private UrlGeneratorInterface $urlGenerator,
    ) {}

    public function language(): string
    {
        return $this->provider->get()->asString();
    }

    public function urlLanguage(): string
    {
        return $this->registry->urlId($this->language());
    }

    public function direction(): string
    {
        return $this->registry->metadata($this->language())[LocaleRegistry::TEXT_DIRECTION];
    }

    /** @return list<string> */
    public function supportedLocales(): array
    {
        return $this->registry->supported();
    }

    /** @return array<string, array{code: string, nativeName: string, url: string, label: string}> */
    public function languageOptions(): array
    {
        $options = [];

        foreach ($this->registry->supported() as $language) {
            $metadata = $this->registry->metadata($language);
            $options[$language] = [
                LocaleRegistry::DISPLAY_CODE => $metadata[LocaleRegistry::DISPLAY_CODE],
                LocaleRegistry::NATIVE_NAME => $metadata[LocaleRegistry::NATIVE_NAME],
                LocaleRegistry::URL_ID => $metadata[LocaleRegistry::URL_ID],
                LocaleRegistry::LABEL_MESSAGE => $metadata[LocaleRegistry::LABEL_MESSAGE],
            ];
        }

        return $options;
    }

    public function urlId(string $language): string
    {
        return $this->registry->urlId($language);
    }

    public function adminTranslationPath(string $slug, string $language): string
    {
        return $this->adminPath(
            AdminRoute::POSTS_TRANSLATION,
            [
                AdminRoute::POST_SLUG => $slug,
                AdminRoute::TRANSLATION_LANGUAGE => $this->urlId($language),
            ],
        );
    }

    /** @param array<string, scalar> $arguments */
    public function adminPath(string $routeName, array $arguments = []): string
    {
        $path = $this->urlGenerator->generate(
            $routeName,
            $arguments,
        );
        $uri = $this->route->getUri();
        parse_str(
            $uri?->getQuery() ?? self::NO_QUERY,
            $query,
        );
        $locale = $query[LocaleRegistry::PREFERENCE_KEY] ?? null;

        if (!is_string($locale) || $this->registry->normalize($locale) === null) {
            return $path;
        }

        return PortalRoute::withQuery(
            $path,
            http_build_query([LocaleRegistry::PREFERENCE_KEY => $this->registry->normalize($locale)]),
        );
    }

    public function adminLanguagePath(string $language): string
    {
        $uri = $this->route->getUri();
        $query = [];
        parse_str(
            $uri?->getQuery() ?? self::NO_QUERY,
            $query,
        );
        $query[LocaleRegistry::PREFERENCE_KEY] = $this->registry->normalize($language) ?? $this->language();
        $path = $uri?->getPath() ?: AdminRoute::PREFIX;
        return PortalRoute::withQuery(
            $path,
            http_build_query($query),
        );
    }

    public function routeName(): string
    {
        $name = $this->route->getName() ?? self::UNNAMED_ROUTE;

        foreach ($this->registry->supported() as $tag) {
            $prefix = $tag . PortalRoute::NAME_SEPARATOR;

            if (str_starts_with(
                $name,
                $prefix,
            )) {
                return substr(
                    $name,
                    strlen($prefix),
                );
            }
        }

        return $name;
    }

    public function path(string $path): string
    {
        return $this->pathFor(
            $this->language(),
            $path,
        );
    }

    public function pathFor(string $language, string $path): string
    {
        $normalized = $this->registry->normalize($language) ?? $this->language();
        $parsedPath = parse_url(
            $path,
            PHP_URL_PATH,
        );
        $parsedQuery = parse_url(
            $path,
            PHP_URL_QUERY,
        );
        $path = is_string($parsedPath) && $parsedPath !== PortalRoute::NO_PREFIX ? $parsedPath : PortalRoute::ROOT;
        $query = [];

        if (is_string($parsedQuery) && $parsedQuery !== self::NO_QUERY) {
            parse_str(
                $parsedQuery,
                $query,
            );
        }

        [$route, $arguments] = PortalRoute::resolve($path);
        $name = $normalized . PortalRoute::NAME_SEPARATOR . $route;

        if ($route === PortalRoute::Home->value) {
            $home = rtrim(
                $this->urlGenerator->generate($name),
                PortalRoute::ROOT,
            ) . PortalRoute::ROOT;
            return PortalRoute::withQuery(
                $home,
                http_build_query($query),
            );
        }

        return $this->urlGenerator->generate(
            $name,
            $arguments,
            $query,
        );
    }

    public function alternatePath(string $language): string
    {
        $uri = $this->route->getUri();
        $path = $uri?->getPath() ?: PortalRoute::ROOT;
        $current = $this->registry->localeFromPath($path);

        if ($current !== null) {
            $path = substr(
                $path,
                strlen(PortalRoute::ROOT . $current),
            );
        }

        $path = PortalRoute::ROOT . ltrim(
            $path,
            PortalRoute::ROOT,
        );
        $route = PortalRoute::tryFrom($this->routeName());

        if ($route !== null && $route !== PortalRoute::Post && $route !== PortalRoute::PostWithoutSlash) {
            $path = $route->pattern();
        }

        $query = $uri?->getQuery() ?? self::NO_QUERY;
        $normalized = $this->registry->normalize($language) ?? $this->language();

        try {
            return $this->pathFor(
                $normalized,
                PortalRoute::withQuery(
                    $path,
                    $query,
                ),
            );
        } catch (\InvalidArgumentException) {
            return $this->pathFor(
                $normalized,
                PortalRoute::ROOT,
            );
        }
    }

    public function text(string $message, array $parameters = [], string $category = LocaleRegistry::MESSAGE_CATEGORY): string
    {
        return Html::encode($this->translate(
            $message,
            $parameters,
            $category,
        ));
    }

    public function translate(string $message, array $parameters = [], string $category = LocaleRegistry::MESSAGE_CATEGORY): string
    {
        $translation = $this->translator->translate(
            $message,
            $parameters,
            $category,
            $this->language(),
        );

        if ($translation !== $message || $category !== LocaleRegistry::MESSAGE_CATEGORY || !str_contains(
            $message,
            self::MESSAGE_NAMESPACE_SEPARATOR,
        )) {
            return $translation;
        }

        return $this->translator->translate(
            self::MISSING_MESSAGE,
            [],
            LocaleRegistry::MESSAGE_CATEGORY,
            $this->language(),
        );
    }

    public function date(?string $value): string
    {
        return $this->formatDate(
            $value,
            IntlDateFormatter::LONG,
        );
    }

    public function monthYear(?string $value): string
    {
        return $this->formatDate(
            $value,
            IntlDateFormatter::NONE,
            self::ARCHIVE_MONTH_FORMAT,
        );
    }

    public function number(int|float $value): string
    {
        $formatter = new NumberFormatter(
            $this->language(),
            NumberFormatter::DECIMAL,
        );
        $formatted = $formatter->format($value);
        return $formatted === false ? (string) $value : $formatted;
    }

    private function formatDate(?string $value, int $dateType, ?string $pattern = null): string
    {
        if ($value === null || $value === self::NO_DATE) {
            return self::NO_DATE;
        }

        $date = date_create_immutable(
            $value,
            new \DateTimeZone(self::EDITORIAL_TIME_ZONE),
        );

        if ($date === false) {
            return $value;
        }

        $formatter = new IntlDateFormatter(
            $this->language(),
            $dateType,
            IntlDateFormatter::NONE,
            self::EDITORIAL_TIME_ZONE,
            IntlDateFormatter::GREGORIAN,
            $pattern,
        );
        return (string) $formatter->format($date);
    }
}

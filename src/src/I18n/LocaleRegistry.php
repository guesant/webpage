<?php

declare(strict_types=1);

namespace App\I18n;

use Psr\Http\Message\ServerRequestInterface;
use Yiisoft\Http\Header;
use Yiisoft\I18n\Locale;

/**
 * The single registry for interface locales and their public URL identifiers.
 */
final class LocaleRegistry
{
    public const PREFERENCE_KEY = 'locale';
    private const LEGACY_TAG_SEPARATOR = '_';
    private const TAG_SEPARATOR = '-';
    private const PATH_SEPARATOR = '/';
    private const PATH_PARTS = 2;
    private const FIRST_PART = 0;
    private const NO_SEGMENT = '';

    // HTTP language ranges use descending quality, then request order.
    private const RANGE_SEPARATOR = ',';
    private const PARAMETER_SEPARATOR = ';';
    private const WILDCARD = '*';
    private const QUALITY_PATTERN = '/^q\s*=\s*(0(?:\.\d+)?|1(?:\.0+)?)$/';
    private const DEFAULT_QUALITY = 1.0;
    private const UNACCEPTABLE_QUALITY = 0.0;
    private const RANGE_TAG = 'tag';
    private const RANGE_QUALITY = 'quality';
    private const RANGE_POSITION = 'position';
    private const COOKIE_SEPARATOR = ';';
    private const COOKIE_ASSIGNMENT = '=';
    private const COOKIE_PAIR_SIZE = 2;

    public const MESSAGE_CATEGORY = 'app';
    public const DEFAULT = 'en-US';
    public const FALLBACK = 'en-US';

    public const URL_ID = 'url';
    private const ALIASES = [
        'en' => 'en-US',
        'pt' => 'pt-BR',
    ];
    public const DISPLAY_CODE = 'code';
    public const NATIVE_NAME = 'nativeName';
    public const TEXT_DIRECTION = 'direction';
    public const LABEL_MESSAGE = 'label';

    /** @var array<string, array{code: string, nativeName: string, direction: string, label: string}> */
    private const LOCALES = [
        'en-US' => [
            self::DISPLAY_CODE => 'EN',
            self::NATIVE_NAME => 'English',
            self::TEXT_DIRECTION => 'ltr',
            self::LABEL_MESSAGE => 'language.english',
        ],
        'pt-BR' => [
            self::DISPLAY_CODE => 'PT-BR',
            self::NATIVE_NAME => 'Português (Brasil)',
            self::TEXT_DIRECTION => 'ltr',
            self::LABEL_MESSAGE => 'language.portuguese_brazil',
        ],
    ];

    /**
     * @param array<string, array{code: string, nativeName: string, direction: string, label: string}> $locales
     * @param array<string, string> $aliases
     */
    public function __construct(
        array $locales = self::LOCALES,
        array $aliases = self::ALIASES,
    ) {
        foreach ($locales as $tag => $metadata) {
            $key = strtolower($tag);
            $canonical = (new Locale($key))->asString();
            $this->locales[$canonical] = $metadata;
            $this->tags[$key] = $canonical;
        }

        foreach ($aliases as $alias => $target) {
            if (isset($this->locales[$target])) {
                $this->tags[strtolower($alias)] ??= $target;
            }
        }
    }

    /** @var array<string, array{code: string, nativeName: string, direction: string, label: string}> */
    private array $locales = [];

    /** @var array<string, string> */
    private array $tags = [];

    /** @return list<string> */
    public function supported(): array
    {
        return array_keys($this->locales);
    }

    /** @return array{url: string, code: string, nativeName: string, direction: string, label: string} */
    public function metadata(string $locale): array
    {
        $tag = $this->normalize($locale) ?? self::DEFAULT;
        return [self::URL_ID => $tag] + $this->locales[$tag];
    }

    public function normalize(string $locale): ?string
    {
        $value = strtolower(str_replace(
            self::LEGACY_TAG_SEPARATOR,
            self::TAG_SEPARATOR,
            $locale,
        ));
        return $this->tags[$value] ?? null;
    }

    public function urlId(string $locale): string
    {
        return $this->metadata($locale)[self::URL_ID];
    }

    public function localeFromPath(string $path): ?string
    {
        return $this->normalize($this->firstSegment($path));
    }

    private function firstSegment(string $path): string
    {
        if (!str_starts_with(
            $path,
            self::PATH_SEPARATOR,
        )) {
            return self::NO_SEGMENT;
        }

        $relative = substr(
            $path,
            strlen(self::PATH_SEPARATOR),
        );
        return explode(
            self::PATH_SEPARATOR,
            $relative,
            self::PATH_PARTS,
        )[self::FIRST_PART];
    }

    public function canonicalPath(string $path): string
    {
        $segment = $this->firstSegment($path);
        $locale = $this->normalize($segment);

        if ($locale === null || $locale === $segment) {
            return $path;
        }

        return self::PATH_SEPARATOR . $locale . substr(
            $path,
            strlen(self::PATH_SEPARATOR . $segment),
        );
    }

    public function resolve(ServerRequestInterface $request, ?string $userPreference = null): string
    {
        $pathLocale = $this->localeFromPath($request->getUri()->getPath());

        if ($pathLocale !== null) {
            return $pathLocale;
        }

        $queryLocale = $request->getQueryParams()[self::PREFERENCE_KEY] ?? null;
        $normalizedQuery = is_string($queryLocale) ? $this->normalize($queryLocale) : null;

        if ($normalizedQuery !== null) {
            return $normalizedQuery;
        }

        $normalizedPreference = $userPreference === null ? null : $this->normalize($userPreference);

        if ($normalizedPreference !== null) {
            return $normalizedPreference;
        }

        $cookieLocale = $this->cookie(
            $request->getHeaderLine(Header::COOKIE),
            self::PREFERENCE_KEY,
        );
        $normalizedCookie = $cookieLocale === null ? null : $this->normalize($cookieLocale);

        if ($normalizedCookie !== null) {
            return $normalizedCookie;
        }

        foreach ($this->acceptLanguage($request->getHeaderLine(Header::ACCEPT_LANGUAGE)) as $candidate) {
            $normalized = $this->normalize($candidate);

            if ($normalized !== null) {
                return $normalized;
            }
        }

        return self::DEFAULT;
    }

    /** @return list<string> */
    private function acceptLanguage(string $header): array
    {
        $languages = [];
        $wildcard = null;

        foreach (explode(
            self::RANGE_SEPARATOR,
            $header,
        ) as $position => $item) {
            $parts = array_map(
                trim(...),
                explode(
                    self::PARAMETER_SEPARATOR,
                    strtolower($item),
                ),
            );
            $tag = array_shift($parts);
            $quality = self::DEFAULT_QUALITY;

            foreach ($parts as $parameter) {
                if (preg_match(
                    self::QUALITY_PATTERN,
                    $parameter,
                    $matches,
                )) {
                    [, $weight] = $matches;
                    $quality = (float) $weight;
                }
            }

            if ($tag === self::WILDCARD) {
                $wildcard = [
                    self::RANGE_QUALITY => $quality,
                    self::RANGE_POSITION => $position,
                ];

                continue;
            }

            $languages[] = [
                self::RANGE_TAG => $tag,
                self::RANGE_QUALITY => $quality,
                self::RANGE_POSITION => $position,
            ];
        }

        if ($wildcard !== null) {
            $explicit = array_map(
                $this->normalize(...),
                array_column(
                    $languages,
                    self::RANGE_TAG,
                ),
            );

            foreach ($this->supported() as $supported) {
                if (!in_array(
                    $supported,
                    $explicit,
                    true,
                )) {
                    $languages[] = [self::RANGE_TAG => $supported] + $wildcard;
                }
            }
        }

        usort(
            $languages,
            static function (array $left, array $right): int {
                $quality = $right[self::RANGE_QUALITY] <=> $left[self::RANGE_QUALITY];
                return $quality ?: $left[self::RANGE_POSITION] <=> $right[self::RANGE_POSITION];
            },
        );

        $accepted = array_filter(
            $languages,
            static fn(array $language): bool => $language[self::RANGE_QUALITY] > self::UNACCEPTABLE_QUALITY,
        );

        return array_column(
            $accepted,
            self::RANGE_TAG,
        );
    }

    private function cookie(string $header, string $name): ?string
    {
        foreach (explode(
            self::COOKIE_SEPARATOR,
            $header,
        ) as $part) {
            [$key, $value] = array_pad(
                explode(
                    self::COOKIE_ASSIGNMENT,
                    trim($part),
                    self::COOKIE_PAIR_SIZE,
                ),
                self::COOKIE_PAIR_SIZE,
                null,
            );

            if ($key === $name && is_string($value)) {
                return urldecode($value);
            }
        }

        return null;
    }
}

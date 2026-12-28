<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\I18n\LocaleRegistry;
use Codeception\Test\Unit;
use HttpSoft\Message\ServerRequest;

use function PHPUnit\Framework\assertSame;

final class LocaleRegistryTest extends Unit
{
    public function testNormalizesRegisteredLocalesAndUrlAliases(): void
    {
        $registry = new LocaleRegistry();

        $normalizationCases = [
            [
                'en',
                'en-US',
            ],
            [
                'EN_us',
                'en-US',
            ],
            [
                'pt-br',
                'pt-BR',
            ],
            [
                'fr-FR',
                null,
            ],
        ];

        foreach ($normalizationCases as [$inputLocale, $expectedLocale]) {
            assertSame(
                $expectedLocale,
                $registry->normalize($inputLocale),
            );
        }

        $regionalPortuguese = 'pt-BR';
        assertSame(
            'pt-BR',
            $registry->urlId($regionalPortuguese),
        );
    }

    public function testConfiguredTagsAndAliases(): void
    {
        $english = 'en-US';
        $metadata = (new LocaleRegistry())->metadata($english);
        unset($metadata[LocaleRegistry::URL_ID]);
        $locales = [
            'ZH-hant-tw' => $metadata,
            'es-419' => $metadata,
            'fr' => $metadata,
        ];
        $aliases = [
            'zh' => 'zh-Hant-TW',
            'ES' => 'es-419',
        ];
        $registry = new LocaleRegistry(
            $locales,
            $aliases,
        );

        $expectedTags = [
            'zh-Hant-TW',
            'es-419',
            'fr',
        ];
        assertSame(
            $expectedTags,
            $registry->supported(),
        );
        $examples = [
            'ZH-hANT-tw' => 'zh-Hant-TW',
            'Zh' => 'zh-Hant-TW',
            'es' => 'es-419',
            'ES-419' => 'es-419',
            'FR' => 'fr',
        ];
        $root = '/';
        $profile = '/me';

        foreach ($examples as $input => $tag) {
            assertSame(
                $tag,
                $registry->normalize($input),
            );
            $path = $registry->canonicalPath($root . $input . $profile);
            assertSame(
                $root . $tag . $profile,
                $path,
            );
            assertSame(
                $path,
                $registry->canonicalPath($path),
            );
        }

        $invalid = [
            'fr-CA',
            'zh--TW',
            'es-41',
            'admin',
            'health',
            'assets',
            'france',
        ];

        foreach ($invalid as $segment) {
            assertSame(
                null,
                $registry->normalize($segment),
            );
            assertSame(
                $root . $segment,
                $registry->canonicalPath($root . $segment),
            );
        }
    }

    public function testResolvesUrlBeforeCookieAndAcceptLanguage(): void
    {
        $registry = new LocaleRegistry();
        $request = new ServerRequest(
            uri: '/pt-BR/sobre',
            headers: [
                'Cookie' => 'locale=en-US',
                'Accept-Language' => 'en-US,en;q=0.8',
            ],
        );

        assertSame(
            'pt-BR',
            $registry->resolve($request),
        );
    }

    public function testResolvesCookieThenAcceptLanguageThenDefault(): void
    {
        $registry = new LocaleRegistry();

        assertSame(
            'pt-BR',
            $registry->resolve(new ServerRequest(
                uri: '/admin',
                headers: [
                    'Cookie' => 'locale=pt-BR',
                ],
            )),
        );
        assertSame(
            'pt-BR',
            $registry->resolve(new ServerRequest(
                uri: '/admin',
                headers: [
                    'Accept-Language' => 'pt-BR, en-US;q=0.5',
                ],
            )),
        );
        assertSame(
            'en-US',
            $registry->resolve(new ServerRequest(uri: '/admin')),
        );
    }

    public function testNegotiatesRegionalAcceptLanguageTagsAndQualityParameters(): void
    {
        $registry = new LocaleRegistry();

        assertSame(
            'en-US',
            $registry->resolve(new ServerRequest(
                uri: '/admin',
                headers: [
                    'Accept-Language' => 'fr-FR; q=0.9, en-GB; q=0.8',
                ],
            )),
        );
        assertSame(
            'pt-BR',
            $registry->resolve(new ServerRequest(
                uri: '/admin',
                headers: [
                    'Accept-Language' => 'en;q=0, *;q=0.8',
                ],
            )),
        );
        assertSame(
            'en-US',
            $registry->resolve(new ServerRequest(
                uri: '/admin',
                headers: [
                    'Accept-Language' => 'en-US;q=0, pt-PT;q=0.7',
                ],
            )),
        );
    }

    public function testUsesValidatedLocaleQueryBeforeCookieForUnprefixedRoutes(): void
    {
        $registry = new LocaleRegistry();

        assertSame(
            'pt-BR',
            $registry->resolve(new ServerRequest(
                uri: '/admin',
                queryParams: ['locale' => 'pt-BR'],
                headers: [
                    'Cookie' => 'locale=en-US',
                ],
            )),
        );
        assertSame(
            'en-US',
            $registry->resolve(new ServerRequest(
                uri: '/en-US/',
                queryParams: ['locale' => 'pt-BR'],
            )),
        );
    }

    public function testUsesAuthenticatedPreferenceAfterExplicitRequestLocale(): void
    {
        $registry = new LocaleRegistry();

        $preferredPortuguese = 'pt-BR';
        $preferredEnglish = 'en-US';
        assertSame(
            'pt-BR',
            $registry->resolve(
                new ServerRequest(uri: '/admin'),
                $preferredPortuguese,
            ),
        );
        assertSame(
            'en-US',
            $registry->resolve(
                new ServerRequest(
                    uri: '/admin',
                    headers: [
                        'Cookie' => 'locale=pt-BR',
                    ],
                ),
                $preferredEnglish,
            ),
        );
        assertSame(
            'en-US',
            $registry->resolve(
                new ServerRequest(uri: '/en-US/admin'),
                $preferredPortuguese,
            ),
        );
    }
}

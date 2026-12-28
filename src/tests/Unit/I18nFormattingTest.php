<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use Codeception\Test\Unit;
use App\I18n\PseudoLocalizer;
use App\Web\Portal\Blog\Markdown;
use IntlDateFormatter;
use Yiisoft\Translator\IntlMessageFormatter;

use function PHPUnit\Framework\assertSame;
use function PHPUnit\Framework\assertStringContainsString;
use function PHPUnit\Framework\assertStringNotContainsString;

final class I18nFormattingTest extends Unit
{
    private const PORTUGUESE = 'pt-BR';
    private const ENGLISH = 'en-US';
    private const APPLICATION_CATEGORY = 'app';
    private const MISSING_KEY = 'probe.missing';
    private const FALLBACK_KEY = 'probe.partial';
    private const STORAGE_TIME_ZONE = 'UTC';
    private const PROJECT_DEPTH = 2;
    private const MESSAGES_DIRECTORY = __DIR__ . '/../../config/common/messages';

    public function testFallbackResolvesTheRegionalCatalogThroughTheBaseLanguage(): void
    {
        $source = new \Yiisoft\Translator\Message\Php\MessageSource(self::MESSAGES_DIRECTORY);
        $unsupportedLocale = 'fr-FR';
        $translator = new \Yiisoft\Translator\Translator(
            $unsupportedLocale,
            \App\I18n\LocaleRegistry::FALLBACK,
        );
        $translator->addCategorySources(new \Yiisoft\Translator\CategorySource(
            self::APPLICATION_CATEGORY,
            $source,
            new IntlMessageFormatter(),
        ));

        $notFoundKey = 'errors.not_found';
        assertSame(
            'Page not found',
            $translator->translate($notFoundKey),
        );
    }

    public function testMissingInterfaceKeyUsesLocalizedPublicMessage(): void
    {
        $runner = new \Yiisoft\Yii\Runner\Http\HttpApplicationRunner(
            rootPath: dirname(
                __DIR__,
                self::PROJECT_DEPTH,
            ),
            environment: \App\Environment::appEnv(),
        );
        $container = $runner->getContainer();
        $locale = $container->get(\App\Web\Portal\Locale::class);
        $provider = $container->get(\Yiisoft\I18n\LocaleProvider::class);
        $provider->set(new \Yiisoft\I18n\Locale(self::PORTUGUESE));
        assertSame(
            'Mensagem indisponível.',
            $locale->translate(self::MISSING_KEY),
        );
        $directoryPrefix = '/fallback-';
        $uniqueSuffixBytes = 8;
        $ownerOnly = 0700;
        $baseLanguage = '/en';
        $catalogFile = '/app.php';
        $partialCatalog = "<?php return ['probe.partial' => 'English fallback'];";
        $directory = sys_get_temp_dir() . $directoryPrefix . bin2hex(random_bytes($uniqueSuffixBytes));
        $baseDirectory = $directory . $baseLanguage;
        $catalogPath = $baseDirectory . $catalogFile;
        mkdir(
            $baseDirectory,
            $ownerOnly,
            true,
        );

        try {
            file_put_contents(
                $catalogPath,
                $partialCatalog,
            );
            $translator = new \Yiisoft\Translator\Translator(
                self::PORTUGUESE,
                \App\I18n\LocaleRegistry::FALLBACK,
                eventDispatcher: $container->get(\Psr\EventDispatcher\EventDispatcherInterface::class),
            );
            $source = new \Yiisoft\Translator\Message\Php\MessageSource($directory);
            $translator->addCategorySources(new \Yiisoft\Translator\CategorySource(
                self::APPLICATION_CATEGORY,
                $source,
                new IntlMessageFormatter(),
            ));
            assertSame(
                'English fallback',
                $translator->translate(self::FALLBACK_KEY),
            );
        } finally {
            unlink($catalogPath);
            rmdir($baseDirectory);
            rmdir($directory);
        }

        $provider->set(new \Yiisoft\I18n\Locale(self::ENGLISH));
        assertSame(
            'Message unavailable.',
            $locale->translate(self::MISSING_KEY),
        );
    }

    public function testIcuPluralizationUsesTheActiveLocale(): void
    {
        $formatter = new IntlMessageFormatter();
        $message = '{count, plural, =0 {No articles} one {# article} other {# articles}}';

        $pluralCases = [
            [
                ['count' => 0],
                'No articles',
            ],
            [
                ['count' => 1],
                '1 article',
            ],
            [
                ['count' => 2],
                '2 articles',
            ],
        ];

        foreach ($pluralCases as [$parameters, $expectedText]) {
            assertSame(
                $expectedText,
                $formatter->format(
                    $message,
                    $parameters,
                    self::ENGLISH,
                ),
            );
        }
    }

    public function testIntlDateFormattingUsesTheLocaleWithoutChangingStorage(): void
    {
        $storageDate = '2026-12-22';
        $storageFormat = 'Y-m-d';
        $date = new \DateTimeImmutable(
            $storageDate,
            new \DateTimeZone(self::STORAGE_TIME_ZONE),
        );
        $formatter = new IntlDateFormatter(
            self::PORTUGUESE,
            IntlDateFormatter::LONG,
            IntlDateFormatter::NONE,
            self::STORAGE_TIME_ZONE,
        );

        assertSame(
            '22 de dezembro de 2026',
            $formatter->format($date),
        );
        assertSame(
            '2026-12-22',
            $date->format($storageFormat),
        );
    }

    public function testEditorialHtmlIsSanitizedBeforePresentation(): void
    {
        $unsafeMarkup = '<p>Olá</p><script>alert(1)</script><a href="javascript:alert(1)">Link</a>';
        $html = (new Markdown())->sanitizeHtml($unsafeMarkup);

        assertSame(
            '<p>Olá</p><a>Link</a>',
            $html,
        );
        assertStringNotContainsString(
            '<script',
            $html,
        );
        assertStringNotContainsString(
            'javascript:',
            $html,
        );
    }

    public function testIntlNumberFormattingUsesTheLocale(): void
    {
        $decimalSample = 1234.5;
        $english = new \NumberFormatter(
            self::ENGLISH,
            \NumberFormatter::DECIMAL,
        );
        $portuguese = new \NumberFormatter(
            self::PORTUGUESE,
            \NumberFormatter::DECIMAL,
        );

        assertSame(
            '1,234.5',
            $english->format($decimalSample),
        );
        assertSame(
            '1.234,5',
            $portuguese->format($decimalSample),
        );
    }

    public function testPseudoLocalizationPreservesParametersAndIcuSyntax(): void
    {
        $pluralWithTitle = '{count, plural, one {# article} other {# articles}} for {title}';
        $message = (new PseudoLocalizer())->transform($pluralWithTitle);

        assertStringContainsString(
            '{count, plural, one {# ',
            $message,
        );
        assertStringContainsString(
            '{title}',
            $message,
        );
        assertStringContainsString(
            '~~~',
            $message,
        );
    }
}

<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Blog\PostInputValidator;
use App\I18n\LocaleRegistry;
use Codeception\Test\Unit;
use Yiisoft\Translator\CategorySource;
use Yiisoft\Translator\IntlMessageFormatter;
use Yiisoft\Translator\Message\Php\MessageSource;
use Yiisoft\Translator\Translator;
use Yiisoft\Validator\Validator;

use function dirname;
use function PHPUnit\Framework\assertSame;

final class PostInputValidatorTest extends Unit
{
    public function testUsesSemanticMessagesThroughTheApplicationTranslator(): void
    {
        $requestedLocale = 'pt-BR';
        $fallbackLocale = 'en-US';
        $applicationCategory = 'app';
        $projectRootDepth = 2;
        $catalogDirectory = '/config/common/messages';
        $translator = new Translator(
            locale: $requestedLocale,
            fallbackLocale: $fallbackLocale,
            defaultCategory: $applicationCategory,
        );
        $translator->addCategorySources(new CategorySource(
            $applicationCategory,
            new MessageSource(dirname(
                __DIR__,
                $projectRootDepth,
            ) . $catalogDirectory),
            new IntlMessageFormatter(),
        ));
        $validator = new PostInputValidator(
            new Validator(
                translator: $translator,
                translationCategory: $applicationCategory,
                messageFormatter: new IntlMessageFormatter(),
            ),
            new LocaleRegistry(),
        );

        $valid = [
            'slug' => 'valid-slug',
            'title' => 'Título',
            'summary' => 'Resumo',
            'body_markdown' => 'Conteúdo',
            'category' => '',
            'locale' => 'pt-BR',
            'status' => 'draft',
            'published_at' => '',
            'scheduled_at' => '',
        ];
        $invalidSlug = ['slug' => 'Bad Slug'];
        $missingPublicationDate = ['status' => 'published'];

        assertSame(
            'Use letras minúsculas, números e hífens no slug.',
            $validator->validate($invalidSlug + $valid),
        );
        assertSame(
            null,
            $validator->validate($valid),
        );
        assertSame(
            'Informe uma data de publicação válida.',
            $validator->validate($missingPublicationDate + $valid),
        );
    }
}

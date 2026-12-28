<?php

declare(strict_types=1);

use App\I18n\LocaleRegistry;
use Yiisoft\Definitions\ArrayDefinition;
use Yiisoft\Definitions\DynamicReference;
use Yiisoft\Definitions\Reference;
use Yiisoft\Translator\Message\Php\MessageSource;
use Yiisoft\TranslatorExtractor\CategorySource;
use Yiisoft\TranslatorExtractor\Extractor;

return [
    Extractor::class => [
        ArrayDefinition::CONSTRUCTOR => [[
            DynamicReference::to([
                ArrayDefinition::CLASS_NAME => CategorySource::class,
                ArrayDefinition::CONSTRUCTOR => [
                    LocaleRegistry::MESSAGE_CATEGORY,
                    Reference::to(MessageSource::class),
                    Reference::to(MessageSource::class),
                ],
            ]),
        ]],
    ],
];

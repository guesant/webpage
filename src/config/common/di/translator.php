<?php

declare(strict_types=1);

use App\I18n\LocaleRegistry;
use App\Shared\SiteIdentity;
use Yiisoft\Definitions\ArrayDefinition;
use Yiisoft\Definitions\Reference;
use Yiisoft\I18n\Locale;
use Yiisoft\I18n\LocaleProvider;
use Yiisoft\Translator\CategorySource;
use Yiisoft\Translator\IntlMessageFormatter;
use Yiisoft\Translator\Message\Php\MessageSource;
use Yiisoft\Translator\TranslatorInterface;
use Yiisoft\Validator\Validator;
use Yiisoft\Validator\ValidatorInterface;

/** @var array{application: array{identity: array{name: string, domain: string, organization: string, author: string, githubLabel: string, githubUrl: string, resumeUrl: string}}} $params */

$catalogDirectory = '/messages';

return [
    LocaleRegistry::class => [ArrayDefinition::CLASS_NAME => LocaleRegistry::class],
    LocaleProvider::class => [
        ArrayDefinition::CLASS_NAME => LocaleProvider::class,
        ArrayDefinition::CONSTRUCTOR => [new Locale(LocaleRegistry::DEFAULT)],
    ],
    SiteIdentity::class => [
        ArrayDefinition::CLASS_NAME => SiteIdentity::class,
        ArrayDefinition::CONSTRUCTOR => $params[SiteIdentity::APPLICATION_SECTION][SiteIdentity::IDENTITY_SECTION],
    ],
    MessageSource::class => [
        ArrayDefinition::CLASS_NAME => MessageSource::class,
        ArrayDefinition::CONSTRUCTOR => [dirname(__DIR__) . $catalogDirectory],
    ],
    'translation.app' => [
        'definition' => static fn(MessageSource $source) => new CategorySource(
            LocaleRegistry::MESSAGE_CATEGORY,
            $source,
            new IntlMessageFormatter(),
        ),
        'tags' => ['translation.categorySource'],
    ],
    ValidatorInterface::class => [
        ArrayDefinition::CLASS_NAME => Validator::class,
        ArrayDefinition::CONSTRUCTOR => [
            'translator' => Reference::to(TranslatorInterface::class),
            'translationCategory' => LocaleRegistry::MESSAGE_CATEGORY,
            'messageFormatter' => new IntlMessageFormatter(),
            'messageFormatterLocale' => LocaleRegistry::DEFAULT,
        ],
    ],
];

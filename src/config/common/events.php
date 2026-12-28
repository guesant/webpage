<?php

declare(strict_types=1);

use App\Environment;
use App\Web\RequestProfiler;
use Yiisoft\View\Event\WebView\BeforeRender;
use Yiisoft\View\Event\WebView\AfterRender;
use App\I18n\LocaleRegistry;
use Psr\Log\LoggerInterface;
use Yiisoft\Translator\Event\MissingTranslationEvent;

$listeners = [
    MissingTranslationEvent::class => [
        static function (MissingTranslationEvent $event, LoggerInterface $logger, LocaleRegistry $registry): void {
            if ($event->getCategory() === LocaleRegistry::MESSAGE_CATEGORY && in_array(
                $event->getLanguage(),
                $registry->supported(),
                true,
            )) {
                $missingTranslation = 'Missing interface translation';
                $localeField = 'locale';
                $categoryField = 'category';
                $messageIdField = 'id';
                $logger->warning(
                    $missingTranslation,
                    [
                        $localeField => $event->getLanguage(),
                        $categoryField => $event->getCategory(),
                        $messageIdField => $event->getMessage(),
                    ],
                );
            }
        },
    ],
];

if (Environment::isDev() && Environment::appDebug()) {
    $listeners[BeforeRender::class][] = static function (BeforeRender $event, RequestProfiler $profiler): void {
        $profiler->startView();
    };
    $listeners[AfterRender::class][] = static function (AfterRender $event, RequestProfiler $profiler): void {
        $profiler->finishView($event->getFile());
    };
}

return $listeners;

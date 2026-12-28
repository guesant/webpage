<?php

declare(strict_types=1);

use App\Web\Portal\Blog\Feed;
use App\Web\Portal\Blog\Portal;
use App\Web\Portal\HomePage\Action;
use App\Web\Portal\PortalRoute;
use App\Web\Portal\Profile\Action as ProfileAction;
use Psr\Http\Message\ResponseInterface;
use Yiisoft\Router\Group;
use Yiisoft\Router\Route;
use Yiisoft\Yii\View\Renderer\WebViewRenderer;

$designTemplate = '/src/Web/Portal/DesignGuide/template';
$projectLevels = 3;

return static fn(string $language, string $prefix = PortalRoute::NO_PREFIX, string $namePrefix = PortalRoute::NO_PREFIX): Group => Group::create($prefix)->namePrefix($namePrefix)->routes(
    Route::get($prefix === PortalRoute::NO_PREFIX ? PortalRoute::ROOT : PortalRoute::OPTIONAL_ROOT)->action(Action::class)->name(PortalRoute::Home->value),
    Route::get(PortalRoute::Profile->pattern($language))->action([
        ProfileAction::class,
        'me',
    ])->name(PortalRoute::Profile->value),
    Route::get(PortalRoute::Resume->pattern($language))->action([
        ProfileAction::class,
        'resume',
    ])->name(PortalRoute::Resume->value),
    Route::get(PortalRoute::DesignGuide->pattern($language))->action(
        static fn(WebViewRenderer $renderer): ResponseInterface => $renderer->render(
            dirname(
                __DIR__,
                $projectLevels,
            ) . $designTemplate,
        ),
    )->name(PortalRoute::DesignGuide->value),
    Route::get(PortalRoute::Feed->pattern($language))->action(Feed::class)->name(PortalRoute::Feed->value),
    Route::get(PortalRoute::Follow->pattern($language))->action([
        Portal::class,
        'follow',
    ])->name(PortalRoute::Follow->value),
    Route::get(PortalRoute::Atom->pattern($language))->action([
        Feed::class,
        'atom',
    ])->name(PortalRoute::Atom->value),
    Route::get(PortalRoute::Json->pattern($language))->action([
        Feed::class,
        'json',
    ])->name(PortalRoute::Json->value),
    Route::get(PortalRoute::PostsFeed->pattern($language))->action(Feed::class)->name(PortalRoute::PostsFeed->value),
    Route::get(PortalRoute::Index->pattern($language))->action([
        Portal::class,
        'index',
    ])->name(PortalRoute::Index->value),
    Route::get(PortalRoute::IndexWithoutSlash->pattern($language))->action([
        Portal::class,
        'index',
    ])->name(PortalRoute::IndexWithoutSlash->value),
    Route::get(PortalRoute::FirstPage->pattern($language))->action([
        Portal::class,
        'index',
    ])->name(PortalRoute::FirstPage->value),
    Route::get(PortalRoute::Post->pattern($language))->action([
        Portal::class,
        'show',
    ])->name(PortalRoute::Post->value),
    Route::get(PortalRoute::PostWithoutSlash->pattern($language))->action([
        Portal::class,
        'show',
    ])->name(PortalRoute::PostWithoutSlash->value),
);

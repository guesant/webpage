<?php

declare(strict_types=1);

use App\I18n\LocaleRegistry;
use App\Web\Admin\AdminAccess;
use App\Web\Admin\AdminRoute;
use App\Web\Admin\Blog\Admin;
use App\Web\Admin\CategoryAdmin;
use App\Web\Admin\Dashboard\Action as Dashboard;
use App\Web\Admin\OidcLogin;
use App\Web\Admin\OperationalMode;
use Yiisoft\Http\Method;
use Yiisoft\Router\Group;
use Yiisoft\Router\Route;

$formMethods = [
    Method::GET,
    Method::POST,
];
$languageAlternation = '|';
$patternDelimiter = '/';
$registry = new LocaleRegistry();
$languagePattern = implode(
    $languageAlternation,
    array_map(
        static fn(string $locale): string => preg_quote(
            $registry->urlId($locale),
            $patternDelimiter,
        ),
        $registry->supported(),
    ),
);

$loginPath = '/auth/login';
$logoutPath = '/auth/logout';
$groupIndex = '';
$trailingSlash = '/';
$modePath = '/operational-mode';
$categoriesPath = '/categories';
$postsPath = '/posts';
$createPath = '/new';
$postPattern = '/{slug:[a-z0-9-]+}';
$editSuffix = '/edit';
$translationPattern = '/translation/{language:%s}';
$deleteSuffix = '/delete';

return Group::create(AdminRoute::PREFIX)->routes(
    Route::get($loginPath)->action([
        OidcLogin::class,
        'start',
    ])->name(AdminRoute::LOGIN),
    Route::get(AdminRoute::CALLBACK_SUFFIX)->action([
        OidcLogin::class,
        'callback',
    ])->name(AdminRoute::CALLBACK),
    Group::create()->middleware(AdminAccess::class)->routes(
        Route::get($groupIndex)->action(Dashboard::class)->name(AdminRoute::DASHBOARD),
        Route::get($trailingSlash)->action(Dashboard::class)->name(AdminRoute::DASHBOARD_TRAILING_SLASH),
        Route::post($logoutPath)->action([
            OidcLogin::class,
            'logout',
        ])->name(AdminRoute::LOGOUT),
        Route::methods(
            $formMethods,
            $modePath,
        )->action([
            OperationalMode::class,
            'index',
        ])->name(AdminRoute::OPERATIONAL_MODE),
        Route::methods(
            $formMethods,
            $categoriesPath,
        )->action([
            CategoryAdmin::class,
            'index',
        ])->name(AdminRoute::CATEGORIES),
        Group::create($postsPath)->routes(
            Route::get($groupIndex)->action([
                Admin::class,
                'index',
            ])->name(AdminRoute::POSTS),
            Route::methods(
                $formMethods,
                $createPath,
            )->action([
                Admin::class,
                'create',
            ])->name(AdminRoute::POSTS_CREATE),
            Route::methods(
                $formMethods,
                $postPattern . $editSuffix,
            )
                ->action([
                    Admin::class,
                    'edit',
                ])->name(AdminRoute::POSTS_EDIT),
            Route::methods(
                $formMethods,
                $postPattern . sprintf(
                    $translationPattern,
                    $languagePattern,
                ),
            )
                ->action([
                    Admin::class,
                    'translate',
                ])->name(AdminRoute::POSTS_TRANSLATION),
            Route::post($postPattern . $deleteSuffix)->action([
                Admin::class,
                'delete',
            ])->name(AdminRoute::POSTS_DELETE),
        ),
    ),
);

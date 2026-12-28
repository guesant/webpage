<?php

declare(strict_types=1);

use App\Environment;
use App\I18n\LocaleRegistry;
use App\Web\Portal\Locale;
use App\Web\Portal\PortalRoute;
use App\Web\ResponsePolicy;
use Yiisoft\Http\Header;
use Yiisoft\Http\Status;
use Yiisoft\Router\Route;

$panelFile = '/environments/dev/panel.php';
$portalFile = '/routes/portal.php';
$adminFile = '/routes/admin.php';
$portal = require __DIR__ . $portalFile;
$registry = new LocaleRegistry();
$localizedGroups = [];

foreach ($registry->supported() as $language) {
    $localizedGroups[] = $portal(
        $language,
        PortalRoute::ROOT . $registry->urlId($language),
        $language . PortalRoute::NAME_SEPARATOR,
    );
}

return [
    ...(Environment::isDev() && Environment::appDebug() ? [require dirname(__DIR__) . $panelFile] : []),
    Route::get(PortalRoute::ROOT)->action(
        static function (Psr\Http\Message\ResponseFactoryInterface $responses, Psr\Http\Message\ServerRequestInterface $request, Locale $locale): Psr\Http\Message\ResponseInterface {
            $query = $request->getUri()->getQuery();
            return $responses->createResponse(Status::FOUND)
                ->withHeader(
                    Header::LOCATION,
                    PortalRoute::withQuery(
                        $locale->path(PortalRoute::ROOT),
                        $query,
                    ),
                )
                ->withHeader(
                    Header::CACHE_CONTROL,
                    ResponsePolicy::PRIVATE_NO_STORE,
                );
        },
    ),
    ...$localizedGroups,
    require __DIR__ . $adminFile,
];

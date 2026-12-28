<?php

declare(strict_types=1);

use Yiisoft\Http\Header;
use App\Web\ResponsePolicy;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Yiisoft\Router\Route;

$panelPath = '/debug';
return Route::get($panelPath)->action(static function (ResponseFactoryInterface $factory): ResponseInterface {
    $response = $factory->createResponse()->withHeader(
        Header::CONTENT_TYPE,
        ResponsePolicy::HTML,
    );
    $page = <<<'HTML'
        <!doctype html>
        <html lang="en">
        <head>
            <meta charset="utf-8">
            <title>Yii Dev Panel</title>
            <script>
                window.YiiDevPanelWidget = {config: {containerId: "root", options: {
                    modules: {toolbar: false},
                    router: {basename: "", useHashRouter: true},
                    backend: {baseUrl: location.origin, usePreferredUrl: true},
                    env: "development"
                }}};
                // The panel selects the latest request asynchronously on first load.
                if (!location.hash) location.replace("#/debug" + location.search);
                // Wait for the selected entry before opening its database tab.
                const initial = new URLSearchParams(location.search);
                const database = "Yiisoft\\Db\\Debug\\DatabaseCollector";
                const collector = initial.get("collector") || database;
                const observer = new MutationObserver(() => {
                    const query = new URLSearchParams(location.hash.split("?")[1]);

                    if (!query.has("debugEntry")) return;
                    observer.disconnect();

                    if (query.has("collector")) return;
                    query.set("collector", collector);
                    location.replace("#/debug?" + query);
                });
                observer.observe(document.documentElement, {subtree: true, childList: true});
            </script>
            <script type="module" src="/_yii/bundle.js"></script>
        </head>
        <body><div id="root"></div></body>
        </html>
        HTML;
    $response->getBody()->write($page);
    return $response;
});

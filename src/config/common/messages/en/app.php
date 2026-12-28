<?php

declare(strict_types=1);

// Yii resolves a regional fallback through its base language.
$catalogPath = '/%s/app.php';
return require dirname(__DIR__) . sprintf(
    $catalogPath,
    App\I18n\LocaleRegistry::FALLBACK,
);

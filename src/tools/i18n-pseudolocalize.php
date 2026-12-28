<?php

declare(strict_types=1);

use App\I18n\PseudoLocalizer;

use App\I18n\LocaleRegistry;

const COMPOSER_LOADER = '/../vendor/autoload.php';
const MESSAGES_DIRECTORY = '/../config/common/messages/';
const MESSAGE_CATALOG = '/app.php';
const CATALOG_HEADER = "<?php\n\nreturn [\n";
const CATALOG_ENTRY = "%s => %s,\n";
const CATALOG_FOOTER = "];\n";

require __DIR__ . COMPOSER_LOADER;

$catalog = require __DIR__ . MESSAGES_DIRECTORY . LocaleRegistry::FALLBACK . MESSAGE_CATALOG;
$localizer = new PseudoLocalizer();

echo CATALOG_HEADER;

foreach ($catalog as $key => $message) {
    printf(CATALOG_ENTRY, var_export($key, true), var_export($localizer->transform((string) $message), true));
}

echo CATALOG_FOOTER;

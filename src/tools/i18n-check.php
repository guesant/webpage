<?php

declare(strict_types=1);

use App\Web\Admin\AdminRoute;
use App\Web\Portal\PortalRoute;

const CHECK_FAILED = 1;
const DEPENDENCIES_UNAVAILABLE = 2;
const NUMERIC_ARGUMENTS = ['count', 'number', 'total'];
const EXAMPLE_PLURAL_COUNT = 2;
const FIRST_CAPTURE = 1;
const SECOND_CAPTURE = 2;
const FIRST_LINE = 1;
const SOURCE_START = 0;
const FIRST_BYTE = 0;
const QUOTE_WIDTH = 1;
const SINGLE_QUOTE = "'";
const SINGLE_QUOTE_ESCAPES = ['\\\\' => '\\', "\\'" => "'"];
const LINE_BREAK = "\n";
const AUTOLOAD_PATH = '/vendor/autoload.php';
const CATALOG_ROOT = '/config/common/messages/';
const CATALOG_FILE = '/app.php';
const SOURCE_TREE = '/src';
const CONTENT_TREE = '/src/Content';
const VIEW_TREE = '/src/Web/';
const PUBLIC_TREE = '/public';
const PHP_EXTENSION = 'php';
const JAVASCRIPT_EXTENSION = 'js';
const MESSAGE_DELIMITER = '.';
const EMPTY_TEXT = '';
const DATE_ARGUMENT = 'date';
const EXAMPLE_TEXT = 'value';
const MISSING_DEPENDENCIES = "Install Composer dependencies before checking translation catalogs.\n";
const INVALID_CATALOG = " must return an array.\n";
const MISSING_MESSAGE = "Missing or empty semantic message %s in %s.\n";
const INCONSISTENT_PARAMETERS = "ICU parameters differ for %s between %s and %s.\n";
const INVALID_ICU = "Invalid ICU message %s in %s: %s.\n";
const UNFORMATTABLE_ICU = "ICU message parameters cannot be formatted for %s in %s.\n";
const NON_SEMANTIC_ID = "Non-semantic translation identifier %s in %s.\n";
const MISSING_CATALOG_ID = "Translation identifier %s is absent from %s (%s).\n";
const UNKNOWN_MESSAGE = "Semantic translation identifier %s is absent from both catalogs in %s:%d.\n";
const HARDCODED_NODE = "Potential hardcoded view text in %s:%d: %s\n";
const HARDCODED_ATTRIBUTE = "Potential hardcoded localized attribute in %s:%d: %s\n";
const HARDCODED_JAVASCRIPT = "Potential hardcoded JavaScript user message in %s:%d: %s\n";
const ICU_ARGUMENT_PATTERN = '/\{([A-Za-z][A-Za-z0-9_]*)\s*(?:,|})/';
const BLOCK_KEY_PATTERN = '/[\'"]([a-z][a-z0-9_]*(?:\.[a-z0-9_]+)+)[\'"]\s*=>/';
const MESSAGE_CALL_PATTERN = '/->(?:translate|text)\(\s*[\'"]([^\'"]+)[\'"]/';
const SEMANTIC_ID_PATTERN = '/^[a-z][a-z0-9_]*\.[a-z0-9_]+$/';
const HTML_TEXT_PATTERN = '/>([^<]+)</u';
const LETTER_PATTERN = '/\p{L}/u';
const LOCALIZED_ATTRIBUTE_PATTERN = '/\b(?:alt|aria-description|aria-label|aria-valuetext|aria-roledescription|placeholder|title)\s*=\s*([\'\"])(.*?)\1/u';
const JS_MESSAGE_PATTERN = <<<'REGEX'
/(?:\b(?:alert|confirm|prompt|setCustomValidity)\s*\(\s*
  |\.(?:textContent|innerText|title|placeholder|ariaLabel|alt)\s*=\s*
  |\.setAttribute\(\s*['"](?:title|placeholder|aria-label|aria-description|alt)['"]\s*,\s*
)(['"`])((?:\\.|(?!\1).)*?)\1/sx
REGEX;
const DESIGN_EXAMPLES = [
    'surface: canvas;' => 'technical design-token example',
];

$root = dirname(__DIR__);
$autoload = $root . AUTOLOAD_PATH;

if (!is_file($autoload)) {
    fwrite(STDERR, MISSING_DEPENDENCIES);
    exit(DEPENDENCIES_UNAVAILABLE);
}

require $autoload;

$locales = (new App\I18n\LocaleRegistry())->supported();
$referenceLocale = App\I18n\LocaleRegistry::FALLBACK;
$catalogs = [];

foreach ($locales as $locale) {
    $path = $root . CATALOG_ROOT . $locale . CATALOG_FILE;
    $messages = require $path;

    if (!is_array($messages)) {
        fwrite(STDERR, $path . INVALID_CATALOG);
        exit(CHECK_FAILED);
    }

    $catalogs[$locale] = $messages;
}

$status = 0;
$semanticKeys = [];

foreach ($catalogs as $messages) {
    $semanticKeys = array_merge(
        $semanticKeys,
        array_filter(array_keys($messages), static fn(string $key): bool => str_contains($key, MESSAGE_DELIMITER)),
    );
}

$semanticKeys = array_unique($semanticKeys);

foreach ($semanticKeys as $key) {
    foreach ($catalogs as $locale => $messages) {
        if (!isset($messages[$key]) || trim((string) $messages[$key]) === EMPTY_TEXT || $messages[$key] === $key) {
            fwrite(STDERR, sprintf(MISSING_MESSAGE, $key, $locale));

            $status = CHECK_FAILED;
        }
    }

    $parameters = [];

    foreach ($catalogs as $locale => $messages) {
        preg_match_all(ICU_ARGUMENT_PATTERN, (string) ($messages[$key] ?? EMPTY_TEXT), $matches);
        $parameters[$locale] = array_values(array_unique($matches[FIRST_CAPTURE] ?? []));
    }

    foreach ($parameters as $locale => $localeParameters) {
        if ($localeParameters !== ($parameters[$referenceLocale] ?? [])) {
            fwrite(STDERR, sprintf(
                INCONSISTENT_PARAMETERS,
                $key,
                $referenceLocale,
                $locale,
            ));
            $status = CHECK_FAILED;
        }
    }

    foreach ($catalogs as $locale => $messages) {
        $message = (string) ($messages[$key] ?? EMPTY_TEXT);

        $formatter = new MessageFormatter($locale, $message);

        if ($formatter->getErrorCode() !== U_ZERO_ERROR) {
            fwrite(STDERR, sprintf(INVALID_ICU, $key, $locale, $formatter->getErrorMessage()));

            $status = CHECK_FAILED;

            continue;
        }

        $formatParameters = [];

        foreach ($parameters[$locale] ?? [] as $parameter) {
            $formatParameters[$parameter] = match (true) {
                $parameter === DATE_ARGUMENT => time(),
                in_array($parameter, NUMERIC_ARGUMENTS, true) => EXAMPLE_PLURAL_COUNT,
                default => EXAMPLE_TEXT,
            };
        }

        if ($formatter->format($formatParameters) === false) {
            fwrite(STDERR, sprintf(UNFORMATTABLE_ICU, $key, $locale));

            $status = CHECK_FAILED;
        }
    }
}

$sourceFiles = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . SOURCE_TREE));
$catalogPrefixes = array_values(array_unique(array_map(
    static fn(string $key): string => (string) strtok($key, MESSAGE_DELIMITER),
    array_keys($catalogs[$referenceLocale]),
)));
$technicalIdentifiers = [
    PortalRoute::Feed->value,
    PortalRoute::Follow->value,
    PortalRoute::Index->value,
    PortalRoute::Post->value,
    AdminRoute::LOGIN,
    AdminRoute::CALLBACK,
    AdminRoute::LOGOUT,
];
$contentBlockKeys = [];
$contentSourceFiles = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . CONTENT_TREE));

foreach ($contentSourceFiles as $file) {
    if (!$file->isFile() || $file->getExtension() !== PHP_EXTENSION) {
        continue;
    }

    $contents = file_get_contents($file->getPathname());

    if (!is_string($contents)) {
        continue;
    }

    preg_match_all(BLOCK_KEY_PATTERN, $contents, $matches);
    $contentBlockKeys = array_merge($contentBlockKeys, $matches[FIRST_CAPTURE] ?? []);
}

$contentBlockKeys = array_unique($contentBlockKeys);

foreach ($sourceFiles as $file) {
    if (!$file->isFile() || $file->getExtension() !== PHP_EXTENSION) {
        continue;
    }

    $path = $file->getPathname();
    $contents = file_get_contents($path);

    if (!is_string($contents)) {
        continue;
    }

    preg_match_all(MESSAGE_CALL_PATTERN, $contents, $matches);

    foreach ($matches[FIRST_CAPTURE] ?? [] as $key) {
        if (!str_contains($key, MESSAGE_DELIMITER)) {
            fwrite(STDERR, sprintf(NON_SEMANTIC_ID, $key, $path));

            $status = CHECK_FAILED;
        }

        foreach ($catalogs as $catalogLocale => $catalogMessages) {
            if (!array_key_exists($key, $catalogMessages)) {
                fwrite(STDERR, sprintf(MISSING_CATALOG_ID, $key, $catalogLocale, $path));

                $status = CHECK_FAILED;
            }
        }
    }

    $tokens = PhpToken::tokenize($contents);

    foreach ($tokens as $token) {
        if (!$token->is(T_CONSTANT_ENCAPSED_STRING)) {
            continue;
        }

        $literal = $token->text;
        $value = substr($literal, QUOTE_WIDTH, -QUOTE_WIDTH);
        $value = $literal[FIRST_BYTE] === SINGLE_QUOTE
            ? strtr($value, SINGLE_QUOTE_ESCAPES)
            : stripcslashes($value);

        if (!preg_match(SEMANTIC_ID_PATTERN, $value)
            || !in_array((string) strtok($value, MESSAGE_DELIMITER), $catalogPrefixes, true)
            || in_array($value, $technicalIdentifiers, true)
            || in_array($value, $contentBlockKeys, true)
            || array_key_exists($value, $catalogs[$referenceLocale])
        ) {
            continue;
        }

        $line = $token->line;
        fwrite(STDERR, sprintf(UNKNOWN_MESSAGE, $value, $path, $line));

        $status = CHECK_FAILED;
    }

    if (!str_starts_with($path, $root . VIEW_TREE)) {
        continue;
    }

    foreach ($tokens as $token) {
        if (!$token->is(T_INLINE_HTML)) {
            continue;
        }

        $html = $token->text;
        $line = $token->line;
        preg_match_all(HTML_TEXT_PATTERN, $html, $textNodes, PREG_OFFSET_CAPTURE);

        foreach ($textNodes[FIRST_CAPTURE] ?? [] as [$text, $offset]) {
            $text = trim((string) $text);

            if ($text === EMPTY_TEXT || !preg_match(LETTER_PATTERN, $text) || array_key_exists($text, DESIGN_EXAMPLES)) {
                continue;
            }

            $textLine = $line + substr_count($html, LINE_BREAK, SOURCE_START, (int) $offset);
            fwrite(STDERR, sprintf(HARDCODED_NODE, $path, $textLine, $text));

            $status = CHECK_FAILED;
        }

        preg_match_all(LOCALIZED_ATTRIBUTE_PATTERN, $html, $attributes, PREG_OFFSET_CAPTURE);

        foreach ($attributes[SECOND_CAPTURE] ?? [] as [$value, $offset]) {
            $value = trim((string) $value);

            if ($value === EMPTY_TEXT || !preg_match(LETTER_PATTERN, $value) || array_key_exists($value, DESIGN_EXAMPLES)) {
                continue;
            }

            $attributeLine = $line + substr_count($html, LINE_BREAK, SOURCE_START, (int) $offset);
            fwrite(STDERR, sprintf(HARDCODED_ATTRIBUTE, $path, $attributeLine, $value));

            $status = CHECK_FAILED;
        }
    }
}

$javascriptFiles = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . PUBLIC_TREE));

foreach ($javascriptFiles as $file) {
    if (!$file->isFile() || $file->getExtension() !== JAVASCRIPT_EXTENSION) {
        continue;
    }

    $path = $file->getPathname();
    $contents = file_get_contents($path);

    if (!is_string($contents)) {
        continue;
    }

    preg_match_all(
        JS_MESSAGE_PATTERN,
        $contents,
        $matches,
        PREG_OFFSET_CAPTURE,
    );

    foreach ($matches[SECOND_CAPTURE] ?? [] as $match) {
        [$matchedText, $offset] = $match;
        $text = trim((string) $matchedText);

        if (!preg_match(LETTER_PATTERN, $text)) {
            continue;
        }

        $line = FIRST_LINE + substr_count($contents, LINE_BREAK, SOURCE_START, (int) $offset);
        fwrite(STDERR, sprintf(HARDCODED_JAVASCRIPT, $path, $line, $text));

        $status = CHECK_FAILED;
    }
}

exit($status);

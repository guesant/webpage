<?php

declare(strict_types=1);

use HttpSoft\Message\ServerRequest;
use PhpParser\Node;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitor\NameResolver;
use PhpParser\ParserFactory;
use Yiisoft\Router\Route;

const FIRST_ARGUMENT = 0;
const NO_FINDINGS = 0;
const NO_FILES = 0;
const SINGLE_FINDING = 1;
const FIRST_SOURCE_LINE = 1;
const CASE_PARTS = 2;
const DIAGNOSTIC = "%s:%d: name %s at its semantic owner or use an existing contract\n";
const FINDING_SUMMARY = "%d literal violations\n";
const CONSTANT_VALUE_FIELD = 'value';
const ASSIGNED_EXPRESSION_FIELD = 'expr';
const ARGUMENTS_FIELD = 'args';
const COMPOSER_AUTOLOAD = '/../vendor/autoload.php';
const TRANSLATION_METHODS = ['text', 'translate'];
const LOCALE_RECEIVER = 'locale';
const INSTANCE_VARIABLE = 'this';
const CATALOG_ROOT = '/../config/common/messages/';
const APPLICATION_CATALOG = '/app.php';
const MESSAGE_SEPARATOR = '.';
const CONFIG_ROOT = 'config/';
const TEST_ROOT = 'tests/';
const ROUTE_ACTION_METHOD = 'action';
const ACTION_PAIR_SIZE = 2;
const CLASS_REFERENCE = 'class';
const WEB_NAMESPACE = 'App\\Web\\';
const GENERIC_NAMES = ['value', 'string', 'number', 'data', 'x'];
const REQUEST_FIXTURE_FIELDS = ['uri', 'headers', 'queryParams', 'method', 'parsedBody', 'cookieParams'];
const EXPECTED_METHODS = ['assertSame', 'assertEquals'];
const SELF_TEST_OPTION = "--self-test";
const CASE_DELIMITER = " | ";
const CASE_FILE = "/literal-policy.txt";
const FIXTURE_FILE = "tests/fixture.php";
const PHP_OPEN_TAG = '<?php ';
const PATH_SEPARATOR_BYTE = "\0";
const CASE_NEWLINE = "\n";
const EMPTY_PATH = '';
const EMPTY_INPUT_ERROR = 'Expected a NUL-separated list of PHP files on stdin.';
const EXPECTED_FUNCTIONS = [
        'PHPUnit\Framework\assertSame',
        'PHPUnit\Framework\assertEquals',
        'PHPUnit\Framework\assertStringContainsString',
        'PHPUnit\Framework\assertStringNotContainsString',
    ];

require_once __DIR__ . COMPOSER_AUTOLOAD;

/**
 * Yii's extractor needs literal message IDs. Only registered IDs in the
 * message position are references to the catalog. Parameters remain code.
 */
function referencesMessage(Node $call): bool
{
    if (!$call instanceof Node\Expr\MethodCall || !$call->name instanceof Node\Identifier
        || !in_array($call->name->name, TRANSLATION_METHODS, true)) {
        return false;
    }

    $receiver = $call->var;
    $locale = $receiver instanceof Node\Expr\Variable && $receiver->name === LOCALE_RECEIVER;
    $injected = $receiver instanceof Node\Expr\PropertyFetch
        && $receiver->var instanceof Node\Expr\Variable && $receiver->var->name === INSTANCE_VARIABLE
        && $receiver->name instanceof Node\Identifier && $receiver->name->name === LOCALE_RECEIVER;

    if (!$locale && !$injected) {
        return false;
    }

    $message = $call->args[FIRST_ARGUMENT] ?? null;

    if (!$message instanceof Node\Arg || $message->name !== null || !$message->value instanceof Node\Scalar\String_) {
        return false;
    }

    static $catalog = null;

    if ($catalog === null) {
        $catalog = require __DIR__ . CATALOG_ROOT . \App\I18n\LocaleRegistry::FALLBACK . APPLICATION_CATALOG;
    }

    return isset($catalog[$message->value->value]) && str_contains($message->value->value, MESSAGE_SEPARATOR);
}

/**
 * Yii resolves a deferred [Controller::class, 'method'] action from DI.
 * Only the method identifier occupies a callable declaration position.
 */
function isRouteAction(Node $call, Node $argument, string $file): bool
{
    if (!str_starts_with($file, CONFIG_ROOT) || !$call instanceof Node\Expr\MethodCall
        || !$call->name instanceof Node\Identifier || $call->name->name !== ROUTE_ACTION_METHOD
        || !$call->var instanceof Node\Expr\StaticCall || !$call->var->class instanceof Node\Name\FullyQualified
        || $call->var->class->toString() !== Route::class
        || !$argument instanceof Node\Expr\Array_ || count($argument->items) !== ACTION_PAIR_SIZE) {
        return false;
    }

    [$controller, $method] = $argument->items;
    $isPair = $controller instanceof Node\ArrayItem && $controller->key === null && !$controller->unpack
        && $controller->value instanceof Node\Expr\ClassConstFetch
        && $controller->value->class instanceof Node\Name\FullyQualified
        && $controller->value->name instanceof Node\Identifier && $controller->value->name->name === CLASS_REFERENCE
        && $method instanceof Node\ArrayItem && $method->key === null && !$method->unpack
        && $method->value instanceof Node\Scalar\String_;

    if (!$isPair) {
        return false;
    }

    $class = $controller->value->class->toString();
    $action = $method->value->value;
    return str_starts_with($class, WEB_NAMESPACE) && method_exists($class, $action)
        && (new ReflectionMethod($class, $action))->isPublic();
}

function isScalarDeclaration(Node $expression): bool
{
    if ($expression instanceof Node\Expr\UnaryMinus || $expression instanceof Node\Expr\UnaryPlus) {
        return $expression->expr instanceof Node\Scalar\Int_ || $expression->expr instanceof Node\Scalar\Float_;
    }

    return $expression instanceof Node\Scalar\String_ || $expression instanceof Node\Scalar\Int_
        || $expression instanceof Node\Scalar\Float_;
}

function auditLiteral(Node $node, string $file, bool $definition = false, bool $report = true, bool $topLevel = true, bool $standalone = false): int
{
    if ($node instanceof Node\DeclareItem) {
        return NO_FINDINGS;
    }

    if ($node instanceof Node\Scalar\String_ || $node instanceof Node\Scalar\Int_
        || $node instanceof Node\Scalar\Float_ || $node instanceof Node\InterpolatedStringPart) {
        if ($definition) {
            return NO_FINDINGS;
        }

        if (!$report) {
            return SINGLE_FINDING;
        }

        fprintf(STDERR, DIAGNOSTIC,
            $file, $node->getStartLine(), json_encode($node->value, JSON_INVALID_UTF8_SUBSTITUTE));
        return SINGLE_FINDING;
    }

    $test = str_starts_with($file, TEST_ROOT);
    $count = 0;

    foreach ($node->getSubNodeNames() as $field) {
        $data = match (true) {
            $node instanceof Node\Stmt\EnumCase => $field === ASSIGNED_EXPRESSION_FIELD,
            $node instanceof Node\Const_ => $field === CONSTANT_VALUE_FIELD
                && !in_array(strtolower($node->name->name), GENERIC_NAMES, true),
            $node instanceof Node\Expr\Assign => $standalone && $field === ASSIGNED_EXPRESSION_FIELD
                && $node->var instanceof Node\Expr\Variable && is_string($node->var->name)
                && !in_array(strtolower($node->var->name), GENERIC_NAMES, true)
                && (isScalarDeclaration($node->expr) || ($test && $node->expr instanceof Node\Expr\Array_)),
            $node instanceof Node\Stmt\Return_ => $topLevel && $node->expr instanceof Node\Expr\Array_
                && str_starts_with($file, CONFIG_ROOT),
            $node instanceof Node\Expr\FuncCall => $test && $field === ARGUMENTS_FIELD
                && $node->name instanceof Node\Name\FullyQualified
                && in_array($node->name->toString(), EXPECTED_FUNCTIONS, true),
            $node instanceof Node\Expr\MethodCall && $field === ARGUMENTS_FIELD && referencesMessage($node) => true,
            $node instanceof Node\Expr\MethodCall => $test && $field === ARGUMENTS_FIELD
                && $node->name instanceof Node\Identifier
                && $node->var instanceof Node\Expr\Variable && $node->var->name === INSTANCE_VARIABLE
                && in_array($node->name->name, EXPECTED_METHODS, true),
            $node instanceof Node\Expr\Array_, $node instanceof Node\ArrayItem,
            $node instanceof Node\Expr\UnaryMinus, $node instanceof Node\Expr\UnaryPlus,
            $node instanceof Node\Expr\BinaryOp\Concat => $definition,
            default => false,
        };

        foreach (is_array($node->$field) ? $node->$field : [$node->$field] as $index => $child) {
            if (!$child instanceof Node) {
                continue;
            }

            if ($child instanceof Node\Arg) {
                $declaredArgument = $index === FIRST_ARGUMENT && $child->name === null && !$child->unpack
                    && ($data || isRouteAction($node, $child->value, $file));
                // Named PSR request fields define the independent HTTP input.
                // Calls and comparisons nested in the fixture are still traversed.
                $requestFixture = $test && $node instanceof Node\Expr\New_
                    && $node->class instanceof Node\Name\FullyQualified && $node->class->toString() === ServerRequest::class
                    && $child->name !== null && in_array($child->name->name, REQUEST_FIXTURE_FIELDS, true)
                    && !$child->unpack;
                $count += auditLiteral($child->value, $file, $declaredArgument || $requestFixture, $report, false);

                continue;
            }

            $count += auditLiteral($child, $file, $data, $report, false, $node instanceof Node\Stmt\Expression);
        }
    }

    return $count;
}

const POLICY_BOUNDARIES = [
    ['src/Example.php', 'if (($status = "pending") === $other) {}', 1],
    ['src/Example.php', 'enum State: string { #[Label("hidden")] case Open = "open"; }', 1],
    ['tests/Case.php', 'use HttpSoft\Message\ServerRequest; new ServerRequest(uri: "/docs", headers: ["Accept" => "text/html"]);', 0],
    ['tests/Case.php', 'use HttpSoft\Message\ServerRequest; new ServerRequest(uri: lookup("admin"));', 1],
    ['tests/Case.php', 'use HttpSoft\Message\ServerRequest; new ServerRequest(queryParams: ["debug" => $mode === "dev"]);', 1],
    ['tests/Case.php', 'use HttpSoft\Message\ServerRequest; new ServerRequest(protocol: "1.0");', 1],
    ['src/Service.php', 'use HttpSoft\Message\ServerRequest; new ServerRequest(uri: "/docs");', 1],
    ['tests/Case.php', 'use Other\ServerRequest; new ServerRequest(uri: "/docs");', 1],
    ['config/routes.php', 'use Yiisoft\Router\Route; Route::get($path)->action([App\Web\Portal\Blog\Portal::class, "show"]);', 0],
    ['config/routes.php', 'use Yiisoft\Router\Route; Route::get("/")->action([App\Web\Portal\Blog\Portal::class, "show"]);', 1],
    ['config/routes.php', 'use Yiisoft\Router\Route; Route::get($path)->action(["Page", "show"]);', 2],
    ['config/routes.php', 'use Yiisoft\Router\Route; Route::get($path)->action([App\Web\Portal\Blog\Portal::class, "unknownAction"]);', 1],
    ['config/routes.php', 'use Yiisoft\Router\Route; Route::get($path)->action([App\Web\Portal\Blog\Portal::class, "render"]);', 1],
    ['config/routes.php', 'use Other\Route; Route::get($path)->action([App\Web\Portal\Blog\Portal::class, "show"]);', 1],
    ['src/Page.php', 'use Yiisoft\Router\Route; Route::get($path)->action([App\Web\Portal\Blog\Portal::class, "show"]);', 1],
    ['src/View.php', "\$locale->text('admin.dashboard');", 0],
    ['src/View.php', "\$this->locale->translate('admin.dashboard');", 0],
    ['src/View.php', "\$locale->text('unregistered.message_id');", 1],
    ['src/View.php', "\$locale->text('admin.dashboard', ['count' => 3]);", 2],
    ['src/View.php', "\$other->text('admin.dashboard');", 1],
    ['src/View.php', "return 'admin.dashboard';", 1],
    ['config/params.php', "return ['nested' => ['timeout' => 5]];", 0],
    ['config/params.php', "return ['timeout' => env('TTL')];", 1],
    ['config/params.php', "return ['handler' => static fn() => 403];", 1],
    ['config/params.php', "return ['handler' => static function () { return ['timeout' => 5]; }];", 2],
    ['config/params.php', "class Example { function run() { return ['timeout' => 5]; } }", 2],
    ['src/Service.php', "return ['timeout' => 5];", 2],
    ['src/Service.php', '$this->assertSame(403, $actual);', 1],
    ['tests/Case.php', 'use function PHPUnit\Framework\assertSame as expect; expect(403, $actual);', 0],
    ['tests/Case.php', 'use function Other\assertSame; assertSame(403, $actual);', 1],
    ['tests/Case.php', 'use function PHPUnit\Framework\assertSame; assertSame(403, fetch(7));', 1],
    ['src/Service.php', '$fixture = [42];', 1],
];

$resolver = new NodeTraverser(new NameResolver());
$parser = (new ParserFactory())->createForNewestSupportedVersion();

if (in_array(SELF_TEST_OPTION, $argv, true)) {
    $cases = explode(CASE_NEWLINE, trim(file_get_contents(__DIR__ . CASE_FILE)));
    $expected = [];

    foreach ($cases as $line => $source) {
        if (str_contains($source, CASE_DELIMITER)) {
            [$expected[$line], $cases[$line]] = explode(CASE_DELIMITER, $source, CASE_PARTS);
        }
    }

    foreach ($parser->parse(implode(CASE_NEWLINE, $cases)) as $statement) {
        $line = $statement->getStartLine() - FIRST_SOURCE_LINE;

        if (auditLiteral($statement, FIXTURE_FILE, false, false) !== (int) $expected[$line]) {
            throw new RuntimeException($cases[$line]);
        }

        unset($expected[$line]);
    }

    foreach (POLICY_BOUNDARIES as [$path, $code, $wanted]) {
        $found = 0;

        foreach ($resolver->traverse($parser->parse(PHP_OPEN_TAG . $code)) as $statement) {
            $found += auditLiteral($statement, $path, false, false);
        }

        if ($found !== $wanted) {
            $mismatch = '%s expected %d, found %d in %s';
            throw new RuntimeException(sprintf($mismatch, $path, $wanted, $found, $code));
        }
    }

    exit((int) ($expected !== []));
}

$violations = 0;
$filesChecked = 0;

foreach (explode(PATH_SEPARATOR_BYTE, stream_get_contents(STDIN)) as $file) {
    if ($file === EMPTY_PATH) {
        continue;
    }
    ++$filesChecked;
    $source = file_get_contents($file);

    if ($source === false) {
        $readFailure = "Cannot read %s";
        throw new RuntimeException(sprintf($readFailure, $file));
    }

    foreach ($resolver->traverse($parser->parse($source)) as $statement) {
        $violations += auditLiteral($statement, $file);
    }
}

if ($filesChecked === NO_FILES) {
    throw new RuntimeException(EMPTY_INPUT_ERROR);
}

fprintf(STDERR, FINDING_SUMMARY, $violations);
exit((int) ($violations > NO_FINDINGS));

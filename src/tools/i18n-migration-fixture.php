<?php

declare(strict_types=1);

use Yiisoft\Http\Status;

const ACTION_ARGUMENT = 1;
const USAGE_ERROR = 2;
const SEED_POSTS = 'seed';
const SIMULATE_LEGACY_HTML = 'legacy-html';
const VERIFY_TRANSLATIONS = 'assert';
const ACTIONS = [SEED_POSTS, SIMULATE_LEGACY_HTML, VERIFY_TRANSLATIONS];
const MISSING_ACTION = '';
const USAGE = "Expected seed/legacy-html/assert and POSTGRES_PASSWORD.\n";
const PASSWORD_ENV = 'POSTGRES_PASSWORD';
const HOST_ENV = 'DB_HOST';
const DATABASE_ENV = 'POSTGRES_DB';
const USER_ENV = 'POSTGRES_USER';
const TEST_DATABASE = 'lobby';
const TEST_USER = 'lobby';
const TEST_HOST = 'db';
const POSTGRES_DSN = 'pgsql:host=%s;port=5432;dbname=%s';

const LEGACY_LANGUAGE_FIELD = 'locale';
const ORIGINAL_LANGUAGE = 'pt-BR';
const TRANSLATION_PARENT = 'id';
const LEGACY_POSTS = [
    [
        'public_id' => 'i18n-migration-test-original',
        'slug' => 'i18n-migration-test-original',
        'locale' => 'pt-BR',
        'title' => 'Título legado',
        'summary' => 'Resumo legado',
        'category' => 'Tecnologia',
        'body' => 'Conteúdo legado',
        'published_at' => '2020-01-02',
    ],
    [
        'public_id' => 'i18n-migration-test-scheduled',
        'slug' => 'i18n-migration-test-scheduled',
        'locale' => 'en',
        'title' => 'Scheduled legacy title',
        'summary' => 'Scheduled summary',
        'category' => 'Technology',
        'body' => 'Scheduled body',
        'published_at' => '2099-01-02',
    ],
];
const EXISTING_TRANSLATION = [
    'locale' => 'en',
    'title' => 'Existing English copy',
    'summary' => 'Existing English summary',
    'category' => 'Technology',
    'body' => 'Existing English body',
];
const INSERT_ORIGINAL = 'INSERT INTO post (public_id, slug, title, summary, body_markdown, language, published_at, updated_at, category) '
    . 'VALUES (:public_id, :slug, :title, :summary, :body, :locale, :published_at, CURRENT_DATE, :category) RETURNING id';
const INSERT_EXISTING_TRANSLATION = 'INSERT INTO post_translation (post_id, language, title, summary, category, body_markdown, updated_at) '
    . 'VALUES (:id, :locale, :title, :summary, :category, :body, CURRENT_DATE)';

const RENAME_BODY_COLUMN = 'ALTER TABLE post_translation RENAME COLUMN body_markdown TO body_html';
const WRITE_LEGACY_BODY = "UPDATE post_translation SET body_html = ? WHERE slug = 'i18n-migration-test-original' AND locale = 'pt-BR'";
const READ_LEGACY_BODY = "SELECT body_markdown FROM post_translation WHERE legacy_html AND locale = 'pt-BR' AND slug = 'i18n-migration-test-original'";
const REMOVE_TEST_POSTS = "DELETE FROM post WHERE public_id LIKE 'i18n-migration-test-%'";
const AUTOLOAD = '/../vendor/autoload.php';
const TEST_BOOTSTRAP = '/../tests/bootstrap.php';
const CLEAN_HTML = '<p><strong>Conteúdo legado</strong></p>';
const EXPECTED_EMPHASIS = '<strong>Conteúdo legado</strong>';
const UNSAFE_ATTRIBUTE = 'onclick="alert(1)"';
const DRAFT_COPY = 'Existing English copy';
const ORIGINAL_TITLE = 'Título legado';
const PORTUGUESE_LISTING = '/pt-BR/publicacoes/';
const ENGLISH_LISTING = '/en-US/posts/';
const PRESERVATION_FAILURE = 'Legacy editorial migration did not preserve the expected translation data.';
const SANITIZATION_FAILURE = 'Legacy HTML formatting or sanitization failed.';
const RENDER_FAILURE = 'Legacy article rendering failed.';
const LISTING_FAILURE = 'Legacy article missing from the localized listing.';
const DRAFT_EXPOSED = 'Legacy draft is publicly accessible.';

const UNSAFE_HTML = '<p><strong onclick="alert(1)">Conteúdo legado</strong></p>';

const QUERY_FIELD = 'sql';
const EXPECTED_FIELD = 'expected';
const PRESERVATION_CASES = [
    [
        QUERY_FIELD => "SELECT t.title, t.summary, t.body_markdown, t.locale, t.status, t.published_at, t.scheduled_at, c.name FROM post_translation t LEFT JOIN category_translation c ON c.category_id = t.category_id AND c.locale = t.locale WHERE t.locale = 'pt-BR' AND t.slug = 'i18n-migration-test-original'",
        EXPECTED_FIELD => ['Título legado', 'Resumo legado', UNSAFE_HTML, 'pt-BR', 'published', '2020-01-02', null, 'Tecnologia'],
    ],
    [
        QUERY_FIELD => "SELECT t.title, t.summary, t.body_markdown, t.locale, t.status, t.published_at, t.scheduled_at, c.name FROM post_translation t LEFT JOIN category_translation c ON c.category_id = t.category_id AND c.locale = t.locale WHERE t.locale = 'en-US' AND t.slug = 'i18n-migration-test-original'",
        EXPECTED_FIELD => ['Existing English copy', 'Existing English summary', 'Existing English body', 'en-US', 'draft', null, null, 'Technology'],
    ],
    [
        QUERY_FIELD => "SELECT t.title, t.locale, t.status, t.published_at, t.scheduled_at, c.name FROM post_translation t LEFT JOIN category_translation c ON c.category_id = t.category_id AND c.locale = t.locale WHERE t.slug = 'i18n-migration-test-scheduled'",
        EXPECTED_FIELD => ['Scheduled legacy title', 'en-US', 'scheduled', null, '2099-01-02', 'Technology'],
    ],
];

$action = $argv[ACTION_ARGUMENT] ?? MISSING_ACTION;
$password = getenv(PASSWORD_ENV);

if (!in_array($action, ACTIONS, true) || $password === false) {
    fwrite(STDERR, USAGE);
    exit(USAGE_ERROR);
}

$pdo = new PDO(
    sprintf(POSTGRES_DSN, getenv(HOST_ENV) ?: TEST_HOST, getenv(DATABASE_ENV) ?: TEST_DATABASE),
    getenv(USER_ENV) ?: TEST_USER,
    $password,
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION],
);

if ($action === SEED_POSTS) {
    $statement = $pdo->prepare(INSERT_ORIGINAL);
    $translation = $pdo->prepare(INSERT_EXISTING_TRANSLATION);

    foreach (LEGACY_POSTS as $post) {
        $statement->execute($post);
        $postId = $statement->fetchColumn();

        if ($post[LEGACY_LANGUAGE_FIELD] === ORIGINAL_LANGUAGE) {
            $translation->execute([TRANSLATION_PARENT => $postId] + EXISTING_TRANSLATION);
        }
    }

    exit;
}

if ($action === SIMULATE_LEGACY_HTML) {
    $pdo->exec(RENAME_BODY_COLUMN);
    $pdo->prepare(WRITE_LEGACY_BODY)
        ->execute([UNSAFE_HTML]);
    exit;
}

try {
    foreach (PRESERVATION_CASES as $check) {
        $row = $pdo->query($check[QUERY_FIELD])->fetch(PDO::FETCH_NUM);

        if ($row !== $check[EXPECTED_FIELD]) {
            throw new RuntimeException(PRESERVATION_FAILURE);
        }
    }

    require __DIR__ . AUTOLOAD;
    $body = $pdo->query(READ_LEGACY_BODY)->fetchColumn();
    $renderer = new \App\Web\Portal\Blog\Markdown();

    if ($body !== UNSAFE_HTML || $renderer->sanitizeHtml($body) !== CLEAN_HTML) {
        throw new RuntimeException(SANITIZATION_FAILURE);
    }

    require __DIR__ . TEST_BOOTSTRAP;
    $runner = static fn() => new \Yiisoft\Yii\Runner\Http\HttpApplicationRunner(
        rootPath: dirname(__DIR__),
        environment: \App\Environment::appEnv(),
    );
    $articlePath = 'i18n-migration-test-original/';
    $response = $runner()->runAndGetResponse(new \HttpSoft\Message\ServerRequest(uri: PORTUGUESE_LISTING . $articlePath));
    $page = (string) $response->getBody();

    if ($response->getStatusCode() !== Status::OK || !str_contains($page, EXPECTED_EMPHASIS)
        || str_contains($page, UNSAFE_ATTRIBUTE) || str_contains($page, DRAFT_COPY)
    ) {
        throw new RuntimeException(RENDER_FAILURE);
    }

    $listing = $runner()->runAndGetResponse(new \HttpSoft\Message\ServerRequest(uri: PORTUGUESE_LISTING));

    if ($listing->getStatusCode() !== Status::OK || !str_contains((string) $listing->getBody(), ORIGINAL_TITLE)) {
        throw new RuntimeException(LISTING_FAILURE);
    }

    $draft = $runner()->runAndGetResponse(new \HttpSoft\Message\ServerRequest(uri: ENGLISH_LISTING . $articlePath));

    if ($draft->getStatusCode() !== Status::NOT_FOUND) {
        throw new RuntimeException(DRAFT_EXPOSED);
    }
} finally {
    $pdo->exec(REMOVE_TEST_POSTS);
}

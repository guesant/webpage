<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\Environment;
use App\Web\Admin\OidcLogin;
use Yiisoft\Csrf\CsrfMiddleware;
use App\Blog\PostRepository;
use App\Blog\CategoryRepository;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Yiisoft\Session\SessionInterface;
use Yiisoft\Yii\Runner\Http\HttpApplicationRunner;

use function dirname;

/**
 * Inherited Methods
 *
 * @method void wantToTest($text)
 * @method void wantTo($text)
 * @method void execute($callable)
 * @method void expectTo($prediction)
 * @method void expect($prediction)
 * @method void amGoingTo($argumentation)
 * @method void am($role)
 * @method void lookForwardTo($achieveValue)
 * @method void comment($description)
 * @method void pause($vars = [])
 *
 * @SuppressWarnings(PHPMD)
*/
class FunctionalTester extends \Codeception\Actor
{
    use _generated\FunctionalTesterActions;

    public const ENGLISH_SLUG_SUFFIX = '-english';
    private const ORIGINAL_LOCALE = 'pt-BR';
    private const ENGLISH_LOCALE = 'en-US';
    private const POST_DATE_FORMAT = 'Y-m-d';
    private const DEFAULT_CATEGORIES = [
        self::ORIGINAL_LOCALE => 'Tecnologia',
        self::ENGLISH_LOCALE => 'Technology',
    ];
    private const PROJECT_ROOT_LEVELS = 2;

    /**
     * Define custom actions here
     */

    public function sendRequest(ServerRequestInterface $request): ResponseInterface
    {
        $response = $this->runner()->runAndGetResponse($request);

        $body = $response->getBody();

        if ($body->isSeekable()) {
            $body->rewind();
        }

        return $response;
    }

    public function postRepository(): PostRepository
    {
        return $this->runner()->getContainer()->get(PostRepository::class);
    }

    public function markLegacyBody(string $slug): void
    {
        $translationTable = 'post_translation';
        $legacyFlag = ['legacy_html' => true];
        $translationKey = [
            'slug' => $slug,
            'locale' => self::ORIGINAL_LOCALE,
        ];
        $this->runner()->getContainer()->get(\Yiisoft\Db\Connection\ConnectionInterface::class)
            ->createCommand()->update(
                $translationTable,
                $legacyFlag,
                $translationKey,
            )
            ->execute();
    }

    public function categoryRepository(): CategoryRepository
    {
        return $this->runner()->getContainer()->get(CategoryRepository::class);
    }

    public function createPublishedPost(string $slug, string $locale, ?string $category = null): void
    {
        $publishedPost = [
            'slug' => $slug,
            'title' => 'Título original',
            'summary' => 'Resumo original',
            'category' => $category ?? (self::DEFAULT_CATEGORIES[$locale] ?? self::DEFAULT_CATEGORIES[self::ENGLISH_LOCALE]),
            'body_markdown' => 'Conteúdo original',
            'locale' => $locale,
            'published_at' => gmdate(self::POST_DATE_FORMAT),
            'status' => 'published',
            'pinned' => false,
        ];
        $this->postRepository()->create($publishedPost);
    }

    public function saveEnglishDraftTranslation(string $slug, ?string $category = null): bool
    {
        $draft = [
            'slug' => $slug . self::ENGLISH_SLUG_SUFFIX,
            'title' => 'English draft',
            'summary' => 'English summary',
            'category' => $category ?? self::DEFAULT_CATEGORIES[self::ENGLISH_LOCALE],
            'body_markdown' => 'English body',
            'status' => 'draft',
            'published_at' => gmdate(self::POST_DATE_FORMAT),
        ];
        return $this->postRepository()->saveTranslation(
            $slug,
            self::ENGLISH_LOCALE,
            $draft,
        );
    }

    /** @param array{issuer: string, client: string, subject: string, expires: int} $identity */
    public function sendAuthenticatedRequest(ServerRequestInterface $request, array $identity, bool $withToken = false): ResponseInterface
    {
        $runner = $this->runner();
        $runner->getContainer()->get(SessionInterface::class)->set(
            OidcLogin::IDENTITY,
            $identity,
        );

        if ($withToken) {
            $token = $runner->getContainer()->get(\Yiisoft\Csrf\CsrfTokenInterface::class);
            $request = $request->withHeader(
                CsrfMiddleware::HEADER_NAME,
                $token->getValue(),
            );
        }

        $response = $runner->runAndGetResponse($request);
        $body = $response->getBody();

        if ($body->isSeekable()) {
            $body->rewind();
        }

        return $response;
    }

    private function runner(): HttpApplicationRunner
    {
        return new HttpApplicationRunner(
            rootPath: dirname(
                __DIR__,
                self::PROJECT_ROOT_LEVELS,
            ),
            environment: Environment::appEnv(),
        );
    }
}

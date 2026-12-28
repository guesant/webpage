<?php

declare(strict_types=1);

namespace App\Web\Admin\Blog;

use App\Blog\PostField;
use App\Blog\PostInputValidator;
use App\Blog\PostRepository;
use App\Blog\PublicationStatus;
use App\I18n\LocaleRegistry;
use App\Web\Admin\AdminRoute;
use App\Web\NotFound\NotFoundHandler;
use App\Web\Portal\Blog\Markdown;
use App\Web\Portal\Locale;
use Psr\Http\Message;
use Yiisoft\Db\Exception\IntegrityException;
use Yiisoft\Http\Header;
use Yiisoft\Http\Method;
use Yiisoft\Http\Status;
use Yiisoft\Router\CurrentRoute;
use Yiisoft\Yii\View\Renderer\WebViewRenderer;

/**
 * @psalm-import-type PostInput from PostRepository
 * @psalm-import-type Post from PostRepository
 */
final readonly class Admin
{
    private const INDEX_VIEW = '/index';
    private const FORM_VIEW = '/form';
    private const ADMIN_LAYOUT = '/layout.php';
    private const WEB_DIRECTORY_DEPTH = 2;
    private const EMPTY_FIELD = '';
    private const MISSING_ARGUMENT = '';
    private const CHECKED_INPUT = '1';
    private const FORM_PARAMETERS = [
        'post',
        'editing',
        'error',
        'translationMode',
        'translationExists',
        'translations',
    ];
    private const POST_LIST = 'posts';

    public function __construct(
        private PostRepository $posts,
        private WebViewRenderer $renderer,
        private Message\ResponseFactoryInterface $responses,
        private CurrentRoute $route,
        private Locale $locale,
        private LocaleRegistry $locales,
        private Markdown $markdown,
        private PostInputValidator $postValidator,
    ) {}

    public function index(): Message\ResponseInterface
    {
        return $this->render(
            self::INDEX_VIEW,
            [self::POST_LIST => $this->posts->all(false)],
        );
    }

    public function create(Message\ServerRequestInterface $request): Message\ResponseInterface
    {
        return $this->form(
            $request,
            null,
            [
                PostField::SLUG => self::EMPTY_FIELD,
                PostField::TITLE => self::EMPTY_FIELD,
                PostField::SUMMARY => self::EMPTY_FIELD,
                PostField::CATEGORY => self::EMPTY_FIELD,
                PostField::BODY_MARKDOWN => self::EMPTY_FIELD,
                PostField::LOCALE => $this->locale->language(),
                PostField::STATUS => PublicationStatus::Draft->value,
                PostField::PUBLISHED_AT => self::EMPTY_FIELD,
                PostField::SCHEDULED_AT => self::EMPTY_FIELD,
                PostField::PINNED => false,
            ],
        );
    }

    public function edit(Message\ServerRequestInterface $request): Message\ResponseInterface
    {
        $slug = $this->route->getArgument(AdminRoute::POST_SLUG) ?? self::MISSING_ARGUMENT;
        $post = $this->posts->find(
            $slug,
            false,
        );

        if ($post === null) {
            return $this->notFound();
        }

        return $this->form(
            $request,
            $slug,
            $post,
        );
    }

    public function translate(Message\ServerRequestInterface $request): Message\ResponseInterface
    {
        $slug = $this->route->getArgument(AdminRoute::POST_SLUG) ?? self::MISSING_ARGUMENT;
        $language = $this->route->getArgument(AdminRoute::TRANSLATION_LANGUAGE) ?? self::MISSING_ARGUMENT;
        $post = $this->posts->find(
            $slug,
            false,
        );
        $language = $this->locales->normalize($language) ?? self::EMPTY_FIELD;

        if ($post === null || !in_array(
            $language,
            $this->locales->supported(),
            true,
        )
            || $post[PostField::ORIGINAL_LOCALE] === $language
        ) {
            return $this->notFound();
        }

        $blank = [
            PostField::TITLE => self::EMPTY_FIELD,
            PostField::SUMMARY => self::EMPTY_FIELD,
            PostField::CATEGORY => self::EMPTY_FIELD,
            PostField::BODY_MARKDOWN => self::EMPTY_FIELD,
            PostField::SLUG => $post[PostField::SLUG],
            PostField::STATUS => PublicationStatus::Draft->value,
            PostField::PUBLISHED_AT => self::EMPTY_FIELD,
            PostField::SCHEDULED_AT => self::EMPTY_FIELD,
        ];
        $translation = $this->posts->translation(
            $slug,
            $language,
        );
        $values = [PostField::LOCALE => $language] + ($translation ?? [PostField::LEGACY_HTML => false] + $blank) + $post;
        $error = null;

        if ($request->getMethod() === Method::POST) {
            $body = (array) $request->getParsedBody();

            if (($body[PostField::DELETE_TRANSLATION] ?? null) === self::CHECKED_INPUT) {
                $this->posts->deleteTranslation(
                    $slug,
                    $language,
                );
                return $this->back();
            }

            $fields = [
                ...$this->postFields($body),
                PostField::SLUG => $this->field(
                    $body,
                    PostField::SLUG,
                ) ?: $post[PostField::SLUG],
            ];
            $values = $fields + $values;
            $error = $this->postValidator->validate($values);

            if ($error === null) {
                return $this->posts->saveTranslation(
                    $slug,
                    $language,
                    $fields,
                ) ? $this->back() : $this->notFound();
            }
        }

        return $this->renderForm(
            $values,
            $slug,
            $error,
            translationMode: true,
            translationExists: $translation !== null,
        );
    }

    public function delete(): Message\ResponseInterface
    {
        return $this->posts->delete($this->route->getArgument(AdminRoute::POST_SLUG) ?? self::MISSING_ARGUMENT)
            ? $this->back()
            : $this->notFound();
    }

    /** @param PostInput|Post $values */
    private function form(Message\ServerRequestInterface $request, ?string $slug, array $values): Message\ResponseInterface
    {
        $legacyHtml = $values[PostField::LEGACY_HTML] ?? false;
        $error = null;

        if ($request->getMethod() === Method::POST) {
            $body = (array) $request->getParsedBody();
            $submittedLocale = $this->field(
                $body,
                PostField::LOCALE,
            );
            $values = [
                PostField::SLUG => $slug ?? $this->field(
                    $body,
                    PostField::SLUG,
                ),
                ...$this->postFields($body),
                // Editing the original translation must never change the
                // entity's original locale or create an accidental sibling.
                PostField::LOCALE => $slug === null ? ($submittedLocale ?: $values[PostField::LOCALE]) : $values[PostField::LOCALE],
                PostField::PINNED => ($body[PostField::PINNED] ?? null) === self::CHECKED_INPUT,
            ];
            $error = $slug !== null && $submittedLocale !== self::EMPTY_FIELD && $submittedLocale !== $values[PostField::LOCALE]
                ? $this->locale->translate('validation.original_locale_immutable')
                : $this->postValidator->validate($values);

            if ($error === null) {
                try {
                    if ($slug === null) {
                        $this->posts->create($values);
                    } elseif (!$this->posts->update(
                        $slug,
                        $values,
                    )) {
                        return $this->notFound();
                    }

                    return $this->back();
                } catch (IntegrityException) {
                    $error = $this->locale->translate('validation.slug_exists');
                }
            }
        }

        return $this->renderForm(
            $values + [PostField::LEGACY_HTML => $legacyHtml],
            $slug,
            $error,
        );
    }

    /** @param PostInput|Post $post */
    private function renderForm(
        array $post,
        ?string $slug,
        ?string $error,
        bool $translationMode = false,
        bool $translationExists = false,
    ): Message\ResponseInterface {
        $editing = $slug !== null;
        $translations = $slug === null ? [] : $this->posts->translations($slug);

        return $this->render(
            self::FORM_VIEW,
            compact(self::FORM_PARAMETERS),
        )
            ->withStatus($error === null ? Status::OK : Status::UNPROCESSABLE_ENTITY);
    }

    /**
     * @param array<array-key, mixed> $body
     * @return array{title:string, summary:string, category:string, body_markdown:string, status:string, published_at:string, scheduled_at:string}
     */
    private function postFields(array $body): array
    {
        return [
            PostField::TITLE => $this->field(
                $body,
                PostField::TITLE,
            ),
            PostField::SUMMARY => $this->field(
                $body,
                PostField::SUMMARY,
            ),
            PostField::CATEGORY => $this->field(
                $body,
                PostField::CATEGORY,
            ),
            PostField::BODY_MARKDOWN => $this->field(
                $body,
                PostField::BODY_MARKDOWN,
            ),
            PostField::STATUS => $this->field(
                $body,
                PostField::STATUS,
            ),
            PostField::PUBLISHED_AT => $this->field(
                $body,
                PostField::PUBLISHED_AT,
            ),
            PostField::SCHEDULED_AT => $this->field(
                $body,
                PostField::SCHEDULED_AT,
            ),
        ];
    }

    /** @param array<array-key, mixed> $body */
    private function field(array $body, string $name): string
    {
        $value = $body[$name] ?? null;
        return is_string($value) ? trim($value) : self::EMPTY_FIELD;
    }

    private function back(): Message\ResponseInterface
    {
        return $this->responses->createResponse(Status::SEE_OTHER)->withHeader(
            Header::LOCATION,
            $this->locale->adminPath(AdminRoute::POSTS),
        );
    }

    /** @param array<string, mixed> $parameters */
    private function render(string $view, array $parameters = []): Message\ResponseInterface
    {
        return $this->renderer->withLayout(dirname(__DIR__) . self::ADMIN_LAYOUT)
            ->render(
                __DIR__ . $view,
                $parameters,
            );
    }

    private function notFound(): Message\ResponseInterface
    {
        return $this->renderer->withLayout(dirname(__DIR__) . self::ADMIN_LAYOUT)
            ->render(
                dirname(
                    __DIR__,
                    self::WEB_DIRECTORY_DEPTH,
                ) . NotFoundHandler::TEMPLATE,
                [
                    NotFoundHandler::HEADING => $this->locale->translate('errors.post_not_found'),
                    NotFoundHandler::BACK_PATH => $this->locale->adminPath(AdminRoute::POSTS),
                    NotFoundHandler::BACK_LABEL => $this->locale->translate('errors.back_posts'),
                ],
            )->withStatus(Status::NOT_FOUND);
    }
}

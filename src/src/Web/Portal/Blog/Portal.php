<?php

declare(strict_types=1);

namespace App\Web\Portal\Blog;

use App\Blog\PostField;
use App\Blog\PostRepository;
use App\Blog\PostSearch;
use App\Content\ContentBlockRepository;
use App\I18n\LocaleRegistry;
use App\Web\Portal\Locale;
use App\Web\Portal\PortalPageRenderer;
use App\Web\Portal\PortalRoute;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Yiisoft\Http\Status;
use Yiisoft\Router\CurrentRoute;
use Yiisoft\Yii\View\Renderer\WebViewRenderer;

/** @psalm-import-type Post from PostRepository */
final readonly class Portal
{
    public const HERO_INDEX = 0;
    public const LAYOUT_CATEGORIES = 'blogCategories';
    public const LAYOUT_FILTERS = 'blogFilters';
    private const HERO_COUNT = 1;
    public const FEATURED_START = self::HERO_COUNT;
    public const FEATURED_LIMIT = PostSearch::POSTS_PER_PAGE - self::HERO_COUNT;
    public const ARTICLE_PARTIAL = '/article.php';
    public const SIDEBAR_PARTIAL = '/sidebar.php';
    private const LAYOUT = '/layout.php';
    private const FOLLOW_TEMPLATE = '/follow';
    private const INDEX_TEMPLATE = 'index';
    private const POST_TEMPLATE = 'post';
    private const NOT_FOUND_TEMPLATE = '../../Shared/not-found';
    private const MISSING_SLUG = '';
    private const RECENT_POSTS = 'recentPosts';
    private const CATEGORIES = 'categories';
    private const ARCHIVE_MONTHS = 'archiveMonths';
    private const FILTERS = 'filters';
    public const ALTERNATE_PATHS = 'alternateLanguagePaths';
    public const ALTERNATE_AVAILABILITY = 'alternateLanguageAvailable';
    private const ARTICLES = 'articles';
    private const PAGE_NUMBER = 'page';
    private const HAS_NEXT = 'hasNext';
    private const ENTRY = 'entry';
    private const ARTICLE_BODY = 'article';
    private const HEADING = 'heading';
    private const BACK_PATH = 'backPath';
    private const BACK_LABEL = 'backLabel';
    public const ARTICLE_POST = 'post';
    public const ARTICLE_HTML = 'html';

    public function __construct(
        private PostRepository $posts,
        private WebViewRenderer $renderer,
        private CurrentRoute $route,
        private Locale $locale,
        private Markdown $markdown,
        private ContentBlockRepository $contentBlocks,
    ) {}

    public function index(ServerRequestInterface $request): ResponseInterface
    {
        $query = $request->getQueryParams();
        $search = PostSearch::fromQuery($query);
        $results = $this->posts->page(
            $search->offset(),
            $search->term,
            $search->category,
            $search->month,
            $this->locale->language(),
        );
        $paths = [];

        if ($search->category !== PostSearch::NO_FILTER) {
            foreach ($this->locale->supportedLocales() as $language) {
                if ($language === $this->locale->language()) {
                    continue;
                }

                $params = $query;
                unset($params[PostSearch::PAGE], $params[LocaleRegistry::PREFERENCE_KEY]);
                $params[PostSearch::CATEGORY] = $this->posts->localizedCategory(
                    $search->category,
                    $this->locale->language(),
                    $language,
                );
                $paths[$language] = $this->locale->pathFor(
                    $language,
                    PortalRoute::withQuery(
                        PortalRoute::POSTS,
                        http_build_query($params),
                    ),
                );
            }
        }

        $articles = [];

        foreach (array_slice(
            $results,
            self::HERO_INDEX,
            PostSearch::POSTS_PER_PAGE,
        ) as $post) {
            $articles[] = [
                self::ARTICLE_POST => $post,
                self::ARTICLE_HTML => $this->articleHtml($post),
            ];
        }

        return $this->render(
            self::INDEX_TEMPLATE,
            [
                self::ALTERNATE_PATHS => $paths,
                self::ARTICLES => $articles,
                self::FILTERS => $search->filters(),
                self::PAGE_NUMBER => $search->page,
                self::HAS_NEXT => count($results) > PostSearch::POSTS_PER_PAGE,
            ],
        );
    }

    public function follow(): ResponseInterface
    {
        return $this->renderer->withLayout(__DIR__ . self::LAYOUT)->render(__DIR__ . self::FOLLOW_TEMPLATE);
    }

    public function show(): ResponseInterface
    {
        $post = $this->posts->find(
            $this->route->getArgument(
                PortalRoute::SLUG,
                self::MISSING_SLUG,
            ) ?? self::MISSING_SLUG,
            locale: $this->locale->language(),
        );

        if ($post === null) {
            return $this->render(
                self::NOT_FOUND_TEMPLATE,
                [
                    self::HEADING => $this->locale->translate('errors.post_not_found'),
                    self::BACK_PATH => $this->locale->path(PortalRoute::POSTS),
                    self::BACK_LABEL => $this->locale->translate('errors.back_posts'),
                ],
            )->withStatus(Status::NOT_FOUND);
        }

        $alternateLanguagePaths = [];
        $alternateLanguageAvailable = [];

        foreach ($this->locale->supportedLocales() as $language) {
            $localizedSlug = $this->posts->localizedSlug(
                $post[PostField::PUBLIC_ID],
                $language,
            );
            $alternateLanguageAvailable[$language] = $localizedSlug !== null;
            $alternateLanguagePaths[$language] = $localizedSlug === null
                ? $this->locale->pathFor(
                    $language,
                    PortalRoute::POSTS,
                )
                : $this->locale->pathFor(
                    $language,
                    PortalRoute::POSTS . $localizedSlug . PortalRoute::ROOT,
                );
        }

        return $this->render(
            self::POST_TEMPLATE,
            [
                self::ENTRY => $post,
                self::ARTICLE_BODY => $this->articleHtml($post),
                self::ALTERNATE_PATHS => $alternateLanguagePaths,
                self::ALTERNATE_AVAILABILITY => $alternateLanguageAvailable,
            ],
        );
    }

    /** @psalm-param Post $post */
    private function articleHtml(array $post): string
    {
        $body = $post[PostField::BODY_MARKDOWN];

        return $this->markdown->sanitizeHtml($post[PostField::LEGACY_HTML] ? $body : $this->markdown->render($body));
    }

    /** @param array<string, mixed> $parameters */
    private function render(string $view, array $parameters): ResponseInterface
    {
        return $this->renderer->withLayout(__DIR__ . self::LAYOUT)->render(
            __DIR__ . PortalRoute::ROOT . $view,
            $parameters + [
                self::RECENT_POSTS => $this->posts->recent($this->locale->language()),
                self::CATEGORIES => $this->posts->categories($this->locale->language()),
                self::ARCHIVE_MONTHS => $this->posts->archiveMonths($this->locale->language()),
                self::ALTERNATE_PATHS => [],
                self::ALTERNATE_AVAILABILITY => [],
                self::FILTERS => PostSearch::EMPTY_FILTERS,
                PortalPageRenderer::CONTENT_BLOCKS => $this->contentBlocks->requireMany(
                    [
                        ContentBlockRepository::BLOG_ABOUT,
                        ContentBlockRepository::HOME_INTRODUCTION,
                    ],
                    $this->locale->language(),
                ),
            ],
        );
    }
}
